<?php

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsPage;
use App\Modules\Core\Enums\PublishStatus;
use Illuminate\Database\Seeder;

/**
 * Core CMS pages. Existing pages are never overwritten (firstOrCreate), so edits made in
 * InspireONE survive re-seeding. Legal pages are DRAFT TEXT pending review by legal counsel.
 */
class CmsPageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $slug => $page) {
            CmsPage::query()->firstOrCreate(['slug' => $slug], $page + [
                'status' => PublishStatus::Published,
                'published_at' => now(),
            ]);
        }
    }

    /** @return array<string, array<string, mixed>> */
    protected function pages(): array
    {
        return [
            'about-us' => [
                'title' => 'About Mega Inspire',
                'template' => 'about',
                'excerpt' => 'An integrated event consultancy and management agency for Events, Entertainment & Education.',
                'seo_description' => 'Learn how Mega Inspire Enterprise consults, connects and coordinates professional service providers to deliver seamless events, entertainment and education programmes in Malaysia.',
                'body' => <<<'HTML'
<p>Mega Inspire Enterprise is a Malaysian event consultancy and event management agency. We help organisations plan and deliver corporate events, government functions, entertainment experiences and education programmes — with digital event solutions supporting every stage.</p>
<h2>An asset-light, network-driven model</h2>
<p>Rather than owning every piece of equipment or employing every specialist, Mega Inspire works as your strategic intermediary. We consult with you to understand your objectives, connect you with the right professional service providers from our network — vendors, suppliers, production companies, trainers, speakers, talents and event crew — and coordinate them so your event is delivered seamlessly.</p>
<p>This approach gives you access to the right expertise for each requirement, flexible service packages and budget-oriented planning, all through a single point of contact.</p>
<h2>Our philosophy: Consult. Connect. Coordinate.</h2>
<ul>
<li><strong>Consult</strong> — understand your goals, audience, timeline and budget.</li>
<li><strong>Connect</strong> — source and match qualified service providers from our partner network.</li>
<li><strong>Coordinate</strong> — manage procurement, scheduling, quality control and on-site coordination.</li>
<li><strong>Deliver</strong> — bring the experience to life and report on the outcome.</li>
</ul>
HTML,
            ],
            'event-consultancy' => [
                'title' => 'Event Consultancy',
                'template' => 'consultancy',
                'excerpt' => 'Independent advice and planning to shape the right event for your objectives and budget.',
                'seo_description' => 'Event consultancy from Mega Inspire: objective setting, concept development, budgeting, vendor sourcing strategy and risk planning for corporate and government events in Malaysia.',
                'body' => <<<'HTML'
<p>Every successful event starts with clear objectives and a realistic plan. Our event consultancy service helps you define what success looks like and how to achieve it within your budget.</p>
<h2>What our consultancy covers</h2>
<ul>
<li>Objective setting, audience analysis and event concept development</li>
<li>Budget planning and cost-optimisation options</li>
<li>Venue, format and programme recommendations (physical, hybrid or digital)</li>
<li>Vendor sourcing strategy and procurement planning</li>
<li>Timeline, logistics and risk planning</li>
<li>Digital registration, ticketing and reporting set-up through BCL.my</li>
</ul>
<h2>How it works</h2>
<p>Share your requirements through our proposal form. A consultant will contact you to discuss your needs, then prepare recommendations and — where you wish to proceed — a proposal and quotation covering the services and providers required.</p>
HTML,
            ],
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'template' => 'legal',
                'is_system' => true,
                'excerpt' => 'How Mega Inspire Enterprise collects, uses and protects personal data under the Personal Data Protection Act 2010.',
                'body' => <<<'HTML'
<p><em>Draft — this policy must be reviewed by legal counsel before publication.</em></p>
<p>Mega Inspire Enterprise ("we", "us") respects your privacy and processes personal data in accordance with the Personal Data Protection Act 2010 (PDPA) of Malaysia.</p>
<h2>1. Personal data we collect</h2>
<p>When you submit an inquiry, partner application or contact message we collect the information you provide, such as your name, organisation, email address, phone number, event details and any documents you upload. We also record technical information such as your IP address and browser type for security purposes.</p>
<h2>2. Purposes of processing</h2>
<p>We use your personal data to respond to your inquiry, prepare proposals and quotations, evaluate partner applications, coordinate events with service providers you engage through us, maintain records required by law, and protect our services against abuse.</p>
<h2>3. Disclosure</h2>
<p>We may disclose relevant personal data to service providers (such as vendors, venues and the BCL.my digital event platform) only to the extent necessary to deliver services you request, and to authorities where required by law. We do not sell personal data.</p>
<h2>4. Security and retention</h2>
<p>Personal data and documents are stored securely with restricted, role-based access. We retain personal data only for as long as necessary for the purposes above or as required by law.</p>
<h2>5. Your rights</h2>
<p>You may request access to or correction of your personal data, and withdraw consent, by contacting us using the details on our Contact page.</p>
<h2>6. Changes</h2>
<p>We may update this policy from time to time. The current version is always available on this page.</p>
HTML,
            ],
            'terms-and-conditions' => [
                'title' => 'Terms & Conditions',
                'template' => 'legal',
                'is_system' => true,
                'excerpt' => 'Terms governing the use of the Mega Inspire website.',
                'body' => <<<'HTML'
<p><em>Draft — these terms must be reviewed by legal counsel before publication.</em></p>
<h2>1. Use of this website</h2>
<p>This website provides information about the services of Mega Inspire Enterprise. By using it you agree to these terms.</p>
<h2>2. Inquiries and proposals</h2>
<p>Submitting an inquiry does not create a binding contract. Services are confirmed only through a written proposal or quotation accepted by both parties.</p>
<h2>3. Third-party providers and platforms</h2>
<p>Many services are delivered by independent professional service providers coordinated by Mega Inspire. Event registration, ticketing and payments may be processed on the third-party BCL.my platform and are subject to that platform's terms.</p>
<h2>4. Intellectual property</h2>
<p>Website content, branding and materials belong to Mega Inspire Enterprise or its licensors and may not be reused without permission.</p>
<h2>5. Limitation of liability</h2>
<p>Information on this website is provided in good faith but may change without notice.</p>
<h2>6. Governing law</h2>
<p>These terms are governed by the laws of Malaysia.</p>
HTML,
            ],
        ];
    }
}
