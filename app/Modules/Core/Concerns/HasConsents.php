<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Enums\ConsentType;
use App\Modules\Core\Models\ConsentRecord;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait HasConsents
{
    public function consents(): MorphMany
    {
        return $this->morphMany(ConsentRecord::class, 'consentable');
    }

    public function recordConsent(ConsentType $type, bool $granted, ?Request $request = null, ?string $text = null): ConsentRecord
    {
        return $this->consents()->create([
            'consent_type' => $type,
            'granted' => $granted,
            'policy_version' => config('inspireone.policy_version'),
            'consent_text' => $text,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
            'granted_at' => now(),
        ]);
    }
}
