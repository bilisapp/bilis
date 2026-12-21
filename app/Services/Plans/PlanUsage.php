<?php

namespace App\Services\Plans;

use App\Models\Team;
use App\Services\ClickHouse\ClickHouseClient;
use App\Services\ClickHouse\ClickHouseException;
use App\Services\Uptime\ProbeResultFanOut;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Carbon;

/**
 * Where a team stands against the hosted Free plan.
 *
 * Nothing here gates anything. The numbers are shown, and when one is over
 * the app says so and points at a conversation — ingest is untouched, no
 * button is disabled, and no row is dropped. A limit that quietly deletes
 * telemetry is worse than no limit at all.
 *
 * Projects, members and alert rules are counted live from the app database:
 * they are three cheap queries and a stale count on the page a person just created a project from
 * reads as a bug. The event count is a pair of ClickHouse aggregates and is
 * cached for five minutes like `LogStorage`, with today's UTC date in the key
 * so yesterday's total can never survive midnight.
 *
 * Metric data points are a separate reading with a separate cache key: one
 * statement summing a count over the five `otel_metrics_*` tables. Each
 * reading fails on its own — an overloaded metrics read marks only the metric
 * meter unavailable, and the event count beside it stays exact.
 *
 * @phpstan-type PlanMetricPoints array{used: int, limit: int, since: string, unavailable: bool}
 * @phpstan-type PlanEvents array{used: int, limit: int, logs: int, spans: int, since: string, unavailable: bool}
 * @phpstan-type PlanAllowance array{used: int, limit: int}
 * @phpstan-type PlanUsageResult array{plan: string, projects: PlanAllowance, members: PlanAllowance, alertRules: PlanAllowance, events: PlanEvents, metricPoints: PlanMetricPoints, retentionDays: int, requestsPerMinute: int, warnAtPercent: int}
 */
class PlanUsage
{
    /**
     * How long a measured event count is reused.
     */
    private const CACHE_SECONDS = 300;

    /**
     * The five tables one metric data point can land in, one row per point.
     */
    private const METRIC_TABLES = [
        'otel_metrics_gauge',
        'otel_metrics_sum',
        'otel_metrics_histogram',
        'otel_metrics_exponential_histogram',
        'otel_metrics_summary',
    ];

    public function __construct(
        private readonly ClickHouseClient $client,
        private readonly CacheRepository $cache,
        private readonly PlanLimits $limits,
    ) {}

    /**
     * Measure one team against the Free plan.
     *
     * @param  list<string>  $projectIds
     * @return PlanUsageResult
     */
    public function forTeam(Team $team, array $projectIds): array
    {
        $since = Carbon::now('UTC')->startOfDay();

        return [
            'plan' => 'free',
            'projects' => [
                'used' => $team->projects()->count(),
                'limit' => $this->limits->projectsPerTeam(),
            ],
            'members' => [
                'used' => $team->members()->count(),
                'limit' => $this->limits->membersPerTeam(),
            ],
            'alertRules' => [
                'used' => $team->alertRules()->count(),
                'limit' => $this->limits->alertRulesPerTeam(),
            ],
            'events' => $this->events($projectIds, $since),
            'metricPoints' => $this->metricPoints($projectIds, $since),
            'retentionDays' => $this->limits->retentionDays(),
            'requestsPerMinute' => $this->limits->requestsPerMinute(),
            'warnAtPercent' => $this->limits->warnAtPercent(),
        ];
    }

    /**
     * Log records plus spans accepted since midnight UTC.
     *
     * A team with no projects short-circuits to zeroes without touching
     * ClickHouse at all — there is nothing to count and the dashboard of a
     * brand new team must not wait on an HTTP round trip to say so.
     *
     * @param  list<string>  $projectIds
     * @return PlanEvents
     */
    private function events(array $projectIds, Carbon $since): array
    {
        $limit = $this->limits->eventsPerDay();
        $sinceLabel = $since->format('Y-m-d H:i:s.u');

        if ($projectIds === []) {
            return [
                'used' => 0,
                'limit' => $limit,
                'logs' => 0,
                'spans' => 0,
                'since' => $sinceLabel,
                'unavailable' => false,
            ];
        }

        $key = 'plans.events.'.$since->format('Y-m-d').'.'.sha1(implode(',', $projectIds));

        /** @var array{logs: int, spans: int}|null $cached */
        $cached = $this->cache->get($key);

        if (is_array($cached)) {
            return [
                'used' => $cached['logs'] + $cached['spans'],
                'limit' => $limit,
                'logs' => $cached['logs'],
                'spans' => $cached['spans'],
                'since' => $sinceLabel,
                'unavailable' => false,
            ];
        }

        try {
            $counts = $this->count($projectIds, $since);
        } catch (ClickHouseException $exception) {
            if (! $exception->isOverload()) {
                throw $exception;
            }

            /*
             * Never cached: an outage must not freeze the card into "we do not
             * know" for the whole cache window.
             */
            report($exception);

            return [
                'used' => 0,
                'limit' => $limit,
                'logs' => 0,
                'spans' => 0,
                'since' => $sinceLabel,
                'unavailable' => true,
            ];
        }

        $this->cache->put($key, $counts, self::CACHE_SECONDS);

        return [
            'used' => $counts['logs'] + $counts['spans'],
            'limit' => $limit,
            'logs' => $counts['logs'],
            'spans' => $counts['spans'],
            'since' => $sinceLabel,
            'unavailable' => false,
        ];
    }

    /**
     * The two counts, each a plain SCHEMA.md R4 range read.
     *
     * Sort key `(ProjectId, Timestamp, ...)`, so this is `ProjectId IN` and a
     * closed `Timestamp` window and nothing else — no bucket expression, and
     * every value bound as a server-side parameter.
     *
     * @param  list<string>  $projectIds
     * @return array{logs: int, spans: int}
     */
    private function count(array $projectIds, Carbon $since): array
    {
        $params = [
            'projectIds' => $this->projectIdsParameter($projectIds),
            'from' => $since->format('Y-m-d H:i:s.u'),
            'to' => Carbon::now('UTC')->format('Y-m-d H:i:s.u'),
        ];

        $logs = $this->client->select(
            'SELECT count() AS LogsToday FROM otel_logs '
            .'WHERE ProjectId IN {projectIds:Array(String)} '
            .'AND Timestamp >= {from:DateTime64(9)} AND Timestamp <= {to:DateTime64(9)}',
            $params,
        );

        $spans = $this->client->select(
            'SELECT count() AS SpansToday FROM otel_traces '
            .'WHERE ProjectId IN {projectIds:Array(String)} '
            .'AND Timestamp >= {from:DateTime64(9)} AND Timestamp <= {to:DateTime64(9)}',
            $params,
        );

        return [
            'logs' => (int) ($logs[0]['LogsToday'] ?? 0),
            'spans' => (int) ($spans[0]['SpansToday'] ?? 0),
        ];
    }

    /**
     * Metric data points accepted since midnight UTC.
     *
     * Same rules as the event count: no projects means no HTTP call, the
     * reading is cached per UTC day under its own key, an overload is
     * reported as unavailable and never cached, anything else is rethrown.
     *
     * @param  list<string>  $projectIds
     * @return PlanMetricPoints
     */
    private function metricPoints(array $projectIds, Carbon $since): array
    {
        $limit = $this->limits->metricPointsPerDay();
        $sinceLabel = $since->format('Y-m-d H:i:s');

        $reading = fn (int $used, bool $unavailable = false): array => [
            'used' => $used,
            'limit' => $limit,
            'since' => $sinceLabel,
            'unavailable' => $unavailable,
        ];

        if ($projectIds === []) {
            return $reading(0);
        }

        $key = 'plans.metric-points.'.$since->format('Y-m-d').'.'.sha1(implode(',', $projectIds));

        $cached = $this->cache->get($key);

        if (is_int($cached)) {
            return $reading($cached);
        }

        try {
            $points = $this->countMetricPoints($projectIds, $since);
        } catch (ClickHouseException $exception) {
            if (! $exception->isOverload()) {
                throw $exception;
            }

            report($exception);

            return $reading(0, true);
        }

        $this->cache->put($key, $points, self::CACHE_SECONDS);

        return $reading($points);
    }

    /**
     * One statement over all five metric tables, each a SCHEMA.md R4 range read.
     *
     * `TimeUnix` is `DateTime('UTC')` — whole seconds (R14) — so the window is
     * bound as `DateTime('UTC')`, not the `DateTime64(9)` logs and spans use.
     * The tables partition by `toDate(TimeUnix)`, so today's window touches one
     * partition per table.
     *
     * Uptime results (`httpcheck.*` under `ServiceName = 'uptime'` — probe
     * runs and in-box agent checks alike) are not counted: a check is not
     * telemetry the team sends, and the number of checks is not metered
     * (specs/uptime.md). Both halves are needed: a team may well have a
     * service of its own called `uptime`, and its other metrics count. The
     * agent sends its checks with the team's key, so nothing in a row proves
     * who wrote it — acceptable, because the meter is soft and gates nothing.
     *
     * @param  list<string>  $projectIds
     */
    private function countMetricPoints(array $projectIds, Carbon $since): int
    {
        $branches = array_map(
            fn (string $table): string => 'SELECT count() AS c FROM '.$table.' '
                .'WHERE ProjectId IN {projectIds:Array(String)} '
                ."AND TimeUnix >= {from:DateTime('UTC')} AND TimeUnix <= {to:DateTime('UTC')} "
                ."AND NOT (ServiceName = {uptimeService:String} AND startsWith(MetricName, 'httpcheck.'))",
            self::METRIC_TABLES,
        );

        $rows = $this->client->select(
            'SELECT sum(c) AS MetricPointsToday FROM ('.implode(' UNION ALL ', $branches).')',
            [
                'projectIds' => $this->projectIdsParameter($projectIds),
                'from' => $since->format('Y-m-d H:i:s'),
                'to' => Carbon::now('UTC')->format('Y-m-d H:i:s'),
                'uptimeService' => ProbeResultFanOut::SERVICE_NAME,
            ],
        );

        return (int) ($rows[0]['MetricPointsToday'] ?? 0);
    }

    /**
     * Render a project id list the way ClickHouse expects an Array(String) parameter.
     *
     * @param  list<string>  $projectIds
     */
    private function projectIdsParameter(array $projectIds): string
    {
        $quoted = array_map(
            fn (string $id): string => "'".str_replace(['\\', "'"], ['\\\\', "\\'"], $id)."'",
            $projectIds,
        );

        return '['.implode(',', $quoted).']';
    }
}
