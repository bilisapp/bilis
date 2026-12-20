<?php

use App\Services\Uptime\ProbeStatus;
use App\Services\Uptime\UptimeHeartbeat;
use App\Services\Uptime\UptimeProbe;
use App\Services\Uptime\UptimeProbes;

beforeEach(function () {
    config([
        'uptime.enabled' => true,
        'uptime.min_regions' => 2,
        'uptime.probes' => [
            ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 1, 'token_hash' => str_repeat('a', 64)],
            ['name' => 'us-1', 'region' => 'us-east', 'shard' => 0, 'shards' => 1, 'token_hash' => str_repeat('b', 64)],
        ],
    ]);
});

function probeSeen(string $name, string $region, int $secondsAgo = 0): void
{
    app(ProbeStatus::class)->seen(new UptimeProbe($name, $region, 0, 1, str_repeat('a', 64)), now()->getTimestamp() - $secondsAgo);
}

it('is 503 until the evaluator has ticked, and when it stops', function () {
    $this->getJson('/health/uptime')->assertStatus(503)->assertJson(['status' => 'missing', 'lag' => null]);

    probeSeen('eu-1', 'eu-west');
    probeSeen('us-1', 'us-east');
    app(UptimeHeartbeat::class)->beat(now()->getTimestamp(), 12, 0);

    $this->getJson('/health/uptime')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson(['status' => 'ok', 'lag' => 0, 'unread_checks' => 0, 'regions' => 2, 'regions_reporting' => 2, 'silent_probes' => 0, 'uncovered_regions' => 0]);

    $this->travel(4)->minutes();
    probeSeen('eu-1', 'eu-west');
    probeSeen('us-1', 'us-east');

    $this->getJson('/health/uptime')->assertStatus(503)->assertJson(['status' => 'stale', 'lag' => 240]);
});

it('is blind when fewer regions report than a verdict needs', function () {
    app(UptimeHeartbeat::class)->beat(now()->getTimestamp(), 12, 0);
    probeSeen('eu-1', 'eu-west');
    probeSeen('us-1', 'us-east', 600);

    $this->getJson('/health/uptime')
        ->assertStatus(503)
        ->assertJson(['status' => 'blind', 'regions_reporting' => 1, 'silent_probes' => 1]);
});

it('says nothing when uptime is off', function () {
    config(['uptime.enabled' => false]);

    $this->getJson('/health/uptime')->assertOk()->assertExactJson(['status' => 'disabled']);
});

it('names a region whose shards leave targets unchecked', function () {
    config(['uptime.probes' => [
        ['name' => 'eu-1', 'region' => 'eu-west', 'shard' => 0, 'shards' => 3, 'token_hash' => str_repeat('a', 64)],
        ['name' => 'eu-2', 'region' => 'eu-west', 'shard' => 2, 'shards' => 3, 'token_hash' => str_repeat('b', 64)],
        ['name' => 'us-1', 'region' => 'us-east', 'shard' => 0, 'shards' => 2, 'token_hash' => str_repeat('c', 64)],
        ['name' => 'us-2', 'region' => 'us-east', 'shard' => 1, 'shards' => 4, 'token_hash' => str_repeat('d', 64)],
        ['name' => 'ap-1', 'region' => 'ap-south', 'shard' => 0, 'shards' => 1, 'token_hash' => str_repeat('e', 64)],
    ]]);

    expect(app(UptimeProbes::class)->coverageProblems())->toBe([
        'eu-west' => 'no probe runs shard 1 of 3',
        'us-east' => 'its probes disagree on the number of shards (2, 4)',
    ]);
});
