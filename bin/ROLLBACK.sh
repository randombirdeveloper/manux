#!/bin/bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(dirname "${SCRIPT_DIR}")"

cd "${ROOT_DIR}"

if [ -f storage/backups/latest_good_backup.json ]; then
    php bin/restore.php storage/backups/latest_good_backup.json
fi

rm -rf storage/cache/* || true
echo "Rollback sequence completed successfully."
exit 0
