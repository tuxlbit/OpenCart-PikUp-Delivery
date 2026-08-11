#!/usr/bin/env bash
#
# Costruisce il pacchetto OCMOD a partire da src/
#
# OpenCart ITALIA by SOLOSOLUZIONI
# https://www.opencartitalia.it - https://www.solosoluzioni.it
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
NAME="store_pickup"
OUT="$ROOT/dist/$NAME.ocmod.zip"

if [ ! -f "$ROOT/src/install.json" ]; then
	echo "Errore: src/install.json non trovato." >&2
	exit 1
fi

# Il nome dello zip determina la cartella creata in extension/: non rinominarlo.
mkdir -p "$ROOT/dist"
rm -f "$OUT"

( cd "$ROOT/src" && zip -r -q -X "$OUT" admin catalog install.json -x '*.DS_Store' '*/.gitkeep' )

VERSION="$(grep -o '"version"[^,]*' "$ROOT/src/install.json" | head -1 | sed 's/.*: *"\(.*\)"/\1/')"

echo "Creato dist/$NAME.ocmod.zip (versione $VERSION)"
