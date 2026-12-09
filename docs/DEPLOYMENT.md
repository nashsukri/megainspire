# Deployment runbook — Mega Inspire / InspireONE

Production runs on one Linux server: **Ubuntu 24.04 · Nginx · PHP 8.3-FPM · PostgreSQL 16 · Supervisor
(queue worker) · cron (scheduler, backups) · Let's Encrypt TLS**. Everything needed is in `deploy/`:

| File | Purpose |
|---|---|
| `deploy/scripts/provision.sh` | One-time server setup (packages, users, database, PHP, Nginx, worker, cron, firewall). Safe to re-run. |
| `deploy/scripts/enable-https.sh` | Issues the Let's Encrypt certificate and switches Nginx to HTTPS (www → apex redirect). |
| `deploy/scripts/deploy.sh` | Zero-downtime release: unpack → link `.env`/storage → backup if migrations pending → migrate → cache → readiness check → atomic switch → reload. |
| `deploy/scripts/rollback.sh` | Points the site back to the previous (or a named) release. |
| `deploy/scripts/backup.sh` | Database + uploaded files backup (daily via cron, and before migrations). |
| `deploy/nginx/*`, `deploy/php/*`, `deploy/supervisor/*`, `deploy/cron/*`, `deploy/logrotate/*` | Server configuration installed by `provision.sh`. |
| `deploy/env.production.example` | Production `.env` template (copied to the server, never committed with values). |
| `.github/workflows/deploy.yml` | Manual, approval-gated deploy from GitHub Actions (tests → build → upload → `deploy.sh` → smoke test). |

The whole kit was rehearsed end-to-end on Ubuntu 24.04 (provision, HTTPS, first deploy with seeding, form
submission through the queue, admin login, redeploy, rollback, backups, permissions).

## What you need before going live

1. **A server** — Ubuntu 24.04 LTS, 2 vCPU / 4 GB RAM / 40 GB SSD is plenty (e.g. a Malaysian/Singapore region
   of any cloud provider). Root (sudo) SSH access.
2. **The domain's DNS** — A (and AAAA if the server has IPv6) records for `megainspire.com.my` and
   `www.megainspire.com.my` pointing to the server.
3. **An SMTP mailbox** for outgoing email (host, port, username, password) and the sender address.
4. **The first Super Admin's email address** (a real mailbox) and a strong temporary password.
5. **A GitHub repository** for the code (for the Actions deploy), or SSH access to deploy by hand.

## 1. Provision the server (once)

```bash
# on your computer: copy the kit to the server
scp -r deploy root@SERVER_IP:/root/megainspire-deploy
```

```bash
# on the server, as root
DOMAIN=megainspire.com.my bash /root/megainspire-deploy/scripts/provision.sh
```

It creates the `deploy` user, `/var/www/megainspire/{releases,shared}`, the PostgreSQL database and user
(random password), and `/var/www/megainspire/shared/.env` with `APP_KEY` and `DB_PASSWORD` filled in.

Then edit `/var/www/megainspire/shared/.env` on the server and fill in:

- `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`
- `INSPIREONE_ADMIN_EMAIL`, `INSPIREONE_ADMIN_PASSWORD` (first deploy only — delete the password afterwards)
- `INSPIREONE_NOTIFY_EMAIL` (team mailbox for inquiry notifications)

Add the deploy SSH key (the public half of the key GitHub Actions or you will use):

```bash
install -d -m 700 -o deploy -g deploy /home/deploy/.ssh
echo 'ssh-ed25519 AAAA… deploy@megainspire' >> /home/deploy/.ssh/authorized_keys
chown deploy:deploy /home/deploy/.ssh/authorized_keys && chmod 600 /home/deploy/.ssh/authorized_keys
```

## 2. Turn on HTTPS (once DNS points to the server)

```bash
DOMAIN=megainspire.com.my LETSENCRYPT_EMAIL=it@megainspire.com.my bash /root/megainspire-deploy/scripts/enable-https.sh
```

Renewal is automatic (certbot timer); Nginx reloads after each renewal. If the new configuration fails Nginx's
test, the script restores the previous one and stops.

## 3. Deploy

### Option A — GitHub Actions (recommended)

One-time setup in the GitHub repository:

1. **Settings → Environments → New environment `production`**; add yourself (and anyone else who may approve)
   as **required reviewers**. Every deploy then waits for an explicit approval.
2. In that environment add **secrets**:
   - `DEPLOY_HOST` — server IP or hostname
   - `DEPLOY_USER` — `deploy`
   - `DEPLOY_SSH_KEY` — the private key matching the public key added above
   - `DEPLOY_KNOWN_HOSTS` — output of `ssh-keyscan -t ed25519 SERVER_IP`
3. Optional **variables**: `PUBLIC_URL` (default `https://megainspire.com.my`), `DEPLOY_PATH`.

Deploy: **Actions → Deploy → Run workflow**. Tick *seed* for the **first** deploy only (creates roles,
settings, divisions, legal page drafts and the first Super Admin; seeders never overwrite existing content).
The workflow runs the full test suite, builds the release, waits for approval, deploys, then checks that
`/`, `/ms`, `/contact-us` and `/sitemap.xml` answer 200.

### Option B — by hand

On a machine with PHP 8.3, Composer and Node 22, from the repository:

```bash
composer install --no-dev --optimize-autoloader && npm ci && npm run build
```

```bash
tar -czf megainspire-release.tar.gz --exclude-vcs --exclude=./node_modules --exclude=./tests --exclude=./storage --exclude=./.env .
```

```bash
scp megainspire-release.tar.gz deploy@SERVER_IP:/tmp/
```

```bash
ssh deploy@SERVER_IP 'tar -xzf /tmp/megainspire-release.tar.gz -C /tmp ./deploy/scripts && bash /tmp/deploy/scripts/deploy.sh --archive /tmp/megainspire-release.tar.gz --seed'
```

(Drop `--seed` after the first deploy.) Alternatively `deploy.sh --git main` with `REPO_URL` set builds on
the server itself.

### The readiness check gate

`deploy.sh` runs `php artisan inspireone:check` before switching releases and **stops if anything blocking is
found** (debug mode on, wrong domain, demo data, no Super Admin…); the live site is left untouched. Warnings
(contact details, legal draft notices, BCL links) don't block. For a staging server on another domain only,
`SKIP_CHECK=1` skips it.

## 4. After the first deploy

1. Log in at `https://megainspire.com.my/admin` and change the Super Admin password; remove
   `INSPIREONE_ADMIN_PASSWORD` from `shared/.env`.
2. Fill **InspireONE → Settings** (company profile, contact, social links, BCL.my links) and replace draft
   content, then work through `docs/GO_LIVE_CHECKLIST.md`.
3. Run `php artisan inspireone:check` in `/var/www/megainspire/current` until it reports no warnings you care about.
4. Submit the contact form once and confirm the notification email arrives (proves SMTP + queue worker).
5. Submit `https://megainspire.com.my/sitemap.xml` in Google Search Console.

## Routine operations

| Task | Command (as `deploy` unless noted) |
|---|---|
| Deploy | GitHub Actions → Deploy, or `deploy.sh --archive …` |
| Roll back | `bash /var/www/megainspire/current/deploy/scripts/rollback.sh` (previous) or `… rollback.sh 20261209104353` |
| Maintenance mode | `cd /var/www/megainspire/current && php artisan down` … `php artisan up` |
| Logs | `storage/logs/laravel-YYYY-MM-DD.log`, `/var/log/nginx/megainspire.*.log`, `/var/log/megainspire-queue.log` |
| Queue worker | `sudo supervisorctl status` (root) — restarts automatically; deploys signal it to reload |
| Failed jobs | `php artisan queue:failed`, `php artisan queue:retry all` |
| Backups | daily 02:30 to `/var/backups/megainspire` (root); before migrations to `shared/backups` |

**Rollbacks don't reverse database migrations.** Migrations are additive, so the previous code keeps working.
If a migration itself must be undone, restore the backup taken just before it — that is destructive, so plan it.

### Restoring a backup (destructive — confirm first)

```bash
cd /var/www/megainspire/current && php artisan down
```

```bash
sudo -u postgres pg_restore --clean --if-exists --no-owner --role=megainspire -d megainspire /var/backups/megainspire/db-YYYYMMDD-HHMMSS.dump
```

```bash
sudo tar -xzf /var/backups/megainspire/files-YYYYMMDD-HHMMSS.tar.gz -C /var/www/megainspire/shared/storage
```

```bash
php artisan optimize && php artisan up
```

**Copy backups off the server** as well (another region or provider). Set `BACKUP_GPG_RECIPIENT` in the cron
line to encrypt each backup with your public key; they contain personal data (PDPA).

## Security notes

- PHP runs as `www-data` and can write only `storage/` and `bootstrap/cache/`; the code belongs to `deploy`.
- Private partner documents stay in `storage/app/private`, which is never web-accessible. Only
  `storage/app/public` is linked at `/storage`, and nothing there is ever executed (PHP, HTML, SVG, JS are refused).
- The firewall allows only SSH, HTTP and HTTPS. PostgreSQL listens on localhost only.
- The `deploy` user may only reload PHP-FPM and start/restart the queue worker via sudo.
- Laravel sends the security headers (CSP, HSTS, X-Frame-Options, Referrer-Policy); `.env`, dotfiles and
  source files return 403/404.
- Unattended security upgrades are enabled. Consider disabling SSH password logins
  (`PasswordAuthentication no`) once key access works.
