#!/usr/bin/env python3
"""Membuat docs/DATABASE_SCHEMA.md dari information_schema. Masukan: TSV kolom dan TSV relasi."""
import collections, sys
cols, fks, out = sys.argv[1:4]
T = collections.OrderedDict()
for l in open(cols, encoding='utf8'):
    t, c, ty, nul, key = l.rstrip('\n').split('\t')
    T.setdefault(t, []).append((c, ty, nul, key))
F = [l.rstrip('\n').split('\t') for l in open(fks, encoding='utf8')]
NOTE = {
 'silisda_records': 'Satu tabel laporan untuk semua kanal (web, portal, WhatsApp, API, aduan publik). Kolom `details` berisi isian khas modul.',
 'silisda_record_links': 'Menampilkan satu laporan pada beberapa menu tanpa menyalin baris.', 'silisda_record_members': 'Anggota yang terlibat dalam laporan.',
 'silisda_record_revisions': 'Riwayat pembuatan, perubahan, verifikasi, dan tindak lanjut.', 'silisda_sequences': 'Penghitung nomor laporan, kartu, dan registrasi.',
 'members': 'Anggota. NIK, alamat, dan nomor HP terenkripsi; `nik_hash` dan `phone_hash` adalah HMAC untuk mencegah duplikasi.', 'silisda_member_events': 'Riwayat keanggotaan dan penempatan.',
 'silisda_surveys': 'Survei kepuasan internal; satu jawaban per akun per triwulan.', 'silisda_asset_moves': 'Distribusi, mutasi, pemeliharaan, dan kebutuhan sarana.', 'silisda_cards': 'KTA bernomor dengan token QR acak, masa berlaku, dan pencabutan.', 'silisda_documents': 'Pusat bukti: berkas privat, SHA-256, status pemeriksaan, pemusnahan.',
 'silisda_audit': 'Jejak audit tindakan dan akses data sensitif.', 'silisda_wa_messages': 'Kotak masuk webhook; kunci unik mencegah pemrosesan ganda.', 'silisda_wa_sessions': 'Draf percakapan WhatsApp, isi terenkripsi.',
 'silisda_wa_media': 'Foto WhatsApp dan status unduhannya.', 'silisda_wa_outbox': 'Balasan keluar dengan kunci dedupe.', 'silisda_public_reports': 'Aduan masyarakat sebelum moderasi, terenkripsi.',
 'districts': 'Kecamatan.', 'villages': 'Desa/kelurahan beserta kode wilayah.', 'silisda_posyandu': 'Daftar Posyandu.', 'silisda_cadres': 'Kader Posyandu per desa; nomor telepon terenkripsi, tanpa NIK.', 'silisda_record_cadres': 'Kader pada laporan kegiatan dan pengembangan kapasitas.', 'silisda_profile_requests': 'Usulan perubahan data dari anggota; isi terenkripsi dan dikosongkan setelah diperiksa.', 'silisda_index_configs': 'Usulan dan persetujuan bobot indeks keaktifan.'}
tot = len(T)
o = ['# Skema Basis Data\n', f'Dibuat otomatis dari basis data MySQL 8.4 hasil `php artisan migrate` ({tot} tabel, {len(F)} relasi). Buat ulang dengan `ops/schema-doc.py` setelah migrasi baru.\n',
     '## Diagram relasi inti\n', '```mermaid', 'erDiagram']
core = {'districts','villages','users','members','silisda_records','silisda_record_links','silisda_record_members','silisda_record_revisions','silisda_documents','silisda_cards','silisda_member_events','silisda_assignments','silisda_attendance','silisda_wa_messages','silisda_wa_sessions','silisda_wa_media','silisda_public_reports','silisda_posyandu'}
for t, c, rt, rc in F:
    if t in core and rt in core: o.append(f'  {rt} ||--o{{ {t} : "{c}"')
o += ['```\n', '## Relasi lengkap\n', '| Tabel | Kolom | Merujuk |', '|---|---|---|'] + [f'| `{t}` | `{c}` | `{rt}.{rc}` |' for t, c, rt, rc in F]
o.append('\n## Tabel dan kolom\n\nKunci: PRI = utama, UNI = unik, MUL = terindeks.\n')
for t, cs in T.items():
    o.append(f'### `{t}`\n'); 
    if t in NOTE: o.append(NOTE[t] + '\n')
    o += ['| Kolom | Tipe | Boleh kosong | Kunci |', '|---|---|---|---|'] + [f'| `{c}` | {ty} | {"ya" if n=="YES" else "tidak"} | {k} |' for c, ty, n, k in cs] + ['']
open(out, 'w', encoding='utf8').write('\n'.join(o))
print(tot, 'tabel', len(F), 'relasi')
