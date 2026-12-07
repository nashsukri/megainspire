<?php

namespace Database\Factories;

use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PortfolioProject> */
class PortfolioProjectFactory extends Factory
{
    protected $model = PortfolioProject::class;

    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(4, true));

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'category' => 'Corporate Event',
            'event_date' => now()->subMonths(2)->toDateString(),
            'location' => 'Kuala Lumpur',
            'summary' => fake()->sentence(16),
            'description' => fake()->paragraphs(2, true),
            'services_provided' => ['Event Management', 'Vendor Coordination'],
            'is_featured' => true,
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => PublishStatus::Draft]);
    }
}
