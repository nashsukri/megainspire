#!/usr/bin/env bash
# First-time set-up inside the dev container: .env, dependencies, database, assets.
# Safe to re-run (VS Code: "Dev Containers: Rebuild Container", or run it by hand).
set -euo pipefail
cd "$(dirname "$0")/.."

set_env() { # set_env KEY VALUE — only fills a key that is missing or empty
    if grep -qE "^$1=.+" .env; then return; fi
    if grep -qE "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}

if [[ ! -f .env ]]; then
    cp .env.example .env
    sed -i 's|^SEED_DEMO_DATA=false|SEED_DEMO_DATA=true|' .env # labelled "Demo:" content for local previews
    echo "Created .env from .env.example"
fi
set_env DB_PASSWORD megainspire
set_env INSPIREONE_ADMIN_EMAIL admin@megainspire.test
set_env INSPIREONE_ADMIN_PASSWORD 'ChangeMe-Local-123!'

composer install --no-interaction --no-progress
npm ci --no-audit --no-fund

grep -qE '^APP_KEY=.+' .env || php artisan key:generate --no-interaction

for _ in $(seq 1 30); do pg_isready -h 127.0.0.1 -U megainspire -q && break; sleep 1; done
php artisan migrate --seed --force
php artisan storage:link --force >/dev/null
npm run build

cat <<'DONE'

Mega Inspire is ready.
  Run the site:  composer run dev   (or Terminal → Run Task → "Dev: site + Vite + queue")
  Website:       http://localhost:8000      InspireONE: http://localhost:8000/admin
  Admin login:   values of INSPIREONE_ADMIN_EMAIL / INSPIREONE_ADMIN_PASSWORD in .env (local only)
  Tests:         php artisan test · npm test · npm run lint
DONE
