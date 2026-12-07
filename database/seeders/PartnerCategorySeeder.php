<?php

namespace Database\Seeders;

use App\Modules\Partners\Models\PartnerCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PartnerCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Event Vendor' => 'Pembekal Acara',
            'Supplier' => 'Pembekal',
            'Event Production Company' => 'Syarikat Produksi Acara',
            'Audio Visual Provider' => 'Penyedia Audio Visual',
            'Catering Provider' => 'Penyedia Katering',
            'Venue & Hotel' => 'Lokasi & Hotel',
            'Photographer & Videographer' => 'Jurugambar & Jurukamera Video',
            'Printing & Advertising' => 'Percetakan & Pengiklanan',
            'Emcee & Host' => 'Pengacara Majlis & Hos',
            'Artist & Performer' => 'Artis & Penghibur',
            'Trainer & Facilitator' => 'Jurulatih & Fasilitator',
            'Freelance Event Crew' => 'Krew Acara Bebas',
            'Transportation & Logistics' => 'Pengangkutan & Logistik',
            'Other Service Provider' => 'Penyedia Perkhidmatan Lain',
        ];

        $order = 0;
        foreach ($categories as $name => $ms) {
            // Create-only: categories edited in InspireONE are never overwritten.
            $category = PartnerCategory::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sort_order' => ++$order, 'is_active' => true],
            );
            if ($category->wasRecentlyCreated) {
                $category->setTranslation('name', 'ms', $ms);
            }
        }
    }
}
