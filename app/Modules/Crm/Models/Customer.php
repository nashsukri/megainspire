<?php

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Concerns\HasConsents;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UseFactory(CustomerFactory::class)]
class Customer extends Model
{
    use Auditable, HasConsents, HasFactory, SoftDeletes;

    protected $fillable = ['organisation_id', 'user_id', 'full_name', 'email', 'phone', 'position', 'source', 'notes'];

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /** Future customer-portal login. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }
}
