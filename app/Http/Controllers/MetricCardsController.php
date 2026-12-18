<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesTeamProjects;
use App\Http\Requests\Metrics\SaveMetricCardRequest;
use App\Models\Dashboard;
use App\Models\MetricCard;
use App\Models\Team;
use App\Services\Metrics\DashboardCards;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Saving a metric chart as a card, and saying which dashboards it is on.
 *
 * Any member may do this, as with alert rules: a card only describes a chart
 * every member can already open in the explorer. `{metricCard}` is bound
 * through the team in the route.
 */
class MetricCardsController extends Controller
{
    use ResolvesTeamProjects;

    /**
     * Save a card and put it on the chosen dashboards.
     */
    public function store(SaveMetricCardRequest $request, DashboardCards $mapping): RedirectResponse
    {
        $team = $this->team($request);

        $this->save($request, $mapping, $team, new MetricCard([
            'team_id' => $team->getKey(),
            'created_by' => $request->user()?->getKey(),
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Card saved.')]);

        return back();
    }

    /**
     * Change a card everywhere it is shown, and which dashboards that is.
     */
    public function update(SaveMetricCardRequest $request, string $currentTeam, MetricCard $metricCard, DashboardCards $mapping): RedirectResponse
    {
        $this->save($request, $mapping, $this->team($request), $metricCard);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Card updated.')]);

        return back();
    }

    /**
     * Delete a card from every dashboard.
     */
    public function destroy(string $currentTeam, MetricCard $metricCard): RedirectResponse
    {
        $metricCard->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Card deleted.')]);

        return back();
    }

    /**
     * Card, new dashboard and mapping are saved together or not at all: a
     * full dashboard must not leave a half-saved card behind.
     */
    private function save(SaveMetricCardRequest $request, DashboardCards $mapping, Team $team, MetricCard $card): void
    {
        DB::transaction(function () use ($request, $mapping, $team, $card): void {
            $card->fill($request->cardAttributes())->save();

            $dashboards = $request->dashboards();
            $newName = $request->validated('new_dashboard');

            if (is_string($newName)) {
                $dashboards->push(Dashboard::query()->create([
                    'team_id' => $team->getKey(),
                    'name' => $newName,
                    'created_by' => $request->user()?->getKey(),
                ]));
            }

            $mapping->setDashboards($card, $dashboards);
        });
    }
}
