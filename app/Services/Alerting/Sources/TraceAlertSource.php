<?php

namespace App\Services\Alerting\Sources;

use App\Models\AlertRule;
use App\Services\Alerting\Sources\Concerns\ReadsAlertValues;
use App\Services\Traces\TraceQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Alert rules over spans, read through {@see TraceQuery::alertValues()}.
 *
 * `query`: `{filters: {services?, span_name?, kind?}, aggregation, group_by?,
 * compare?: {offset_seconds}, min_events?, min_value?}`.
 * `count` is spans, `error_ratio` the share with `StatusCode = 'Error'` (R10),
 * `p50`/`p95`/`p99` the span `Duration` in milliseconds. `compare` divides any
 * of them by the same reading one day or one week earlier. Only a `count`
 * baseline is floored at 1; an `error_ratio` or percentile with no baseline
 * reading (no spans then, or 0) has no data that evaluation. `min_events`
 * drops a series with fewer spans as no data, and `min_value` (milliseconds,
 * compared percentiles only) one whose percentile is under it: a multiple of a
 * fast reading is still fast.
 *
 * A span read is a scan of the window, so an evaluated window may be at most
 * {@see MAX_WINDOW_SECONDS}; a longer one is refused as unavailable rather
 * than read. The editor's preview is not bound by it.
 */
final class TraceAlertSource implements AlertSource
{
    use ReadsAlertValues;

    public const AGGREGATIONS = ['count', 'error_ratio', 'p50', 'p95', 'p99'];

    public const GROUP_BY = ['service.name'];

    /**
     * The span kinds as the exporter stores them (SCHEMA.md R10).
     */
    public const KINDS = ['Unspecified', 'Internal', 'Server', 'Client', 'Producer', 'Consumer'];

    public const MAX_WINDOW_SECONDS = 3600;

    public function __construct(private readonly TraceQuery $traces) {}

    public function evaluate(AlertRule $rule, array $projectIds, CarbonImmutable $from, CarbonImmutable $to): AlertReading
    {
        $query = $this->validatedQuery($rule);

        if ($to->getTimestamp() - $from->getTimestamp() > self::MAX_WINDOW_SECONDS) {
            throw new AlertSourceUnavailable(sprintf('A trace rule reads at most a %d-second window.', self::MAX_WINDOW_SECONDS));
        }

        $labelKey = $this->labelKey($query);

        // One row past the cap, ordered most extreme first, says whether the
        // rule had more series than it keeps.
        [$rows, $truncated] = $this->withinCap(
            $this->values($query, $projectIds, $from, $to, null, $this->maxInstances() + 1, $this->lowestFirst($rule)),
        );

        return new AlertReading(
            $this->instances($rows, $labelKey, $this->minEvents($query), $this->minValue($query)),
            $truncated,
            $this->quiet($rows, $labelKey, $this->minEvents($query), $this->minValue($query)),
        );
    }

    public function preview(AlertRule $rule, array $projectIds, CarbonImmutable $from, CarbonImmutable $to, int $stepSeconds): array
    {
        $query = $this->validatedQuery($rule);
        $step = $this->previewStep($from, $to, $stepSeconds);

        return $this->previewLines(
            $this->values($query, $projectIds, $from, $to, $step, $this->maxInstances()),
            $this->labelKey($query),
            $from,
            $to,
            $step,
            $query['aggregation'] === 'count' ? 0.0 : null,
        );
    }

    public function examples(AlertRule $rule, array $projectIds, array $labels, CarbonImmutable $from, CarbonImmutable $to, int $limit): array
    {
        $query = $this->validatedQuery($rule);
        $aggregation = $this->aggregation($query);
        /** @var array{services?: list<string>, span_name?: string|null, kind?: string|null} $filters */
        $filters = $query['filters'] ?? [];
        $spanName = trim((string) ($filters['span_name'] ?? ''));
        $service = $labels['service.name'] ?? null;

        $rows = $this->read(fn (): ?array => $this->traces->alertExamples(
            $projectIds,
            Carbon::instance($from),
            Carbon::instance($to),
            $service !== null ? [$service] : array_values(array_unique($filters['services'] ?? [])),
            $spanName === '' ? null : $spanName,
            $filters['kind'] ?? null,
            match ($aggregation) {
                'error_ratio' => 'errors',
                'count' => 'events',
                default => 'p95',
            },
            $limit,
        ));

        return array_map(fn (array $row): AlertExample => new AlertExample(
            title: AlertExample::oneLine($row['name']) ?: '(unnamed span)',
            count: $row['events'],
            service: $row['service'] !== '' ? $row['service'] : null,
            detail: implode(' · ', array_filter([
                $row['errors'] > 0 ? number_format($row['errors']).' failed' : null,
                'p95 '.self::duration($row['p95Ms']),
            ])),
            traceId: $row['traceId'] !== '' ? $row['traceId'] : null,
        ), $rows);
    }

    /**
     * Milliseconds as a person reads them: `840 ms`, `1.2 s`.
     */
    public static function duration(float $milliseconds): string
    {
        return $milliseconds >= 1000
            ? rtrim(rtrim(number_format($milliseconds / 1000, 1, '.', ''), '0'), '.').' s'
            : number_format($milliseconds, $milliseconds < 10 ? 1 : 0, '.', '').' ms';
    }

    public function rules(): array
    {
        return [
            'query' => ['required', 'array'],
            'query.filters' => ['sometimes', 'array'],
            'query.filters.services' => ['sometimes', 'array', 'max:20'],
            'query.filters.services.*' => ['required', 'string', 'max:255'],
            'query.filters.span_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'query.filters.kind' => ['sometimes', 'nullable', 'string', Rule::in(self::KINDS)],
            'query.aggregation' => ['required', 'string', Rule::in(self::AGGREGATIONS)],
            'query.group_by' => ['sometimes', 'nullable', 'string', Rule::in(self::GROUP_BY)],
            ...$this->baselineRules(),
            'query.min_value' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:1000000000', 'prohibited_if:query.aggregation,count,error_ratio'],
        ];
    }

    /**
     * The reading over `[$from, $to)`, divided by its baseline when the rule
     * compares. Grouped, at most `$limit` groups are read: the highest
     * readings, or the lowest with `$lowestFirst`.
     *
     * @param  array<string, mixed>  $query
     * @param  list<string>  $projectIds
     * @return list<array{group: string, bucket: int|null, value: float|null, events: int}>
     *
     * @throws AlertSourceUnavailable
     */
    private function values(array $query, array $projectIds, CarbonImmutable $from, CarbonImmutable $to, ?int $step, int $limit, bool $lowestFirst = false): array
    {
        return $this->comparedWithBaseline(
            $query,
            $this->window($query, $projectIds, $from, $to, $step, null, $limit, $lowestFirst),
            $this->labelKey($query),
            fn (int $offset, ?array $groups): array => $this->window($query, $projectIds, $from->subSeconds($offset), $to->subSeconds($offset), $step, $groups, $limit, $lowestFirst),
        );
    }

    /**
     * One read of `[$from, $to)` through {@see TraceQuery::alertValues()}.
     *
     * @param  array<string, mixed>  $query
     * @param  list<string>  $projectIds
     * @param  list<string>|null  $services  read only these services (a baseline's groups) instead of the rule's filter
     * @return list<array{group: string, bucket: int|null, value: float|null, events: int}>
     *
     * @throws AlertSourceUnavailable
     */
    private function window(array $query, array $projectIds, CarbonImmutable $from, CarbonImmutable $to, ?int $step, ?array $services, int $limit, bool $lowestFirst): array
    {
        /** @var array{services?: list<string>, span_name?: string|null, kind?: string|null} $filters */
        $filters = $query['filters'] ?? [];
        $spanName = trim((string) ($filters['span_name'] ?? ''));

        return $this->read(fn (): ?array => $this->traces->alertValues(
            $projectIds,
            Carbon::instance($from),
            Carbon::instance($to),
            $services ?? array_values(array_unique($filters['services'] ?? [])),
            $spanName === '' ? null : $spanName,
            $filters['kind'] ?? null,
            $this->aggregation($query),
            $this->labelKey($query) !== null,
            $limit,
            $step,
            $lowestFirst,
        ));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return 'count'|'error_ratio'|'p50'|'p95'|'p99'
     */
    private function aggregation(array $query): string
    {
        return match ($query['aggregation'] ?? null) {
            'count' => 'count',
            'error_ratio' => 'error_ratio',
            'p50' => 'p50',
            'p95' => 'p95',
            'p99' => 'p99',
            default => throw new AlertSourceUnavailable('The rule\'s query has no trace aggregation.'),
        };
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function labelKey(array $query): ?string
    {
        return is_string($query['group_by'] ?? null) ? $query['group_by'] : null;
    }
}
