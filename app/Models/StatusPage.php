<?php

namespace App\Models;

use App\Services\StatusPages\Domains\DomainSettings;
use Database\Factories\StatusPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A team's public status page (specs/status-pages.md): some of its uptime
 * checks under public names, and what people wrote about their outages.
 *
 * Every public link is built by {@see publicUrl()} and nowhere else, so the
 * views never know whether the page is on the customer's own domain.
 *
 * @property int $id
 * @property int $team_id
 * @property string $name
 * @property string $slug
 * @property string|null $homepage_url
 * @property bool $published
 * @property bool $show_response_times
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read StatusPageDomain|null $domain
 * @property-read Collection<int, UptimeCheck> $checks
 * @property-read int|null $checks_count
 * @property-read Collection<int, StatusPageUpdate> $updates
 */
#[Fillable(['team_id', 'name', 'slug', 'homepage_url', 'published', 'show_response_times', 'created_by'])]
class StatusPage extends Model
{
    /** @use HasFactory<StatusPageFactory> */
    use HasFactory;

    /**
     * The most checks one page shows.
     */
    public const MAX_CHECKS = 50;

    /**
     * The page's public address, or a path below it (`feed.xml`): on its own
     * domain while that works, on ours otherwise.
     */
    public function publicUrl(string $path = ''): string
    {
        return $this->usesDomain()
            ? 'https://'.$this->domain?->host.'/'.$path
            : $this->bilisUrl($path);
    }

    /**
     * Whether visitors are sent to the page's own domain.
     */
    public function usesDomain(): bool
    {
        return DomainSettings::enabled() && $this->domain?->isReachable() === true;
    }

    /**
     * Whether a visitor may see the page at all.
     */
    public function isPublic(): bool
    {
        return $this->published && $this->team()->exists();
    }

    /**
     * The address every page has.
     */
    private function bilisUrl(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/status/'.$this->slug.($path !== '' ? '/'.$path : '');
    }

    /**
     * Get the team the page belongs to.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the page's custom domain, proven or not.
     *
     * @return HasOne<StatusPageDomain, $this>
     */
    public function domain(): HasOne
    {
        return $this->hasOne(StatusPageDomain::class);
    }

    /**
     * Get the checks on the page, in the order they are shown. The check's own
     * name and URL are internal; `pivot.public_name` is what a visitor sees.
     *
     * @return BelongsToMany<UptimeCheck, $this>
     */
    public function checks(): BelongsToMany
    {
        return $this->belongsToMany(UptimeCheck::class)
            ->withPivot(['public_name', 'position'])
            ->orderByPivot('position')
            ->orderBy('uptime_checks.id');
    }

    /**
     * Get what people wrote about the page's incidents, newest first.
     *
     * @return HasMany<StatusPageUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(StatusPageUpdate::class)->latest()->latest('id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'show_response_times' => 'boolean',
        ];
    }
}
