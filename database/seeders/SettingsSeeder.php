<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\SettingsRepository;
use Illuminate\Database\Seeder;

/**
 * Seeds only facts supplied in the project brief. Contact details are left empty for the client
 * to complete in InspireONE → Settings (existing values are never overwritten).
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'company' => [
                'legal_name' => 'Mega Inspire Enterprise',
                'brand_name' => 'MEGA INSPIRE',
                'tagline' => 'Your Integrated Event Solutions Partner',
                'philosophy' => 'Consult. Connect. Coordinate.',
                'pillars' => 'Events, Entertainment & Education',
                'registration_no' => null,
                'description' => 'Mega Inspire Enterprise is an integrated event consultancy and management agency in Malaysia, connecting clients with professional service providers across Events, Entertainment and Education.',
                'domain' => 'https://megainspire.com.my',
                'country' => 'Malaysia',
            ],
            'contact' => [
                'email' => null,
                'phone' => null,
                'whatsapp' => null,
                'whatsapp_message' => 'Hello Mega Inspire, I would like to enquire about your event solutions.',
                'address' => null,
                'business_hours' => null,
                'map_url' => null,
                'notification_email' => null,
            ],
            'social' => [
                'facebook' => null, 'instagram' => null, 'linkedin' => null,
                'tiktok' => null, 'youtube' => null, 'x' => null,
            ],
            'branding' => [
                'logo_path' => null,
                'logo_dark_path' => null,
                'favicon_path' => null,
                'og_image_path' => null,
            ],
            'bcl' => [
                'base_url' => 'https://main.bcl.my',
                'consultation_url' => null,
                'participant_access_url' => null,
                'certificate_url' => null,
                'extra_allowed_hosts' => [],
            ],
            'seo' => [
                'default_title' => 'Mega Inspire — Your Integrated Event Solutions Partner',
                'default_description' => 'Mega Inspire Enterprise is a Malaysian event consultancy and management agency for Events, Entertainment & Education, with digital event solutions powered by BCL.my.',
            ],
        ];

        foreach ($defaults as $group => $values) {
            foreach ($values as $key => $value) {
                Setting::query()->firstOrCreate(['group' => $group, 'key' => $key], ['value' => $value]);
            }
        }

        app(SettingsRepository::class)->flush();
    }
}
