#!/usr/bin/env bash
set -euo pipefail
engine=${1:-mysql}
case "$engine" in
 mysql) image=mysql:8.4; client=mysql; prefix=MYSQL;;
 mariadb) image=mariadb:11.4; client=mariadb; prefix=MARIADB;;
 *) exit 2;;
esac
command -v docker >/dev/null || { echo 'BLOCKED: Docker belum tersedia'; exit 1; }
secret=$(openssl rand -hex 24); name="silisda-lock-$(openssl rand -hex 12)"
logs=$(mktemp -d)
trap 'docker rm -fv "$name" >/dev/null 2>&1 || true; rm -rf "$logs"' EXIT
docker run -d --name "$name" --network none -e "${prefix}_ROOT_PASSWORD=$secret" -e "${prefix}_DATABASE=silisda_probe" "$image" >/dev/null
sql(){ docker exec -i -e MYSQL_PWD="$secret" "$name" "$client" -uroot silisda_probe "$@"; }
ready=0
for ((i=0;i<90;i++)); do if sql -Nse 'SELECT 1' >/dev/null 2>&1; then ready=1; break; fi; sleep 2; done
[[ $ready == 1 ]]
sql -e 'CREATE TABLE probe (id INT PRIMARY KEY, nik_hash CHAR(64) NOT NULL UNIQUE) ENGINE=InnoDB;'
# A owns the unique record before B starts; named lock signals readiness.
sql -e 'START TRANSACTION; INSERT INTO probe VALUES (1, REPEAT("b",64)); SELECT GET_LOCK("silisda_a_ready",0); DO SLEEP(25); COMMIT;' >"$logs/a" 2>&1 & a=$!
owner=''
for ((i=0;i<50;i++)); do owner=$(sql -Nse 'SELECT IS_USED_LOCK("silisda_a_ready")'); [[ $owner =~ ^[0-9]+$ ]] && break; sleep .2; done
[[ $owner =~ ^[0-9]+$ ]] || { echo 'FAIL: A tidak siap'; exit 1; }
sql -e 'SET SESSION innodb_lock_wait_timeout=40; INSERT INTO probe VALUES (2, REPEAT("b",64));' >"$logs/b" 2>&1 & b=$!
# Observe a waiting INSERT blocked specifically by A, not merely simultaneous processes.
if [[ $engine == mysql ]]; then
 query="SELECT COUNT(*) FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID=w.BLOCKING_THREAD_ID JOIN information_schema.innodb_trx r ON r.trx_id=w.REQUESTING_ENGINE_TRANSACTION_ID WHERE t.PROCESSLIST_ID=$owner AND r.trx_query LIKE 'INSERT INTO probe VALUES (2,%'"
else
 query="SELECT COUNT(*) FROM information_schema.INNODB_LOCK_WAITS w JOIN information_schema.INNODB_TRX t ON t.trx_id=w.blocking_trx_id JOIN information_schema.INNODB_TRX r ON r.trx_id=w.requesting_trx_id WHERE t.trx_mysql_thread_id=$owner AND r.trx_query LIKE 'INSERT INTO probe VALUES (2,%'"
fi
observed=0
for ((i=0;i<50;i++)); do n=$(sql -Nse "$query"); if [[ $n =~ ^[1-9][0-9]*$ ]]; then observed=1; break; fi; sleep .2; done
ra=0; rb=0; wait "$a" || ra=$?; wait "$b" || rb=$?
[[ $observed == 1 && $ra == 0 && $rb != 0 ]] || { echo 'FAIL: overlap atau hasil transaksi tidak terbukti'; exit 1; }
grep -Eq 'ERROR 1062 \(23000\)' "$logs/b" || { echo 'FAIL: bukan duplikasi'; exit 1; }
[[ $(sql -Nse 'SELECT COUNT(*) FROM probe') == 1 ]]
[[ $(sql -Nse 'SELECT COUNT(*) FROM probe WHERE id=1 AND nik_hash=REPEAT("b",64)') == 1 ]]
echo "PASS: $engine observed lock wait, duplicate rejection, committed row (synthetic only)"
