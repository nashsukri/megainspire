#!/usr/bin/env bash
# Issue a Let's Encrypt certificate and switch Nginx to the HTTPS site. Run as root after DNS points here:
#
#   sudo DOMAIN=megainspire.com.my LETSENCRYPT_EMAIL=you@example.com bash enable-https.sh
#
# Renewals are automatic (certbot's systemd timer); Nginx is reloaded after each renewal.
set -euo pipefail

DOMAIN="${DOMAIN:-megainspire.com.my}"
WWW_DOMAIN="${WWW_DOMAIN:-www.${DOMAIN}}"
APP_DIR="${APP_DIR:-/var/www/megainspire}"
KIT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[[ $EUID -eq 0 ]] || { echo "Run as root (sudo)." >&2; exit 1; }
[[ -n "${LETSENCRYPT_EMAIL:-}" ]] || { echo "Set LETSENCRYPT_EMAIL (expiry notices go there)." >&2; exit 1; }

for host in "$DOMAIN" "$WWW_DOMAIN"; do
    getent hosts "$host" >/dev/null || { echo "DNS for $host does not resolve yet." >&2; exit 1; }
done

if [[ ! -f /etc/letsencrypt/live/${DOMAIN}/fullchain.pem ]]; then
    certbot certonly --webroot -w /var/www/letsencrypt -d "$DOMAIN" -d "$WWW_DOMAIN" \
        --email "$LETSENCRYPT_EMAIL" --agree-tos --no-eff-email --non-interactive
fi

SITE=/etc/nginx/sites-available/megainspire
cp -f "$SITE" "$SITE.before-https" 2>/dev/null || true
sed -e "s|__DOMAIN__|${DOMAIN}|g" -e "s|__WWW_DOMAIN__|${WWW_DOMAIN}|g" -e "s|__APP_DIR__|${APP_DIR}|g" \
    "$KIT_DIR/nginx/megainspire.conf" > "$SITE"
# Servers without IPv6 cannot bind [::] — drop those listen lines there.
[[ -f /proc/net/if_inet6 ]] || sed -i '/listen \[::\]/d' "$SITE"
if ! nginx -t; then
    echo "The HTTPS configuration failed Nginx's test; restoring the previous site." >&2
    [[ -f "$SITE.before-https" ]] && mv -f "$SITE.before-https" "$SITE"
    exit 1
fi
systemctl reload nginx
rm -f "$SITE.before-https"

install -d /etc/letsencrypt/renewal-hooks/deploy
printf '#!/bin/sh\nsystemctl reload nginx\n' > /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh
chmod 0755 /etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh

echo "HTTPS enabled for https://${DOMAIN} (www redirects to it)."
