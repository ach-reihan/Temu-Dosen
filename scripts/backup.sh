#!/bin/sh
set -eu

# Run inside the `db` container:
#   docker compose exec -T db sh /scripts/backup.sh

BACKUP_DIR="${BACKUP_DIR:-/backups}"
DB_NAME="${MARIADB_DATABASE:-temudosen}"
DB_USER="root"
DB_PASS="${MARIADB_ROOT_PASSWORD:-}"
RETENTION_DAYS="${RETENTION_DAYS:-7}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
OUT_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

if [ -z "$DB_PASS" ]; then
    echo "ERROR: MARIADB_ROOT_PASSWORD is not set." >&2
    exit 1
fi

mkdir -p "$BACKUP_DIR"

echo "Starting backup of database '${DB_NAME}' -> ${OUT_FILE}"

mariadb-dump \
    --host=127.0.0.1 \
    --user="${DB_USER}" \
    --password="${DB_PASS}" \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    "${DB_NAME}" | gzip -c > "${OUT_FILE}"

if [ ! -s "${OUT_FILE}" ]; then
    echo "ERROR: Backup file is empty: ${OUT_FILE}" >&2
    rm -f "${OUT_FILE}"
    exit 1
fi

gzip -t "${OUT_FILE}"

echo "Backup completed and verified: ${OUT_FILE}"

# Remove backups older than RETENTION_DAYS days
find "$BACKUP_DIR" -type f -name "${DB_NAME}_*.sql.gz" -mtime +"${RETENTION_DAYS}" -delete
echo "Retention cleanup complete (kept last ${RETENTION_DAYS} days)."
