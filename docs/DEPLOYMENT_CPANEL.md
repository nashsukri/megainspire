# Deploying Mega Inspire on cPanel hosting

This guide puts the website and InspireONE on a cPanel hosting account. It needs **no root access, no
Node.js and no Composer** on the server: GitHub builds a ready-to-upload release, and two scripts do the
rest. (For a VPS/cloud server, use [DEPLOYMENT.md](DEPLOYMENT.md) instead.)

Rehearsed end to end on Apache (`.htaccess`, `SymLinksIfOwnerMatch`), PHP-FPM running as the hosting user
and MariaDB 10.11: set-up, first deploy with seeding, pages, admin login, contact form → queue worker,
private uploads, update, rollback and backups. The full test suite also runs on MariaDB in CI.

---

## 0. Check your hosting plan first

In cPanel, confirm you have:

| Needed | Where in cPanel | Notes |
|---|---|---|
| **PHP 8.3** (or newer) | *MultiPHP Manager* or *Select PHP Version* | Set it for the domain |
| PHP extensions: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `exif`, `fileinfo`, `openssl`, `curl`, `xml`, `dom`, `tokenizer`, `ctype` | *Select PHP Version → Extensions* (CloudLinux) or ask your host | The set-up script checks them all |
| **Terminal** (or SSH access) | *Advanced → Terminal* | Needed to run the two scripts. If it is missing, ask your host to enable "Shell access" |
| **MySQL / MariaDB** (MySQL 8+ or MariaDB 10.6+) | *MySQL® Databases* | PostgreSQL also works if your host offers it |
| **SSL certificate** | *SSL/TLS Status* (AutoSSL) | Free; issued automatically once DNS points to the host |
| **Cron jobs** | *Advanced → Cron Jobs* | For emails (queue) and scheduled tasks |

Also: the domain `megainspire.com.my` (and `www`) must point to this hosting account (DNS A record or the
host's nameservers).

---

## 1. Create the database

*cPanel → MySQL® Databases*

1. **Create New Database**: e.g. `megainspire` → cPanel names it `<account>_megainspire`.
2. **Add New User**: e.g. `mi` → `<account>_mi`, with a strong password (use the generator; save it).
3. **Add User To Database**: choose both, tick **ALL PRIVILEGES**, *Make Changes*.

Note the three values: database name, user name, password.

## 2. Create the sending mailbox

*cPanel → Email Accounts → Create*: `noreply@megainspire.com.my` with a strong password. The website
sends inquiry notifications and replies through it (host `mail.megainspire.com.my`, port 465, SSL).

## 3. Build the release on GitHub

1. Open the repository on GitHub → **Actions** → **Package release** → **Run workflow** (branch `main`).
2. Wait for it to finish (it runs every test first, then builds; about 5–8 minutes).
3. Open the finished run → **Artifacts** → download **megainspire-release**.
4. GitHub downloads it as a `.zip`: double-click it on your computer to get
   `megainspire-release-XXXXXXX.tar.gz` (XXXXXXX = the commit). **Upload that `.tar.gz`**, not the zip.

## 4. Upload the release

*cPanel → File Manager* → open your **home folder** (the top level, `/home/<account>`, *not*
`public_html`) → **Upload** → choose `megainspire-release-XXXXXXX.tar.gz`.

## 5. Run the one-time set-up

*cPanel → Terminal*, then run (replace `XXXXXXX` with your file's name):

```bash
mkdir -p ~/mi-kit && tar -xzf ~/megainspire-release-XXXXXXX.tar.gz -C ~/mi-kit ./deploy
```

```bash
DOMAIN=megainspire.com.my bash ~/mi-kit/deploy/cpanel/setup.sh
```

The script:
- finds PHP 8.3 and checks every required extension (it tells you exactly what is missing);
- creates `~/megainspire/` (`releases/` for versions, `shared/` for settings, uploads and backups);
- creates the settings file `~/megainspire/shared/.env` with a fresh secret key;
- makes the website folder point at the app: your old `public_html` is **renamed** to
  `public_html.before-megainspire-<date>` (kept, not deleted) and replaced by a link to
  `~/megainspire/current/public`;
- prints the exact cron lines for step 8.

> **Prefer not to touch `public_html`?** If your cPanel lets you change the domain's document root
> (*Domains → Manage*), run the script with `LINK_DOCROOT=0` and set the document root to
> `megainspire/current/public` instead. Never point the domain at the `megainspire` folder itself.

## 6. Fill in the settings

*File Manager* → **Settings** (top right) → tick **Show Hidden Files** → open
`megainspire/shared/.env` → **Edit**, and fill in:

```ini
DB_DATABASE=<account>_megainspire
DB_USERNAME=<account>_mi
DB_PASSWORD=<database password from step 1>

MAIL_PASSWORD=<mailbox password from step 2>

INSPIREONE_ADMIN_EMAIL=<the first administrator's real email>
INSPIREONE_ADMIN_PASSWORD=<a strong temporary password>
```

Leave everything else as it is (`APP_ENV=production`, `APP_DEBUG=false`, `SEED_DEMO_DATA=false`…).
Never share this file or put it on GitHub.

## 7. First deploy

In *Terminal*:

```bash
bash ~/mi-kit/deploy/cpanel/update.sh ~/megainspire-release-XXXXXXX.tar.gz --seed
```

It unpacks the release into a new folder, links the settings and uploads, creates the database tables,
seeds the starting content (roles, settings, divisions, legal page drafts — never demo data) and the first
administrator, runs the **go-live readiness check**, and only then switches the site over.

If the readiness check reports **FAIL** lines, nothing went live: fix those settings in `.env` and run the
same command again. Warnings (contact details, legal draft notices, BCL.my links) do not block.

Open `https://megainspire.com.my` — the site should be live. Then:

1. Log in at `https://megainspire.com.my/admin`, change the administrator password, and **delete the
   `INSPIREONE_ADMIN_PASSWORD` value** from `.env`.
2. Remove the set-up copy: `rm -rf ~/mi-kit ~/megainspire-release-XXXXXXX.tar.gz`

## 8. Cron jobs (emails and scheduled tasks)

*cPanel → Cron Jobs → Add New Cron Job*. Use the three lines the set-up script printed; they look like
this (your PHP path and user name may differ):

| Common setting | Command |
|---|---|
| Once Per Minute (`* * * * *`) | `cd /home/<account>/megainspire/current && /opt/cpanel/ea-php83/root/usr/bin/php artisan schedule:run >/dev/null 2>&1` |
| Once Per Minute (`* * * * *`) | `cd /home/<account>/megainspire/current && /opt/cpanel/ea-php83/root/usr/bin/php artisan queue:work --stop-when-empty --max-time=50 --tries=3 >/dev/null 2>&1` |
| Once Per Day (`30 2 * * *`) | `APP_DIR=/home/<account>/megainspire BACKUP_DIR=/home/<account>/megainspire/shared/backups bash /home/<account>/megainspire/current/deploy/scripts/backup.sh >/dev/null 2>&1` |

The second line sends the queued emails (inquiry notifications, replies) within a minute. Without it,
emails wait forever.

## 9. HTTPS

1. *SSL/TLS Status* → make sure `megainspire.com.my` and `www.megainspire.com.my` have a valid
   certificate (click **Run AutoSSL** if not).
2. *Domains* → turn on **Force HTTPS Redirect** for the domain.

The site sends its own security headers (HSTS, Content-Security-Policy…); `.htaccess` blocks hidden
files and never runs scripts from the uploads folder.

## 10. Final checks

In *Terminal*:

```bash
cd ~/megainspire/current && /opt/cpanel/ea-php83/root/usr/bin/php artisan inspireone:check
```

Then: submit the contact form once and confirm the email arrives (proves mail + cron), and fill in
*InspireONE → Settings* (company, contact, social links, BCL.my links). See
[GO_LIVE_CHECKLIST.md](GO_LIVE_CHECKLIST.md) for the content checklist.

---

## Updating the website later

1. GitHub → Actions → **Package release** → Run workflow → download and unzip the new release.
2. Upload the `.tar.gz` to your home folder (File Manager).
3. In Terminal:

```bash
bash ~/megainspire/current/deploy/cpanel/update.sh ~/megainspire-release-XXXXXXX.tar.gz
```

The database is backed up automatically before any database change, and the switch is instant. Delete
the uploaded `.tar.gz` afterwards. The last 5 versions are kept for rollback.

**Rolling back** to the previous version (database changes are not undone; they are designed to keep
older versions working):

```bash
source ~/megainspire/shared/deploy.conf && APP_DIR=~/megainspire PHP_BIN=$PHP_BIN RELOAD_SERVICES=0 bash ~/megainspire/current/deploy/scripts/rollback.sh
```

### Optional: deploy from GitHub with one click

If your host allows SSH key log-in (*cPanel → SSH Access → Manage SSH Keys → Import Key*, then
**Authorize**), the **Deploy** workflow can upload and install releases for you. In the repository's
*Settings → Environments → production* add the secrets from [DEPLOYMENT.md](DEPLOYMENT.md#option-a--github-actions-recommended)
(`DEPLOY_HOST`, `DEPLOY_USER` = your cPanel user, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`) and these
variables: `DEPLOY_PATH=/home/<account>/megainspire`, `PHP_BIN=` the path from `shared/deploy.conf`,
`RELOAD_SERVICES=0`. Many hosts use a non-standard SSH port — ask yours.

---

## Backups

- The daily cron job keeps 14 days of database + uploaded-file backups in `~/megainspire/shared/backups`.
- Also use *cPanel → Backup* (or JetBackup) and keep a copy **off the server**: backups contain personal
  data (PDPA).
- Restore a database backup (destructive — overwrites the current data):
  `gunzip -c ~/megainspire/shared/backups/db-YYYYMMDD-HHMMSS.sql.gz | mysql -u <account>_mi -p <account>_megainspire`

## Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| Setup says a PHP extension is missing | Enable it in *Select PHP Version → Extensions*, or ask the host |
| "500 Server Error" | Read the newest file in `~/megainspire/shared/storage/logs/`; most often a wrong `DB_*` value in `.env` |
| "419 Page Expired" on forms | The site is opened over `http://`: enable SSL and **Force HTTPS Redirect** (step 9) |
| The old site still shows | `public_html` is not the link: run the setup again, or set the document root (step 5 note) |
| "Forbidden" on every page | Your host does not follow links for `public_html`: use the document-root option (step 5 note) |
| Emails never arrive | The queue cron line is missing (step 8), or the mailbox password in `.env` is wrong |
| Pages look unstyled | The uploaded file was not a "Package release" build: use that workflow's artifact |
| Changed `.env` but nothing changes | Settings are cached: run `cd ~/megainspire/current && <php> artisan optimize` |
