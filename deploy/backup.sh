#!/usr/bin/env bash
# Backup zilnic al bazei de date. Păstrează ultimele 14 zile în ./backups.
# Programare (crontab -e):  30 3 * * * /home/deploy/seo-platform/deploy/backup.sh
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p backups
set -a; . ./.env; set +a
file="backups/seo-$(date +%Y%m%d-%H%M).sql.gz"
docker compose exec -T postgres pg_dump -U "${DB_USERNAME:-seo}" "${DB_DATABASE:-seo}" | gzip > "$file"
find backups -name 'seo-*.sql.gz' -mtime +14 -delete
echo "Backup salvat: $file"
