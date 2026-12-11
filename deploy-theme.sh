#!/usr/bin/env bash
# Sube mhbaby-theme (local) a baby.chillypills.es por rsync.
# Solo añade/actualiza archivos: nunca borra nada en el servidor.
set -euo pipefail

SRC="$(cd "$(dirname "$0")" && pwd)/mhbaby-theme/"
DEST="chillypills:/var/www/vhosts/baby.chillypills.es/httpdocs/wp-content/themes/mhbaby-theme/"
OWNER="baby.chillypills.es_05d811clcoj9:psacln"

rsync -rlt --itemize-changes \
  --chown="$OWNER" --chmod=D755,F644 \
  --exclude='.git' --exclude='*.bak-*' --exclude='*.tmp.*' \
  --exclude='assets.old' --exclude='woocommerce.old' \
  -e "ssh -o BatchMode=yes -o ConnectTimeout=10" \
  "$SRC" "$DEST"
