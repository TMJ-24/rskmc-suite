#!/bin/sh
set -e

SCHEDULE="${BACKUP_SCHEDULE:-0 2 * * *}"

# crond starts jobs with an empty environment: save ours for backup.sh.
export -p | grep -E 'export (DB_|BACKUP_|AWS_|TZ=)' > /etc/backup.env

echo "$SCHEDULE /usr/local/bin/backup.sh >> /proc/1/fd/1 2>> /proc/1/fd/2" > /etc/crontabs/root
echo "Backups scheduled: '$SCHEDULE' ($TZ), keeping ${BACKUP_KEEP_DAYS:-14} days locally."
[ -n "$BACKUP_S3_URI" ] && echo "Off-site copies go to $BACKUP_S3_URI"

if [ "${1:-}" = "now" ]; then
    exec /usr/local/bin/backup.sh
fi

exec crond -f -l 8
