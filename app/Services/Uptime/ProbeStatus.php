<?php

namespace App\Services\Uptime;

use Illuminate\Contracts\Cache\Repository;

/**
 * What the probes said about themselves, kept in the cache rather than in
 * ClickHouse: when each was last heard from, and whether a region's canaries
 * failed in a given minute.
 *
 * Canary results decide whether a region's votes count (the canary gate,
 * specs/uptime.md). They are never stored as metric rows — a canary belongs
 * to no project — so this is the only place they exist, for 30 minutes.
 */
class ProbeStatus
{
    private const TTL_SECONDS = 1800;

    public function __construct(private readonly Repository $cache) {}

    /**
     * Record that a probe reported now.
     */
    public function seen(UptimeProbe $probe, int $at): void
    {
        $this->cache->put($this->seenKey($probe->name), $at, self::TTL_SECONDS * 48);
    }

    /**
     * When a probe last reported, as a unix time.
     */
    public function lastSeen(string $probeName): ?int
    {
        $value = $this->cache->get($this->seenKey($probeName));

        // Redis hands a stored number back as a numeric string.
        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * Record a canary run's outcome for its region and minute.
     *
     * Two atomic counters, never read-modify-write: several ingest workers
     * record the same minute at once, and a lost update here would decide
     * whether a region's votes count.
     *
     * A probe re-sends a batch Bilis could not store, so each run is counted
     * once: `$run` identifies it (probe, canary and time) and a second sight
     * of it changes nothing.
     */
    public function canary(string $region, int $at, bool $passed, string $run): void
    {
        if (! $this->cache->add('uptime:canary-run:'.hash('xxh128', $run), 1, self::TTL_SECONDS)) {
            return;
        }

        $key = $this->canaryKey($region, $at - ($at % 60), $passed);

        $this->cache->add($key, 0, self::TTL_SECONDS);
        $this->cache->increment($key);
    }

    /**
     * Whether most of a region's canaries failed in the minute
     * holding `$at`. A minute with no canary results is not a failure: the
     * gate only discards votes on evidence.
     */
    public function canariesFailed(string $region, int $at): bool
    {
        $minute = $at - ($at % 60);
        $failed = $this->cache->get($this->canaryKey($region, $minute, false));

        if (! is_numeric($failed) || (int) $failed === 0) {
            return false;
        }

        $passed = $this->cache->get($this->canaryKey($region, $minute, true));

        return (int) $failed > (is_numeric($passed) ? (int) $passed : 0);
    }

    private function seenKey(string $probeName): string
    {
        return 'uptime:probe-seen:'.$probeName;
    }

    private function canaryKey(string $region, int $minute, bool $passed): string
    {
        return 'uptime:canary:'.$region.':'.$minute.':'.($passed ? 'passed' : 'failed');
    }
}
