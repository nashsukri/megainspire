#!/usr/bin/env bash
# Mega Inspire on cPanel WITHOUT Terminal: one cron job, every minute, does everything.
#
#   cPanel → Cron Jobs → Once Per Minute:
#   /bin/bash /home/ACCOUNT/megainspire/kit/deploy/cpanel/cron.sh >/dev/null 2>&1
#
# Each run:
#   1. First time: runs setup.sh (folders, settings file, PHP 8.3 check). The current website stays
#      online; public_html is switched only after the first successful deploy.
#   2. Fetches a newly published version from GitHub (fetch.sh), then installs a release that is in
#      ~/megainspire/incoming/ (*.tar.gz, fetched or uploaded by hand):
#      the release's own deploy.sh — backup, migrations, readiness check, instant switch. The first
#      deploy also seeds the starting data. Failed deploys leave the live site unchanged.
#   3. Applies .env edits (refreshes the settings cache), sends queued emails, runs scheduled tasks,
#      and makes a daily backup.
# Progress and errors: ~/megainspire/incoming/STATUS.txt (open it in File Manager) and the *-log.txt files.
# Roll back: create an empty file named ROLLBACK in ~/megainspire/incoming/.
# Stop fetching from GitHub: create an empty file named NO-AUTO-UPDATE there.
# Lost phone: create a file named RESET-TWO-STEP there, containing the account's email address.
# Errors: the latest application errors are copied to ~/megainspire/incoming/last-errors.txt.
set -uo pipefail

APP_DIR="${APP_DIR:-$HOME/megainspire}"
export APP_DIR
DOMAIN="${DOMAIN:-megainspire.com.my}"
LINK_DOCROOT="${LINK_DOCROOT:-1}"
KIT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
INCOMING="$APP_DIR/incoming"
STATUS="$INCOMING/STATUS.txt"

mkdir -p "$INCOMING/done" "$INCOMING/failed"
status() { printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M')" "$*" > "$STATUS"; }

# One run at a time (a deploy can take longer than a minute). A lock older than 30 minutes is stale.
LOCK="$APP_DIR/.cron.lock"
if ! mkdir "$LOCK" 2>/dev/null; then
    if [[ -n "$(find "$LOCK" -maxdepth 0 -mmin +30 2>/dev/null)" ]]; then
        rmdir "$LOCK" 2>/dev/null
        mkdir "$LOCK" 2>/dev/null || exit 0
    else
        exit 0
    fi
fi
trap 'rmdir "$LOCK" 2>/dev/null' EXIT

# 1. Set-up (until it has succeeded once).
if [[ ! -f "$APP_DIR/shared/deploy.conf" ]]; then
    if CRON_MODE=1 DOMAIN="$DOMAIN" APP_DIR="$APP_DIR" LINK_DOCROOT=0 bash "$KIT/deploy/cpanel/setup.sh" > "$INCOMING/setup-log.txt" 2>&1; then
        status "Set-up done. Next: fill in megainspire/shared/.env (database, mailbox, first admin), then move the release .tar.gz into megainspire/incoming/."
    else
        status "Set-up FAILED — open megainspire/incoming/setup-log.txt (usually PHP 8.3 or a PHP extension is missing)."
    fi
    exit 0
fi
# shellcheck source=/dev/null
source "$APP_DIR/shared/deploy.conf"
ENV_FILE="$APP_DIR/shared/.env"

# Rollback without Terminal: create an empty file named ROLLBACK in incoming/ (File Manager → + File).
if [[ -f "$INCOMING/ROLLBACK" ]]; then
    rm -f "$INCOMING/ROLLBACK"
    if PHP_BIN="$PHP_BIN" RELOAD_SERVICES=0 bash "$APP_DIR/current/deploy/scripts/rollback.sh" > "$INCOMING/rollback-log.txt" 2>&1; then
        status "ROLLED BACK: now live $(basename "$(readlink -f "$APP_DIR/current")"). The site may need up to 2 minutes to show it. Details: rollback-log.txt"
    else
        status "Rollback FAILED (nothing changed) — see rollback-log.txt (there may be no older version)."
    fi
    exit 0
fi

# Locked out (phone and recovery codes lost)? Create a file named RESET-TWO-STEP in incoming/ that contains the
# account's email address. Two-step login is then turned off for it; the password is still needed.
if [[ -f "$INCOMING/RESET-TWO-STEP" ]]; then
    email="$(head -n 1 "$INCOMING/RESET-TWO-STEP" | tr -d '[:space:]')"
    rm -f "$INCOMING/RESET-TWO-STEP"
    if "$PHP_BIN" "$APP_DIR/current/artisan" inspireone:reset-two-step -- "$email" > "$INCOMING/two-step-log.txt" 2>&1; then
        status "Two-step login was reset. Sign in with your password and set it up again straight away."
    else
        status "Two-step login was NOT reset — see two-step-log.txt (check the email address in the file)."
    fi
    exit 0
fi

# 2. Fetch a newly published version, then deploy a waiting release (fully uploaded: unchanged for 1 minute; *.part files are ignored).
[[ -f "$KIT/deploy/cpanel/fetch.sh" ]] && bash "$KIT/deploy/cpanel/fetch.sh" > /dev/null 2>&1
release="$(find "$INCOMING" -maxdepth 1 -type f -name '*.tar.gz' -mmin +1 -print 2>/dev/null | sort | head -n 1)"
if [[ -n "$release" ]]; then
    name="$(basename "$release")"
    if grep -qE '^(DB_DATABASE|DB_USERNAME|DB_PASSWORD)=$' "$ENV_FILE"; then
        status "Waiting: $name is ready, but megainspire/shared/.env still has an empty DB_DATABASE, DB_USERNAME or DB_PASSWORD."
    else
        status "Deploying $name …"
        seed=()
        [[ -z "$(ls -A "$APP_DIR/releases" 2>/dev/null)" ]] && seed=(--seed)
        tmp="$(mktemp -d)"
        if tar -xzf "$release" -C "$tmp" ./deploy && {
            echo "Deploy of $name started $(date)"
            PHP_BIN="$PHP_BIN" RELOAD_SERVICES=0 bash "$tmp/deploy/scripts/deploy.sh" --archive "$release" "${seed[@]}"
        } > "$INCOMING/deploy-log.txt" 2>&1; then
            rm -f "$INCOMING"/done/*.tar.gz
            mv "$release" "$INCOMING/done/"
            # Keep this kit's scripts in step with the release just deployed (new inode, so the running copy is unaffected).
            if [[ "$KIT" == "$APP_DIR/kit" ]]; then
                rm -rf "$KIT/deploy.new" && cp -R "$tmp/deploy" "$KIT/deploy.new" && rm -rf "$KIT/deploy.old" &&
                    mv "$KIT/deploy" "$KIT/deploy.old" && mv "$KIT/deploy.new" "$KIT/deploy" && rm -rf "$KIT/deploy.old"
                find "$KIT" -mindepth 1 -maxdepth 1 ! -name deploy -exec rm -rf {} + # the rest of the first upload is no longer needed
            fi
            # Switch the website folder over after the first successful deploy (the old folder is renamed, never deleted).
            if [[ "$LINK_DOCROOT" == "1" && ! -L "${DOCROOT:-$HOME/public_html}" ]]; then
                CRON_MODE=1 DOMAIN="$DOMAIN" APP_DIR="$APP_DIR" PHP_BIN="$PHP_BIN" bash "$tmp/deploy/cpanel/setup.sh" >> "$INCOMING/deploy-log.txt" 2>&1
            fi
            status "LIVE: $(basename "$(readlink -f "$APP_DIR/current")") (from $name). Details: deploy-log.txt"
        else
            mv "$release" "$INCOMING/failed/" 2>/dev/null
            cp "$INCOMING/deploy-log.txt" "$INCOMING/failed/$name.log.txt" 2>/dev/null
            status "FAILED: $name was NOT deployed; the live site is unchanged. Open megainspire/incoming/deploy-log.txt (the end shows why)."
        fi
        rm -rf "$tmp"
    fi
fi

# 3. Settings changes, emails, scheduled tasks and the daily backup.
if [[ -d "$APP_DIR/current" ]]; then
    cd "$APP_DIR/current" || exit 0

    # Settings are cached: when .env was edited (File Manager), refresh the cache so the change applies.
    if [[ "$ENV_FILE" -nt "$APP_DIR/current/bootstrap/cache/config.php" ]]; then
        if "$PHP_BIN" artisan optimize > "$INCOMING/settings-log.txt" 2>&1; then
            "$PHP_BIN" artisan queue:restart > /dev/null 2>&1
            printf '%s  Settings change in .env applied.\n' "$(date '+%Y-%m-%d %H:%M')" >> "$STATUS"
        else
            printf '%s  Settings change in .env could NOT be applied — see settings-log.txt.\n' "$(date '+%Y-%m-%d %H:%M')" >> "$STATUS"
        fi
    fi

    "$PHP_BIN" artisan schedule:run > /dev/null 2>&1
    "$PHP_BIN" artisan queue:work --stop-when-empty --max-time=40 --tries=3 > /dev/null 2>&1

    # Latest application errors, readable without digging through logs (File Manager → incoming/last-errors.txt).
    log="$(ls -t "$APP_DIR"/shared/storage/logs/laravel*.log 2>/dev/null | head -n 1)"
    if [[ -n "$log" && "$log" -nt "$INCOMING/last-errors.txt" ]]; then
        { echo "Latest errors from $(basename "$log") (newest at the bottom):"; grep -A 12 '\.ERROR:' "$log" | tail -n 80; } > "$INCOMING/last-errors.txt" 2>/dev/null
    fi

    stamp="$APP_DIR/shared/backups/.last-backup"
    if [[ ! -f "$stamp" || -n "$(find "$stamp" -mmin +1440 2>/dev/null)" ]] && [[ "$(date +%H)" -ge 2 ]]; then
        touch "$stamp"
        BACKUP_DIR="$APP_DIR/shared/backups" bash "$APP_DIR/current/deploy/scripts/backup.sh" > "$APP_DIR/shared/backups/backup-log.txt" 2>&1
    fi
fi
