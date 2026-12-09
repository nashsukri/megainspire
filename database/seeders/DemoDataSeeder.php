<?php

namespace Database\Seeders;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Database\Seeder;

/**
 * DEMONSTRATION DATA ONLY — runs when SEED_DEMO_DATA=true outside production.
 * Every record is labelled "Demo" and must be deleted or replaced with real content before launch.
 * These are NOT real Mega Inspire projects, events or contact details.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->warn('Seeding DEMONSTRATION data (SEED_DEMO_DATA=true). Do not use in production.');

        $this->seedContactPlaceholders();

        $divisions = BusinessDivision::query()->pluck('id', 'slug');

        $events = [
            ['Demo: Corporate Leadership Summit', 'events', 21, 'Kuala Lumpur', MalaysianState::KualaLumpur, 'From RM350', false],
            ['Demo: Entrepreneurship Bootcamp', 'education', 45, 'Shah Alam', MalaysianState::Selangor, 'From RM180', false],
            ['Demo: Youth Leadership Workshop', 'education', 70, 'Johor Bahru', MalaysianState::Johor, 'Free', true],
        ];

        foreach ($events as $i => [$title, $division, $days, $city, $state, $price, $free]) {
            $starts = now()->addDays($days)->setTime(9, 0);
            Event::query()->updateOrCreate(['slug' => str($title)->slug()->toString()], [
                'event_code' => sprintf('DEMO-EV-%03d', $i + 1),
                'business_division_id' => $divisions[$division] ?? null,
                'title' => $title,
                'summary' => 'Demonstration event record. Replace with a real event and its online registration link.',
                'description' => 'This is placeholder content used to preview the Upcoming Events section.',
                'starts_at' => $starts,
                'ends_at' => (clone $starts)->setTime(17, 0),
                'venue' => 'Venue to be confirmed',
                'city' => $city,
                'state' => $state,
                'organiser' => 'Mega Inspire Enterprise',
                'ticket_price_display' => $price,
                'is_free' => $free,
                // Base BCL URL only; no event paths are invented.
                'bcl_event_url' => config('inspireone.bcl.base_url'),
                'registration_status' => RegistrationStatus::Open,
                'status' => PublishStatus::Published,
                'published_at' => now(),
            ]);
        }

        $projects = [
            ['Demo: Annual Corporate Gala Dinner', 'events', 'Corporate Event', ['Event Management', 'Vendor Sourcing & Procurement', 'Stage & Production Coordination']],
            ['Demo: Government Agency Seminar Series', 'education', 'Seminar', ['Conferences & Seminars', 'Trainer & Facilitator Sourcing', 'Digital Event Registration']],
            ['Demo: Product Launch Experience', 'entertainment', 'Product Launch', ['Product Launches', 'Emcee & Host Booking', 'Audio Visual & Lighting Solutions']],
        ];

        foreach ($projects as $i => [$title, $division, $category, $services]) {
            PortfolioProject::query()->updateOrCreate(['slug' => str($title)->slug()->toString()], [
                'business_division_id' => $divisions[$division] ?? null,
                'title' => $title,
                'category' => $category,
                'event_date' => now()->subMonths(($i + 1) * 2)->toDateString(),
                'location' => 'Malaysia',
                'summary' => 'Demonstration portfolio record — replace with an actual completed project before launch.',
                'description' => 'Placeholder description used to preview the Featured Projects section.',
                'services_provided' => $services,
                'is_featured' => true,
                'status' => PublishStatus::Published,
                'published_at' => now(),
                'sort_order' => $i + 1,
            ]);
        }

        $posts = [
            ['Demo: Mega Inspire Website Launch', 'announcement'],
            ['Demo: Planning a Corporate Event Checklist', 'article'],
            ['Demo: Behind the Scenes Video', 'video'],
        ];

        foreach ($posts as $i => [$title, $type]) {
            MediaPost::query()->updateOrCreate(['slug' => str($title)->slug()->toString()], [
                'type' => $type,
                'title' => $title,
                'excerpt' => 'Demonstration Media Centre post — replace with real news before launch.',
                'body' => '<p>Placeholder text used to preview the Media Centre layout.</p>',
                'status' => PublishStatus::Published,
                'published_at' => now()->subDays($i * 7),
            ]);
        }
    }

    protected function seedContactPlaceholders(): void
    {
        $placeholders = [
            'email' => 'hello@example.com',
            'phone' => '+60 3-0000 0000',
            'whatsapp' => '60300000000',
            'address' => 'Address to be confirmed, Malaysia',
            'business_hours' => 'Mon – Fri, 9:00am – 6:00pm',
        ];

        foreach ($placeholders as $key => $value) {
            $setting = Setting::query()->firstOrNew(['group' => 'contact', 'key' => $key]);
            if (blank($setting->value)) {
                $setting->value = $value;
                $setting->save();
            }
        }

        app(SettingsRepository::class)->flush();
    }
}
