<?php

namespace App\Modules\Partners\Models;

use App\Models\User;
use App\Modules\Partners\Enums\PartnerDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stored on the private disk; downloads go through an authorised controller only. */
class PartnerDocument extends Model
{
    protected $fillable = ['partner_id', 'type', 'disk', 'path', 'original_name', 'mime_type', 'size', 'checksum', 'verified_by', 'verified_at'];

    protected function casts(): array
    {
        return ['type' => PartnerDocumentType::class, 'size' => 'integer', 'verified_at' => 'datetime'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
