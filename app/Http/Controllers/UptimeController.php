<?php

namespace App\Http\Controllers;

use App\Enums\UptimeState;
use App\Http\Controllers\Concerns\ResolvesTeamProjects;
use App\Http\Requests\Uptime\SaveUptimeCheckRequest;
use App\Models\Project;
use App\Models\Team;
use App\Models\UptimeCheck;
use App\Models\UptimeIncident;
use App\Services\Metrics\MetricQuery;
use App\Services\Uptime\ProbeStatus;
use App\Services\Uptime\UptimeBadge;
use App\Services\Uptime\UptimeProbes;
use App\Services\Uptime\UptimeStats;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Uptime pages (specs/uptime.md, "UI"): the check list with the agents'
 * own checks below it, one check's page, and the editor.
 *
 * Everything but the response-time chart and the agent checks reads the app
 * database: state and the latest reading are the evaluator's, uptime % comes
 * from incidents. The two ClickHouse reads are deferred props, so the page
 * paints without waiting on them.
 */
class UptimeController extends Controller
{
    use ResolvesTeamProjects;

    /**
     * How long a check may be muted for.
     */
    public const MUTE_DURATIONS = ['1h' => 3_600, '1d' => 86_400, '1w' => 604_800];

    /**
     * The windows the check page's uptime figures cover.
     */
    public const UPTIME_WINDOWS = ['24h' => 86_400, '7d' => 604_800, '30d' => 2_592_000, '90d' => 7_776_000];

    /**
     * The ranges the response-time chart may show (metrics are kept 30 days).
     */
    public const CHART_RANGES = ['1h' => 3_600, '24h' => 86_400, '7d' => 604_800, '30d' => 2_592_000];

    /**
     * The days of bars on the list.
     */
    private const BAR_DAYS = 30;

    /**
     * The incidents the check page lists.
     */
    private const INCIDENT_LIMIT = 50;

    /**
     * How far back a region's latest run is looked for, whatever range the
     * chart shows.
     */
    private const LATEST_RUN_DAYS = 7;

    public function __construct(
        private readonly UptimeStats $stats,
        private readonly UptimeProbes $probes,
        private readonly ProbeStatus $probeStatus,
    ) {}

    /**
     * The check list, newest trouble first.
     */
    public function index(Request $request, MetricQuery $metrics): Response
    {
        $team = $this->team($request);
        $projects = $this->projects($team);
        $now = CarbonImmutable::now('UTC');

        $checks = UptimeCheck::query()
            ->whereIn('project_id', $projects->modelKeys())
            ->with('project:id,name,slug')
            ->get();

        $incidents = UptimeIncident::query()
            ->whereIn('uptime_check_id', $checks->modelKeys())
            ->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>=', $now->subDays(self::BAR_DAYS)->startOfDay()))
            ->get()
            ->groupBy('uptime_check_id');

        $rows = $checks
            ->sortBy(fn (UptimeCheck $check): string => self::stateRank($check).'|'.mb_strtolower($check->name))
            ->values()
            ->map(function (UptimeCheck $check) use ($incidents, $now): array {
                $checkIncidents = $incidents->get($check->id) ?? new Collection;

                return [
                    ...$this->summary($check, $now),
                    'uptime30d' => $this->stats->percentage($check, $checkIncidents, $now->subDays(30), $now, $now),
                    'daily' => $this->stats->daily($check, $checkIncidents, self::BAR_DAYS, $now),
                ];
            })
            ->all();

        $projectIds = $this->projectIds($projects, null);
        $projectNames = $projects->mapWithKeys(fn (Project $project): array => [(string) $project->id => $project->name])->all();

        return Inertia::render('uptime/Index', [
            'checks' => $rows,
            'counts' => [
                'up' => $checks->where('enabled', true)->where('state', UptimeState::Up)->count(),
                'degraded' => $checks->where('enabled', true)->where('state', UptimeState::Degraded)->count(),
                'down' => $checks->where('enabled', true)->where('state', UptimeState::Down)->count(),
                'unknown' => $checks->where('enabled', true)->where('state', UptimeState::Unknown)->count(),
                'paused' => $checks->where('enabled', false)->count(),
            ],
            'probes' => $this->probeSummary($now),
            'projects' => $projects->map(fn (Project $project): array => ['id' => $project->id, 'name' => $project->name, 'slug' => $project->slug])->values()->all(),
            'agentChecks' => Inertia::defer(function () use ($metrics, $projectIds, $projectNames, $now): array {
                $result = $metrics->uptimeAgentChecks($projectIds, Carbon::instance($now->subDay()), Carbon::instance($now));

                return [
                    'checks' => array_map(fn (array $check): array => [
                        ...$check,
                        'projectName' => $projectNames[$check['projectId']] ?? '',
                        'lastSeen' => CarbonImmutable::createFromTimestampUTC($check['lastSeen'])->toIso8601ZuluString(),
                    ], $result['checks']),
                    'truncated' => $result['truncated'],
                    'unavailable' => $result['unavailable'],
                ];
            }),
        ]);
    }

    /**
     * One check: its figures, its response time by region and its incidents.
     */
    public function show(Request $request, string $currentTeam, UptimeCheck $uptimeCheck, MetricQuery $metrics): Response
    {
        $team = $this->team($request);
        $now = CarbonImmutable::now('UTC');

        $validated = $request->validate([
            'range' => ['nullable', 'string', Rule::in(array_keys(self::CHART_RANGES))],
        ]);
        $range = $validated['range'] ?? '24h';

        $uptimeCheck->load('project:id,name,slug,team_id');

        $incidents = UptimeIncident::query()
            ->where('uptime_check_id', $uptimeCheck->id)
            ->where(fn ($query) => $query->whereNull('ended_at')->orWhere('ended_at', '>=', $now->subSeconds(max(self::UPTIME_WINDOWS))))
            ->get();

        $listed = UptimeIncident::query()
            ->where('uptime_check_id', $uptimeCheck->id)
            ->latest('started_at')
            ->limit(self::INCIDENT_LIMIT)
            ->get();

        $projectIds = [(string) $uptimeCheck->project_id];

        return Inertia::render('uptime/Show', [
            'check' => [
                ...$this->summary($uptimeCheck, $now),
                'headerNames' => self::headerNames($uptimeCheck),
                'hasBody' => (string) $uptimeCheck->body !== '',
                'validations' => $uptimeCheck->validations,
                'followRedirects' => $uptimeCheck->follow_redirects,
            ],
            'uptime' => $this->stats->percentages($uptimeCheck, $incidents, self::UPTIME_WINDOWS, $now),
            'daily' => $this->stats->daily($uptimeCheck, $incidents, 90, $now),
            'incidents' => $listed->map(fn (UptimeIncident $incident): array => $this->incidentSummary($incident, $uptimeCheck, $team, $now))->all(),
            // The list stops at INCIDENT_LIMIT; the count does not.
            'incidentCount' => $listed->count() < self::INCIDENT_LIMIT
                ? $listed->count()
                : UptimeIncident::query()->where('uptime_check_id', $uptimeCheck->id)->count(),
            'probes' => $this->probeSummary($now),
            'range' => $range,
            'ranges' => array_keys(self::CHART_RANGES),
            'muteDurations' => array_keys(self::MUTE_DURATIONS),
            'responseTimes' => Inertia::defer(function () use ($metrics, $projectIds, $uptimeCheck, $now, $range): array {
                $from = $now->subSeconds(self::CHART_RANGES[$range]);
                $result = $metrics->uptimeResponseTimes($projectIds, $uptimeCheck->id, Carbon::instance($from), Carbon::instance($now));

                return [
                    'interval' => $result['interval'],
                    'from' => $from->toIso8601ZuluString(),
                    'to' => $now->toIso8601ZuluString(),
                    'regions' => array_map(fn (string $region, array $series): array => [
                        'region' => $region,
                        'points' => $series['points'],
                        'failures' => $series['failures'],
                    ], array_keys($result['regions']), $result['regions']),
                    'unavailable' => $result['unavailable'],
                ];
            }),
            'latestRuns' => Inertia::defer(function () use ($metrics, $projectIds, $uptimeCheck, $now): array {
                $result = $metrics->uptimeLatestRuns($projectIds, $uptimeCheck->id, Carbon::instance($now->subDays(self::LATEST_RUN_DAYS)), Carbon::instance($now));

                return [
                    'days' => self::LATEST_RUN_DAYS,
                    'regions' => array_map(fn (string $region, array $run): array => [
                        'region' => $region,
                        ...$run,
                        'at' => CarbonImmutable::createFromTimestampUTC($run['at'])->toIso8601ZuluString(),
                    ], array_keys($result['regions']), $result['regions']),
                    'unavailable' => $result['unavailable'],
                ];
            }),
        ]);
    }

    /**
     * The editor, empty.
     */
    public function create(Request $request): Response
    {
        $team = $this->team($request);
        $projects = $this->projects($team);
        $project = $projects->firstWhere('slug', $request->query('project'));

        return Inertia::render('uptime/Edit', [
            'check' => null,
            ...$this->editorOptions($projects),
            'defaults' => ['projectId' => ($project ?? $projects->first())?->id],
        ]);
    }

    /**
     * Save a new check. The probes pick it up on their next config poll.
     */
    public function store(SaveUptimeCheckRequest $request): RedirectResponse
    {
        $team = $this->team($request);

        $check = new UptimeCheck;
        $this->fill($check, $request);
        $check->created_by = $request->user()?->id;
        $this->ensureUnique($check);
        $check->save();

        $this->forgetBadge($team);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Uptime check created. The first results arrive within two minutes.')]);

        return to_route('uptime.show', ['current_team' => $team->slug, 'uptimeCheck' => $check->id]);
    }

    /**
     * The editor, filled. Header values are never sent back: only names.
     */
    public function edit(Request $request, string $currentTeam, UptimeCheck $uptimeCheck): Response
    {
        $team = $this->team($request);

        return Inertia::render('uptime/Edit', [
            'check' => [
                'id' => $uptimeCheck->id,
                'projectId' => $uptimeCheck->project_id,
                'name' => $uptimeCheck->name,
                'url' => $uptimeCheck->url,
                'method' => $uptimeCheck->method,
                'headerNames' => self::headerNames($uptimeCheck),
                'body' => (string) $uptimeCheck->body,
                'validations' => $uptimeCheck->validations,
                'interval' => $uptimeCheck->interval,
                'followRedirects' => $uptimeCheck->follow_redirects,
            ],
            ...$this->editorOptions($this->projects($team)),
            'defaults' => ['projectId' => $uptimeCheck->project_id],
        ]);
    }

    /**
     * Save a check. A changed request is a new target: the probes drop the
     * old one and start the new one on their next poll; state and incidents
     * stay with the check.
     */
    public function update(SaveUptimeCheckRequest $request, string $currentTeam, UptimeCheck $uptimeCheck): RedirectResponse
    {
        $team = $this->team($request);

        $this->fill($uptimeCheck, $request);
        $this->ensureUnique($uptimeCheck);
        $uptimeCheck->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Uptime check saved.')]);

        return to_route('uptime.show', ['current_team' => $team->slug, 'uptimeCheck' => $uptimeCheck->id]);
    }

    /**
     * Delete a check and its incidents. Its alert history stays.
     */
    public function destroy(Request $request, string $currentTeam, UptimeCheck $uptimeCheck): RedirectResponse
    {
        $team = $this->team($request);

        $uptimeCheck->delete();
        $this->forgetBadge($team);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Uptime check deleted.')]);

        return to_route('uptime.index', ['current_team' => $team->slug]);
    }

    /**
     * Pause or resume. A paused check is not probed or judged, and its state
     * is unknown; an open incident is closed, since nobody is watching.
     */
    public function toggle(Request $request, string $currentTeam, UptimeCheck $uptimeCheck): RedirectResponse
    {
        $team = $this->team($request);
        $enabled = ! $uptimeCheck->enabled;
        $now = now();

        $uptimeCheck->forceFill([
            'enabled' => $enabled,
            'paused_at' => $enabled ? null : $now,
            'state' => UptimeState::Unknown,
            'state_changed_at' => $now,
            'failing_regions' => [],
        ])->save();

        if (! $enabled) {
            UptimeIncident::query()->where('uptime_check_id', $uptimeCheck->id)->whereNull('ended_at')->update(['ended_at' => $now]);
        }

        $this->forgetBadge($team);
        Inertia::flash('toast', ['type' => 'success', 'message' => $enabled ? __('Uptime check resumed.') : __('Uptime check paused.')]);

        return back();
    }

    /**
     * Silence a check's notifications for a while; events are still recorded.
     */
    public function mute(Request $request, string $currentTeam, UptimeCheck $uptimeCheck): RedirectResponse
    {
        $validated = $request->validate([
            'until' => ['required', 'string', Rule::in([...array_keys(self::MUTE_DURATIONS), 'off'])],
        ]);

        $until = $validated['until'];

        $uptimeCheck->forceFill([
            'muted_until' => $until === 'off' ? null : now()->addSeconds(self::MUTE_DURATIONS[$until]),
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $until === 'off' ? __('Uptime check unmuted.') : __('Uptime check muted.'),
        ]);

        return back();
    }

    /**
     * One row's worth of a check.
     *
     * @return array<string, mixed>
     */
    private function summary(UptimeCheck $check, CarbonImmutable $now): array
    {
        $tlsDays = $check->tls_expires_at !== null
            ? (int) floor($now->diffInSeconds($check->tls_expires_at, false) / 86_400)
            : null;

        return [
            'id' => $check->id,
            'name' => $check->name,
            'url' => $check->url,
            'host' => $check->host(),
            'method' => $check->method,
            'interval' => $check->interval,
            'project' => ['id' => $check->project->id, 'name' => $check->project->name, 'slug' => $check->project->slug],
            'state' => $check->state->value,
            'stateChangedAt' => $check->state_changed_at?->toIso8601ZuluString(),
            'enabled' => $check->enabled,
            'pausedAt' => $check->paused_at?->toIso8601ZuluString(),
            'mutedUntil' => $check->isMuted() ? $check->muted_until?->toIso8601ZuluString() : null,
            'failingRegions' => $check->failing_regions ?? [],
            'lastCheckedAt' => $check->last_checked_at?->toIso8601ZuluString(),
            'lastResponseMs' => $check->last_response_ms,
            'lastStatusCode' => $check->last_status_code,
            'lastError' => $check->last_error,
            'tlsExpiresAt' => $check->tls_expires_at?->toIso8601ZuluString(),
            'tlsDaysLeft' => $tlsDays,
            'createdAt' => $check->created_at?->toIso8601ZuluString(),
        ];
    }

    /**
     * One incident, with the logs over its window.
     *
     * @return array<string, mixed>
     */
    private function incidentSummary(UptimeIncident $incident, UptimeCheck $check, Team $team, CarbonImmutable $now): array
    {
        $from = CarbonImmutable::instance($incident->started_at)->subMinutes(5);
        $to = CarbonImmutable::instance($incident->ended_at ?? $now)->addMinutes(5)->min($now);

        return [
            'id' => $incident->id,
            'startedAt' => $incident->started_at->toIso8601ZuluString(),
            'endedAt' => $incident->ended_at?->toIso8601ZuluString(),
            'durationSeconds' => $incident->durationSeconds(Carbon::instance($now)),
            'cause' => $incident->cause->value,
            'regions' => $incident->regions,
            'statusCode' => $incident->status_code,
            'errorMessage' => $incident->error_message,
            'logsHref' => route('logs.index', [
                'current_team' => $team->slug,
                'project' => $check->project->slug,
                'from' => $from->toIso8601ZuluString(),
                'to' => $to->toIso8601ZuluString(),
            ]),
        ];
    }

    /**
     * The probe regions and whether each is reporting.
     *
     * @return array{regions: list<array{region: string, probes: list<array{name: string, lastSeen: string|null}>, silent: bool}>, quorum: int, singleRegion: bool}
     */
    private function probeSummary(CarbonImmutable $now): array
    {
        $silentAfter = (int) config('uptime.probe_silent_after', 180);
        $regions = [];

        foreach ($this->probes->all() as $probe) {
            $seen = $this->probeStatus->lastSeen($probe->name);
            $regions[$probe->region]['region'] = $probe->region;
            $regions[$probe->region]['probes'][] = [
                'name' => $probe->name,
                'lastSeen' => $seen !== null ? CarbonImmutable::createFromTimestampUTC($seen)->toIso8601ZuluString() : null,
            ];
            $fresh = $seen !== null && $now->getTimestamp() - $seen <= $silentAfter;
            $regions[$probe->region]['silent'] = ! $fresh && ($regions[$probe->region]['silent'] ?? true);
        }

        ksort($regions);

        return [
            'regions' => array_values($regions),
            'quorum' => $this->probes->quorum(),
            'singleRegion' => $this->probes->singleRegion(),
        ];
    }

    /**
     * What the editor may offer.
     *
     * @param  Collection<int, Project>  $projects
     * @return array<string, mixed>
     */
    private function editorOptions(Collection $projects): array
    {
        return [
            'projects' => $projects->map(fn (Project $project): array => ['id' => $project->id, 'name' => $project->name, 'slug' => $project->slug])->values()->all(),
            'methods' => UptimeCheck::METHODS,
            'intervals' => array_map('intval', (array) config('uptime.intervals', [60, 300])),
            'validationTypes' => UptimeCheck::VALIDATION_TYPES,
        ];
    }

    private function fill(UptimeCheck $check, SaveUptimeCheckRequest $request): void
    {
        $method = (string) $request->validated('method');
        $body = (string) $request->validated('body');

        $check->fill([
            'project_id' => (int) $request->validated('project_id'),
            'name' => trim((string) $request->validated('name')),
            'url' => trim((string) $request->validated('url')),
            'method' => $method,
            'headers' => $request->headers($check->exists ? ($check->headers ?? []) : []),
            'body' => $body === '' || in_array($method, ['GET', 'HEAD'], true) ? null : $body,
            'validations' => $request->validations(),
            'interval' => (int) $request->validated('interval'),
            'follow_redirects' => (bool) $request->validated('follow_redirects', true),
        ]);
    }

    /**
     * The names of the headers a check sends. PHP turns a name that is all
     * digits into an integer key, so each is made a string again.
     *
     * @return list<string>
     */
    private static function headerNames(UptimeCheck $check): array
    {
        return array_map('strval', array_keys($check->headers ?? []));
    }

    /**
     * A project holds one check per exact request.
     *
     * @throws ValidationException
     */
    private function ensureUnique(UptimeCheck $check): void
    {
        $key = UptimeCheck::targetKeyFor($check);

        $taken = UptimeCheck::query()
            ->where('project_id', $check->project_id)
            ->where('target_key', $key)
            ->when($check->exists, fn ($query) => $query->whereKeyNot($check->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'url' => 'This project already has a check for this exact request.',
            ]);
        }
    }

    /**
     * Down first, then degraded, unknown, up, paused.
     */
    private static function stateRank(UptimeCheck $check): int
    {
        if (! $check->enabled) {
            return 5;
        }

        return match ($check->state) {
            UptimeState::Down => 0,
            UptimeState::Degraded => 1,
            UptimeState::Unknown => 2,
            UptimeState::Up => 3,
        };
    }

    private function forgetBadge(Team $team): void
    {
        UptimeBadge::forget($team);
    }
}
