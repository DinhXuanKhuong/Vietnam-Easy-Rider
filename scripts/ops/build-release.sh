#!/usr/bin/env bash
set -euo pipefail

# Build a clean, deterministic production release tarball + SHA-256 checksum.
# Usage: scripts/ops/build-release.sh <release-version> [output-dir]

RELEASE_VERSION="${1:-}"
OUT_DIR="${2:-dist}"

if [[ -z "${RELEASE_VERSION}" ]]; then
    echo "Usage: $0 <release-version> [output-dir]" >&2
    exit 1
fi

if [[ ! "${RELEASE_VERSION}" =~ ^[A-Za-z0-9._-]+$ ]]; then
    echo "Invalid release version '${RELEASE_VERSION}'. Use only [A-Za-z0-9._-]." >&2
    exit 1
fi

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
mkdir -p "${OUT_DIR}"
OUT_DIR="$(cd "${OUT_DIR}" && pwd)"

ARCHIVE_NAME="vietnam-easy-rider-${RELEASE_VERSION}.tar.gz"
ARCHIVE_PATH="${OUT_DIR}/${ARCHIVE_NAME}"
STAGE_DIR="$(mktemp -d)"
trap 'rm -rf "${STAGE_DIR}"' EXIT

RELEASE_STAGE="${STAGE_DIR}/release"
mkdir -p "${RELEASE_STAGE}"

# Copy application tree excluding root dev, secrets, VCS, and runtime caches
# Note: anchor excludes with './' so vendor/**/dist (Livewire/Filament assets) is preserved.
tar -C "${ROOT_DIR}" \
    --exclude='./.git' \
    --exclude='./.github' \
    --exclude='./.env' \
    --exclude='./.env.*' \
    --exclude='./PROJECT_CONTEXT.local.md' \
    --exclude='./node_modules' \
    --exclude='./tests' \
    --exclude='./dist' \
    --exclude='./docs/ui-preview' \
    --exclude='./docs/Vietnam_Easy_Rider_Development_Plan_v2.0.md' \
    --exclude='./storage/logs/*' \
    --exclude='./storage/framework/cache/data/*' \
    --exclude='./storage/framework/sessions/*' \
    --exclude='./storage/framework/views/*' \
    --exclude='./storage/app/private/media/*' \
    -cf - . | tar -C "${RELEASE_STAGE}" -xf -

# Ensure required writable runtime directory skeletons exist
mkdir -p \
    "${RELEASE_STAGE}/bootstrap/cache" \
    "${RELEASE_STAGE}/storage/app/private/media" \
    "${RELEASE_STAGE}/storage/framework/cache/data" \
    "${RELEASE_STAGE}/storage/framework/sessions" \
    "${RELEASE_STAGE}/storage/framework/views" \
    "${RELEASE_STAGE}/storage/logs"

COMMIT_SHA="$(git -C "${ROOT_DIR}" rev-parse --short HEAD 2>/dev/null || echo 'unknown')"
cat > "${RELEASE_STAGE}/RELEASE_VERSION" <<EOF
version=${RELEASE_VERSION}
commit=${COMMIT_SHA}
built_at_utc=$(date -u +"%Y-%m-%dT%H:%M:%SZ")
EOF

tar -C "${RELEASE_STAGE}" -czf "${ARCHIVE_PATH}" .
(cd "${OUT_DIR}" && sha256sum "${ARCHIVE_NAME}" > "${ARCHIVE_NAME}.sha256")

echo "Built release artifact: ${ARCHIVE_PATH}"
echo "Checksum file:          ${ARCHIVE_PATH}.sha256"
