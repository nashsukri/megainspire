# Deploying Mega Inspire on cPanel hosting

This guide puts the website and InspireONE on a cPanel hosting account. It needs **no root access, no
Node.js, no Composer — and no Terminal**: GitHub builds a ready-to-upload release, you use **File
Manager**, and **one cron job** does the installing, emails, scheduled tasks and backups. (If your cPanel
does have *Terminal*, [Part B](#part-b--if-your-cpanel-has-terminal) is a slightly faster variant. For
a VPS/cloud server use [DEPLOYMENT.md](DEPLOYMENT.md).)

Rehearsed end to end on Apache (`.htaccess`, `SymLinksIfOwnerMatch`), PHP-FPM running as the hosting user
and MariaDB 10.11, driving everything only through files and cron: set-up, waiting for settings, first
deploy with seeding (old site online until then), pages, admin login, contact form → emails queue,
settings edits, update, rejected broken upload, blocked unsafe settings, rollback and backups. The full
test suite also runs on MariaDB in CI.

---

## 0. Check your hosting plan

| Needed | Where in cPanel | Notes |
|---|---|---|
| **PHP 8.3** (or newer) | *MultiPHP Manager* or *Select PHP Version* | Set it for the domain |
| PHP extensions: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `exif`, `fileinfo`, `openssl`, `curl`, `xml`, `dom`, `tokenizer`, `ctype`, `filter` | *Select PHP Version → Extensions* (CloudLinux) or ask your host | The set-up checks them and tells you what is missing |
| **Cron Jobs** | *Advanced → Cron Jobs* | Required — it does the work Terminal would |
| **MySQL / MariaDB** (MySQL 8+ / MariaDB 10.6+) | *MySQL® Databases* | |
| **SSL certificate** | *SSL/TLS Status* (AutoSSL) | Free; issued once DNS points to the host |
| **File Manager** | *Files → File Manager* | |

The domain `megainspire.com.my` (and `www`) must point to this hosting account.

## 1. Create the database

*cPanel → MySQL® Databases*

1. **Create New Database**: `megainspire` → cPanel names it `<account>_megainspire`.
2. **Add New User**: `mi` → `<account>_mi`, strong password (use the generator; save it).
3. **Add User To Database**: choose both → tick **ALL PRIVILEGES** → *Make Changes*.

## 2. Create the sending mailbox

*cPanel → Email Accounts → Create*: `noreply@megainspire.com.my`, strong password. The website sends
inquiry notifications and replies through it.

## 3. Build the release on GitHub

1. Repository on GitHub → **Actions** → **Package release** → **Run workflow** (branch `main`).
2. Wait until it is green (it runs every test first; about 5–8 minutes).
3. Open the run → **Artifacts** → download **megainspire-release**.
4. GitHub gives you a `.zip`: double-click it to get **`megainspire-release-XXXXXXX.tar.gz`**. That
   `.tar.gz` is what you upload.

---

## Part A — without Terminal (File Manager + one cron job)

### A1. Upload and unpack the kit

*File Manager*:

1. Go to your **home folder** (top level, `/home/<account>` — *not* `public_html`).
2. **+ Folder** → `megainspire`. Open it → **+ Folder** → `kit`.
3. Back in the home folder: **Upload** → `megainspire-release-XXXXXXX.tar.gz`.
4. Right-click the uploaded file → **Extract** → extract to `/home/<account>/megainspire/kit` →
   *Extract Files*. (Keep the `.tar.gz` — you need it in step A4.)

### A2. Add the cron job (once)

*cPanel → Cron Jobs → Add New Cron Job*:

- **Common Settings**: *Once Per Minute* (`* * * * *`)
- **Command** (replace `<account>` with your cPanel user name, shown on the cPanel home page):

```text
/bin/bash /home/<account>/megainspire/kit/deploy/cpanel/cron.sh >/dev/null 2>&1
```

This single job does everything from now on. Within a minute or two it runs the set-up: creates the
folders and the settings file, and checks PHP. **Your current website stays online** until the new one
is ready.

**How you follow progress:** *File Manager* → `megainspire/incoming/STATUS.txt` (right-click → *View*;
press reload to refresh). It always says what happened last and what to do next.

> If `STATUS.txt` says **Set-up FAILED**, open `megainspire/incoming/setup-log.txt`: it names the missing
> PHP version or extension. Fix it in *Select PHP Version*; the cron job retries every minute.

### A3. Fill in the settings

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

Leave everything else (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`,
`SEED_DEMO_DATA=false`…). **Save Changes.** Never share this file or put it on GitHub.

### A4. Go live

*File Manager* → right-click `megainspire-release-XXXXXXX.tar.gz` in your home folder → **Move** → to
`/megainspire/incoming`.

Within 1–3 minutes the cron job installs it: database tables, starting content (roles, settings,
divisions, legal page drafts — never demo data) and the first administrator, then the **go-live readiness
check**, and only then it switches your domain to the new site. Your old `public_html` folder is
renamed to `public_html.before-megainspire-<date>` (kept, not deleted).

`STATUS.txt` then says **LIVE: …**. Open `https://megainspire.com.my`.

> **FAILED?** The live site is unchanged. Open `megainspire/incoming/deploy-log.txt` — the end shows why
> (e.g. a readiness check line marked **FAIL**, or a wrong database password). Fix `.env`, then move the
> file from `megainspire/incoming/failed/` back into `megainspire/incoming/`.

### A5. Finish

1. *SSL/TLS Status* → make sure the domain and `www` have a valid certificate (**Run AutoSSL** if not),
   then *Domains* → turn on **Force HTTPS Redirect**.
2. Log in at `https://megainspire.com.my/admin` and change the administrator password; then remove the
   value after `INSPIREONE_ADMIN_PASSWORD=` in `.env` (save — the cron job applies `.env` changes within a
   minute; `STATUS.txt` confirms "Settings change in .env applied").
3. Delete the extracted kit's leftovers if any remain (the cron job keeps only `megainspire/kit/deploy`).
4. Submit the contact form once and check the email arrives; fill in *InspireONE → Settings* and work
   through [GO_LIVE_CHECKLIST.md](GO_LIVE_CHECKLIST.md).

### Updating later (Part A)

**From GitHub, without cPanel:** GitHub → Actions → **Package release** → Run workflow (branch `main`) with
*go_live* ticked. It runs the tests, builds the release and publishes it under the repository's *Releases*. The cron
job looks there every 5 minutes, downloads a new version, compares its checksum and installs it: live about 10 minutes
after the workflow finishes. The database is backed up first; the last 5 versions are kept.

- `megainspire/incoming/fetch-log.txt` says what the last look at GitHub found; `STATUS.txt` says **LIVE: …** when
  the version is installed.
- **To stop it**, create an empty file named `NO-AUTO-UPDATE` in `megainspire/incoming`; delete it to start again.
- Each version is fetched once, so a rollback stays rolled back until a newer version is published.
- It needs no password while the repository is public. If it becomes private, the server finds nothing and the site
  stays as it is: upload by hand, or extend `fetch.sh` with a read-only GitHub token.
- Whoever can run the workflow can change the live site: keep two-factor authentication on for every GitHub account
  with write access.

**By hand (always works):**

1. GitHub → Actions → **Package release** → Run workflow → download + unzip.
2. *File Manager* → **Upload** the new `.tar.gz` directly into `megainspire/incoming`.
3. Watch `STATUS.txt`: **LIVE: …** within a few minutes.

**Rolling back:** *File Manager* → `megainspire/incoming` → **+ File** → name it `ROLLBACK` (empty). The
next minute the previous version is live again (`STATUS.txt` confirms; allow up to 2 minutes for every
visitor to see it). Database changes are not undone — they are designed so older versions keep working.

---

## Part B — if your cPanel has Terminal

Same steps 0–3. Then upload the `.tar.gz` to your home folder and in *Terminal*:

```bash
mkdir -p ~/mi-kit && tar -xzf ~/megainspire-release-XXXXXXX.tar.gz -C ~/mi-kit ./deploy
```

```bash
DOMAIN=megainspire.com.my bash ~/mi-kit/deploy/cpanel/setup.sh
```

Fill in `~/megainspire/shared/.env` as in A3, then:

```bash
bash ~/mi-kit/deploy/cpanel/update.sh ~/megainspire-release-XXXXXXX.tar.gz --seed
```

Add the three cron lines the set-up printed (scheduler, emails queue, daily backup), do A5, and update
later with `bash ~/megainspire/current/deploy/cpanel/update.sh ~/megainspire-release-XXXXXXX.tar.gz`.
(You can also use Part A's single cron job instead of the three lines — not both.)

With SSH key log-in allowed (*SSH Access → Manage SSH Keys*), the **Deploy** workflow can install
releases directly: secrets as in [DEPLOYMENT.md](DEPLOYMENT.md#option-a--github-actions-recommended),
plus variables `DEPLOY_PATH=/home/<account>/megainspire`, `PHP_BIN=` (from `shared/deploy.conf`),
`RELOAD_SERVICES=0`.

---

## Backups

- The cron job keeps 14 days of database + uploaded-file backups in `megainspire/shared/backups`
  (`backup-log.txt` shows the last run). If your host does not provide `mysqldump`, that log says so:
  rely on *cPanel → Backup* instead.
- Also download a copy regularly (*cPanel → Backup* or JetBackup) and keep it **off the server**: backups
  contain personal data (PDPA).
- Restoring a database backup overwrites the current data: use *phpMyAdmin → Import* with the
  `db-YYYYMMDD-HHMMSS.sql.gz` file, after deciding it is really needed.

## Locked out (phone and recovery codes lost)

*File Manager* → `megainspire/incoming` → **+ File** → name it `RESET-TWO-STEP`, *Edit* it, type the account's email
address and save. Within a minute `STATUS.txt` says that two-step login was reset. Sign in with the password and set it
up again straight away. With a Terminal: `php artisan inspireone:reset-two-step you@example.com`.

The codes are encrypted with `APP_KEY`: if that key is ever changed, reset two-step login for every account.

## Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| `STATUS.txt` never appears | The cron job is not running: check the command path (`/home/<account>/…`) in *Cron Jobs*; some hosts send cron errors by email (set *Cron Email*) |
| "Set-up FAILED" | `setup-log.txt` names the missing PHP version/extension (*Select PHP Version*) |
| "Waiting: … empty DB_DATABASE" | Fill in `megainspire/shared/.env` (A3) |
| "FAILED: … NOT deployed" | End of `deploy-log.txt` (also saved as `failed/<file>.log.txt`); fix, then move the file back into `incoming` |
| "500 Server Error" on the site | Open `megainspire/incoming/last-errors.txt` (the cron job copies the latest errors there every minute); usually a `DB_*` or mail value in `.env`, or a missing PHP extension |
| "419 Page Expired" on forms | The site is opened over `http://`: enable SSL + **Force HTTPS Redirect** |
| The old site still shows | The first deploy has not finished (`STATUS.txt`), or your host serves the domain from another folder: set *Domains → Document Root* to `megainspire/current/public` |
| "Forbidden" on every page | Your host does not follow links for `public_html`: set the document root as above |
| Emails never arrive | Mailbox password in `.env`, or the cron job is not running |
| Pages look unstyled | The uploaded file was not a **Package release** build |
| After an update, the old version shows briefly | Normal: PHP caches folder paths for up to ~2 minutes |
