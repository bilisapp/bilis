<?php

use App\Services\Tools\PercentileEstimate;
use Tests\TestCase;

uses(TestCase::class);

it('reads percentiles and the bucket each one is in', function () {
    [$p50, $p90, $p95, $p99] = PercentileEstimate::from('', '')->percentiles();

    expect($p50['value'])->toEqualWithDelta(83.3333, 0.001)
        ->and([$p50['lower'], $p50['upper']])->toBe([0.0, 100.0])
        ->and([$p90['value'], $p90['lower'], $p90['upper']])->toBe([375.0, 250.0, 500.0])
        ->and([$p95['value'], $p95['lower'], $p95['upper']])->toBe([500.0, 250.0, 500.0])
        ->and([$p99['value'], $p99['lower'], $p99['upper']])->toBe([1000.0, 500.0, 1000.0]);
});

it('returns the highest bound for a rank in the open bucket, and says so', function () {
    $p50 = PercentileEstimate::from('10', '1 9')->percentiles()[0];

    expect($p50)->toBe(['percentile' => 50, 'value' => 10.0, 'lower' => 10.0, 'upper' => null]);
});

it('does not claim a floor for a first bucket at or below zero', function () {
    expect(PercentileEstimate::from('-5, 5', '10, 0, 0')->percentiles()[0])
        ->toBe(['percentile' => 50, 'value' => -5.0, 'lower' => null, 'upper' => -5.0]);
});

it('keeps the count and running share of every bucket', function () {
    $buckets = PercentileEstimate::from('1;2', '[1, 1, 2]')->buckets();

    expect(array_column($buckets, 'cumulative'))->toBe([0.25, 0.5, 1.0])
        ->and($buckets[2])->toBe(['lower' => 2.0, 'upper' => null, 'count' => 2.0, 'cumulative' => 1.0]);
});

it('explains lists it cannot use', function (string $bounds, string $counts, string $reason) {
    $estimate = PercentileEstimate::from($bounds, $counts);

    expect($estimate->error)->toContain($reason)
        ->and($estimate->percentiles())->toBe([])
        ->and($estimate->buckets())->toBe([]);
})->with([
    'words' => ['fast', '1 2', 'not a number'],
    'overflow' => ['1e400', '1 2', 'not a number'],
    'only separators' => [',', '1', 'at least one'],
    'unsorted' => ['2 1', '1 2 3', 'ascending'],
    'repeated' => ['1 1', '1 2 3', 'ascending'],
    'missing the open bucket' => ['1 2', '1 2', '2 bounds make 3 buckets'],
    'negative' => ['1 2', '1 -2 3', 'negative'],
    'empty' => ['1 2', '0 0 0', 'Every bucket is empty'],
    'too many' => [implode(' ', range(1, 201)), '1', 'more than 200'],
]);
