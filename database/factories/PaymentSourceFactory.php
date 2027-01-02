<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\PaymentSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentSource> */
class PaymentSourceFactory extends Factory
{
    protected $model = PaymentSource::class;

    public function definition(): array
    {
        return ['user_id' => User::factory(), 'method' => PaymentMethod::DebitCard, 'name' => 'CIMB'];
    }
}
