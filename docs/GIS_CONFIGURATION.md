# Konfigurasi peta

Menu *Utama > Peta* memakai Leaflet yang disimpan di aplikasi. Titik dikelompokkan otomatis, dapat disaring menurut lapisan, tanggal, wilayah, dan status, serta ditampilkan sebagai peta panas. Tabel di bawah peta memuat data yang sama.

Koordinat memakai WGS84. Titik berasal dari laporan, poskamling, dan Posyandu. Rumah anggota tidak pernah ditampilkan.

## Peta dasar

| Variabel | Kegunaan |
|---|---|
| `SILISDA_MAP_TILES`, `SILISDA_MAP_ATTRIBUTION` | Peta jalan. Bawaan OpenStreetMap. |
| `SILISDA_SATELLITE_TILES`, `SILISDA_SATELLITE_ATTRIBUTION` | Citra satelit dari penyedia berlisensi |
| `GOOGLE_MAPS_BROWSER_KEY` | Peta hybrid Google pada peta tematik; batasi kunci ke domain aplikasi |

Server ubin umum OpenStreetMap mempunyai [kebijakan pemakaian](https://operations.osmfoundation.org/policies/tiles/). Untuk pemakaian kabupaten, gunakan penyedia ubin resmi atau server sendiri. Host ubin otomatis masuk kebijakan keamanan konten.

Bila peta dasar tidak dapat dimuat, titik dan tabel tetap tampil. Peta dasar **BELUM DIUJI** secara visual karena jaringan lingkungan uji memblokir OpenStreetMap.

## Batas desa resmi

**TERHAMBAT:** berkas batas resmi belum tersedia. Aplikasi tidak membuat batas perkiraan.

1. Minta GeoJSON WGS84 kepada Badan Informasi Geospasial atau Bappeda. Setiap poligon memerlukan `properties.code` yang sama dengan kode desa di aplikasi.
2. Periksa: `php artisan silisda:import-batas batas.geojson --source="Nomor dokumen"`
3. Aktifkan dengan perintah yang sama ditambah `--apply`.

Setelah aktif, laporan baru mendapat tanda *sesuai* atau *di luar batas desa*. Tanda ini membantu pemeriksa dan tidak menolak laporan. Bila kode wilayah dikoreksi, impor ulang batas.
