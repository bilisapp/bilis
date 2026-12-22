<?php

namespace App\Services\Tools;

use App\Services\Metrics\HistogramMath;

/**
 * Percentiles read off a histogram someone pasted as bounds and counts.
 *
 * The estimate itself is {@see HistogramMath}, the code behind the metric
 * explorer. This class reads the two lists, explains what is wrong with them,
 * and says which bucket each percentile fell into, because that bucket is all
 * the histogram really knows.
 *
 * @phpstan-type Percentile array{percentile: int, value: float, lower: float|null, upper: float|null}
 */
final readonly class PercentileEstimate
{
    public const DEFAULT_BOUNDS = '100, 250, 500, 1000';

    public const DEFAULT_COUNTS = '600, 250, 100, 40, 10';

    public const PERCENTILES = [50, 90, 95, 99];

    public const MAX_BOUNDS = 200;

    private const MAX_VALUE = 1e15;

    /**
     * @param  list<float>  $bounds
     * @param  list<float>  $counts
     */
    private function __construct(
        public string $boundsInput,
        public string $countsInput,
        public array $bounds,
        public array $counts,
        public ?string $error,
    ) {}

    public static function from(string $bounds, string $counts): self
    {
        $boundsInput = trim($bounds) === '' ? self::DEFAULT_BOUNDS : trim($bounds);
        $countsInput = trim($counts) === '' ? self::DEFAULT_COUNTS : trim($counts);
        $boundList = self::numbers($boundsInput);
        $countList = self::numbers($countsInput);

        $error = match (true) {
            $boundList === null || $countList === null => ToolText::line('percentile.errors.number'),
            $boundList === [] => ToolText::line('percentile.errors.empty'),
            count($boundList) > self::MAX_BOUNDS => ToolText::line('percentile.errors.too_many', ['limit' => self::MAX_BOUNDS]),
            ! self::ascending($boundList) => ToolText::line('percentile.errors.order'),
            count($countList) !== count($boundList) + 1 => ToolText::line('percentile.errors.lengths', [
                'bounds' => count($boundList),
                'expected' => count($boundList) + 1,
                'counts' => count($countList),
            ]),
            min($countList) < 0 => ToolText::line('percentile.errors.negative'),
            array_sum($countList) <= 0 => ToolText::line('percentile.errors.no_observations'),
            default => null,
        };

        return new self($boundsInput, $countsInput, $boundList ?? [], $countList ?? [], $error);
    }

    public function total(): float
    {
        return array_sum($this->counts);
    }

    /**
     * @return list<Percentile>
     */
    public function percentiles(): array
    {
        if ($this->error !== null) {
            return [];
        }

        $intervals = HistogramMath::explicitIntervals($this->bounds, $this->counts);

        return array_map(function (int $percentile) use ($intervals): array {
            $bucket = $this->bucketHolding($percentile / 100);

            return [
                'percentile' => $percentile,
                'value' => (float) HistogramMath::quantile($intervals, $percentile / 100),
                ...$this->edges($bucket),
            ];
        }, self::PERCENTILES);
    }

    /**
     * Every bucket with its edges, count and share. A null edge is open.
     *
     * @return list<array{lower: float|null, upper: float|null, count: float, cumulative: float}>
     */
    public function buckets(): array
    {
        if ($this->error !== null) {
            return [];
        }

        $seen = 0.0;
        $buckets = [];

        foreach ($this->counts as $index => $count) {
            $seen += $count;
            $buckets[] = [...$this->edges($index), 'count' => $count, 'cumulative' => $seen / $this->total()];
        }

        return $buckets;
    }

    /**
     * The first bucket is read as starting at zero, unless its bound is not
     * above zero: then nothing says where it starts.
     *
     * @return array{lower: float|null, upper: float|null}
     */
    private function edges(int $bucket): array
    {
        $upper = $this->bounds[$bucket] ?? null;
        $previous = $this->bounds[$bucket - 1] ?? null;

        return ['lower' => $previous ?? ($upper > 0 ? 0.0 : null), 'upper' => $upper];
    }

    /**
     * The bucket `HistogramMath::quantile()` interpolates inside: the first
     * non-empty one whose cumulative count reaches the rank.
     */
    private function bucketHolding(float $quantile): int
    {
        $rank = $quantile * $this->total();
        $seen = 0.0;
        $holding = 0;

        foreach ($this->counts as $index => $count) {
            if ($count <= 0) {
                continue;
            }

            $holding = $index;
            $seen += $count;

            if ($seen >= $rank) {
                break;
            }
        }

        return $holding;
    }

    /**
     * @return list<float>|null null when something in the list is not a usable number
     */
    private static function numbers(string $input): ?array
    {
        $numbers = [];

        foreach (preg_split('/[\s,;\[\]]+/', $input, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            if (! is_numeric($token) || abs((float) $token) > self::MAX_VALUE) {
                return null;
            }

            $numbers[] = (float) $token;
        }

        return $numbers;
    }

    /**
     * @param  list<float>  $bounds
     */
    private static function ascending(array $bounds): bool
    {
        foreach ($bounds as $index => $bound) {
            if ($index > 0 && $bound <= $bounds[$index - 1]) {
                return false;
            }
        }

        return true;
    }
}
