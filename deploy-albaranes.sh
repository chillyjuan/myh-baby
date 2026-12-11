#!/usr/bin/env bash
# Sube el plugin mhbaby-albaranes (local) a baby.chillypills.es por rsync.
# Solo añade/actualiza archivos: nunca borra nada en el servidor.
# vendor/ (dompdf, instalado con composer) no está en el repo: se queda el del servidor.
set -euo pipefail

SRC="$(cd "$(dirname "$0")" && pwd)/mhbaby-albaranes/"
DEST="chillypills:/var/www/vhosts/baby.chillypills.es/httpdocs/wp-content/plugins/mhbaby-albaranes/"
OWNER="baby.chillypills.es_05d811clcoj9:psacln"

rsync -rlt --itemize-changes \
  --chown="$OWNER" --chmod=D755,F644 \
  --exclude='.git' --exclude='vendor' --exclude='*.bak-*' --exclude='*.tmp.*' \
  -e "ssh -o BatchMode=yes -o ConnectTimeout=10" \
  "$SRC" "$DEST"
