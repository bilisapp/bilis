<?php

namespace App\Enums;

/**
 * Where one uptime check stands, as the quorum of regions decided it
 * (specs/uptime.md, "Evaluator").
 *
 * - `Up`: no region's latest run failed.
 * - `Degraded`: some region's latest run failed, short of `down`.
 * - `Down`: at least the quorum of regions failed twice in a row.
 * - `Unknown`: too few regions voted (no probes, silent probes, canaries
 *   failing) or the check is paused. Never flipped to `Down` from here.
 */
enum UptimeState: string
{
    case Up = 'up';
    case Degraded = 'degraded';
    case Down = 'down';
    case Unknown = 'unknown';

    /**
     * All enum values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
