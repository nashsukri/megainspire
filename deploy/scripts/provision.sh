#!/usr/bin/env bash
# One-time server setup for Mega Inspire on a fresh Ubuntu 24.04 LTS server. Run as root:
#
#   sudo DOMAIN=megainspire.com.my bash provision.sh
#
# Safe to re-run: every step checks before it changes anything. It never deletes data.
# Installs: Nginx, PHP 8.3-FPM, PostgreSQL 16, Node.js 22, Composer, Supervisor, Certbot, UFW firewall.
# Creates: the "deploy" user, /var/www/megainspire/{releases,shared}, the database and its user,
# shared/.env (from deploy/env.production.example) with a generated database password.
set -euo pipefail

DOMAIN="${DOMAIN:-megainspire.com.my}"
WWW_DOMAIN="${WWW_DOMAIN:-www.${DOMAIN}}"
APP_DIR="${APP_DIR:-/var/www/megainspire}"
DEPLOY_USER="${DEPLOY_USER:-deploy}"
DB_NAME="${DB_NAME:-megainspire}"
DB_USER="${DB_USER:-megainspire}"
NODE_MAJOR="${NODE_MAJOR:-22}"
SKIP_FIREWALL="${SKIP_FIREWALL:-0}"
KIT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

log() { printf '\n\033[1;35m==> %s\033[0m\n' "$*"; }
render() { sed -e "s|__DOMAIN__|${DOMAIN}|g" -e "s|__WWW_DOMAIN__|${WWW_DOMAIN}|g" -e "s|__APP_DIR__|${APP_DIR}|g" "$1"; }
# Servers without IPv6 cannot bind [::] — drop those listen lines there.
render_nginx() { if [[ -f /proc/net/if_inet6 ]]; then render "$1"; else render "$1" | sed '/listen \[::\]/d'; fi; }

[[ $EUID -eq 0 ]] || { echo "Run as root (sudo)." >&2; exit 1; }
. /etc/os-release
[[ "${VERSION_ID:-}" == "24.04" ]] || echo "Warning: tested on Ubuntu 24.04; this is ${PRETTY_NAME:-unknown}." >&2

log "System packages"
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -y -q ca-certificates curl gnupg git unzip acl rsync cron ufw unattended-upgrades \
    nginx supervisor certbot postgresql postgresql-contrib \
    php8.3-fpm php8.3-cli php8.3-pgsql php8.3-intl php8.3-mbstring php8.3-gd php8.3-zip php8.3-xml \
    php8.3-curl php8.3-bcmath php8.3-opcache php8.3-readline composer
timedatectl set-timezone Asia/Kuala_Lumpur 2>/dev/null || ln -sf /usr/share/zoneinfo/Asia/Kuala_Lumpur /etc/localtime

if ! command -v node >/dev/null || [[ "$(node -v | sed 's/^v\([0-9]*\).*/\1/')" -lt 20 ]]; then
    log "Node.js ${NODE_MAJOR} (NodeSource)"
    install -d -m 0755 /etc/apt/keyrings
    curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
    echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_${NODE_MAJOR}.x nodistro main" > /etc/apt/sources.list.d/nodesource.list
    apt-get update -q && apt-get install -y -q nodejs
fi

log "Deploy user and directories"
id "$DEPLOY_USER" >/dev/null 2>&1 || adduser --disabled-password --gecos "Mega Inspire deploy" "$DEPLOY_USER"
usermod -aG www-data "$DEPLOY_USER"
install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" -m 0755 "$APP_DIR" "$APP_DIR/releases" "$APP_DIR/shared"
for dir in storage storage/app storage/app/public storage/app/private storage/framework storage/framework/cache \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs; do
    install -d -o "$DEPLOY_USER" -g www-data -m 2775 "$APP_DIR/shared/$dir"
done
# PHP (www-data) may write storage; new files stay group-writable for the deploy user.
setfacl -R -m u:www-data:rwX -m u:"$DEPLOY_USER":rwX "$APP_DIR/shared/storage"
setfacl -dR -m u:www-data:rwX -m u:"$DEPLOY_USER":rwX "$APP_DIR/shared/storage"
install -d -m 0755 /var/www/letsencrypt
install -d -o root -g root -m 0700 /var/backups/megainspire

log "PostgreSQL database"
systemctl enable --now postgresql
if ! sudo -u postgres psql -tAc "select 1 from pg_roles where rolname='${DB_USER}'" | grep -q 1; then
    DB_PASSWORD="$(openssl rand -base64 33 | tr -d '/+=' | cut -c1-32)"
    sudo -u postgres psql -v ON_ERROR_STOP=1 -c "create role \"${DB_USER}\" login password '${DB_PASSWORD}'"
    NEW_DB_PASSWORD="$DB_PASSWORD"
fi
sudo -u postgres psql -tAc "select 1 from pg_database where datname='${DB_NAME}'" | grep -q 1 \
    || sudo -u postgres createdb -O "$DB_USER" -E UTF8 "$DB_NAME"

log "Environment file (shared/.env)"
ENV_FILE="$APP_DIR/shared/.env"
if [[ ! -f "$ENV_FILE" ]]; then
    render "$KIT_DIR/env.production.example" > "$ENV_FILE"
    sed -i -e "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" -e "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" "$ENV_FILE"
    APP_KEY="base64:$(openssl rand -base64 32)"
    sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" "$ENV_FILE"
fi
if [[ -n "${NEW_DB_PASSWORD:-}" ]]; then
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${NEW_DB_PASSWORD}|" "$ENV_FILE"
fi
chown "$DEPLOY_USER":www-data "$ENV_FILE"
chmod 0640 "$ENV_FILE"

log "PHP-FPM"
install -m 0644 "$KIT_DIR/php/99-megainspire.ini" /etc/php/8.3/fpm/conf.d/99-megainspire.ini
install -m 0644 "$KIT_DIR/php/99-megainspire.ini" /etc/php/8.3/cli/conf.d/99-megainspire.ini
# The CLI (artisan, deploys) must see code changes immediately.
sed -i 's/^opcache.validate_timestamps = 0/opcache.validate_timestamps = 1/' /etc/php/8.3/cli/conf.d/99-megainspire.ini
render "$KIT_DIR/php/megainspire-pool.conf" > /etc/php/8.3/fpm/pool.d/megainspire.conf
# The package's default "www" pool is unused.
[[ -f /etc/php/8.3/fpm/pool.d/www.conf ]] && mv /etc/php/8.3/fpm/pool.d/www.conf /etc/php/8.3/fpm/pool.d/www.conf.disabled
php-fpm8.3 -t
systemctl enable php8.3-fpm
systemctl restart php8.3-fpm

log "Nginx"
install -m 0644 "$KIT_DIR/nginx/megainspire-ssl.conf" /etc/nginx/snippets/megainspire-ssl.conf
if [[ ! -f /etc/letsencrypt/live/${DOMAIN}/fullchain.pem ]]; then
    render_nginx "$KIT_DIR/nginx/megainspire-http.conf" > /etc/nginx/sites-available/megainspire
else
    render_nginx "$KIT_DIR/nginx/megainspire.conf" > /etc/nginx/sites-available/megainspire
fi
ln -sfn /etc/nginx/sites-available/megainspire /etc/nginx/sites-enabled/megainspire
rm -f /etc/nginx/sites-enabled/default
sed -i 's/^\s*# server_tokens off;/\tserver_tokens off;/' /etc/nginx/nginx.conf
nginx -t
systemctl enable nginx
systemctl reload-or-restart nginx

log "Queue worker, scheduler, backups"
render "$KIT_DIR/supervisor/megainspire.conf" > /etc/supervisor/conf.d/megainspire.conf
render "$KIT_DIR/cron/megainspire" > /etc/cron.d/megainspire
chmod 0644 /etc/cron.d/megainspire
install -m 0644 "$KIT_DIR/logrotate/megainspire" /etc/logrotate.d/megainspire
systemctl enable --now supervisor cron
# Workers start once the first release exists (deploy.sh).
supervisorctl reread >/dev/null && supervisorctl update >/dev/null || true

log "Limited sudo for the deploy user (reload services only)"
cat > /etc/sudoers.d/megainspire-deploy <<SUDO
${DEPLOY_USER} ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.3-fpm, /usr/bin/supervisorctl restart megainspire-queue\:*, /usr/bin/supervisorctl start megainspire-queue\:*
SUDO
chmod 0440 /etc/sudoers.d/megainspire-deploy
visudo -cf /etc/sudoers.d/megainspire-deploy

if [[ "$SKIP_FIREWALL" != "1" ]]; then
    log "Firewall (SSH, HTTP, HTTPS only)"
    ufw allow OpenSSH >/dev/null
    ufw allow 'Nginx Full' >/dev/null
    ufw --force enable
fi
dpkg-reconfigure -f noninteractive unattended-upgrades >/dev/null 2>&1 || true

log "Done"
cat <<NEXT
Server is ready. Next steps:
  1. Edit ${ENV_FILE}: MAIL_*, INSPIREONE_ADMIN_EMAIL / _PASSWORD (first deploy only), contact details.
  2. Add the deploy user's SSH key: /home/${DEPLOY_USER}/.ssh/authorized_keys
  3. Point DNS for ${DOMAIN} and ${WWW_DOMAIN} to this server, then run: sudo bash $(dirname "$0")/enable-https.sh
  4. First deploy (as ${DEPLOY_USER}): deploy.sh --archive release.tar.gz --seed   (or let GitHub Actions do it)
NEXT
