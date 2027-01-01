# v3.0.2 RC3 — 11 Desember 2026
Baseline RC2, tanpa perubahan skema. Bukti dukung kini diperiksa berdasarkan ukuran dan SHA-256 aktual sebelum dianggap tersedia, sebelum diterima verifikator Evidence Center, dan sebelum unduhan Evidence Center. Pemeriksaan streaming dibatasi 10 MiB; file hilang/rusak gagal tertutup. Ini bukan scanner malware, bukan validasi substansi, dan bukan perlindungan terhadap perubahan file setelah pemeriksaan. IPM yang menggunakan penyimpanan tersendiri belum tercakup.

## UAT staging wajib
1. Unggah PDF sintetis sah; simpan laporan dan unduh sebagai pengguna berwenang.
2. Ubah satu byte pada salinan berkas di storage staging; unduhan dan penerimaan harus gagal 409, penyimpanan laporan wajib tanpa bukti lain harus gagal validasi.
3. Hapus berkas staging; ulangi. Pulihkan berkas asli dan pastikan operasi kembali berhasil.
4. Uji akses lintas wilayah tetap 404; uji berkas ditolak tidak memenuhi syarat laporan.
5. Uji restore DB + storage + kunci; periksa checksum semua dokumen. Jangan lakukan simulasi kerusakan pada produksi.

Hasil nyata: 107 pemeriksaan logika mandiri, termasuk 8 baru; 57 file PHP non-Blade lulus lint termasuk installer. Composer dan PDO driver tidak tersedia; tidak ada pengujian Laravel, DB, HTTP atau keamanan runtime. Tidak ada repo Git yang diubah, PR atau deployment. Prioritas berikutnya: pengujian staging, audit bukti hilang/rusak termasuk IPM, kebijakan penolakan bukti terakhir, scanner malware dan backup/restore. Tidak ada perubahan master wilayah atau formula IPM.
