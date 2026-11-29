#!/usr/bin/env bash
# Build the installable zip from the last commit (honours .gitattributes
# export-ignore). Output: build/<slug>.zip containing a <slug>/ folder.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SLUG="$(basename "$ROOT")"
SLUG="${SGK_SLUG:-$SLUG}"
rm -rf "$ROOT/build" && mkdir -p "$ROOT/build/$SLUG"
git -C "$ROOT" archive HEAD | tar -x -C "$ROOT/build/$SLUG"
(cd "$ROOT/build" && zip -rqX "$SLUG.zip" "$SLUG")
echo "$ROOT/build/$SLUG.zip"
