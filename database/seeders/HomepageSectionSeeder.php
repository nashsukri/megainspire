<?php

namespace Database\Seeders;

use App\Modules\Cms\Models\HomepageSection;
use Illuminate\Database\Seeder;

/**
 * Homepage copy from the project brief. Editable in InspireONE → Website Management → Homepage Sections.
 * Existing sections are not overwritten. Bahasa Melayu text should be reviewed by a native editor.
 */
class HomepageSectionSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;
        foreach ($this->sections() as $key => $section) {
            $model = HomepageSection::query()->firstOrCreate(['key' => $key], [
                'title' => $section['title'],
                'subtitle' => $section['subtitle'] ?? null,
                'body' => $section['body'] ?? null,
                'content' => $section['content'] ?? [],
                'sort_order' => ++$order * 10,
                'is_active' => true,
            ]);

            if ($model->wasRecentlyCreated) {
                foreach (($section['ms'] ?? []) as $field => $value) {
                    $model->setTranslation($field, 'ms', is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value);
                }
            }
        }
    }

    /** @return array<string, array<string, mixed>> */
    protected function sections(): array
    {
        return [
            'hero' => [
                'title' => 'Creating Experiences. Inspiring People. Delivering Impact.',
                'subtitle' => 'Your strategic partner in Events, Entertainment & Education.',
                'body' => 'Mega Inspire connects ideas, people and professional service providers to deliver seamless, meaningful and impactful experiences.',
                'content' => [
                    'eyebrow' => 'Your Integrated Event Solutions Partner',
                    'headline_lines' => ['Creating Experiences.', 'Inspiring People.', 'Delivering Impact.'],
                    'ctas' => [
                        ['label' => 'Get a Proposal', 'href' => '/get-a-proposal', 'variant' => 'primary'],
                        ['label' => 'Explore Our Solutions', 'href' => '/solutions', 'variant' => 'outline-light'],
                    ],
                    'highlights' => ['Consult', 'Connect', 'Coordinate'],
                ],
                'ms' => [
                    'subtitle' => 'Rakan strategik anda dalam Acara, Hiburan & Pendidikan.',
                    'body' => 'Mega Inspire menghubungkan idea, manusia dan penyedia perkhidmatan profesional untuk menghasilkan pengalaman yang lancar, bermakna dan berimpak.',
                    'content' => [
                        'eyebrow' => 'Rakan Penyelesaian Acara Bersepadu Anda',
                        'headline_lines' => ['Mencipta Pengalaman.', 'Memberi Inspirasi.', 'Menghasilkan Impak.'],
                        'ctas' => [
                            ['label' => 'Dapatkan Cadangan', 'href' => '/get-a-proposal', 'variant' => 'primary'],
                            ['label' => 'Terokai Penyelesaian Kami', 'href' => '/solutions', 'variant' => 'outline-light'],
                        ],
                        'highlights' => ['Runding', 'Hubung', 'Selaras'],
                    ],
                ],
            ],
            'about' => [
                'title' => 'An integrated event consultancy & management agency',
                'subtitle' => 'About Mega Inspire',
                'body' => 'We are an asset-light event consultancy and management agency. Instead of owning every resource, we bring together the right professional service providers — vendors, suppliers, production companies, trainers, speakers, talents and event crew — and manage them for you through one accountable team.',
                'content' => [
                    'steps' => [
                        ['title' => 'Consult', 'text' => 'We understand your objectives, audience, timeline and budget.'],
                        ['title' => 'Connect', 'text' => 'We source and match qualified providers from our partner network.'],
                        ['title' => 'Coordinate', 'text' => 'We manage procurement, scheduling and quality control.'],
                        ['title' => 'Deliver', 'text' => 'We bring the experience to life and report on the outcome.'],
                    ],
                    'cta' => ['label' => 'More About Us', 'href' => '/about-us'],
                ],
                'ms' => [
                    'title' => 'Agensi perundingan & pengurusan acara bersepadu',
                    'subtitle' => 'Mengenai Mega Inspire',
                    'body' => 'Kami ialah agensi perundingan dan pengurusan acara berasaskan model aset ringan. Kami menghimpunkan penyedia perkhidmatan profesional yang tepat — vendor, pembekal, syarikat produksi, jurulatih, penceramah, bakat dan krew acara — dan mengurus mereka untuk anda melalui satu pasukan yang bertanggungjawab.',
                    'content' => [
                        'steps' => [
                            ['title' => 'Runding', 'text' => 'Kami memahami objektif, sasaran, garis masa dan bajet anda.'],
                            ['title' => 'Hubung', 'text' => 'Kami mendapatkan penyedia berkelayakan daripada rangkaian rakan kongsi kami.'],
                            ['title' => 'Selaras', 'text' => 'Kami mengurus perolehan, penjadualan dan kawalan kualiti.'],
                            ['title' => 'Laksana', 'text' => 'Kami merealisasikan pengalaman dan melaporkan hasilnya.'],
                        ],
                        'cta' => ['label' => 'Ketahui Lebih Lanjut', 'href' => '/about-us'],
                    ],
                ],
            ],
            'core_business' => [
                'title' => 'Our Core Business',
                'subtitle' => 'Events, Entertainment & Education',
                'body' => 'Three focused divisions, one integrated team — supported by digital event solutions across every programme.',
                'ms' => [
                    'title' => 'Teras Perniagaan Kami',
                    'subtitle' => 'Acara, Hiburan & Pendidikan',
                    'body' => 'Tiga bahagian berfokus, satu pasukan bersepadu — disokong oleh penyelesaian acara digital dalam setiap program.',
                ],
            ],
            'digital_solutions' => [
                'title' => 'Digital Event Solutions',
                'subtitle' => 'Powered by BCL.my',
                'body' => 'We set up and manage the digital side of your event on the BCL.my platform — so registration, payments, attendance and certificates run smoothly.',
                'content' => [
                    'features' => [
                        ['title' => 'Event Registration', 'icon' => 'clipboard', 'text' => 'Branded registration pages with custom fields.'],
                        ['title' => 'Online Ticketing', 'icon' => 'ticket', 'text' => 'Ticket types, quotas and early-bird pricing.'],
                        ['title' => 'Online Payment', 'icon' => 'card', 'text' => 'Secure online payment links for participants.'],
                        ['title' => 'QR Check-in', 'icon' => 'qr', 'text' => 'Fast, contactless attendance at the door.'],
                        ['title' => 'E-Certificate', 'icon' => 'certificate', 'text' => 'Digital certificates issued to attendees.'],
                        ['title' => 'Event Reporting', 'icon' => 'chart', 'text' => 'Registration, sales and attendance insights.'],
                    ],
                    'cta' => ['label' => 'Explore Digital Event Solutions', 'href' => '/solutions/digital-event-solutions'],
                ],
                'ms' => [
                    'title' => 'Penyelesaian Acara Digital',
                    'subtitle' => 'Dikuasakan oleh BCL.my',
                    'body' => 'Kami menyedia dan mengurus aspek digital acara anda di platform BCL.my — supaya pendaftaran, pembayaran, kehadiran dan sijil berjalan lancar.',
                    'content' => [
                        'features' => [
                            ['title' => 'Pendaftaran Acara', 'icon' => 'clipboard', 'text' => 'Halaman pendaftaran berjenama dengan medan tersuai.'],
                            ['title' => 'Tiket Dalam Talian', 'icon' => 'ticket', 'text' => 'Jenis tiket, kuota dan harga awal.'],
                            ['title' => 'Pembayaran Dalam Talian', 'icon' => 'card', 'text' => 'Pautan pembayaran dalam talian yang selamat.'],
                            ['title' => 'Daftar Masuk QR', 'icon' => 'qr', 'text' => 'Kehadiran pantas tanpa sentuhan.'],
                            ['title' => 'E-Sijil', 'icon' => 'certificate', 'text' => 'Sijil digital untuk peserta.'],
                            ['title' => 'Laporan Acara', 'icon' => 'chart', 'text' => 'Data pendaftaran, jualan dan kehadiran.'],
                        ],
                        'cta' => ['label' => 'Terokai Penyelesaian Acara Digital', 'href' => '/solutions/digital-event-solutions'],
                    ],
                ],
            ],
            'how_we_work' => [
                'title' => 'How We Work',
                'subtitle' => 'A clear journey from idea to delivery',
                'content' => [
                    'steps' => [
                        ['title' => 'Submit Your Requirements', 'text' => 'Tell us about your event, programme, timeline and budget.'],
                        ['title' => 'Consultation & Planning', 'text' => 'A consultant clarifies objectives and recommends the right approach.'],
                        ['title' => 'Vendor Sourcing', 'text' => 'We match qualified providers from our partner network.'],
                        ['title' => 'Proposal & Quotation', 'text' => 'You receive a clear proposal with transparent pricing.'],
                        ['title' => 'Event Coordination', 'text' => 'We coordinate every provider, timeline and detail.'],
                        ['title' => 'Successful Delivery', 'text' => 'Your experience is delivered, followed by a post-event review.'],
                    ],
                ],
                'ms' => [
                    'title' => 'Cara Kami Bekerja',
                    'subtitle' => 'Perjalanan yang jelas dari idea hingga pelaksanaan',
                    'content' => [
                        'steps' => [
                            ['title' => 'Hantar Keperluan Anda', 'text' => 'Kongsi maklumat acara, program, garis masa dan bajet anda.'],
                            ['title' => 'Perundingan & Perancangan', 'text' => 'Perunding menjelaskan objektif dan mencadangkan pendekatan terbaik.'],
                            ['title' => 'Pemilihan Vendor', 'text' => 'Kami memadankan penyedia berkelayakan daripada rangkaian kami.'],
                            ['title' => 'Cadangan & Sebut Harga', 'text' => 'Anda menerima cadangan yang jelas dengan harga telus.'],
                            ['title' => 'Penyelarasan Acara', 'text' => 'Kami menyelaras setiap penyedia, jadual dan butiran.'],
                            ['title' => 'Pelaksanaan Berjaya', 'text' => 'Pengalaman anda dilaksanakan, diikuti penilaian selepas acara.'],
                        ],
                    ],
                ],
            ],
            'featured_projects' => [
                'title' => 'Featured Projects',
                'subtitle' => 'Our Portfolio',
                'body' => 'A selection of programmes we have consulted on, coordinated and delivered.',
                'content' => ['cta' => ['label' => 'View Portfolio', 'href' => '/portfolio']],
                'ms' => [
                    'title' => 'Projek Pilihan',
                    'subtitle' => 'Portfolio Kami',
                    'body' => 'Pilihan program yang telah kami rundingkan, selaraskan dan laksanakan.',
                    'content' => ['cta' => ['label' => 'Lihat Portfolio', 'href' => '/portfolio']],
                ],
            ],
            'upcoming_events' => [
                'title' => 'Upcoming Events',
                'subtitle' => 'Join us',
                'body' => 'Register securely through BCL.my, our digital event platform.',
                'content' => ['cta' => ['label' => 'View All Events', 'href' => '/events']],
                'ms' => [
                    'title' => 'Acara Akan Datang',
                    'subtitle' => 'Sertai kami',
                    'body' => 'Daftar dengan selamat melalui BCL.my, platform acara digital kami.',
                    'content' => ['cta' => ['label' => 'Lihat Semua Acara', 'href' => '/events']],
                ],
            ],
            'partner_network' => [
                'title' => 'The Mega Inspire Partner Network',
                'subtitle' => 'Partner Network',
                'body' => 'Our strength is our network of professional service providers. We collaborate with independent specialists and companies across Malaysia and coordinate them to deliver to one standard.',
                'content' => [
                    'categories' => [
                        ['title' => 'Vendors', 'icon' => 'store'],
                        ['title' => 'Suppliers', 'icon' => 'truck'],
                        ['title' => 'Trainers', 'icon' => 'academic'],
                        ['title' => 'Talents', 'icon' => 'star'],
                        ['title' => 'Emcees', 'icon' => 'microphone'],
                        ['title' => 'Event Crew', 'icon' => 'users'],
                    ],
                    'cta' => ['label' => 'Become a Mega Inspire Partner', 'href' => '/become-a-partner'],
                ],
                'ms' => [
                    'title' => 'Rangkaian Rakan Kongsi Mega Inspire',
                    'subtitle' => 'Rangkaian Rakan Kongsi',
                    'body' => 'Kekuatan kami ialah rangkaian penyedia perkhidmatan profesional. Kami bekerjasama dengan pakar dan syarikat bebas di seluruh Malaysia dan menyelaras mereka mengikut satu standard.',
                    'content' => [
                        'categories' => [
                            ['title' => 'Vendor', 'icon' => 'store'],
                            ['title' => 'Pembekal', 'icon' => 'truck'],
                            ['title' => 'Jurulatih', 'icon' => 'academic'],
                            ['title' => 'Bakat', 'icon' => 'star'],
                            ['title' => 'Pengacara Majlis', 'icon' => 'microphone'],
                            ['title' => 'Krew Acara', 'icon' => 'users'],
                        ],
                        'cta' => ['label' => 'Jadi Rakan Kongsi Mega Inspire', 'href' => '/become-a-partner'],
                    ],
                ],
            ],
            'why_choose' => [
                'title' => 'Why Choose Mega Inspire',
                'subtitle' => 'Why Us',
                'content' => [
                    'items' => [
                        ['title' => 'Integrated Event Solutions', 'text' => 'Events, entertainment, education and digital — under one roof.'],
                        ['title' => 'Professional Consultancy', 'text' => 'Advice grounded in your objectives, audience and budget.'],
                        ['title' => 'Strategic Partner Network', 'text' => 'Access to qualified providers matched to each requirement.'],
                        ['title' => 'Flexible Service Packages', 'text' => 'Engage us for consultancy only, coordination or full management.'],
                        ['title' => 'Digital Event Management', 'text' => 'Registration, ticketing and reporting through BCL.my.'],
                        ['title' => 'Budget-Oriented Planning', 'text' => 'Options and recommendations that respect your budget.'],
                        ['title' => 'Single Point of Contact', 'text' => 'One accountable team coordinating every provider.'],
                    ],
                ],
                'ms' => [
                    'title' => 'Mengapa Memilih Mega Inspire',
                    'subtitle' => 'Mengapa Kami',
                    'content' => [
                        'items' => [
                            ['title' => 'Penyelesaian Acara Bersepadu', 'text' => 'Acara, hiburan, pendidikan dan digital — di bawah satu bumbung.'],
                            ['title' => 'Perundingan Profesional', 'text' => 'Nasihat berdasarkan objektif, sasaran dan bajet anda.'],
                            ['title' => 'Rangkaian Rakan Strategik', 'text' => 'Akses kepada penyedia berkelayakan bagi setiap keperluan.'],
                            ['title' => 'Pakej Perkhidmatan Fleksibel', 'text' => 'Perundingan sahaja, penyelarasan atau pengurusan penuh.'],
                            ['title' => 'Pengurusan Acara Digital', 'text' => 'Pendaftaran, tiket dan laporan melalui BCL.my.'],
                            ['title' => 'Perancangan Berasaskan Bajet', 'text' => 'Pilihan dan cadangan yang menghormati bajet anda.'],
                            ['title' => 'Satu Titik Hubungan', 'text' => 'Satu pasukan yang menyelaras setiap penyedia.'],
                        ],
                    ],
                ],
            ],
            'final_cta' => [
                'title' => "Let's Create Something Extraordinary.",
                'body' => 'Tell us about your next event, entertainment experience or learning programme. Our consultants will get back to you.',
                'content' => [
                    'ctas' => [
                        ['label' => 'Request a Proposal', 'href' => '/get-a-proposal', 'variant' => 'primary'],
                        ['label' => 'Book a Consultation', 'href' => '/get-a-proposal?type=consultation', 'variant' => 'outline-light', 'bcl_setting' => 'consultation_url'],
                        ['label' => 'Contact Us', 'href' => '/contact-us', 'variant' => 'ghost-light'],
                    ],
                ],
                'ms' => [
                    'title' => 'Mari Cipta Sesuatu yang Luar Biasa.',
                    'body' => 'Ceritakan tentang acara, pengalaman hiburan atau program pembelajaran anda yang seterusnya. Perunding kami akan menghubungi anda.',
                    'content' => [
                        'ctas' => [
                            ['label' => 'Minta Cadangan', 'href' => '/get-a-proposal', 'variant' => 'primary'],
                            ['label' => 'Tempah Sesi Perundingan', 'href' => '/get-a-proposal?type=consultation', 'variant' => 'outline-light', 'bcl_setting' => 'consultation_url'],
                            ['label' => 'Hubungi Kami', 'href' => '/contact-us', 'variant' => 'ghost-light'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
