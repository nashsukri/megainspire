<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\Commitment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Commitment> */
class CommitmentFactory extends Factory
{
    protected $model = Commitment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Electricity',
            'category' => ExpenseCategory::Utilities,
            'amount' => 100,
            'due_day' => 15,
            'payment_method' => PaymentMethod::BankTransfer,
            'starts_on' => today()->startOfMonth(),
        ];
    }
}
