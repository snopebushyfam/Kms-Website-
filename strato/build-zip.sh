#!/bin/sh
# Baut KMS-Website.zip für Strato: index.html mit Formularversand über anfrage.php statt Netlify.
# Aufruf aus dem Repository: sh strato/build-zip.sh [Zielordner]
set -e
cd "$(dirname "$0")/.."
OUT="${1:-.}"
TMP="$(mktemp -d)"
sed "s|const FORM_CONFIG = { mode: 'netlify', endpoint: '', timeout: 15000 };|const FORM_CONFIG = { mode: 'endpoint', endpoint: 'anfrage.php', timeout: 15000 };|" index.html > "$TMP/index.html"
grep -q "endpoint: 'anfrage.php'" "$TMP/index.html" || { echo "FORM_CONFIG nicht gefunden" >&2; exit 1; }
cp strato/anfrage.php strato/LIESMICH.txt "$TMP/"
rm -f "$OUT/KMS-Website.zip"
(cd "$TMP" && zip -q - index.html anfrage.php LIESMICH.txt) > "$OUT/KMS-Website.zip"
rm -rf "$TMP"
echo "$OUT/KMS-Website.zip"
