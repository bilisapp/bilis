<?php

namespace App\Models;

use App\Enums\StatusPageDomainProblem;
use Database\Factories\StatusPageDomainFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A customer's own domain for a status page (specs/status-pages.md, "Custom
 * domains"): pending until DNS proves it (`verified_at`), routed by Traefik
 * from then on, and live once https answers with the page (`live_at`).
 *
 * A changed domain is a new row with a new token, never an edited one, so a
 * check still running against the old name cannot verify the new one.
 *
 * @property int $id
 * @property int $status_page_id
 * @property string $host
 * @property string|null $verified_host
 * @property string $token
 * @property StatusPageDomainProblem|null $problem
 * @property Carbon|null $verified_at
 * @property Carbon|null $live_at
 * @property Carbon|null $failing_since
 * @property Carbon|null $checked_at
 * @property Carbon|null $next_check_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StatusPage $page
 */
#[Fillable(['status_page_id', 'host', 'token', 'next_check_at', 'created_by'])]
class StatusPageDomain extends Model
{
    /** @use HasFactory<StatusPageDomainFactory> */
    use HasFactory;

    /**
     * Where the live check asks a domain which page it serves.
     */
    public const PROOF_PATH = '/.well-known/bilis-status-page';

    /**
     * The ownership TXT record's name.
     */
    public function recordName(): string
    {
        return '_bilis-status.'.$this->host;
    }

    /**
     * The ownership TXT record's value, which is also what the domain answers
     * at {@see PROOF_PATH}. It is public by nature.
     */
    public function recordValue(): string
    {
        return 'bilis-verify='.$this->token;
    }

    /**
     * Whether visitors can be sent to the domain: https works and DNS was
     * right the last time we looked.
     */
    public function isReachable(): bool
    {
        return $this->live_at !== null && $this->failing_since === null;
    }

    /**
     * Get the page the domain serves.
     *
     * @return BelongsTo<StatusPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(StatusPage::class, 'status_page_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'problem' => StatusPageDomainProblem::class,
            'verified_at' => 'datetime',
            'live_at' => 'datetime',
            'failing_since' => 'datetime',
            'checked_at' => 'datetime',
            'next_check_at' => 'datetime',
        ];
    }
}
