#!/usr/bin/env bash
set -euo pipefail
engine=${1:-mysql}
case "$engine" in
 mysql) image=mysql:8.4; client=mysql; prefix=MYSQL;;
 mariadb) image=mariadb:11.4; client=mariadb; prefix=MARIADB;;
 *) echo 'Pilihan: mysql atau mariadb' >&2; exit 2;;
esac
command -v docker >/dev/null || { echo 'Docker belum tersedia'; exit 1; }
command -v openssl >/dev/null || exit 1
secret=$(openssl rand -hex 24)
name="silisda-probe-$(openssl rand -hex 12)"
logs=$(mktemp -d)
cleanup(){ docker rm -f -v "$name" >/dev/null 2>&1 || true; rm -rf "$logs"; }
trap cleanup EXIT
docker run -d --name "$name" --network none -e "${prefix}_ROOT_PASSWORD=$secret" -e "${prefix}_DATABASE=silisda_probe" "$image" >/dev/null
sql(){ docker exec -i -e MYSQL_PWD="$secret" "$name" "$client" -uroot silisda_probe "$@"; }
ready=0
for ((i=0;i<90;i++)); do
 if sql -Nse 'SELECT 1' >/dev/null 2>&1; then ready=1; break; fi
 sleep 2
done
[[ $ready == 1 ]] || { echo 'Database tidak siap'; exit 1; }
sql -e 'CREATE TABLE probe (id INT PRIMARY KEY, nik_hash CHAR(64) NOT NULL UNIQUE) ENGINE=InnoDB; INSERT INTO probe VALUES (1, REPEAT("a",64));'
sql -e 'START TRANSACTION; INSERT INTO probe VALUES (2, REPEAT("b",64)); DO SLEEP(2); COMMIT;' >"$logs/a" 2>&1 & a=$!
sql -e 'INSERT INTO probe VALUES (3, REPEAT("b",64));' >"$logs/b" 2>&1 & b=$!
ra=0; rb=0; wait "$a" || ra=$?; wait "$b" || rb=$?
# Only duplicate-key error qualifies, not connection loss or arbitrary SQL failure.
if [[ $ra == 0 && $rb != 0 ]]; then loser=b
elif [[ $rb == 0 && $ra != 0 ]]; then loser=a
else echo 'FAIL: hasil transaksi tidak sesuai'; exit 1; fi
if ! grep -Eq 'ERROR 1062 \(23000\)' "$logs/$loser"; then echo 'FAIL: bukan penolakan indeks unik'; exit 1; fi
[[ $(sql -Nse 'SELECT COUNT(*) FROM probe WHERE nik_hash=REPEAT("b",64)') == 1 ]]
sql -e 'START TRANSACTION; UPDATE probe SET nik_hash=REPEAT("c",64) WHERE id=1; ROLLBACK;'
[[ $(sql -Nse 'SELECT nik_hash=REPEAT("a",64) FROM probe WHERE id=1') == 1 ]]
echo "PASS: $engine unique index; DML rollback (synthetic probe only)."
