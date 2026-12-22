<?php

use App\Enums\TeamRole;
use App\Models\Project;
use App\Models\StatusPage;
use App\Models\Team;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['clickhouse.host' => '127.0.0.1', 'clickhouse.port' => 8123]);
    Http::preventStrayRequests();
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

    $this->user = User::factory()->create();
    $this->team = Team::factory()->create(['name' => 'Acme Shop', 'slug' => 'acme']);
    $this->team->members()->attach($this->user, ['role' => TeamRole::Member->value]);
    $this->check = UptimeCheck::factory()->create(['project_id' => Project::factory()->forTeam($this->team)]);
    $this->other = UptimeCheck::factory()->create(['project_id' => Project::factory()->forTeam($this->team)]);
    $this->foreign = UptimeCheck::factory()->create();
    $this->actingAs($this->user);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function pagePayload(array $overrides = []): array
{
    return [
        'name' => 'Acme',
        'slug' => 'acme-shop',
        'homepage_url' => 'https://acme.example',
        'published' => true,
        'show_response_times' => true,
        'checks' => [['id' => test()->other->id, 'name' => 'Checkout'], ['id' => test()->check->id, 'name' => 'Website']],
        ...$overrides,
    ];
}

it('creates a page with its checks in the order sent', function () {
    $this->post(route('status-pages.store', 'acme'), pagePayload())->assertSessionHasNoErrors()->assertRedirect();

    $page = StatusPage::sole();
    expect($page->team_id)->toBe($this->team->id)
        ->and($page->checks->map(fn ($check) => [$check->id, $check->pivot->public_name])->all())
        ->toBe([[$this->other->id, 'Checkout'], [$this->check->id, 'Website']]);
});

it('refuses another team\'s check, a taken or malformed address, and an unsafe link', function () {
    StatusPage::factory()->create(['slug' => 'taken']);
    $store = route('status-pages.store', 'acme');

    $this->post($store, pagePayload(['checks' => [['id' => $this->foreign->id, 'name' => 'Theirs']]]))->assertSessionHasErrors('checks.0.id');
    $this->post($store, pagePayload(['slug' => 'taken']))->assertSessionHasErrors('slug');
    $this->post($store, pagePayload(['slug' => 'Not/ok']))->assertSessionHasErrors('slug');
    $this->post($store, pagePayload(['homepage_url' => 'javascript:alert(1)']))->assertSessionHasErrors('homepage_url');
    expect(StatusPage::count())->toBe(1);
});

it('suggests an address nobody has', function () {
    StatusPage::factory()->create(['slug' => 'acme-shop']);

    $this->get(route('status-pages.create', 'acme'))->assertInertia(fn (Assert $page) => $page
        ->component('status-pages/Edit')
        ->where('defaults.slug', fn (string $slug) => str_starts_with($slug, 'acme-shop-'))
        ->has('availableChecks', 2));
});

it('lists, edits and deletes only the team\'s pages', function () {
    $mine = StatusPage::factory()->create(['team_id' => $this->team->id]);
    $theirs = StatusPage::factory()->create();

    $this->get(route('status-pages.index', 'acme'))->assertInertia(fn (Assert $page) => $page->component('status-pages/Index')->has('pages', 1));
    $this->put(route('status-pages.update', ['acme', $mine]), pagePayload(['name' => 'Renamed']))->assertSessionHasNoErrors();
    expect($mine->refresh()->name)->toBe('Renamed');

    $this->get(route('status-pages.edit', ['acme', $theirs]))->assertNotFound();
    $this->get(route('status-pages.preview', ['acme', $theirs]))->assertNotFound();
    $this->delete(route('status-pages.destroy', ['acme', $theirs]))->assertNotFound();

    $this->delete(route('status-pages.destroy', ['acme', $mine]))->assertRedirect(route('status-pages.index', 'acme'));
    expect(StatusPage::pluck('id')->all())->toBe([$theirs->id]);
});

it('previews a draft to its team only', function () {
    $page = StatusPage::factory()->draft()->create(['team_id' => $this->team->id, 'name' => 'Acme']);

    $this->get(route('status-pages.preview', ['acme', $page]))->assertOk()->assertSee('Acme status')->assertSee('noindex');
    $this->get(route('status.show', $page->slug))->assertNotFound();
});

it('puts an update on the public page at once, and takes it away', function () {
    $page = StatusPage::factory()->create(['team_id' => $this->team->id]);
    $page->checks()->attach($this->check, ['public_name' => 'Website']);
    $incident = UptimeIncident::factory()->open()->create(['uptime_check_id' => $this->check->id]);
    $this->get(route('status.show', $page->slug))->assertSee('Website is down');

    $this->post(route('status-pages.updates.store', ['acme', $page]), ['uptime_incident_id' => $incident->id, 'author' => '', 'body' => 'Moving to a spare pool.'])->assertSessionHasNoErrors();
    $this->get(route('status.show', $page->slug))->assertSee('Moving to a spare pool.')->assertDontSee($this->user->name);
    $this->get(route('status-pages.edit', ['acme', $page]))->assertInertia(fn (Assert $inertia) => $inertia->where('outages.0.updates.0.body', 'Moving to a spare pool.'));

    $this->delete(route('status-pages.updates.destroy', ['acme', $page, $page->updates()->sole()->id]))->assertRedirect();
    $this->get(route('status.show', $page->slug))->assertDontSee('Moving to a spare pool.');
});

it('refuses an update on an incident the page does not show, and another page\'s update', function () {
    $page = StatusPage::factory()->create(['team_id' => $this->team->id]);
    $theirs = StatusPage::factory()->create();
    $incident = UptimeIncident::factory()->create(['uptime_check_id' => $this->foreign->id]);
    $update = $theirs->updates()->create(['uptime_incident_id' => $incident->id, 'body' => 'Theirs']);

    $this->post(route('status-pages.updates.store', ['acme', $page]), ['uptime_incident_id' => $incident->id, 'body' => 'Hi'])->assertSessionHasErrors('uptime_incident_id');
    $this->delete(route('status-pages.updates.destroy', ['acme', $page, $update->id]))->assertNotFound();
});
