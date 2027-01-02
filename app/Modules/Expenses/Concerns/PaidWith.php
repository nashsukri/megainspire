<?php

namespace App\Modules\Expenses\Concerns;

use App\Modules\Expenses\Models\PaymentSource;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A record with a payment method and, if the person has named it, the card, account or wallet. */
trait PaidWith
{
    public function paymentSource(): BelongsTo
    {
        return $this->belongsTo(PaymentSource::class);
    }

    public function paidWithLabel(): string
    {
        return $this->paymentSource?->label() ?? $this->payment_method->getLabel();
    }
}
