<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a person wrote about one incident on a public status page. `author` is
 * the signature typed for the public, never the account's name by default.
 *
 * @property int $id
 * @property int $status_page_id
 * @property int $uptime_incident_id
 * @property string|null $author
 * @property string $body
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StatusPage $page
 */
#[Fillable(['status_page_id', 'uptime_incident_id', 'author', 'body', 'created_by'])]
class StatusPageUpdate extends Model
{
    /**
     * Get the page the update is shown on.
     *
     * @return BelongsTo<StatusPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(StatusPage::class, 'status_page_id');
    }
}
