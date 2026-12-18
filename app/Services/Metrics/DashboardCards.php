<?php

namespace App\Services\Metrics;

use App\Models\Dashboard;
use App\Models\MetricCard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The mapping between dashboards and metric cards — every write to
 * `dashboard_metric_card` goes through here.
 *
 * A pair is either there or not: adding twice changes nothing, and neither
 * does removing twice. Writes lock the dashboard row first, so two people
 * adding cards cannot share a position or pass {@see Dashboard::MAX_CARDS}.
 *
 * Callers pass models already resolved through the team.
 */
class DashboardCards
{
    public const WIDTHS = ['half', 'full'];

    /**
     * Put a card at the end of a dashboard, or change its width if it is
     * already there. A null width keeps what the pair has.
     *
     * @throws ValidationException when the dashboard is full
     */
    public function add(Dashboard $dashboard, MetricCard $card, ?string $width = null): void
    {
        DB::transaction(function () use ($dashboard, $card, $width): void {
            Dashboard::query()->whereKey($dashboard->id)->lockForUpdate()->first();

            $cards = DB::table('dashboard_metric_card')->where('dashboard_id', $dashboard->id);

            if ((clone $cards)->where('metric_card_id', $card->id)->exists()) {
                if ($width !== null) {
                    $dashboard->cards()->updateExistingPivot($card->id, ['width' => $width]);
                }

                return;
            }

            if ((clone $cards)->count() >= Dashboard::MAX_CARDS) {
                throw ValidationException::withMessages([
                    'dashboard_ids' => __(':name already has :max cards, the most one dashboard holds.', [
                        'name' => $dashboard->name,
                        'max' => Dashboard::MAX_CARDS,
                    ]),
                ]);
            }

            $last = (clone $cards)->max('position');

            $dashboard->cards()->attach($card->id, [
                'position' => is_numeric($last) ? (int) $last + 1 : 0,
                'width' => $width ?? self::WIDTHS[0],
            ]);
        });
    }

    /**
     * Take a card off a dashboard. The card itself stays.
     */
    public function remove(Dashboard $dashboard, MetricCard $card): void
    {
        $dashboard->cards()->detach($card->id);
    }

    /**
     * Put a card on exactly these dashboards. One it was already on keeps its
     * place and width.
     *
     * @param  iterable<Dashboard>  $dashboards
     *
     * @throws ValidationException when one of them is full
     */
    public function setDashboards(MetricCard $card, iterable $dashboards): void
    {
        DB::transaction(function () use ($card, $dashboards): void {
            $keep = [];

            foreach ($dashboards as $dashboard) {
                $this->add($dashboard, $card);
                $keep[] = $dashboard->id;
            }

            $card->dashboards()->detach(
                $card->dashboards()->whereNotIn('dashboards.id', $keep)->pluck('dashboards.id')->all()
            );
        });
    }

    /**
     * Draw a dashboard's cards in this order. Ids not on it are ignored, and
     * cards the list leaves out — one a colleague just added — follow it.
     *
     * @param  list<int>  $cardIds
     */
    public function reorder(Dashboard $dashboard, array $cardIds): void
    {
        DB::transaction(function () use ($dashboard, $cardIds): void {
            Dashboard::query()->whereKey($dashboard->id)->lockForUpdate()->first();

            $current = $dashboard->cards()->pluck('metric_cards.id')->all();
            $asked = array_values(array_intersect($cardIds, $current));

            foreach ([...$asked, ...array_diff($current, $asked)] as $position => $cardId) {
                $dashboard->cards()->updateExistingPivot($cardId, ['position' => $position]);
            }
        });
    }
}
