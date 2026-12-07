<?php

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InquiryActivity extends Model
{
    protected $fillable = ['inquiry_id', 'user_id', 'type', 'subject', 'body', 'due_at', 'completed_at'];

    protected function casts(): array
    {
        return ['type' => ActivityType::class, 'due_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
