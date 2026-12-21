<?php

use App\Enums\AlertEventType;
use App\Enums\UptimeCause;
use App\Enums\UptimeState;
use App\Models\AlertEvent;
use App\Models\NotificationChannel;
use App\Models\Project;
use App\Models\Team;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Notifications\AlertNotification;
use App\Services\Alerting\AlertMessage;
use App\Services\Uptime\ProbeStatus;
use App\Services\Uptime\UptimeEvaluator;
use App\Services\Uptime\UptimeHeartbeat;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

/**
 * What `MetricQuery::uptimeRuns()` reads back from ClickHouse for one check
 * and region: its runs, newest first, as the `Array(String)` tuples the SQL
 * builds.
 *
 * @param  list<array{0: int, 1: bool, 2?: string, 3?: int|null, 4?: string}>  $runs  [secondsAgo, up, cause, status, error]
 * @return array<string, mixed>
 */
function uptimeRow(UptimeCheck $check, string $region, array $runs, ?int $tlsRemaining = null): array
{
    $now = CarbonImmutable::now('UTC')->getTimestamp();

    return [
        'ProjectId' => (string) $check->project_id,
        'CheckId' => (string) $check->id,
        'Region' => $region,
        'Runs' => array_map(fn (array $run): array => [
            (string) ($now - $run[0]),
            $run[1] ? 'up' : 'down',
            $run[2] ?? '',
            isset($run[3]) ? (string) $run[3] : ($run[1] ? '200' : ''),
            $run[4] ?? '',
            '150.5',
        ], $runs),
        'TlsPoints' => $tlsRemaining === null ? '0' : '1',
        'TlsRemaining' => (float) ($tlsRemaining ?? 0),
    ];
}

/**
 * Answer every ClickHouse read with these rows from now on. The fake is
 * registered once and reads the rows at request time, because a second
 * `Http::fake()` for the same URL never takes over from the first.
 *
 * @param  list<array<string, mixed>>  $rows
 */
function fakeUptimeRuns(array $rows): void
{
    $first = ! app()->bound('test.uptime-rows');
    app()->instance('test.uptime-rows', $rows);

    if ($first) {
        Http::fake(['127.0.0.1:8123/*' => fn () => Http::response(implode('', array_map(
            fn (array $row): string => json_encode($row)."\n",
            app('test.uptime-rows'),
        )))]);
    }
}

function evaluateUptime(): array
{
    return app(UptimeEvaluator::class)->evaluate();
}

beforeEach(function () {
    config([
        'clickhouse.host' => '127.0.0.1',
        'clickhouse.port' => 8123,
        'uptime.min_regions' => 2,
        'uptime.probes' => [
            ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 1, 'token_hash' => str_repeat('a', 64)],
            ['name' => 'us-1', 'region' => 'us-east', 'shard' => 0, 'shards' => 1, 'token_hash' => str_repeat('b', 64)],
        ],
    ]);

    $this->travelTo(CarbonImmutable::parse('2026-12-18 12:00:30', 'UTC'));
    Notification::fake();

    $this->team = Team::factory()->create(['slug' => 'acme']);
    $this->project = Project::factory()->forTeam($this->team)->create(['name' => 'Shop', 'slug' => 'shop']);
    $this->check = UptimeCheck::factory()->create([
        'project_id' => $this->project->id,
        'name' => 'Checkout API',
        'url' => 'https://api.shop.example/health',
    ]);
    $this->channel = NotificationChannel::factory()->for($this->team)->withUptimeEvents()->create();
});

/**
 * Both regions failing twice in a row with a 503.
 *
 * @return list<array<string, mixed>>
 */
function bothRegionsDown(UptimeCheck $check): array
{
    return [
        uptimeRow($check, 'eu-west', [[30, false, 'status', 503, 'HTTP 503'], [90, false, 'status', 503, 'HTTP 503']]),
        uptimeRow($check, 'us-east', [[25, false, 'status', 503, 'HTTP 503'], [85, false, 'status', 503, 'HTTP 503']]),
    ];
}

it('opens an incident, records uptime_down once and notifies the uptime channels', function () {
    $issuesOnly = NotificationChannel::factory()->for($this->team)->withIssueEvents()->create();
    fakeUptimeRuns(bothRegionsDown($this->check));

    expect(evaluateUptime())->toMatchArray(['checks' => 1, 'changed' => 1, 'events' => 1]);

    $check = $this->check->fresh();
    $incident = UptimeIncident::query()->sole();
    $event = AlertEvent::query()->sole();

    expect($check->state)->toBe(UptimeState::Down)
        ->and($check->failing_regions)->toBe(['eu-west', 'us-east'])
        ->and($check->last_status_code)->toBe(503)
        ->and($incident->cause)->toBe(UptimeCause::Status)
        ->and($incident->regions)->toBe(['eu-west', 'us-east'])
        ->and($incident->ended_at)->toBeNull()
        ->and($event->type)->toBe(AlertEventType::UptimeDown)
        ->and($event->uptime_check_id)->toBe($this->check->id)
        ->and($event->alert_rule_id)->toBeNull()
        ->and($event->dedupe_key)->toBe("uptime:{$this->check->id}:{$incident->id}:down");

    Notification::assertSentOnDemandTimes(AlertNotification::class, 1);
    Notification::assertSentOnDemand(AlertNotification::class, fn (AlertNotification $notification): bool => $notification->channelId === $this->channel->id);
    Notification::assertSentOnDemand(AlertNotification::class, fn (AlertNotification $notification): bool => $notification->channelId !== $issuesOnly->id);

    // The next tick sees the same failures: no second incident, no second event.
    $this->travel(1)->minute();
    fakeUptimeRuns(bothRegionsDown($this->check));
    evaluateUptime();

    expect(UptimeIncident::query()->count())->toBe(1)
        ->and(AlertEvent::query()->count())->toBe(1);
    Notification::assertSentOnDemandTimes(AlertNotification::class, 1);
});

it('closes the incident and records uptime_recovered when every region passes again', function () {
    fakeUptimeRuns(bothRegionsDown($this->check));
    evaluateUptime();

    $this->travel(3)->minutes();
    fakeUptimeRuns([
        uptimeRow($this->check, 'eu-west', [[20, true], [80, false, 'status', 503]]),
        uptimeRow($this->check, 'us-east', [[15, true], [75, false, 'status', 503]]),
    ]);
    evaluateUptime();

    $incident = UptimeIncident::query()->sole();
    $recovered = AlertEvent::query()->where('type', AlertEventType::UptimeRecovered)->sole();

    expect($this->check->fresh()->state)->toBe(UptimeState::Up)
        ->and($incident->ended_at)->not->toBeNull()
        ->and($recovered->context['duration_seconds'])->toBe(180)
        ->and(AlertMessage::fromEvent($recovered)->title)->toBe('[RECOVERED] Checkout API after 3 min');

    Notification::assertSentOnDemandTimes(AlertNotification::class, 2);
});

it('keeps the incident open while degraded and records nothing for one region failing', function () {
    fakeUptimeRuns([
        uptimeRow($this->check, 'eu-west', [[30, false, 'transport', null, 'timeout'], [90, false, 'transport', null, 'timeout']]),
        uptimeRow($this->check, 'us-east', [[25, true], [85, true]]),
    ]);
    evaluateUptime();

    expect($this->check->fresh()->state)->toBe(UptimeState::Degraded)
        ->and(UptimeIncident::query()->count())->toBe(0)
        ->and(AlertEvent::query()->count())->toBe(0);
});

it('records but does not send the events of a muted check', function () {
    $this->check->update(['muted_until' => now()->addHour()]);
    fakeUptimeRuns(bothRegionsDown($this->check));

    evaluateUptime();

    expect(AlertEvent::query()->count())->toBe(1);
    Notification::assertNothingSent();
});

it('skips the tick on an overloaded ClickHouse, keeping every state', function () {
    $this->check->forceFill(['state' => UptimeState::Down])->save();
    Http::fake(['127.0.0.1:8123/*' => Http::response('Code: 202. DB::Exception: Too many simultaneous queries', 503)]);

    expect(evaluateUptime())->toMatchArray(['skipped' => true, 'checks' => 0]);
    expect($this->check->fresh()->state)->toBe(UptimeState::Down);
});

it('never reads ClickHouse with no enabled checks, and leaves paused ones alone', function () {
    Http::fake();
    $this->check->forceFill(['enabled' => false, 'state' => UptimeState::Unknown])->save();

    expect(evaluateUptime())->toMatchArray(['checks' => 0]);
    Http::assertNothingSent();
});

it('reads only the checks\' projects, inside a bounded window, with every value bound', function () {
    fakeUptimeRuns([]);

    evaluateUptime();

    Http::assertSent(function (Request $request): bool {
        $query = clickHouseQuery($request);

        return str_contains(clickHouseStatement($request), 'ProjectId IN {projectIds:Array(String)}')
            && $query['param_projectIds'] === "['{$this->project->id}']"
            && $query['param_service'] === 'uptime'
            && $query['param_to'] === '2026-12-18 12:00:31'
            && $query['param_from'] === '2026-12-18 11:48:00';
    });

    // No runs at all: unknown, never down.
    expect($this->check->fresh()->state)->toBe(UptimeState::Unknown);
});

it('discards a region\'s votes in a minute its canaries failed', function () {
    $status = app(ProbeStatus::class);
    $now = CarbonImmutable::now('UTC')->getTimestamp();
    $status->canary('eu-west', $now - 30, false, 'eu-1|canary-a|1');
    $status->canary('eu-west', $now - 90, false, 'eu-1|canary-a|2');

    fakeUptimeRuns(bothRegionsDown($this->check));
    evaluateUptime();

    expect($this->check->fresh()->state)->toBe(UptimeState::Unknown)
        ->and(UptimeIncident::query()->count())->toBe(0);
});

it('warns once per certificate at the smallest threshold crossed', function () {
    $twoDays = 2 * 86_400;
    $rows = fn (): array => [
        uptimeRow($this->check, 'eu-west', [[30, true], [90, true]], $twoDays),
        uptimeRow($this->check, 'us-east', [[25, true], [85, true]], $twoDays + 5),
    ];

    fakeUptimeRuns($rows());
    evaluateUptime();

    $this->travel(1)->minute();
    fakeUptimeRuns($rows());
    evaluateUptime();

    $event = AlertEvent::query()->sole();

    expect($event->type)->toBe(AlertEventType::UptimeTlsExpiring)
        ->and($event->context['threshold_days'])->toBe(3)
        ->and($event->context['days_left'])->toBe(1)
        ->and($this->check->fresh()->tls_expires_at)->not->toBeNull()
        ->and(AlertMessage::fromEvent($event)->title)->toBe('[TLS] Checkout API expires in 1 day');
});

it('renders a down event for every channel the same way', function () {
    fakeUptimeRuns(bothRegionsDown($this->check));
    evaluateUptime();

    $message = AlertMessage::fromEvent(AlertEvent::query()->sole());

    expect($message->title)->toBe('[DOWN] Checkout API')
        ->and($message->headline)->toBe('Checkout API is down from eu-west and us-east: it answered HTTP 503.')
        ->and($message->state)->toBe('down')
        ->and($message->url)->toBe(route('uptime.show', ['current_team' => 'acme', 'uptimeCheck' => $this->check->id]))
        ->and($message->facts)->toMatchArray([
            'Check' => 'Checkout API',
            'URL' => 'GET https://api.shop.example/health',
            'Regions' => 'eu-west, us-east',
            'Status' => 'HTTP 503',
        ])
        ->and($message->payload['uptime'])->toMatchArray([
            'url' => 'https://api.shop.example/health',
            'state' => 'down',
            'regions' => ['eu-west', 'us-east'],
            'cause' => 'status',
            'status_code' => 503,
        ])
        ->and($message->payload['uptime']['incident'])->toBe([
            'id' => UptimeIncident::query()->sole()->id,
            'started_at' => UptimeIncident::query()->sole()->started_at->utc()->toIso8601ZuluString(),
            'duration_seconds' => null,
        ])
        ->and($message->payload['issue'])->toBeNull()
        ->and($message->payload['reading'])->toBeNull();
});

it('starts the incident at the first failed run, not at the tick that noticed', function () {
    $this->check->forceFill(['created_at' => now()->subHour()])->saveQuietly();
    fakeUptimeRuns(bothRegionsDown($this->check));

    evaluateUptime();

    // eu-west failed at -30 s and -90 s, us-east at -25 s and -85 s.
    expect(UptimeIncident::query()->sole()->started_at->getTimestamp())
        ->toBe(CarbonImmutable::now('UTC')->getTimestamp() - 90);
});

it('never starts an incident before the last one ended', function () {
    $this->check->forceFill(['created_at' => now()->subHour()])->saveQuietly();
    UptimeIncident::factory()->for($this->check, 'check')->create([
        'started_at' => now()->subMinutes(10),
        'ended_at' => now()->subSeconds(40),
    ]);
    fakeUptimeRuns(bothRegionsDown($this->check));

    evaluateUptime();

    expect(UptimeIncident::query()->whereNull('ended_at')->sole()->started_at->getTimestamp())
        ->toBe(CarbonImmutable::now('UTC')->getTimestamp() - 40);
});

it('leaves updated_at alone: a verdict is not an edit', function () {
    $this->check->forceFill(['updated_at' => now()->subDay()])->saveQuietly();
    $before = $this->check->fresh()->updated_at->getTimestamp();
    fakeUptimeRuns(bothRegionsDown($this->check));

    evaluateUptime();

    expect($this->check->fresh()->state)->toBe(UptimeState::Down)
        ->and($this->check->fresh()->updated_at->getTimestamp())->toBe($before);
});

it('reads the fleet in batches, and a batch it cannot read keeps only its own checks', function () {
    config(['uptime.checks_per_read' => 1]);

    $otherProject = Project::factory()->forTeam($this->team)->create();
    $other = UptimeCheck::factory()->create(['project_id' => $otherProject->id, 'state' => UptimeState::Up]);
    $this->check->forceFill(['state' => UptimeState::Up])->save();

    $unreadable = (string) $this->project->id;
    $rows = bothRegionsDown($other);

    Http::fake(['127.0.0.1:8123/*' => function (Request $request) use ($unreadable, $rows) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return ($query['param_projectIds'] ?? '') === "['{$unreadable}']"
            ? Http::response('Code: 202. DB::Exception: Too many simultaneous queries', 503)
            : Http::response(implode('', array_map(fn (array $row): string => json_encode($row)."\n", $rows)));
    }]);

    expect(evaluateUptime())->toMatchArray(['skipped' => true, 'unread' => 1, 'checks' => 1, 'changed' => 1])
        ->and($this->check->fresh()->state)->toBe(UptimeState::Up)
        ->and($other->fresh()->state)->toBe(UptimeState::Down);
});

it('splits a project too large for one read into ranges of check ids', function () {
    config(['uptime.checks_per_read' => 2]);

    $checks = [$this->check, ...UptimeCheck::factory()->count(4)->create(['project_id' => $this->project->id])->all()];
    UptimeCheck::factory()->paused()->create(['project_id' => $this->project->id]);
    fakeUptimeRuns(array_merge(...array_map(fn (UptimeCheck $check): array => bothRegionsDown($check), $checks)));

    // Each check judged once, though the fake answers every read with all of them.
    expect(evaluateUptime())->toMatchArray(['checks' => 5, 'changed' => 5, 'unread' => 0]);

    $ranges = Http::recorded()->map(function (array $pair): array {
        parse_str((string) parse_url($pair[0]->url(), PHP_URL_QUERY), $query);

        return [(int) $query['param_firstId'], (int) $query['param_lastId']];
    })->all();

    expect($ranges)->toBe([
        [$checks[0]->id, $checks[1]->id],
        [$checks[2]->id, $checks[3]->id],
        [$checks[4]->id, $checks[4]->id],
    ]);
});

it('ignores runs another project sent under this check\'s id', function () {
    $attacker = Project::factory()->create();
    UptimeCheck::factory()->create(['project_id' => $attacker->id]);
    $this->check->forceFill(['state' => UptimeState::Up])->save();

    fakeUptimeRuns([
        uptimeRow($this->check, 'eu-west', [[30, true], [90, true]]),
        uptimeRow($this->check, 'us-east', [[25, true], [85, true]]),
        ...array_map(fn (array $row): array => [...$row, 'ProjectId' => (string) $attacker->id], bothRegionsDown($this->check)),
    ]);
    evaluateUptime();

    expect($this->check->fresh()->state)->toBe(UptimeState::Up)
        ->and(UptimeIncident::query()->count())->toBe(0);
});

it('says "less than a day" for a certificate in its last hours', function () {
    fakeUptimeRuns([
        uptimeRow($this->check, 'eu-west', [[30, true], [90, true]], 7_200),
        uptimeRow($this->check, 'us-east', [[25, true], [85, true]], 7_200),
    ]);
    evaluateUptime();

    $message = AlertMessage::fromEvent(AlertEvent::query()->sole());

    expect($message->title)->toBe('[TLS] Checkout API expires in less than a day')
        ->and($message->headline)->toEndWith(', in less than a day.');
});

it('mails an uptime event under the check\'s name and URL, without repeating them as facts', function (AlertEventType $type, string $subject, array $context) {
    $event = AlertEvent::factory()->create([
        'team_id' => $this->team->id,
        'alert_rule_id' => null,
        'alert_instance_id' => null,
        'uptime_check_id' => $this->check->id,
        'type' => $type,
        'labels' => [],
        'context' => ['check_name' => 'Checkout API', 'method' => 'GET', 'url' => 'https://api.shop.example/health', 'project_name' => 'Shop', ...$context],
    ]);

    $mail = (new AlertNotification($this->channel->id, $this->channel->type, $event->id))->toMail(new AnonymousNotifiable);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe($subject)
        ->and($mail->viewData['heading'])->toBe('Checkout API')
        ->and($mail->viewData['labels'])->toBe('GET https://api.shop.example/health')
        ->and($mail->viewData['facts'])->not->toHaveKeys(['Check'])
        ->and($mail->viewData['facts'])->not->toHaveKeys(['URL'])
        ->and($mail->viewData['facts'])->toHaveKey('Project')
        ->and($html)->toMatch('/<h1[^>]*>\s*Checkout API\s*<\/h1>/')
        ->toContain('GET https://api.shop.example/health')
        ->toContain('Open the check');
})->with([
    'down' => [AlertEventType::UptimeDown, '[DOWN] Checkout API', ['cause' => 'status', 'status_code' => 503, 'regions' => ['eu-west', 'us-east']]],
    'recovered' => [AlertEventType::UptimeRecovered, '[RECOVERED] Checkout API after 4 min', ['duration_seconds' => 240, 'started_at' => '2026-12-18T11:56:00Z']],
    'tls_expiring' => [AlertEventType::UptimeTlsExpiring, '[TLS] Checkout API expires in 3 days', ['days_left' => 3, 'tls_expires_at' => '2026-12-21T12:00:00Z']],
]);

it('records a heartbeat with what it judged', function () {
    fakeUptimeRuns(bothRegionsDown($this->check));

    evaluateUptime();

    expect(app(UptimeHeartbeat::class)->last())
        ->toBe(['at' => CarbonImmutable::now('UTC')->getTimestamp(), 'judged' => 1, 'unread' => 0]);
});

it('never starts an incident before the check existed', function () {
    fakeUptimeRuns(bothRegionsDown($this->check));

    evaluateUptime();

    expect(UptimeIncident::query()->sole()->started_at->getTimestamp())->toBe($this->check->created_at->getTimestamp());
});
