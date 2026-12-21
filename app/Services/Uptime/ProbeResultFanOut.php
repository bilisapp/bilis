<?php

namespace App\Services\Uptime;

use App\Models\UptimeCheck;
use App\Services\Ingest\MappedMetrics;
use App\Services\Ingest\OtlpMetricsMapper;

/**
 * The one step probe ingest adds to metric ingest: a probe's result names a
 * target, never a project, so each row is written once per check subscribed
 * to that target, in that check's project (specs/uptime.md, "Probe ingest").
 *
 * **ProjectId comes from Bilis's own `uptime_checks` table** via the target
 * key — the one named exception to the "ProjectId only from the API key"
 * invariant. Nothing in the payload names a project, and the request is
 * authenticated by a probe token, which can never be a project key.
 *
 * Every row is stamped from what Bilis knows, never from the payload:
 * `ServiceName` / `service.name` = `uptime`, `probe.region` and `probe.name`
 * from the token, `uptime.check_id` from the lookup. A canary's result is
 * recorded in {@see ProbeStatus} and never stored as a row. A point for an
 * unknown target, or of any metric but the two gauges a probe reports, is
 * rejected and counted — never a 400.
 */
class ProbeResultFanOut
{
    public const SERVICE_NAME = 'uptime';

    public const DURATION_METRIC = 'httpcheck.duration';

    public const TLS_METRIC = 'httpcheck.tls.cert_remaining';

    /**
     * Everything a probe reports. Rows are written into customers' projects,
     * so nothing else a probe sends may become one.
     */
    private const METRICS = [self::DURATION_METRIC, self::TLS_METRIC];

    public function __construct(private readonly ProbeStatus $status) {}

    /**
     * Rewrite mapped rows for every subscribing check.
     */
    public function fanOut(MappedMetrics $mapped, UptimeProbe $probe, int $now): MappedMetrics
    {
        $rejected = $mapped->rejected;
        $gauges = [];

        foreach ($mapped->rows as $table => $rows) {
            if ($table === OtlpMetricsMapper::TABLE_GAUGE) {
                $gauges = array_values(array_filter($rows, fn (array $row): bool => in_array($row['MetricName'], self::METRICS, true)));
                $rejected += count($rows) - count($gauges);
            } else {
                $rejected += count($rows);
            }
        }

        $this->status->seen($probe, $now);

        $keys = [];

        foreach ($gauges as $row) {
            $key = $this->targetKey($row);

            if ($key !== '' && ! str_starts_with($key, ProbeTargets::CANARY_PREFIX)) {
                $keys[$key] = true;
            }
        }

        $subscribers = $this->subscribers(array_keys($keys));
        $out = [];

        foreach ($gauges as $row) {
            $key = $this->targetKey($row);

            if (str_starts_with($key, ProbeTargets::CANARY_PREFIX)) {
                if ($row['MetricName'] === self::DURATION_METRIC) {
                    $at = $this->time($row) ?? $now;
                    $this->status->canary($probe->region, $at, $this->passed($row), "{$probe->name}|{$key}|{$at}");
                }

                continue;
            }

            $checks = $subscribers[$key] ?? [];

            if ($checks === []) {
                $rejected++;

                continue;
            }

            foreach ($checks as [$checkId, $projectId]) {
                $out[] = $this->stamp($row, $probe, $checkId, $projectId);
            }
        }

        return new MappedMetrics(
            rows: $out === [] ? [] : [OtlpMetricsMapper::TABLE_GAUGE => $out],
            rejected: $rejected,
            errorMessage: $mapped->errorMessage ?? ($rejected > $mapped->rejected ? 'Some data points were not a probe result for a known target and were skipped.' : null),
        );
    }

    /**
     * Checks per target key, as `[checkId, projectId]` pairs. Paused checks
     * are included: a result that was in flight when the check was paused is
     * stored, and the evaluator ignores it.
     *
     * @param  list<string>  $keys
     * @return array<string, list<array{0: int, 1: int}>>
     */
    private function subscribers(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $subscribers = [];

        foreach (array_chunk($keys, 500) as $chunk) {
            UptimeCheck::query()
                ->whereIn('target_key', $chunk)
                ->get(['id', 'project_id', 'target_key'])
                ->each(function (UptimeCheck $check) use (&$subscribers): void {
                    $subscribers[$check->target_key][] = [$check->id, $check->project_id];
                });
        }

        return $subscribers;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function stamp(array $row, UptimeProbe $probe, int $checkId, int $projectId): array
    {
        $resource = is_array($row['ResourceAttributes'] ?? null) ? $row['ResourceAttributes'] : [];
        $attributes = is_array($row['Attributes'] ?? null) ? $row['Attributes'] : [];

        $resource['service.name'] = self::SERVICE_NAME;
        $resource['probe.region'] = $probe->region;
        $resource['probe.name'] = $probe->name;
        $attributes['uptime.check_id'] = (string) $checkId;

        $row['ResourceAttributes'] = $resource;
        $row['Attributes'] = $attributes;
        $row['ServiceName'] = self::SERVICE_NAME;
        $row['ProjectId'] = (string) $projectId;

        return $row;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function targetKey(array $row): string
    {
        $attributes = is_array($row['Attributes'] ?? null) ? $row['Attributes'] : [];

        return is_string($attributes['uptime.target'] ?? null) ? $attributes['uptime.target'] : '';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function passed(array $row): bool
    {
        $attributes = is_array($row['Attributes'] ?? null) ? $row['Attributes'] : [];

        return ($attributes['uptime.result'] ?? null) === 'up';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function time(array $row): ?int
    {
        $time = is_string($row['TimeUnix'] ?? null) ? strtotime($row['TimeUnix'].' UTC') : false;

        return $time === false ? null : $time;
    }
}
