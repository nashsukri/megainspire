# Development Roadmap — InspireONE

## Phase 1 — Corporate website & platform foundation (current)
Steps 1–12 in [TASKS.md](TASKS.md): database, RBAC, design system, homepage, service pages, inquiry system,
partner registration, portfolio & events, BCL URL integration, InspireONE admin, SEO/security, tests & docs.

**Phase 1 follow-ups identified so far**
- Locale-prefixed URLs (`/ms/...`) with `hreflang` so Bahasa Melayu pages are indexable (currently session-based).
- Image pipeline (resizing + WebP + `srcset`) once real photography is supplied.
- Optional CAPTCHA (e.g. Cloudflare Turnstile) if spam exceeds honeypot + rate-limit protection.
- Native-speaker review of Bahasa Melayu copy; legal review of Privacy Policy & Terms.

## Phase 2 — CRM & consultancy
- CRM pipeline board, lead scoring, follow-up reminders (scheduler + notifications)
- Event consultancy workspace: requirements brief, meeting notes, consultation outcomes
- Customer portal (Customer role): proposals, quotations, documents, event status

## Phase 3 — Vendor management & procurement
- Vendor/partner performance ratings, compliance documents with expiry tracking
- RFQ & procurement: issue RFQs to partner categories, collect responses
- Vendor quotation comparison matrix
- Partner portal (Partner role): profile, documents, RFQ responses, work orders

## Phase 4 — Commercial & delivery
- Customer quotation builder (MYR, SST handling), markup & commission rules
- Project costing (budget vs actual), event project management (tasks, run-sheets, crew schedules)
- Vendor work orders, billing & settlement (invoices, receipts, vendor payables)

## Phase 5 — Integration & intelligence
- BCL.my API & webhook integration (only after official documentation and credentials are provided):
  event sync, registration counts, attendance and certificate status
- Business intelligence dashboard: pipeline, conversion, revenue, margin, partner utilisation

Each phase adds a module under `app/Modules/<Module>` and a Filament navigation group, reusing the
Core (audit, settings, references, consent, documents) and Identity (roles/permissions) modules.
