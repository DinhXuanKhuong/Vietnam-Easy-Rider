#!/usr/bin/env bash
set -euo pipefail

# Atomically roll back <deploy-root>/current to a previous release directory.
# Usage: scripts/ops/rollback-release.sh <deploy-root> [target-release-id] [smoke-base-url]

DEPLOY_ROOT="${1:-}"
TARGET_ID="${2:-}"
SMOKE_URL="${3:-}"
PHP_BIN="${PHP_BIN:-php}"

if [[ -z "${DEPLOY_ROOT}" ]]; then
    echo "Usage: $0 <deploy-root> [target-release-id] [smoke-base-url]" >&2
    exit 1
fi

RELEASES_DIR="${DEPLOY_ROOT}/releases"
CURRENT_LINK="${DEPLOY_ROOT}/current"
CURRENT_TARGET="$(readlink -f "${CURRENT_LINK}" 2>/dev/null || true)"

if [[ -n "${TARGET_ID}" ]]; then
    TARGET_DIR="${RELEASES_DIR}/${TARGET_ID}"
else
    TARGET_DIR=""
    while IFS= read -r candidate; do
        if [[ "${candidate}" != "${CURRENT_TARGET}" ]]; then
            TARGET_DIR="${candidate}"
            break
        fi
    done < <(ls -1dt "${RELEASES_DIR}"/* 2>/dev/null || true)
fi

if [[ -z "${TARGET_DIR}" || ! -d "${TARGET_DIR}" ]]; then
    echo "No valid rollback release directory found under ${RELEASES_DIR}." >&2
    exit 1
fi

echo "Rolling back ${CURRENT_LINK} -> ${TARGET_DIR}"
ln -sfn "${TARGET_DIR}" "${CURRENT_LINK}"

"${PHP_BIN}" "${TARGET_DIR}/artisan" optimize:clear
"${PHP_BIN}" "${TARGET_DIR}/artisan" config:cache
"${PHP_BIN}" "${TARGET_DIR}/artisan" route:cache
"${PHP_BIN}" "${TARGET_DIR}/artisan" view:cache
"${PHP_BIN}" "${TARGET_DIR}/artisan" up || true
"${PHP_BIN}" "${TARGET_DIR}/artisan" ops:smoke-check

if [[ -n "${SMOKE_URL}" ]]; then
    for path in "/up" "/en/" "/vi/" "/sitemap.xml"; do
        echo "HTTP smoke: ${SMOKE_URL%/}${path}"
        curl -fsS -o /dev/null "${SMOKE_URL%/}${path}"
    done
fi

echo "Rollback completed to: $(basename "${TARGET_DIR}")"
