#!/usr/bin/env bash
# Point "current" back to the previous release (or a named one) and reload. Run as the deploy user:
#
#   rollback.sh                 # previous release
#   rollback.sh 20261209101500  # a specific release
#
# Database migrations are NOT reversed: migrations are additive, so the previous code keeps working.
# If a migration must be undone, restore the backup taken before it (shared/backups/) — ask first.
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/megainspire}"
SUDO="${SUDO:-sudo -n}"
PHP="${PHP_BIN:-php}"
RELOAD_SERVICES="${RELOAD_SERVICES:-1}"
CURRENT="$(basename "$(readlink -f "$APP_DIR/current")")"

if [[ -n "${1:-}" ]]; then
    TARGET="$1"
else
    TARGET="$(ls -1 "$APP_DIR/releases" | sort -r | grep -v -x "$CURRENT" | awk -v c="$CURRENT" '$0 < c' | head -n1)"
fi
[[ -n "$TARGET" && -d "$APP_DIR/releases/$TARGET" ]] || { echo "No release to roll back to." >&2; exit 1; }

echo "Rolling back: $CURRENT → $TARGET"
cd "$APP_DIR/releases/$TARGET"
"$PHP" artisan optimize >/dev/null
ln -sfn "$APP_DIR/releases/$TARGET" "$APP_DIR/current.tmp"
mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
if [[ "$RELOAD_SERVICES" == "1" ]]; then
    $SUDO /usr/bin/systemctl reload php8.3-fpm || echo "Warning: could not reload PHP-FPM." >&2
fi
"$PHP" artisan queue:restart
echo "Live: $TARGET"
