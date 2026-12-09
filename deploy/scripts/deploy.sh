#!/usr/bin/env bash
# Zero-downtime release for Mega Inspire. Run on the server as the deploy user:
#
#   deploy.sh --archive /tmp/megainspire-release.tar.gz [--seed]   # built by CI (vendor + public/build included)
#   deploy.sh --git <branch|tag|commit> [--seed]                    # clones REPO_URL and builds on the server
#
# Steps: unpack into releases/<timestamp> → link shared .env and storage → install/build if needed →
# back up the database → migrate → cache config/routes/views → readiness check → switch the "current"
# symlink atomically → reload PHP-FPM and restart queue workers → keep the last KEEP_RELEASES releases.
# If anything fails before the switch, the live site is untouched. Roll back with rollback.sh.
#
# --seed runs the (create-only) seeders: use it on the first deploy to create roles, settings,
# divisions and the first Super Admin from INSPIREONE_ADMIN_* in shared/.env.
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/megainspire}"
export APP_DIR # read by backup.sh
KEEP_RELEASES="${KEEP_RELEASES:-5}"
REPO_URL="${REPO_URL:-}"
SKIP_BACKUP="${SKIP_BACKUP:-0}"
SKIP_CHECK="${SKIP_CHECK:-0}"
SUDO="${SUDO:-sudo -n}"
# cPanel / shared hosting: PHP_BIN picks the PHP version (e.g. /opt/cpanel/ea-php83/root/usr/bin/php);
# RELOAD_SERVICES=0 skips the PHP-FPM / Supervisor reloads that need root.
PHP="${PHP_BIN:-php}"
RELOAD_SERVICES="${RELOAD_SERVICES:-1}"

ARCHIVE="" GIT_REF="" SEED=0
while [[ $# -gt 0 ]]; do
    case "$1" in
        --archive) ARCHIVE="$2"; shift 2 ;;
        --git) GIT_REF="$2"; shift 2 ;;
        --seed) SEED=1; shift ;;
        -h|--help) sed -n '2,16p' "$0"; exit 0 ;;
        *) echo "Unknown option: $1" >&2; exit 2 ;;
    esac
done
[[ -n "$ARCHIVE" || -n "$GIT_REF" ]] || { echo "Give --archive <file> or --git <ref>." >&2; exit 2; }
[[ -f "$APP_DIR/shared/.env" ]] || { echo "Missing $APP_DIR/shared/.env (run provision.sh first)." >&2; exit 1; }

log() { printf '\033[1;35m==> %s\033[0m\n' "$*"; }
RELEASE="$APP_DIR/releases/$(date +%Y%m%d%H%M%S)"
cleanup_failed() {
    echo "Deploy failed — the live release was not changed. Removing $RELEASE" >&2
    rm -rf "$RELEASE"
}
trap cleanup_failed ERR

log "Unpacking release $(basename "$RELEASE")"
mkdir -p "$RELEASE"
if [[ -n "$ARCHIVE" ]]; then
    tar -xzf "$ARCHIVE" -C "$RELEASE"
else
    [[ -n "$REPO_URL" ]] || { echo "Set REPO_URL for --git deploys." >&2; false; }
    git clone --quiet --depth 1 --branch "$GIT_REF" "$REPO_URL" "$RELEASE" 2>/dev/null \
        || { git clone --quiet "$REPO_URL" "$RELEASE" && git -C "$RELEASE" checkout --quiet "$GIT_REF"; }
    git -C "$RELEASE" rev-parse HEAD > "$RELEASE/REVISION"
    rm -rf "$RELEASE/.git"
fi
cd "$RELEASE"

log "Linking shared files"
ln -sfn "$APP_DIR/shared/.env" .env
rm -rf storage
ln -sfn "$APP_DIR/shared/storage" storage
mkdir -p bootstrap/cache
chmod -R g+w bootstrap/cache

if [[ ! -f vendor/autoload.php ]]; then
    log "Composer install"
    "$PHP" "$(command -v composer)" install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist
fi
if [[ ! -f public/build/manifest.json ]]; then
    log "Building assets"
    npm ci --no-audit --no-fund
    npm run build
    rm -rf node_modules
fi

"$PHP" artisan storage:link --force

if [[ "$SKIP_BACKUP" != "1" ]] && "$PHP" artisan migrate:status --pending 2>/dev/null | grep -q Pending; then
    log "Pending migrations — backing up the database first"
    BACKUP_DIR="$APP_DIR/shared/backups" bash "$RELEASE/deploy/scripts/backup.sh" --db-only
fi

log "Migrating"
"$PHP" artisan migrate --force
if [[ "$SEED" == "1" ]]; then
    log "Seeding (create-only)"
    "$PHP" artisan db:seed --force
fi

log "Caching"
"$PHP" artisan optimize
"$PHP" artisan filament:optimize

if [[ "$SKIP_CHECK" != "1" ]]; then
    log "Go-live readiness check"
    "$PHP" artisan inspireone:check
fi

log "Switching to the new release"
trap - ERR
ln -sfn "$RELEASE" "$APP_DIR/current.tmp"
mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"

if [[ "$RELOAD_SERVICES" == "1" ]]; then
    $SUDO /usr/bin/systemctl reload php8.3-fpm || echo "Warning: could not reload PHP-FPM (OPcache may serve the old release until it restarts)." >&2
fi
"$PHP" artisan queue:restart
if [[ "$RELOAD_SERVICES" == "1" ]]; then
    $SUDO /usr/bin/supervisorctl start 'megainspire-queue:*' >/dev/null 2>&1 || true
fi

log "Removing old releases (keeping ${KEEP_RELEASES})"
ls -1dt "$APP_DIR"/releases/*/ | tail -n +"$((KEEP_RELEASES + 1))" | xargs -r rm -rf

echo "Live: $(basename "$RELEASE")$( [[ -f REVISION ]] && echo " ($(cut -c1-12 REVISION))")"
