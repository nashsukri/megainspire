<?php

namespace Database\Factories;

use App\Modules\Crm\Enums\BudgetRange;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Inquiry> */
class InquiryFactory extends Factory
{
    protected $model = Inquiry::class;

    public function definition(): array
    {
        return [
            'reference_no' => 'MI-LD-'.now()->year.'-'.fake()->unique()->numerify('9####'),
            'customer_id' => Customer::factory(),
            'full_name' => fake()->name(),
            'company_name' => fake()->company(),
            'email' => fake()->safeEmail(),
            'phone' => '+60 1'.fake()->numerify('#-### ####'),
            'event_name' => fake()->catchPhrase(),
            'proposed_date' => now()->addMonths(2)->toDateString(),
            'proposed_location' => 'Kuala Lumpur',
            'estimated_participants' => fake()->numberBetween(30, 800),
            'budget_range' => BudgetRange::Range30k50k,
            'additional_requirements' => fake()->paragraph(),
            'status' => InquiryStatus::New,
        ];
    }
}
