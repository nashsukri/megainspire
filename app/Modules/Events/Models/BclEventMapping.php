<?php

namespace App\Modules\Events\Models;

use App\Modules\Core\Concerns\Auditable;
use App\Modules\Events\Enums\BclLinkType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * External BCL.my links for an event (registration, tickets, payment, participant access, certificates).
 * `bcl_reference`, `last_synced_at` and `meta` are reserved for a future API integration.
 */
class BclEventMapping extends Model
{
    use Auditable;

    protected $fillable = ['event_id', 'link_type', 'url', 'label', 'bcl_reference', 'is_active', 'last_synced_at', 'meta'];

    protected function casts(): array
    {
        return [
            'link_type' => BclLinkType::class,
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
