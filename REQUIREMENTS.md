# Requirements — Mega Inspire Enterprise (Phase 1)

IDs are referenced from `TASKS.md` and tests.

## Business context
- **BR-1** Mega Inspire is an *asset-light* consultancy & management agency acting as intermediary between clients and service providers. Copy must never claim the company owns all equipment or employs all providers.
- **BR-2** Three pillars (3E): Events, Entertainment, Education. Digital Event Solutions is a cross-cutting supporting service.
- **BR-3** Philosophy: Consult. Connect. Coordinate. Tagline: *Your Integrated Event Solutions Partner*.
- **BR-4** No invented projects, testimonials, client logos, awards or credentials. Seed data that resembles content is flagged as demonstration data and unpublished by default where it could be mistaken for real claims.

## Functional — public website
- **FR-W1** Navigation: Home, About Us, Our Solutions (Events, Entertainment, Education, Digital Event Solutions), Event Consultancy, Our Portfolio, Upcoming Events, Partner Network, Contact Us. CTAs: *Get a Proposal* (primary), *Become a Partner* (secondary). Client Login, WhatsApp contact, language switcher (EN/BM).
- **FR-W2** Homepage sections 1–11 as specified (Hero, About, Core Business, Digital Event Solutions, How We Work, Featured Projects, Upcoming Events, Partner Network, Why Choose, Final CTA, Footer).
- **FR-W3** Homepage section text editable via admin (`homepage_sections`); sections can be toggled and reordered.
- **FR-W4** Featured projects: only published projects with content are shown; section hidden when none.
- **FR-W5** Upcoming events: published, future-dated events; *Register Now* links to the configured BCL URL (opens externally, `rel="noopener"`); hidden when the event has no URL or registration is closed.
- **FR-W6** Footer & contact info come from settings managed in admin.
- **FR-W7** Service pages per division (data-driven from `business_divisions` / `services`).
- **FR-W8** CMS pages (About, Event Consultancy, Privacy Policy, Terms) rendered from `cms_pages` with translations.

## Functional — inquiry system (Step 6)
- **FR-I1** Public form without registration; fields per brief incl. file attachment and privacy consent.
- **FR-I2** Division: Events / Entertainment / Education; Digital Event Solutions selectable as a service in any division.
- **FR-I3** On submit: validate → atomic reference `MI-LD-YYYY-00001` → save → confirmation email to customer → admin notification → confirmation page.
- **FR-I4** Statuses: New, Assigned, Contacted, Qualified, Consultation, Proposal Preparation, Quotation Sent, Confirmed, Lost, Cancelled. Every change recorded in `inquiry_status_history`.
- **FR-I5** Spam protection (honeypot + minimum fill time), rate limiting, secure private uploads.

## Functional — partner registration (Step 7)
- **FR-P1** Public *Become a Partner* form, individual or company, fields per brief, multiple categories, coverage areas (Malaysian states), uploads (profile, portfolio, rate card, supporting docs), consent.
- **FR-P2** Reference `MI-PTN-YYYY-00001`, atomic.
- **FR-P3** Statuses: Pending Review, Under Verification, Approved, Rejected, Suspended; history kept; admin review/approve/reject/suspend.
- **FR-P4** Partner data is never public unless Approved **and** `public_listing_consent` is true.

## Functional — BCL.my (Step 9)
- **FR-B1** URL-based integration only: registration, ticket purchase, payment links, consultation booking, participant access, certificate access.
- **FR-B2** Event record fields: internal ID, name, description, date, venue, organiser, banner, ticket price display, BCL URL, registration status, publication status.
- **FR-B3** No re-implementation of BCL ticketing, payments, QR attendance, affiliates or certificates.
- **FR-B4** Integration contract prepared for future API/webhooks; no invented endpoints.

## Functional — InspireONE admin (Step 10)
- **FR-A1** `/admin`, branded InspireONE, navigation groups: Dashboard, Website Management, Customer Management, Partner Management, Event Management, Expenses, Settings (per brief; Expenses added Jan 2027).
- **FR-A2** Dashboard widgets: business overview, new inquiries, pending partner applications, upcoming events, recent activities.
- **FR-A2a** Phones: bottom bar with the main places, *Add* and the menu; lists as cards without sideways scrolling; Save always in reach on forms; one-tap call, WhatsApp and email; everything follows the user's role.
- **FR-A3** Settings: company profile, contact, social, branding, email configuration (non-secret display), BCL configuration (URLs), users & roles, audit logs, privacy, terms.

## Functional — expense tracker (client request, Jan 2027)
- **FR-E0** For the owner's own use: only Super Admins have it unless they give another role access.
- **FR-E1** Record personal expenses and expenses of one's companies, from a phone: amount, date, personal/company, category, paid to, payment method, receipt photo or PDF, notes. MYR only.
- **FR-E2** Any number of companies. Managers see every expense of their company; members see only their own entries.
- **FR-E3** Personal expenses are visible to their owner only, Super Admins included, and are not written to the audit log.
- **FR-E4** Company expenses paid with somebody's own money are tracked until a manager marks them as paid back; after that they are locked.
- **FR-E5** Totals by period, category and company; CSV export of the filtered list.

- **FR-E6** Monthly commitments (rent, electricity, telephone, loans …) per company and personal: usual amount, due day, start/end. Each month shows paid, due or overdue; paying one records an expense with the real amount and receipt. Company commitments are for the company's managers only.
- **FR-E7** Instalments (such as SPayLater) have a number of payments and stop after the last one. Two companies can share a commitment: half each every month (one expense per company) or taking turns month by month. A commitment can be marked as paid with one's own money, so that each payment is owed back.
- **FR-E8** Bill reminders by email and under the bell: 7, 3 or 1 days before (default 3) or from the due day, on the due day, the day after, then Mondays until paid. At most one a day per person, covering only bills that person may see; each person chooses or switches them off. Subjects and alerts show counts only.
- **FR-E9** Bills return every month, 3 months, 6 months or year, counted from the first payment. They show, count and can be paid only in their own months; *Coming up* lists the next date of those that are not monthly. Half-yearly and yearly bills get an extra reminder 30 days before.
- **FR-E10** Each person keeps their own list of cards, accounts and wallets ("Debit Card - CIMB", "E-Wallet - TnG") to choose under *Paid with*. One that is no longer used can be switched off; old expenses keep its name. Names only: card and account numbers are refused.

## Roles (RBAC)
- **FR-R1** Roles: Super Admin, Management, Administrator, Sales & CRM Officer, Event Consultant, Project Coordinator, Finance Officer, Customer, Partner.
- **FR-R2** Only Phase 1 operational permissions. Customer and Partner roles exist without admin access (future portals).
- **FR-R3** Permissions enforced server-side via policies/gates; record-level rule: Sales/Consultants without `inquiries.view_any` only see inquiries assigned to them.

## Non-functional
- **NFR-1** Responsive, mobile-first, WCAG 2.1 AA colour contrast, keyboard-accessible navigation, reduced-motion support.
- **NFR-2** SEO: slugs, dynamic titles, meta description, OG, canonical, sitemap.xml, robots.txt, Organisation + Event JSON-LD.
- **NFR-3** Performance: lazy-loaded images, responsive sizes, code-split pages, cached settings.
- **NFR-4** Security per brief §16; PDPA-aware (consent records, purpose limitation, retention fields, private storage, access logging).
- **NFR-5** Deployable to a Linux cloud server (Nginx + PHP-FPM + PostgreSQL + queue worker + scheduler).
- **NFR-6** i18n: EN primary, BM secondary for UI strings; CMS translations table for content.
- **NFR-7** Automated tests (PHPUnit feature tests) run on every step.
