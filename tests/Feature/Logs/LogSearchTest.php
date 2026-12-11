<?php

use App\Enums\TeamRole;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'clickhouse.host' => '127.0.0.1',
        'clickhouse.port' => 8123,
        'clickhouse.database' => 'bilis',
    ]);

    $this->user = User::factory()->create();
    $this->team = Team::factory()->create();
    $this->team->members()->attach($this->user, ['role' => TeamRole::Owner->value]);
    $this->project = Project::factory()->forTeam($this->team)->create(['slug' => 'checkout']);
});

test('the query narrows the list and the histogram behind the project predicate, bound', function () {
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

    $this->actingAs($this->user)
        ->get(route('logs.index', [
            'current_team' => $this->team->slug,
            'query' => 'service:api,worker -level:info @http.route:/pay timeout',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.query', 'service:api,worker -level:info @http.route:/pay timeout')
            ->where('filters.queryError', null)
            ->loadDeferredProps(['default', 'histogram'], fn (Assert $reload) => $reload->has('logs.rows')->has('histogram')));

    foreach (['ORDER BY Timestamp DESC LIMIT', 'GROUP BY Bucket, Level'] as $statement) {
        Http::assertSent(function (Request $request) use ($statement) {
            $params = clickHouseQuery($request);

            return str_contains($request->body(), $statement)
                && str_contains($request->body(), 'WHERE ProjectId IN {projectIds:Array(String)} AND Timestamp >=')
                && str_contains($request->body(), 'ServiceName IN {term0:Array(String)}')
                && str_contains($request->body(), 'NOT (((SeverityNumber >= ')
                && str_contains($request->body(), 'hasAnyTokens(lower(Body), [lower({term3:String})])')
                && ! str_contains($request->body(), '/pay')
                && ! str_contains($request->body(), 'http.route')
                && $params['param_projectIds'] === "['{$this->project->id}']"
                && $params['param_term0'] === "['api','worker']"
                && $params['param_term2Key'] === 'http.route'
                && $params['param_term2'] === "['/pay']"
                && $params['param_term3'] === 'timeout';
        });
    }
});

test('a query that cannot be read says why and searches nothing', function () {
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

    $this->actingAs($this->user)
        ->get(route('logs.index', ['current_team' => $this->team->slug, 'query' => 'boom level:loud']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.query', 'boom level:loud')
            ->where('filters.queryError', 'level: takes trace, debug, info, warn, error or fatal.')
            ->loadDeferredProps(['default', 'histogram'], fn (Assert $reload) => $reload
                ->has('logs.rows', 0)
                ->where('histogram.total', 0)));

    foreach (['logs.older', 'logs.tail'] as $route) {
        $this->getJson(route($route, ['current_team' => $this->team->slug, 'query' => 'level:loud']))
            ->assertOk()
            ->assertJsonCount(0, 'rows');
    }

    Http::assertNotSent(fn (Request $request) => str_contains($request->body(), 'ORDER BY Timestamp DESC')
        || str_contains($request->body(), 'GROUP BY Bucket, Level'));
});

test('tailing and older pages keep the query', function (string $route) {
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

    $this->actingAs($this->user)
        ->getJson(route($route, ['current_team' => $this->team->slug, 'query' => '@queue:emails']))
        ->assertOk();

    Http::assertSent(fn (Request $request) => (clickHouseQuery($request)['param_term0Key'] ?? null) === 'queue'
        && clickHouseQuery($request)['param_term0'] === "['emails']");
})->with(['logs.older', 'logs.tail']);

test('the query bar completes attribute keys and values from a bounded sample', function () {
    Http::fake(['127.0.0.1:8123/*' => Http::response(json_encode(['Item' => 'http.route', 'Total' => 9])."\n")]);

    $this->actingAs($this->user)
        ->getJson(route('logs.attributes', ['current_team' => $this->team->slug, 'query' => 'level:error']))
        ->assertOk()
        ->assertExactJson(['items' => ['http.route']]);

    $this->getJson(route('logs.attributes', ['current_team' => $this->team->slug, 'key' => 'http.route']))->assertOk();

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => str_contains($request->body(), 'LIMIT {sample:UInt32}')
        && clickHouseQuery($request)['param_projectIds'] === "['{$this->project->id}']"
        && ! str_contains($request->body(), 'SeverityNumber'));
    Http::assertSent(fn (Request $request) => (clickHouseQuery($request)['param_key'] ?? null) === 'http.route');
});

test('completion never reads another team, and an overloaded store completes nothing', function () {
    Http::fake(['127.0.0.1:8123/*' => Http::response('Too many simultaneous queries', 503)]);

    $this->actingAs(User::factory()->create())
        ->getJson(route('logs.attributes', ['current_team' => $this->team->slug]))
        ->assertForbidden();

    Http::assertNothingSent();

    $this->actingAs($this->user)
        ->getJson(route('logs.attributes', ['current_team' => $this->team->slug]))
        ->assertOk()
        ->assertExactJson(['items' => []]);
});
