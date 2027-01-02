# Database Schema — Mega Inspire / InspireONE (Phase 1)

Engine: **PostgreSQL 16**. All tables use `bigint` identity PKs (`id`) and standard `timestamps()`.
Money values use `decimal(14,2)` with a `currency char(3)` default `MYR` where applicable. Structured data uses `jsonb`. Timestamps are stored in the application timezone (`Asia/Kuala_Lumpur`, UTC+8, no DST).
Soft deletes (`deleted_at`) are used on business records that must remain auditable.

Legend: **PK** primary key · **FK** foreign key · **UQ** unique · **IX** index · `?` nullable

---

## Identity & access

### users
| column | type | notes |
|---|---|---|
| id | bigint PK | |
| name | varchar(255) | |
| email | varchar(255) UQ | |
| phone | varchar(30)? | |
| email_verified_at | timestamp? | |
| password | varchar(255) | bcrypt hash |
| app_authentication_secret | text? | two-step login, encrypted; empty = off |
| app_authentication_recovery_codes | text? | hashed, then encrypted; each works once |
| is_active | boolean, default true | inactive users cannot sign in |
| locale | varchar(5), default `en` | |
| bill_reminder_days | tinyint?, default 3 | days ahead to remind of unpaid bills; empty = no reminders |
| bills_checked_on | date? | last day the bill reminders looked at this user (at most one a day) |
| last_login_at | timestamp? | |
| remember_token, timestamps, deleted_at | | |

### roles / permissions / model_has_roles / model_has_permissions / role_has_permissions
Provided by `spatie/laravel-permission`. Permission names follow `<resource>.<ability>` (e.g. `inquiries.view_any`, `inquiries.assign`). Catalogue: `app/Modules/Identity/Support/PermissionCatalogue.php`.

---

## Catalogue

### business_divisions
id PK · slug varchar UQ · name · short_name? · type varchar(20) IX (`core` | `supporting`) · tagline? · summary text? · description text? · icon? · image_path? · sort_order int · is_active bool · seo_title? · seo_description? · timestamps

### service_categories
id PK · business_division_id FK→business_divisions (cascade) · slug · name · description? · sort_order · is_active · timestamps · **UQ(business_division_id, slug)**

### services
id PK · business_division_id FK (cascade) · service_category_id FK? (null on delete) · slug · name · summary? · description? · icon? · sort_order · is_active · is_inquiry_selectable bool · timestamps · **UQ(business_division_id, slug)**

---

## CMS

### cms_pages
id PK · slug UQ · title · excerpt? · body longtext? (sanitised HTML) · template varchar default `default` · status varchar IX (`draft`/`published`) · published_at? · is_system bool (privacy, terms — cannot be deleted) · seo_title? · seo_description? · og_image_path? · created_by FK users? · updated_by FK users? · timestamps · deleted_at

### cms_translations (polymorphic, any translatable model)
id PK · translatable_type · translatable_id · locale varchar(5) · field varchar(64) · value text? · timestamps · **UQ(translatable_type, translatable_id, locale, field)** · IX(translatable_type, translatable_id)
Base-model columns hold the primary language (English); translations override per locale and fall back to English.

### homepage_sections
id PK · key varchar UQ (`hero`, `about`, `core_business`, …) · title? · subtitle? · body text? · content jsonb? (items, CTAs) · sort_order · is_active · timestamps

### banners
id PK · placement varchar IX · title · subtitle? · image_path? · mobile_image_path? · cta_label? · cta_url? · starts_at? · ends_at? · sort_order · is_active · timestamps

### media_posts
id PK · type varchar IX (`news`,`article`,`gallery`,`video`) · title · slug UQ · excerpt? · body? · cover_image_path? · video_url? · status IX · published_at? · author_id FK users? · seo_title? · seo_description? · timestamps · deleted_at

### testimonials
id PK · author_name · author_title? · organisation? · quote text · rating smallint? · avatar_path? · portfolio_project_id FK? · consent_obtained bool default false · is_published bool default false · sort_order · timestamps
Public display requires `is_published = true AND consent_obtained = true`.

---

## CRM

### organisations
id PK · name IX · registration_no? · industry? · website? · email? · phone? · address? · state? · timestamps · deleted_at

### customers
id PK · organisation_id FK? (null on delete) · user_id FK users? UQ (future customer portal) · full_name · email IX · phone? · position? · source varchar default `website` · notes? · timestamps · deleted_at

### inquiries
| column | type | notes |
|---|---|---|
| id | PK | |
| reference_no | varchar(30) UQ | `MI-LD-YYYY-00001` |
| customer_id | FK customers | restrict delete |
| organisation_id | FK organisations? | |
| business_division_id | FK business_divisions? | |
| service_id | FK services? | |
| includes_digital_solutions | bool | Digital Event Solutions requested |
| full_name, company_name?, email, phone | | snapshot of submitted contact data |
| event_name? , proposed_date date?, proposed_location? | | |
| estimated_participants | int? | |
| budget_range | varchar(30)? | predefined MYR bands |
| additional_requirements | text? | |
| status | varchar(30) IX default `new` | see enum below |
| assigned_to | FK users? IX | record-level access |
| assigned_at, last_contacted_at, closed_at | timestamp? | |
| lost_reason | text? | |
| source, locale, ip_address, user_agent | | |
| timestamps, deleted_at | | IX(created_at) |

Status enum: `new, assigned, contacted, qualified, consultation, proposal_preparation, quotation_sent, confirmed, lost, cancelled`.

### inquiry_activities
id PK · inquiry_id FK (cascade) · user_id FK? · type (`note`,`call`,`email`,`meeting`,`follow_up`) · subject? · body? · due_at? · completed_at? · timestamps · IX(inquiry_id, due_at)

### inquiry_status_history
id PK · inquiry_id FK (cascade) · from_status? · to_status · changed_by FK users? · remarks? · created_at

### contact_messages
id PK · name · email · phone? · subject? · message text · status IX (`new`,`read`,`replied`,`archived`) · handled_by FK? · handled_at? · ip_address? · user_agent? · timestamps

---

## Partners

### partner_categories
id PK · slug UQ · name · description? · sort_order · is_active · timestamps

### partners
id PK · reference_no UQ (`MI-PTN-YYYY-00001`) · user_id FK users? UQ (future partner portal) · applicant_type (`individual`,`company`) · name · ssm_registration_no? · contact_person · email IX · phone · address text · state · district? · postcode? · coverage_areas jsonb · company_profile text? · website? · status IX (`pending_review`,`under_verification`,`approved`,`rejected`,`suspended`) · public_listing_consent bool default false · is_publicly_listed bool default false · reviewed_by FK? · reviewed_at? · approved_at? · rejection_reason? · internal_notes? · ip_address? · user_agent? · timestamps · deleted_at

### partner_services
id PK · partner_id FK (cascade) · partner_category_id FK (restrict) · description? · timestamps · **UQ(partner_id, partner_category_id)**

### partner_documents
id PK · partner_id FK (cascade) · type (`company_profile`,`portfolio`,`rate_card`,`supporting`) · disk default `local` (private) · path · original_name · mime_type · size bigint · checksum? · verified_by FK? · verified_at? · timestamps

### partner_status_history
id PK · partner_id FK (cascade) · from_status? · to_status · changed_by FK? · remarks? · created_at

---

## Portfolio & events

### portfolio_projects
id PK · business_division_id FK? · title · slug UQ · category? · client_display_name? (only with client consent) · event_date date? · location? · summary? · description? · services_provided jsonb? · cover_image_path? · is_featured bool · status IX (`draft`,`published`) · published_at? · sort_order · seo_title? · seo_description? · timestamps · deleted_at

### portfolio_images
id PK · portfolio_project_id FK (cascade) · path · alt_text? · caption? · sort_order · timestamps

### events
id PK (Internal Event ID) · event_code varchar UQ? · business_division_id FK? · title · slug UQ · summary? · description? · starts_at IX · ends_at? · venue? · city? · state? · organiser? · banner_path? · ticket_price_display? · is_free bool · bcl_event_url? · registration_status (`coming_soon`,`open`,`closed`,`sold_out`) · status IX (`draft`,`published`) · published_at? · is_featured · seo_title? · seo_description? · timestamps · deleted_at

### bcl_event_mappings
id PK · event_id FK (cascade) · link_type (`registration`,`ticket`,`payment`,`consultation`,`participant_access`,`certificate`) · url · label? · bcl_reference? (future API id — not used in Phase 1) · is_active · last_synced_at? · meta jsonb? · timestamps · **UQ(event_id, link_type)**

---

## Expenses

### companies
id PK · name varchar(160) UQ · registration_no? · is_active bool default true (false = archived) · timestamps
The companies whose expenses are tracked. Clients are `organisations`.

### company_user
id PK · company_id FK (cascade) · user_id FK (cascade) · role (`manager`,`member`) · timestamps · **UQ(company_id, user_id)**

### payment_sources
id PK · user_id FK users (restrict; whose list it is) · method varchar(20) (`PaymentMethod`) · name varchar(40) · is_active bool · timestamps · UQ(user_id, method, name)
Somebody's own ways to pay. `expenses` and `commitments` have payment_source_id FK? (null on delete); their payment_method always holds the same kind as the source, so it stays right without it.

### expenses
id PK · user_id FK users (restrict; who recorded it) · company_id FK? (restrict; **empty = personal**) · commitment_id FK? (null on delete) · commitment_month date? (first day of the month paid for) · commitment_parts tinyint? (how many expenses pay that month together) · spent_on date · amount decimal(14,2) · currency char(3) default `MYR` · category varchar(40) · merchant? · payment_method (`cash`,`debit_card`,`credit_card`,`bank_transfer`,`e_wallet`,`other`) · paid_personally bool (company expense paid with the person's own money) · reimbursed_on date? · reimbursed_by FK users? · notes? · receipt_path? (private disk) · receipt_name? · timestamps · deleted_at · IX(user_id, spent_on) · IX(company_id, spent_on)
Categories: `App\Modules\Expenses\Enums\ExpenseCategory`. Personal rows are readable by `user_id` only and are never written to `audit_logs`.

### commitments
id PK · user_id FK users (restrict) · company_id FK? (restrict; **empty = personal**) · split_company_id FK? companies (restrict; second company that shares it) · split_type varchar(10)? (half\|turns) · name varchar(120) · category varchar(40) · merchant? · amount decimal(14,2) (usual amount per payment) · every_months tinyint default 1 (1, 3, 6 or 12 months between payments, counted from starts_on) · currency char(3) default `MYR` · due_day tinyint (1–31, last day in shorter months) · payment_method · paid_personally bool (default for its payments) · starts_on date · ends_on date? · notes? · timestamps
Bills that return every month. A month is paid when (not deleted) expenses with this commitment_id and commitment_month reach commitment_parts: two when it was split in half, otherwise one. There is no separate payment table. With `turns`, company_id pays the first month, split_company_id the second, and so on.

---

## Core / platform

### documents (polymorphic private files, e.g. inquiry attachments)
id PK · documentable_type · documentable_id · collection · disk default `local` · path · original_name · mime_type · size · checksum? · uploaded_by FK? · timestamps · deleted_at

### notifications
Laravel database notifications (uuid PK, type, notifiable morph, data, read_at).

### consent_records
id PK · consentable_type · consentable_id · consent_type (`privacy_policy`,`terms`,`marketing`,`public_listing`) · granted bool · policy_version · consent_text? · ip_address? · user_agent? · granted_at · withdrawn_at? · timestamps

### settings
id PK · group IX · key · value jsonb? · type varchar · timestamps · **UQ(group, key)**
Never stores secrets (passwords, API keys) — those remain in `.env`.

### audit_logs
id PK · user_id FK? · event varchar IX · auditable_type? · auditable_id? · old_values jsonb? · new_values jsonb? · ip_address? · user_agent? · url? · created_at IX

### reference_sequences (supporting table)
id PK · prefix · year smallint · last_number int · timestamps · **UQ(prefix, year)**
Reference numbers are issued inside a DB transaction with `SELECT … FOR UPDATE` on this row, guaranteeing no duplicates under concurrency; `reference_no` columns are additionally UNIQUE.

### Laravel framework tables
`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

---

## Relationship summary
- Division 1—* ServiceCategory 1—* Service
- Organisation 1—* Customer 1—* Inquiry; Inquiry 1—* InquiryActivity, InquiryStatusHistory, Document (morph), ConsentRecord (morph)
- User 1—* Inquiry (assigned_to)
- Partner *—* PartnerCategory via partner_services; Partner 1—* PartnerDocument, PartnerStatusHistory, ConsentRecord (morph)
- Company *—* User via company_user (manager/member); Company 1—* Expense, Commitment; User 1—* Expense, Commitment, PaymentSource; PaymentSource 1—* Expense, Commitment; Commitment 1—* Expense (one per month)
- PortfolioProject 1—* PortfolioImage; Event 1—* BclEventMapping
- Any translatable model 1—* CmsTranslation (morph)
