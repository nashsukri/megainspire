<?php

namespace Database\Seeders;

use App\Modules\Catalogue\Enums\DivisionType;
use App\Modules\Catalogue\Models\BusinessDivision;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Business divisions and services exactly as defined in the company brief. Idempotent. */
class BusinessDivisionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->divisions() as $order => $data) {
            // Create-only: divisions and services edited in InspireONE are never overwritten.
            $division = BusinessDivision::query()->firstOrCreate(['slug' => $data['slug']], [
                'name' => $data['name'],
                'short_name' => $data['short_name'],
                'type' => $data['type'],
                'tagline' => $data['tagline'],
                'summary' => $data['summary'],
                'description' => $data['description'],
                'icon' => $data['icon'],
                'sort_order' => $order + 1,
                'is_active' => true,
                'seo_title' => $data['name'].' | Mega Inspire',
                'seo_description' => $data['summary'],
            ]);

            if ($division->wasRecentlyCreated) {
                foreach ($data['ms'] as $field => $value) {
                    $division->setTranslation($field, 'ms', $value);
                }
            }

            foreach ($data['services'] as $i => $service) {
                $division->services()->firstOrCreate(['slug' => Str::slug($service)], [
                    'name' => $service,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'is_inquiry_selectable' => true,
                ]);
            }
        }
    }

    /** @return list<array<string, mixed>> */
    protected function divisions(): array
    {
        return [
            [
                'slug' => 'events',
                'name' => 'Events',
                'short_name' => 'Events',
                'type' => DivisionType::Core,
                'icon' => 'calendar',
                'tagline' => 'Strategic event consultancy and end-to-end management.',
                'summary' => 'From corporate and government functions to conferences, exhibitions and product launches, we plan, source and coordinate every element through a trusted network of professional providers.',
                'description' => 'Our Events division brings consultancy, planning, vendor sourcing, procurement, coordination and quality control together under a single point of contact. We work with qualified production companies, suppliers and venues so you receive the right expertise for every requirement and budget.',
                'ms' => [
                    'name' => 'Acara',
                    'tagline' => 'Perundingan acara strategik dan pengurusan menyeluruh.',
                    'summary' => 'Daripada majlis korporat dan kerajaan hingga persidangan, pameran dan pelancaran produk, kami merancang, mendapatkan dan menyelaras setiap elemen melalui rangkaian penyedia profesional yang dipercayai.',
                ],
                'services' => [
                    'Event Consultancy', 'Event Management', 'Corporate Events', 'Government Events',
                    'Conferences & Seminars', 'Exhibitions & Expos', 'Product Launches',
                    'Event Planning & Coordination', 'Vendor Sourcing & Procurement', 'Event Production Management',
                ],
            ],
            [
                'slug' => 'entertainment',
                'name' => 'Entertainment',
                'short_name' => 'Entertainment',
                'type' => DivisionType::Core,
                'icon' => 'microphone',
                'tagline' => 'Talent, production and experiences that engage audiences.',
                'summary' => 'We connect you with emcees, artists, performers and production specialists, and coordinate staging, audio visual, lighting and media coverage for memorable experiences.',
                'description' => 'Our Entertainment division sources and coordinates the right talent and technical partners for your audience, objectives and budget — from emcee and host booking to live entertainment, stage production, audio visual, lighting, photography and videography.',
                'ms' => [
                    'name' => 'Hiburan',
                    'tagline' => 'Bakat, produksi dan pengalaman yang memikat penonton.',
                    'summary' => 'Kami menghubungkan anda dengan pengacara majlis, artis, penghibur dan pakar produksi, serta menyelaras pentas, audio visual, pencahayaan dan liputan media untuk pengalaman yang tidak dilupakan.',
                ],
                'services' => [
                    'Emcee & Host Booking', 'Artist & Talent Management', 'Live Entertainment', 'Corporate Entertainment',
                    'Audio Visual & Lighting Solutions', 'Stage & Production Coordination', 'Photography & Videography',
                ],
            ],
            [
                'slug' => 'education',
                'name' => 'Education',
                'short_name' => 'Education',
                'type' => DivisionType::Core,
                'icon' => 'academic',
                'tagline' => 'Learning programmes that build capability and growth.',
                'summary' => 'We design and manage corporate training, entrepreneurship and youth development programmes, sourcing qualified trainers and facilitators for every learning objective.',
                'description' => 'Our Education division plans and manages training programmes, seminars, workshops and team building activities. We source trainers, facilitators and speakers from our network and coordinate the logistics so participants can focus on learning.',
                'ms' => [
                    'name' => 'Pendidikan',
                    'tagline' => 'Program pembelajaran yang membina keupayaan dan pertumbuhan.',
                    'summary' => 'Kami mereka bentuk dan mengurus latihan korporat, program keusahawanan dan pembangunan belia, serta mendapatkan jurulatih dan fasilitator yang berkelayakan bagi setiap objektif pembelajaran.',
                ],
                'services' => [
                    'Corporate Training', 'Entrepreneurship Development', 'Public Training Programmes', 'Seminars & Workshops',
                    'Team Building', 'Youth Development Programmes', 'Trainer & Facilitator Sourcing', 'Educational Programme Management',
                ],
            ],
            [
                'slug' => 'digital-event-solutions',
                'name' => 'Digital Event Solutions',
                'short_name' => 'Digital',
                'type' => DivisionType::Supporting,
                'icon' => 'device',
                'tagline' => 'Digital tools that support every event, entertainment and education programme.',
                'summary' => 'Registration, ticketing, payments, QR check-in, e-certificates and reporting — set up and managed for you on the BCL.my digital event platform.',
                'description' => 'Digital Event Solutions supports all three of our business divisions. We set up and manage your event registration, online ticketing, landing pages, payment links, QR check-in, participant management, e-certificates, affiliate and agent programmes and event reporting using BCL.my as our digital event platform.',
                'ms' => [
                    'name' => 'Penyelesaian Acara Digital',
                    'tagline' => 'Alat digital yang menyokong setiap program acara, hiburan dan pendidikan.',
                    'summary' => 'Pendaftaran, tiket, pembayaran, daftar masuk QR, e-sijil dan laporan — disediakan dan diurus untuk anda di platform acara digital BCL.my.',
                ],
                'services' => [
                    'Digital Event Registration', 'Online Ticketing', 'Event Landing Page Setup', 'Online Payment Setup',
                    'QR Code Check-in', 'Participant Management', 'E-Certificate Management',
                    'Affiliate & Agent Management', 'Digital Event Reporting',
                ],
            ],
        ];
    }
}
