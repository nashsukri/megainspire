<?php

namespace Database\Factories;

use App\Modules\Catalogue\Enums\DivisionType;
use App\Modules\Catalogue\Models\BusinessDivision;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<BusinessDivision> */
class BusinessDivisionFactory extends Factory
{
    protected $model = BusinessDivision::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'type' => DivisionType::Core,
            'tagline' => fake()->sentence(6),
            'summary' => fake()->sentence(14),
            'description' => fake()->paragraph(),
            'icon' => 'sparkles',
            'sort_order' => fake()->numberBetween(1, 50),
            'is_active' => true,
        ];
    }
}
