#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
case "${1:-}" in
 laravel) bash staging/run.sh;;
 mysql|mariadb)
   bash staging/mysql-probe.sh "$1"
   bash staging/lock-wait-probe.sh "$1";;
 *) echo 'Suite tidak dikenal'; exit 2;;
esac
