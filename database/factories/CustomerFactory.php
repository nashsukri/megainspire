<?php

namespace Database\Factories;

use App\Modules\Crm\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+60 1'.fake()->numerify('#-### ####'),
            'source' => 'website',
        ];
    }
}
