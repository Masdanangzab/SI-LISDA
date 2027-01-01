#!/usr/bin/env bash
# Memasang atau memperbarui SI-LISDA pada server yang mengambil kode dari GitHub.
#   bash ops/pasang.sh                       pemasangan pertama; jalankan sekali lagi setelah .env diisi
#   bash ops/pasang.sh --sudah-dicadangkan   pembaruan, setelah basis data dicadangkan
# Bila perintah php di server bukan 8.3 ke atas: PHP=/usr/local/bin/ea-php83 bash ops/pasang.sh
set -euo pipefail
cd "$(dirname "$0")/.."
PHP=${PHP:-php}
gagal() { echo "BERHENTI: $*" >&2; exit 1; }

"$PHP" -r 'exit(PHP_VERSION_ID >= 80300 && PHP_VERSION_ID < 80600 ? 0 : 1);' || gagal "PHP $("$PHP" -r 'echo PHP_VERSION;') tidak cocok. Perlu 8.3 sampai 8.5."
kurang=$("$PHP" -r 'echo implode(" ", array_diff(["curl","dom","fileinfo","gd","intl","mbstring","openssl","pdo_mysql","xml","zip"], array_map("strtolower", get_loaded_extensions())));')
[ -z "$kurang" ] || gagal "ekstensi PHP belum aktif: $kurang"

if [ ! -f .env ]; then
  (umask 077; cp ops/env.production.example .env)
  # Kedua kunci dibuat sekali, langsung ke .env, dan tidak ditampilkan.
  "$PHP" -r '$e = file_get_contents(".env"); foreach (["APP_KEY", "SILISDA_NIK_INDEX_KEY"] as $k) { $e = preg_replace("/^$k=.*$/m", "$k=base64:".base64_encode(random_bytes(32)), $e, 1); } file_put_contents(".env", $e);'
  echo "Berkas .env dibuat beserta kuncinya. Isi APP_URL, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD,"
  echo "simpan salinan .env di tempat aman, lalu jalankan perintah ini sekali lagi."
  exit 0
fi
isi() { sed -n "s/^$1=//p" .env | tail -1 | tr -d "\"'\r"; }
case "$(isi APP_URL)" in https://ganti-*|'') gagal "APP_URL pada .env belum diisi.";; https://*) ;; *) gagal "APP_URL harus diawali https://";; esac
for k in APP_KEY SILISDA_NIK_INDEX_KEY DB_DATABASE DB_USERNAME; do [ -n "$(isi "$k")" ] || gagal "$k pada .env masih kosong."; done

composer=$(command -v composer || true); [ -f composer.phar ] && composer=composer.phar
if [ -z "$composer" ]; then [ -f vendor/autoload.php ] && gagal "Composer tidak ada, jadi vendor tidak dapat diperbarui. Pakai ZIP hosting." || gagal "Composer tidak ada. Pakai ZIP hosting, lihat docs/HOSTING.md."; fi

baru=ya
if [ -f vendor/autoload.php ] && "$PHP" artisan migrate:status >/dev/null 2>&1; then baru=tidak; fi
if [ "$baru" = tidak ]; then
  [ "${1:-}" = --sudah-dicadangkan ] || gagal "aplikasi sudah terpasang. Cadangkan basis data dan folder storage/app, lalu jalankan: bash ops/pasang.sh --sudah-dicadangkan"
  "$PHP" artisan down --retry=60
fi
trap 'echo "GAGAL. Baca pesan di atas. Bila situs masih dalam pemeliharaan, perbaiki lalu jalankan lagi perintah ini." >&2' ERR
"$PHP" "$composer" install --no-dev --optimize-autoloader --no-interaction --no-progress
"$PHP" artisan optimize:clear --except=cache >/dev/null
"$PHP" artisan migrate --force
if [ "$baru" = ya ]; then "$PHP" artisan db:seed --force; else "$PHP" artisan up; fi
"$PHP" artisan optimize >/dev/null
echo "Selesai: SI-LISDA $("$PHP" -r '$c = file_get_contents("config/silisda.php"); preg_match("/3\.\d+\.\d+[\w.-]*/", $c, $m); echo $m[0] ?? "";')"
[ "$baru" = tidak ] || echo "Berikutnya: $PHP artisan silisda:admin, lalu pasang cron menurut docs/HOSTING.md."
