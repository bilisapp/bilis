<?php

namespace App\Services\Uptime;

use Illuminate\Contracts\Cache\Repository;

/**
 * Proof that `uptime:evaluate` is still judging: when its last tick ran, how
 * many checks it judged and how many it could not read. Read by
 * `GET /health/uptime`.
 *
 * Without it a stopped scheduler is invisible in the worst way — every check
 * simply stays "up".
 */
class UptimeHeartbeat
{
    public const KEY = 'uptime.heartbeat';

    /**
     * Older than this and the evaluator is considered stopped: three missed
     * ticks, so one slow run does not page anyone.
     */
    public const MAX_AGE_SECONDS = 180;

    public function __construct(private readonly Repository $cache) {}

    /**
     * Record a tick.
     */
    public function beat(int $at, int $judged, int $unread): void
    {
        $this->cache->forever(self::KEY, ['at' => $at, 'judged' => $judged, 'unread' => $unread]);
    }

    /**
     * The last tick, or null when there has never been one.
     *
     * @return array{at: int, judged: int, unread: int}|null
     */
    public function last(): ?array
    {
        $beat = $this->cache->get(self::KEY);

        if (! is_array($beat) || ! is_numeric($beat['at'] ?? null)) {
            return null;
        }

        return ['at' => (int) $beat['at'], 'judged' => (int) ($beat['judged'] ?? 0), 'unread' => (int) ($beat['unread'] ?? 0)];
    }
}
