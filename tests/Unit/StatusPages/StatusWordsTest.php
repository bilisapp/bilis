<?php

use App\Services\StatusPages\StatusWords;

it('says a duration in words', function (int $seconds, string $words) {
    expect(StatusWords::duration($seconds))->toBe($words);
})->with([
    [0, 'less than a minute'],
    [59, 'less than a minute'],
    [60, '1 minute'],
    [2_820, '47 minutes'],
    [3_600, '1 hour'],
    [3_900, '1 hour 5 minutes'],
    [90_000, '1 day 1 hour'],
    [172_800, '2 days'],
]);

it('truncates uptime, so lost time never reads as 100%', function (?float $value, string $text) {
    expect(StatusWords::uptime($value))->toBe($text);
})->with([
    [null, '–'],
    [100.0, '100%'],
    [99.9999, '99.999%'],
    [99.95, '99.950%'],
    [90.0, '90.000%'],
    [0.0, '0.000%'],
]);

it('knows which names take "are"', function (array $names, bool $plural) {
    expect(StatusWords::arePlural($names))->toBe($plural);
})->with([
    [['Labels API'], false],
    [['Webhooks'], true],
    [['Card payments'], true],
    [['Public APIs'], true],
    [['Status'], false],
    [['Analysis'], false],
    [['Access'], false],
    [['DNS'], false],
    [['Website', 'API'], true],
]);
