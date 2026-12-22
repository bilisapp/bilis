<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesTeamProjects;
use App\Http\Requests\StatusPages\SaveStatusPageRequest;
use App\Models\StatusPage;
use App\Models\Team;
use App\Models\UptimeCheck;
use App\Services\StatusPages\Domains\DomainSettings;
use App\Services\StatusPages\StatusPageReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A team's status pages, managed (specs/status-pages.md). The pages
 * themselves are {@see PublicStatusPageController}'s.
 */
class StatusPagesController extends Controller
{
    use ResolvesTeamProjects;

    public function __construct(private readonly StatusPageReport $report) {}

    public function index(Request $request): Response
    {
        $pages = StatusPage::query()
            ->where('team_id', $this->team($request)->id)
            ->withCount('checks')
            ->with('domain')
            ->orderBy('name')
            ->get();

        return Inertia::render('status-pages/Index', [
            'pages' => $pages->map(fn (StatusPage $page): array => [
                'id' => $page->id,
                'name' => $page->name,
                'published' => $page->published,
                'publicUrl' => $page->publicUrl(),
                'checks' => (int) $page->checks_count,
            ])->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        $team = $this->team($request);

        return Inertia::render('status-pages/Edit', [
            'page' => null,
            'domain' => null,
            'defaults' => ['name' => $team->name, 'slug' => $this->freeSlug($team)],
            'outages' => [],
            ...$this->editorOptions($team),
        ]);
    }

    public function store(SaveStatusPageRequest $request): RedirectResponse
    {
        $team = $this->team($request);
        $page = new StatusPage(['team_id' => $team->id, 'created_by' => $request->user()?->id]);
        $this->save($page, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status page created.')]);

        return to_route('status-pages.edit', ['current_team' => $team->slug, 'statusPage' => $page->id]);
    }

    public function edit(Request $request, string $currentTeam, StatusPage $statusPage): Response
    {
        return Inertia::render('status-pages/Edit', [
            'page' => [
                'id' => $statusPage->id,
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'homepageUrl' => (string) $statusPage->homepage_url,
                'published' => $statusPage->published,
                'showResponseTimes' => $statusPage->show_response_times,
                'publicUrl' => $statusPage->publicUrl(),
                'checks' => $statusPage->checks->map(fn (UptimeCheck $check): array => [
                    'id' => $check->id,
                    'name' => (string) $check->getRelationValue('pivot')->getAttribute('public_name'),
                ])->all(),
            ],
            'domain' => $this->domain($statusPage),
            'defaults' => null,
            // Lazy: the editor polls `domain` while one is being set up.
            'outages' => function () use ($statusPage): array {
                $report = $this->report->build($statusPage);

                return [...$report['ongoing'], ...$report['past']];
            },
            ...$this->editorOptions($this->team($request)),
        ]);
    }

    public function update(SaveStatusPageRequest $request, string $currentTeam, StatusPage $statusPage): RedirectResponse
    {
        $this->save($statusPage, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status page saved.')]);

        return back();
    }

    public function destroy(Request $request, string $currentTeam, StatusPage $statusPage): RedirectResponse
    {
        $statusPage->delete();
        $this->report->forget($statusPage);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status page deleted.')]);

        return to_route('status-pages.index', ['current_team' => $this->team($request)->slug]);
    }

    /**
     * The public page as it stands, published or not.
     */
    public function preview(string $currentTeam, StatusPage $statusPage): View
    {
        return view('status.show', ['page' => $statusPage, 'report' => $this->report->build($statusPage), 'preview' => true]);
    }

    /**
     * The custom domain card; null when this instance does not offer domains.
     *
     * @return array<string, mixed>|null
     */
    private function domain(StatusPage $page): ?array
    {
        if (! DomainSettings::enabled()) {
            return null;
        }

        $domain = $page->domain;

        return [
            'target' => DomainSettings::target(),
            'current' => $domain === null ? null : [
                'host' => $domain->host,
                'recordName' => $domain->recordName(),
                'recordValue' => $domain->recordValue(),
                'problem' => $domain->problem?->value,
                'verifiedAt' => $domain->verified_at?->toIso8601String(),
                'liveAt' => $domain->live_at?->toIso8601String(),
                'failingSince' => $domain->failing_since?->toIso8601String(),
                'checkedAt' => $domain->checked_at?->toIso8601String(),
                'nextCheckAt' => $domain->next_check_at?->toIso8601String(),
            ],
        ];
    }

    private function save(StatusPage $page, SaveStatusPageRequest $request): void
    {
        $page->fill($request->safe()->only(['name', 'slug', 'homepage_url', 'published', 'show_response_times']));

        DB::transaction(function () use ($page, $request): void {
            $page->save();
            $page->checks()->sync($request->checks());
        });

        $this->report->forget($page);
    }

    /**
     * What the editor may offer: every check of the team, by project.
     *
     * @return array<string, mixed>
     */
    private function editorOptions(Team $team): array
    {
        $checks = UptimeCheck::query()
            ->whereHas('project', fn ($query) => $query->where('team_id', $team->id))
            ->with('project:id,name')
            ->orderBy('name')
            ->get();

        return [
            'availableChecks' => $checks->map(fn (UptimeCheck $check): array => [
                'id' => $check->id,
                'name' => $check->name,
                'host' => $check->host(),
                'project' => $check->project->name,
            ])->all(),
            'maxChecks' => StatusPage::MAX_CHECKS,
            'publicBase' => rtrim((string) config('app.url'), '/').'/status/',
        ];
    }

    /**
     * An address from the team's name that nobody has.
     */
    private function freeSlug(Team $team): string
    {
        $slug = Str::limit(Str::slug($team->name), 50, '');
        $slug = strlen($slug) < 3 ? 'status-'.$team->id : trim($slug, '-');

        return StatusPage::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(5)) : $slug;
    }
}
