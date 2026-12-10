#!/usr/bin/env bash
set -euo pipefail

# Decrypt and restore a backup created by scripts/ops/backup-offhost.sh, measuring RTO elapsed time.
# Usage: scripts/ops/restore-backup.sh <backup.tar.gz.enc> <target-app-root> [--restore-env]

BACKUP_FILE="${1:-}"
APP_ROOT="${2:-}"
RESTORE_ENV="${3:-}"
PHP_BIN="${PHP_BIN:-php}"

if [[ -z "${BACKUP_FILE}" || -z "${APP_ROOT}" ]]; then
    echo "Usage: $0 <backup.tar.gz.enc> <target-app-root> [--restore-env]" >&2
    exit 1
fi

if [[ -z "${BACKUP_ENCRYPTION_KEY_FILE:-}" || ! -f "${BACKUP_ENCRYPTION_KEY_FILE}" ]]; then
    echo "BACKUP_ENCRYPTION_KEY_FILE must point to the decryption passphrase file." >&2
    exit 1
fi

START_TS="$(date +%s)"

if [[ -f "${BACKUP_FILE}.sha256" ]]; then
    (cd "$(dirname "${BACKUP_FILE}")" && sha256sum -c "$(basename "${BACKUP_FILE}").sha256")
fi

WORK_DIR="$(mktemp -d)"
trap 'rm -rf "${WORK_DIR}"' EXIT

openssl enc -d -aes-256-cbc -pbkdf2 -iter 600000 \
    -pass "file:${BACKUP_ENCRYPTION_KEY_FILE}" \
    -in "${BACKUP_FILE}" | tar -C "${WORK_DIR}" -xzf -

if [[ "${RESTORE_ENV}" == "--restore-env" && -f "${WORK_DIR}/config/.env" ]]; then
    cp "${WORK_DIR}/config/.env" "${APP_ROOT}/.env"
fi

ENV_FILE="${APP_ROOT}/.env"
if [[ ! -f "${ENV_FILE}" ]]; then
    echo "Target .env not found: ${ENV_FILE}" >&2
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

# 1. Restore database
if [[ "${DB_CONNECTION}" == "mysql" && -f "${WORK_DIR}/db/database.sql" ]]; then
    MYSQL_PWD="${DB_PASSWORD}" mysql \
        --host="${DB_HOST:-127.0.0.1}" \
        --port="${DB_PORT:-3306}" \
        --user="${DB_USERNAME}" \
        "${DB_DATABASE}" < "${WORK_DIR}/db/database.sql"
elif [[ "${DB_CONNECTION}" == "sqlite" && -f "${WORK_DIR}/db/database.sqlite" ]]; then
    SQLITE_PATH="${DB_DATABASE:-${APP_ROOT}/database/database.sqlite}"
    mkdir -p "$(dirname "${SQLITE_PATH}")"
    cp "${WORK_DIR}/db/database.sqlite" "${SQLITE_PATH}"
else
    echo "No compatible database backup found for DB_CONNECTION=${DB_CONNECTION}." >&2
    exit 1
fi

# 2. Restore private media files (matches config/filesystems.php 'media' disk)
MEDIA_DIR="${APP_ROOT}/storage/app/private/media"
mkdir -p "${MEDIA_DIR}"
if [[ -d "${WORK_DIR}/media" ]]; then
    cp -a "${WORK_DIR}/media/." "${MEDIA_DIR}/" 2>/dev/null || true
fi

# 3. Verify migrations & clear stale caches if artisan is available
if [[ -f "${APP_ROOT}/artisan" && "${SKIP_ARTISAN:-0}" != "1" ]]; then
    "${PHP_BIN}" "${APP_ROOT}/artisan" migrate --force --no-interaction
    "${PHP_BIN}" "${APP_ROOT}/artisan" optimize:clear
    "${PHP_BIN}" "${APP_ROOT}/artisan" ops:smoke-check
fi

END_TS="$(date +%s)"
ELAPSED="$((END_TS - START_TS))"

echo "Restore completed successfully in ${ELAPSED}s (RTO measurement)."
if [[ -f "${WORK_DIR}/manifest.txt" ]]; then
    cat "${WORK_DIR}/manifest.txt"
fi
