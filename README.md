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

## Editor setup (Visual Studio Code)

The repository carries a ready-made VS Code set-up (`.vscode/`) and a Dev Container (`.devcontainer/`).

**Option 1 — Dev Container (nothing to install but Docker).** Install Docker Desktop and the *Dev Containers*
extension, open the folder, then run **"Dev Containers: Reopen in Container"**. VS Code builds PHP 8.3 (with
Xdebug and the required extensions), Node 22 and PostgreSQL 16 (with the `megainspire_test` database),
installs every extension below and runs `.devcontainer/post-create.sh`: `.env`, Composer and npm packages,
migrations with seed data (labelled demo content), the storage link and an asset build. Then run
`composer run dev` and open http://localhost:8000 (admin: the `INSPIREONE_ADMIN_*` values in `.env`).

**Option 2 — your own PHP/Node/PostgreSQL** (see *Requirements*). Open the folder and accept
**"Install recommended extensions"** (or run `Extensions: Show Recommended Extensions`).

| Area | Extensions |
|---|---|
| Laravel & PHP | Laravel (official), PHP Intelephense, Laravel Pint (format on save), PHP Debug (Xdebug), PHPUnit Test Explorer |
| Vue & front end | Vue - Official, Tailwind CSS IntelliSense (reads `resources/css/app.css`), ESLint, Prettier, axe Accessibility Linter |
| Data & ops | PostgreSQL, DotENV, EditorConfig, YAML, GitHub Actions, ShellCheck, NGINX Configuration, Dev Containers |
| Comfort | Error Lens, markdownlint |

What the workspace settings do: format on save with the same tools as CI (Pint for PHP, Prettier for
JS/Vue/CSS/JSON; Blade, Markdown and YAML are left alone), ESLint fixes on save, Tailwind completion for
Tailwind 4, Vetur disabled in favour of Vue - Official, and build output/vendor files hidden from search.

- **Tasks** (Terminal → Run Task): dev server, PHP/JS tests (all or current file), lint, format, all CI
  checks, build, accessibility and Lighthouse audits, `inspireone:check`, ShellCheck, and a fresh local
  database (wipes local data).
- **Debugging** (Run and Debug): *Listen for Xdebug* (site, artisan and tests; port 9003 — in the Dev
  Container Xdebug is already configured), *Debug PHPUnit: current file*, and *Chrome* for the Vue code.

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
app/Modules/            Business modules (Core, Identity, Catalogue, Cms, Crm, Partners, Portfolio, Events, Expenses, Integrations/Bcl)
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
| Expenses | Super Admins only, unless they grant it to another role. Record personal and company expenses with receipts from a phone, see totals by category and company, track what companies owe people (*To be paid back*), download CSV; *Monthly Commitments* tracks bills that return every month per company (paid, due, overdue); *Companies* sets up companies and their managers/members. Personal expenses are visible to their owner only. |
| Settings | Company profile, contact details, social links, branding (PNG/WebP logos), email notifications, BCL configuration, users, roles, audit logs, and shortcuts to the Privacy Policy and Terms pages. |

## Brand

Follows the Mega Inspire Brand Identity Guideline v1.0 — see `docs/BRAND.md` for colours, type, logo files and
usage rules in code.

## Languages, SEO and images

- English pages live at `/…`, Bahasa Melayu at `/ms/…` (e.g. `/ms/portfolio`). Every indexable page declares
  `hreflang` alternates; `/sitemap.xml` lists both languages. Leave a Bahasa Melayu field empty in InspireONE to
  show the English text.
- `/robots.txt` blocks all crawling unless `APP_ENV=production`.
- Every page sends a Content-Security-Policy without third-party hosts; InspireONE's also allows inline scripts, which
  Filament needs. If public images are served from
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

Stack: Ubuntu 24.04 · Nginx · PHP 8.3-FPM · PostgreSQL 16 · Supervisor (queue worker) · cron · Let's Encrypt.
The complete, rehearsed deployment kit is in `deploy/`; the step-by-step runbook is **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.

1. `deploy/scripts/provision.sh` — one-time server setup (packages, `deploy` user, database, PHP-FPM pool,
   Nginx, queue worker, scheduler, daily backups, firewall). Safe to re-run.
2. `deploy/scripts/enable-https.sh` — Let's Encrypt certificate, HTTPS site, www → apex redirect, auto-renewal.
3. Deploy with **GitHub Actions → Deploy** (manual, needs approval in the `production` environment; runs the
   tests, builds, uploads, deploys, smoke-tests) or by hand with `deploy/scripts/deploy.sh --archive …`.
   Releases are zero-downtime (`releases/<timestamp>` + atomic `current` symlink); the database is backed up
   before pending migrations, and `php artisan inspireone:check` must pass before a release goes live.
4. `deploy/scripts/rollback.sh` returns to the previous release; `deploy/scripts/backup.sh` runs daily.

Production `.env` template: `deploy/env.production.example` (never commit real values).

**cPanel / shared hosting:** see **[docs/DEPLOYMENT_CPANEL.md](docs/DEPLOYMENT_CPANEL.md)**. GitHub Actions
**Package release** builds a ready-to-upload archive (no Node.js or Composer needed on the host);
`deploy/cpanel/setup.sh` prepares the account once and `deploy/cpanel/update.sh` installs each release with
the same zero-downtime steps. Run **Package release** with *go_live* ticked and the server fetches and installs the
version by itself (`deploy/cpanel/fetch.sh`). Works with MySQL/MariaDB (tested in CI) as well as PostgreSQL.

## Security & PDPA notes

CSRF on all forms, bcrypt hashing, policies on every admin action, rate-limited public forms, private storage for
documents, consent records with policy version/IP/time, audit log of data changes and logins, security headers,
no secrets in the frontend or the settings table. Privacy Policy and Terms are **drafts requiring legal review**.
