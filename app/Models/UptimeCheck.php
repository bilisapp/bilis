<?php

namespace App\Models;

use App\Enums\UptimeState;
use Database\Factories\UptimeCheckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * One HTTP(S) check, probed from every configured region (specs/uptime.md).
 *
 * `target_key` is derived from the request definition on every save
 * ({@see targetKeyFor()}), never written by hand: the probes are handed unique
 * targets, and a result is fanned out on ingest to every check sharing its key.
 * `headers` is encrypted at rest and hidden from serialisation; it reaches the
 * probes, and the edit form as header names only.
 *
 * @phpstan-type Validation array{type: string, value: string, path?: string}
 *
 * @property int $id
 * @property int $project_id
 * @property string $name
 * @property string $url
 * @property string $method
 * @property array<string, string>|null $headers
 * @property string|null $body
 * @property list<Validation> $validations
 * @property int $interval
 * @property bool $follow_redirects
 * @property bool $enabled
 * @property Carbon|null $paused_at
 * @property Carbon|null $muted_until
 * @property string $target_key
 * @property UptimeState $state
 * @property Carbon|null $state_changed_at
 * @property list<string>|null $failing_regions
 * @property Carbon|null $tls_expires_at
 * @property Carbon|null $last_checked_at
 * @property float|null $last_response_ms
 * @property int|null $last_status_code
 * @property string|null $last_error
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 * @property-read Collection<int, UptimeIncident> $incidents
 * @property-read UptimeIncident|null $openIncident
 */
#[Fillable([
    'project_id',
    'name',
    'url',
    'method',
    'headers',
    'body',
    'validations',
    'interval',
    'follow_redirects',
    'enabled',
    'paused_at',
    'muted_until',
    'created_by',
])]
#[Hidden(['headers'])]
class UptimeCheck extends Model
{
    /** @use HasFactory<UptimeCheckFactory> */
    use HasFactory;

    /**
     * The validation types a check may carry — the probe's own vocabulary.
     */
    public const VALIDATION_TYPES = ['contains', 'not_contains', 'json_path', 'regex', 'min_size', 'max_size'];

    /**
     * The methods a check may use.
     */
    public const METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    protected static function booted(): void
    {
        static::saving(function (UptimeCheck $check): void {
            $check->target_key = self::targetKeyFor($check);
        });
    }

    /**
     * The hash of everything that makes two checks the same request: method,
     * URL, headers, body, validations, interval and redirect handling. Header
     * names are case-insensitive and unordered, so they are normalised first.
     */
    public static function targetKeyFor(UptimeCheck $check): string
    {
        $headers = [];

        foreach ($check->headers ?? [] as $name => $value) {
            $headers[strtolower(trim((string) $name))] = (string) $value;
        }

        ksort($headers);

        $validations = array_map(
            fn (array $validation): array => [
                'type' => $validation['type'],
                'path' => $validation['path'] ?? '',
                'value' => $validation['value'],
            ],
            $check->validations ?? [],
        );

        return hash_hmac('sha256', (string) json_encode([
            'method' => strtoupper($check->method ?: 'GET'),
            'url' => trim($check->url),
            'headers' => $headers,
            'body' => (string) $check->body,
            'validations' => $validations,
            'interval' => (int) $check->interval,
            'follow_redirects' => (bool) $check->follow_redirects,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'uptime-target|'.config('app.key'));
    }

    /**
     * Whether its notifications are silenced right now. Events are still
     * recorded, as for a muted rule.
     */
    public function isMuted(): bool
    {
        return $this->muted_until !== null && $this->muted_until->isFuture();
    }

    /**
     * The host the check points at, for lists: `api.example.com`.
     */
    public function host(): string
    {
        $host = parse_url($this->url, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : $this->url;
    }

    /**
     * Get the project the check belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the check's incidents, newest first.
     *
     * @return HasMany<UptimeIncident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(UptimeIncident::class)->latest('started_at');
    }

    /**
     * Get the incident still open, if the check is down.
     *
     * @return HasOne<UptimeIncident, $this>
     */
    public function openIncident(): HasOne
    {
        return $this->hasOne(UptimeIncident::class)->whereNull('ended_at')->latestOfMany('started_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'headers' => 'encrypted:array',
            'validations' => 'array',
            'interval' => 'integer',
            'follow_redirects' => 'boolean',
            'enabled' => 'boolean',
            'paused_at' => 'datetime',
            'muted_until' => 'datetime',
            'state' => UptimeState::class,
            'state_changed_at' => 'datetime',
            'failing_regions' => 'array',
            'tls_expires_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'last_response_ms' => 'float',
            'last_status_code' => 'integer',
        ];
    }
}
