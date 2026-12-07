<?php

namespace Database\Factories;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'business_division_id' => BusinessDivision::factory(),
            'slug' => Str::slug($name),
            'name' => $name,
            'summary' => fake()->sentence(),
            'sort_order' => fake()->numberBetween(1, 50),
            'is_active' => true,
            'is_inquiry_selectable' => true,
        ];
    }
}
