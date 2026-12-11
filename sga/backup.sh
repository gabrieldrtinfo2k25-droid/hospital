#!/bin/sh
set -eu
umask 077
base=${HOSPITAL_BACKUP_DIR:-"$HOME/backups/hospital_sga"}
mkdir -p "$base"
temporario=$(mktemp -d "$base/.backup-XXXXXX")
trap 'rm -f "$temporario/banco.sql"; rmdir "$temporario" 2>/dev/null || true' EXIT
mysqldump --single-transaction --databases hospital_sga > "$temporario/banco.sql"
mv "$temporario" "$base/$(date +%Y-%m-%d_%H-%M-%S)"
