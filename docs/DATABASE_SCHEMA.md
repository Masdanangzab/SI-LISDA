# Skema Basis Data

Dibuat otomatis dari basis data MySQL 8.4 hasil `php artisan migrate` (57 tabel, 92 relasi). Buat ulang dengan `ops/schema-doc.py` setelah migrasi baru.

## Diagram relasi inti

```mermaid
erDiagram
  villages ||--o{ members : "village_id"
  users ||--o{ silisda_assignments : "closed_by"
  users ||--o{ silisda_assignments : "created_by"
  villages ||--o{ silisda_assignments : "village_id"
  silisda_assignments ||--o{ silisda_attendance : "assignment_id"
  members ||--o{ silisda_attendance : "member_id"
  users ||--o{ silisda_attendance : "recorded_by"
  users ||--o{ silisda_cards : "issued_by"
  members ||--o{ silisda_cards : "member_id"
  users ||--o{ silisda_cards : "revoked_by"
  silisda_assignments ||--o{ silisda_documents : "assignment_id"
  users ||--o{ silisda_documents : "created_by"
  members ||--o{ silisda_documents : "member_id"
  silisda_records ||--o{ silisda_documents : "record_id"
  users ||--o{ silisda_documents : "reviewed_by"
  villages ||--o{ silisda_documents : "village_id"
  users ||--o{ silisda_member_events : "created_by"
  members ||--o{ silisda_member_events : "member_id"
  villages ||--o{ silisda_posyandu : "village_id"
  silisda_records ||--o{ silisda_public_reports : "record_id"
  villages ||--o{ silisda_public_reports : "village_id"
  silisda_records ||--o{ silisda_record_links : "record_id"
  members ||--o{ silisda_record_revisions : "member_id"
  silisda_records ||--o{ silisda_record_revisions : "record_id"
  users ||--o{ silisda_record_revisions : "user_id"
  users ||--o{ silisda_records : "created_by"
  members ||--o{ silisda_records : "member_id"
  silisda_records ||--o{ silisda_records : "post_id"
  silisda_posyandu ||--o{ silisda_records : "posyandu_id"
  users ||--o{ silisda_records : "verified_by"
  villages ||--o{ silisda_records : "village_id"
  members ||--o{ silisda_wa_media : "member_id"
  silisda_records ||--o{ silisda_wa_media : "record_id"
  silisda_records ||--o{ silisda_wa_messages : "record_id"
  members ||--o{ silisda_wa_sessions : "member_id"
  districts ||--o{ users : "district_id"
  members ||--o{ users : "member_id"
  villages ||--o{ users : "village_id"
  districts ||--o{ villages : "district_id"
```

## Relasi lengkap

| Tabel | Kolom | Merujuk |
|---|---|---|
| `members` | `village_id` | `villages.id` |
| `silisda_alerts` | `village_id` | `villages.id` |
| `silisda_articles` | `updated_by` | `users.id` |
| `silisda_asset_moves` | `created_by` | `users.id` |
| `silisda_asset_moves` | `member_id` | `members.id` |
| `silisda_asset_moves` | `record_id` | `silisda_records.id` |
| `silisda_asset_moves` | `to_village_id` | `villages.id` |
| `silisda_assignments` | `closed_by` | `users.id` |
| `silisda_assignments` | `created_by` | `users.id` |
| `silisda_assignments` | `village_id` | `villages.id` |
| `silisda_attendance` | `assignment_id` | `silisda_assignments.id` |
| `silisda_attendance` | `member_id` | `members.id` |
| `silisda_attendance` | `recorded_by` | `users.id` |
| `silisda_audit` | `user_id` | `users.id` |
| `silisda_cadres` | `posyandu_id` | `silisda_posyandu.id` |
| `silisda_cadres` | `village_id` | `villages.id` |
| `silisda_cards` | `issued_by` | `users.id` |
| `silisda_cards` | `member_id` | `members.id` |
| `silisda_cards` | `revoked_by` | `users.id` |
| `silisda_case_steps` | `case_id` | `silisda_cases.id` |
| `silisda_case_steps` | `user_id` | `users.id` |
| `silisda_cases` | `created_by` | `users.id` |
| `silisda_cases` | `record_id` | `silisda_records.id` |
| `silisda_cases` | `village_id` | `villages.id` |
| `silisda_documents` | `assignment_id` | `silisda_assignments.id` |
| `silisda_documents` | `case_id` | `silisda_cases.id` |
| `silisda_documents` | `created_by` | `users.id` |
| `silisda_documents` | `iks_review_id` | `silisda_iks_reviews.id` |
| `silisda_documents` | `innovation_metric_id` | `silisda_innovation_metrics.id` |
| `silisda_documents` | `member_id` | `members.id` |
| `silisda_documents` | `record_id` | `silisda_records.id` |
| `silisda_documents` | `reviewed_by` | `users.id` |
| `silisda_documents` | `village_id` | `villages.id` |
| `silisda_followups` | `record_id` | `silisda_records.id` |
| `silisda_followups` | `user_id` | `users.id` |
| `silisda_iks_reviews` | `created_by` | `users.id` |
| `silisda_iks_reviews` | `reviewed_by` | `users.id` |
| `silisda_iks_reviews` | `village_id` | `villages.id` |
| `silisda_index_configs` | `approved_by` | `users.id` |
| `silisda_index_configs` | `created_by` | `users.id` |
| `silisda_innovation_metrics` | `created_by` | `users.id` |
| `silisda_ipm_answers` | `report_id` | `silisda_ipm_reports.id` |
| `silisda_ipm_audit` | `report_id` | `silisda_ipm_reports.id` |
| `silisda_ipm_evidence` | `report_id` | `silisda_ipm_reports.id` |
| `silisda_ipm_evidence` | `source_document_id` | `silisda_documents.id` |
| `silisda_member_events` | `created_by` | `users.id` |
| `silisda_member_events` | `member_id` | `members.id` |
| `silisda_notifications` | `record_id` | `silisda_records.id` |
| `silisda_notifications` | `user_id` | `users.id` |
| `silisda_participants` | `member_id` | `members.id` |
| `silisda_participants` | `record_id` | `silisda_records.id` |
| `silisda_positions` | `created_by` | `users.id` |
| `silisda_positions` | `member_id` | `members.id` |
| `silisda_positions` | `village_id` | `villages.id` |
| `silisda_posyandu` | `village_id` | `villages.id` |
| `silisda_profile_requests` | `decided_by` | `users.id` |
| `silisda_profile_requests` | `member_id` | `members.id` |
| `silisda_public_reports` | `record_id` | `silisda_records.id` |
| `silisda_public_reports` | `village_id` | `villages.id` |
| `silisda_record_cadres` | `cadre_id` | `silisda_cadres.id` |
| `silisda_record_cadres` | `record_id` | `silisda_records.id` |
| `silisda_record_links` | `record_id` | `silisda_records.id` |
| `silisda_record_revisions` | `member_id` | `members.id` |
| `silisda_record_revisions` | `record_id` | `silisda_records.id` |
| `silisda_record_revisions` | `user_id` | `users.id` |
| `silisda_records` | `created_by` | `users.id` |
| `silisda_records` | `member_id` | `members.id` |
| `silisda_records` | `post_id` | `silisda_records.id` |
| `silisda_records` | `posyandu_id` | `silisda_posyandu.id` |
| `silisda_records` | `verified_by` | `users.id` |
| `silisda_records` | `village_id` | `villages.id` |
| `silisda_schedule_members` | `member_id` | `members.id` |
| `silisda_schedule_members` | `schedule_id` | `silisda_schedules.id` |
| `silisda_schedules` | `created_by` | `users.id` |
| `silisda_schedules` | `posyandu_id` | `silisda_posyandu.id` |
| `silisda_schedules` | `record_id` | `silisda_records.id` |
| `silisda_schedules` | `village_id` | `villages.id` |
| `silisda_surveys` | `user_id` | `users.id` |
| `silisda_targets` | `created_by` | `users.id` |
| `silisda_team_members` | `member_id` | `members.id` |
| `silisda_team_members` | `team_id` | `silisda_teams.id` |
| `silisda_teams` | `village_id` | `villages.id` |
| `silisda_wa_media` | `member_id` | `members.id` |
| `silisda_wa_media` | `record_id` | `silisda_records.id` |
| `silisda_wa_messages` | `record_id` | `silisda_records.id` |
| `silisda_wa_sessions` | `member_id` | `members.id` |
| `silisda_wilayah_corrections` | `user_id` | `users.id` |
| `silisda_wilayah_corrections` | `village_id` | `villages.id` |
| `users` | `district_id` | `districts.id` |
| `users` | `member_id` | `members.id` |
| `users` | `village_id` | `villages.id` |
| `villages` | `district_id` | `districts.id` |

## Tabel dan kolom

Kunci: PRI = utama, UNI = unik, MUL = terindeks.

### `cache`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `key` | varchar(255) | tidak | PRI |
| `value` | mediumtext | tidak |  |
| `expiration` | bigint | tidak | MUL |

### `cache_locks`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `key` | varchar(255) | tidak | PRI |
| `owner` | varchar(255) | tidak |  |
| `expiration` | bigint | tidak | MUL |

### `districts`

Kecamatan.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `code` | varchar(30) | tidak | UNI |
| `name` | varchar(150) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `failed_jobs`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `uuid` | varchar(255) | tidak | UNI |
| `connection` | varchar(255) | tidak | MUL |
| `queue` | varchar(255) | tidak |  |
| `payload` | longtext | tidak |  |
| `exception` | longtext | tidak |  |
| `failed_at` | timestamp | tidak |  |

### `job_batches`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | varchar(255) | tidak | PRI |
| `name` | varchar(255) | tidak |  |
| `total_jobs` | int | tidak |  |
| `pending_jobs` | int | tidak |  |
| `failed_jobs` | int | tidak |  |
| `failed_job_ids` | longtext | tidak |  |
| `options` | mediumtext | ya |  |
| `cancelled_at` | int | ya |  |
| `created_at` | int | tidak |  |
| `finished_at` | int | ya |  |

### `jobs`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `queue` | varchar(255) | tidak | MUL |
| `payload` | longtext | tidak |  |
| `attempts` | smallint unsigned | tidak |  |
| `reserved_at` | int unsigned | ya |  |
| `available_at` | int unsigned | tidak |  |
| `created_at` | int unsigned | tidak |  |

### `members`

Anggota. NIK, alamat, dan nomor HP terenkripsi; `nik_hash` dan `phone_hash` adalah HMAC untuk mencegah duplikasi.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `name` | varchar(150) | tidak |  |
| `nik` | text | tidak |  |
| `nik_hash` | char(64) | tidak | UNI |
| `gender` | varchar(1) | tidak |  |
| `birth_date` | date | ya |  |
| `appointed_on` | date | ya |  |
| `address` | text | ya |  |
| `phone` | text | ya |  |
| `position` | varchar(100) | ya |  |
| `sk_number` | varchar(150) | ya |  |
| `active` | tinyint(1) | tidak |  |
| `card_token` | char(36) | tidak | UNI |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `reg_no` | varchar(40) | ya | UNI |
| `birth_place` | varchar(100) | ya |  |
| `education` | varchar(30) | ya |  |
| `occupation` | varchar(100) | ya |  |
| `photo_path` | varchar(255) | ya |  |
| `phone_hash` | char(64) | ya | UNI |
| `wa_registered_at` | datetime | ya |  |

### `migrations`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | int unsigned | tidak | PRI |
| `migration` | varchar(255) | tidak |  |
| `batch` | int | tidak |  |

### `password_reset_tokens`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `email` | varchar(255) | tidak | PRI |
| `token` | varchar(255) | tidak |  |
| `created_at` | timestamp | ya |  |

### `personal_access_tokens`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `tokenable_type` | varchar(255) | tidak | MUL |
| `tokenable_id` | bigint unsigned | tidak |  |
| `name` | text | tidak |  |
| `token` | varchar(64) | tidak | UNI |
| `abilities` | text | ya |  |
| `last_used_at` | timestamp | ya |  |
| `expires_at` | timestamp | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `sessions`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | varchar(255) | tidak | PRI |
| `user_id` | bigint unsigned | ya | MUL |
| `ip_address` | varchar(45) | ya |  |
| `user_agent` | text | ya |  |
| `payload` | longtext | tidak |  |
| `last_activity` | int | tidak | MUL |

### `silisda_alerts`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `snapshot_date` | date | tidak |  |
| `kind` | varchar(40) | tidak |  |
| `quantity` | int unsigned | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_articles`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `slug` | varchar(120) | tidak | UNI |
| `title` | varchar(150) | tidak |  |
| `category` | varchar(40) | tidak |  |
| `summary` | varchar(250) | tidak |  |
| `body` | text | tidak |  |
| `published_at` | timestamp | ya | MUL |
| `updated_by` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_asset_moves`

Distribusi, mutasi, pemeliharaan, dan kebutuhan sarana.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `record_id` | bigint unsigned | tidak | MUL |
| `kind` | varchar(20) | tidak |  |
| `quantity` | int unsigned | tidak |  |
| `moved_on` | date | tidak |  |
| `to_village_id` | bigint unsigned | ya | MUL |
| `member_id` | bigint unsigned | ya | MUL |
| `note` | varchar(500) | ya |  |
| `created_by` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_assignments`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `created_by` | bigint unsigned | tidak | MUL |
| `title` | varchar(200) | tidak |  |
| `duty_date` | date | tidak |  |
| `location` | varchar(250) | tidak |  |
| `status` | varchar(20) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `spt_no` | varchar(100) | ya |  |
| `kind` | varchar(12) | tidak |  |
| `start_time` | time | ya |  |
| `end_time` | time | ya |  |
| `lat` | decimal(10,7) | ya |  |
| `lon` | decimal(10,7) | ya |  |
| `instruction` | varchar(1000) | ya |  |
| `closed_by` | bigint unsigned | ya | MUL |

### `silisda_attendance`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `assignment_id` | bigint unsigned | tidak | MUL |
| `member_id` | bigint unsigned | tidak | MUL |
| `recorded_by` | bigint unsigned | tidak | MUL |
| `presence` | varchar(12) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `checkin_at` | datetime | ya |  |
| `lat` | decimal(10,7) | ya |  |
| `lon` | decimal(10,7) | ya |  |

### `silisda_audit`

Jejak audit tindakan dan akses data sensitif.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `user_id` | bigint unsigned | ya | MUL |
| `action` | varchar(60) | tidak |  |
| `resource` | varchar(50) | tidak | MUL |
| `resource_id` | bigint unsigned | ya |  |
| `created_at` | timestamp | tidak |  |

### `silisda_cadres`

Kader Posyandu per desa; nomor telepon terenkripsi, tanpa NIK.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `posyandu_id` | bigint unsigned | ya | MUL |
| `name` | varchar(150) | tidak |  |
| `gender` | varchar(1) | tidak |  |
| `phone` | text | ya |  |
| `sk_number` | varchar(150) | ya |  |
| `since` | date | ya |  |
| `active` | tinyint(1) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_cards`

KTA bernomor dengan token QR acak, masa berlaku, dan pencabutan.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `member_id` | bigint unsigned | tidak | MUL |
| `card_no` | varchar(40) | tidak | UNI |
| `token` | char(36) | tidak | UNI |
| `issued_on` | date | tidak |  |
| `valid_until` | date | tidak |  |
| `status` | varchar(12) | tidak |  |
| `revoked_at` | datetime | ya |  |
| `revoked_reason` | varchar(300) | ya |  |
| `issued_by` | bigint unsigned | ya | MUL |
| `revoked_by` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_case_steps`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `case_id` | bigint unsigned | tidak | MUL |
| `stage` | varchar(20) | tidak |  |
| `step_on` | date | tidak |  |
| `due_on` | date | ya |  |
| `letter_no` | varchar(120) | ya |  |
| `note` | varchar(1000) | tidak |  |
| `user_id` | bigint unsigned | tidak | MUL |
| `created_at` | timestamp | tidak |  |

### `silisda_cases`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `case_no` | varchar(30) | ya | UNI |
| `village_id` | bigint unsigned | tidak | MUL |
| `record_id` | bigint unsigned | ya | MUL |
| `category` | varchar(40) | tidak |  |
| `regulation` | varchar(250) | tidak |  |
| `subject_type` | varchar(20) | tidak |  |
| `subject` | text | ya |  |
| `location` | varchar(250) | tidak |  |
| `lat` | decimal(10,7) | ya |  |
| `lon` | decimal(10,7) | ya |  |
| `description` | text | tidak |  |
| `found_on` | date | tidak | MUL |
| `stage` | varchar(20) | tidak | MUL |
| `due_on` | date | ya | MUL |
| `outcome` | varchar(20) | ya |  |
| `closed_on` | date | ya |  |
| `served` | int unsigned | ya |  |
| `created_by` | bigint unsigned | tidak | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_documents`

Pusat bukti: berkas privat, SHA-256, status pemeriksaan, pemusnahan.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | ya | MUL |
| `record_id` | bigint unsigned | ya | MUL |
| `created_by` | bigint unsigned | ya | MUL |
| `reviewed_by` | bigint unsigned | ya | MUL |
| `year` | smallint unsigned | tidak |  |
| `title` | varchar(200) | tidak |  |
| `category` | varchar(30) | tidak |  |
| `indicator` | varchar(4) | ya |  |
| `path` | varchar(255) | tidak | UNI |
| `sha256` | char(64) | tidak |  |
| `bytes` | bigint unsigned | tidak |  |
| `status` | varchar(20) | tidak |  |
| `review_note` | varchar(500) | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `assignment_id` | bigint unsigned | ya | MUL |
| `iks_review_id` | bigint unsigned | ya | MUL |
| `innovation_metric_id` | bigint unsigned | ya | MUL |
| `member_id` | bigint unsigned | ya | MUL |
| `source` | varchar(12) | tidak |  |
| `captured_at` | datetime | ya |  |
| `lat` | decimal(10,7) | ya |  |
| `lon` | decimal(10,7) | ya |  |
| `purged_at` | datetime | ya |  |
| `purge_reason` | varchar(300) | ya |  |
| `case_id` | bigint unsigned | ya | MUL |

### `silisda_followups`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `record_id` | bigint unsigned | tidak | MUL |
| `user_id` | bigint unsigned | ya | MUL |
| `status` | varchar(20) | tidak |  |
| `note` | varchar(1000) | tidak |  |
| `agency` | varchar(150) | ya |  |
| `created_at` | datetime | tidak |  |

### `silisda_iks_reviews`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `period` | date | tidak |  |
| `rubric` | varchar(30) | tidak |  |
| `measures` | json | tidak |  |
| `status` | varchar(20) | tidak |  |
| `created_by` | bigint unsigned | tidak | MUL |
| `reviewed_by` | bigint unsigned | ya | MUL |
| `review_note` | varchar(500) | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_index_configs`

Usulan dan persetujuan bobot indeks keaktifan.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `version` | varchar(30) | tidak | UNI |
| `weights` | json | tidak |  |
| `status` | varchar(12) | tidak |  |
| `note` | varchar(500) | ya |  |
| `created_by` | bigint unsigned | ya | MUL |
| `approved_by` | bigint unsigned | ya | MUL |
| `approved_at` | datetime | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_innovation_metrics`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `metric` | varchar(40) | tidak | MUL |
| `measured_on` | date | tidak |  |
| `value` | decimal(14,2) | tidak |  |
| `source` | varchar(250) | tidak |  |
| `created_by` | bigint unsigned | tidak | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_ipm_answers`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `report_id` | bigint unsigned | tidak | MUL |
| `indicator` | varchar(4) | tidak |  |
| `answer` | varchar(12) | tidak |  |
| `frequency` | int unsigned | ya |  |
| `notes` | text | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `likert` | decimal(5,2) | ya |  |

### `silisda_ipm_audit`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `report_id` | bigint unsigned | tidak | MUL |
| `actor` | varchar(191) | tidak |  |
| `action` | varchar(32) | tidak |  |
| `details` | json | tidak |  |
| `created_at` | timestamp | tidak |  |

### `silisda_ipm_evidence`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `report_id` | bigint unsigned | tidak | MUL |
| `indicator` | varchar(4) | tidak |  |
| `path` | varchar(255) | tidak | UNI |
| `original_name` | varchar(255) | tidak |  |
| `mime` | varchar(120) | tidak |  |
| `bytes` | bigint unsigned | tidak |  |
| `uploaded_by` | varchar(191) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `source_document_id` | bigint unsigned | ya | MUL |
| `sha256` | char(64) | ya |  |
| `superseded_at` | timestamp | ya |  |
| `replacement_id` | bigint unsigned | ya | UNI |

### `silisda_ipm_reports`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `year` | smallint unsigned | tidak | UNI |
| `instrument_version` | varchar(30) | tidak |  |
| `instrument_snapshot` | json | tidak |  |
| `status` | varchar(20) | tidak |  |
| `submitted_by` | varchar(191) | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `likert_max` | tinyint unsigned | ya |  |
| `likert_source` | varchar(250) | ya |  |

### `silisda_member_events`

Riwayat keanggotaan dan penempatan.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `member_id` | bigint unsigned | tidak | MUL |
| `kind` | varchar(25) | tidak |  |
| `title` | varchar(200) | tidak |  |
| `event_date` | date | tidak |  |
| `number` | varchar(150) | ya |  |
| `note` | varchar(1000) | ya |  |
| `created_by` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_nik_index_state`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | tinyint unsigned | tidak | PRI |
| `fingerprint` | char(64) | tidak |  |

### `silisda_notifications`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `user_id` | bigint unsigned | tidak | MUL |
| `record_id` | bigint unsigned | ya | MUL |
| `level` | varchar(10) | tidak |  |
| `title` | varchar(200) | tidak |  |
| `read_at` | datetime | ya |  |
| `created_at` | datetime | tidak |  |
| `link` | varchar(200) | ya |  |

### `silisda_participants`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `record_id` | bigint unsigned | tidak | MUL |
| `member_id` | bigint unsigned | tidak | MUL |
| `presence` | varchar(12) | tidak |  |
| `competency` | varchar(150) | ya |  |
| `certificate_no` | varchar(60) | ya | UNI |
| `valid_until` | date | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `score_before` | tinyint unsigned | ya |  |
| `score_after` | tinyint unsigned | ya |  |
| `evaluation_note` | varchar(300) | ya |  |

### `silisda_positions`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `member_id` | bigint unsigned | ya | MUL |
| `holder_name` | varchar(150) | tidak |  |
| `title` | varchar(40) | tidak |  |
| `duty_area` | varchar(200) | ya |  |
| `sk_number` | varchar(150) | ya |  |
| `start_on` | date | tidak |  |
| `end_on` | date | ya |  |
| `created_by` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_posyandu`

Daftar Posyandu.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `name` | varchar(150) | tidak |  |
| `address` | varchar(250) | ya |  |
| `lat` | decimal(10,7) | ya |  |
| `lon` | decimal(10,7) | ya |  |
| `active` | tinyint(1) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_profile_requests`

Usulan perubahan data dari anggota; isi terenkripsi dan dikosongkan setelah diperiksa.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `member_id` | bigint unsigned | tidak | MUL |
| `payload` | text | ya |  |
| `status` | varchar(12) | tidak | MUL |
| `note` | varchar(300) | ya |  |
| `decided_by` | bigint unsigned | ya | MUL |
| `decided_at` | datetime | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_public_reports`

Aduan masyarakat sebelum moderasi, terenkripsi.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `tracking_hash` | char(64) | tidak | UNI |
| `category` | varchar(30) | tidak |  |
| `description` | text | tidak |  |
| `status` | varchar(20) | tidak |  |
| `record_id` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `ticket` | varchar(30) | ya | UNI |
| `contact` | text | ya |  |
| `lat` | decimal(10,7) | ya |  |
| `lon` | decimal(10,7) | ya |  |
| `photo_path` | varchar(255) | ya |  |
| `photo_sha256` | char(64) | ya |  |
| `photo_bytes` | bigint unsigned | ya |  |

### `silisda_record_cadres`

Kader pada laporan kegiatan dan pengembangan kapasitas.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `record_id` | bigint unsigned | tidak | MUL |
| `cadre_id` | bigint unsigned | tidak | MUL |
| `created_at` | timestamp | ya |  |

### `silisda_record_links`

Menampilkan satu laporan pada beberapa menu tanpa menyalin baris.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `record_id` | bigint unsigned | tidak | MUL |
| `module` | varchar(25) | tidak | MUL |

### `silisda_record_revisions`

Riwayat pembuatan, perubahan, verifikasi, dan tindak lanjut.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `record_id` | bigint unsigned | tidak | MUL |
| `user_id` | bigint unsigned | ya | MUL |
| `member_id` | bigint unsigned | ya | MUL |
| `action` | varchar(30) | tidak |  |
| `changes` | json | ya |  |
| `note` | varchar(500) | ya |  |
| `created_at` | datetime | tidak |  |

### `silisda_records`

Satu tabel laporan untuk semua kanal (web, portal, WhatsApp, API, aduan publik). Kolom `details` berisi isian khas modul.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `module` | varchar(25) | tidak | MUL |
| `title` | varchar(200) | tidak |  |
| `record_date` | date | tidak |  |
| `details` | json | tidak |  |
| `archived_at` | timestamp | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `report_no` | varchar(40) | ya | UNI |
| `source` | varchar(12) | tidak |  |
| `category` | varchar(40) | ya |  |
| `member_id` | bigint unsigned | ya | MUL |
| `created_by` | bigint unsigned | ya | MUL |
| `occurred_at` | datetime | ya |  |
| `personnel` | int unsigned | ya |  |
| `lat` | decimal(10,7) | ya |  |
| `lon` | decimal(10,7) | ya |  |
| `loc_source` | varchar(30) | ya |  |
| `loc_received_at` | datetime | ya |  |
| `loc_flag` | varchar(20) | ya |  |
| `priority` | varchar(10) | ya |  |
| `handling_status` | varchar(20) | ya |  |
| `verify_status` | varchar(15) | tidak | MUL |
| `verified_by` | bigint unsigned | ya | MUL |
| `verified_at` | datetime | ya |  |
| `verify_note` | varchar(500) | ya |  |
| `client_uuid` | char(36) | ya | UNI |
| `post_id` | bigint unsigned | ya | MUL |
| `posyandu_id` | bigint unsigned | ya | MUL |
| `reporter` | text | ya |  |

### `silisda_schedule_members`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `schedule_id` | bigint unsigned | tidak | PRI |
| `member_id` | bigint unsigned | tidak | PRI |

### `silisda_schedules`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `kind` | varchar(12) | tidak |  |
| `record_id` | bigint unsigned | ya | MUL |
| `posyandu_id` | bigint unsigned | ya | MUL |
| `title` | varchar(150) | tidak |  |
| `weekday` | tinyint unsigned | ya |  |
| `on_date` | date | ya |  |
| `start_time` | time | tidak |  |
| `end_time` | time | tidak |  |
| `created_by` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_sequences`

Penghitung nomor laporan, kartu, dan registrasi.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `name` | varchar(40) | tidak | PRI |
| `value` | bigint unsigned | tidak |  |

### `silisda_surveys`

Survei kepuasan internal; satu jawaban per akun per triwulan.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `user_id` | bigint unsigned | tidak | MUL |
| `period` | char(7) | tidak | MUL |
| `role` | varchar(20) | tidak |  |
| `ease` | tinyint unsigned | tidak |  |
| `speed` | tinyint unsigned | tidak |  |
| `clarity` | tinyint unsigned | tidak |  |
| `benefit` | tinyint unsigned | tidak |  |
| `comment` | varchar(500) | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_targets`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `year` | smallint unsigned | tidak | MUL |
| `metric` | varchar(40) | tidak |  |
| `target` | int unsigned | tidak |  |
| `basis` | varchar(300) | tidak |  |
| `created_by` | bigint unsigned | ya | MUL |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_team_members`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `team_id` | bigint unsigned | tidak | MUL |
| `member_id` | bigint unsigned | tidak | MUL |
| `position` | varchar(20) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_teams`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `kind` | varchar(40) | tidak |  |
| `label` | varchar(100) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_wa_media`

Foto WhatsApp dan status unduhannya.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `member_id` | bigint unsigned | tidak | MUL |
| `draft_uuid` | char(36) | tidak | MUL |
| `record_id` | bigint unsigned | ya | MUL |
| `media_id` | varchar(191) | tidak |  |
| `dedupe` | char(64) | tidak | UNI |
| `status` | varchar(12) | tidak | MUL |
| `path` | varchar(255) | ya |  |
| `attempts` | tinyint unsigned | tidak |  |
| `error` | varchar(200) | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_wa_messages`

Kotak masuk webhook; kunci unik mencegah pemrosesan ganda.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `message_hash` | char(64) | tidak | UNI |
| `sender_hash` | char(64) | tidak | MUL |
| `type` | varchar(20) | tidak |  |
| `payload` | text | ya |  |
| `sent_ts` | bigint unsigned | tidak |  |
| `status` | varchar(12) | tidak | MUL |
| `attempts` | tinyint unsigned | tidak |  |
| `error` | varchar(200) | ya |  |
| `record_id` | bigint unsigned | ya | MUL |
| `received_at` | datetime | tidak |  |
| `processed_at` | datetime | ya |  |

### `silisda_wa_outbox`

Balasan keluar dengan kunci dedupe.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `dedupe` | char(64) | tidak | UNI |
| `payload` | text | ya |  |
| `status` | varchar(12) | tidak | MUL |
| `attempts` | tinyint unsigned | tidak |  |
| `error` | varchar(200) | ya |  |
| `created_at` | datetime | tidak |  |
| `sent_at` | datetime | ya |  |

### `silisda_wa_sessions`

Draf percakapan WhatsApp, isi terenkripsi.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `member_id` | bigint unsigned | tidak | UNI |
| `state` | varchar(20) | tidak |  |
| `draft` | text | tidak |  |
| `draft_uuid` | char(36) | tidak |  |
| `expires_at` | datetime | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |

### `silisda_wilayah_corrections`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `village_id` | bigint unsigned | tidak | MUL |
| `user_id` | bigint unsigned | ya | MUL |
| `before` | json | tidak |  |
| `after` | json | tidak |  |
| `reason` | varchar(500) | tidak |  |
| `created_at` | timestamp | tidak |  |

### `silisda_wilayah_imports`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `source` | varchar(500) | tidak |  |
| `sha256` | char(64) | tidak |  |
| `created_at` | timestamp | tidak |  |

### `users`

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `name` | varchar(255) | tidak |  |
| `email` | varchar(255) | tidak | UNI |
| `email_verified_at` | timestamp | ya |  |
| `password` | varchar(255) | tidak |  |
| `remember_token` | varchar(100) | ya |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `role` | varchar(25) | tidak |  |
| `active` | tinyint(1) | tidak |  |
| `district_id` | bigint unsigned | ya | MUL |
| `village_id` | bigint unsigned | ya | MUL |
| `member_id` | bigint unsigned | ya | UNI |
| `totp_secret` | text | ya |  |
| `totp_enabled_at` | datetime | ya |  |
| `totp_last_step` | bigint unsigned | ya |  |
| `must_change_password` | tinyint(1) | tidak |  |
| `last_login_at` | datetime | ya |  |

### `villages`

Desa/kelurahan beserta kode wilayah.

| Kolom | Tipe | Boleh kosong | Kunci |
|---|---|---|---|
| `id` | bigint unsigned | tidak | PRI |
| `district_id` | bigint unsigned | tidak | MUL |
| `code` | varchar(30) | tidak | UNI |
| `name` | varchar(150) | tidak |  |
| `type` | varchar(15) | tidak |  |
| `created_at` | timestamp | ya |  |
| `updated_at` | timestamp | ya |  |
| `active` | tinyint(1) | tidak |  |
