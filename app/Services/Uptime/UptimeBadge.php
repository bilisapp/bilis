<?php

namespace App\Services\Uptime;

use App\Enums\UptimeState;
use App\Models\Team;
use App\Models\UptimeCheck;
use Illuminate\Support\Facades\Cache;

/**
 * The count the sidebar puts beside "Uptime": checks down right now.
 *
 * Shaped like `AlertBadge`: shared with every page as a deferred prop in the
 * `nav` group, cached per team for a minute (the evaluator runs once a
 * minute), app database only. A muted check still counts — muting silences
 * notifications, not the truth; a paused one does not.
 *
 * @phpstan-type UptimeBadgeCounts array{down: int}
 */
class UptimeBadge
{
    public const CACHE_SECONDS = 60;

    /**
     * Drop a team's count, after a check was added, paused or deleted.
     */
    public static function forget(Team $team): void
    {
        Cache::forget(self::cacheKey((int) $team->getKey()));
    }

    public static function cacheKey(int $teamId): string
    {
        return "uptime:badge:{$teamId}";
    }

    /**
     * @return UptimeBadgeCounts
     */
    public function forTeam(Team $team): array
    {
        /** @var UptimeBadgeCounts */
        return Cache::remember(
            self::cacheKey((int) $team->getKey()),
            self::CACHE_SECONDS,
            fn (): array => [
                'down' => UptimeCheck::query()
                    ->where('enabled', true)
                    ->where('state', UptimeState::Down)
                    ->whereHas('project', fn ($query) => $query->where('team_id', $team->getKey()))
                    ->count(),
            ],
        );
    }
}
