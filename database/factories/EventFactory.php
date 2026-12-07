<?php

namespace Database\Factories;

use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(4, true));
        $starts = now()->addWeeks(fake()->numberBetween(2, 20))->setTime(9, 0);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'summary' => fake()->sentence(14),
            'description' => fake()->paragraphs(2, true),
            'starts_at' => $starts,
            'ends_at' => (clone $starts)->setTime(17, 0),
            'venue' => 'Convention Centre',
            'city' => 'Kuala Lumpur',
            'state' => MalaysianState::KualaLumpur,
            'organiser' => 'Mega Inspire Enterprise',
            'ticket_price_display' => 'From RM150',
            'bcl_event_url' => 'https://main.bcl.my/e/'.Str::slug($title),
            'registration_status' => RegistrationStatus::Open,
            'status' => PublishStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }

    public function past(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subMonth(), 'ends_at' => now()->subMonth()->addHours(8)]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => PublishStatus::Draft]);
    }
}
