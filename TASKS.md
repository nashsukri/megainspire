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
- [x] BclLinkService + 6 link types (registration, ticket, payment, consultation, participant access, certificate); https + allowed-host validation everywhere a BCL URL is entered (`App\Filament\Support\BclUrl`)
- [x] Settings → BCL Configuration: base URL, extra allowed hosts, site-wide consultation / participant access / certificate / registration links (footer shows participant access & certificates when set)
- [x] Event Management → BCL Registration Links (all events) + per-event "BCL links" tab; one link per type per event; events get an internal ID (`MI-EVT-YYYY-NNNNN`) independent of BCL
- [x] BclClient contract + NullBclClient (no invented endpoints; live API waits for official docs + credentials)

## Step 10 — InspireONE admin dashboard
- [x] Navigation groups and items per brief (sidebar shortcuts for Lead Assignment, Approved Partners, Upcoming/Past Events, Privacy Policy, Terms & Conditions)
- [x] Website Management: Pages (routed pages keep their slug and cannot be deleted; new pages at `/pages/{slug}`), Homepage Sections (copy, order, visibility, validated JSON items), Banners, Services, Business Divisions (edit only), Portfolio (gallery), Media Centre, Testimonials (publishing requires recorded consent); Bahasa Melayu fields on every translatable record
- [x] Customer Management: All Inquiries (record-level scoping, tabs, assign/status/follow-up actions, attachments, consents, status history), Lead Assignment, Customer Database (+ Organisations), Follow-up Records (overdue badge), Inquiry Status (pipeline), Contact Messages
- [x] Partner Management: Applications (Step 7), Approved Partners, Partner Categories, Partner Documents (read-only, audited downloads), Partner Status
- [x] Event Management: All / Upcoming / Past events, BCL Registration Links
- [x] Settings: Company Profile, Contact Information, Social Media Links, Branding (PNG/WebP only), Email Configuration (+ test email), BCL Configuration, Users & Roles (no Super Admin escalation, no self-lockout), Roles (permission matrix, audited, Super Admin locked), Audit Logs (read-only)
- [x] Dashboard: Business Overview, New Inquiries, Pending Partner Applications, Upcoming Events, Recent Activities — each widget shown only with the matching permission
- [x] Domain actions keep Filament thin: `AssignInquiry`, `ChangeInquiryStatus`, `LogInquiryActivity` (+ `InquiryAssigned` notification)
- [x] Tests: WebsiteManagement, CustomerManagement, EventAndPartnerAdmin, SettingsAndAccess, AdminAccessSweep (every screen × every staff role → 200/403, never 500)

## Step 11 — SEO, security & performance
- [x] Bahasa Melayu pages have their own URLs under `/ms` (same routes registered twice, `routes/public.php`); locale comes from the URL, not the session; `LocaleUrl` (PHP) and `lp()` / `LocaleLink` (Vue) keep internal links in the visitor's language; the language switcher is a real link
- [x] Canonical, hreflang (`en`, `ms`, `x-default`) on indexable pages, OG locale, JSON-LD (Organisation, Service, Event, CreativeWork); fixed a stray `?` in the portfolio canonical URL
- [x] `/sitemap.xml` (static pages, active divisions, published custom pages, displayable portfolio, published events; both languages with alternates; cached 1 h and cleared when that content changes)
- [x] `/robots.txt` (blocks everything outside production; in production blocks /admin and thank-you/interim pages and links the sitemap)
- [x] Content-Security-Policy on public pages (no inline or eval scripts, no third-party hosts); InspireONE keeps baseline headers because Livewire/Alpine need inline scripts
- [x] Branded, bilingual error pages (403, 404, 419, 429, 500, 503) that work without the Vue app
- [x] Responsive images: WebP variants (480/960/1600 px, GD, EXIF orientation) generated when images are uploaded or replaced; `srcset`/`sizes` on cards, detail pages, divisions, hero (with optional mobile crop); `php artisan images:variants` backfills; lazy loading except above-the-fold images
- [x] Tests: SeoTest, ResponsiveImagesTest, CSP/error-page tests (145 passing)

## Step 12 — Testing & documentation
- [x] GitHub Actions CI (`.github/workflows/ci.yml`): PostgreSQL 16, Pint, JS tests, asset build, PHP tests, `composer audit`, `npm audit`; replaced the skeleton's upstream workflows; Dependabot for Composer and npm
- [x] JavaScript unit tests (`npm test`, node:test) for locale URL helpers (moved to `resources/js/lib/localePath.js`)
- [x] Security regression tests: BCL URL spoofing (userinfo, look-alike hosts, schemes, ports), approved extra hosts, rich-text XSS vectors, translation sanitising/fallback, admin login throttling, no internal emails/hosts in public pages, mass-assignment of internal inquiry/partner fields
- [x] `php artisan inspireone:check` — read-only go-live readiness report (fails on debug, http, log mailer, demo data, missing Super Admin, pending migrations, missing storage link/assets)
- [x] `docs/ADMIN_GUIDE.md` (staff guide) and `docs/GO_LIVE_CHECKLIST.md` (launch, backups, client inputs, BCL Phase 2 prerequisites); README testing/CI/docs sections

## Brand identity (Brand Identity Guideline v1.0, Dec 2026)
- [x] Palette replaced: navy/gold → Primary Black (`ink-*`) and Mega Pink (`pink-*`, #FF2B83), Light Grey #F2F2F2; contrast-checked shades for text and buttons
- [x] Montserrat (self-hosted variable font) on the website, InspireONE, error pages and emails
- [x] Mi mark vector-traced from the original logo (`BrandMark.vue`, `resources/js/lib/brandMark.js`, `scripts/brand/`); horizontal lock-up in the header/footer; outlined SVG files in `public/images/brand/` (horizontal, reverse, single-colour pink, stacked, mark), favicon, apple-touch icon, 512px PNG for structured data
- [x] Graphic elements: main stripe and corner shapes (`BrandStripes.vue`), hero bands, footer bottom band with the slogan *Inspiring People, Creating Impact.*
- [x] InspireONE: brand logo (reverse in dark mode), Mega Pink palette, Montserrat; notification email theme (`resources/views/mail/megainspire.css`); branded error pages
- [x] Fixed: header nav overflowed with the wider font (and Bahasa Melayu never fitted); `nav:` breakpoint is now per language. Fixed: `<html lang>` was not updated when switching language without a full page load.
- [x] Tests: BrandIdentityTest (logo files, icons, structured data logo, admin font/logo, error pages, mail theme)

## Expense tracker (client request, Jan 2027)
- [x] `app/Modules/Expenses`: companies with managers/members, personal and company expenses, private receipts, repayments of own money; actions `SaveExpense`, `RecordReimbursement`, `SyncCompanyMembers`
- [x] InspireONE *Expenses* group: phone-first list (tabs for Personal and each company, totals, period/category filters, breakdown, CSV), add/edit/view screens, *Companies*
- [x] Phones: floating add button, number pad, photos shrunk in the browser before upload, home-screen shortcut (`public/expenses.webmanifest`)
- [x] Permissions `expenses.use` and `expenses.manage_companies`: Super Admin only; the migration adds them to live sites, which are not re-seeded, without changing customised roles
- [x] Tests (`tests/Feature/Expenses/ExpensesTest.php`) + browser check at iPhone size
- [x] *Cards & Wallets* (`PaymentSource`, `PaymentChoices`, `SavePaymentSource`): each person's own ways to pay such as "Debit Card - CIMB", added from the menu or while entering an expense; used in forms, lists, filter, details and CSV (`PaymentSourcesTest`)

- [x] Monthly commitments per company and personal (`Commitment`, `SaveCommitment`, `PayCommitment`): month view with paid/due/overdue, totals per company, unpaid earlier months, menu badge; paying creates the linked expense (`tests/Feature/Expenses/CommitmentsTest.php`)

- [x] Instalments (number of payments, "payment 2 of 6") and commitments shared by two companies, half each or in turns (`SplitType`, `Commitment::payersIn/unpaidIn`); own-money default; Stock & materials category

- [x] Bill reminders (`inspireone:bill-reminders`, scheduled from 8 am; `SendBillReminders`, `UnpaidBill`, `BillsToPay`): email and bell, own setting under *Bills & Commitments → Reminders*; bill names stay out of the queue, subjects and alerts; `BillRemindersTest`

- [x] Bills every 3 months, 6 months or year (`BillFrequency`, `commitments.every_months`), *Coming up* list (`UpcomingBills`), extra reminder 30 days before half-yearly and yearly bills; section renamed *Bills & Commitments*; `BillFrequencyTest`

## InspireONE on phones (client request, Jan 2027)
- [x] Bottom bar, *Add* sheet and menu with one unfolded group (`PhoneMenu`, `resources/views/filament/phone`), home screen with *Waiting for you* and *Shortcuts* (`StartHere`, `Dashboard`)
- [x] Every list as cards on phones, compact detail pages, fixed Save bar, two figures per row (`public/css/inspireone.css`)
- [x] Call, WhatsApp and Email on inquiries, partners, customers and contact messages (`ContactButtons`)
- [x] Home-screen app for all of InspireONE (`public/inspireone.webmanifest`) replaces the expenses-only one and its floating button
- [x] Icons: every expense category and way to pay has one (`getIcon()`), shown as tiles in forms and in front of each expense and bill; menu groups have one on phones (`PhoneMenu::groupIcons()`). Categories start with the ones used most (`CategoryChoices`), two rows until *Show all*
- [x] `PhoneLayoutTest`; browser check at 390 px and 320 px, tablet, desktop and dark mode; axe (WCAG 2.1 AA) on home, inquiries, an inquiry, expenses and add expense

## Status summary (end of Step 12)
- Steps 0–12 complete. All website content, CRM, partner, event, BCL and settings data is managed in InspireONE; English and Bahasa Melayu pages are separately indexable.
- 167 PHP tests and 4 JavaScript tests passing locally on PostgreSQL. CI is defined and its steps pass from a clean clone, but it has not run on GitHub yet (no Git remote configured).
- Go-live is blocked only by client inputs and production configuration: see `docs/GO_LIVE_CHECKLIST.md` and `php artisan inspireone:check`.
- Only Client Login still shows an interim *noindex* page (customer portal is a later phase).

## Open issues / decisions log
- **Fixed:** `BusinessDivisionSeeder` and `PartnerCategorySeeder` used `updateOrCreate` and would have overwritten admin edits on re-seed; both are now create-only.
- **Decision:** Super Admin bypass (`Gate::before`) applies to permission names only; policy rules that are `false` for everyone (e.g. creating partners in the admin, deleting yourself) bind the Super Admin too.
- **Decision:** Filament `strictAuthorization()` is on — every model shown in InspireONE needs a policy. Resources extend `App\Filament\Resources\BaseResource` (non-numeric record keys → 404).
- **Decision:** InspireONE makes no third-party requests: Filament's bundled Inter font, local initials avatars (no ui-avatars.com).
- **Decision:** Partners are listed publicly only by an explicit reviewer action, and only when Approved + listing consent; suspension/rejection delists automatically.
- **Decision (Step 11, replaces session-based language):** the URL decides the language — English at `/`, Bahasa Melayu at `/ms/...`. Visitors are never redirected automatically, so crawlers see stable pages; old `POST /locale/{code}` was removed.
- **Fixed:** a model-event listener that returned `false` (`Cache::forget()` on a missing key) stopped later listeners on the same event; listeners in AppServiceProvider are now block closures.
- **Decision:** Filament admin uses Laravel session auth (`web` guard); customer/partner portals will use the same users table with Customer/Partner roles.
- **Decision:** Tests run on PostgreSQL (`megainspire_test`) for production parity.
- **Decision:** Inertia SSR is optional (`INERTIA_SSR_ENABLED`); SEO meta is always rendered server-side in Blade.
- **Pending client input:** contact details, SSM number, logo files, photography, social links, real events/portfolio, legal review of policies, native BM review.
- **Fixed:** navigation division cache is flushed when divisions, services or their translations change.
- **Decision:** Event Consultants and Project Coordinators (`inquiries.view_assigned`) only ever load inquiries assigned to them — list, search, badges, follow-ups, dashboard and URLs (other IDs → 404).
- **Decision:** Administrators manage users but cannot grant or edit Super Admin; nobody can change their own role, deactivate or delete themselves. Customer/Partner roles cannot be assigned until the portals exist.
- **Decision:** SVG uploads are not accepted for branding (script risk); logos must be PNG or WebP.
- **Known gap:** Homepage section items (cards, steps, buttons) are edited as validated JSON; a friendlier per-section editor can follow if content staff need it.
- **Known gap:** after an action on the inquiry screen, the Follow-up/Status history tabs refresh on the next page load.
- **Known gap:** emails are queued — a queue worker must run (`composer run dev` locally, Supervisor in production).
- **Known gap:** images uploaded inside rich text (page/portfolio/event bodies) are served at their original size; only the dedicated image fields get WebP variants.
- **Known gap:** emails and InspireONE "open on website" links point to the English URLs.
- **Fixed (Step 12):** the readiness check looked up the Super Admin with the role scope, which throws on a fresh database without roles; it now uses a `whereHas` query.
- **Fixed (Step 12):** a clean clone failed `php artisan test` because the empty `tests/Unit` folder (required by `phpunit.xml`) wasn't tracked by Git; added `tests/Unit/.gitkeep`. Found by running the CI steps from a fresh clone.
- **Decision (Step 12):** the skeleton's GitHub workflows (issue/PR bots, changelog, auto-merge) were removed; only `ci.yml` remains. Prettier was later adopted with the project's own settings (see Tools).
- **Brand (updated):** the Mi mark is now vector-traced from the original logo supplied by the client (`docs/brand/original-logo.jpg`, `scripts/brand/`); new `logo-primary*.svg` files reproduce the full original lock-up. Native vector artwork from the designer would still be preferable if it exists.
- **Decision (brand):** all lock-ups use the original lettering (one line, letter-spaced Montserrat SemiBold) instead of the guideline's two-line ExtraBold horizontal version, at the client's request. The wider logo moved the Bahasa Melayu full-navigation breakpoint to 96rem (1536px); English stays at 82rem.
- **Decision (brand):** Mega Pink #FF2B83 is used for the logo, graphics, large display text and accents; white text sits on the deeper `pink-600` #E0006F (4.8:1) because white on #FF2B83 is only 3.5:1.
- **Decision (client request):** the public website does not name the digital event platform (BCL.my). Visitor-facing text says "our digital event platform" / "secure online registration" in both languages; the links themselves are unchanged. InspireONE keeps the BCL labels for staff. Guarded by `PlatformNameTest`. Existing local content was updated with the same wording (seeders only create, never overwrite).
- **Decision (client request):** pillars are always ordered Events · Entertainment · Education, including the logo's pillars line.
- **Note:** `laravel/boost` (suggested by the skeleton CLAUDE.md) was intentionally not installed.
- **Tools:** ESLint 9 (flat config, `eslint-plugin-vue` recommended) and Prettier 3 (+ Tailwind class sorting) are enforced in CI; the codebase was reformatted once. `npm run audit:a11y` (axe-core, 13 public pages × EN/BM × desktop/mobile) and `npm run audit:lighthouse` added.
- **Fixed (a11y audit):** the header logo link's accessible name didn't contain its visible text ("MEGAINSPIRE" — Vue dropped the space between the words); the floating WhatsApp button sat outside any landmark; the event details list (`<dl>`) wrapped its `<dt>`/`<dd>` in extra elements. All public pages now pass axe with no violations; Lighthouse scores 90–100 on all categories.
- **Known gap:** Larastan (PHPStan) could not be installed — Composer downloads from codeload.github.com are blocked by this environment's network proxy even after the host was allowed. Retry with `composer require --dev larastan/larastan` in a new session or locally.
- **Note (production):** set long cache headers for `/build/*`, `/fonts/*` and `/images/*` in Nginx (Lighthouse flags short cache lifetimes under `php artisan serve`).
- **Added:** public Media Centre — `/media-centre` (type filter, pagination, honest empty state) and `/media-centre/{slug}` (sanitised body, NewsArticle schema, related posts), in EN and BM, in the sitemap, linked from the footer (the main nav has no room at the BM breakpoint). Videos are linked, not embedded (CSP allows no third-party frames). Demo posts are labelled "Demo:" and counted by `inspireone:check`.
- **Added (deployment):** `deploy/` kit — `provision.sh` (Ubuntu 24.04: Nginx, PHP 8.3-FPM pool as www-data, PostgreSQL 16, Node 22, Supervisor queue worker, cron scheduler + daily backups, UFW, limited sudo for the deploy user), `enable-https.sh` (Let's Encrypt webroot, HTTP/2, www → apex), `deploy.sh` (zero-downtime releases, backup before pending migrations, readiness-check gate before the switch, keeps 5 releases), `rollback.sh`, `backup.sh`; GitHub Actions `deploy.yml` (manual + `production` environment approval, reuses CI, pinned SSH host key, smoke test). Runbook: `docs/DEPLOYMENT.md`. Guarded by `DeploymentKitTest`.
- **Rehearsed:** the full kit on Ubuntu 24.04 in the build container — provision (twice, idempotent), HTTPS, first deploy with seeding, contact form → queue worker, admin login, redeploy, rollback, backups, file permissions, blocked paths (.env, .git, source, PHP in uploads), headers, HTTP/2, gzip, asset caching. A deploy with a blocking readiness item stopped before the switch and left the live release untouched.
- **Fixed (rehearsal):** `http2 on;` needs Nginx 1.25+ (Ubuntu 24.04 ships 1.24) → `listen 443 ssl http2`; `enable-https.sh` reported success when `nginx -t` failed (`a && b` doesn't trip `set -e`) → explicit check with automatic restore; servers without IPv6 drop the `[::]` listens; `storage:link --relative` needs symfony/filesystem → absolute link per release; duplicate Cache-Control headers removed.
- **Fixed:** `inspireone:check` always warned "LOG_LEVEL is not debug" with the default `stack` channel (a stack has no level of its own); it now reads the stacked channels' levels.
- **Pending (needs the client):** a server (Ubuntu 24.04, root SSH), DNS for megainspire.com.my + www, SMTP credentials, the first Super Admin's email, and a GitHub repository with the `production` environment secrets. Nothing has been deployed to a real server.
- **Added (editor):** VS Code workspace (`.vscode/`: 20 recommended extensions, format-on-save matching CI, ESLint fix on save, Tailwind 4 config, Intelephense for PHP 8.3, PHPUnit explorer, 13 tasks, Xdebug/Chrome launch configs) and a Dev Container (`.devcontainer/`: PHP 8.3 + extensions + Xdebug, Node 22, PostgreSQL 16 with `megainspire_test`, first-run script). Tested here: the database service, the first-run script on a fresh copy (twice), then 221/221 tests against the container database with the dev data untouched. **Not tested here:** the dev container image's apt/PHP-extension layer (Debian mirrors are blocked in this sandbox) and the extension IDs against the Marketplace (blocked too) — confirm on first open.
- **Fixed (found setting up a Mac):** WebP image variants were never created with the system libgd (Homebrew PHP, and some Linux builds): `imagescale(…, IMG_BICUBIC)` returns false there. `ResponsiveImages` now resizes with `imagecopyresampled()`, which every GD build supports, keeping PNG/WebP transparency (new test). The test suite also sets `memory_limit=512M` in `phpunit.xml` (stock PHP's 128M was too small).
- **Content (client):** official contact details — 395-B (Level 1), Jalan Tok Guru, 15400 Kota Bharu, Kelantan; 016-702 2245; hello@megainspire.com.my; Sun – Thu | 9:00am – 6:00pm — are now the `SettingsSeeder` defaults (create-only, still editable in InspireONE → Settings → Contact Information). Structured data publishes the phone as +60 16-702 2245. Existing databases were updated separately. WhatsApp: +60 16-702 2245 (same number, confirmed by the client).
- **Added:** default photos for the business-division cards (home page and Solutions) — `public/images/divisions/{slug}-480w/-960w/-1600w.webp`, built from a JPG/PNG original with `php artisan images:division-defaults` (centre-cropped to 3:2, never upscaled; originals are git-ignored). A photo uploaded in InspireONE still takes priority. The four photos are AI-generated illustrations (Canva), not pictures of Mega Inspire's own events; replace them with real event photos when available.
- **Changed (client request):** the homepage hero is a full-picture banner that slides between up to five pictures: live `home_hero` banners from InspireONE first, then Events, Entertainment, Education, Digital Event Solutions and Event Consultancy (uploaded photo, else the default photo). Caption + "Explore" link per picture, five picture buttons, previous/next, pause, swipe and arrow keys; autoplay (6.5 s) pauses on hover/focus or when the tab is hidden and is off with reduced motion (WCAG 2.2.2). The headline and buttons stay in place. Event Consultancy uses `public/images/divisions/event-consultancy-*w.webp`.
- **Added (client request):** wave animation for headings (`WaveText`): main headings (hero lines, section titles, page titles) rise letter by letter, sub headings (eyebrows letter by letter, the hero tagline word by word) follow; hovering a heading replays a small wave. Plays once per view (no endless motion), is off for prefers-reduced-motion, keeps the plain text for screen readers (split letters are aria-hidden) and shows the text without JavaScript.
- **Added (cPanel hosting):** `docs/DEPLOYMENT_CPANEL.md`; `.github/workflows/package.yml` (tests, then a ready-to-upload release with vendor + built assets); `deploy/cpanel/setup.sh` (finds PHP 8.3, checks extensions, creates folders and `.env`, links `public_html` to the app — the old folder is renamed, never deleted) and `deploy/cpanel/update.sh` (runs the release's own `deploy.sh` with `PHP_BIN` and no root-only reloads). `deploy.sh`/`rollback.sh` accept `PHP_BIN` and `RELOAD_SERVICES=0`; `backup.sh` handles MySQL/MariaDB (mysqldump) as well as PostgreSQL. `public/.htaccess` now blocks hidden files and scripts in uploads and sets browser caching/compression on Apache. The `Deploy` workflow can target cPanel over SSH via `PHP_BIN`/`RELOAD_SERVICES` variables.
- **Verified:** the full suite passes on MariaDB 10.11 (now a second CI job). Rehearsed on Apache (`SymLinksIfOwnerMatch`) + PHP-FPM as the hosting user + MariaDB: setup, first deploy with seeding, readiness gate, pages, blocked paths, caching, admin login, contact form → cron queue worker, private uploads, update, rollback, MySQL backup.
- **Added (cPanel without Terminal):** `deploy/cpanel/cron.sh` — one cron job (every minute) runs the set-up, installs any `*.tar.gz` placed in `~/megainspire/incoming/` (ignores files still uploading or named `.part`; first deploy seeds; `public_html` is switched only after the first successful deploy), applies `.env` edits (refreshes the settings cache), rolls back when a `ROLLBACK` file appears, runs the queue and scheduler, and makes a daily backup; progress in `incoming/STATUS.txt`. `Package release` can upload over FTPS (`upload_to_cpanel`, approval-gated). Guide rewritten with the no-Terminal route first. Rehearsed through files + cron only, including a broken upload, a deploy blocked by the readiness check (insecure cookies) and rollback.
- **Note:** after a release switch, PHP may serve the previous version for up to its `realpath_cache_ttl` (cPanel default 120 s); old releases are kept, so this is never an error.
- **Content (client):** SSM registration number 201503331299 (002491691-K) is the `company.registration_no` default (footer "© … Mega Inspire Enterprise (…)" and Organization structured data `identifier`). Existing databases: set it in InspireONE → Settings → Company Profile.
- **Fixed (live site, cPanel):** About Us / Event Consultancy returned 500 on the host while every page works locally and on MariaDB in production mode. The pages differ only in rendering sanitised rich text, whose dependencies need `dom`, `mbstring` and `filter`; `filter` was not checked by `setup.sh`. `RichText::sanitize()` now reports the error and falls back to a strict built-in cleaner (allowed formatting tags, no attributes) so pages always render; `setup.sh` checks `filter` and `libxml`; `cron.sh` copies the latest errors to `incoming/last-errors.txt`. Root cause on the host still to be confirmed from that file.
- **Added (support):** the 500 error page shows the technical reason (exception, message, file:line) to a signed-in Super Admin only, so errors on hosting without log access can be read from the browser (`ErrorDiagnosticTest`).
- **Decision (expenses):** personal expenses are private even from Super Admins and stay out of the audit log; an expense moved between personal and a company logs only the move. Database administrators can still read them: they are not encrypted.
- **Decision (client request, expenses):** the tracker is for the owner only, so no role except Super Admin has it. A Super Admin can let another role in under Settings → Roles; company managers/members then decide what those people see. Audit log entries about companies and their expenses are shown to Super Admins only.
- **Decision (expenses):** the tracker lives inside InspireONE, so it needs a staff login. Categories are a fixed list in code (`ExpenseCategory`).
- **Security (2027-01-02):** updated every dependency with a published advisory, within the existing version ranges and for PHP 8.3; most important: Livewire 4.4.11 → 4.4.14 (critical remote code execution, GHSA-cj62-77f8-5j8p), Laravel 13.50, Symfony 7.4.28. `composer audit` and the CI npm audit are clean; the full suite passes on PostgreSQL and MariaDB. Only the lock files changed, so the update can also go live without the expense tracker.
- **Added (security):** two-step login with an authenticator app and recovery codes (Filament's own, no outside service). Compulsory for Super Admins through `RequireTwoStepLogin`, also on `admin/files/*`; optional for other staff. Reset by another Super Admin (`ResetTwoStepLogin`), with `inspireone:reset-two-step`, or with a `RESET-TWO-STEP` file on cPanel. Switching it on or off is audited; `App\Filament\Auth\Login` clears a wrong code (`tests/Feature/Auth/TwoStepLoginTest.php`).
- **Fixed (live site, cPanel):** `/sitemap.xml` returned 500 where PHP's `short_open_tag` is on, because `<?xml` in the Blade view was read as PHP. The controller now adds that line; a test keeps `<?` out of the views.
- **Known gap (expenses):** MYR only; no offline entry, budgets or income. Bills are shared by two companies at most, in equal halves. Reminders go by email and the bell only (no WhatsApp, SMS or phone alerts).

## Security check and InspireONE logo (2 January 2027)
- [x] Ten-point check of the code and the live site: dependencies, https and headers, uploads, bots, login limit, cookies, password storage, input, queries, keys
- [x] Login: at most 10 wrong passwords per account in 15 minutes from any address (`AccountLoginLimit`); addresses that signed in to the account in the last 60 days are exempt, so nobody can lock the owner out
- [x] One password rule (12+ characters, upper and lower case, numbers) for the user form, profile and "forgot password"
- [x] Content-Security-Policy in InspireONE: only this site's own files, connections and form targets
- [x] `postcss-selector-parser` (build tool) updated through an npm override; remove the override when `@tailwindcss/typography` no longer pins the old version
- [x] InspireONE logo (the Mi mark with the name, the owner's choice of seven ideas): login page, menu, browser tab and phone home-screen icon
- [ ] Owner's decision: make the GitHub repository private (it is public; no secrets in it)

## Updates without cPanel (2 January 2027)
- [x] The server fetches new versions from GitHub Releases by itself (`deploy/cpanel/fetch.sh`, called by the existing cron job): checksum, each version once, off with a `NO-AUTO-UPDATE` file; uploads by hand still work
- [x] Package release: *go_live* publishes the version (main only); it replaces the FTP upload, which the hosting server refused (login failed from two networks)
- [x] One last upload by hand, then a real test: the live server fetched and installed release `3d773a0` by itself (2 January 2027)
- [x] Owner removed the unused FTP accounts `deploy` and `updates`; the three `CPANEL_FTP_*` GitHub secrets are removed

## Automatic sign-out (2 January 2027)
- [x] Staff are signed out after 5 minutes without activity (server and screen), with a one-minute warning; background notification checks do not count
- [x] "Remember me" removed and remembered devices forgotten (migration)
