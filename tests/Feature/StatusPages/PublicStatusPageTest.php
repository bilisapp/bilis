<?php

use App\Enums\UptimeState;
use App\Models\Project;
use App\Models\StatusPage;
use App\Models\Team;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Services\StatusPages\StatusPageReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['clickhouse.host' => '127.0.0.1', 'clickhouse.port' => 8123, 'app.url' => 'https://bilis.example']);
    $this->travelTo(CarbonImmutable::parse('2026-12-21 21:40:30', 'UTC'));
    Http::preventStrayRequests();
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

    $this->team = Team::factory()->create(['slug' => 'acme']);
    $this->project = Project::factory()->forTeam($this->team)->create();
    $this->page = StatusPage::factory()->create(['team_id' => $this->team->id, 'name' => 'Parcelgrid', 'slug' => 'parcelgrid']);
});

/**
 * Put a check on the page under a public name.
 *
 * @param  array<string, mixed>  $attributes
 */
function shownCheck(string $publicName, array $attributes = []): UptimeCheck
{
    $check = UptimeCheck::factory()->create(['project_id' => test()->project->id, 'created_at' => now()->subDays(200)]);
    $check->forceFill(['state' => UptimeState::Up, 'last_checked_at' => now()->subMinute(), ...$attributes])->save();
    test()->page->checks()->attach($check, ['public_name' => $publicName, 'position' => test()->page->checks()->count()]);

    return $check;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function outage(UptimeCheck $check, string $from, ?string $to, array $attributes = []): UptimeIncident
{
    return UptimeIncident::factory()->create([
        'uptime_check_id' => $check->id,
        'started_at' => CarbonImmutable::parse($from, 'UTC'),
        'ended_at' => $to !== null ? CarbonImmutable::parse($to, 'UTC') : null,
        ...$attributes,
    ]);
}

function statusReport(): array
{
    return app(StatusPageReport::class)->build(test()->page);
}

it('says everything is working, and when it last was not', function () {
    $labels = shownCheck('Labels API');
    shownCheck('Rates API');
    outage($labels, '2026-12-09 14:02:00', '2026-12-09 14:49:00');

    $this->get('/status/parcelgrid')
        ->assertOk()
        ->assertSee('Everything is working')
        ->assertSee('The last outage ended 12 days ago, after 47 minutes.')
        ->assertSee('Labels API was down')
        ->assertSeeInOrder(['Labels API', '99.964%', 'Rates API', '100%']);
});

it('names the one service that is down and since when', function () {
    $labels = shownCheck('Labels API', ['state' => UptimeState::Down]);
    shownCheck('Rates API');
    outage($labels, '2026-12-21 21:18:00', null);

    $this->get('/status/parcelgrid')
        ->assertSee('Labels API is down')
        ->assertSee('Down for 22 minutes, since 21:18 UTC. Everything else is working.');
});

it('stays down while the incident is open, whatever the state says', function () {
    outage(shownCheck('Labels API', ['state' => UptimeState::Degraded]), '2026-12-21 21:18:00', null);

    expect(statusReport()['state'])->toBe('down');
});

it('does not alarm visitors over a degraded check', function () {
    shownCheck('Labels API', ['state' => UptimeState::Degraded]);

    expect(statusReport()['headline'])->toBe('Everything is working');
    $this->get('/status/parcelgrid')->assertDontSee('Degraded');
});

it('never claims to work without a recent verdict', function (array $attributes) {
    shownCheck('Labels API', $attributes);
    expect(statusReport())->headline->toBe('We can’t tell right now')->state->toBe('unknown');

    shownCheck('Rates API');
    expect(statusReport())->headline->toBe('No known problems')->lead->toContain('Labels API');
})->with([
    'the evaluator stopped' => fn () => ['last_checked_at' => now()->subHour()],
    'never judged' => fn () => ['last_checked_at' => null],
    'unknown' => fn () => ['state' => UptimeState::Unknown],
    'paused' => fn () => ['enabled' => false, 'paused_at' => now()],
]);

it('shows checks that went down together as one outage', function () {
    $rates = shownCheck('Rates API');
    $labels = shownCheck('Labels API');
    outage($rates, '2026-11-18 03:11:00', '2026-11-18 03:20:00');
    outage($labels, '2026-11-18 03:13:00', '2026-11-18 03:23:00');
    outage($labels, '2026-11-18 09:00:00', '2026-11-18 09:01:00');

    expect(statusReport()['past'])->toHaveCount(2)
        ->and(statusReport()['past'][1])->title->toBe('Rates API and Labels API were down')->duration->toBe('12 minutes');
});

it('never publishes a check\'s own name, URL, status or error', function () {
    $check = shownCheck('Labels API', ['name' => 'prod-labels-eu-1', 'url' => 'https://internal.parcelgrid.dev/_health', 'last_error' => 'pq: password failed']);
    outage($check, '2026-12-21 21:18:00', null, ['error_message' => 'pq: password failed', 'status_code' => 503]);

    foreach (['/status/parcelgrid', '/status/parcelgrid/feed.xml'] as $path) {
        $this->get($path)->assertOk()
            ->assertDontSee('prod-labels-eu-1')->assertDontSee('internal.parcelgrid.dev')
            ->assertDontSee('password failed')->assertDontSee('503');
    }
});

it('escapes what the team writes', function () {
    $incident = outage(shownCheck('<b>Labels</b>'), '2026-12-21 21:18:00', null);
    $this->page->updates()->create(['uptime_incident_id' => $incident->id, 'author' => 'Mara', 'body' => '<script>alert(1)</script>']);

    $this->get('/status/parcelgrid')->assertSee('Mara')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<b>Labels</b>', false);
    expect(simplexml_load_string($this->get('/status/parcelgrid/feed.xml')->getContent()))->not->toBeFalse();
});

it('draws one line per minute and leaves the outage empty', function () {
    $check = shownCheck('Labels API');
    outage($check, '2026-12-21 21:18:00', null);
    $rows = '';

    for ($minute = 0; $minute < 98; $minute++) {
        $rows .= json_encode(['ProjectId' => (string) $this->project->id, 'CheckId' => (string) $check->id, 'Bucket' => CarbonImmutable::parse('2026-12-21 19:40:00', 'UTC')->addMinutes($minute)->getTimestamp(), 'Ms' => $minute === 97 ? 200 : 100])."\n";
    }
    // Another project claiming this check's id is not believed.
    $rows .= json_encode(['ProjectId' => '999999', 'CheckId' => (string) $check->id, 'Bucket' => CarbonImmutable::parse('2026-12-21 19:40:00', 'UTC')->getTimestamp(), 'Ms' => 9_000])."\n";
    Http::swap(new Factory);
    Http::fake(['127.0.0.1:8123/*' => Http::response($rows)]);

    $trace = statusReport()['traces'][0];

    expect($trace['lines'])->toHaveCount(StatusPageReport::LINES)
        ->and($trace['lines'][0])->toBe(['height' => 45.0, 'down' => false])
        ->and($trace['lines'][97]['height'])->toBe(90.0)
        ->and($trace['lines'][98])->toBe(['height' => 0.0, 'down' => true])
        ->and($trace['lines'][119]['down'])->toBeTrue()
        ->and($trace['downAt'])->toBe(['label' => '21:18', 'left' => 81.7]);
});

it('still answers when the metric store does not', function () {
    shownCheck('Labels API');
    Http::swap(new Factory);
    Http::fake(['127.0.0.1:8123/*' => Http::response('Too many simultaneous queries', 503)]);

    $this->get('/status/parcelgrid')->assertOk()->assertSee('Everything is working')->assertDontSee('data-test="status-trace"', false);
});

it('leaves the metric store alone when the chart is turned off', function () {
    $this->page->update(['show_response_times' => false]);
    shownCheck('Labels API');

    $this->get('/status/parcelgrid')->assertOk();
    Http::assertNothingSent();
});

it('hides drafts, unknown addresses and pages of deleted teams alike', function () {
    $this->get('/status/nobody')->assertNotFound();

    $this->page->update(['published' => false]);
    $this->get('/status/parcelgrid')->assertNotFound();
    $this->get('/status/parcelgrid/feed.xml')->assertNotFound();

    $this->page->update(['published' => true]);
    $this->team->delete();
    $this->get('/status/parcelgrid')->assertNotFound();
});

it('does not depend on the host it is served from, and sets no cookies', function () {
    shownCheck('Labels API');

    foreach (['/status/parcelgrid', '/status/parcelgrid/feed.xml'] as $path) {
        $response = $this->get('http://status.parcelgrid.test'.$path)->assertOk()
            ->assertSee('https://bilis.example/status/parcelgrid', false);

        expect($response->headers->getCookies())->toBe([]);
    }

    $this->get('http://status.parcelgrid.test/status/parcelgrid')
        ->assertSee('<link rel="canonical" href="https://bilis.example/status/parcelgrid">', false);
});

it('keeps feed entry ids free of the address', function () {
    $incident = outage(shownCheck('Labels API'), '2026-12-09 14:02:00', '2026-12-09 14:49:00');

    $this->get('/status/parcelgrid/feed.xml')
        ->assertHeader('Content-Type', 'application/atom+xml; charset=utf-8')
        ->assertSee("<id>urn:bilis:status-page:{$this->page->id}:outage:{$incident->id}</id>", false);
});
