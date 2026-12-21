<?php

namespace App\Services\Uptime;

use App\Enums\AlertEventType;
use App\Enums\UptimeCause;
use App\Enums\UptimeState;
use App\Models\AlertEvent;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Services\Alerting\AlertNotifier;
use App\Services\Metrics\MetricQuery;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One `uptime:evaluate` tick (specs/uptime.md, "Evaluator", "Incidents",
 * "Notifications").
 *
 * One ClickHouse read per batch of enabled checks ({@see MetricQuery::uptimeRuns()}),
 * then per check: the pure {@see UptimeStateMachine}, the check's new state,
 * an incident opened on the way into `down` and closed on the way back to
 * `up`, and alert events — `uptime_down`, `uptime_recovered`,
 * `uptime_tls_expiring` — written with `insertOrIgnore` on a unique dedupe key
 * and handed to {@see AlertNotifier} only once inserted, after commit. A muted
 * check records its events and sends nothing.
 *
 * An overloaded ClickHouse skips the whole tick: every check keeps its state,
 * because "no reading" is not "no runs" — treating it as silence would turn
 * every check `unknown` and back again.
 */
class UptimeEvaluator
{
    /**
     * Checks judged per chunk; one transaction each.
     */
    private const CHUNK = 500;

    /**
     * The most projects named in one read, whatever their size: the id list
     * travels as a query parameter.
     */
    private const PROJECTS_PER_READ = 500;

    /**
     * The canary gate's answers for this tick, so batches sharing a region
     * and minute ask the cache once.
     *
     * @var array<string, array<int, bool>>
     */
    private array $gateMemo = [];

    public function __construct(
        private readonly MetricQuery $metrics,
        private readonly UptimeStateMachine $machine,
        private readonly UptimeProbes $probes,
        private readonly ProbeStatus $status,
        private readonly AlertNotifier $notifier,
        private readonly UptimeHeartbeat $heartbeat,
        private readonly Repository $config,
    ) {}

    /**
     * Judge every enabled check once.
     *
     * The fleet is read in batches of projects sized by how many checks they
     * hold ({@see batches()}), so one read never nears the row limit however
     * many checks exist, and a batch ClickHouse cannot answer keeps its own
     * checks' state without holding up the rest.
     *
     * @return array{checks: int, changed: int, events: int, skipped: bool, unread: int}
     */
    public function evaluate(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now('UTC');
        $result = ['checks' => 0, 'changed' => 0, 'events' => 0, 'skipped' => false, 'unread' => 0];

        $maxInterval = max([60, ...array_map('intval', (array) $this->config->get('uptime.intervals', [60, 300]))]);
        $from = Carbon::instance($now->subSeconds(2 * $maxInterval + UptimeStateMachine::GRACE_SECONDS));
        $to = Carbon::instance($now->addSecond());
        $quorum = $this->probes->quorum();
        $this->gateMemo = [];

        foreach ($this->batches() as [$projectIds, $checkCount, $idRange]) {
            $runs = $this->metrics->uptimeRuns(array_map('strval', $projectIds), $from, $to, $idRange);

            if ($runs === null) {
                $result['skipped'] = true;
                $result['unread'] += $checkCount;

                continue;
            }

            $this->judgeBatch($projectIds, $idRange, $runs, $quorum, $now, $result);
        }

        $this->heartbeat->beat($now->getTimestamp(), $result['checks'], $result['unread']);

        return $result;
    }

    /**
     * Enabled checks grouped into reads: whole projects, packed until a batch
     * holds about as many checks as one read can return rows for across every
     * region. A project larger than that is split into ranges of check ids —
     * a range, not a list, because it travels as query parameters.
     *
     * @return list<array{0: list<int>, 1: int, 2: array{0: int, 1: int}|null}> project ids, the checks they hold, and the first and last check id when it is one part of a project
     */
    private function batches(): array
    {
        $configured = $this->config->get('uptime.checks_per_read');
        $budget = is_numeric($configured) && (int) $configured > 0
            ? (int) $configured
            : max(500, intdiv(intdiv(MetricQuery::UPTIME_RUNS_ROW_LIMIT, 2), max(1, count($this->probes->regions()))));

        $counts = UptimeCheck::query()
            ->where('enabled', true)
            ->groupBy('project_id')
            ->orderBy('project_id')
            ->selectRaw('project_id, count(*) as checks')
            ->toBase()
            ->pluck('checks', 'project_id');

        $batches = [];
        $ids = [];
        $size = 0;

        foreach ($counts as $projectId => $checks) {
            $checks = (int) $checks;

            if ($checks > $budget) {
                array_push($batches, ...$this->splitProject((int) $projectId, $budget));

                continue;
            }

            if ($ids !== [] && ($size + $checks > $budget || count($ids) >= self::PROJECTS_PER_READ)) {
                $batches[] = [$ids, $size, null];
                [$ids, $size] = [[], 0];
            }

            $ids[] = (int) $projectId;
            $size += $checks;
        }

        if ($ids !== []) {
            $batches[] = [$ids, $size, null];
        }

        return $batches;
    }

    /**
     * One oversized project's enabled checks, `$budget` at a time.
     *
     * @return list<array{0: list<int>, 1: int, 2: array{0: int, 1: int}}>
     */
    private function splitProject(int $projectId, int $budget): array
    {
        return array_values(UptimeCheck::query()
            ->where('enabled', true)
            ->where('project_id', $projectId)
            ->orderBy('id')
            ->toBase()
            ->pluck('id')
            ->chunk($budget)
            ->map(fn (Collection $ids): array => [[$projectId], $ids->count(), [(int) $ids->first(), (int) $ids->last()]])
            ->all());
    }

    /**
     * Judge the enabled checks of one batch of projects from its read.
     *
     * A run is matched on its project as well as its check: anyone can send a
     * metric carrying another team's `uptime.check_id` with their own API key,
     * and only the project on the row says who wrote it.
     *
     * @param  list<int>  $projectIds
     * @param  array{0: int, 1: int}|null  $idRange
     * @param  list<array{projectId: int, checkId: int, region: string, runs: list<array{at: int, up: bool, cause: string, status: int|null, error: string, ms: float}>, tlsRemaining: float|null}>  $runs
     * @param  array{checks: int, changed: int, events: int, skipped: bool, unread: int}  $result
     */
    private function judgeBatch(array $projectIds, ?array $idRange, array $runs, int $quorum, CarbonImmutable $now, array &$result): void
    {
        $byCheck = [];

        foreach ($runs as $row) {
            $byCheck[$row['projectId']][$row['checkId']][$row['region']] = $row;
        }

        $gate = $this->canaryGate($runs);

        UptimeCheck::query()
            ->where('enabled', true)
            ->whereIn('project_id', $projectIds)
            ->when($idRange !== null, fn ($query) => $query->whereBetween('id', $idRange))
            ->with(['project:id,team_id,slug,name', 'openIncident'])
            ->chunkById(self::CHUNK, function ($checks) use ($byCheck, $quorum, $gate, $now, &$result): void {
                $eventIds = [];

                DB::transaction(function () use ($checks, $byCheck, $quorum, $gate, $now, &$result, &$eventIds): void {
                    foreach ($checks as $check) {
                        /** @var UptimeCheck $check */
                        $result['checks']++;
                        $regions = $byCheck[$check->project_id][$check->id] ?? [];

                        $verdict = $this->machine->judge(
                            array_map(fn (array $row): array => $row['runs'], $regions),
                            $quorum,
                            $check->interval,
                            $now->getTimestamp(),
                            $gate,
                        );

                        [$changed, $ids] = $this->apply($check, $verdict, $this->tlsRemaining($regions), $now);
                        $result['changed'] += $changed ? 1 : 0;
                        $eventIds = [...$eventIds, ...$ids];
                    }

                    if ($eventIds !== []) {
                        DB::afterCommit(function () use ($eventIds): void {
                            AlertEvent::query()->whereKey($eventIds)->with('uptimeCheck')->orderBy('id')->get()
                                ->each(function (AlertEvent $event): void {
                                    if ($event->uptimeCheck?->isMuted() !== true) {
                                        $this->notifier->notify($event);
                                    }
                                });
                        });
                    }
                });

                $result['events'] += count($eventIds);
            });
    }

    /**
     * Write one verdict: the check's fields, its incident and its events.
     *
     * @return array{0: bool, 1: list<int>} whether the state changed, and the new event ids
     */
    private function apply(UptimeCheck $check, UptimeVerdict $verdict, ?float $tlsRemaining, CarbonImmutable $now): array
    {
        $previous = $check->state;
        $eventIds = [];
        $incident = $check->openIncident;

        $check->forceFill([
            'failing_regions' => $verdict->failingRegions,
            'last_checked_at' => $verdict->lastRunAt !== null ? CarbonImmutable::createFromTimestampUTC($verdict->lastRunAt) : $check->last_checked_at,
            'last_response_ms' => $verdict->responseMs ?? $check->last_response_ms,
            'last_status_code' => $verdict->lastRunAt !== null ? $verdict->statusCode : $check->last_status_code,
            'last_error' => $verdict->lastRunAt !== null ? ($verdict->error !== null ? Str::limit($verdict->error, 500) : null) : $check->last_error,
        ]);

        if ($tlsRemaining !== null && $verdict->lastRunAt !== null) {
            $check->tls_expires_at = Carbon::createFromTimestampUTC($verdict->lastRunAt + (int) round($tlsRemaining));
        }

        if ($verdict->state !== $previous) {
            $check->state = $verdict->state;
            $check->state_changed_at = Carbon::instance($now);
        }

        if ($verdict->state === UptimeState::Down && $incident === null) {
            $incident = UptimeIncident::query()->create([
                'uptime_check_id' => $check->id,
                'started_at' => $this->incidentStart($check, $verdict, $now),
                'cause' => $verdict->cause ?? UptimeCause::Transport,
                'regions' => $verdict->failingRegions,
                'status_code' => $verdict->statusCode,
                'error_message' => $verdict->error !== null ? Str::limit($verdict->error, 1000) : null,
            ]);
            $check->setRelation('openIncident', $incident);

            $eventIds[] = $this->record($check, AlertEventType::UptimeDown, "uptime:{$check->id}:{$incident->id}:down", $now, [
                ...$this->checkContext($check),
                'incident_id' => $incident->id,
                'started_at' => $incident->started_at->clone()->utc()->toIso8601ZuluString(),
                'state' => 'down',
                'cause' => $incident->cause->value,
                'regions' => $verdict->failingRegions,
                'status_code' => $verdict->statusCode,
                'error' => $incident->error_message,
                'single_region' => $this->probes->singleRegion(),
            ]);
        }

        if ($verdict->state === UptimeState::Up && $incident !== null) {
            $incident->forceFill(['ended_at' => $now])->save();
            $check->setRelation('openIncident', null);

            $eventIds[] = $this->record($check, AlertEventType::UptimeRecovered, "uptime:{$check->id}:{$incident->id}:recovered", $now, [
                ...$this->checkContext($check),
                'incident_id' => $incident->id,
                'state' => 'up',
                'cause' => $incident->cause->value,
                'regions' => $incident->regions,
                'started_at' => $incident->started_at->clone()->utc()->toIso8601ZuluString(),
                'duration_seconds' => $incident->durationSeconds(Carbon::instance($now)),
            ]);
        }

        if ($check->tls_expires_at !== null && $tlsRemaining !== null) {
            $eventIds[] = $this->tlsEvent($check, $now);
        }

        // A verdict is not an edit: `updated_at` stays the time the check's
        // own settings last changed, which is what the probe config's cheap
        // version is read from ({@see ProbeTargets::version()}).
        $check->timestamps = false;
        $check->save();
        $check->timestamps = true;

        return [$verdict->state !== $previous, array_values(array_filter($eventIds))];
    }

    /**
     * When an incident began: the earliest failed run of the regions that
     * made the verdict, not the tick that noticed it two runs later — so
     * downtime and uptime % count the outage from when it was first seen.
     * Never before the check existed, nor before its last incident ended.
     */
    private function incidentStart(UptimeCheck $check, UptimeVerdict $verdict, CarbonImmutable $now): CarbonImmutable
    {
        if ($verdict->failingSince === null) {
            return $now;
        }

        $lastEnded = UptimeIncident::query()
            ->where('uptime_check_id', $check->id)
            ->whereNotNull('ended_at')
            ->latest('ended_at')
            ->first();

        $floor = max(
            $check->created_at?->getTimestamp() ?? 0,
            $lastEnded?->ended_at?->getTimestamp() ?? 0,
        );

        return CarbonImmutable::createFromTimestampUTC(min($now->getTimestamp(), max($floor, $verdict->failingSince)));
    }

    /**
     * Record `uptime_tls_expiring` once per certificate (its expiry day) per
     * threshold: the smallest threshold the remaining time is under, so a
     * certificate first seen three days out does not also announce fourteen.
     */
    private function tlsEvent(UptimeCheck $check, CarbonImmutable $now): ?int
    {
        $expiresAt = CarbonImmutable::instance($check->tls_expires_at ?? $now);
        $daysLeft = $now->diffInSeconds($expiresAt, false) / 86_400;

        if ($daysLeft <= 0) {
            return null;
        }

        $thresholds = array_map('intval', (array) $this->config->get('uptime.tls_thresholds_days', [14, 3]));
        sort($thresholds);
        $crossed = null;

        foreach ($thresholds as $threshold) {
            if ($daysLeft <= $threshold) {
                $crossed = $threshold;

                break;
            }
        }

        if ($crossed === null) {
            return null;
        }

        return $this->record(
            $check,
            AlertEventType::UptimeTlsExpiring,
            "uptime:{$check->id}:tls:{$expiresAt->format('Y-m-d')}:{$crossed}",
            $now,
            [
                ...$this->checkContext($check),
                'state' => $check->state->value,
                'tls_expires_at' => $expiresAt->toIso8601ZuluString(),
                'days_left' => (int) floor($daysLeft),
                'threshold_days' => $crossed,
            ],
        );
    }

    /**
     * Insert one event unless its dedupe key exists.
     *
     * @param  array<string, mixed>  $context
     * @return int|null the new event's id, or null when it was already recorded
     */
    private function record(UptimeCheck $check, AlertEventType $type, string $dedupeKey, CarbonImmutable $now, array $context): ?int
    {
        $event = (new AlertEvent)->forceFill([
            'team_id' => $check->project->team_id,
            'alert_rule_id' => null,
            'alert_instance_id' => null,
            'uptime_check_id' => $check->id,
            'type' => $type,
            'labels' => [],
            'value' => null,
            'threshold' => null,
            'occurred_at' => $now,
            'context' => array_filter($context, fn (mixed $value): bool => $value !== null),
            'dedupe_key' => $dedupeKey,
            'created_at' => now(),
        ]);

        if (AlertEvent::query()->insertOrIgnore($event->getAttributes()) === 0) {
            return null;
        }

        $id = AlertEvent::query()->where('dedupe_key', $dedupeKey)->value('id');

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * What every uptime event says about its check, frozen when recorded.
     *
     * @return array<string, mixed>
     */
    private function checkContext(UptimeCheck $check): array
    {
        return [
            'check_id' => $check->id,
            'check_name' => $check->name,
            'url' => $check->url,
            'method' => $check->method,
            'project_id' => $check->project_id,
            'project_slug' => $check->project->slug,
            'project_name' => $check->project->name,
        ];
    }

    /**
     * The shortest certificate lifetime any region reported.
     *
     * @param  array<string, array{tlsRemaining: float|null}>  $regions
     */
    private function tlsRemaining(array $regions): ?float
    {
        $values = array_values(array_filter(array_map(fn (array $row): ?float => $row['tlsRemaining'], $regions), fn (?float $value): bool => $value !== null));

        return $values === [] ? null : min($values);
    }

    /**
     * The canary gate for every (region, minute) a run in this read fell in.
     *
     * @param  list<array{region: string, runs: list<array{at: int}>}>  $runs
     * @return array<string, array<int, true>>
     */
    private function canaryGate(array $runs): array
    {
        $minutes = [];

        foreach ($runs as $row) {
            foreach ($row['runs'] as $run) {
                $minutes[$row['region']][$run['at'] - ($run['at'] % 60)] = true;
            }
        }

        $gate = [];

        foreach ($minutes as $region => $starts) {
            foreach (array_keys($starts) as $minute) {
                if ($this->gateMemo[$region][$minute] ??= $this->status->canariesFailed($region, $minute)) {
                    $gate[$region][$minute] = true;
                }
            }
        }

        return $gate;
    }
}
