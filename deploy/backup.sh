#!/usr/bin/env bash
#
# Volt Studio — nightly SQLite backup.
# Installed as /etc/cron.d/volt-studio-backup by deploy/provision.sh
# (03:15 nightly, runs as the deploy user). Safe to run manually too.
#
# Uses sqlite3 ".backup" (consistent snapshot even with WAL active),
# verifies integrity, gzips, and rotates backups older than RETENTION_DAYS.
# Backups live OUTSIDE the webroot.
#
# Optional offsite copy: see the commented block at the bottom
# (Hetzner Storage Box via scp/rclone).

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/volt-studio}"
DB_FILE="${DB_FILE:-${APP_DIR}/database/database.sqlite}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/volt-studio}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"

STAMP="$(date +%Y%m%d-%H%M%S)"
TMP_FILE="${BACKUP_DIR}/.volt-studio-${STAMP}.sqlite"
OUT_FILE="${BACKUP_DIR}/volt-studio-${STAMP}.sqlite.gz"

log() { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }

[ -f "$DB_FILE" ] || { log "ERROR: database not found at ${DB_FILE}"; exit 1; }
command -v sqlite3 >/dev/null 2>&1 || { log "ERROR: sqlite3 is not installed"; exit 1; }

mkdir -p "$BACKUP_DIR"
chmod 750 "$BACKUP_DIR" 2>/dev/null || true
trap 'rm -f "$TMP_FILE"' EXIT

log "Backing up ${DB_FILE}"
sqlite3 "$DB_FILE" ".backup '${TMP_FILE}'"

INTEGRITY="$(sqlite3 "$TMP_FILE" 'PRAGMA integrity_check;')"
[ "$INTEGRITY" = "ok" ] || { log "ERROR: integrity check failed: ${INTEGRITY}"; exit 1; }

gzip -9 -c "$TMP_FILE" > "$OUT_FILE"
chmod 640 "$OUT_FILE"
log "Saved ${OUT_FILE} ($(du -h "$OUT_FILE" | cut -f1))"

# Rotate: delete compressed backups older than RETENTION_DAYS.
find "$BACKUP_DIR" -maxdepth 1 -name 'volt-studio-*.sqlite.gz' -type f \
    -mtime +"$RETENTION_DAYS" -print -delete | while read -r old; do
    log "Rotated out ${old}"
done

# --- Optional offsite copy (uncomment and configure) ---------------------
# Hetzner Storage Box (https://docs.hetzner.com/storage/storage-box/):
#   scp -P 23 -i /home/deploy/.ssh/storagebox_key \
#       "$OUT_FILE" uXXXXXX@uXXXXXX.your-storagebox.de:backups/
# or rclone (config in /home/deploy/.config/rclone/rclone.conf):
#   rclone copy "$OUT_FILE" storagebox:volt-studio-backups/
# Offsite retention is managed on the Storage Box side (or via rclone).

log "Done"