# API v1

Alamat dasar: `https://<alamat>/api/v1`. Kirim `Accept: application/json` dan `Authorization: Bearer <token>`.

## Token

- **Petugas atau sistem lain:** administrator membuat token di *Pengaturan aplikasi > Token API*, memilih akun pemilik, cakupan, dan masa berlaku. Token hanya ditampilkan sekali.
- **Anggota:** `POST /masuk`.

Setiap permintaan diperiksa menurut cakupan token **dan** wilayah akun pemiliknya. Menonaktifkan akun langsung menghentikan tokennya. Pembacaan tercatat di log audit. Batas laju 60 permintaan per menit per akun; login 5 kali per menit per email.

| Metode dan jalur | Cakupan | Isi |
|---|---|---|
| `POST /masuk` | tanpa token | Token anggota, berlaku 30 hari |
| `GET /wilayah` | `wilayah:baca` | Kecamatan dan desa/kelurahan dalam wilayah akun |
| `GET /statistik` | `statistik:baca` | Agregat periode |
| `GET /laporan` | `laporan:baca` | Laporan terverifikasi tanpa nama atau identitas |
| `POST /laporan` | `laporan:kirim` | Mengirim laporan anggota |
| `GET /laporan-saya` | `laporan:kirim` | 100 laporan terakhir milik anggota |

## Contoh

`POST /masuk`

```json
{"email": "anggota@contoh.test", "password": "...", "device": "Ponsel"}
```

```json
{"token": "1|...", "expires_in_days": 30}
```

`GET /laporan?modul=kegiatan&dari=2027-01-01&sampai=2027-01-31&per_halaman=50`

```json
{
  "data": [{"nomor": "SL-2027-000001", "modul": "kegiatan", "kategori": "patroli", "tanggal": "2027-01-01",
            "kode_wilayah": "...", "personel": 4, "lat": -3.4, "lon": 115.6, "sumber": "portal"}],
  "meta": {"halaman": 1, "total_halaman": 1, "total": 1}
}
```

`GET /statistik?dari=2027-01-01&sampai=2027-01-31` mengembalikan `periode` dan `data`.

`POST /laporan` (`multipart/form-data`)

| Isian | Ketentuan |
|---|---|
| `category` | `patroli`, `ronda_malam`, `siskamling`, `pengamanan`, `kondisi_poskamling`, `posyandu`, `pelatihan`, `kerusakan`, `gangguan`, `darurat` |
| `client_uuid` | UUID dari perangkat; kiriman ulang mengembalikan nomor yang sama |
| `text` | 10 sampai 1.800 karakter, tanpa NIK |
| `occurred_at` | Waktu kejadian, tidak di masa depan |
| `personnel` | Angka |
| `lat`, `lon` | WGS84; wajib kecuali `gangguan` dan `darurat` |
| `attachments[]` | 1 sampai 5 berkas JPG, PNG, PDF, atau MP4; wajib kecuali `gangguan` dan `darurat` |

Jawaban 201 untuk laporan baru, 200 untuk kiriman ulang: `{"nomor": "SL-2027-000001", "status": "menunggu"}`

## Kesalahan

| Kode | Arti |
|---|---|
| 401 | Token tidak ada, salah, atau kedaluwarsa |
| 403 | Cakupan atau kewenangan tidak cukup, atau akun nonaktif |
| 422 | Isian tidak sah; rincian di `errors` |
| 429 | Batas laju tercapai; lihat `Retry-After` |

## Versi

Perubahan yang merusak kompatibilitas memakai awalan baru (`/api/v2`). Penambahan isian dapat terjadi pada v1, jadi pemakai harus mengabaikan isian yang tidak dikenal. Webhook WhatsApp dijelaskan di [WHATSAPP_INTEGRATION](WHATSAPP_INTEGRATION.md).

Belum ada integrasi dengan SIM LINMAS, Diskominfo, atau 112. Integrasi memerlukan izin dan spesifikasi resmi.
