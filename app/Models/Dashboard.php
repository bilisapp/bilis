<?php

namespace App\Models;

use App\Services\Metrics\DashboardCards;
use Database\Factories\DashboardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A team's named set of metric cards. Cards are shared: the same card can be
 * on several dashboards, and {@see DashboardCards} is what changes the mapping.
 *
 * @property int $id
 * @property int $team_id
 * @property string $name
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Collection<int, MetricCard> $cards
 * @property-read int|null $cards_count
 */
#[Fillable(['team_id', 'name', 'created_by'])]
class Dashboard extends Model
{
    /** @use HasFactory<DashboardFactory> */
    use HasFactory;

    /**
     * The most cards one dashboard holds: each is a chart read on every load.
     */
    public const MAX_CARDS = 20;

    /**
     * Get the team the dashboard belongs to.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the cards on the dashboard, in the order they are drawn.
     *
     * @return BelongsToMany<MetricCard, $this>
     */
    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(MetricCard::class)
            ->withPivot(['position', 'width'])
            ->orderByPivot('position')
            ->orderBy('metric_cards.id');
    }
}
