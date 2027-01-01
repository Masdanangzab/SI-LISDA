#!/usr/bin/env bash
# Membuat ZIP siap pakai dari file yang dikenal Git, dengan vendor tanpa paket pengembangan.
#   ops/package.sh localhost KELUARAN.zip [php-windows.zip]   paket Windows klik dua kali
#   ops/package.sh hosting   KELUARAN.zip                     paket untuk server
set -euo pipefail
kind=${1:?localhost atau hosting}; out=$(realpath -m "${2:?nama ZIP}"); php=${3:+$(realpath "$3")}
root=$(cd "$(dirname "$0")/.." && pwd); work=$(mktemp -d); trap 'rm -rf "$work"' EXIT
dir="$work/SI-LISDA"; mkdir "$dir"
(cd "$root" && git ls-files -co --exclude-standard -z | grep -zvE '^(tests/|AGENTS\.md|\.github/|phpunit\.xml|docs/tangkapan-layar/|docs/riwayat/)' | tar -c --null -T - ) | tar -x -C "$dir"
(cd "$dir" && composer install --no-dev --optimize-autoloader --no-interaction --quiet)
rm -f "$dir"/bootstrap/cache/*.php "$dir/.env"
if [ "$kind" = localhost ]; then
  (cd "$dir" && php artisan package:discover --quiet)
  [ -z "$php" ] || unzip -q "$php" -d "$dir/php"
  cp "$root/localhost/BACA-DULU.txt" "$dir/"
elif [ "$kind" = hosting ]; then
  rm -rf "$dir"/localhost "$dir"/*.bat
  (cd "$dir" && php artisan package:discover --quiet)
  cp "$root/ops/env.production.example" "$dir/"
else echo "Jenis paket tidak dikenal: $kind" >&2; exit 2; fi
rm -f "$out"; (cd "$work" && zip -qr9 "$out" SI-LISDA)
sha256sum "$out"
