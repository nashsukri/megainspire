<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\SettingsRepository;
use Illuminate\Database\Seeder;

/**
 * Seeds only facts supplied in the project brief or by the client (contact details: December 2026).
 * Everything stays editable in InspireONE → Settings; existing values are never overwritten.
 */
class SettingsSeeder extends Seeder
{
    /** Official contact details supplied by the client. */
    public const CONTACT = [
        'email' => 'hello@megainspire.com.my',
        'phone' => '016-702 2245',
        'whatsapp' => '+60167022245',
        'address' => '395-B (Level 1), Jalan Tok Guru, 15400 Kota Bharu, Kelantan, MALAYSIA',
        'business_hours' => 'Sun – Thu | 9:00am – 6:00pm',
    ];

    public function run(): void
    {
        $defaults = [
            'company' => [
                'legal_name' => 'Mega Inspire Enterprise',
                'brand_name' => 'MEGA INSPIRE',
                'tagline' => 'Your Integrated Event Solutions Partner',
                'philosophy' => 'Consult. Connect. Coordinate.',
                'pillars' => 'Events, Entertainment & Education',
                'registration_no' => '201503331299 (002491691-K)',
                'description' => 'Mega Inspire Enterprise is an integrated event consultancy and management agency in Malaysia, connecting clients with professional service providers across Events, Entertainment and Education.',
                'domain' => 'https://megainspire.com.my',
                'country' => 'Malaysia',
            ],
            'contact' => [
                'email' => self::CONTACT['email'],
                'phone' => self::CONTACT['phone'],
                'whatsapp' => self::CONTACT['whatsapp'],
                'whatsapp_message' => 'Hello Mega Inspire, I would like to enquire about your event solutions.',
                'address' => self::CONTACT['address'],
                'business_hours' => self::CONTACT['business_hours'],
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
                'default_description' => 'Mega Inspire Enterprise is a Malaysian event consultancy and management agency for Events, Entertainment & Education, with end-to-end digital event solutions.',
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
