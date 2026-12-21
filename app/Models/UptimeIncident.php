<?php

namespace App\Models;

use App\Enums\UptimeCause;
use Database\Factories\UptimeIncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One spell of a check being down, opened on the transition to `down` and
 * closed on the transition back to `up` (specs/uptime.md, "Incidents").
 *
 * @property int $id
 * @property int $uptime_check_id
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property UptimeCause $cause
 * @property list<string> $regions
 * @property int|null $status_code
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read UptimeCheck $check
 */
#[Fillable([
    'uptime_check_id',
    'started_at',
    'ended_at',
    'cause',
    'regions',
    'status_code',
    'error_message',
])]
class UptimeIncident extends Model
{
    /** @use HasFactory<UptimeIncidentFactory> */
    use HasFactory;

    /**
     * How long it lasted, or has lasted so far, in seconds.
     */
    public function durationSeconds(?Carbon $now = null): int
    {
        $end = $this->ended_at ?? $now ?? now();

        return max(0, (int) $this->started_at->diffInSeconds($end, false));
    }

    /**
     * Get the check the incident belongs to.
     *
     * @return BelongsTo<UptimeCheck, $this>
     */
    public function check(): BelongsTo
    {
        return $this->belongsTo(UptimeCheck::class, 'uptime_check_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'cause' => UptimeCause::class,
            'regions' => 'array',
            'status_code' => 'integer',
        ];
    }
}
