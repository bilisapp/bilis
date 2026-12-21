<?php

use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Services\Uptime\UptimeStats;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->now = CarbonImmutable::parse('2026-12-18 12:00:00', 'UTC');
    $this->percentage = fn (UptimeCheck $check, array $incidents = [], int $hours = 24): ?float => (new UptimeStats)
        ->percentage($check, new Collection($incidents), $this->now->subHours($hours), $this->now, $this->now);
    $this->check = fn (array $attributes): UptimeCheck => (new UptimeCheck)->forceFill(['enabled' => true, ...$attributes]);
    $this->incident = fn (int $fromHoursAgo, ?int $toHoursAgo): UptimeIncident => (new UptimeIncident)->forceFill([
        'started_at' => $this->now->subHours($fromHoursAgo),
        'ended_at' => $toHoursAgo === null ? null : $this->now->subHours($toHoursAgo),
    ]);
});

it('counts only the part of the window the check existed for', function () {
    $check = ($this->check)(['created_at' => $this->now->subHours(4)]);

    // One hour of the four it has existed, not of the 24 asked for.
    expect(($this->percentage)($check, [($this->incident)(2, 1)]))->toBe(75.0);
});

it('stops counting when the check was paused', function () {
    $check = ($this->check)(['created_at' => $this->now->subDays(9), 'enabled' => false, 'paused_at' => $this->now->subHours(14)]);

    // Watched for ten hours of the window; an incident ran for the last one.
    expect(($this->percentage)($check, [($this->incident)(15, 14)]))->toBe(90.0);
});

it('counts a pause that has ended as up: past pauses are not recorded', function () {
    $check = ($this->check)(['created_at' => $this->now->subDays(9), 'paused_at' => null]);

    expect(($this->percentage)($check))->toBe(100.0);
});

it('is null, never 100%, for a window nobody watched', function () {
    $stats = new UptimeStats;
    $created = ($this->check)(['created_at' => $this->now->subHours(4)]);
    $paused = ($this->check)(['created_at' => $this->now->subDays(9), 'enabled' => false, 'paused_at' => $this->now->subDays(3)]);

    expect($stats->percentage($created, new Collection, $this->now->subDays(3), $this->now->subDays(2), $this->now))->toBeNull()
        ->and(($this->percentage)($paused))->toBeNull();
});

it('runs an open incident to now and clips one that began before the window', function () {
    $check = ($this->check)(['created_at' => $this->now->subDays(9)]);

    expect(($this->percentage)($check, [($this->incident)(6, null)]))->toBe(75.0)
        ->and(($this->percentage)($check, [($this->incident)(30, 18)]))->toBe(75.0);
});

it('never reports a negative incident duration', function () {
    expect(($this->incident)(1, 2)->durationSeconds())->toBe(0)
        ->and(($this->incident)(2, 1)->durationSeconds())->toBe(3600);
});
