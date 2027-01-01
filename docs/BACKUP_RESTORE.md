# Cadangan dan pemulihan

Yang harus dicadangkan bersama: basis data, `storage/app/private`, dan `storage/app/ipm-private`. Simpan `APP_KEY` dan `SILISDA_NIK_INDEX_KEY` **terpisah** dari berkas cadangan. Tanpa kunci itu cadangan tidak berguna; bila disimpan bersama, enkripsi kehilangan manfaatnya.

## Membuat cadangan

Alat `ops/backup.py` membuat satu berkas terenkripsi GPG dengan daftar SHA-256.

```bash
# sekali saja: impor kunci publik GPG petugas cadangan, catat sidik jarinya
cat > /root/silisda.cnf <<'X'
[client]
user=silisda_backup
password=...
X
chmod 600 /root/silisda.cnf
install -d -m 700 /backup/tmp

cd /var/www/si-lisda
php artisan down
systemctl stop silisda-queue
python3 ops/backup.py backup --app . --local storage/app/private \
  --output /backup/silisda-$(date +%F).gpg --defaults /root/silisda.cnf --database silisda \
  --recipient <SIDIK_JARI_GPG> --dump mysqldump --writers-stopped --scratch /backup/tmp
systemctl start silisda-queue
php artisan up
```

Untuk MariaDB pakai `--dump mariadb-dump`. Hentikan juga cron `schedule:run` selama proses. Cadangan saat aplikasi masih menerima data dapat membuat basis data dan berkas tidak cocok; hal ini benar-benar terlihat pada pengujian.

Usulan jadwal: harian, disimpan 30 hari, satu salinan di lokasi lain. Instansi perlu menetapkannya.

## Memeriksa dan memulihkan

```bash
python3 ops/backup.py verify /backup/silisda-2027-01-01.gpg --scratch /backup/tmp

# pulihkan dahulu ke server uji, jangan langsung ke produksi
mkdir -m 700 /pulih
gpg --decrypt /backup/silisda-2027-01-01.gpg | tar -xz -C /pulih
mysql < /pulih/database.sql
cp -a /pulih/local/. storage/app/private/
cp -a /pulih/ipm-private/. storage/app/ipm-private/
chown -R www-data:www-data storage
php artisan silisda:audit-evidence
```

`database.sql` memuat `CREATE DATABASE` dan `USE` dengan nama asal. Untuk memulihkan ke nama lain, ubah nama itu di berkas dahulu.

Selesai bila: `center_failed` bernilai 0, satu NIK dapat dibuka admin, jumlah laporan sama, dan satu foto bukti dapat diunduh.

## Hasil uji

1 Januari 2027, data sintetis, server uji: MySQL 8.4 dan MariaDB 11.4 masing-masing 50 tabel dengan checksum identik, seluruh berkas bukti identik, NIK terbaca dan indeks cocok, `center_failed` 0. Waktu cadangan sampai pulih 11 dan 12 detik untuk data kecil. Waktu pada data sebenarnya **BELUM DIUJI**.

Setelah perubahan kolom waktu di rc.28, ekspor SQL dari MySQL 8.4 dipulihkan ke basis data baru pada rc.29: 54 tabel memiliki checksum identik (tabel sesi dan cache tidak dibandingkan).
