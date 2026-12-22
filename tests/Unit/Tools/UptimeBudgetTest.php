<?php

use App\Services\Tools\UptimeBudget;

it('turns a target into allowed downtime', function (float $target, int $days, float $seconds) {
    expect((new UptimeBudget($target))->allowedSeconds($days))->toEqualWithDelta($seconds, 1e-6);
})->with([
    '99% a day' => [99.0, 1, 864.0],
    '99.9% over 30 days' => [99.9, 30, 2592.0],
    '99.9% a year' => [99.9, 365, 31_536.0],
    '99.99% over 30 days' => [99.99, 30, 259.2],
    '99.999% over 30 days' => [99.999, 30, 25.92],
    '100%' => [100.0, 30, 0.0],
]);

it('matches the burn rates in the SRE workbook', function (float $errors, float $rate, float $days) {
    $budget = new UptimeBudget(99.9, 30, $errors);

    expect($budget->burnRate())->toEqualWithDelta($rate, 1e-9)
        ->and($budget->secondsToExhaustion() / UptimeBudget::DAY)->toEqualWithDelta($days, 1e-9);
})->with([
    [0.1, 1.0, 30.0],
    [0.2, 2.0, 15.0],
    [1.0, 10.0, 3.0],
    [5.0, 50.0, 0.6],
    [100.0, 1000.0, 0.03],
]);

it('has no burn rate without a budget and no exhaustion without errors', function () {
    expect((new UptimeBudget(100.0))->burnRate())->toBeNull()
        ->and((new UptimeBudget(100.0))->secondsToExhaustion())->toBeNull()
        ->and((new UptimeBudget(99.9, 30, 0.0))->burnRate())->toBe(0.0)
        ->and((new UptimeBudget(99.9, 30, 0.0))->secondsToExhaustion())->toBeNull();
});

it('clamps input and falls back to the defaults', function () {
    $budget = UptimeBudget::fromInput(['slo' => '250', 'window' => '0', 'errors' => '-1']);
    $defaults = UptimeBudget::fromInput(['slo' => 'high', 'window' => ['x'], 'errors' => null]);

    expect([$budget->target, $budget->windowDays, $budget->errorPercent])->toBe([100.0, 1, 0.0])
        ->and([$defaults->target, $defaults->windowDays, $defaults->errorPercent])->toBe([99.9, 30, 5.0])
        ->and(UptimeBudget::fromInput(['slo' => '99,95 %'])->target)->toBe(99.95);
});

it('says which target a check interval can still judge', function () {
    expect(UptimeBudget::resolution(60, 30))->toBe(['interval' => 60, 'shortest' => 60, 'certain' => 120, 'target' => 99.995])
        ->and(UptimeBudget::resolution(300, 30)['target'])->toBe(99.976);
});
