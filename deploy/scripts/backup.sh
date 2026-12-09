#!/usr/bin/env bash
# Back up the Mega Inspire database (PostgreSQL: pg_dump custom format; MySQL/MariaDB: gzipped mysqldump)
# and uploaded files (storage/app, which
# includes the private partner documents). Runs daily from /etc/cron.d/megainspire and before migrations.
#
#   backup.sh            # database + files
#   backup.sh --db-only  # database only
#
# Keeps RETENTION_DAYS days locally. Copy backups OFF the server too (e.g. rclone/S3 with encryption):
# set BACKUP_GPG_RECIPIENT to encrypt each file with that public key before it is stored.
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/megainspire}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/megainspire}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
ENV_FILE="$APP_DIR/shared/.env"
STAMP="$(date +%Y%m%d-%H%M%S)"

env_value() { grep -E "^$1=" "$ENV_FILE" | tail -n1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }

umask 077
mkdir -p "$BACKUP_DIR"

encrypt() {
    if [[ -n "${BACKUP_GPG_RECIPIENT:-}" ]]; then
        gpg --batch --yes --trust-model always -r "$BACKUP_GPG_RECIPIENT" -o "$1.gpg" -e "$1" && rm -f "$1"
    fi
}

case "$(env_value DB_CONNECTION)" in
    mysql | mariadb)
        DB_FILE="$BACKUP_DIR/db-$STAMP.sql.gz"
        # --no-tablespaces: shared hosting users lack the PROCESS privilege.
        MYSQL_PWD="$(env_value DB_PASSWORD)" mysqldump --single-transaction --quick --no-tablespaces --routines \
            -h "$(env_value DB_HOST)" -P "$(env_value DB_PORT)" -u "$(env_value DB_USERNAME)" "$(env_value DB_DATABASE)" | gzip > "$DB_FILE"
        ;;
    *)
        DB_FILE="$BACKUP_DIR/db-$STAMP.dump"
        PGPASSWORD="$(env_value DB_PASSWORD)" pg_dump -Fc --no-owner \
            -h "$(env_value DB_HOST)" -p "$(env_value DB_PORT)" -U "$(env_value DB_USERNAME)" "$(env_value DB_DATABASE)" > "$DB_FILE"
        ;;
esac
encrypt "$DB_FILE"
echo "Database backup: $DB_FILE"

if [[ "${1:-}" != "--db-only" ]]; then
    FILES="$BACKUP_DIR/files-$STAMP.tar.gz"
    tar -czf "$FILES" -C "$APP_DIR/shared/storage" app
    encrypt "$FILES"
    echo "Files backup: $FILES"
fi

find "$BACKUP_DIR" -maxdepth 1 -type f \( -name 'db-*' -o -name 'files-*' \) -mtime +"$RETENTION_DAYS" -delete
