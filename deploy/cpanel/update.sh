#!/usr/bin/env bash
# Deploy a release archive on cPanel hosting (first deploy and every update). Run in cPanel → Terminal:
#
#   bash update.sh ~/megainspire-release-XXXX.tar.gz [--seed]
#
# Uses the deploy script shipped INSIDE the archive (so every release deploys itself the same way):
# new folder in ~/megainspire/releases, shared .env and uploads linked, database backed up before
# changes, migrations, caches, the go-live readiness check, then an instant switch. If anything
# fails, the live site is left as it was. --seed only on the first deploy.
set -euo pipefail

ARCHIVE="${1:-}"
shift || true
[[ -n "$ARCHIVE" && -f "$ARCHIVE" ]] || {
    echo "Usage: bash update.sh /path/to/megainspire-release-XXXX.tar.gz [--seed]" >&2
    exit 2
}

APP_DIR="${APP_DIR:-$HOME/megainspire}"
[[ -f "$APP_DIR/shared/deploy.conf" ]] || {
    echo "Run deploy/cpanel/setup.sh first." >&2
    exit 1
}
# shellcheck source=/dev/null
source "$APP_DIR/shared/deploy.conf"

ARCHIVE="$(cd "$(dirname "$ARCHIVE")" && pwd)/$(basename "$ARCHIVE")"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
tar -xzf "$ARCHIVE" -C "$tmp" ./deploy/scripts

APP_DIR="$APP_DIR" PHP_BIN="$PHP_BIN" RELOAD_SERVICES=0 bash "$tmp/deploy/scripts/deploy.sh" --archive "$ARCHIVE" "$@"

echo "Deployed. You can delete $ARCHIVE now."
