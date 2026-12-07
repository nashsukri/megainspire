<?php

namespace Database\Factories;

use App\Modules\Crm\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Organisation> */
class OrganisationFactory extends Factory
{
    protected $model = Organisation::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'email' => fake()->companyEmail(),
            'phone' => '+60 3-'.fake()->numerify('#### ####'),
        ];
    }
}
