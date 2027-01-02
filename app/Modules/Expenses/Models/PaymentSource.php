<?php

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Expenses\Enums\PaymentMethod;
use Database\Factories\PaymentSourceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Somebody's own way to pay, such as "Debit Card - CIMB". Each person has their own list; the name
 * is shown with the expenses paid with it. It is a label only and never holds a card number.
 */
#[UseFactory(PaymentSourceFactory::class)]
class PaymentSource extends Model
{
    use HasFactory;

    protected $fillable = ['method', 'name', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['method' => PaymentMethod::class, 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return Str::title($this->method->shortLabel()).' - '.$this->name;
    }

    public function isUsed(): bool
    {
        return Expense::withTrashed()->where('payment_source_id', $this->getKey())->exists()
            || Commitment::query()->where('payment_source_id', $this->getKey())->exists();
    }
}
