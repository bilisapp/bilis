<?php

use App\Models\Project;
use App\Models\ProjectApiKey;
use App\Models\UptimeCheck;
use App\Services\Uptime\ProbeStatus;
use App\Services\Uptime\ProbeTargets;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;

const PROBE_TOKEN = 'bilisprobe_eu1-test-token';
const PROBE_TOKEN_US = 'bilisprobe_us1-test-token';

beforeEach(function () {
    config([
        'clickhouse.host' => '127.0.0.1',
        'clickhouse.port' => 8123,
        'uptime.probes' => [
            ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 1, 'token_hash' => hash('sha256', PROBE_TOKEN)],
            ['name' => 'us-1', 'region' => 'us-east', 'shard' => 0, 'shards' => 1, 'token_hash' => hash('sha256', PROBE_TOKEN_US)],
        ],
        'uptime.canaries' => ['https://canary.example/204'],
        'uptime.timeout' => 10,
    ]);
});

/**
 * One OTLP/JSON export of probe runs, as the Go probe writes it.
 *
 * @param  list<array{key: string, result?: string, status?: int|null, ms?: float, cause?: string, error?: string, tls?: int}>  $runs
 * @return array<string, mixed>
 */
function probeExport(array $runs, int $at = 1_800_000_000): array
{
    $string = fn (string $key, string $value): array => ['key' => $key, 'value' => ['stringValue' => $value]];
    $duration = [];
    $tls = [];

    foreach ($runs as $run) {
        $attributes = [
            $string('uptime.target', $run['key']),
            $string('http.url', 'https://example.com/health'),
            $string('http.method', 'GET'),
            $string('uptime.result', $run['result'] ?? 'up'),
        ];

        if (($run['status'] ?? 200) !== null) {
            $attributes[] = ['key' => 'http.status_code', 'value' => ['intValue' => (string) ($run['status'] ?? 200)]];
        }

        if (isset($run['cause'])) {
            $attributes[] = $string('uptime.cause', $run['cause']);
            $attributes[] = $string('error.message', $run['error'] ?? '');
        }

        $duration[] = ['timeUnixNano' => (string) ($at * 1_000_000_000), 'asDouble' => $run['ms'] ?? 120.5, 'attributes' => $attributes];

        if (isset($run['tls'])) {
            $tls[] = ['timeUnixNano' => (string) ($at * 1_000_000_000), 'asInt' => (string) $run['tls'], 'attributes' => [$string('uptime.target', $run['key'])]];
        }
    }

    $metrics = [['name' => 'httpcheck.duration', 'unit' => 'ms', 'gauge' => ['dataPoints' => $duration]]];

    if ($tls !== []) {
        $metrics[] = ['name' => 'httpcheck.tls.cert_remaining', 'unit' => 's', 'gauge' => ['dataPoints' => $tls]];
    }

    return ['resourceMetrics' => [[
        'resource' => ['attributes' => [
            $string('service.name', 'something-else'),
            $string('probe.region', 'spoofed-region'),
        ]],
        'scopeMetrics' => [['scope' => ['name' => 'bilis-probe'], 'metrics' => $metrics]],
    ]]];
}

/**
 * @param  array<string, mixed>  $payload
 */
function postProbeResults(array $payload, string $token = PROBE_TOKEN): TestResponse
{
    return test()->call('POST', '/api/v1/probe/metrics', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        'CONTENT_TYPE' => 'application/json',
    ], (string) json_encode($payload));
}

/**
 * The gauge rows the probe endpoint inserted.
 *
 * @return list<array<string, mixed>>
 */
function insertedGauges(): array
{
    $rows = [];

    Http::assertSent(function (Request $request) use (&$rows) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        if (($query['query'] ?? '') === 'INSERT INTO otel_metrics_gauge FORMAT JSONEachRow') {
            $rows = [...$rows, ...insertedRows($request)];
        }

        return true;
    });

    return $rows;
}

describe('GET /api/v1/probe/config', function () {
    it('encodes headers as an object even when there are none', function () {
        // The probe decodes them into a Go map: one `[]` refuses the whole document.
        config(['uptime.canaries' => ['https://canary.example/ok']]);
        UptimeCheck::factory()->create(['headers' => null]);

        $body = $this->getJson('/api/v1/probe/config', ['Authorization' => 'Bearer '.PROBE_TOKEN])->assertOk()->getContent();

        expect(json_decode((string) $body)->targets)->toHaveCount(2)
            ->each(fn ($target) => $target->headers->toBeObject());
    });

    it('refuses a missing or unknown token, and a project API key', function () {
        $project = Project::factory()->create();
        ProjectApiKey::factory()->forProject($project)->withPlainKey('bilis_'.str_repeat('k', 40))->create();

        $this->getJson('/api/v1/probe/config')->assertUnauthorized();
        $this->getJson('/api/v1/probe/config', ['Authorization' => 'Bearer nope'])->assertUnauthorized();
        $this->getJson('/api/v1/probe/config', ['Authorization' => 'Bearer bilis_'.str_repeat('k', 40)])->assertUnauthorized();
    });

    it('lists each unique enabled target once, plus the canaries', function () {
        $shared = ['url' => 'https://shop.example/health', 'method' => 'GET', 'interval' => 60, 'validations' => [['type' => 'contains', 'value' => 'ok']]];
        $first = UptimeCheck::factory()->create($shared);
        $second = UptimeCheck::factory()->create($shared);
        $other = UptimeCheck::factory()->create(['url' => 'https://api.example/ping', 'interval' => 300, 'headers' => ['X-Token' => 'secret']]);
        UptimeCheck::factory()->paused()->create(['url' => 'https://paused.example/']);

        expect($first->target_key)->toBe($second->target_key);

        $response = $this->getJson('/api/v1/probe/config', ['Authorization' => 'Bearer '.PROBE_TOKEN])
            ->assertOk()
            ->assertHeader('ETag')
            ->assertJsonPath('probe', ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 1])
            ->assertJsonPath('poll_interval', 60);

        $targets = collect($response->json('targets'));
        $canaries = $targets->where('canary', true);
        $checks = $targets->where('canary', false);

        expect($canaries)->toHaveCount(1)
            ->and($canaries->first()['key'])->toBe(ProbeTargets::canaryKey('https://canary.example/204'))
            ->and($checks)->toHaveCount(2)
            ->and($checks->pluck('key')->all())->toEqualCanonicalizing([$first->target_key, $other->target_key])
            ->and($checks->firstWhere('key', $other->target_key))->toMatchArray([
                'url' => 'https://api.example/ping',
                'interval' => 300,
                'timeout' => 10,
                'headers' => ['X-Token' => 'secret'],
            ])
            ->and($checks->firstWhere('key', $first->target_key)['validations'])->toBe([['type' => 'contains', 'value' => 'ok']]);
    });

    it('answers 304 to a matching ETag and a new body when a target changes', function () {
        $check = UptimeCheck::factory()->create();
        $headers = ['Authorization' => 'Bearer '.PROBE_TOKEN];

        $etag = $this->getJson('/api/v1/probe/config', $headers)->assertOk()->headers->get('ETag');

        $this->getJson('/api/v1/probe/config', [...$headers, 'If-None-Match' => $etag])->assertStatus(304);

        $check->update(['url' => 'https://changed.example/']);

        $this->getJson('/api/v1/probe/config', [...$headers, 'If-None-Match' => $etag])
            ->assertOk()
            ->assertJsonFragment(['url' => 'https://changed.example/']);
    });

    it('answers an unchanged poll from the cheap version, without building the document', function () {
        $check = UptimeCheck::factory()->create();
        $headers = ['Authorization' => 'Bearer '.PROBE_TOKEN];

        // Too soon after the edit to trust the version: the tag is the body's.
        $fresh = $this->getJson('/api/v1/probe/config', $headers)->assertOk()->headers->get('ETag');
        expect($fresh)->not->toStartWith('"v2-');

        $this->travel(10)->seconds();

        // Settled: a content tag is answered once more in full, with the version tag…
        $etag = $this->getJson('/api/v1/probe/config', [...$headers, 'If-None-Match' => $fresh])->assertOk()->headers->get('ETag');
        expect($etag)->toStartWith('"v2-');

        // …which then answers 304 without selecting a single check's request.
        DB::enableQueryLog();
        $this->getJson('/api/v1/probe/config', [...$headers, 'If-None-Match' => $etag])->assertStatus(304);
        expect(collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql): bool => str_contains($sql, 'headers')))->toBeEmpty();
        DB::disableQueryLog();

        // A verdict does not move it; an edit, a pause and a delete each do.
        $check->timestamps = false;
        $check->forceFill(['state' => 'down', 'last_checked_at' => now()])->save();
        $check->timestamps = true;
        $this->getJson('/api/v1/probe/config', [...$headers, 'If-None-Match' => $etag])->assertStatus(304);

        $this->travel(10)->seconds();
        $check->update(['enabled' => false]);
        $this->travel(10)->seconds();
        $paused = $this->getJson('/api/v1/probe/config', [...$headers, 'If-None-Match' => $etag])->assertOk();
        expect(collect($paused->json('targets'))->where('canary', false))->toBeEmpty();

        $check->delete();
        $this->getJson('/api/v1/probe/config', [...$headers, 'If-None-Match' => $paused->headers->get('ETag')])->assertOk();
    });

    it('keys a target by a secret, so the key in a stored row says nothing about a header', function () {
        $check = UptimeCheck::factory()->create(['headers' => ['Authorization' => 'Bearer hunter2']]);
        $key = $check->target_key;

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        expect($key)->toMatch('/^[0-9a-f]{64}$/')
            ->and(UptimeCheck::targetKeyFor($check))->not->toBe($key);
    });

    it('splits targets between the shards of a region', function () {
        config(['uptime.probes' => [
            ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 2, 'token_hash' => hash('sha256', PROBE_TOKEN)],
            ['name' => 'eu-2', 'region' => 'eu-west', 'shard' => 1, 'shards' => 2, 'token_hash' => hash('sha256', PROBE_TOKEN_US)],
        ]]);

        $keys = UptimeCheck::factory()->count(12)->create()->pluck('target_key')->all();

        $first = collect($this->getJson('/api/v1/probe/config', ['Authorization' => 'Bearer '.PROBE_TOKEN])->json('targets'))->where('canary', false)->pluck('key');
        $second = collect($this->getJson('/api/v1/probe/config', ['Authorization' => 'Bearer '.PROBE_TOKEN_US])->json('targets'))->where('canary', false)->pluck('key');

        expect($first->intersect($second))->toBeEmpty()
            ->and($first->merge($second)->all())->toEqualCanonicalizing($keys);
    });
});

describe('POST /api/v1/probe/metrics', function () {
    it('writes one row per subscribing check, in that check\'s project, stamped from what Bilis knows', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

        $first = UptimeCheck::factory()->create(['url' => 'https://shop.example/health']);
        $second = UptimeCheck::factory()->create(['url' => 'https://shop.example/health']);

        postProbeResults(probeExport([['key' => $first->target_key, 'tls' => 2_592_000]]))
            ->assertOk()
            ->assertExactJson([]);

        $rows = insertedGauges();

        expect($rows)->toHaveCount(4)
            ->and(array_unique(array_column($rows, 'ProjectId')))->toEqualCanonicalizing([(string) $first->project_id, (string) $second->project_id])
            ->and(array_unique(array_column($rows, 'ServiceName')))->toBe(['uptime']);

        foreach ($rows as $row) {
            $check = (string) $row['ProjectId'] === (string) $first->project_id ? $first : $second;

            expect($row['Attributes']['uptime.check_id'])->toBe((string) $check->id)
                ->and($row['ResourceAttributes']['service.name'])->toBe('uptime')
                // From the token, never the payload's spoofed value.
                ->and($row['ResourceAttributes']['probe.region'])->toBe('eu-west')
                ->and($row['ResourceAttributes']['probe.name'])->toBe('eu-1');
        }
    });

    it('rejects a point for an unknown target by count, never with a 400', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

        $check = UptimeCheck::factory()->create();

        postProbeResults(probeExport([['key' => $check->target_key], ['key' => str_repeat('f', 64)]]))
            ->assertOk()
            ->assertJsonPath('partialSuccess.rejectedDataPoints', 1);

        expect(insertedGauges())->toHaveCount(1);
    });

    it('records canary results for the region and never stores them', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

        $canary = ProbeTargets::canaryKey('https://canary.example/204');
        $at = 1_800_000_000;

        postProbeResults(probeExport([['key' => $canary, 'result' => 'down', 'cause' => 'transport', 'status' => null, 'error' => 'timeout']], $at))
            ->assertOk()
            ->assertExactJson([]);

        Http::assertNothingSent();

        $status = app(ProbeStatus::class);

        expect($status->canariesFailed('eu-west', $at))->toBeTrue()
            ->and($status->canariesFailed('us-east', $at))->toBeFalse()
            ->and($status->lastSeen('eu-1'))->not->toBeNull();
    });

    it('answers 503 with Retry-After when ClickHouse fails', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response('Code: 202. DB::Exception: Too many simultaneous queries', 503)]);

        $check = UptimeCheck::factory()->create();

        postProbeResults(probeExport([['key' => $check->target_key]]))
            ->assertStatus(503)
            ->assertHeader('Retry-After', '5');
    });

    it('answers 503 with Retry-After when the check lookup cannot reach the database', function () {
        Http::fake();
        $key = UptimeCheck::factory()->create()->target_key;
        Schema::drop('uptime_checks');

        postProbeResults(probeExport([['key' => $key]]))
            ->assertStatus(503)
            ->assertHeader('Retry-After', '5');

        Http::assertNothingSent();
    });

    it('stores no metric but the two a probe reports', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

        $check = UptimeCheck::factory()->create();
        $export = probeExport([['key' => $check->target_key]]);
        $metric = $export['resourceMetrics'][0]['scopeMetrics'][0]['metrics'][0];
        $export['resourceMetrics'][0]['scopeMetrics'][0]['metrics'][] = [...$metric, 'name' => 'orders.revenue'];
        $export['resourceMetrics'][0]['scopeMetrics'][0]['metrics'][] = [
            'name' => 'httpcheck.status',
            'sum' => ['aggregationTemporality' => 2, 'dataPoints' => $metric['gauge']['dataPoints']],
        ];

        postProbeResults($export)
            ->assertOk()
            ->assertJsonPath('partialSuccess.rejectedDataPoints', 2)
            ->assertJsonPath('partialSuccess.errorMessage', 'Some data points were not a probe result for a known target and were skipped.');

        expect(array_column(insertedGauges(), 'MetricName'))->toBe(['httpcheck.duration']);
    });

    it('counts a canary run once when the probe re-sends a batch that got a 503', function () {
        Http::fake(['127.0.0.1:8123/*' => Http::response('Code: 202. DB::Exception: Too many simultaneous queries', 503)]);

        $at = 1_800_000_000;
        $canary = fn (string $url): string => ProbeTargets::canaryKey($url);
        $batch = probeExport([
            ['key' => UptimeCheck::factory()->create()->target_key],
            ['key' => $canary('https://a.example'), 'result' => 'down', 'cause' => 'transport', 'status' => null],
        ], $at);

        postProbeResults($batch)->assertStatus(503);
        postProbeResults($batch)->assertStatus(503);

        // One failed, one passed: a tie, not a majority — unless the retry counted twice.
        postProbeResults(probeExport([['key' => $canary('https://b.example')]], $at))->assertOk();

        expect(app(ProbeStatus::class)->canariesFailed('eu-west', $at))->toBeFalse();
    });

    it('refuses a project API key', function () {
        Http::fake();

        $project = Project::factory()->create();
        ProjectApiKey::factory()->forProject($project)->withPlainKey('bilis_'.str_repeat('p', 40))->create();
        $check = UptimeCheck::factory()->create(['project_id' => $project->id]);

        postProbeResults(probeExport([['key' => $check->target_key]]), 'bilis_'.str_repeat('p', 40))->assertUnauthorized();

        Http::assertNothingSent();
    });

    it('is not reachable on the customer metrics endpoint with a probe token', function () {
        Http::fake();

        $this->call('POST', '/api/v1/metrics', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.PROBE_TOKEN,
            'CONTENT_TYPE' => 'application/json',
        ], '{}')->assertUnauthorized();
    });
});

it('accepts an export captured from the real bilis-probe binary', function () {
    Http::fake(['127.0.0.1:8123/*' => Http::response('')]);

    // tests/Fixtures/uptime/probe-export.json: `probe/` run against a fake Bilis
    // handing out targets keyed a…, b… and c… (one up, one 503, one with a
    // JSON-path assertion) and one canary that cannot connect.
    $keys = ['up' => str_repeat('a', 64), 'down' => str_repeat('b', 64), 'json' => str_repeat('c', 64)];
    $checks = [];

    foreach ($keys as $name => $key) {
        $checks[$name] = UptimeCheck::factory()->create();
        DB::table('uptime_checks')->where('id', $checks[$name]->id)->update(['target_key' => $key]);
    }

    $this->call('POST', '/api/v1/probe/metrics', [], [], [], [
        'HTTP_AUTHORIZATION' => 'Bearer '.PROBE_TOKEN,
        'CONTENT_TYPE' => 'application/json',
    ], (string) file_get_contents(base_path('tests/Fixtures/uptime/probe-export.json')))
        ->assertOk()
        ->assertExactJson([]);

    $rows = collect(insertedGauges())->keyBy(fn (array $row): string => $row['Attributes']['uptime.check_id']);

    expect($rows)->toHaveCount(3)
        ->and($rows[(string) $checks['up']->id]['Attributes'])->toMatchArray(['uptime.result' => 'up', 'http.status_code' => '200'])
        ->and($rows[(string) $checks['down']->id]['Attributes'])->toMatchArray(['uptime.result' => 'down', 'uptime.cause' => 'status', 'error.message' => 'HTTP 503'])
        ->and($rows[(string) $checks['down']->id]['MetricName'])->toBe('httpcheck.duration')
        ->and(app(ProbeStatus::class)->lastSeen('eu-1'))->not->toBeNull();
});
