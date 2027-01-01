**Pembaruan v1.2.0: master 157 kode tersedia dan fitur edit admin aktif. Ketentuan terbaru dalam docs/UPDATE-v1.2.0.md mengesampingkan bagian lama yang bertentangan.**

# Release gate dan matriks penerimaan
Status 10 Desember 2026: RC source terintegrasi, belum dijalankan dalam Laravel. Pengujian logika dan sintaks tercatat dalam HASIL-UJI.txt.

| Cakupan | Implementasi yang tersedia | Belum diverifikasi/tersedia |
|---|---|---|
| Dashboard | Hitung data scoped, tautan semua menu | UAT browser, grafik lanjutan |
| Wilayah dan akun | Master manual/CSV, peran, aktivasi | Daftar kode resmi lengkap, koreksi hierarki, reset/MFA |
| Anggota dan KTA | CRUD dasar, NIK encrypted dan HMAC unik, status, QR draf | Foto, impor anggota Excel, desain resmi, pengesahan, rotasi token |
| Kegiatan | Register bertipe kegiatan | lampiran/foto, keterkaitan banyak anggota |
| Poskamling | Register, koordinat dan GeoJSON | peta interaktif dan batas resmi |
| Posyandu 6 SPM | Register dukungan Trantibumlinmas dan agregat | indikator/rubrik resmi, verifikasi layanan |
| Kapasitas | Register pelatihan/penghargaan | relasi sertifikat per anggota |
| Sarpras | Register inventaris | mutasi aset, detail bantuan |
| Kedaruratan | Log internal | dispatch, 112, SLA dan notifikasi |
| Kebijakan/anggaran | Register dasar | integrasi dokumen resmi dan keuangan |
| IPM | 28 indikator, snapshot, jawaban, evidence privat, simulasi, review, audit, CSV | formula resmi, opsi jawaban nasional, data wilayah, hubungan bukti lintas modul |
| Reporting | CSV register/IPM, cetak browser, GeoJSON | XLSX/PDF native dan laporan agregat lanjutan |

## UAT wajib (belum lulus)
- [ ] Instalasi Laravel 13 dan lock dependensi; composer audit; migrasi/seed pada database uji.
- [ ] PHPUnit feature test, seluruh URL, form dan Blade, login/logout, throttle, akun nonaktif.
- [ ] Uji akses silang wilayah pada seluruh GET/POST/CSV/QR/GeoJSON; payload perubahan wilayah dan ID; cek pengguna yang tidak ditugaskan.
- [ ] Uji NIK 16 digit, duplikat, penggantian, race condition, tidak tampil pada QR, log, flash session atau ekspor; uji prosedur koreksi.
- [ ] Uji KTA draf, scan QR, status nonaktif, print HP/PC, kebijakan pengesahan dan desain resmi.
- [ ] Uji input seluruh register, data salah, arsip dan ekspor formula CSV; pastikan koordinat hanya fasilitas yang boleh dipublikasikan.
- [ ] Uji IPM 28 item, evidence, mimetype, limit, unauthorized download, submit/revisi/approve, self-approval, konkurensi. Uji referensi bobot dan formula resmi secara terpisah.
- [ ] Impor CSV kode wilayah resmi dan cocokkan seluruh 12 kecamatan/seluruh desa/kelurahan.
- [ ] Uji tampilan mobile, aksesibilitas, kinerja dan keamanan; kebijakan privasi, retensi, MFA, scanner, backup database + evidence + kunci dan restore.
- [ ] Penetapan administrator dan SOP, persetujuan pemilik proses bisnis dan Diskominfo; staging dan deployment HTTPS resmi.

Catatan: registri operasional memakai satu tabel terstruktur JSON per jenis modul untuk baseline; kebutuhan relasi domain dan evidensi dapat dikembangkan tanpa mengklaim bahwa fungsi khusus telah selesai. Jangan menjalankan pengujian destruktif di database produksi. Tidak ada sinkronisasi nasional atau panggilan 112 aktif.

## Gerbang RC2 — bukti dukung wajib
Lihat UPDATE-v3.0.1-rc2.md: kode upload dan relasi tersedia; seluruh pengujian runtime/migrasi, penyimpanan, keamanan berkas dan UAT masih wajib.
