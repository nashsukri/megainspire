#!/usr/bin/env bash
# One-time set-up of Mega Inspire on cPanel hosting. Run in cPanel → Terminal (or SSH) as your
# cPanel user — no root needed:
#
#   DOMAIN=megainspire.com.my bash setup.sh
#
# Creates ~/megainspire/{releases,shared}, shared/.env (from env.cpanel.example, with a new APP_KEY),
# finds PHP 8.3, and points the website folder (DOCROOT, default ~/public_html) at the app's public/
# folder. An existing website folder is MOVED aside (renamed), never deleted. Safe to re-run.
#
# Options (environment variables):
#   DOCROOT=~/public_html     the folder cPanel serves for the domain
#   LINK_DOCROOT=0            don't touch DOCROOT (you set the document root in cPanel → Domains instead)
#   PHP_BIN=/path/to/php      skip PHP auto-detection
set -euo pipefail

DOMAIN="${DOMAIN:-megainspire.com.my}"
APP_DIR="${APP_DIR:-$HOME/megainspire}"
DOCROOT="${DOCROOT:-$HOME/public_html}"
LINK_DOCROOT="${LINK_DOCROOT:-1}"
KIT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

log() { printf '\n\033[1;35m==> %s\033[0m\n' "$*"; }
fail() {
    echo "Error: $*" >&2
    exit 1
}

log "Finding PHP 8.3+"
if [[ -z "${PHP_BIN:-}" ]]; then
    for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php \
        /opt/alt/php83/usr/bin/php /opt/alt/php84/usr/bin/php /usr/local/bin/php "$(command -v php || true)"; do
        [[ -n "$candidate" && -x "$candidate" ]] || continue
        if "$candidate" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' 2>/dev/null; then
            PHP_BIN="$candidate"
            break
        fi
    done
fi
[[ -n "${PHP_BIN:-}" ]] || fail "PHP 8.3 not found. In cPanel → MultiPHP Manager (or Select PHP Version) choose PHP 8.3, then run again (or set PHP_BIN)."
echo "PHP: $PHP_BIN ($("$PHP_BIN" -r 'echo PHP_VERSION;'))"

missing=()
for ext in pdo_mysql mbstring intl gd zip bcmath exif fileinfo openssl tokenizer xml ctype dom curl filter libxml; do
    "$PHP_BIN" -r "exit(extension_loaded('$ext') ? 0 : 1);" || missing+=("$ext")
done
if ((${#missing[@]})); then
    fail "PHP extensions missing: ${missing[*]}. Enable them in cPanel → Select PHP Version (Extensions) or ask your host, then run again."
fi
"$PHP_BIN" -r 'exit(function_exists("imagewebp") ? 0 : 1);' || echo "Warning: GD has no WebP support; uploaded images will not get faster WebP versions." >&2
for cmd in mysqldump gzip tar; do
    command -v "$cmd" >/dev/null || echo "Warning: '$cmd' not found; database backups by script will not work (use cPanel → Backup)." >&2
done

log "Folders"
mkdir -p "$APP_DIR/releases" "$APP_DIR/shared/backups"
for dir in app/public app/private framework/cache/data framework/sessions framework/views logs; do
    mkdir -p "$APP_DIR/shared/storage/$dir"
done
chmod 700 "$APP_DIR/shared/backups"

log "Settings file (shared/.env)"
ENV_FILE="$APP_DIR/shared/.env"
if [[ -f "$ENV_FILE" ]]; then
    echo "Keeping the existing $ENV_FILE"
else
    sed -e "s|__DOMAIN__|${DOMAIN}|g" "$KIT_DIR/env.cpanel.example" > "$ENV_FILE"
    sed -i "s|^APP_KEY=.*|APP_KEY=base64:$("$PHP_BIN" -r 'echo base64_encode(random_bytes(32));')|" "$ENV_FILE"
    echo "Created $ENV_FILE"
fi
chmod 600 "$ENV_FILE"

cat > "$APP_DIR/shared/deploy.conf" <<CONF
# Used by deploy/cpanel/update.sh
PHP_BIN="$PHP_BIN"
CONF

if [[ "$LINK_DOCROOT" == "1" ]]; then
    log "Website folder ($DOCROOT → $APP_DIR/current/public)"
    if [[ -L "$DOCROOT" ]]; then
        echo "Already a link: $DOCROOT → $(readlink "$DOCROOT")"
    else
        if [[ -e "$DOCROOT" ]]; then
            aside="${DOCROOT}.before-megainspire-$(date +%Y%m%d%H%M%S)"
            mv "$DOCROOT" "$aside"
            echo "Moved the old website folder to $aside (nothing was deleted)."
        fi
        ln -s "$APP_DIR/current/public" "$DOCROOT"
        echo "Linked $DOCROOT → $APP_DIR/current/public (it starts working after the first deploy)."
    fi
fi

log "Done"
if [[ "${CRON_MODE:-0}" == "1" ]]; then
    echo "Set-up complete. Next: fill in $ENV_FILE, then put the release .tar.gz into $APP_DIR/incoming/."
    exit 0
fi
cat <<NEXT
Next:
  1. Edit $ENV_FILE (cPanel → File Manager, show hidden files): DB_DATABASE, DB_USERNAME, DB_PASSWORD,
     MAIL_PASSWORD, INSPIREONE_ADMIN_EMAIL / INSPIREONE_ADMIN_PASSWORD (first deploy only).
  2. Upload the release (megainspire-release-*.tar.gz from GitHub Actions → "Package release") to $HOME and run:
       bash $KIT_DIR/update.sh ~/megainspire-release-XXXX.tar.gz --seed
  3. cPanel → Cron Jobs: add these three lines
       * * * * * cd $APP_DIR/current && $PHP_BIN artisan schedule:run >/dev/null 2>&1
       * * * * * cd $APP_DIR/current && $PHP_BIN artisan queue:work --stop-when-empty --max-time=50 --tries=3 >/dev/null 2>&1
       30 2 * * * APP_DIR=$APP_DIR BACKUP_DIR=$APP_DIR/shared/backups bash $APP_DIR/current/deploy/scripts/backup.sh >/dev/null 2>&1
  4. cPanel → Domains: turn on "Force HTTPS Redirect" (after SSL/TLS Status shows a valid certificate).
NEXT
