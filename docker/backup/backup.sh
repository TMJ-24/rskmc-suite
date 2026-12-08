#!/bin/sh
# Dumps the database into the app's backups folder (so it appears on the
# Backup page), prunes old dumps, and optionally copies to S3 and pings a
# heartbeat URL. Any failure exits non-zero and skips the heartbeat, so a
# monitor such as healthchecks.io alerts you.
set -eu

[ -f /etc/backup.env ] && . /etc/backup.env

DIR=/storage/app/backups
FILE="rskmc-backup-$(date +%Y%m%d-%H%M%S).sql"
TMP="$DIR/.$FILE.partial"

mkdir -p "$DIR"
echo "[backup] $(date -Iseconds) dumping ${DB_DATABASE} -> $FILE"

MYSQL_PWD="$DB_PASSWORD" mariadb-dump \
    --host="$DB_HOST" --port="${DB_PORT:-3306}" --user="$DB_USERNAME" \
    --single-transaction --routines --triggers --no-tablespaces \
    "$DB_DATABASE" > "$TMP"

# Drop MariaDB's "sandbox mode" first line so Oracle's mysql client can restore it.
sed -i '1{/^\/\*M!999999/d}' "$TMP"
mv "$TMP" "$DIR/$FILE"
chown 82:82 "$DIR/$FILE"   # www-data in the app image, so the Backup page can delete it
echo "[backup] wrote $(du -h "$DIR/$FILE" | cut -f1)"

if [ -n "${BACKUP_S3_URI:-}" ]; then
    aws s3 cp --only-show-errors "$DIR/$FILE" "${BACKUP_S3_URI%/}/$FILE"
    echo "[backup] copied to ${BACKUP_S3_URI%/}/$FILE"
fi

find "$DIR" -maxdepth 1 -name 'rskmc-backup-*.sql' -mtime +"${BACKUP_KEEP_DAYS:-14}" -print -delete \
    | sed 's/^/[backup] pruned /'

if [ -n "${BACKUP_HEARTBEAT_URL:-}" ]; then
    wget -q -O /dev/null "$BACKUP_HEARTBEAT_URL" || echo "[backup] heartbeat ping failed" >&2
fi

echo "[backup] done"
