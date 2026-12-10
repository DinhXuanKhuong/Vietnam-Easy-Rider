#!/usr/bin/env bash
set -euo pipefail

# Atomically deploy a verified release tarball using shared .env and storage.
# Usage: scripts/ops/deploy-release.sh <artifact.tar.gz> <deploy-root> [smoke-base-url]

ARTIFACT_PATH="${1:-}"
DEPLOY_ROOT="${2:-}"
SMOKE_URL="${3:-}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
PHP_BIN="${PHP_BIN:-php}"

if [[ -z "${ARTIFACT_PATH}" || -z "${DEPLOY_ROOT}" ]]; then
    echo "Usage: $0 <artifact.tar.gz> <deploy-root> [smoke-base-url]" >&2
    exit 1
fi

if [[ ! -f "${ARTIFACT_PATH}" ]]; then
    echo "Artifact not found: ${ARTIFACT_PATH}" >&2
    exit 1
fi

if [[ -f "${ARTIFACT_PATH}.sha256" ]]; then
    (cd "$(dirname "${ARTIFACT_PATH}")" && sha256sum -c "$(basename "${ARTIFACT_PATH}").sha256")
fi

SHARED_DIR="${DEPLOY_ROOT}/shared"
RELEASES_DIR="${DEPLOY_ROOT}/releases"
CURRENT_LINK="${DEPLOY_ROOT}/current"

if [[ ! -f "${SHARED_DIR}/.env" ]]; then
    echo "Missing shared environment file: ${SHARED_DIR}/.env" >&2
    exit 1
fi

mkdir -p "${RELEASES_DIR}" \
    "${SHARED_DIR}/storage/app/private/media" \
    "${SHARED_DIR}/storage/framework/cache/data" \
    "${SHARED_DIR}/storage/framework/sessions" \
    "${SHARED_DIR}/storage/framework/views" \
    "${SHARED_DIR}/storage/logs"

RELEASE_ID="$(date -u +%Y%m%dT%H%M%SZ)-$(basename "${ARTIFACT_PATH}" .tar.gz)"
RELEASE_DIR="${RELEASES_DIR}/${RELEASE_ID}"
mkdir -p "${RELEASE_DIR}"

echo "Extracting ${ARTIFACT_PATH} -> ${RELEASE_DIR}"
tar -xzf "${ARTIFACT_PATH}" -C "${RELEASE_DIR}"

# Link shared .env and persistent storage
rm -rf "${RELEASE_DIR}/storage"
ln -sfn "${SHARED_DIR}/.env" "${RELEASE_DIR}/.env"
ln -sfn "${SHARED_DIR}/storage" "${RELEASE_DIR}/storage"

PREVIOUS_TARGET=""
if [[ -L "${CURRENT_LINK}" ]]; then
    PREVIOUS_TARGET="$(readlink -f "${CURRENT_LINK}")"
fi

# Enter maintenance mode on previous release before schema migrations
if [[ -n "${PREVIOUS_TARGET}" && -f "${PREVIOUS_TARGET}/artisan" ]]; then
    "${PHP_BIN}" "${PREVIOUS_TARGET}/artisan" down --retry=30 || true
fi

restore_previous_on_error() {
    echo "Deployment failed; restoring previous release..." >&2
    if [[ -n "${PREVIOUS_TARGET}" && -d "${PREVIOUS_TARGET}" ]]; then
        ln -sfn "${PREVIOUS_TARGET}" "${CURRENT_LINK}"
        "${PHP_BIN}" "${PREVIOUS_TARGET}/artisan" up || true
    fi
}
trap restore_previous_on_error ERR

"${PHP_BIN}" "${RELEASE_DIR}/artisan" migrate --force --no-interaction
"${PHP_BIN}" "${RELEASE_DIR}/artisan" filament:assets --no-interaction
"${PHP_BIN}" "${RELEASE_DIR}/artisan" config:cache
"${PHP_BIN}" "${RELEASE_DIR}/artisan" route:cache
"${PHP_BIN}" "${RELEASE_DIR}/artisan" view:cache
"${PHP_BIN}" "${RELEASE_DIR}/artisan" event:cache

# Atomic symlink switch
ln -sfn "${RELEASE_DIR}" "${CURRENT_LINK}"
"${PHP_BIN}" "${RELEASE_DIR}/artisan" up || true
"${PHP_BIN}" "${RELEASE_DIR}/artisan" ops:smoke-check

trap - ERR

if [[ -n "${SMOKE_URL}" ]]; then
    for path in "/up" "/en/" "/vi/" "/sitemap.xml"; do
        echo "HTTP smoke: ${SMOKE_URL%/}${path}"
        curl -fsS -o /dev/null "${SMOKE_URL%/}${path}"
    done
fi

# Retain only the newest KEEP_RELEASES release directories (CloudLinux/CageFS-safe, no process substitution)
CURRENT_REAL="$(readlink -f "${CURRENT_LINK}")"
RELEASE_IDX=0
for old in $(ls -1dt "${RELEASES_DIR}"/* 2>/dev/null || true); do
    RELEASE_IDX=$((RELEASE_IDX + 1))
    if [[ "${RELEASE_IDX}" -gt "${KEEP_RELEASES}" && "${old}" != "${CURRENT_REAL}" ]]; then
        rm -rf "${old}"
    fi
done

echo "Deployed release: ${RELEASE_ID}"
