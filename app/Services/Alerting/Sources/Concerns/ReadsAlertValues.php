<?php

namespace App\Services\Alerting\Sources\Concerns;

use App\Enums\AlertCondition;
use App\Models\AlertRule;
use App\Services\Alerting\Sources\AlertSource;
use App\Services\Alerting\Sources\AlertSourceUnavailable;
use App\Services\ClickHouse\ClickHouseException;
use App\Services\Support\TimeBuckets;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * What every {@see AlertSource} needs around
 * its query service: the rule's `query` re-validated, every failed read turned
 * into {@see AlertSourceUnavailable} (never an empty result), and readings
 * shaped into instances or preview lines.
 */
trait ReadsAlertValues
{
    /**
     * The baseline offsets a rule may compare with: a day and a week back.
     */
    public const array COMPARE_OFFSETS = [86_400, 604_800];

    /**
     * `compare.baseline`: instead of the one window an offset back, the
     * busiest window of a usual day ({@see comparedWithDailyPeak()}).
     */
    public const string DAILY_PEAK = 'daily_peak';

    /**
     * The rule's `query`, validated against the source's own rules.
     *
     * A rule is validated when it is saved; this guards against one edited
     * outside the form or saved under older rules. A malformed query cannot be
     * answered, which the contract spells as unavailable.
     *
     * @return array<string, mixed>
     *
     * @throws AlertSourceUnavailable
     */
    protected function validatedQuery(AlertRule $rule): array
    {
        $validator = Validator::make(['query' => $rule->query], $this->rules());

        if ($validator->fails()) {
            throw new AlertSourceUnavailable('The rule\'s query is malformed: '.$validator->errors()->first());
        }

        /** @var array<string, mixed> $query */
        $query = $validator->validated()['query'] ?? [];

        return $query;
    }

    /**
     * Run a read, turning both failure modes into {@see AlertSourceUnavailable}.
     *
     * The query services answer an overloaded ClickHouse with null so the
     * viewer still renders, and rethrow everything else. Either way an alert
     * source has no answer, and an empty list would read as "no data".
     *
     * @template T of array
     *
     * @param  Closure(): (T|null)  $read
     * @return T
     *
     * @throws AlertSourceUnavailable
     */
    protected function read(Closure $read): array
    {
        try {
            $result = $read();
        } catch (ClickHouseException $exception) {
            throw new AlertSourceUnavailable('ClickHouse could not answer: '.$exception->getMessage(), previous: $exception);
        }

        if ($result === null) {
            throw new AlertSourceUnavailable('ClickHouse is overloaded; the window was not read.');
        }

        return $result;
    }

    /**
     * The most series one rule keeps.
     */
    protected function maxInstances(): int
    {
        return max(1, (int) config('alerting.max_instances', 100));
    }

    /**
     * Whether the rule's most extreme series are its lowest (`<`, `<=`): the
     * ones a capped read must keep.
     */
    protected function lowestFirst(AlertRule $rule): bool
    {
        return in_array($rule->condition, [AlertCondition::LessThan, AlertCondition::LessThanOrEqual], true);
    }

    /**
     * A grouped read of one more row than {@see maxInstances()}, already
     * ordered most extreme first, as at most `max_instances` rows and whether
     * any were left out.
     *
     * @template T
     *
     * @param  list<T>  $rows
     * @return array{0: list<T>, 1: bool}
     */
    protected function withinCap(array $rows): array
    {
        $limit = $this->maxInstances();

        return [array_slice($rows, 0, $limit), count($rows) > $limit];
    }

    /**
     * The preview's bucket width: the requested step, widened when the window
     * would otherwise need more buckets than any chart draws.
     */
    protected function previewStep(CarbonImmutable $from, CarbonImmutable $to, int $stepSeconds): int
    {
        return max(1, $stepSeconds, TimeBuckets::interval($from, $to, TimeBuckets::MAX_BUCKETS));
    }

    /**
     * The `query.compare` and `query.min_events` rules shared by the log and
     * trace sources (specs/alerting-defaults.md, "Rule engine additions").
     *
     * @param  list<string>  $uncomparable  aggregations a baseline comparison is refused for
     * @return array<string, mixed>
     */
    protected function baselineRules(array $uncomparable = []): array
    {
        $compare = ['sometimes', 'nullable', 'array'];

        if ($uncomparable !== []) {
            $compare[] = 'prohibited_if:query.aggregation,'.implode(',', $uncomparable);
        }

        return [
            'query.compare' => $compare,
            'query.compare.offset_seconds' => ['required_with:query.compare', 'integer', Rule::in(self::COMPARE_OFFSETS)],
            'query.min_events' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000000000'],
        ];
    }

    /**
     * How far back the baseline window is, or null when the rule does not
     * compare.
     *
     * @param  array<string, mixed>  $query
     */
    protected function compareOffset(array $query): ?int
    {
        $offset = is_array($query['compare'] ?? null) ? ($query['compare']['offset_seconds'] ?? null) : null;

        return is_numeric($offset) ? (int) $offset : null;
    }

    /**
     * The fewest events a series needs in the window to count as data.
     *
     * @param  array<string, mixed>  $query
     */
    protected function minEvents(array $query): ?int
    {
        return is_numeric($query['min_events'] ?? null) ? (int) $query['min_events'] : null;
    }

    /**
     * The smallest reading, in the aggregation's own unit, a compared series
     * needs to be judged on its multiple; null when the rule does not compare.
     *
     * @param  array<string, mixed>  $query
     */
    protected function minValue(array $query): ?float
    {
        return $this->compareOffset($query) !== null && is_numeric($query['min_value'] ?? null) ? (float) $query['min_value'] : null;
    }

    /**
     * Whether the rule compares with the usual daily peak rather than with
     * the one window an offset back.
     *
     * @param  array<string, mixed>  $query
     */
    protected function comparesWithDailyPeak(array $query): bool
    {
        return $this->compareOffset($query) !== null && ($query['compare']['baseline'] ?? null) === self::DAILY_PEAK;
    }

    /**
     * Event counts divided by a usual day's busiest window: for each group,
     * the busiest `$seconds`-wide bucket of each of the days before `$from`,
     * and the median of those daily peaks, floored at 1.
     *
     * A job that fails every day, at no fixed hour, is never in "the same ten
     * minutes last week", so that baseline reads 0 and the burst pages daily.
     * Its daily peak says what it usually does. The median, not the maximum,
     * so one bad day does not raise the bar for the week after it, and so a
     * group quiet on most days still has a baseline of 0.
     *
     * Every bucket of a preview shares the one baseline before its `$from`.
     * A group with fewer than `$minEvents` is never judged, so its history is
     * not read — on most evaluations nothing is.
     *
     * @param  array<string, mixed>  $query
     * @param  list<array{group: string, bucket: int|null, value: float|null, events: int}>  $current
     * @param  Closure(CarbonImmutable, list<string>|null): list<array{group: string, bucket: int|null, value: float|null, events: int}>  $readHistory  given the history's start and the groups to read (null: ungrouped), bucketed by the reading's own width
     * @return list<array{group: string, bucket: int|null, value: float|null, events: int, baseline?: float|null}>
     *
     * @throws AlertSourceUnavailable
     */
    protected function comparedWithDailyPeak(array $query, array $current, ?string $labelKey, CarbonImmutable $from, ?int $minEvents, Closure $readHistory): array
    {
        $judged = array_filter($current, fn (array $row): bool => $row['events'] >= max($minEvents ?? 1, 1));

        if ($judged === []) {
            return $current;
        }

        $days = max(1, intdiv((int) $this->compareOffset($query), 86_400));
        $end = $from->getTimestamp();
        $groups = $labelKey === null ? null : array_values(array_unique(array_column($judged, 'group')));
        $peaks = [];

        foreach ($readHistory($from->subDays($days), $groups) as $row) {
            // Buckets align to the clock, so the first may start before the history does.
            $day = min($days - 1, max(0, intdiv($end - 1 - (int) $row['bucket'], 86_400)));
            $peaks[$row['group']][$day] = max($peaks[$row['group']][$day] ?? 0, $row['events']);
        }

        return array_map(function (array $row) use ($peaks, $days): array {
            $daily = array_pad(array_values($peaks[$row['group']] ?? []), $days, 0);
            sort($daily);
            $usual = $daily[intdiv($days - 1, 2)];

            return [...$row, 'value' => (float) $row['events'] / max($usual, 1), 'baseline' => (float) $usual];
        }, $current);
    }

    /**
     * The reading divided by the same reading `compare.offset_seconds`
     * earlier, per group and (for the preview) per bucket against the bucket
     * one offset back:
     *
     * - `count` / `rate` — `current / max(baseline, 1)` in events, so a group
     *   or bucket absent from the baseline divides by 1, and a rate compares
     *   exactly as its count does (a per-minute baseline below 1 would
     *   otherwise be floored to a different number than its count);
     * - a ratio or a percentile — `current / baseline`. With no baseline
     *   reading (no events then, a NaN, or 0) there is no "normal" to be a
     *   multiple of, and the series has no data this evaluation: floored at
     *   1, a share would never exceed 1× and a new service's 300 ms would read
     *   as 300× normal.
     *
     * The baseline is one more read through the same query-service method,
     * restricted to the current reading's groups so a group outside the
     * baseline's own top N is not mistaken for a new one.
     *
     * @param  array<string, mixed>  $query
     *                                       Each compared row also carries `baseline`: the baseline's event count for
     *                                       `count`/`rate`, its value otherwise (null when there was none), which a
     *                                       notification prints beside the multiple.
     * @param  list<array{group: string, bucket: int|null, value: float|null, events: int}>  $current
     * @param  Closure(int, list<string>|null): list<array{group: string, bucket: int|null, value: float|null, events: int}>  $readBaseline  given the offset and the groups to read (null: ungrouped)
     * @return list<array{group: string, bucket: int|null, value: float|null, events: int, baseline?: float|null, reading?: float|null}>
     *
     * @throws AlertSourceUnavailable
     */
    protected function comparedWithBaseline(array $query, array $current, ?string $labelKey, Closure $readBaseline): array
    {
        $offset = $this->compareOffset($query);

        if ($offset === null) {
            return $current;
        }

        $groups = null;

        if ($labelKey !== null) {
            $groups = array_values(array_unique(array_map(fn (array $row): string => $row['group'], $current)));

            if ($groups === []) {
                return $current;
            }
        }

        $counts = in_array($query['aggregation'] ?? null, ['count', 'rate'], true);
        $baselines = [];

        foreach ($readBaseline($offset, $groups) as $row) {
            $baselines[$row['group']."\0".($row['bucket'] === null ? '' : $row['bucket'] + $offset)] = $row;
        }

        return array_map(function (array $row) use ($baselines, $counts): array {
            $baseline = $baselines[$row['group']."\0".($row['bucket'] ?? '')] ?? null;

            if ($counts) {
                $then = (int) ($baseline['events'] ?? 0);

                return [...$row, 'value' => (float) $row['events'] / max($then, 1), 'baseline' => (float) $then];
            }

            $normal = $baseline['value'] ?? null;

            return [...$row, 'reading' => $row['value'], 'baseline' => $normal === null || is_nan($normal) ? null : $normal, 'value' => $row['value'] === null || $normal === null || is_nan($normal) || $normal <= 0.0
                ? null
                : $row['value'] / $normal];
        }, $current);
    }

    /**
     * One instance per reading that has a value and, when the rule sets
     * `min_events`, at least that many events in the window — a quieter
     * series counts as no data.
     *
     * A compared reading under `$minValue` is left out the same way: twice
     * last week's 40 ms is a multiple worth nobody's attention.
     *
     * @param  list<array{group: string, bucket: int|null, value: float|null, events: int, baseline?: float|null, reading?: float|null}>  $rows
     * @return list<array{labels: array<string, string>, value: float, events: int, baseline: float|null, reading?: float}>
     */
    protected function instances(array $rows, ?string $labelKey, ?int $minEvents = null, ?float $minValue = null): array
    {
        $instances = [];

        foreach ($rows as $row) {
            if ($row['value'] === null || is_nan($row['value'])) {
                continue;
            }

            if ($minEvents !== null && $row['events'] < $minEvents) {
                continue;
            }

            if ($this->readingUnderFloor($row, $minValue) !== null) {
                continue;
            }

            $instance = [
                'labels' => $this->labels($row['group'], $labelKey),
                'value' => $row['value'],
                'events' => $row['events'],
                'baseline' => $row['baseline'] ?? null,
            ];

            if (isset($row['reading'])) {
                $instance['reading'] = $row['reading'];
            }

            $instances[] = $instance;
        }

        return $instances;
    }

    /**
     * The series {@see instances()} dropped for having fewer events than
     * `min_events` — not no data, just too little of it to judge — or for a
     * compared reading under `min_value`, which then carries that reading.
     *
     * @param  list<array{group: string, bucket: int|null, value: float|null, events: int, baseline?: float|null, reading?: float|null}>  $rows
     * @return list<array{labels: array<string, string>, events: int, reading?: float}>
     */
    protected function quiet(array $rows, ?string $labelKey, ?int $minEvents, ?float $minValue = null): array
    {
        $quiet = [];

        foreach ($rows as $row) {
            if ($row['events'] <= 0) {
                continue;
            }

            $underFloor = $this->readingUnderFloor($row, $minValue);

            if ($minEvents !== null && $row['events'] < $minEvents) {
                $quiet[] = ['labels' => $this->labels($row['group'], $labelKey), 'events' => $row['events']];
            } elseif ($underFloor !== null) {
                $quiet[] = ['labels' => $this->labels($row['group'], $labelKey), 'events' => $row['events'], 'reading' => $underFloor];
            }
        }

        return $quiet;
    }

    /**
     * A compared row's own reading when it is under the rule's `min_value`,
     * else null.
     *
     * @param  array{group: string, bucket: int|null, value: float|null, events: int, baseline?: float|null, reading?: float|null}  $row
     */
    private function readingUnderFloor(array $row, ?float $minValue): ?float
    {
        $reading = $row['reading'] ?? null;

        return $minValue !== null && $reading !== null && $reading < $minValue ? $reading : null;
    }

    /**
     * Bucketed readings as preview lines, one point per bucket of `[$from, $to)`.
     *
     * A bucket with no row reads `$missing`: 0 for a count, null (a gap) for a
     * ratio or a percentile, which nothing can be said about.
     *
     * @param  list<array{group: string, bucket: int|null, value: float|null, events: int}>  $rows
     * @return list<array{labels: array<string, string>, points: list<array{0: int, 1: float|null}>}>
     */
    protected function previewLines(array $rows, ?string $labelKey, CarbonImmutable $from, CarbonImmutable $to, int $step, ?float $missing): array
    {
        $starts = array_values(array_filter(
            TimeBuckets::starts($from, $to, $step),
            fn (int $start): bool => $start < $to->getTimestamp(),
        ));

        $values = [];

        foreach ($rows as $row) {
            $value = $row['value'] === null || is_nan($row['value']) ? null : $row['value'];
            $values[$row['group']][(int) $row['bucket']] = $value;
        }

        if ($values === [] && $labelKey === null && $missing !== null) {
            $values[''] = [];
        }

        $lines = [];

        foreach ($values as $group => $points) {
            $lines[] = [
                'labels' => $this->labels((string) $group, $labelKey),
                'points' => array_map(
                    fn (int $start): array => [$start, array_key_exists($start, $points) ? $points[$start] : $missing],
                    $starts,
                ),
            ];
        }

        return $lines;
    }

    /**
     * @return array<string, string>
     */
    protected function labels(string $group, ?string $labelKey): array
    {
        return $labelKey === null ? [] : [$labelKey => $group];
    }
}
