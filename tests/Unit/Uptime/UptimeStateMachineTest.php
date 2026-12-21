<?php

use App\Enums\UptimeCause;
use App\Enums\UptimeState;
use App\Services\Uptime\UptimeStateMachine;

const UPTIME_NOW = 1_800_000_000;

/**
 * One probe run, `$secondsAgo` before UPTIME_NOW.
 *
 * @return array{at: int, up: bool, cause: string, status: int|null, error: string, ms: float}
 */
function probeRun(int $secondsAgo, bool $up = true, string $cause = '', ?int $status = 200, string $error = '', float $ms = 120.0): array
{
    return [
        'at' => UPTIME_NOW - $secondsAgo,
        'up' => $up,
        'cause' => $up ? '' : $cause,
        'status' => $status,
        'error' => $error,
        'ms' => $ms,
    ];
}

/**
 * @return array{at: int, up: bool, cause: string, status: int|null, error: string, ms: float}
 */
function failedRun(int $secondsAgo, string $cause = 'status', ?int $status = 503): array
{
    return probeRun($secondsAgo, false, $cause, $status, $cause === 'transport' ? 'dial tcp: connection refused' : 'HTTP '.$status);
}

it('is up when every voting region passed', function () {
    $verdict = (new UptimeStateMachine)->judge([
        'eu-west' => [probeRun(30, ms: 100), probeRun(90)],
        'us-east' => [probeRun(20, ms: 300), probeRun(80)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($verdict->state)->toBe(UptimeState::Up)
        ->and($verdict->failingRegions)->toBe([])
        ->and($verdict->votingRegions)->toBe(['eu-west', 'us-east'])
        ->and($verdict->responseMs)->toBe(300.0)
        ->and($verdict->lastRunAt)->toBe(UPTIME_NOW - 20);
});

it('is down only when the quorum of regions failed twice in a row', function () {
    $machine = new UptimeStateMachine;

    $down = $machine->judge([
        'eu-west' => [failedRun(30), failedRun(90)],
        'us-east' => [failedRun(25), failedRun(85)],
        'ap-southeast' => [probeRun(20), probeRun(80)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($down->state)->toBe(UptimeState::Down)
        ->and($down->failingRegions)->toBe(['eu-west', 'us-east'])
        ->and($down->cause)->toBe(UptimeCause::Status)
        ->and($down->statusCode)->toBe(503)
        ->and($down->error)->toBe('HTTP 503');

    // Both failed once: not yet down.
    $once = $machine->judge([
        'eu-west' => [failedRun(30), probeRun(90)],
        'us-east' => [failedRun(25), probeRun(85)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($once->state)->toBe(UptimeState::Degraded);
});

it('is degraded, never down, when one region fails', function () {
    $verdict = (new UptimeStateMachine)->judge([
        'eu-west' => [failedRun(30, 'transport', null), failedRun(90, 'transport', null)],
        'us-east' => [probeRun(25), probeRun(85)],
        'ap-southeast' => [probeRun(20), probeRun(80)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($verdict->state)->toBe(UptimeState::Degraded)
        ->and($verdict->failingRegions)->toBe(['eu-west'])
        ->and($verdict->cause)->toBe(UptimeCause::Transport)
        ->and($verdict->error)->toBe('dial tcp: connection refused');
});

it('goes down on a single region when the quorum is one', function () {
    $verdict = (new UptimeStateMachine)->judge([
        'eu-west' => [failedRun(30), failedRun(90)],
    ], quorum: 1, interval: 60, now: UPTIME_NOW);

    expect($verdict->state)->toBe(UptimeState::Down);
});

it('lets a silent region abstain instead of voting down', function () {
    $verdict = (new UptimeStateMachine)->judge([
        // Last heard from ten minutes ago: abstains.
        'eu-west' => [failedRun(600), failedRun(660)],
        'us-east' => [probeRun(25), probeRun(85)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($verdict->state)->toBe(UptimeState::Unknown)
        ->and($verdict->votingRegions)->toBe(['us-east']);
});

it('is unknown with no runs at all', function () {
    $verdict = (new UptimeStateMachine)->judge([], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($verdict->state)->toBe(UptimeState::Unknown)
        ->and($verdict->lastRunAt)->toBeNull()
        ->and($verdict->responseMs)->toBeNull();
});

it('discards a region\'s runs in a minute its canaries failed', function () {
    $runs = [
        'eu-west' => [failedRun(30), failedRun(90)],
        'us-east' => [failedRun(25), failedRun(85)],
        'ap-southeast' => [probeRun(20), probeRun(80)],
    ];

    $minute = fn (int $secondsAgo): int => (UPTIME_NOW - $secondsAgo) - ((UPTIME_NOW - $secondsAgo) % 60);
    $gate = ['eu-west' => [$minute(30) => true, $minute(90) => true]];

    $verdict = (new UptimeStateMachine)->judge($runs, quorum: 2, interval: 60, now: UPTIME_NOW, canaryFailed: $gate);

    // eu-west's failures were its own network: only us-east is failing.
    expect($verdict->state)->toBe(UptimeState::Degraded)
        ->and($verdict->votingRegions)->toBe(['ap-southeast', 'us-east']);
});

it('does not pair runs too far apart for a five-minute check', function () {
    $machine = new UptimeStateMachine;

    $paired = $machine->judge([
        'eu-west' => [failedRun(60), failedRun(360)],
        'us-east' => [failedRun(50), failedRun(350)],
    ], quorum: 2, interval: 300, now: UPTIME_NOW);

    expect($paired->state)->toBe(UptimeState::Down);

    // A one-minute check's previous failure an hour ago is no pair.
    $stale = $machine->judge([
        'eu-west' => [failedRun(30), failedRun(3600)],
        'us-east' => [failedRun(25), failedRun(3600)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($stale->state)->toBe(UptimeState::Degraded);
});

it('merges two probes of one region at the same second, passing if either passed', function () {
    $verdict = (new UptimeStateMachine)->judge([
        'eu-west' => [failedRun(30), probeRun(30), failedRun(90), probeRun(90)],
        'us-east' => [probeRun(25), probeRun(85)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($verdict->state)->toBe(UptimeState::Up);
});

it('reads runs in any order', function () {
    $verdict = (new UptimeStateMachine)->judge([
        'eu-west' => [failedRun(90), probeRun(30)],
        'us-east' => [failedRun(85), probeRun(25)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($verdict->state)->toBe(UptimeState::Up);
});

it('dates a down verdict from the earliest failed run of the regions that made it', function () {
    $machine = new UptimeStateMachine;

    $down = $machine->judge([
        'eu-west' => [failedRun(30), failedRun(90)],
        'us-east' => [failedRun(20), failedRun(80)],
        // Failed once only: it does not make the verdict, so it does not date it.
        'ap-south' => [failedRun(10), probeRun(70)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    $degraded = $machine->judge([
        'eu-west' => [failedRun(30), failedRun(90)],
        'us-east' => [probeRun(20), probeRun(80)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW);

    expect($down->state)->toBe(UptimeState::Down)
        ->and($down->failingSince)->toBe(UPTIME_NOW - 90)
        ->and($degraded->state)->toBe(UptimeState::Degraded)
        ->and($degraded->failingSince)->toBeNull();
});

it('dates the verdict from the start of the streak, not from its second-newest run', function () {
    $down = fn (array $eu): ?int => (new UptimeStateMachine)->judge([
        'eu-west' => $eu,
        'us-east' => [failedRun(20), failedRun(80), probeRun(140)],
    ], quorum: 2, interval: 60, now: UPTIME_NOW)->failingSince;

    expect($down([failedRun(30), failedRun(90), failedRun(150)]))->toBe(UPTIME_NOW - 150)
        // A run that passed ends the streak…
        ->and($down([failedRun(30), failedRun(90), probeRun(150)]))->toBe(UPTIME_NOW - 90)
        // …and so does a gap in which one may have passed unseen.
        ->and($down([failedRun(30), failedRun(90), failedRun(700)]))->toBe(UPTIME_NOW - 90);
});
