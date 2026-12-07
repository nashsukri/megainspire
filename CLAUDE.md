# Mega Inspire / InspireONE — agent notes

- Stack: Laravel 13, Filament 5 (admin at /admin, "InspireONE"), Inertia 3 + Vue 3 (public site), Tailwind 4, PostgreSQL 16, spatie/laravel-permission 8.
- Filament resources extend `App\Filament\Resources\BaseResource`; strict authorization is on, so every admin model needs a policy. No third-party requests in the admin or site.
- Read PROJECT_PLAN.md, REQUIREMENTS.md, DATABASE_SCHEMA.md and TASKS.md before changing anything; update TASKS.md after each step.
- Business code lives in `app/Modules/<Module>`; controllers and Filament resources stay thin.
- Never invent projects, testimonials, client logos, awards, credentials, or BCL.my API endpoints. Demo data must be labelled and gated by SEED_DEMO_DATA.
- Authorisation is enforced by policies (app/Policies) mapped in AppServiceProvider; add a policy for every new admin model.
- Morph map is enforced: register new polymorphic models in AppServiceProvider.
- Tests: `php artisan test` (PostgreSQL `megainspire_test`) and `npm test` (node:test, pure JS in `resources/js/lib`). Style: `vendor/bin/pint`. Assets: `npm run build` (needed before Inertia tests of new pages). CI: `.github/workflows/ci.yml`.
- Go-live readiness: `php artisan inspireone:check` (read-only); add a check there when a new production setting becomes mandatory.
- Brand (docs/BRAND.md): Primary Black `ink-*`, Mega Pink `pink-400` #FF2B83, Light Grey `mist`, Montserrat. Mega Pink fails contrast on white (3.5:1): use `text-pink-700`/`text-pink-800` for normal-size text on light backgrounds and `bg-pink-600` behind white text. Logos: `BrandMark`/`BrandLogo` components and `public/images/brand/*.svg`.
- The `nav:` variant is language-aware (BM labels are longer): measure both `/` and `/ms` when changing the header.
- Filament closures receive arguments by name: use `$query`, `$record`, `$get`, `$set`, `$livewire` (a `$q` typed `Builder` gets a fresh, empty builder).
- Workflow logic lives in module actions (e.g. `App\Modules\Crm\Actions\AssignInquiry`), which re-check authorisation; Filament actions only call them.
- Public URLs are bilingual: build links with `LocaleUrl` (PHP) and `lp()` / `LocaleLink` (Vue); never hardcode a redirect or link that drops the `/ms` prefix. New public routes go in `routes/public.php`.
- Model event listeners must not return `false` (it stops later listeners): use block closures for side effects such as `Cache::forget()`.
- AppButton applies its own display class: control responsive visibility with a wrapper element, not `class="hidden …"`.
