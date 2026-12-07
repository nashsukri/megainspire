<?php

namespace App\Modules\Partners\Models;

use App\Models\User;
use App\Modules\Partners\Enums\PartnerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'partner_status_history';

    protected $fillable = ['partner_id', 'from_status', 'to_status', 'changed_by', 'remarks'];

    protected function casts(): array
    {
        return ['from_status' => PartnerStatus::class, 'to_status' => PartnerStatus::class];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
