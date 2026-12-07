<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Enums\ConsentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Evidence of consent under PDPA 2010 (notice & choice principle): who consented, to what policy
 * version, when, and from where. Withdrawal is recorded rather than deleting the row.
 */
class ConsentRecord extends Model
{
    protected $fillable = [
        'consent_type', 'granted', 'policy_version', 'consent_text',
        'ip_address', 'user_agent', 'granted_at', 'withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_type' => ConsentType::class,
            'granted' => 'boolean',
            'granted_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function consentable(): MorphTo
    {
        return $this->morphTo();
    }
}
