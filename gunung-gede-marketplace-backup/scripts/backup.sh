#!/bin/bash
# Backup otomatis DB + storage — jalankan via cron setiap hari
# Cron: 0 3 * * * /path/to/scripts/backup.sh >> /var/log/gede-backup.log 2>&1

set -e

BACKUP_DIR="/var/backups/gedebooking"
DB_NAME="villapu3_gede"
DB_USER="gede_app"
DB_PASS="CHANGE_ME"
DATE=$(date +\%Y\%m\%d_\%H\%M\%S)
RETENTION_DAYS=14

mkdir -p "$BACKUP_DIR/db" "$BACKUP_DIR/storage"

# Backup database
mysqldump --single-transaction --routines --triggers \
  -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" \
  | gzip > "$BACKUP_DIR/db/gede_${DATE}.sql.gz"

# Backup storage
STORAGE_PATH="/path/to/gede/storage/app"
tar -czf "$BACKUP_DIR/storage/storage_${DATE}.tar.gz" -C "$(dirname $STORAGE_PATH)" "$(basename $STORAGE_PATH)"

# Hapus backup lama (>14 hari)
find "$BACKUP_DIR/db" -name "*.sql.gz" -mtime +$RETENTION_DAYS -delete
find "$BACKUP_DIR/storage" -name "*.tar.gz" -mtime +$RETENTION_DAYS -delete

echo "[$DATE] Backup selesai."
