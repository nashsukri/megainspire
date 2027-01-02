# Mega Inspire Enterprise — Project Plan

**Product:** Corporate website + InspireONE business platform (Phase 1 foundation)
**Domain:** https://megainspire.com.my · **Locale:** en (primary), ms (secondary) · **Currency:** MYR · **TZ:** Asia/Kuala_Lumpur

---

## 1. Repository inspection (start of project)

| Item | Finding |
|---|---|
| Existing repository | None. Working directory was empty, not a Git repository. Project created from scratch. |
| Runtime | PHP 8.3.6 (pdo_pgsql, intl, gd, mbstring, zip, exif), Node 22, Composer 2 |
| Database | PostgreSQL 16 available locally |
| Missing PHP ext. | `bcmath` (not required for Phase 1; recommended on production for money maths in later phases) |

## 2. Selected stack (stable, mutually compatible versions)

| Layer | Package | Version |
|---|---|---|
| Framework | laravel/framework | 13.x |
| Admin panel | filament/filament (Livewire 4) | 5.12.x |
| SPA bridge | inertiajs/inertia-laravel / @inertiajs/vue3 | 3.x / 3.x |
| Frontend | vue | 3.5 |
| Styling | tailwindcss (+ @tailwindcss/vite, typography) | 4.x |
| RBAC | spatie/laravel-permission | 8.x |
| Database | PostgreSQL | 16 (SQLite in-memory for the automated test suite) |
| Build | Vite | 8.x |

## 3. Architecture

### 3.1 Modular monolith

One deployable Laravel application, with business capabilities split into modules under `app/Modules/<Module>`.
Each module owns its models, actions/services, enums, policies and (where relevant) HTTP controllers.
Framework-wide concerns (Filament panel, Inertia middleware, base controllers) stay in the default Laravel locations.

```
app/
  Modules/
    Core/          settings, audit log, reference numbers, consent, documents, SEO
    Identity/      users, roles, permissions (RBAC catalogue)
    Cms/           pages, translations, homepage sections, banners, media posts, testimonials
    Catalogue/     business divisions, service categories, services
    Crm/           customers, organisations, inquiries, activities, status history, contact messages
    Partners/      partner categories, partners, services, documents, status history
    Portfolio/     portfolio projects + images
    Events/        events, BCL event mappings
    Expenses/      personal and company expenses, monthly commitments, companies and their members, repayments, CSV
    Integrations/
      Bcl/         BCL.my URL builder (Phase 1) + contracts for future API/webhook client
  Filament/        InspireONE admin panel (resources, pages, widgets) — presentation layer only
  Http/            public website controllers (thin) + Inertia middleware
resources/js/
  Pages/           Inertia pages (Public/…)
  Components/      reusable design-system components (ui/, sections/, layout/)
  Layouts/         PublicLayout
```

Rules:
- Controllers and Filament resources call module **actions/services**; business rules (reference numbers, status transitions, consent capture) live inside modules, not in controllers.
- Cross-module access goes through models/relations or explicit service classes; no module reaches into another module's internals.
- Future modules (Procurement, Quotation, Projects, Billing, Portals, BI) get their own `app/Modules/<Name>` folder and Filament navigation group.

### 3.2 Request flow

- **Public site:** Laravel route → thin controller → module query/service → `Inertia::render('Public/…', props)`.
  The root Blade template renders SEO meta (title, description, canonical, Open Graph, JSON-LD) **server-side**, so crawlers see metadata without JavaScript. Optional Inertia SSR bundle is configured for full HTML pre-rendering.
- **Admin (`/admin`):** Filament 5 panel branded *InspireONE*, using Laravel session auth (`web` guard), protected by `canAccessPanel()` + policies backed by spatie permissions.
- **REST API (`/api/v1`)**: read-only endpoints for published content (Phase 1), versioned for future portals and integrations.

### 3.3 BCL.my integration

Phase 1 is **URL-based only**. Each event stores an external BCL URL; the platform builds/validates links (registration, tickets, payment, consultation booking, participant access, certificates) through `BclLinkService`.
A `BclClient` contract and `NullBclClient` implementation are defined so a real API/webhook client can be dropped in later **once official documentation and credentials are provided**. No endpoints, auth schemes or payloads are invented.

### 3.4 Security & PDPA

- Laravel session auth, bcrypt/argon hashing, CSRF on all web forms, policies on every admin resource (backend enforced).
- Rate limiting on public forms, honeypot + time-trap spam protection, server-side validation (Form Requests).
- Uploads: MIME/extension whitelist, size limits, random filenames, stored on the **private** `local` disk; served only through authorised controller downloads.
- Consent records (purpose, policy version, IP, user agent, timestamp) stored for every form submission (PDPA notice & choice principle).
- Audit log for admin create/update/delete and status changes.
- Secrets only in `.env` (never committed); `.env.example` documents keys without values.

## 4. Delivery phases

See `TASKS.md` for the live checklist. Phase 1 is delivered in 12 steps:

1. Project foundation & database
2. Authentication & RBAC
3. Design system & reusable components
4. Public layout & homepage
5. About Us & service pages
6. Customer inquiry system
7. Partner registration system
8. Portfolio & event listing
9. BCL external link integration
10. InspireONE admin dashboard
11. SEO, security & performance
12. Testing & documentation

Phase 2+ (not in scope unless instructed): CRM pipeline, vendor management, RFQ & procurement, quotation comparison, customer quotation, markup & commission, project costing, event project management, billing & settlement, vendor work orders, customer portal, partner portal, BCL API integration, BI dashboard.

## 5. Missing inputs, credentials & external services

| Needed | Used for | Status |
|---|---|---|
| Company registration no. (SSM), address, phone, WhatsApp, email | Footer, contact page, structured data | **Required from client** — placeholders configurable in admin |
| Real photography & logo files (SVG/PNG) | Hero, cards, OG image, favicon | **Required** — neutral placeholders used |
| Portfolio projects, testimonials, client logos | Portfolio, social proof | **Required** — none invented; sections hide when empty |
| Social media URLs | Footer | Required |
| SMTP / transactional email provider credentials | Inquiry & partner emails | Required for production (`MAIL_*`) |
| BCL.my event URLs | Register Now buttons | Required per event |
| BCL.my API documentation & credentials | Future live integration | Not available — integration stubbed by contract only |
| Privacy Policy & Terms text reviewed by legal counsel (PDPA 2010) | Legal pages | Draft placeholders provided; **must be reviewed** |
| Bahasa Melayu translations | Secondary language | Interface strings translated; CMS content translations to be supplied |
| Production server, domain DNS, TLS, PostgreSQL instance, backups | Deployment | Required |
| Captcha provider (optional, e.g. Cloudflare Turnstile) | Additional spam protection | Optional — honeypot + rate limit used in Phase 1 |
