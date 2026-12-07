# TASKS — Phase 1 Implementation Checklist

Legend: `[x]` done · `[~]` partially done · `[ ]` not started

## Step 0 — Discovery & planning
- [x] Inspect workspace (empty, new project)
- [x] Select stable stack (Laravel 13, Filament 5, Inertia 3 + Vue 3, Tailwind 4, PostgreSQL 16, spatie/permission 8)
- [x] PROJECT_PLAN.md, REQUIREMENTS.md, DATABASE_SCHEMA.md, TASKS.md
- [x] Identify missing inputs/credentials (see PROJECT_PLAN.md §5)

## Step 1 — Project foundation & database
- [x] Laravel config: timezone Asia/Kuala_Lumpur, locale en/ms, PostgreSQL, private storage
- [x] Modular folder structure `app/Modules/*`
- [x] Migrations for all Phase 1 tables (+ reference_sequences)
- [x] Models, relationships, casts, enums
- [x] Factories
- [x] Seeders (reference data + clearly flagged demonstration data)
- [x] Atomic reference number generator + tests

## Step 2 — Authentication & RBAC
- [x] spatie/laravel-permission installed & configured
- [x] Permission catalogue + 9 roles with Phase 1 permissions
- [x] Filament panel login (`/admin`) with `canAccessPanel` (active staff only)
- [x] Policies for admin-managed models (backend enforcement)
- [x] Record-level rule for assigned inquiries
- [x] Super Admin seeded from env (no hard-coded password)
- [x] Tests (tests/Feature/Auth/AdminAccessTest.php)

## Step 3 — Design system & reusable components
- [x] Tailwind 4 theme tokens (brand colours, fonts)
- [x] UI components: AppButton, container utilities, SectionHeading, Icon, MediaImage (branded placeholder), BrandLogo, PageHeader, CtaBand (cards composed inline; dedicated Card/Badge components still to extract)
- [x] Reduced-motion aware reveal animation
- [x] Inertia + Vue bootstrap (client + optional SSR entry)

## Step 4 — Public layout & homepage
- [x] Root Blade template with server-side SEO meta + JSON-LD
- [x] PublicLayout: header with mega-nav, mobile menu, language switcher, WhatsApp, Client Login, CTAs
- [x] Footer from settings
- [x] Homepage sections 1–10 (CMS-driven via homepage_sections)
- [x] Featured projects (published only) & upcoming events (BCL Register Now)
- [x] Language switching (EN/BM) for UI strings
- [x] Tests (tests/Feature/Public/*)

## Step 5 — About Us & service pages
- [x] About, Event Consultancy (CMS pages)
- [x] Solutions index + division pages (Events, Entertainment, Education, Digital Event Solutions)
- [x] Privacy Policy, Terms & Conditions

## Step 6 — Customer inquiry system
- [x] Inquiry form page (Get a Proposal) — division → service filtering, Digital Event Solutions add-on, error summary
- [x] Validation (server-side FormRequest), honeypot + time trap, rate limiting (3/min, 10/hour per IP), private file upload (ULID name, checksum)
- [x] Reference MI-LD-YYYY-00001, customer/organisation de-duplication, consent records, status history
- [x] Customer confirmation mail (visitor's language) + admin database/mail notification (queued, after commit)
- [x] Confirmation page (reference shown once, via flash)
- [x] Contact Us page + contact_messages, authorised document download controller (audited)
- [x] BM translations for form UI, emails and validation messages (`lang/ms.json`, `lang/ms/validation.php`)
- [x] Tests (tests/Feature/Crm/*) + browser end-to-end check

## Step 7 — Partner registration system
- [x] Become a Partner page + form (individual/company, SSM required for companies, 14 categories, coverage states, 4 document types × up to 5 files, 25 MB per application)
- [x] Reference MI-PTN-YYYY-00001, private documents (ULID names + checksum), consents (terms, privacy, public listing, marketing), status history
- [x] Applicant acknowledgement email (applicant's language) + reviewer database/mail notification (queued)
- [x] Repeat applications accepted but flagged for reviewers (no email enumeration)
- [x] Admin review workflow: `ChangePartnerStatus` (transition rules, mandatory reason for reject/suspend, backend authorisation, decision emails without internal remarks)
- [x] InspireONE *Partner Applications* resource: status tabs (covers Approved Partners / Partner Status), review actions, public-listing toggle (approved + consent only), documents (authorised download) and status-history relation managers, edit of details only
- [x] Tests (tests/Feature/Partners/*, tests/Feature/Admin/PartnerResourceTest.php) + browser end-to-end check

## Step 8 — Portfolio & event listing
- [x] Portfolio index (division filter, pagination, honest empty state) and detail (gallery, related projects, CreativeWork JSON-LD)
- [x] Upcoming events, past events (`/events/past`) and event detail with BCL.my actions (registration/ticket/payment only while open; participant access & certificates when configured; non-BCL hosts never linked)
- [x] Event JSON-LD built only from stored fields (no invented prices)
- [x] Partner Network page: 14 categories, directory of Approved + consented + reviewer-listed partners (name, categories, coverage only), category/state filters, join CTA
- [x] Rich text sanitised on output (`App\Modules\Core\Support\RichText`, symfony/html-sanitizer) for CMS pages, portfolio and events
- [x] Reusable ProjectCard / EventCard / Pagination / FilterChips components (homepage sections reuse them)
- [x] Tests (tests/Feature/Public/{Portfolio,Event,PartnerNetwork}*Test.php) + desktop/mobile visual check

## Step 9 — BCL external link integration
- [~] BclLinkService + link types, settings for BCL base/consultation URLs (service + settings done; admin UI in Step 10)
- [x] BclClient contract + NullBclClient (no invented endpoints)

## Step 10 — InspireONE admin dashboard
- [x] Navigation groups per brief (registered in AdminPanelProvider)
- [ ] Resources: pages, homepage sections, banners, services, divisions, portfolio, media, testimonials, inquiries, customers, partners, partner categories, events, users, roles, audit logs
- [ ] Settings pages (company, contact, social, branding, email, BCL, legal)
- [ ] Dashboard widgets

## Step 11 — SEO, security & performance
- [~] sitemap.xml, robots.txt, canonical, OG, JSON-LD (Organisation, Event) — canonical/OG/Organisation/Service/Event/CreativeWork JSON-LD done; sitemap pending
- [x] Security headers middleware, audit logging (model changes, logins, failed logins)
- [ ] Image lazy loading / responsive sizes

## Step 12 — Testing & documentation
- [ ] Feature tests across modules
- [x] README, installation, deployment, roadmap (to be extended as steps complete)

## Status summary (end of Step 8)
- Steps 0–8 complete (content editing arrives with Step 10 admin).
- 96 automated tests passing on PostgreSQL (`php artisan test`).
- Only Client Login still shows an interim *noindex* page (customer portal is a later phase).

## Open issues / decisions log
- **Fixed:** `BusinessDivisionSeeder` and `PartnerCategorySeeder` used `updateOrCreate` and would have overwritten admin edits on re-seed; both are now create-only.
- **Decision:** Super Admin bypass (`Gate::before`) applies to permission names only; policy rules that are `false` for everyone (e.g. creating partners in the admin, deleting yourself) bind the Super Admin too.
- **Decision:** Filament `strictAuthorization()` is on — every model shown in InspireONE needs a policy. Resources extend `App\Filament\Resources\BaseResource` (non-numeric record keys → 404).
- **Decision:** InspireONE makes no third-party requests: Filament's bundled Inter font, local initials avatars (no ui-avatars.com).
- **Decision:** Partners are listed publicly only by an explicit reviewer action, and only when Approved + listing consent; suspension/rejection delists automatically.
- **Decision:** UI language is session-based (POST /locale/{code}); BM pages are not separately indexable yet → locale-prefixed URLs + hreflang in Step 11.
- **Decision:** Filament admin uses Laravel session auth (`web` guard); customer/partner portals will use the same users table with Customer/Partner roles.
- **Decision:** Tests run on PostgreSQL (`megainspire_test`) for production parity.
- **Decision:** Inertia SSR is optional (`INERTIA_SSR_ENABLED`); SEO meta is always rendered server-side in Blade.
- **Pending client input:** contact details, SSM number, logo files, photography, social links, real events/portfolio, legal review of policies, native BM review.
- **Known gap:** no InspireONE resources yet (Step 10) — the admin currently shows the dashboard and profile only.
- **Known gap:** navigation division cache (10 min) must be flushed when divisions are edited in Step 10.
- **Known gap:** inquiries are visible in InspireONE only once the Inquiry resource exists (Step 10); notifications link to `/admin/inquiries/{id}`.
- **Known gap:** emails are queued — a queue worker must run (`composer run dev` locally, Supervisor in production).
- **Known gap:** responsive image resizing (srcset generation) not implemented; MediaImage supports srcset when provided.
- **Note:** `laravel/boost` (suggested by the skeleton CLAUDE.md) was intentionally not installed.
