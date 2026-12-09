# Go-live checklist & handover

> Server set-up and deploys: see `docs/DEPLOYMENT.md` (scripts in `deploy/`).

Work through this list before pointing **megainspire.com.my** at the new server. Server setup itself is covered in
`README.md` under *Production deployment*. None of these steps should be run against production without the owner's
approval.

## 1. Automated readiness check

On the production server, after deploying:

```bash
php artisan inspireone:check
```

The command is read-only. It lists each item as OK, WARN or FAIL and exits with an error while any blocking item
fails. It checks:

| Blocking (FAIL) | Warning (WARN) |
|---|---|
| `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` set | `QUEUE_CONNECTION` is not `sync` |
| `APP_URL` is the https public domain | `LOG_LEVEL` is not `debug` |
| `SESSION_SECURE_COOKIE=true` | Placeholder accounts (`.test`, `example.com`) |
| Mail is really sent (not `log`/`array`), real `MAIL_FROM_ADDRESS` | Contact email, phone and team mailbox are set |
| `SEED_DEMO_DATA=false` and no "Demo:" events/portfolio/media posts left | BCL.my links are configured |
| Database reachable, no pending migrations | Privacy Policy and Terms no longer carry the draft notice |
| An active Super Admin exists | |
| `public/storage` link and built front-end assets exist | |

Go live only once there are no FAIL rows. Each WARN row should either be fixed or accepted by the owner.

## 2. Environment (`.env` on the server — never in Git)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://megainspire.com.my`, a fresh `APP_KEY`
- [ ] `SESSION_SECURE_COOKIE=true`; `TRUSTED_PROXIES` set if behind a load balancer or CDN
- [ ] `DB_*`: a dedicated PostgreSQL user with rights on this database only
- [ ] `MAIL_*`: SMTP or API mailer with SPF/DKIM set up for the sending domain; send a test inquiry
- [ ] `INSPIREONE_ADMIN_*` used for the first seed, then **remove the password line** from `.env`
- [ ] `INSPIREONE_NOTIFY_EMAIL` (fallback team mailbox), `LOG_LEVEL=warning`, `SEED_DEMO_DATA=false`

## 3. Services

- [ ] Queue worker running under Supervisor: confirmation and notification emails are queued, so without a
      worker no email is sent
- [ ] Cron entry for `schedule:run`
- [ ] HTTPS certificate with auto-renewal; HTTP redirects to HTTPS
- [ ] `php artisan storage:link`, `optimize`, `filament:optimize`, `images:variants` run after deploy
- [ ] `storage/app/private` is **not** reachable from the web; confirm a partner document URL returns 403/404
      when signed out

## 4. Backups & recovery

- [ ] Daily `pg_dump --format=custom` of the database, plus `storage/app` (includes private partner documents)
- [ ] Backups encrypted and stored off-server, kept for at least 30 days
- [ ] A restore has been tested once on a separate machine before launch
- [ ] Owner knows who holds the server, database and mail credentials (store them in a password manager, not email)

## 5. Content (client input still needed)

- [ ] Contact details, team mailbox, address, business hours and map link (*Settings*)
- [ ] SSM registration number and company details for the footer and legal pages
- [ ] Native vector logo files from the designer, if they exist (the site uses a trace of the original logo); default social sharing image
- [ ] Real photography for the hero, divisions and services
- [ ] Social media links
- [ ] Delete all "Demo:" events, portfolio items and Media Centre posts; add real, completed projects only with the client's permission
- [ ] Testimonials only with recorded consent; no client logos, awards or credentials unless verified
- [ ] Privacy Policy and Terms reviewed by legal counsel; remove the draft notice
- [ ] Bahasa Melayu text reviewed by a native speaker
- [ ] Staff accounts created with the right roles; test account removed

## 6. Search engines

- [ ] `https://megainspire.com.my/robots.txt` allows crawling and links the sitemap (it blocks everything outside production)
- [ ] Submit `https://megainspire.com.my/sitemap.xml` to Google Search Console and Bing Webmaster Tools
- [ ] Set redirects from any old website URLs

## 7. Smoke test after launch

- [ ] Submit an inquiry in English and in Bahasa Melayu: reference number shown, emails arrive, it appears in InspireONE
- [ ] Submit a partner application with documents; download a document from InspireONE (appears in Audit Logs)
- [ ] Assign an inquiry: the assignee receives the notification
- [ ] Check BCL.my buttons open the correct pages
- [ ] Load the homepage on a phone; check the browser console has no errors

## BCL.my Phase 2 — prerequisites

Phase 1 stores BCL.my URLs only. A live integration (event sync, registration status, webhooks) will be built only
when the following are provided by BCL.my:

1. Official API documentation (endpoints, request/response formats, rate limits, versioning)
2. Authentication method and sandbox + production credentials (stored in `.env`, never in the database or frontend)
3. Webhook payload specification and signature verification method, if webhooks are offered
4. A data-sharing agreement covering participant personal data (PDPA)

The code already has a `BclClient` contract with a no-op implementation (`NullBclClient`) to replace at that point.
Ticketing, payment, QR attendance, affiliates and certificates remain on BCL.my.

## Known limitations at handover

- Images inside rich-text bodies are served at their original size. Only dedicated image fields get WebP versions.
- Emails and InspireONE "view on website" links use the English URLs.
- Homepage section items are edited as validated JSON.
- Client Login shows an interim page. Customer and partner portals are a later phase.
