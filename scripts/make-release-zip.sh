#!/usr/bin/env bash
#
# Generate a production-ready zip archive for WordPress.org / distribution.
# Honors .distignore-style patterns.
# Output: dist/invizo-headless-mode.1.0.3.zip with root folder invizo-headless-mode/
#
set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
SLUG="invizo-headless-mode"
VERSION="1.0.3"
OUTPUT_DIR="${PLUGIN_DIR}/dist"
OUTPUT="${OUTPUT_DIR}/${SLUG}.${VERSION}.zip"
STAGING_DIR="$(mktemp -d "${TMPDIR:-/tmp}/${SLUG}.XXXXXX")"
STAGING_ROOT="${STAGING_DIR}/${SLUG}"

DISTIGNORE="${PLUGIN_DIR}/.distignore"

cleanup() {
	rm -rf "${STAGING_DIR}"
}
trap cleanup EXIT

mkdir -p "${OUTPUT_DIR}"
rm -f "${OUTPUT}"

mkdir -p "${STAGING_ROOT}"
tar -cf - -C "${PLUGIN_DIR}" . | tar -xf - -C "${STAGING_ROOT}"

cd "${STAGING_DIR}"

if [ -f "${DISTIGNORE}" ]; then
	# Build --exclude args from .distignore (skip comments and blank lines).
	EXCLUDE_ARGS=()
	while IFS= read -r pattern || [ -n "$pattern" ]; do
		# Skip comments and empty lines.
		[[ "$pattern" =~ ^[[:space:]]*# ]] && continue
		[[ -z "$pattern" ]] && continue
		# Remove leading / if present.
		pattern="${pattern#/}"
		EXCLUDE_ARGS+=("-x" "${SLUG}/${pattern}")
		EXCLUDE_ARGS+=("-x" "${SLUG}/${pattern}/**")
	done < "${DISTIGNORE}"
else
	# Sensible defaults if no .distignore.
	EXCLUDE_ARGS=(
		-x "${SLUG}/.git" "${SLUG}/.git/**"
		-x "${SLUG}/.gitignore"
		-x "${SLUG}/.distignore"
		-x "${SLUG}/.DS_Store"
		-x "${SLUG}/node_modules" "${SLUG}/node_modules/**"
		-x "${SLUG}/vendor" "${SLUG}/vendor/**"
		-x "${SLUG}/scripts" "${SLUG}/scripts/**"
		-x "${SLUG}/composer.json"
		-x "${SLUG}/composer.lock"
		-x "${SLUG}/phpcs.xml.dist"
		-x "${SLUG}/README.md"
		-x "${SLUG}/dist" "${SLUG}/dist/**"
	)
fi

# Always exclude local archives from the package.
EXCLUDE_ARGS+=("-x" "${SLUG}/*.zip")

# Create zip with the plugin slug as root folder.
zip -r "${OUTPUT}" "${SLUG}" "${EXCLUDE_ARGS[@]}"

# Remove any empty directory entries that can remain after exclude matching.
zip -d "${OUTPUT}" \
	"${SLUG}/dist/" "${SLUG}/dist/*" \
	"${SLUG}/scripts/" "${SLUG}/scripts/*" \
	"${SLUG}/.git/" "${SLUG}/.git/*" \
	>/dev/null 2>&1 || true

echo "Created ${OUTPUT} ($(du -h "${OUTPUT}" | cut -f1))"
