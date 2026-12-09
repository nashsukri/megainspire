<?php

namespace Database\Factories;

use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<MediaPost> */
class MediaPostFactory extends Factory
{
    protected $model = MediaPost::class;

    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(5, true));

        return [
            'type' => 'news',
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(18),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => PublishStatus::Draft]);
    }
}
