#!/usr/bin/env bash
set -euo pipefail

# Create an encrypted AES-256-CBC backup archive containing DB dump, media files, and config manifest.
# Requires BACKUP_ENCRYPTION_KEY_FILE pointing to a chmod 600 passphrase file stored outside public/.
# Usage: scripts/ops/backup-offhost.sh <app-root> <backup-output-dir>

APP_ROOT="${1:-}"
BACKUP_DIR="${2:-}"

if [[ -z "${APP_ROOT}" || -z "${BACKUP_DIR}" ]]; then
    echo "Usage: $0 <app-root> <backup-output-dir>" >&2
    exit 1
fi

if [[ -z "${BACKUP_ENCRYPTION_KEY_FILE:-}" || ! -f "${BACKUP_ENCRYPTION_KEY_FILE}" ]]; then
    echo "BACKUP_ENCRYPTION_KEY_FILE must point to a readable passphrase file." >&2
    exit 1
fi

ENV_FILE="${APP_ROOT}/.env"
if [[ ! -f "${ENV_FILE}" ]]; then
    echo "Missing .env file at ${ENV_FILE}" >&2
    exit 1
fi

read_env() {
    local key="$1"
    local val
    val="$(grep -E "^${key}=" "${ENV_FILE}" | tail -n 1 | cut -d'=' -f2- || true)"
    val="${val%\"}"
    val="${val#\"}"
    val="${val%\'}"
    val="${val#\'}"
    printf '%s' "${val}"
}

DB_CONNECTION="$(read_env DB_CONNECTION)"
DB_HOST="$(read_env DB_HOST)"
DB_PORT="$(read_env DB_PORT)"
DB_DATABASE="$(read_env DB_DATABASE)"
DB_USERNAME="$(read_env DB_USERNAME)"
DB_PASSWORD="$(read_env DB_PASSWORD)"

mkdir -p "${BACKUP_DIR}"
TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
WORK_DIR="$(mktemp -d)"
trap 'rm -rf "${WORK_DIR}"' EXIT

mkdir -p "${WORK_DIR}/db" "${WORK_DIR}/media" "${WORK_DIR}/config"

# 1. Database dump
if [[ "${DB_CONNECTION}" == "mysql" ]]; then
    MYSQL_PWD="${DB_PASSWORD}" mysqldump \
        --host="${DB_HOST:-127.0.0.1}" \
        --port="${DB_PORT:-3306}" \
        --user="${DB_USERNAME}" \
        --single-transaction \
        --quick \
        --routines \
        --triggers \
        "${DB_DATABASE}" > "${WORK_DIR}/db/database.sql"
elif [[ "${DB_CONNECTION}" == "sqlite" ]]; then
    SQLITE_PATH="${DB_DATABASE:-${APP_ROOT}/database/database.sqlite}"
    if [[ ! -f "${SQLITE_PATH}" ]]; then
        echo "SQLite database file not found: ${SQLITE_PATH}" >&2
        exit 1
    fi
    cp "${SQLITE_PATH}" "${WORK_DIR}/db/database.sqlite"
else
    echo "Unsupported DB_CONNECTION '${DB_CONNECTION}'." >&2
    exit 1
fi

# 2. Private media files (matches config/filesystems.php 'media' disk)
MEDIA_DIR="${APP_ROOT}/storage/app/private/media"
MEDIA_COUNT=0
if [[ -d "${MEDIA_DIR}" ]]; then
    cp -a "${MEDIA_DIR}/." "${WORK_DIR}/media/" 2>/dev/null || true
    MEDIA_COUNT="$(find "${WORK_DIR}/media" -type f | wc -l | tr -d ' ')"
fi

# 3. Encrypted config backup (.env included inside the encrypted bundle)
cp "${ENV_FILE}" "${WORK_DIR}/config/.env"

cat > "${WORK_DIR}/manifest.txt" <<EOF
backup_timestamp_utc=${TIMESTAMP}
db_connection=${DB_CONNECTION}
media_file_count=${MEDIA_COUNT}
EOF

BASE_NAME="ver-backup-${TIMESTAMP}.tar.gz.enc"
ARCHIVE_PATH="${BACKUP_DIR}/${BASE_NAME}"

tar -C "${WORK_DIR}" -czf - . | openssl enc -aes-256-cbc -pbkdf2 -iter 600000 -salt \
    -pass "file:${BACKUP_ENCRYPTION_KEY_FILE}" \
    -out "${ARCHIVE_PATH}"

(cd "${BACKUP_DIR}" && sha256sum "${BASE_NAME}" > "${BASE_NAME}.sha256")

# Optional off-host upload hook (e.g., rclone copy / aws s3 cp / rsync)
if [[ -n "${OFFHOST_SYNC_CMD:-}" ]]; then
    echo "Running off-host sync..."
    eval "${OFFHOST_SYNC_CMD}"
fi

echo "Encrypted backup created: ${ARCHIVE_PATH}"
echo "Checksum file:            ${ARCHIVE_PATH}.sha256"
echo "Media files backed up:    ${MEDIA_COUNT}"
