<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesTeamProjects;
use App\Http\Requests\Metrics\SaveDashboardRequest;
use App\Models\Dashboard;
use App\Models\MetricCard;
use App\Models\Team;
use App\Services\Metrics\DashboardCards;
use App\Services\Metrics\MetricFilters;
use App\Services\Metrics\MetricQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Metrics page's Dashboards tab: the team's dashboards and cards, one
 * dashboard's charts, and the (dashboard, card) mapping between them.
 *
 * Not {@see DashboardController}, which is the built-in overview. Both
 * `{dashboard}` and `{metricCard}` are bound through the team in the route,
 * so another team's id is a 404.
 */
class MetricDashboardsController extends Controller
{
    use ResolvesTeamProjects;

    /**
     * How many cards one deferred request reads. A dashboard's charts arrive
     * in groups side by side, so one slow metric does not hold up the rest.
     */
    private const CARDS_PER_REQUEST = 4;

    /**
     * List the team's dashboards, and every card with the dashboards it is on.
     */
    public function index(Request $request): Response
    {
        $team = $this->team($request);

        return Inertia::render('metrics/dashboards/Index', [
            'filters' => MetricFilters::fromRequest($request)->toArray(),
            'dashboards' => self::dashboardOptions($team),
            'cards' => $this->cards($team),
        ]);
    }

    /**
     * Show one dashboard: its cards at once, their charts deferred.
     */
    public function show(Request $request, string $currentTeam, Dashboard $dashboard, MetricQuery $metrics): Response
    {
        $team = $this->team($request);
        $window = MetricFilters::fromRequest($request);
        $teamProjectIds = $this->projectIds($this->projects($team), null);
        $cards = $dashboard->cards()->with('project')->get();
        $charts = [];

        foreach ($cards->values() as $index => $card) {
            // Narrowed from the team's own ids, never read off the card alone.
            $projectIds = $card->project_id === null
                ? $teamProjectIds
                : array_values(array_intersect($teamProjectIds, [(string) $card->project_id]));

            $charts['card'.$card->id] = Inertia::defer(
                fn (): array => $metrics->series($projectIds, $card->filtersFor($window->from, $window->to)),
                'charts-'.intdiv($index, self::CARDS_PER_REQUEST),
            );
        }

        return Inertia::render('metrics/dashboards/Show', [
            'filters' => $window->toArray(),
            'dashboard' => ['id' => $dashboard->id, 'name' => $dashboard->name],
            'cards' => $cards->map(fn (MetricCard $card): array => [
                ...$card->toSummary(),
                'width' => $card->getRelationValue('pivot')->width,
            ])->values(),
            'library' => $this->cards($team),
            'dashboards' => self::dashboardOptions($team),
            'maxCards' => Dashboard::MAX_CARDS,
            'charts' => $charts,
        ]);
    }

    /**
     * Create an empty dashboard and open it.
     */
    public function store(SaveDashboardRequest $request): RedirectResponse
    {
        $team = $this->team($request);

        $dashboard = Dashboard::query()->create([
            'team_id' => $team->getKey(),
            'name' => $request->validated('name'),
            'created_by' => $request->user()?->getKey(),
        ]);

        return to_route('metrics.dashboards.show', ['current_team' => $team->slug, 'dashboard' => $dashboard->id]);
    }

    /**
     * Rename a dashboard.
     */
    public function update(SaveDashboardRequest $request, string $currentTeam, Dashboard $dashboard): RedirectResponse
    {
        $dashboard->update(['name' => $request->validated('name')]);

        return back();
    }

    /**
     * Delete a dashboard. Its cards stay in the team's library.
     */
    public function destroy(Request $request, string $currentTeam, Dashboard $dashboard): RedirectResponse
    {
        $dashboard->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Dashboard deleted. Its cards are still saved.')]);

        return to_route('metrics.dashboards.index', ['current_team' => $this->team($request)->slug]);
    }

    /**
     * Map a card to a dashboard, or set the width of one already there.
     */
    public function putCard(Request $request, string $currentTeam, Dashboard $dashboard, MetricCard $metricCard, DashboardCards $mapping): RedirectResponse
    {
        $validated = $request->validate(['width' => ['sometimes', 'string', Rule::in(DashboardCards::WIDTHS)]]);

        $mapping->add($dashboard, $metricCard, $validated['width'] ?? null);

        return back();
    }

    /**
     * Unmap a card from a dashboard.
     */
    public function removeCard(string $currentTeam, Dashboard $dashboard, MetricCard $metricCard, DashboardCards $mapping): RedirectResponse
    {
        $mapping->remove($dashboard, $metricCard);

        return back();
    }

    /**
     * Change the order of a dashboard's cards.
     */
    public function reorderCards(Request $request, string $currentTeam, Dashboard $dashboard, DashboardCards $mapping): RedirectResponse
    {
        $validated = $request->validate([
            'card_ids' => ['required', 'array', 'max:'.Dashboard::MAX_CARDS],
            'card_ids.*' => ['integer', 'distinct'],
        ]);

        $mapping->reorder($dashboard, array_values(array_map(intval(...), $validated['card_ids'])));

        return back();
    }

    /**
     * The team's dashboards, for the list and for every picker.
     *
     * @return list<array{id: int, name: string, cards: int}>
     */
    public static function dashboardOptions(Team $team): array
    {
        return array_values(Dashboard::query()
            ->whereBelongsTo($team)
            ->withCount('cards')
            ->orderBy('name')
            ->get()
            ->map(fn (Dashboard $dashboard): array => [
                'id' => $dashboard->id,
                'name' => $dashboard->name,
                'cards' => (int) $dashboard->cards_count,
            ])
            ->all());
    }

    /**
     * Every card of the team, with the ids of the dashboards it is on.
     *
     * @return list<array<string, mixed>>
     */
    private function cards(Team $team): array
    {
        return array_values(MetricCard::query()
            ->whereBelongsTo($team)
            ->with(['project', 'dashboards'])
            ->orderBy('name')
            ->get()
            ->map(fn (MetricCard $card): array => [
                ...$card->toSummary(),
                'dashboardIds' => $card->dashboards->modelKeys(),
            ])
            ->all());
    }
}
