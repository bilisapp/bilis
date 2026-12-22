<?php

use App\Services\Tools\CollectorConfig;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(fn () => config(['app.url' => 'https://bilis.example.com']));

it('writes valid yaml with a pipeline per signal', function () {
    $config = Yaml::parse((string) CollectorConfig::fromInput(['receivers' => ['otlp', 'host_metrics', 'file_log']])->yaml());

    expect(array_keys($config['receivers']))->toBe(['otlp', 'host_metrics', 'file_log'])
        ->and($config['receivers']['otlp']['protocols']['http']['endpoint'])->toBe('localhost:4318')
        ->and($config['exporters']['otlp_http']['endpoint'])->toBe('https://bilis.example.com/api')
        ->and($config['exporters']['otlp_http']['headers'])->toBe(['Authorization' => 'Bearer ${env:BILIS_API_KEY}'])
        ->and($config['exporters']['otlp_http']['sending_queue']['batch'])->toBe(['enabled' => true, 'min_size' => 8192, 'flush_timeout' => '200ms'])
        ->and($config['processors'])->toBe(['memory_limiter' => ['check_interval' => '1s', 'limit_mib' => 512, 'spike_limit_mib' => 102]])
        ->and(array_map(fn (array $pipeline): array => $pipeline['receivers'], $config['service']['pipelines']))->toBe([
            'logs' => ['otlp', 'file_log'],
            'traces' => ['otlp'],
            'metrics' => ['otlp', 'host_metrics'],
        ]);
});

it('takes the visitor\'s choices and clamps the numbers', function () {
    $collector = CollectorConfig::fromInput([
        'endpoint' => 'otlp.example.org:4318/', 'signals' => ['logs', 'nonsense'], 'listen' => 'all',
        'memory' => '2,048', 'batch' => '0', 'flush' => '9999999',
    ]);
    $config = Yaml::parse((string) $collector->yaml());

    expect($config['exporters']['otlp_http']['endpoint'])->toBe('https://otlp.example.org:4318')
        ->and(array_keys($config['service']['pipelines']))->toBe(['logs'])
        ->and($config['receivers']['otlp']['protocols']['grpc']['endpoint'])->toBe('0.0.0.0:4317')
        ->and([$collector->memoryMib, $collector->batchItems, $collector->flushMilliseconds])->toBe([2048, 1, 60_000]);
});

it('drops signals and receivers that do not meet, and says so', function () {
    $collector = CollectorConfig::fromInput(['signals' => ['traces', 'metrics'], 'receivers' => ['host_metrics', 'file_log']]);
    $config = Yaml::parse((string) $collector->yaml());

    expect(array_keys($config['service']['pipelines']))->toBe(['metrics'])
        ->and(array_keys($config['receivers']))->toBe(['host_metrics'])
        ->and($collector->notes())->toHaveCount(2);

    $nothing = CollectorConfig::fromInput(['signals' => ['traces'], 'receivers' => ['file_log']]);

    expect($nothing->yaml())->toBeNull()->and($nothing->notes()[0])->toContain('nothing to generate');
});

it('corrects or comments on an endpoint', function (string $endpoint, string $base, string $note) {
    $collector = CollectorConfig::fromInput(['endpoint' => $endpoint]);

    expect($collector->endpoint)->toBe($base)->and(implode(' ', $collector->notes()))->toContain($note);
})->with([
    'signal path' => ['https://a.example/api/v1/logs', 'https://a.example/api', 'it was removed'],
    'grpc port' => ['https://a.example:4317', 'https://a.example:4317', 'gRPC port'],
    'plain http' => ['http://a.example', 'http://a.example', 'unencrypted'],
]);

it('refuses an endpoint that could be anything but a plain URL', function (string $endpoint) {
    $collector = CollectorConfig::fromInput(['endpoint' => $endpoint]);

    expect($collector->error)->not->toBeNull()->and($collector->yaml())->toBeNull();
})->with([
    'quote' => ['https://a.example/"x'],
    'newline' => ["https://a.example/\nservice: {}"],
    'inner newline before a valid end' => ["https://a.example\nhttps://b.example"],
    'environment variable' => ['https://a.example/${env:HOME}'],
    'comment' => ['https://a.example/#x'],
    'query' => ['https://a.example/?key=secret'],
    'credentials' => ['https://user:pass@a.example/'],
    'scheme' => ['file:///etc/passwd'],
    'port out of range' => ['https://a.example:99999'],
    'no host' => ['https://'],
]);
