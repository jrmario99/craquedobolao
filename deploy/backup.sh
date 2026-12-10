#!/usr/bin/env bash
# Backup diário do banco (cron do devuser). Mantém 14 dias.
#   0 5 * * * bash /var/www/craquedobolao/deploy/backup.sh >> /var/www/craquedobolao/storage/logs/backup.log 2>&1
# Senha: lida do ~/.pgpass do devuser (linha: 127.0.0.1:5432:craquedobolao:craquedobolao:SENHA, chmod 600).
set -euo pipefail
DIR="${BACKUP_DIR:-$HOME/backups/craquedobolao}"
mkdir -p "$DIR" && chmod 700 "$DIR"
FILE="$DIR/craquedobolao-$(date +%F-%H%M).dump"
pg_dump -h 127.0.0.1 -U craquedobolao -Fc craquedobolao -f "$FILE"
chmod 600 "$FILE"
find "$DIR" -name 'craquedobolao-*.dump' -mtime +14 -delete
echo "$(date -Is) backup ok: $FILE ($(du -h "$FILE" | cut -f1))"
