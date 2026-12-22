<?php

use App\Enums\UptimeState;
use App\Models\Project;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Services\ClickHouse\ClickHouseClient;
use App\Services\ClickHouse\ClickHouseException;
use App\Services\Ingest\MetricWriter;
use App\Services\Ingest\OtlpMetricsMapper;
use App\Services\Metrics\MetricQuery;
use App\Services\Plans\PlanUsage;
use App\Services\Uptime\UptimeEvaluator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/*
 * The uptime SQL against a real server: probe results posted through the
 * real endpoint (fan-out included), read back by `MetricQuery::uptimeRuns()`
 * and `uptimeResponseTimes()`, judged by the evaluator; and an in-box agent's
 * `http_check` rows read by `uptimeAgentChecks()`. A faked HTTP call accepts
 * whatever the statements say — the `Array(String)` run tuples, the sort and
 * slice, the `argMaxIf` over two metrics — so only this proves them.
 *
 * Skipped unless a server is reachable. Rows go under throwaway project ids
 * and are deleted afterwards.
 */
beforeEach(function () {
    $client = app(ClickHouseClient::class);

    try {
        $client->select('SELECT 1 FROM otel_metrics_gauge LIMIT 1');
    } catch (ClickHouseException) {
        $this->markTestSkipped('No ClickHouse with the metrics tables reachable; set CLICKHOUSE_* to run the uptime query test.');
    }

    $this->client = $client;
    $this->now = CarbonImmutable::createFromTimestampUTC(intdiv(time(), 60) * 60 + 30);
    $this->travelTo($this->now);

    config([
        'uptime.min_regions' => 2,
        'uptime.canaries' => [],
        'uptime.probes' => [
            ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 1, 'token_hash' => hash('sha256', 'live-eu')],
            ['name' => 'us-1', 'region' => 'us-east', 'shard' => 0, 'shards' => 1, 'token_hash' => hash('sha256', 'live-us')],
        ],
    ]);

    $base = random_int(7_000_000, 7_999_000);
    $this->projectA = Project::factory()->create(['id' => $base]);
    $this->projectB = Project::factory()->create(['id' => $base + 1]);
    $this->projectIds = [(string) $base, (string) ($base + 1)];
});

afterEach(function () {
    if (! isset($this->client)) {
        return;
    }

    foreach (['otel_metrics_gauge', 'otel_metrics_sum'] as $table) {
        $this->client->execute(sprintf(
            "ALTER TABLE %s DELETE WHERE ProjectId IN ('%s')",
            $table,
            implode("','", $this->projectIds),
        ));
    }
});

/**
 * Post one probe's runs of one target through the real endpoint.
 *
 * @param  list<array{0: int, 1: bool, 2?: int|null}>  $runs  [secondsAgo, up, status]
 */
function postLiveRuns(string $token, string $key, array $runs, ?int $tls = null): void
{
    $now = CarbonImmutable::now('UTC')->getTimestamp();
    $string = fn (string $k, string $v): array => ['key' => $k, 'value' => ['stringValue' => $v]];
    $duration = [];
    $certificate = [];

    foreach ($runs as [$ago, $up, $status]) {
        $attributes = [$string('uptime.target', $key), $string('http.url', 'https://shop.example/health'), $string('uptime.result', $up ? 'up' : 'down')];

        if ($status !== null) {
            $attributes[] = ['key' => 'http.status_code', 'value' => ['intValue' => (string) $status]];
        }

        if (! $up) {
            $attributes[] = $string('uptime.cause', $status === null ? 'transport' : 'status');
            $attributes[] = $string('error.message', $status === null ? 'connection refused' : "HTTP {$status}");
        }

        $duration[] = ['timeUnixNano' => (string) (($now - $ago) * 1_000_000_000), 'asDouble' => $up ? 100.0 + $ago : 10.0, 'attributes' => $attributes];

        if ($tls !== null) {
            $certificate[] = ['timeUnixNano' => (string) (($now - $ago) * 1_000_000_000), 'asInt' => (string) ($tls - $ago), 'attributes' => [$string('uptime.target', $key)]];
        }
    }

    $metrics = [['name' => 'httpcheck.duration', 'unit' => 'ms', 'gauge' => ['dataPoints' => $duration]]];

    if ($certificate !== []) {
        $metrics[] = ['name' => 'httpcheck.tls.cert_remaining', 'unit' => 's', 'gauge' => ['dataPoints' => $certificate]];
    }

    test()->call('POST', '/api/v1/probe/metrics', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        'CONTENT_TYPE' => 'application/json',
    ], (string) json_encode(['resourceMetrics' => [[
        'resource' => ['attributes' => [$string('service.name', 'uptime')]],
        'scopeMetrics' => [['scope' => ['name' => 'bilis-probe'], 'metrics' => $metrics]],
    ]]]))->assertOk()->assertExactJson([]);
}

/**
 * Wait for async inserts to show `$expected` rows, or fail saying so.
 */
function waitForLiveRows(string $table, int $expected): void
{
    $seen = 0;

    for ($attempt = 0; $attempt < 50; $attempt++) {
        $rows = test()->client->select(
            "SELECT count() AS c FROM {$table} WHERE ProjectId IN {p:Array(String)}",
            ['p' => MetricQuery::arrayParameter(test()->projectIds)],
        );

        $seen = (int) $rows[0]['c'];

        if ($seen >= $expected) {
            return;
        }

        usleep(100_000);
    }

    throw new RuntimeException("Timed out waiting for {$expected} rows in {$table}; saw {$seen}.");
}

it('reads the newest runs per check and region, fanned out to both projects, and judges them', function () {
    Notification::fake();

    $shared = ['url' => 'https://shop.example/health'];
    $first = UptimeCheck::factory()->create(['project_id' => $this->projectA->id, ...$shared]);
    $second = UptimeCheck::factory()->create(['project_id' => $this->projectB->id, ...$shared]);

    // Four runs a region; the two newest fail with a 503 in both regions.
    postLiveRuns('live-eu', $first->target_key, [[30, false, 503], [90, false, 503], [150, true, 200], [210, true, 200]], tls: 864_000);
    postLiveRuns('live-us', $first->target_key, [[25, false, 503], [85, false, 503], [145, true, 200], [205, true, 200]], tls: 864_000);

    // 2 regions × 4 runs × (duration + tls) × 2 checks.
    waitForLiveRows('otel_metrics_gauge', 32);

    $runs = app(MetricQuery::class)->uptimeRuns($this->projectIds, Carbon::instance($this->now->subMinutes(12)), Carbon::instance($this->now->addSecond()));

    expect($runs)->toHaveCount(4);

    $eu = collect($runs)->first(fn (array $row): bool => $row['checkId'] === $first->id && $row['region'] === 'eu-west');

    expect($eu['runs'])->toHaveCount(MetricQuery::UPTIME_RUNS_PER_REGION)
        ->and(array_column($eu['runs'], 'at'))->toBe([
            $this->now->getTimestamp() - 30,
            $this->now->getTimestamp() - 90,
            $this->now->getTimestamp() - 150,
        ])
        ->and($eu['runs'][0])->toMatchArray(['up' => false, 'cause' => 'status', 'status' => 503, 'error' => 'HTTP 503'])
        ->and($eu['runs'][2])->toMatchArray(['up' => true, 'status' => 200, 'ms' => 250.0])
        ->and($eu['tlsRemaining'])->toBe(864_000.0 - 30);

    $result = app(UptimeEvaluator::class)->evaluate($this->now);

    expect($result)->toMatchArray(['checks' => 2, 'changed' => 2, 'skipped' => false])
        ->and($first->fresh()->state)->toBe(UptimeState::Down)
        ->and($second->fresh()->state)->toBe(UptimeState::Down)
        ->and(UptimeIncident::query()->count())->toBe(2)
        // The newest run's time (us-east, 25 s ago) plus the shortest lifetime reported (eu-west's).
        ->and($first->fresh()->tls_expires_at->getTimestamp())->toBe($this->now->getTimestamp() - 25 + 864_000 - 30);

    $chart = app(MetricQuery::class)->uptimeResponseTimes([(string) $this->projectA->id], $first->id, Carbon::instance($this->now->subHour()), Carbon::instance($this->now));

    expect($chart['unavailable'])->toBeFalse()
        ->and(array_keys($chart['regions']))->toEqualCanonicalizing(['eu-west', 'us-east'])
        ->and($chart['regions']['eu-west']['failures'])->not->toBeEmpty();

    $latest = app(MetricQuery::class)->uptimeLatestRuns([(string) $this->projectA->id], $first->id, Carbon::instance($this->now->subDays(7)), Carbon::instance($this->now));

    expect($latest['unavailable'])->toBeFalse()
        ->and(array_keys($latest['regions']))->toBe(['eu-west', 'us-east'])
        ->and($latest['regions']['eu-west'])->toMatchArray(['up' => false, 'status' => 503, 'at' => $this->now->getTimestamp() - 30]);

    // One part of an oversized project: only the checks in its id range.
    $part = app(MetricQuery::class)->uptimeRuns($this->projectIds, Carbon::instance($this->now->subMinutes(12)), Carbon::instance($this->now->addSecond()), [$second->id, $second->id]);

    expect($part)->toHaveCount(2)
        ->and(array_unique(array_column($part, 'checkId')))->toBe([$second->id])
        ->and(array_unique(array_column($part, 'projectId')))->toBe([$this->projectB->id]);
});

it('reads a status page\'s trace: successful runs only, per check, from the project that owns it', function () {
    $check = UptimeCheck::factory()->create(['project_id' => $this->projectA->id, 'url' => 'https://shop.example/health']);
    UptimeCheck::factory()->create(['project_id' => $this->projectB->id, 'url' => 'https://shop.example/health']);

    // Each up run took 100 ms plus its age, so 190 and 180 share a minute.
    postLiveRuns('live-eu', $check->target_key, [[30, false, 503], [90, true, 200]]);
    postLiveRuns('live-us', $check->target_key, [[80, true, 200]]);
    waitForLiveRows('otel_metrics_gauge', 6);

    $read = fn (array $projectByCheck): ?array => app(MetricQuery::class)->uptimeTrace($projectByCheck, 60, Carbon::instance($this->now->subHour()), Carbon::instance($this->now));
    $minute = intdiv($this->now->getTimestamp() - 90, 60) * 60;

    expect($read([$check->id => (string) $this->projectA->id]))->toBe([$check->id => [$minute => 185.0]])
        ->and($read([$check->id => (string) $this->projectB->id]))->toBe([]);
});

it('lists an in-box agent\'s checks and never mistakes them for probe runs', function () {
    $now = $this->now->getTimestamp();
    $ns = fn (int $seconds): string => (string) ($seconds * 1_000_000_000);
    $kv = fn (string $k, string $v): array => ['key' => $k, 'value' => ['stringValue' => $v]];

    // What `http_check` writes: a duration gauge, a status sum on the class it got, an error sum without one.
    $export = ['resourceMetrics' => [[
        'resource' => ['attributes' => [$kv('service.name', 'uptime'), $kv('host.name', 'web-1')]],
        'scopeMetrics' => [['metrics' => [
            ['name' => 'httpcheck.duration', 'unit' => 'ms', 'gauge' => ['dataPoints' => [
                ['timeUnixNano' => $ns($now - 60), 'asInt' => '12', 'attributes' => [$kv('http.url', 'http://localhost:8080/up')]],
                ['timeUnixNano' => $ns($now - 60), 'asInt' => '3', 'attributes' => [$kv('http.url', 'http://localhost:9000/health')]],
            ]]],
            ['name' => 'httpcheck.status', 'sum' => ['aggregationTemporality' => 2, 'dataPoints' => [
                ['timeUnixNano' => $ns($now - 60), 'asInt' => '1', 'attributes' => [$kv('http.url', 'http://localhost:8080/up'), ['key' => 'http.status_code', 'value' => ['intValue' => '200']], $kv('http.status_class', '2xx')]],
            ]]],
            ['name' => 'httpcheck.error', 'sum' => ['aggregationTemporality' => 2, 'dataPoints' => [
                ['timeUnixNano' => $ns($now - 60), 'asInt' => '1', 'attributes' => [$kv('http.url', 'http://localhost:9000/health'), $kv('error.message', 'connection refused')]],
            ]]],
        ]]],
    ]]];

    app(MetricWriter::class)->write((new OtlpMetricsMapper)->map($export, (string) $this->projectA->id)->rows);
    waitForLiveRows('otel_metrics_gauge', 2);
    waitForLiveRows('otel_metrics_sum', 2);

    $result = app(MetricQuery::class)->uptimeAgentChecks($this->projectIds, Carbon::instance($this->now->subDay()), Carbon::instance($this->now));
    $byUrl = collect($result['checks'])->keyBy('url');

    expect($result['unavailable'])->toBeFalse()
        ->and($byUrl)->toHaveCount(2)
        ->and($byUrl['http://localhost:8080/up'])->toMatchArray(['host' => 'web-1', 'ms' => 12.0, 'status' => 200, 'failing' => false, 'error' => ''])
        ->and($byUrl['http://localhost:9000/health'])->toMatchArray(['failing' => true, 'error' => 'connection refused', 'status' => null]);

    // No `uptime.check_id`: the evaluator's read never sees them.
    expect(app(MetricQuery::class)->uptimeRuns($this->projectIds, Carbon::instance($this->now->subHour()), Carbon::instance($this->now)))->toBe([]);
});

it('keeps a check id forged with another project\'s key apart, and meters a team\'s own "uptime" service', function () {
    $now = $this->now->getTimestamp();
    $check = UptimeCheck::factory()->create(['project_id' => $this->projectA->id, 'url' => 'https://shop.example/health']);
    $kv = fn (string $k, string $v): array => ['key' => $k, 'value' => ['stringValue' => $v]];
    $point = fn (array $attributes): array => ['gauge' => ['dataPoints' => [['timeUnixNano' => (string) (($now - 30) * 1_000_000_000), 'asDouble' => 1.0, 'attributes' => $attributes]]]];

    postLiveRuns('live-eu', $check->target_key, [[30, true, 200]]);
    app(MetricWriter::class)->write((new OtlpMetricsMapper)->map(['resourceMetrics' => [[
        'resource' => ['attributes' => [$kv('service.name', 'uptime'), $kv('probe.region', 'eu-west')]],
        'scopeMetrics' => [['metrics' => [
            ['name' => 'httpcheck.duration', ...$point([$kv('uptime.check_id', (string) $check->id), $kv('uptime.result', 'down')])],
            ['name' => 'orders.count', ...$point([])],
        ]]],
    ]]], (string) $this->projectB->id)->rows);
    waitForLiveRows('otel_metrics_gauge', 3);

    $runs = collect(app(MetricQuery::class)->uptimeRuns($this->projectIds, Carbon::instance($this->now->subMinutes(12)), Carbon::instance($this->now->addSecond())))->keyBy('projectId');

    expect($runs)->toHaveCount(2)
        ->and(array_column($runs[$this->projectA->id]['runs'], 'up'))->toBe([true]);

    // Only `orders.count` is metered.
    $usage = app(PlanUsage::class)->forTeam($this->projectB->team, [(string) $this->projectB->id]);

    expect($usage['metricPoints']['used'])->toBe(1);
});
