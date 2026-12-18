<?php

namespace App\Models;

use App\Services\Metrics\MetricFilters;
use Database\Factories\MetricCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * One saved metric chart: what the explorer was showing, without its window —
 * the dashboard supplies that. Never SQL; it is read through `MetricQuery`
 * like any other chart. A null `project_id` means every project of the team.
 *
 * @property int $id
 * @property int $team_id
 * @property int|null $project_id
 * @property string $name
 * @property string $metric
 * @property string|null $service
 * @property array<string, string> $filters attribute equality filters, the explorer's `where`
 * @property string|null $group_by
 * @property string $aggregation
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read Project|null $project
 * @property-read Collection<int, Dashboard> $dashboards
 */
#[Fillable(['team_id', 'project_id', 'name', 'metric', 'service', 'filters', 'group_by', 'aggregation', 'created_by'])]
class MetricCard extends Model
{
    /** @use HasFactory<MetricCardFactory> */
    use HasFactory;

    /**
     * Get the team the card belongs to.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the one project the card reads, or none for all of them.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the dashboards the card is on.
     *
     * @return BelongsToMany<Dashboard, $this>
     */
    public function dashboards(): BelongsToMany
    {
        return $this->belongsToMany(Dashboard::class)
            ->withPivot(['position', 'width'])
            ->orderBy('dashboards.name');
    }

    /**
     * The card's query over the given window.
     */
    public function filtersFor(Carbon $from, Carbon $to): MetricFilters
    {
        return new MetricFilters(
            service: $this->service,
            metric: $this->metric,
            where: $this->filters,
            groupBy: $this->group_by,
            aggregation: $this->aggregation,
            from: $from,
            to: $to,
        );
    }

    /**
     * The card as the browser gets it: spelled like the explorer's filters.
     *
     * @return array{id: int, name: string, project: string|null, metric: string, service: string|null, where: object, groupBy: string|null, agg: string}
     */
    public function toSummary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'project' => $this->project?->slug,
            'metric' => $this->metric,
            'service' => $this->service,
            'where' => (object) $this->filters,
            'groupBy' => $this->group_by,
            'agg' => $this->aggregation,
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filters' => 'array',
        ];
    }
}
