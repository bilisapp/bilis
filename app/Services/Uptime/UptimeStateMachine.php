<?php

namespace App\Services\Uptime;

use App\Enums\UptimeCause;
use App\Enums\UptimeState;

/**
 * Turns each region's latest probe runs into one state for a check
 * (specs/uptime.md, "The verdict"). Pure: no database, no ClickHouse, no
 * clock — `$now` and the canary gate's verdicts are passed in.
 *
 * - A run **fails** on a transport error, a status outside 2xx/3xx or a failed
 *   validation; the probe has already classified it as `up` or not.
 * - **Canary gate:** a run in a minute when its region's canaries failed is
 *   discarded, as if it never arrived.
 * - **Silence:** a region whose latest counted run is older than one interval
 *   plus {@see GRACE_SECONDS} abstains; it never votes "down".
 * - **down** = at least `$quorum` voting regions failed their last two runs.
 *   **degraded** = any voting region's latest run failed, short of that.
 *   **up** otherwise. Fewer than `$quorum` voting regions → **unknown**.
 *
 * A down verdict carries `failingSince`: the earliest failed run of the
 * unbroken streak that made it, as far back as the runs given reach.
 *
 * Two runs of one region at the same second (two probes on one shard) count
 * as one, passing if either passed: a disagreement inside a region is the
 * probe's problem, not the site's.
 *
 * @phpstan-type Run array{at: int, up: bool, cause: string, status: int|null, error: string, ms: float}
 */
final class UptimeStateMachine
{
    /**
     * How late a run may be — ingest flush, probe buffering, the tick — before
     * its region is treated as silent.
     */
    public const GRACE_SECONDS = 150;

    /**
     * @param  array<string, list<Run>>  $runsByRegion  newest first or in any order
     * @param  array<string, array<int, true>>  $canaryFailed  region => minute start (unix) => true
     */
    public function judge(array $runsByRegion, int $quorum, int $interval, int $now, array $canaryFailed = []): UptimeVerdict
    {
        $quorum = max(1, $quorum);
        $freshAfter = $now - $interval - self::GRACE_SECONDS;
        $pairAfter = $now - (2 * $interval) - self::GRACE_SECONDS;

        $voting = [];
        $failingLatest = [];
        $failingTwice = [];
        $failingSince = null;
        $latestRuns = [];

        foreach ($runsByRegion as $region => $runs) {
            $runs = $this->counted($runs, $canaryFailed[$region] ?? []);

            if ($runs === [] || $runs[0]['at'] < $freshAfter) {
                continue;
            }

            $voting[] = $region;
            $latestRuns[$region] = $runs[0];

            if ($runs[0]['up']) {
                continue;
            }

            $failingLatest[] = $region;

            if (isset($runs[1]) && ! $runs[1]['up'] && $runs[1]['at'] >= $pairAfter) {
                $failingTwice[] = $region;
                $streakStart = $this->streakStart($runs, $interval);
                $failingSince = min($failingSince ?? $streakStart, $streakStart);
            }
        }

        sort($voting);
        sort($failingLatest);

        $state = match (true) {
            count($voting) < $quorum => UptimeState::Unknown,
            count($failingTwice) >= $quorum => UptimeState::Down,
            $failingLatest !== [] => UptimeState::Degraded,
            default => UptimeState::Up,
        };

        return $this->verdict($state, $failingLatest, $voting, $latestRuns, $state === UptimeState::Down ? $failingSince : null);
    }

    /**
     * When the newest run's unbroken streak of failures began: back until a
     * run that passed, or a gap too wide to say nothing passed inside it.
     *
     * @param  list<Run>  $runs  counted runs, newest first, the newest failed
     */
    private function streakStart(array $runs, int $interval): int
    {
        $start = $runs[0]['at'];

        foreach (array_slice($runs, 1) as $run) {
            if ($run['up'] || $start - $run['at'] > $interval + self::GRACE_SECONDS) {
                break;
            }

            $start = $run['at'];
        }

        return $start;
    }

    /**
     * The runs that count, newest first: canary-gated minutes removed, and
     * runs at the same second merged.
     *
     * @param  list<Run>  $runs
     * @param  array<int, true>  $gatedMinutes
     * @return list<Run>
     */
    private function counted(array $runs, array $gatedMinutes): array
    {
        $byTime = [];

        foreach ($runs as $run) {
            if (isset($gatedMinutes[$run['at'] - ($run['at'] % 60)])) {
                continue;
            }

            $existing = $byTime[$run['at']] ?? null;

            if ($existing === null || (! $existing['up'] && $run['up'])) {
                $byTime[$run['at']] = $run;
            }
        }

        krsort($byTime);

        return array_values($byTime);
    }

    /**
     * @param  list<string>  $failing
     * @param  list<string>  $voting
     * @param  array<string, Run>  $latestRuns
     */
    private function verdict(UptimeState $state, array $failing, array $voting, array $latestRuns, ?int $failingSince): UptimeVerdict
    {
        if ($latestRuns === []) {
            return new UptimeVerdict($state, $failing, $voting);
        }

        $byTime = array_values($latestRuns);
        usort($byTime, fn (array $a, array $b): int => $b['at'] <=> $a['at']);
        $newest = $byTime[0];

        $failed = array_map(fn (string $region): array => $latestRuns[$region], $failing);
        usort($failed, fn (array $a, array $b): int => $b['at'] <=> $a['at']);
        $culprit = $failed[0] ?? null;

        $passing = array_values(array_filter($latestRuns, fn (array $run): bool => $run['up']));
        $timings = array_map(fn (array $run): float => $run['ms'], $passing !== [] ? $passing : array_values($latestRuns));
        sort($timings);

        return new UptimeVerdict(
            state: $state,
            failingRegions: $failing,
            votingRegions: $voting,
            cause: $culprit !== null ? (UptimeCause::tryFrom($culprit['cause']) ?? UptimeCause::Transport) : null,
            statusCode: ($culprit ?? $newest)['status'] ?? null,
            error: $culprit !== null && $culprit['error'] !== '' ? $culprit['error'] : null,
            responseMs: round($timings[intdiv(count($timings), 2)], 1),
            lastRunAt: $newest['at'],
            failingSince: $failingSince,
        );
    }
}
