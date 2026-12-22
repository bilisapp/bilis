<?php

namespace App\Services\StatusPages;

use App\Enums\UptimeState;
use App\Models\StatusPage;
use App\Models\StatusPageUpdate;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Services\Metrics\MetricQuery;
use App\Services\Uptime\UptimeStats;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything a public status page says, as plain arrays (specs/status-pages.md).
 *
 * Built for strangers: it carries public names, times and percentages, and
 * never a check's URL, its own name, a status code, an error message or a
 * response time in milliseconds. It also knows nothing about the address the
 * page is served from.
 *
 * A check is down here while it has an open incident, the same thing its
 * uptime % counts. "Degraded" (some region failed, short of the quorum) is not
 * shown: it is often one probe's network. A check nobody has judged recently
 * is `unknown`, never up, so a stopped evaluator cannot promise that all is well.
 *
 * @phpstan-type Update array{id: int, author: string|null, body: string, at: string}
 * @phpstan-type Outage array{id: int, title: string, startedAt: string, endedAt: string|null, duration: string, updates: list<Update>}
 * @phpstan-type Service array{name: string, state: 'up'|'down'|'unknown', uptime: string, bars: list<array{level: 'none'|'ok'|'warn'|'error', title: string}>, summary: string}
 * @phpstan-type Trace array{name: string|null, downFor: string|null, lines: list<array{height: float, down: bool}>, from: string, downAt: array{label: string, left: float}|null, minutes: int}
 * @phpstan-type Report array{state: 'up'|'down'|'unknown', headline: string, lead: string, services: list<Service>, traces: list<Trace>, ongoing: list<Outage>, past: list<Outage>, updatedAt: string}
 */
class StatusPageReport
{
    public const DAYS = 90;

    /**
     * Lines one trace draws: two hours of a check that runs every minute.
     */
    public const LINES = 120;

    /**
     * Services down at once that each get their own trace.
     */
    private const MAX_TRACES = 3;

    private const PAST_LIMIT = 10;

    /**
     * Checks that went down within this many seconds of each other are one
     * outage to a visitor.
     */
    private const SAME_OUTAGE_SECONDS = 300;

    /**
     * Seconds a report is fresh, then seconds it may still be served while a
     * new one is built after the response: an outage is when everyone looks.
     */
    private const CACHE_SECONDS = [20, 60];

    public function __construct(
        private readonly UptimeStats $stats,
        private readonly MetricQuery $metrics,
        private readonly Repository $cache,
    ) {}

    /**
     * The report, shared by everyone looking at the page.
     *
     * @return Report
     */
    public function cached(StatusPage $page): array
    {
        return $this->cache->flexible(self::cacheKey($page), self::CACHE_SECONDS, fn (): array => $this->build($page));
    }

    /**
     * Drop the shared report after its page was edited or written on.
     */
    public function forget(StatusPage $page): void
    {
        $this->cache->forget(self::cacheKey($page));
    }

    /**
     * @return Report
     */
    public function build(StatusPage $page): array
    {
        $now = CarbonImmutable::now('UTC');
        $checks = $page->checks()->get();
        $since = $now->subDays(self::DAYS - 1)->startOfDay();

        $incidents = UptimeIncident::query()
            ->whereIn('uptime_check_id', $checks->modelKeys())
            ->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>=', $since))
            ->oldest('started_at')
            ->oldest('id')
            ->get();
        $byCheck = $incidents->groupBy('uptime_check_id');

        $names = $checks->mapWithKeys(fn (UptimeCheck $check): array => [$check->id => self::publicName($check)])->all();
        $states = $checks->mapWithKeys(fn (UptimeCheck $check): array => [
            $check->id => self::state($check, $byCheck->get($check->id) ?? new Collection, $now),
        ])->all();

        $outages = $this->outages($page, $incidents, $names, $now);
        $ongoing = array_values(array_filter($outages, fn (array $outage): bool => $outage['endedAt'] === null));
        $past = array_values(array_filter($outages, fn (array $outage): bool => $outage['endedAt'] !== null));

        return [
            ...$this->answer($checks, $names, $states, $byCheck, $now),
            'services' => array_values($checks
                ->map(fn (UptimeCheck $check): array => $this->service($check, $names[$check->id], $states[$check->id], $byCheck->get($check->id) ?? new Collection, $now))
                ->all()),
            'traces' => $page->show_response_times ? $this->traces($checks, $names, $states, $byCheck, $now) : [],
            'ongoing' => $ongoing,
            'past' => array_slice($past, 0, self::PAST_LIMIT),
            'updatedAt' => $now->toIso8601ZuluString(),
        ];
    }

    /**
     * The one line a visitor came for, and the sentence under it.
     *
     * @param  Collection<int, UptimeCheck>  $checks
     * @param  array<int, string>  $names
     * @param  array<int, 'up'|'down'|'unknown'>  $states
     * @param  Collection<int|string, covariant Collection<int, UptimeIncident>>  $incidents
     * @return array{state: 'up'|'down'|'unknown', headline: string, lead: string}
     */
    private function answer(Collection $checks, array $names, array $states, Collection $incidents, CarbonImmutable $now): array
    {
        $down = array_keys($states, 'down', true);
        $unknown = array_keys($states, 'unknown', true);
        $total = count($states);

        if ($total === 0) {
            return ['state' => 'unknown', 'headline' => 'Nothing to report yet', 'lead' => 'No services have been added to this page.'];
        }

        if ($down !== []) {
            $since = collect($down)
                ->map(fn (int $id): int => (int) $incidents->get($id)?->whereNull('ended_at')->first()?->started_at->getTimestamp())
                ->min();
            $since = CarbonImmutable::createFromTimestampUTC((int) $since);
            $headline = match (true) {
                count($down) === 1 => $names[$down[0]].(StatusWords::arePlural([$names[$down[0]]]) ? ' are' : ' is').' down',
                count($down) === $total => 'Everything is down',
                default => count($down).' services are down',
            };
            $lead = 'Down for '.StatusWords::duration($now->getTimestamp() - $since->getTimestamp()).', since '.self::moment($since, $now).' UTC.';

            if (count($down) < $total && $unknown === []) {
                $lead .= ' Everything else is working.';
            }

            return ['state' => 'down', 'headline' => $headline, 'lead' => $lead];
        }

        if (count($unknown) === $total) {
            return ['state' => 'unknown', 'headline' => 'We can’t tell right now', 'lead' => 'There are no recent checks, so we don’t know whether everything is working.'];
        }

        if ($unknown !== []) {
            return [
                'state' => 'unknown',
                'headline' => 'No known problems',
                'lead' => 'We have no recent checks for '.Arr::join(array_map(fn (int $id): string => $names[$id], $unknown), ', ', ' and ').'.',
            ];
        }

        $last = $incidents->flatten(1)->sortBy('ended_at')->last();

        return [
            'state' => 'up',
            'headline' => 'Everything is working',
            'lead' => $last instanceof UptimeIncident && $last->ended_at !== null
                ? 'The last outage ended '.$last->ended_at->diffForHumans(['other' => $now, 'syntax' => Carbon::DIFF_RELATIVE_TO_NOW, 'skip' => ['week', 'month', 'year']]).', after '.StatusWords::duration($last->durationSeconds()).'.'
                : 'No outages recorded in the last '.self::DAYS.' days.',
        ];
    }

    /**
     * @param  Collection<int, UptimeIncident>  $incidents
     * @param  'up'|'down'|'unknown'  $state
     * @return Service
     */
    private function service(UptimeCheck $check, string $name, string $state, Collection $incidents, CarbonImmutable $now): array
    {
        $lost = 0;
        $bars = [];

        foreach ($this->stats->daily($check, $incidents, self::DAYS, $now) as $day) {
            $level = match (true) {
                $day['uptime'] === null => 'none',
                $day['downSeconds'] === 0 => 'ok',
                $day['uptime'] < 99 => 'error',
                default => 'warn',
            };
            $lost += in_array($level, ['warn', 'error'], true) ? 1 : 0;
            $bars[] = [
                'level' => $level,
                'title' => CarbonImmutable::parse($day['date'], 'UTC')->format('j M').': '.match ($level) {
                    'none' => 'not monitored',
                    'ok' => 'no downtime',
                    default => 'down for '.StatusWords::duration($day['downSeconds']),
                },
            ];
        }

        return [
            'name' => $name,
            'state' => $state,
            'uptime' => StatusWords::uptime($this->stats->percentage($check, $incidents, $now->subDays(self::DAYS - 1)->startOfDay(), $now, $now)),
            'bars' => $bars,
            'summary' => $lost === 0 ? 'No downtime in '.self::DAYS.' days' : 'Downtime on '.$lost.' of '.self::DAYS.' days',
        ];
    }

    /**
     * One line per run: how slow it was against the service's own usual, and
     * where it stopped answering. While something is down, each service that is
     * down (three at most); otherwise all of them together.
     *
     * @param  Collection<int, UptimeCheck>  $checks
     * @param  array<int, string>  $names
     * @param  array<int, 'up'|'down'|'unknown'>  $states
     * @param  Collection<int|string, covariant Collection<int, UptimeIncident>>  $incidents
     * @return list<Trace>
     */
    private function traces(Collection $checks, array $names, array $states, Collection $incidents, CarbonImmutable $now): array
    {
        $down = $checks->filter(fn (UptimeCheck $check): bool => $states[$check->id] === 'down')->take(self::MAX_TRACES);

        if ($down->isNotEmpty()) {
            $traces = $down->map(fn (UptimeCheck $check): ?array => $this->trace(
                new Collection([$check]),
                $names[$check->id],
                $incidents->get($check->id) ?? new Collection,
                $now,
            ));
        } else {
            $up = $checks->filter(fn (UptimeCheck $check): bool => $states[$check->id] === 'up');
            // Services checked every five minutes would leave holes between
            // the others' lines, so only the most frequent ones are drawn.
            $traces = $up->isEmpty()
                ? new Collection
                : new Collection([$this->trace($up->where('interval', $up->min('interval')), null, new Collection, $now)]);
        }

        return array_values($traces->filter()->all());
    }

    /**
     * @param  Collection<int, UptimeCheck>  $checks  sharing one interval
     * @param  Collection<int, UptimeIncident>  $incidents
     * @return Trace|null null when the metric store did not answer or holds nothing to draw
     */
    private function trace(Collection $checks, ?string $name, Collection $incidents, CarbonImmutable $now): ?array
    {
        $interval = max(60, (int) $checks->first()?->interval);
        // The bucket being filled now is left out: it would read as a gap.
        $end = intdiv($now->getTimestamp(), $interval) * $interval;
        $start = $end - self::LINES * $interval;

        $readings = $this->metrics->uptimeTrace(
            $checks->mapWithKeys(fn (UptimeCheck $check): array => [$check->id => (string) $check->project_id])->all(),
            $interval,
            Carbon::createFromTimestampUTC($start),
            Carbon::createFromTimestampUTC($end - 1),
        );

        if ($readings === null || ($readings === [] && $incidents->isEmpty())) {
            return null;
        }

        $ratios = [];

        foreach ($readings as $buckets) {
            $usual = collect($buckets)->median();

            foreach ($buckets as $bucket => $ms) {
                $ratios[$bucket][] = $usual > 0 ? $ms / $usual : 1.0;
            }
        }

        $lines = [];
        $downAt = null;

        for ($index = 0; $index < self::LINES; $index++) {
            $bucket = $start + $index * $interval;
            $isDown = $this->stats->downSeconds($incidents, Carbon::createFromTimestampUTC($bucket), Carbon::createFromTimestampUTC($bucket + $interval), $now) > 0;
            $values = $isDown ? [] : ($ratios[$bucket] ?? []);

            // The usual response stands at 45% of the height, so slower has room.
            $lines[] = [
                'height' => $values === [] ? 0.0 : round(min(100, max(3, 45 * array_sum($values) / count($values))), 1),
                'down' => $isDown,
            ];
        }

        $open = $incidents->whereNull('ended_at')->first();

        if ($open !== null) {
            // The left edge of the first empty line, not the second it began.
            $left = 100 * intdiv($open->started_at->getTimestamp() - $start, $interval) / self::LINES;

            // Near either end it would run into the labels already there.
            if ($left >= 14 && $left <= 84) {
                $downAt = ['label' => $open->started_at->utc()->format('H:i'), 'left' => round($left, 1)];
            }
        }

        return [
            'name' => $name,
            'downFor' => $open !== null ? StatusWords::duration($open->durationSeconds(Carbon::instance($now))) : null,
            'lines' => $lines,
            'from' => CarbonImmutable::createFromTimestampUTC($start)->format('H:i'),
            'downAt' => $downAt,
            'minutes' => intdiv($interval, 60),
        ];
    }

    /**
     * Incidents as a visitor counts them, newest first: checks that went down
     * together are one outage, lasting until the last of them is back.
     *
     * @param  Collection<int, UptimeIncident>  $incidents  oldest first
     * @param  array<int, string>  $names
     * @return list<Outage>
     */
    private function outages(StatusPage $page, Collection $incidents, array $names, CarbonImmutable $now): array
    {
        /** @var list<list<UptimeIncident>> $groups */
        $groups = [];

        foreach ($incidents as $incident) {
            $last = count($groups) - 1;

            if ($last >= 0 && $incident->started_at->getTimestamp() - $groups[$last][0]->started_at->getTimestamp() <= self::SAME_OUTAGE_SECONDS) {
                $groups[$last][] = $incident;
            } else {
                $groups[] = [$incident];
            }
        }

        $updates = $page->updates()->whereIn('uptime_incident_id', $incidents->pluck('id')->all())->get()->groupBy('uptime_incident_id');

        return array_map(function (array $group) use ($names, $updates, $now): array {
            $members = new Collection($group);
            $first = $group[0];
            $open = $members->contains(fn (UptimeIncident $incident): bool => $incident->ended_at === null);
            $end = $open ? null : $members->max(fn (UptimeIncident $incident): int => (int) $incident->ended_at?->getTimestamp());
            $affected = array_values($members->map(fn (UptimeIncident $incident): string => $names[$incident->uptime_check_id])->unique()->all());
            $plural = StatusWords::arePlural($affected);

            return [
                'id' => $first->id,
                'title' => Arr::join($affected, ', ', ' and ').' '.($open ? ($plural ? 'are' : 'is') : ($plural ? 'were' : 'was')).' down',
                'startedAt' => CarbonImmutable::instance($first->started_at)->toIso8601ZuluString(),
                'endedAt' => $end !== null ? CarbonImmutable::createFromTimestampUTC($end)->toIso8601ZuluString() : null,
                'duration' => StatusWords::duration(($end ?? $now->getTimestamp()) - $first->started_at->getTimestamp()),
                'updates' => array_values($members
                    ->flatMap(fn (UptimeIncident $incident) => $updates->get($incident->id) ?? [])
                    ->sortByDesc('id')
                    ->map(fn (StatusPageUpdate $update): array => [
                        'id' => $update->id,
                        'author' => $update->author,
                        'body' => $update->body,
                        'at' => (string) $update->created_at?->toIso8601ZuluString(),
                    ])
                    ->all()),
            ];
        }, array_reverse($groups));
    }

    /**
     * @param  Collection<int, UptimeIncident>  $incidents
     * @return 'up'|'down'|'unknown'
     */
    private static function state(UptimeCheck $check, Collection $incidents, CarbonImmutable $now): string
    {
        if (! $check->enabled) {
            return 'unknown';
        }

        if ($incidents->contains(fn (UptimeIncident $incident): bool => $incident->ended_at === null)) {
            return 'down';
        }

        $staleAfter = max(600, 3 * $check->interval);

        if ($check->last_checked_at === null || $now->getTimestamp() - $check->last_checked_at->getTimestamp() > $staleAfter) {
            return 'unknown';
        }

        return in_array($check->state, [UptimeState::Up, UptimeState::Degraded], true) ? 'up' : 'unknown';
    }

    /**
     * `21:18` today, `20 Dec, 21:18` before that.
     */
    private static function moment(CarbonImmutable $at, CarbonImmutable $now): string
    {
        return $at->format($at->isSameDay($now) ? 'H:i' : 'j M, H:i');
    }

    private static function publicName(UptimeCheck $check): string
    {
        return (string) $check->getRelationValue('pivot')->getAttribute('public_name');
    }

    private static function cacheKey(StatusPage $page): string
    {
        return 'status-page:'.$page->id;
    }
}
