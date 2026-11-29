#!/usr/bin/env bash
# Update the bundled PDF.js to the latest (or a given) version.
#   bin/update-pdfjs.sh            # latest
#   bin/update-pdfjs.sh 6.5.438    # specific version
# Then bump the plugin version, commit, and tag a release.
set -euo pipefail
VERSION="${1:-latest}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DEST="$ROOT/assets/vendor/pdfjs"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

(cd "$TMP" && npm pack "pdfjs-dist@${VERSION}" --silent >/dev/null && tar -xzf pdfjs-dist-*.tgz)
SRC="$TMP/package"

rm -rf "$DEST"
mkdir -p "$DEST/wasm"
cp "$SRC/legacy/build/pdf.min.mjs" "$DEST/pdf.min.js"
cp "$SRC/legacy/build/pdf.worker.min.mjs" "$DEST/pdf.worker.min.js"
cp -r "$SRC/standard_fonts" "$SRC/iccs" "$DEST/"
for f in openjpeg.wasm openjpeg_nowasm_fallback.js jbig2.wasm jbig2_nowasm_fallback.js qcms_bg.wasm; do
  [ -f "$SRC/wasm/$f" ] && cp "$SRC/wasm/$f" "$DEST/wasm/"
done
cp "$SRC"/wasm/LICENSE_* "$DEST/wasm/" 2>/dev/null || true
rm -f "$DEST"/wasm/*QUICKJS*
cp "$SRC/LICENSE" "$DEST/LICENSE"
INSTALLED="$(node -p "require('$SRC/package.json').version")"
echo "pdfjs-dist $INSTALLED (legacy build). Update with bin/update-pdfjs.sh" > "$DEST/VERSION"
echo "PDF.js updated to $INSTALLED"
