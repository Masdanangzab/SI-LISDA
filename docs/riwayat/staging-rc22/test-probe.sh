#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT
cat > "$tmp/docker" <<'MOCK'
#!/usr/bin/env bash
case "$1" in run|rm) exit 0;; esac
q=${!#}
case "$q" in
 'SELECT 1') echo 1;;
 *'START TRANSACTION; INSERT'*) exit 0;;
 'INSERT INTO probe VALUES (3,'*)
  case "$MOCK_MODE" in duplicate) echo 'ERROR 1062 (23000): Duplicate entry' >&2; exit 1;; connection) echo 'ERROR 2006 (HY000): server gone' >&2; exit 1;; both) exit 0;; esac;;
 *'SELECT COUNT(*)'*) echo 1;;
 *'SELECT nik_hash='*) echo 1;;
esac
MOCK
chmod +x "$tmp/docker"
export PATH="$tmp:$PATH"
for engine in mysql mariadb; do
 MOCK_MODE=duplicate bash mysql-probe.sh "$engine"
 for mode in connection both; do
  if MOCK_MODE=$mode bash mysql-probe.sh "$engine"; then echo "FAIL: $mode diterima"; exit 1; fi
  echo "PASS mock: $engine menolak $mode"
 done
done
if bash mysql-probe.sh invalid; then exit 1; fi
echo 'PASS mock: engine tidak dikenal ditolak'
