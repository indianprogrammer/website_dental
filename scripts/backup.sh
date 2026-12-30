#!/usr/bin/env bash
set -euo pipefail
# WAL-safe daily SQLite backup. Configure DEST_DIR for off-site Australian object storage sync.
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SRC="$ROOT/data/clinic.sqlite"
DEST_DIR="${BACKUP_DIR:-$ROOT/data/backups}"
mkdir -p "$DEST_DIR"
STAMP="$(date -u +%Y%m%d-%H%M%S)"
OUT="$DEST_DIR/clinic-$STAMP.sqlite"
sqlite3 "$SRC" ".backup '$OUT'"
gzip -f "$OUT"
find "$DEST_DIR" -name 'clinic-*.sqlite.gz' -mtime +30 -delete
# Optional sync off-site (e.g. aws s3 sync "$DEST_DIR" s3://your-bucket/clinic-backups/)
echo "Backup written: $OUT.gz"
