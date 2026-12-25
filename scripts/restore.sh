#!/bin/sh
set -eu

# Run inside the `db` container:
#   docker compose exec -T db sh /scripts/restore.sh /backups/temudosen_YYYYMMDD_HHMMSS.sql.gz [target_db]

if [ "$#" -lt 1 ]; then
    echo "Usage: sh /scripts/restore.sh <backup_file.sql.gz> [target_db_name]" >&2
    exit 1
fi

BACKUP_FILE="$1"
TARGET_DB="${2:-temudosen_restore_test}"
DB_USER="root"
DB_PASS="${MARIADB_ROOT_PASSWORD:-}"

if [ ! -f "$BACKUP_FILE" ]; then
    echo "ERROR: Backup file not found: ${BACKUP_FILE}" >&2
    exit 1
fi

if [ -z "$DB_PASS" ]; then
    echo "ERROR: MARIADB_ROOT_PASSWORD is not set." >&2
    exit 1
fi

# Reject unsafe database identifiers
case "$TARGET_DB" in
    *[!A-Za-z0-9_]*|"")
        echo "ERROR: Invalid target database name: ${TARGET_DB}" >&2
        exit 1
        ;;
esac

echo "Verifying archive integrity: ${BACKUP_FILE}"
gzip -t "${BACKUP_FILE}"

echo "Preparing target database '${TARGET_DB}'..."
mariadb --host=127.0.0.1 --user="${DB_USER}" --password="${DB_PASS}" \
    -e "CREATE DATABASE IF NOT EXISTS \`${TARGET_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

echo "Restoring '${BACKUP_FILE}' into '${TARGET_DB}'..."
gunzip -c "${BACKUP_FILE}" | mariadb --host=127.0.0.1 --user="${DB_USER}" --password="${DB_PASS}" "${TARGET_DB}"

echo "Restore completed. Table list in '${TARGET_DB}':"
mariadb --host=127.0.0.1 --user="${DB_USER}" --password="${DB_PASS}" "${TARGET_DB}" \
    -e "SHOW TABLES;"
