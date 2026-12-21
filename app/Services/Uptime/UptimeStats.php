<?php

namespace App\Services\Uptime;

use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;

/**
 * Uptime % from incidents (specs/uptime.md, "Incidents"): for a period,
 * 1 − (incident time inside it) / (the part of it the check existed and was
 * not paused). Read from the app database, so 90 days works although the
 * metrics behind the charts are kept for 30.
 *
 * Only the current pause is known (`paused_at`); a past pause spell is not
 * recorded, so a check paused and resumed counts that spell as up. A period
 * the check did not exist in at all is `null`, never 100 %.
 */
class UptimeStats
{
    /**
     * Uptime % for each named window ending now.
     *
     * @param  Collection<int, UptimeIncident>  $incidents  the check's incidents, any order
     * @param  array<string, int>  $windows  label => seconds
     * @return array<string, float|null>
     */
    public function percentages(UptimeCheck $check, Collection $incidents, array $windows, CarbonImmutable $now): array
    {
        $percentages = [];

        foreach ($windows as $label => $seconds) {
            $percentages[$label] = $this->percentage($check, $incidents, $now->subSeconds($seconds), $now, $now);
        }

        return $percentages;
    }

    /**
     * Uptime % per UTC day, oldest first, for the last `$days` days (today
     * included, up to now).
     *
     * @param  Collection<int, UptimeIncident>  $incidents
     * @return list<array{date: string, uptime: float|null, downSeconds: int}>
     */
    public function daily(UptimeCheck $check, Collection $incidents, int $days, CarbonImmutable $now): array
    {
        $bars = [];
        $today = $now->startOfDay();

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $start = $today->subDays($offset);
            $end = $offset === 0 ? $now : $start->addDay();

            $bars[] = [
                'date' => $start->format('Y-m-d'),
                'uptime' => $this->percentage($check, $incidents, $start, $end, $now),
                'downSeconds' => $this->downSeconds($incidents, $start, $end, $now),
            ];
        }

        return $bars;
    }

    /**
     * Uptime % over `[from, to)`, or null when the check did not exist (or
     * was paused) for any of it.
     *
     * @param  Collection<int, UptimeIncident>  $incidents
     */
    public function percentage(UptimeCheck $check, Collection $incidents, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $now): ?float
    {
        $created = $check->created_at !== null ? CarbonImmutable::instance($check->created_at) : $from;
        $start = $from->max($created);
        $end = $to->min($now);

        if (! $check->enabled && $check->paused_at !== null) {
            $end = $end->min(CarbonImmutable::instance($check->paused_at));
        }

        $observed = $end->getTimestamp() - $start->getTimestamp();

        if ($observed <= 0) {
            return null;
        }

        $down = $this->downSeconds($incidents, $start, $end, $now);

        return round(max(0, 100 * (1 - $down / $observed)), 3);
    }

    /**
     * Seconds of incident inside `[from, to)`; an open incident runs to now.
     *
     * @param  Collection<int, UptimeIncident>  $incidents
     */
    public function downSeconds(Collection $incidents, DateTimeInterface $from, DateTimeInterface $to, CarbonImmutable $now): int
    {
        $down = 0;
        $fromTs = $from->getTimestamp();
        $toTs = $to->getTimestamp();

        foreach ($incidents as $incident) {
            $start = max($fromTs, $incident->started_at->getTimestamp());
            $end = min($toTs, ($incident->ended_at ?? $now)->getTimestamp());

            if ($end > $start) {
                $down += $end - $start;
            }
        }

        return $down;
    }
}
