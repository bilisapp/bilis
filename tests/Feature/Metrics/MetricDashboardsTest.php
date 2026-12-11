<?php

use App\Enums\TeamRole;
use App\Http\Requests\Metrics\SaveMetricCardRequest;
use App\Models\Dashboard;
use App\Models\MetricCard;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['clickhouse.host' => '127.0.0.1', 'clickhouse.port' => 8123]);
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

    $this->user = User::factory()->create();
    $this->team = Team::factory()->create();
    $this->team->members()->attach($this->user, ['role' => TeamRole::Member->value]);
    $this->project = Project::factory()->forTeam($this->team)->create(['name' => 'Checkout', 'slug' => 'checkout']);

    $this->actingAs($this->user);
});

/**
 * The mapping as `card id => [position, width]`.
 *
 * @return array<int, array{0: int, 1: string}>
 */
function mappedCards(Dashboard $dashboard): array
{
    return DB::table('dashboard_metric_card')->where('dashboard_id', $dashboard->id)->orderBy('position')->get()
        ->mapWithKeys(fn ($row) => [(int) $row->metric_card_id => [(int) $row->position, $row->width]])->all();
}

test('a chart is saved as one card on several dashboards at once', function () {
    [$ops, $api, $other] = Dashboard::factory()->count(3)->for($this->team)->create()->all();

    $this->post(route('metrics.cards.store', $this->team->slug), [
        'name' => 'Requests by route',
        'project' => 'checkout',
        'metric' => 'http.server.requests',
        'service' => 'checkout-api',
        'where' => ['http.request.method' => 'POST'],
        'group_by' => 'http.route',
        'agg' => 'max',
        'dashboard_ids' => [$ops->id, $api->id],
        'new_dashboard' => 'Launch day',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $card = MetricCard::query()->sole();

    expect($card->only(['team_id', 'project_id', 'name', 'metric', 'service', 'filters', 'group_by', 'aggregation', 'created_by']))->toBe([
        'team_id' => $this->team->id,
        'project_id' => $this->project->id,
        'name' => 'Requests by route',
        'metric' => 'http.server.requests',
        'service' => 'checkout-api',
        'filters' => ['http.request.method' => 'POST'],
        'group_by' => 'http.route',
        'aggregation' => 'max',
        'created_by' => $this->user->id,
    ])->and($card->dashboards->pluck('name')->sort()->values()->all())
        ->toBe(collect([$ops->name, $api->name, 'Launch day'])->sort()->values()->all())
        ->and(mappedCards($other))->toBe([]);
});

test('mapping a card to a dashboard is idempotent, and so is unmapping it', function () {
    $dashboard = Dashboard::factory()->for($this->team)->create();
    [$first, $second] = MetricCard::factory()->count(2)->for($this->team)->create()->all();
    $pair = fn (MetricCard $card) => route('metrics.dashboards.cards.put', [$this->team->slug, $dashboard, $card]);

    $this->put($pair($first))->assertRedirect();
    $this->put($pair($second), ['width' => 'full'])->assertRedirect();
    // Neither its place nor its width is lost by adding it again.
    $this->put($pair($second))->assertRedirect();

    expect(mappedCards($dashboard))->toBe([$first->id => [0, 'half'], $second->id => [1, 'full']]);

    $this->put($pair($first), ['width' => 'full']);
    $this->put($pair($first), ['width' => 'enormous'])->assertSessionHasErrors('width');

    expect(mappedCards($dashboard)[$first->id])->toBe([0, 'full']);

    $this->delete($pair($first))->assertRedirect();
    $this->delete($pair($first))->assertRedirect();

    expect(mappedCards($dashboard))->toBe([$second->id => [1, 'full']])
        ->and($first->fresh())->not->toBeNull();
});

test('a dashboard refuses a card past its cap, and the refusal saves nothing', function () {
    $dashboard = Dashboard::factory()->for($this->team)->create(['name' => 'Full']);
    $dashboard->cards()->attach(MetricCard::factory()->count(Dashboard::MAX_CARDS)->for($this->team)->create());

    $this->post(route('metrics.cards.store', $this->team->slug), [
        'name' => 'One more', 'metric' => 'cpu', 'dashboard_ids' => [$dashboard->id],
    ])->assertSessionHasErrors(['dashboard_ids' => 'Full already has 20 cards, the most one dashboard holds.']);

    expect(MetricCard::query()->where('name', 'One more')->exists())->toBeFalse();
});

test('editing a card changes its dashboards and keeps its place on the others', function () {
    [$kept, $dropped, $added] = Dashboard::factory()->count(3)->for($this->team)->create()->all();
    $card = MetricCard::factory()->for($this->team)->create(['project_id' => $this->project->id]);
    $kept->cards()->attach($card, ['position' => 7, 'width' => 'full']);
    $dropped->cards()->attach($card);

    $this->put(route('metrics.cards.update', [$this->team->slug, $card]), [
        'name' => 'Renamed', 'metric' => 'cpu', 'dashboard_ids' => [$kept->id, $added->id],
    ])->assertSessionHasNoErrors();

    expect($card->fresh()->only(['name', 'metric', 'project_id']))->toBe(['name' => 'Renamed', 'metric' => 'cpu', 'project_id' => null])
        ->and(mappedCards($kept))->toBe([$card->id => [7, 'full']])
        ->and(mappedCards($dropped))->toBe([])
        ->and(mappedCards($added))->toBe([$card->id => [0, 'half']]);
});

test('reordering ignores strangers and keeps cards the list left out', function () {
    $dashboard = Dashboard::factory()->for($this->team)->create();
    [$a, $b, $c, $stranger] = MetricCard::factory()->count(4)->for($this->team)->create()->all();

    foreach ([$a, $b, $c] as $position => $card) {
        $dashboard->cards()->attach($card, ['position' => $position]);
    }

    $this->put(route('metrics.dashboards.cards.reorder', [$this->team->slug, $dashboard]), [
        'card_ids' => [$stranger->id, $c->id, $a->id],
    ])->assertSessionHasNoErrors();

    expect(array_keys(mappedCards($dashboard)))->toBe([$c->id, $a->id, $b->id]);
});

test('a dashboard shows its cards in order and reads each over the page window', function () {
    $other = Project::factory()->forTeam($this->team)->create(['name' => 'Orders']);
    $dashboard = Dashboard::factory()->for($this->team)->create(['name' => 'Ops']);
    $all = MetricCard::factory()->for($this->team)->create(['name' => 'All projects']);
    $one = MetricCard::factory()->for($this->team)->create(['name' => 'Only checkout', 'project_id' => $this->project->id]);
    $dashboard->cards()->attach($all, ['position' => 1]);
    $dashboard->cards()->attach($one, ['position' => 0, 'width' => 'full']);

    $this->get(route('metrics.dashboards.show', [$this->team->slug, $dashboard]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('metrics/dashboards/Show')
            ->where('dashboard.name', 'Ops')
            ->where('cards.0.name', 'Only checkout')
            ->where('cards.0.project', 'checkout')
            ->where('cards.0.width', 'full')
            ->where('cards.1.name', 'All projects')
            ->missing("charts.card{$one->id}")
            ->loadDeferredProps('charts-0', fn (Assert $reload) => $reload
                ->has("charts.card{$one->id}.buckets")
                ->has("charts.card{$all->id}.buckets")));

    $scopes = Http::recorded()->map(fn (array $pair): string => clickHouseQuery($pair[0])['param_projectIds'])->unique()->values()->all();

    // The card's own project, or all of the team's — and nothing else.
    expect($scopes)->toEqualCanonicalizing(["['{$this->project->id}']", "['{$this->project->id}','{$other->id}']"]);
});

test('the index lists dashboards and every card with the dashboards it is on', function () {
    $dashboard = Dashboard::factory()->for($this->team)->create(['name' => 'Ops']);
    $mapped = MetricCard::factory()->for($this->team)->create(['name' => 'A']);
    MetricCard::factory()->for($this->team)->create(['name' => 'B']);
    MetricCard::factory()->create(['name' => 'Someone else']);
    $dashboard->cards()->attach($mapped);

    $this->get(route('metrics.dashboards.index', $this->team->slug))
        ->assertInertia(fn (Assert $page) => $page
            ->component('metrics/dashboards/Index')
            ->where('dashboards', [['id' => $dashboard->id, 'name' => 'Ops', 'cards' => 1]])
            ->has('cards', 2)
            ->where('cards.0.dashboardIds', [$dashboard->id])
            ->where('cards.1.dashboardIds', []));
});

test('dashboards are created, renamed and deleted, and deleting one keeps its cards', function () {
    $this->post(route('metrics.dashboards.store', $this->team->slug), ['name' => 'Ops'])
        ->assertRedirect(route('metrics.dashboards.show', [$this->team->slug, $dashboard = Dashboard::query()->sole()]));

    $this->post(route('metrics.dashboards.store', $this->team->slug), ['name' => 'Ops'])->assertSessionHasErrors('name');

    $card = MetricCard::factory()->for($this->team)->create();
    $dashboard->cards()->attach($card);

    $url = route('metrics.dashboards.update', [$this->team->slug, $dashboard]);
    $this->patch($url, ['name' => 'Ops'])->assertSessionHasNoErrors();
    $this->patch($url, ['name' => 'Operations'])->assertSessionHasNoErrors();
    expect($dashboard->fresh()->name)->toBe('Operations');

    $this->delete($url)->assertRedirect(route('metrics.dashboards.index', $this->team->slug));
    expect(Dashboard::query()->count())->toBe(0)->and($card->fresh())->not->toBeNull();
});

test('a dashboard name is unique within its team in the table too, not only in validation', function () {
    Dashboard::factory()->for($this->team)->create(['name' => 'Ops']);
    Dashboard::factory()->create(['name' => 'Ops']);

    expect(fn () => Dashboard::factory()->for($this->team)->create(['name' => 'Ops']))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('a card refuses filters without attribute names and too many dashboards', function () {
    $card = [
        'name' => 'Requests',
        'metric' => 'http.server.requests',
        'dashboard_ids' => [],
    ];
    $url = route('metrics.cards.store', $this->team->slug);

    $this->post($url, [...$card, 'where' => ['POST']])->assertSessionHasErrors('where');
    $this->post($url, [...$card, 'dashboard_ids' => range(1, SaveMetricCardRequest::MAX_DASHBOARDS + 1)])
        ->assertSessionHasErrors('dashboard_ids');
    $this->post($url, [...$card, 'where' => ['http.request.method' => 'POST']])->assertSessionHasNoErrors();

    expect(MetricCard::query()->sole()->filters)->toBe(['http.request.method' => 'POST']);
});

test('another team\'s dashboards, cards and projects cannot be reached', function () {
    $mine = Dashboard::factory()->for($this->team)->create();
    $myCard = MetricCard::factory()->for($this->team)->create();
    $theirs = Dashboard::factory()->create();
    $theirCard = MetricCard::factory()->create();
    $theirProject = Project::factory()->create(['slug' => 'secret']);
    $team = $this->team->slug;

    $this->get(route('metrics.dashboards.show', [$team, $theirs]))->assertNotFound();
    $this->put(route('metrics.dashboards.cards.put', [$team, $mine, $theirCard]))->assertNotFound();
    $this->put(route('metrics.dashboards.cards.put', [$team, $theirs, $myCard]))->assertNotFound();
    $this->put(route('metrics.cards.update', [$team, $theirCard]))->assertNotFound();
    $this->delete(route('metrics.cards.destroy', [$team, $theirCard]))->assertNotFound();
    $this->delete(route('metrics.dashboards.destroy', [$team, $theirs]))->assertNotFound();

    $this->post(route('metrics.cards.store', $team), [
        'name' => 'X', 'metric' => 'cpu', 'project' => $theirProject->slug, 'dashboard_ids' => [$theirs->id],
    ])->assertSessionHasErrors(['project', 'dashboard_ids.0']);

    $this->get(route('metrics.index', [$team, 'metric' => 'cpu', 'card' => $theirCard->id]))
        ->assertInertia(fn (Assert $page) => $page->where('card', null));

    $this->actingAs(User::factory()->create())
        ->get(route('metrics.dashboards.index', $team))->assertForbidden();
});

test('the explorer knows the card it was opened to edit', function () {
    $dashboard = Dashboard::factory()->for($this->team)->create();
    $card = MetricCard::factory()->for($this->team)->create(['name' => 'Memory']);
    $dashboard->cards()->attach($card);

    $this->get(route('metrics.index', [$this->team->slug, 'metric' => 'cpu', 'card' => $card->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('card', ['id' => $card->id, 'name' => 'Memory', 'dashboardIds' => [$dashboard->id]])
            ->where('dashboards.0.id', $dashboard->id));
});

test('deleting a project takes its cards, never widens them', function () {
    $card = MetricCard::factory()->for($this->team)->create(['project_id' => $this->project->id]);

    $this->project->delete();

    expect($card->fresh())->toBeNull();
});
