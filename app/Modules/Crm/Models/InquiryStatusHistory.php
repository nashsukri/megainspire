<?php

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Crm\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'inquiry_status_history';

    protected $fillable = ['inquiry_id', 'from_status', 'to_status', 'changed_by', 'remarks'];

    protected function casts(): array
    {
        return ['from_status' => InquiryStatus::class, 'to_status' => InquiryStatus::class];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
