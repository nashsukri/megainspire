# Mega Inspire — Corporate Website & InspireONE Platform

Corporate website for **Mega Inspire Enterprise** (*Your Integrated Event Solutions Partner*) and the foundation of
**InspireONE**, its business management platform.

| | |
|---|---|
| Public website | Laravel 13 · Inertia 3 · Vue 3.5 · Tailwind CSS 4 |
| Admin (`/admin`) | Filament 5 panel branded **InspireONE** |
| Database | PostgreSQL 16 |
| RBAC | spatie/laravel-permission 8 |
| Architecture | Modular monolith (`app/Modules/*`) — see [PROJECT_PLAN.md](PROJECT_PLAN.md) |

Project documents: [PROJECT_PLAN.md](PROJECT_PLAN.md) · [REQUIREMENTS.md](REQUIREMENTS.md) ·
[DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) · [TASKS.md](TASKS.md) · [ROADMAP.md](ROADMAP.md)

---

## Requirements

- PHP 8.3+ with `pdo_pgsql`, `intl`, `mbstring`, `gd`, `zip`, `fileinfo` (`bcmath` recommended)
- Composer 2
- Node.js 20+ and npm
- PostgreSQL 14+ (16 recommended)

## Local installation

```bash
git clone <repository-url> megainspire && cd megainspire
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create a PostgreSQL role and database, then set `DB_*` in `.env`:

```sql
CREATE ROLE megainspire WITH LOGIN PASSWORD 'choose-a-password';
CREATE DATABASE megainspire OWNER megainspire;
```

Set the first administrator in `.env` (no default password exists):

```dotenv
INSPIREONE_ADMIN_EMAIL=you@example.com
INSPIREONE_ADMIN_PASSWORD=a-long-unique-password
SEED_DEMO_DATA=true   # optional: demo events/portfolio for previewing; never in production
```

```bash
php artisan migrate --seed
php artisan storage:link
npm run build          # or `npm run dev` while developing
php artisan serve
```

- Website: http://localhost:8000
- InspireONE: http://localhost:8000/admin

`composer run dev` starts the server, queue worker, log viewer and Vite together.

### Seed data

| Seeder | Content | Environments |
|---|---|---|
| `RolesAndPermissionsSeeder` | 9 roles, Phase 1 permission matrix | all |
| `SuperAdminSeeder` | first Super Admin from `INSPIREONE_ADMIN_*` | all |
| `SettingsSeeder` | company facts from the brief; contact fields left **empty** | all |
| `BusinessDivisionSeeder` | Events, Entertainment, Education, Digital Event Solutions + services | all |
| `PartnerCategorySeeder` | 14 partner categories | all |
| `CmsPageSeeder` | About, Event Consultancy, **draft** Privacy Policy & Terms | all |
| `HomepageSectionSeeder` | homepage copy (EN + BM) | all |
| `DemoDataSeeder` | **DEMONSTRATION ONLY**: 3 "Demo:" events, 3 "Demo:" portfolio projects, placeholder contact details | only when `SEED_DEMO_DATA=true` and not production |

All seeders are idempotent and never overwrite content edited in InspireONE.

## Testing

Tests run against a separate PostgreSQL database (`megainspire_test`, configured in `phpunit.xml`):

```sql
CREATE DATABASE megainspire_test OWNER megainspire;
```

```bash
php artisan test         # PHP feature/unit tests (PostgreSQL)
npm test                 # JavaScript unit tests (node:test)
vendor/bin/pint --test   # PHP code style
npm run lint             # ESLint (JavaScript + Vue rules)
npm run format:check     # Prettier (`npm run format` fixes; also sorts Tailwind classes)
```

**Audits** (need the site running, e.g. `php artisan serve`; `AUDIT_BASE_URL` changes the host, extra arguments
limit the paths, e.g. `npm run audit:a11y -- /contact-us`):

```bash
npm run audit:a11y        # axe-core WCAG 2.1 A/AA on every public page, EN + BM, desktop + mobile
npm run audit:lighthouse  # Lighthouse performance/accessibility/best practices/SEO; HTML reports in storage/app/lighthouse/
```

Both use Playwright's Chromium (`CHROME_PATH` overrides the browser for Lighthouse). Outside production, robots.txt
blocks crawling by design, so Lighthouse's crawlability check is skipped there.

**CI:** `.github/workflows/ci.yml` runs on every push and pull request: PostgreSQL 16 service, Pint, ESLint, Prettier, `npm test`,
`npm run build`, `php artisan test`, then `composer audit` and `npm audit`. Dependabot proposes weekly updates for
Composer, npm and GitHub Actions.

**Go-live readiness:** `php artisan inspireone:check` reports blocking settings (debug mode, http URL, log mailer,
demo data, missing Super Admin…) and exits non-zero until they are fixed. See `docs/GO_LIVE_CHECKLIST.md`.

## Documentation

| File | For |
|---|---|
| `docs/ADMIN_GUIDE.md` | Staff using InspireONE day to day |
| `docs/BRAND.md` | Brand guideline mapped to colours, fonts, logo files and components (logo build scripts in `scripts/brand/`) |
| `docs/GO_LIVE_CHECKLIST.md` | Launch checklist, backups, pending client inputs, BCL Phase 2 prerequisites |
| `PROJECT_PLAN.md`, `REQUIREMENTS.md`, `DATABASE_SCHEMA.md` | Scope and design |
| `TASKS.md` | Progress per step and the decisions/open-issues log |

## Project structure

```
app/Modules/            Business modules (Core, Identity, Catalogue, Cms, Crm, Partners, Portfolio, Events, Integrations/Bcl)
app/Http/Controllers/   Thin public controllers (Inertia)
app/Filament/           InspireONE admin resources/pages/widgets
app/Policies/           Backend authorisation (permission-based)
resources/js/Pages      Inertia pages · Components/{ui,layout,home} · Layouts
lang/ms.json            Bahasa Melayu UI strings
database/               Migrations, factories, seeders
```

## Roles & access

Roles: Super Admin, Management, Administrator, Sales & CRM Officer, Event Consultant, Project Coordinator,
Finance Officer, Customer, Partner. The permission matrix is in
`app/Modules/Identity/Support/PermissionCatalogue.php`. Customer and Partner roles cannot access `/admin`
(reserved for future portals). Event Consultants and Project Coordinators only see inquiries assigned to them.

Roles are fixed in Phase 1; a Super Admin can adjust each role's permissions under *Settings → Roles*
(changes are audited). Administrators manage staff accounts under *Settings → Users & Roles* but cannot grant
or edit Super Admin.

## Using InspireONE

| Sidebar group | What staff do there |
|---|---|
| Website Management | Edit pages (About, Consultancy, Privacy, Terms keep fixed URLs; new pages publish at `/pages/{slug}`), homepage sections, hero banners, services, divisions, portfolio, Media Centre posts (public at `/media-centre`) and consented testimonials. Every content record has an optional *Bahasa Melayu* section; empty fields fall back to English. |
| Customer Management | Work inquiries: assign (*Lead Assignment*), change status (reasons required for Lost/Cancelled), log calls/emails/meetings and schedule follow-ups (*Follow-up Records*), see the pipeline (*Inquiry Status*); customer and organisation records; Contact Us messages. |
| Partner Management | Review applications (verify, approve, reject, suspend), list approved partners publicly (only with consent), manage categories, download confidential documents (audited). |
| Event Management | Create events (an internal ID `MI-EVT-…` is assigned), set registration status and BCL links. |
| Settings | Company profile, contact details, social links, branding (PNG/WebP logos), email notifications, BCL configuration, users, roles, audit logs, and shortcuts to the Privacy Policy and Terms pages. |

## Brand

Follows the Mega Inspire Brand Identity Guideline v1.0 — see `docs/BRAND.md` for colours, type, logo files and
usage rules in code.

## Languages, SEO and images

- English pages live at `/…`, Bahasa Melayu at `/ms/…` (e.g. `/ms/portfolio`). Every indexable page declares
  `hreflang` alternates; `/sitemap.xml` lists both languages. Leave a Bahasa Melayu field empty in InspireONE to
  show the English text.
- `/robots.txt` blocks all crawling unless `APP_ENV=production`.
- Public pages send a strict Content-Security-Policy (no third-party hosts). If public images are served from
  another host, set `filesystems.disks.public.url` and that host is allowed for images automatically.
- Uploaded website images get WebP copies at 480/960/1600 px in a `variants/` folder next to the original.

## BCL.my integration (Phase 1)

URL-based only. Events store a BCL URL (validated: `https` on an allowed BCL host); *Register Now* opens it
externally. Each event can also hold one link per type (registration, ticket, payment, consultation, participant
access, certificate) under *Event Management → BCL Registration Links*. Site-wide BCL links (consultation
booking, participant access, certificates, registration) are in *Settings → BCL Configuration*, where extra
allowed BCL hosts can be added.
`App\Modules\Integrations\Bcl\Contracts\BclClient` is the seam for a future API client — **no BCL endpoints,
authentication or webhook payloads are assumed**; implement only from official documentation.

---

## Production deployment (Linux cloud server)

Reference stack: Ubuntu 24.04 · Nginx · PHP 8.3-FPM · PostgreSQL 16 · Supervisor · TLS (Let's Encrypt).

1. **Server packages**
   ```bash
   sudo apt install nginx postgresql php8.3-fpm php8.3-{pgsql,intl,mbstring,gd,zip,xml,curl,bcmath} composer supervisor
   ```
   Install Node 20+ for building assets (or build in CI and upload `public/build`).

2. **Code & dependencies**
   ```bash
   cd /var/www/megainspire
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build          # `npm run build:ssr` if using SSR
   ```

3. **Environment** — `.env` with `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://megainspire.com.my`,
   `SESSION_SECURE_COOKIE=true`, real `DB_*`, `MAIL_*`, `INSPIREONE_ADMIN_*` (remove the password after first seed),
   `SEED_DEMO_DATA=false`, and `TRUSTED_PROXIES` if behind a load balancer. Never commit `.env`.

4. **Database & caches**
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan storage:link
   php artisan optimize && php artisan filament:optimize
   php artisan images:variants   # once, to create WebP sizes for images uploaded before this release
   php artisan inspireone:check  # read-only go-live readiness report
   ```

5. **Permissions** — `storage/` and `bootstrap/cache/` writable by `www-data`; `storage/app/private` must **not**
   be web-accessible (only `storage/app/public` is linked).

6. **Nginx** — document root `/var/www/megainspire/public`, standard Laravel `try_files $uri $uri/ /index.php?$query_string;`,
   `client_max_body_size 30M;` (10 MB per file; a partner application may carry up to 25 MB). Set PHP `upload_max_filesize = 10M`, `post_max_size = 30M`, `max_file_uploads = 20`, HTTPS redirect.

7. **Supervisor** — queue worker (emails are queued):
   ```ini
   [program:megainspire-queue]
   command=php /var/www/megainspire/artisan queue:work --sleep=3 --tries=3 --max-time=3600
   user=www-data
   autostart=true
   autorestart=true
   ```
   Optional SSR: `command=php /var/www/megainspire/artisan inertia:start-ssr` with `INERTIA_SSR_ENABLED=true`.

8. **Scheduler** — cron: `* * * * * cd /var/www/megainspire && php artisan schedule:run >> /dev/null 2>&1`

9. **Backups** — daily `pg_dump` plus `storage/app` (contains private documents), stored encrypted off-server.

**Redeploy:** `git pull && composer install --no-dev -o && npm ci && npm run build && php artisan migrate --force && php artisan optimize && php artisan queue:restart`.

## Security & PDPA notes

CSRF on all forms, bcrypt hashing, policies on every admin action, rate-limited public forms, private storage for
documents, consent records with policy version/IP/time, audit log of data changes and logins, security headers,
no secrets in the frontend or the settings table. Privacy Policy and Terms are **drafts requiring legal review**.
