<?php

namespace App\Services\Tools;

/**
 * The arithmetic behind the uptime and error budget calculator.
 *
 * An error budget is what an availability target leaves over: 99.9% allows
 * 0.1% of the window to fail. Burn rate is the observed error ratio divided
 * by that budget, so 1 spends it exactly over the window. Input is clamped,
 * never rejected; a year is 365 days.
 *
 * @see https://sre.google/workbook/alerting-on-slos/
 */
final readonly class UptimeBudget
{
    public const DEFAULTS = ['slo' => 99.9, 'window' => 30, 'errors' => 5.0];

    /** Targets the reference table lists. */
    public const TARGETS = [99.0, 99.5, 99.9, 99.95, 99.99, 99.999];

    public const DAY = 86_400;

    public function __construct(
        public float $target,
        public int $windowDays = 30,
        public float $errorPercent = 5.0,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        return new self(
            target: self::number($input, 'slo', 0, 100),
            windowDays: (int) round(self::number($input, 'window', 1, 366)),
            errorPercent: self::number($input, 'errors', 0, 100),
        );
    }

    /**
     * The share of the window that may fail, in percent.
     */
    public function budgetPercent(): float
    {
        // Rounded to shed the float noise of 100 - 99.9.
        return round(100 - $this->target, 9);
    }

    public function allowedSeconds(int $days): float
    {
        return round($days * self::DAY * $this->budgetPercent() / 100, 6);
    }

    /**
     * How many times faster than sustainable the budget is being spent, or
     * null when a 100% target leaves no budget to spend.
     */
    public function burnRate(): ?float
    {
        return $this->budgetPercent() > 0 ? $this->errorPercent / $this->budgetPercent() : null;
    }

    /**
     * How long a full budget lasts at the observed error ratio, or null when
     * it is never spent (no errors) or never existed (a 100% target).
     */
    public function secondsToExhaustion(): ?float
    {
        $rate = $this->burnRate();

        return $rate === null || $rate <= 0.0 ? null : $this->windowDays * self::DAY / $rate;
    }

    /**
     * What a check running every `$interval` seconds can tell, when a region
     * must fail two runs in a row before it counts as failing.
     *
     * Two consecutive runs are one interval apart, so a shorter outage never
     * produces both; an outage of two intervals always contains both. The
     * target is the highest at which the window's budget still holds one
     * outage of that size, rounded down.
     *
     * @return array{interval: int, shortest: int, certain: int, target: float}
     */
    public static function resolution(int $interval, int $days): array
    {
        $share = 2 * $interval / ($days * self::DAY) * 100;

        return [
            'interval' => $interval,
            'shortest' => $interval,
            'certain' => 2 * $interval,
            'target' => max(0.0, floor((100 - $share) * 1_000) / 1_000),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function number(array $input, string $key, float $minimum, float $maximum): float
    {
        $value = $input[$key] ?? null;

        if (is_string($value)) {
            // "99,9" is a decimal comma here: no field holds thousands.
            $value = str_replace([',', '%', ' '], ['.', '', ''], $value);
        }

        if (! is_numeric($value)) {
            return (float) self::DEFAULTS[$key];
        }

        return max($minimum, min($maximum, (float) $value));
    }
}
