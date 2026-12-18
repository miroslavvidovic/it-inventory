#!/bin/bash
#
# Backup IT inventara: baza (mysqldump) + prilozi iz kontejnera.
# Čuva poslednjih KEEP_DAYS dana. Pokreće se iz cron-a, vidi README.md.
#
#   sudo /opt/it-inventory/docker/backup.sh
#
set -euo pipefail

APP_DIR="${APP_DIR:-/opt/it-inventory}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/it-inventory}"
KEEP_DAYS="${KEEP_DAYS:-30}"
CONTAINER="${CONTAINER:-it-inventory}"

# Vrednosti iz .env (bez "source", jer vrednosti mogu imati razmake)
env_get() { grep -E "^$1=" "$APP_DIR/.env" | tail -n 1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
DB_HOST="$(env_get DB_HOST)"
DB_PORT="$(env_get DB_PORT)"; DB_PORT="${DB_PORT:-3306}"
DB_NAME="$(env_get DB_NAME)"
DB_USER="$(env_get DB_USER)"
DB_PASS="$(env_get DB_PASS)"

STAMP="$(date +%F_%H%M)"
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
umask 077

log() { echo "$(date '+%F %T') $*"; }

# 1) Baza
DB_FILE="$BACKUP_DIR/baza_${STAMP}.sql.gz"
MYSQL_PWD="$DB_PASS" mysqldump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" \
    --single-transaction --no-tablespaces --default-character-set=utf8mb4 "$DB_NAME" | gzip -9 > "$DB_FILE"
gzip -t "$DB_FILE"
log "baza: $DB_FILE ($(du -h "$DB_FILE" | cut -f1))"

# 2) Prilozi (u Docker volumenu kontejnera)
if command -v docker >/dev/null 2>&1 && docker inspect -f '{{.State.Running}}' "$CONTAINER" 2>/dev/null | grep -q true; then
    FILES_FILE="$BACKUP_DIR/prilozi_${STAMP}.tar.gz"
    docker exec "$CONTAINER" tar czf - -C /var/www/html uploads > "$FILES_FILE"
    gzip -t "$FILES_FILE"
    log "prilozi: $FILES_FILE ($(du -h "$FILES_FILE" | cut -f1))"
else
    log "UPOZORENJE: kontejner $CONTAINER ne radi, prilozi nisu sačuvani"
fi

# 3) Brisanje starih
find "$BACKUP_DIR" -maxdepth 1 -type f \( -name 'baza_*.sql.gz' -o -name 'prilozi_*.tar.gz' \) -mtime +"$KEEP_DAYS" -print -delete \
    | sed 's/^/obrisan stari backup: /' || true
log "gotovo"
