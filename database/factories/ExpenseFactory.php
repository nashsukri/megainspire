<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Expense> */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'spent_on' => today(),
            'amount' => fake()->randomFloat(2, 1, 900),
            'category' => ExpenseCategory::Transport,
            'merchant' => fake()->company(),
            'payment_method' => PaymentMethod::Cash,
        ];
    }
}
