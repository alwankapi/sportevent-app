# BANANUSPORTEVENT — Database Dictionary

**Dokumen:** Database Dictionary / Data Definition Specification  
**Produk:** BANANUSPORTEVENT — Sports Event Management Platform  
**Versi:** 1.0  
**Tanggal:** 27 November 2026  
**Status:** Draft untuk review sebelum migration  
**Acuan:** `BANANUSPORTEVENT_PRD_v1.1.md`, `BANANUSPORTEVENT_SYSTEM_ARCHITECTURE_v1.0.md`, dan `BANANUSPORTEVENT_DATABASE_ERD_v1.0.md`  
**Database:** MySQL, storage engine InnoDB, character set `utf8mb4`, collation `utf8mb4_unicode_ci` (atau collation `utf8mb4_0900_ai_ci` bila versi server mendukung dan konsisten di seluruh environment).

> Dokumen ini menerjemahkan ERD menjadi spesifikasi kolom dan constraint yang siap diturunkan menjadi Laravel migrations. Tipe dan panjang adalah baseline rekomendasi, bukan migration final. Perubahan yang memperkuat integritas data dari ERD diberi penanda **[PENGUATAN]**. Semua constraint lintas entitas tetap harus dites melalui integration/feature tests, bukan hanya diasumsikan aman karena ada validasi UI.

---

## 1. Konvensi Database

### 1.1 Konvensi umum

| Area | Standar |
|---|---|
| Primary key | `BIGINT UNSIGNED AUTO_INCREMENT` dengan nama `id`, kecuali tabel pivot tertentu yang sengaja menggunakan composite primary key setelah diputuskan saat migration. Baseline dokumen ini memakai `id` agar konsisten dengan ERD. |
| Foreign key | `BIGINT UNSIGNED`, tipe harus sama persis dengan PK yang dirujuk. |
| String | `VARCHAR` dengan panjang secukupnya; hindari `TEXT` untuk kolom yang perlu unique/index. |
| Deskripsi panjang | `TEXT`; gunakan `LONGTEXT` hanya jika ada kebutuhan terdokumentasi. |
| Status | `VARCHAR(30)` dengan validasi aplikasi dan `CHECK` constraint bila versi MySQL target mendukung enforcement. Jangan memakai MySQL `ENUM` untuk status yang mungkin berkembang. |
| Boolean | `BOOLEAN` (alias `TINYINT(1)` pada MySQL), default eksplisit. |
| Tanggal | `DATE` untuk tanggal kalender; `DATETIME` untuk waktu event/pertandingan. |
| Timestamp teknis | `created_at`, `updated_at` menggunakan `DATETIME`/Laravel timestamps; disimpan UTC. |
| JSON | Hanya untuk konfigurasi fleksibel atau snapshot historis. Data inti yang perlu FK, unique, atau filter rutin harus menjadi kolom relasional. |
| Uang/nilai poin pecahan | `DECIMAL(p,s)`, jangan memakai `FLOAT`/`DOUBLE` untuk nilai yang harus konsisten. |
| Soft delete | Tidak otomatis dipasang di semua tabel. Gunakan status/lifecycle untuk data historis kompetisi. |
| Engine | InnoDB wajib untuk transaksi dan foreign key. |
| Charset | `utf8mb4` untuk dukungan nama dan konten multibahasa. |

### 1.2 Kolom audit standar

Kecuali dinyatakan lain, tabel master dan transaksional memakai:

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---:|---|---|
| `created_at` | `DATETIME` | Ya | `NULL` | Waktu record dibuat, UTC. |
| `updated_at` | `DATETIME` | Ya | `NULL` | Waktu record terakhir diubah, UTC. |

Tidak semua tabel perlu `deleted_at`. Untuk tabel yang disebut menggunakan soft delete, tambahkan `deleted_at DATETIME NULL` dan index bila memang diperlukan oleh pola query.

### 1.3 Format nilai dan waktu

- Simpan timestamp operasional dalam UTC; konversi ke timezone event/venue saat ditampilkan.
- Event/venue dapat memiliki `timezone` IANA, misalnya `Asia/Jakarta`.
- Skor dan statistik integer tidak boleh negatif, kecuali aturan khusus secara eksplisit mengizinkan nilai lain.
- Slug disimpan lowercase dan dinormalisasi di application layer.
- Nomor punggung disimpan sebagai `VARCHAR(10)` agar mendukung nomor khusus seperti `00`; normalisasi untuk constraint dilakukan sebelum penyimpanan.
- JSON harus tervalidasi terhadap schema aplikasi dan memiliki versi konfigurasi bila formatnya dapat berubah.

### 1.4 Konvensi penamaan Laravel

- Nama tabel snake_case plural.
- Nama kolom snake_case.
- Foreign key: `{singular_table}_id`, contohnya `event_id`.
- Boolean menggunakan prefix `is_`/`has_` bila memperjelas makna.
- Status disimpan sebagai string terkontrol dan didefinisikan dalam PHP enum/value object atau constants.

---

## 2. Ikhtisar Tabel

| # | Domain | Tabel | Fungsi |
|---:|---|---|---|
| 1 | IAM | `users` | Akun pengguna platform. |
| 2 | IAM | `roles` | Definisi peran dan scope akses. |
| 3 | IAM | `permissions` | Katalog hak akses. |
| 4 | IAM | `role_permissions` | Relasi role-permission. |
| 5 | IAM | `user_roles` | Role global/platform yang dimiliki user. |
| 6 | IAM | `event_user_assignments` | Penugasan user pada event. |
| 7 | IAM | `match_user_assignments` | Penugasan operator/petugas pada pertandingan. |
| 8 | Event & Sport | `sports` | Master cabang olahraga. |
| 9 | Event & Sport | `events` | Event olahraga. |
| 10 | Event & Sport | `event_settings` | Pengaturan fleksibel per event. |
| 11 | Event & Sport | `competitions` | Kompetisi di dalam event. |
| 12 | Event & Sport | `competition_rule_sets` | Versi regulasi dan konfigurasi kompetisi. |
| 13 | Structure | `competition_stages` | Tahapan kompetisi. |
| 14 | Structure | `competition_groups` | Grup dalam suatu stage. |
| 15 | Participants | `teams` | Identitas global tim. |
| 16 | Participants | `players` | Identitas global pemain. |
| 17 | Participants | `team_competitions` | Pendaftaran tim pada kompetisi. |
| 18 | Participants | `competition_rosters` | Roster pemain per pendaftaran tim/kompetisi. |
| 19 | Participants | `roster_movements` | Histori transfer/perpindahan roster. |
| 20 | Structure | `group_teams` | Penempatan pendaftaran tim ke grup. |
| 21 | Venue & Schedule | `venues` | Venue milik event. |
| 22 | Venue & Schedule | `competition_venues` | Venue yang diizinkan untuk kompetisi. |
| 23 | Venue & Schedule | `matches` | Jadwal dan hasil pertandingan. |
| 24 | Bracket | `bracket_slots` | Sumber peserta untuk slot pertandingan knockout. |
| 25 | Venue & Schedule | `match_officials` | Data petugas pertandingan. |
| 26 | Match Operations | `match_sets` | Skor tiap set, terutama volleyball. |
| 27 | Match Operations | `match_events` | Timeline kejadian pertandingan. |
| 28 | Match Operations | `match_lineups` | Lineup tim untuk satu pertandingan. |
| 29 | Match Operations | `match_lineup_players` | Pemain yang masuk lineup. |
| 30 | Match Operations | `match_result_revisions` | Riwayat koreksi hasil final. |
| 31 | Standings & Stats | `standing_tables` | Satu konteks/tabel klasemen. |
| 32 | Standings & Stats | `standing_rows` | Baris klasemen per tim-kompetisi. |
| 33 | Standings & Stats | `player_competition_statistics` | Agregat statistik pemain per kompetisi. |
| 34 | Audit | `activity_logs` | Catatan aktivitas penting. |
| 35 | Registration | `team_registration_submissions` | Pengajuan publik tanpa akun, terpisah peserta resmi. |
| 36 | Registration | `submission_players` | Roster awal pengajuan sebelum approval. |

---

# 3. Identity & Access Management (IAM)

## 3.1 `users`

**Fungsi:** Akun internal Super Admin, Event Admin, dan Match Operator. Pengunjung publik tidak diwajibkan memiliki akun.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID user. |
| `name` | `VARCHAR(150)` | Tidak | — | — | Nama tampilan. |
| `email` | `VARCHAR(191)` | Tidak | — | UQ | Email login, dinormalisasi lowercase. |
| `email_verified_at` | `DATETIME` | Ya | `NULL` | — | Waktu verifikasi email. |
| `password` | `VARCHAR(255)` | Tidak | — | — | Password hash, bukan plaintext. |
| `phone` | `VARCHAR(30)` | Ya | `NULL` | — | Kontak opsional. |
| `avatar_path` | `VARCHAR(500)` | Ya | `NULL` | — | Path media avatar. |
| `status` | `VARCHAR(20)` | Tidak | `active` | IDX | `active`, `inactive`, `suspended`. |
| `last_login_at` | `DATETIME` | Ya | `NULL` | — | Login terakhir. |
| `remember_token` | `VARCHAR(100)` | Ya | `NULL` | — | Dukungan remember-me Laravel. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(email)`, `INDEX(status)`.  
**Validasi:** email valid dan lowercase; password disimpan menggunakan Laravel Hash; user suspended tidak dapat login.

## 3.2 `roles`

**Fungsi:** Katalog peran. Role assignment event/match tetap dicatat pada tabel assignment agar akses memiliki konteks.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID role. |
| `code` | `VARCHAR(60)` | Tidak | — | UQ | Kode stabil: `super_admin`, `event_admin`, `match_operator`. |
| `name` | `VARCHAR(100)` | Tidak | — | — | Nama role untuk UI. |
| `scope` | `VARCHAR(20)` | Tidak | `platform` | IDX | `platform`, `event`, `match`. |
| `description` | `VARCHAR(500)` | Ya | `NULL` | — | Deskripsi role. |
| `is_system` | `BOOLEAN` | Tidak | `TRUE` | — | Role bawaan sistem tidak boleh dihapus sembarangan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(code)`, `INDEX(scope)`.  
**Validasi:** `user_roles` hanya boleh menghubungkan role scope `platform`; event assignment hanya role scope `event`; match assignment hanya role scope `match`.

## 3.3 `permissions`

**Fungsi:** Katalog permission dengan kode seperti `event.update`, `team.manage`, atau `match.score.update`.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID permission. |
| `code` | `VARCHAR(100)` | Tidak | — | UQ | Kode permission stabil. |
| `name` | `VARCHAR(120)` | Tidak | — | — | Label permission. |
| `module` | `VARCHAR(60)` | Tidak | — | IDX | Modul pemilik permission. |
| `description` | `VARCHAR(500)` | Ya | `NULL` | — | Penjelasan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(code)`, `INDEX(module)`.  
**Validasi:** kode permission tidak berubah hanya karena label UI berubah.

## 3.4 `role_permissions`

**Fungsi:** Pivot role dan permission.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID relasi. |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `roles.id` | Role. |
| `permission_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `permissions.id` | Permission. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(role_id, permission_id)`, `INDEX(permission_id)`.  
**FK action:** `ON DELETE CASCADE` hanya untuk pivot; role/permission yang sudah dipakai sebaiknya dinonaktifkan, bukan dihapus.

## 3.5 `user_roles`

**Fungsi:** Role global/platform yang melekat pada user, terutama Super Admin. Role Event Admin dan Operator diberikan melalui assignment kontekstual.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID relasi. |
| `user_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `users.id` | User. |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `roles.id` | Role scope platform. |
| `assigned_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Pemberi role. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Waktu pemberian role. |

**Index:** `UNIQUE(user_id, role_id)`, `INDEX(role_id)`.  
**Validasi:** role yang dimasukkan harus `scope = platform`.

## 3.6 `event_user_assignments`

**Fungsi:** Penugasan Event Admin atau role event lain kepada satu event tertentu.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID assignment. |
| `event_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `events.id` | Event yang dikelola. |
| `user_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `users.id` | User penerima akses. |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `roles.id` | Role scope event. |
| `assigned_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Super Admin/pemberi penugasan. |
| `status` | `VARCHAR(20)` | Tidak | `active` | IDX | `active`, `revoked`, `expired`. |
| `starts_at` | `DATETIME` | Ya | `NULL` | — | Awal masa penugasan. |
| `ends_at` | `DATETIME` | Ya | `NULL` | — | Akhir masa penugasan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(event_id, user_id, role_id)`, `INDEX(user_id, status)`, `INDEX(event_id, status)`.  
**Validasi:** role harus scope event; `ends_at` harus sesudah `starts_at`; pencabutan akses mengubah status, bukan menghapus histori.

## 3.7 `match_user_assignments`

**Fungsi:** Penugasan Match Operator/petugas pada pertandingan tertentu.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID assignment. |
| `match_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `matches.id` | Pertandingan. |
| `user_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `users.id` | Petugas. |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `roles.id` | Role scope match. |
| `assigned_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Pemberi tugas. |
| `status` | `VARCHAR(20)` | Tidak | `active` | IDX | `active`, `revoked`, `completed`. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(match_id, user_id, role_id)`, `INDEX(user_id, status)`, `INDEX(match_id, status)`.  
**Validasi:** role harus scope match; user hanya dapat mengoperasikan pertandingan yang assignment-nya aktif.

---

# 4. Event, Sport, dan Competition

## 4.1 `sports`

**Fungsi:** Master cabang olahraga dan identifikasi strategi rules engine.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID sport. |
| `code` | `VARCHAR(40)` | Tidak | — | UQ | `football`, `futsal`, `volleyball`. |
| `name` | `VARCHAR(100)` | Tidak | — | — | Nama cabang olahraga. |
| `scoring_model` | `VARCHAR(40)` | Tidak | — | — | Contoh `goal_based`, `set_based`; dipakai untuk memilih strategy. |
| `description` | `TEXT` | Ya | `NULL` | — | Deskripsi. |
| `is_active` | `BOOLEAN` | Tidak | `TRUE` | IDX | Apakah sport tersedia untuk kompetisi baru. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(code)`, `INDEX(is_active)`.  
**Seed awal:** football, futsal, volleyball.

## 4.2 `events`

**Fungsi:** Identitas event olahraga pada platform.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID event. |
| `name` | `VARCHAR(180)` | Tidak | — | — | Nama event. |
| `slug` | `VARCHAR(191)` | Tidak | — | UQ | Slug publik global. |
| `description` | `TEXT` | Ya | `NULL` | — | Deskripsi event. |
| `organizer_name` | `VARCHAR(180)` | Ya | `NULL` | — | Nama penyelenggara. |
| `location` | `VARCHAR(255)` | Ya | `NULL` | — | Lokasi teks. |
| `timezone` | `VARCHAR(64)` | Tidak | `Asia/Jakarta` | — | Timezone IANA event. |
| `starts_on` | `DATE` | Tidak | — | IDX | Tanggal mulai event. |
| `ends_on` | `DATE` | Tidak | — | — | Tanggal akhir event. |
| `logo_path` | `VARCHAR(500)` | Ya | `NULL` | — | Path logo event. |
| `poster_path` | `VARCHAR(500)` | Ya | `NULL` | — | Path poster/banner. |
| `contact_name` | `VARCHAR(150)` | Ya | `NULL` | — | Kontak penyelenggara. |
| `contact_email` | `VARCHAR(191)` | Ya | `NULL` | — | Email kontak. |
| `contact_phone` | `VARCHAR(30)` | Ya | `NULL` | — | Telepon/WhatsApp. |
| `website_url` | `VARCHAR(500)` | Ya | `NULL` | — | Website resmi event. |
| `status` | `VARCHAR(20)` | Tidak | `draft` | IDX | `draft`, `published`, `ongoing`, `completed`, `archived`. |
| `published_at` | `DATETIME` | Ya | `NULL` | — | Waktu publikasi. |
| `created_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Pembuat event. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(slug)`, `INDEX(status, starts_on)`, `INDEX(ends_on)`.  
**Constraint:** `ends_on >= starts_on`.  
**Catatan:** kolom media/contact ditambahkan untuk memenuhi kebutuhan PRD yang belum tercermin eksplisit pada diagram ERD.

## 4.3 `event_settings`

**Fungsi:** Key-value settings fleksibel yang terkait event.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID setting. |
| `event_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `events.id` | Pemilik setting. |
| `setting_key` | `VARCHAR(100)` | Tidak | — | UQ bersama event | Key setting. |
| `setting_value` | `JSON` | Ya | `NULL` | — | Nilai setting terstruktur. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(event_id, setting_key)`.  
**FK action:** `ON DELETE CASCADE` jika event benar-benar dapat dihapus sebelum memiliki data historis; jika sudah aktif, event diarsipkan.

## 4.4 `competitions`

**Fungsi:** Kompetisi yang menjadi bagian satu event. Satu event dapat memiliki banyak kompetisi dan cabang olahraga.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID competition. |
| `event_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `events.id` | Event induk. |
| `sport_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `sports.id` | Cabang olahraga. |
| `name` | `VARCHAR(180)` | Tidak | — | — | Nama kompetisi. |
| `slug` | `VARCHAR(191)` | Tidak | — | UQ bersama event | Slug di dalam event. |
| `description` | `TEXT` | Ya | `NULL` | — | Deskripsi kompetisi. |
| `format` | `VARCHAR(40)` | Tidak | `group_stage` | IDX | `league`, `group_stage`, `round_robin`, `single_elimination`, `double_elimination`, `group_then_knockout`. |
| `status` | `VARCHAR(30)` | Tidak | `draft` | IDX | `draft`, `registration_open`, `ready`, `ongoing`, `completed`, `archived`. |
| `registration_opens_at` | `DATETIME` | Ya | `NULL` | — | Awal pendaftaran UTC, wajib sebelum status registration_open. |
| `registration_closes_at` | `DATETIME` | Ya | `NULL` | — | Akhir pendaftaran UTC, eksklusif; wajib sebelum dibuka. |
| `active_rule_set_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_rule_sets.id` | Rule set aktif untuk konfigurasi berikutnya. Circular FK dibuat setelah kedua tabel tersedia. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(event_id, slug)`, `INDEX(event_id, status)`, `INDEX(sport_id, status)`.  
**Validasi periode:** kedua batas wajib saat `registration_open`, `registration_opens_at < registration_closes_at`. Submit baru hanya pada event dipublikasikan, status kompetisi `registration_open`, dan `opens <= now < closes`; cek ulang di transaction. NULL tidak berarti pendaftaran tanpa batas.

**Catatan:** `active_rule_set_id` harus dipastikan berasal dari kompetisi yang sama; enforce melalui composite FK atau service validation dan test.

## 4.5 `competition_rule_sets`

**Fungsi:** Versi aturan kompetisi yang dapat ditelusuri dari hasil pertandingan.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID versi rule set. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi pemilik. |
| `version` | `INT UNSIGNED` | Tidak | — | UQ bersama competition | Nomor versi mulai 1. |
| `status` | `VARCHAR(20)` | Tidak | `draft` | IDX | `draft`, `active`, `superseded`, `locked`. |
| `points_for_win` | `SMALLINT UNSIGNED` | Ya | `3` | — | Poin kemenangan; dapat berbeda per sport/rule. |
| `points_for_draw` | `SMALLINT UNSIGNED` | Ya | `1` | — | Poin seri, terutama football/futsal. |
| `points_for_loss` | `SMALLINT UNSIGNED` | Ya | `0` | — | Poin kekalahan. |
| `tiebreaker_order` | `JSON` | Ya | `NULL` | — | Urutan tiebreaker terstruktur. |
| `sport_config` | `JSON` | Ya | `NULL` | — | Parameter khusus sport: durasi, set target, selisih poin, dan sebagainya. Harus tervalidasi. |
| `created_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | User pembuat versi. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(competition_id, version)`, `INDEX(competition_id, status)`.  
**PENGUATAN:** Tambahkan `UNIQUE(id, competition_id)` untuk mendukung composite FK dari `competitions.active_rule_set_id` (dengan `competition_id`) dan `matches`. Rule set yang sudah dipakai pertandingan tidak boleh diubah; buat versi baru.

## 4.6 `competition_stages`

**Fungsi:** Stage/tahap seperti penyisihan grup, league, quarter-final, semifinal, final.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID stage. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi induk. |
| `name` | `VARCHAR(120)` | Tidak | — | — | Nama stage. |
| `stage_type` | `VARCHAR(30)` | Tidak | — | IDX | `league`, `group`, `knockout`, `placement`, `final`. |
| `sort_order` | `SMALLINT UNSIGNED` | Tidak | `1` | — | Urutan tahap. |
| `status` | `VARCHAR(20)` | Tidak | `pending` | — | `pending`, `ready`, `ongoing`, `completed`. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `INDEX(competition_id, sort_order)`, `UNIQUE(id, competition_id)` untuk composite FK.

## 4.7 `competition_groups`

**Fungsi:** Grup di dalam suatu stage kompetisi.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID grup. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi pemilik, untuk integritas lintas kompetisi. |
| `stage_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competition_stages.id` | Stage induk. |
| `name` | `VARCHAR(80)` | Tidak | — | UQ bersama stage | Misalnya Group A. |
| `sort_order` | `SMALLINT UNSIGNED` | Tidak | `1` | — | Urutan tampilan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(stage_id, name)`, `INDEX(competition_id, stage_id)`, `UNIQUE(id, competition_id)`.  
**Constraint:** `stage_id` harus milik `competition_id` yang sama melalui composite FK.

---

# 5. Tim, Pemain, dan Roster Kompetisi

## 5.1 `teams`

**Fungsi:** Identitas global tim. Data ini tidak berubah hanya karena tim ikut kompetisi berbeda.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID tim global. |
| `name` | `VARCHAR(160)` | Tidak | — | — | Nama tim. |
| `slug` | `VARCHAR(191)` | Tidak | — | UQ | Slug global; harus unik. |
| `short_name` | `VARCHAR(40)` | Ya | `NULL` | — | Nama singkat. |
| `organization_name` | `VARCHAR(180)` | Ya | `NULL` | — | Organisasi/instansi asal. |
| `city` | `VARCHAR(120)` | Ya | `NULL` | IDX | Kota asal. |
| `founded_year` | `YEAR` | Ya | `NULL` | — | Tahun berdiri bila diketahui. |
| `logo_path` | `VARCHAR(500)` | Ya | `NULL` | — | Path logo. |
| `manager_name` | `VARCHAR(150)` | Ya | `NULL` | — | Kontak/manajer utama. |
| `contact_email` | `VARCHAR(191)` | Ya | `NULL` | — | Email kontak. |
| `contact_phone` | `VARCHAR(30)` | Ya | `NULL` | — | Telepon/WhatsApp. |
| `status` | `VARCHAR(20)` | Tidak | `active` | IDX | `active`, `inactive`, `archived`. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(slug)`, `INDEX(name)`, `INDEX(city, status)`.  
**Privasi:** `manager_name`, `contact_email`, dan `contact_phone` privat, tidak ditampilkan pada halaman publik/PDF DSP. Kontak submission tidak disalin otomatis ke master tim.

**Catatan:** tim dapat mengikuti beberapa kompetisi melalui `team_competitions`; jangan menambahkan `competition_id` pada tabel master `teams`.

## 5.2 `players`

**Fungsi:** Identitas global pemain. Posisi, nomor punggung, dan status roster berada pada tabel roster per kompetisi.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID pemain global. |
| `full_name` | `VARCHAR(160)` | Tidak | — | IDX | Nama lengkap. Tidak unique karena nama dapat sama. |
| `date_of_birth` | `DATE` | Ya | `NULL` | — | Tanggal lahir, bila dibutuhkan eligibility. |
| `photo_path` | `VARCHAR(500)` | Ya | `NULL` | — | Path foto. |
| `nationality` | `VARCHAR(100)` | Ya | `NULL` | — | Kewarganegaraan. |
| `external_reference` | `VARCHAR(100)` | Ya | `NULL` | — | ID eksternal opsional, tidak diasumsikan unik global. |
| `status` | `VARCHAR(20)` | Tidak | `active` | IDX | `active`, `inactive`, `archived`. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `INDEX(full_name)`, `INDEX(status)`.  
**Catatan:** jangan memakai nama lengkap sebagai unique key. Proses pencocokan/merge identitas ganda memerlukan verifikasi admin.

## 5.3 `team_competitions`

**Fungsi:** Peserta resmi yang sudah disetujui dalam kompetisi. Pengajuan pending/rejected hanya berada pada `team_registration_submissions`, bukan tabel ini.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID pendaftaran. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi. |
| `team_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `teams.id` | Tim global. |
| `registration_code` | `VARCHAR(60)` | Ya | `NULL` | UQ scoped competition | Nomor pendaftaran. |
| `status` | `VARCHAR(20)` | Tidak | `approved` | IDX | `approved`, `withdrawn`, `active`, `completed`. |
| `seed_number` | `SMALLINT UNSIGNED` | Ya | `NULL` | — | Seed untuk grup/bracket. |
| `registered_at` | `DATETIME` | Ya | `NULL` | — | Waktu pendaftaran. |
| `approved_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Admin yang menyetujui. |
| `approved_at` | `DATETIME` | Ya | `NULL` | — | Waktu persetujuan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(competition_id, team_id)`, `UNIQUE(competition_id, registration_code)` (nullable behavior MySQL memungkinkan beberapa NULL), `INDEX(competition_id, status)`, `INDEX(team_id, status)`, `UNIQUE(id, competition_id)`.  
**Validasi:** submit publik mengikuti periode kompetisi; review pengajuan yang telah diterima dapat diselesaikan setelah periode tutup. Approval harus atomik sesuai Bagian 5.7; pending/rejected tidak boleh menjadi peserta grup/jadwal/klasemen.

## 5.4 `competition_rosters`

**Fungsi:** Keanggotaan pemain dalam tim pada suatu kompetisi. Nomor punggung dan posisi berlaku pada konteks ini, bukan global.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID roster. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi, disimpan untuk validasi scope. |
| `team_competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `team_competitions.id` | Pendaftaran tim pemilik roster. |
| `player_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `players.id` | Identitas pemain global. |
| `jersey_number` | `VARCHAR(10)` | Tidak | — | UQ scoped team competition | Nomor punggung wajib dan dinormalisasi. |
| `position` | `VARCHAR(60)` | Tidak | — | — | Posisi pemain wajib untuk kompetisi ini. |
| `is_captain` | `BOOLEAN` | Tidak | `FALSE` | — | Penanda kapten. |
| `status` | `VARCHAR(20)` | Tidak | `pending` | IDX | `pending`, `approved`, `active`, `suspended`, `released`. |
| `registered_on` | `DATE` | Ya | `NULL` | — | Tanggal pendaftaran. |
| `approved_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Admin yang menyetujui. |
| `approved_at` | `DATETIME` | Ya | `NULL` | — | Waktu persetujuan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(competition_id, player_id)`, `UNIQUE(team_competition_id, jersey_number)`, `INDEX(player_id, status)`, `UNIQUE(id, team_competition_id, competition_id)`.  
**PENGUATAN:** composite FK `(team_competition_id, competition_id)` → `team_competitions(id, competition_id)` untuk memastikan roster tidak tertaut pada pendaftaran dari kompetisi lain.  
**Validasi:** satu pemain hanya boleh memiliki satu roster pada satu kompetisi; perpindahan tim memakai proses transfer transaction dan `roster_movements`.

## 5.5 `roster_movements`

**Fungsi:** Riwayat perubahan/transfer pemain antar pendaftaran tim dalam kompetisi yang sama.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID movement. |
| `competition_roster_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competition_rosters.id` | Roster yang mengalami perubahan. |
| `from_team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Tim asal; null untuk penambahan awal. |
| `to_team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Tim tujuan; null untuk release. |
| `changed_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | User yang mencatat perubahan. |
| `movement_type` | `VARCHAR(30)` | Tidak | — | IDX | `registered`, `transferred`, `released`, `reinstated`, `corrected`. |
| `reason` | `TEXT` | Ya | `NULL` | — | Alasan perubahan. |
| `effective_at` | `DATETIME` | Tidak | — | IDX | Waktu efektif. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Waktu record dibuat. |

**Index:** `INDEX(competition_roster_id, effective_at)`, `INDEX(from_team_competition_id)`, `INDEX(to_team_competition_id)`.  
**Validasi:** from/to harus berada di kompetisi yang sama dengan roster; perpindahan tidak boleh menciptakan dua roster aktif bagi pemain yang sama.

## 5.6 `group_teams`

**Fungsi:** Menghubungkan pendaftaran tim ke grup pada satu kompetisi/stage.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID membership. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Scope kompetisi untuk composite FK. |
| `competition_group_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competition_groups.id` | Grup tujuan. |
| `team_competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `team_competitions.id` | Pendaftaran tim. |
| `seed_number` | `SMALLINT UNSIGNED` | Ya | `NULL` | — | Seed/urutan dalam grup. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(competition_group_id, team_competition_id)`, `INDEX(team_competition_id)`.  
**PENGUATAN:** composite FK ke `competition_groups(id, competition_id)` dan `team_competitions(id, competition_id)`; memastikan grup dan tim berada dalam kompetisi yang sama. Untuk satu stage, cegah satu pendaftaran tim berada di lebih dari satu grup melalui unique constraint tambahan yang mempertimbangkan `stage_id` (butuh kolom `stage_id` terkontrol pada tabel ini atau service transaction).

---

## 5.7 `team_registration_submissions`

**Fungsi:** Pengajuan publik tanpa akun sebelum menjadi peserta resmi. Tidak ada `user_id` pengirim atau token edit/status publik.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID internal pengajuan. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Scope dipastikan server. |
| `idempotency_key` | `CHAR(36)` | Tidak | — | UQ, ASCII binary | UUID acak dari form; bukan credential akses. |
| `request_hash` | `CHAR(64)` | Tidak | — | ASCII binary | SHA-256 payload kanonis awal, immutable meski admin mengoreksi. |
| `team_name` | `VARCHAR(160)` | Tidak | — | — | Nama tim, tidak unique. |
| `organization_name` | `VARCHAR(180)` | Ya | `NULL` | — | Organisasi opsional. |
| `city` | `VARCHAR(120)` | Ya | `NULL` | — | Kota opsional. |
| `contact_name` | `VARCHAR(150)` | Tidak | — | — | Penanggung jawab privat. |
| `contact_phone` | `VARCHAR(30)` | Tidak | — | — | Telepon/WhatsApp tervalidasi, privat, bukan ownership. |
| `contact_email` | `VARCHAR(191)` | Ya | `NULL` | — | Email valid bila diisi, privat. |
| `privacy_notice_version` | `VARCHAR(40)` | Tidak | — | — | Versi pemberitahuan privasi yang disetujui. |
| `privacy_accepted_at` | `DATETIME` | Tidak | — | — | Waktu persetujuan, ditetapkan server UTC. |
| `status` | `VARCHAR(20)` | Tidak | `pending` | IDX | `pending`, `approved`, `rejected`, `withdrawn`. |
| `approved_team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | UQ; composite FK dengan competition_id | Hasil approval ke `team_competitions(id, competition_id)`. |
| `reviewed_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Admin reviewer; wajib setelah keputusan. |
| `reviewed_at` | `DATETIME` | Ya | `NULL` | — | Waktu keputusan UTC. |
| `review_reason` | `TEXT` | Ya | `NULL` | — | Alasan keputusan wajib setelah review, tanpa kontak/secret. |
| `submitted_at` | `DATETIME` | Tidak | — | — | Waktu penerimaan server UTC. |
| `created_at` | `DATETIME` | Tidak | — | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Tidak | — | — | Timestamp diubah. |

**Index:** `UNIQUE(idempotency_key)`, `UNIQUE(approved_team_competition_id)`, `INDEX(competition_id, status, submitted_at)`.

**Validasi dan transaksi:**
- Nama/kontak/roster wajib tidak kosong, panjang/type dibatasi, nomor dinormalisasi, jumlah pemain mengikuti regulasi. Minimal satu child; semua child dan parent dibuat dalam satu transaction. Rate limiting tidak digantikan unique key.
- Retry key/hash sama mengembalikan tanda terima generik sama, tanpa data kontak/status privat; key sama/hash berbeda ditolak. Validasi retry atas record tersimpan sebelum memeriksa window untuk insert baru; retry tidak membuat perubahan saat window tutup. Payload awal/hash bukan input bebas untuk menimpa data lama.
- Super Admin atau Event Admin dengan permission dan scope event memeriksa duplikasi, memilih/membuat master tim dan setiap pemain secara eksplisit; tidak merge otomatis berdasarkan nama/kontak. Lock submission dan kompetisi; hanya pending boleh diputuskan. Buat atau tautkan satu peserta resmi dan seluruh roster aktif, mapping hasil pada parent/child, reviewer/waktu/alasan serta audit dalam satu transaction. Konflik unique/mapping/eligibility atau kegagalan apa pun rollback seluruhnya. Retry approval sukses mengembalikan hasil tersimpan.
- `status = approved` iff FK hasil approval terisi; approved/rejected wajib reviewer/waktu/alasan. Pending/rejected tidak membuat atau mengubah master dan tidak muncul sebagai peserta resmi. Penolakan tidak membuat roster. Mapping child wajib seluruhnya selesai sebelum commit approved.
- Koreksi hanya admin setelah verifikasi kontak, disertai audit; tidak ada edit mandiri, lookup status nomor telepon, atau akses memakai idempotency key. Review setelah window tutup diperbolehkan untuk pengajuan yang sudah diterima, tanpa membuka submit baru.
- Submission dan kontak hanya dapat dibaca admin sesuai scope, bukan publik/operator DSP. Kontak/key tidak disalin ke audit atau PDF dan tidak otomatis disalin ke master. Retensi/anonymization kontak ditetapkan sebelum production; pengosongan data privat melalui prosedur retensi harus menyesuaikan constraint wajib, bukan hard-delete histori approval.

## 5.8 `submission_players`

**Fungsi:** Roster awal belum terhubung master hingga approval.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID baris pemain pengajuan. |
| `team_registration_submission_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `team_registration_submissions.id` | Pengajuan induk. |
| `full_name` | `VARCHAR(160)` | Tidak | — | — | Nama wajib; bukan kunci identitas global. |
| `jersey_number` | `VARCHAR(10)` | Tidak | — | UQ bersama submission | Nomor wajib, normalisasi sama dengan roster. |
| `position` | `VARCHAR(60)` | Tidak | — | — | Posisi wajib, valid sesuai olahraga. |
| `approved_competition_roster_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_rosters.id` | Mapping hasil approval, bukan pilihan client publik. |
| `created_at` | `DATETIME` | Tidak | — | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Tidak | — | — | Timestamp diubah. |

**Index:** `UNIQUE(team_registration_submission_id, jersey_number)`, `UNIQUE(team_registration_submission_id, approved_competition_roster_id)`; NULL diperbolehkan sebelum approval.
**Validasi:** sebelum commit approval, seluruh mapping harus milik peserta resmi/kompetisi hasil parent. FK roster memakai ID stabil agar transfer kemudian tidak mengubah histori submission. Mapping dan isi submission approved tidak diubah oleh perubahan master/roster berikutnya.

# 6. Venue, Jadwal, dan Bracket

## 6.1 `venues`

**Fungsi:** Lokasi pertandingan yang dimiliki event pada MVP.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID venue. |
| `event_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `events.id` | Event pemilik. |
| `name` | `VARCHAR(150)` | Tidak | — | — | Nama venue/lapangan. |
| `address` | `VARCHAR(500)` | Ya | `NULL` | — | Alamat lengkap. |
| `capacity` | `INT UNSIGNED` | Ya | `NULL` | — | Kapasitas penonton. |
| `timezone` | `VARCHAR(64)` | Ya | `NULL` | — | Override timezone jika berbeda dari event. |
| `notes` | `TEXT` | Ya | `NULL` | — | Catatan fasilitas. |
| `status` | `VARCHAR(20)` | Tidak | `active` | IDX | `active`, `inactive`, `maintenance`. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `INDEX(event_id, status)`, `UNIQUE(id, event_id)` untuk relasi lintas kompetisi bila dibutuhkan.

## 6.2 `competition_venues`

**Fungsi:** Daftar venue event yang diizinkan untuk kompetisi tertentu.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID relasi. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi. |
| `venue_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `venues.id` | Venue yang diizinkan. |
| `is_primary` | `BOOLEAN` | Tidak | `FALSE` | — | Venue utama kompetisi. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(competition_id, venue_id)`, `INDEX(venue_id)`, `UNIQUE(id, competition_id)`.  
**Validasi:** venue harus berasal dari event yang sama dengan kompetisi; sebaiknya composite FK melalui `venues(id, event_id)` dan `competitions(id, event_id)` dengan `event_id` terkontrol pada tabel pivot jika dipilih.

## 6.3 `matches`

**Fungsi:** Jadwal, status, skor utama, dan hasil pertandingan.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID match. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi. |
| `stage_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competition_stages.id` | Stage. |
| `group_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_groups.id` | Grup, null untuk knockout/non-group. |
| `rule_set_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competition_rule_sets.id` | Versi aturan yang dipakai match. |
| `home_team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Peserta home; null sebelum bracket resolved. |
| `away_team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Peserta away; null sebelum bracket resolved. |
| `competition_venue_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_venues.id` | Venue di dalam konteks kompetisi. |
| `round_name` | `VARCHAR(80)` | Ya | `NULL` | — | Label ronde opsional. |
| `match_number` | `VARCHAR(40)` | Ya | `NULL` | — | Nomor pertandingan. |
| `starts_at` | `DATETIME` | Ya | `NULL` | IDX | Waktu mulai terjadwal (UTC). |
| `ends_at` | `DATETIME` | Ya | `NULL` | — | Estimasi/aktual akhir (UTC). |
| `status` | `VARCHAR(20)` | Tidak | `scheduled` | IDX | `scheduled`, `live`, `break`, `finished`, `postponed`, `cancelled`, `suspended`. |
| `home_score` | `SMALLINT UNSIGNED` | Ya | `NULL` | — | Skor utama home untuk football/futsal; bukan skor set volleyball. |
| `away_score` | `SMALLINT UNSIGNED` | Ya | `NULL` | — | Skor utama away. |
| `winner_team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Pemenang tervalidasi. |
| `is_result_confirmed` | `BOOLEAN` | Tidak | `FALSE` | IDX | Penanda hasil sudah dikonfirmasi/finalisasi domain. |
| `result_confirmed_at` | `DATETIME` | Ya | `NULL` | — | Waktu hasil dikonfirmasi. |
| `created_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Pembuat jadwal. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `INDEX(competition_id, starts_at, status)`, `INDEX(home_team_competition_id, starts_at)`, `INDEX(away_team_competition_id, starts_at)`, `INDEX(competition_venue_id, starts_at)`, `INDEX(stage_id, status)`, `UNIQUE(id, competition_id)`.  
**PENGUATAN:** composite FK untuk `(stage_id, competition_id)`, `(group_id, competition_id)`, `(rule_set_id, competition_id)`, serta peserta `(team_competition_id, competition_id)` agar data tidak lintas kompetisi. `winner_team_competition_id` wajib salah satu peserta pertandingan; validasi domain/transaction.  
**Constraint:** home dan away tidak boleh sama; skor non-negatif; `ends_at >= starts_at` bila keduanya tersedia. Konflik jadwal adalah interval overlap dan harus divalidasi secara transactional.

## 6.4 `bracket_slots`

**Fungsi:** Menentukan sumber peserta untuk slot 1 atau 2 sebuah match knockout.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID slot. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Scope kompetisi untuk integritas. |
| `match_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `matches.id` | Match target yang memiliki slot. |
| `slot_number` | `TINYINT UNSIGNED` | Tidak | — | UQ bersama match | Umumnya 1 = home, 2 = away. |
| `source_type` | `VARCHAR(20)` | Tidak | `manual` | — | `manual`, `group_rank`, `match_winner`, `match_loser`. |
| `team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Diisi untuk sumber manual. |
| `source_match_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `matches.id` | Sumber pemenang/kalah match lain. |
| `source_outcome` | `VARCHAR(10)` | Ya | `NULL` | — | `winner` atau `loser`. |
| `source_group_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_groups.id` | Grup asal. |
| `source_group_rank` | `SMALLINT UNSIGNED` | Ya | `NULL` | — | Peringkat dari grup. |
| `resolved_at` | `DATETIME` | Ya | `NULL` | — | Waktu peserta berhasil di-resolve. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(match_id, slot_number)`, `INDEX(source_match_id)`, `INDEX(source_group_id)`.  
**Constraint:** slot hanya 1 atau 2; tepat satu skema sumber harus valid sesuai `source_type`; sumber harus dalam kompetisi sama; graph advancement tidak boleh membentuk siklus. Aturan kompleks ini ditegakkan service + test.

## 6.5 `match_officials`

**Fungsi:** Mencatat wasit/petugas pertandingan. MVP mengizinkan data nama petugas tanpa akun login.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID petugas pada match. |
| `match_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `matches.id` | Pertandingan. |
| `official_name` | `VARCHAR(150)` | Tidak | — | — | Nama petugas. |
| `official_role` | `VARCHAR(60)` | Tidak | — | — | Wasit utama, wasit kedua, pencatat skor, dan sebagainya. |
| `organization` | `VARCHAR(150)` | Ya | `NULL` | — | Asosiasi/organisasi. |
| `contact` | `VARCHAR(100)` | Ya | `NULL` | — | Kontak jika diperlukan dan diizinkan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `INDEX(match_id, official_role)`.  
**Catatan:** jika petugas harus login dan memiliki audit identitas, tambahkan `user_id` nullable pada versi berikutnya atau langsung pada migration MVP jika kebutuhan telah dipastikan.

---

# 7. Match Operations

## 7.1 `match_sets`

**Fungsi:** Skor per set untuk volleyball. Dapat diperluas jika cabang lain kelak memakai periode/set.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID set. |
| `match_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `matches.id` | Match. |
| `set_number` | `TINYINT UNSIGNED` | Tidak | — | UQ bersama match | Urutan set mulai 1. |
| `home_points` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Poin home pada set. |
| `away_points` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Poin away pada set. |
| `status` | `VARCHAR(20)` | Tidak | `pending` | — | `pending`, `live`, `finished`, `voided`. |
| `winner_team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Pemenang set setelah divalidasi. |
| `started_at` | `DATETIME` | Ya | `NULL` | — | Waktu mulai set. |
| `ended_at` | `DATETIME` | Ya | `NULL` | — | Waktu selesai set. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(match_id, set_number)`, `INDEX(match_id, status)`.  
**Validasi:** poin tidak negatif; validasi target poin dan selisih minimum mengikuti `sport_config`; winner harus salah satu peserta match. Set yang sudah selesai tidak diubah tanpa koreksi tercatat.

## 7.2 `match_events`

**Fungsi:** Timeline kejadian pertandingan dan dasar agregasi statistik pemain/tim.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID kejadian. |
| `match_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `matches.id` | Match. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Scope untuk composite FK roster/match. **[PENGUATAN]** |
| `competition_roster_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_rosters.id` | Pemain utama. |
| `related_roster_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_rosters.id` | Pemain terkait, misalnya pemberi assist/pemain pengganti. |
| `team_competition_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `team_competitions.id` | Tim yang terkait kejadian. |
| `event_type` | `VARCHAR(40)` | Tidak | — | IDX | `goal`, `own_goal`, `assist`, `yellow_card`, `red_card`, `substitution`, `foul`, `timeout`, dan sport-specific code. |
| `period_number` | `TINYINT UNSIGNED` | Ya | `NULL` | — | Babak/set/periode. |
| `clock_minute` | `SMALLINT UNSIGNED` | Ya | `NULL` | — | Menit pertandingan untuk model berbasis waktu. |
| `occurred_at` | `DATETIME` | Tidak | — | IDX | Waktu kejadian. |
| `event_data` | `JSON` | Ya | `NULL` | — | Metadata opsional spesifik event; bukan pengganti kolom inti. |
| `created_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Operator yang mencatat. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Waktu record dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Waktu record diubah. |

**Index:** `INDEX(match_id, occurred_at)`, `INDEX(competition_roster_id, event_type)`, `INDEX(team_competition_id, event_type)`.  
**PENGUATAN:** composite FK memastikan pemain dan tim terkait kejadian berasal dari peserta match dan kompetisi yang sama. Event yang mengubah skor/hasil harus bersumber pada event type yang sah dan idempotent.

## 7.3 `match_lineups`

**Fungsi:** Satu lineup untuk satu tim peserta dalam satu pertandingan.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID lineup. |
| `match_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `matches.id` | Pertandingan. |
| `team_competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `team_competitions.id` | Tim-kompetisi yang membuat lineup. |
| `status` | `VARCHAR(20)` | Tidak | `draft` | IDX | `draft`, `submitted`, `confirmed`, `locked`. |
| `version` | `INT UNSIGNED` | Tidak | `1` | CHECK >= 1 | Naik setiap perubahan DSP tersimpan. |
| `updated_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Admin/operator penyimpan perubahan; wajib pada aksi pengguna. |
| `submitted_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | Admin/operator pengirim lineup, bukan pengunjung. |
| `submitted_at` | `DATETIME` | Ya | `NULL` | — | Waktu submit. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(match_id, team_competition_id)`, `UNIQUE(id, team_competition_id)`.  
**Validasi:** team_competition harus salah satu peserta pertandingan; maksimal dua lineup utama per match. DSP dan PDF **Must MVP**. Parent/child disimpan atomik dengan row lock/version check, `version` naik, `updated_at`/`updated_by` dan audit wajib. Perubahan roster/master tidak otomatis mengubah DSP; koreksi DSP merupakan aksi eksplisit berizin.
**PDF:** render dari read snapshot konsisten kedua DSP tersimpan, bukan form belum disimpan atau identitas pemain terbaru. Cantumkan event/kompetisi/match/tim, jadwal/venue (kosong: belum ditetapkan), inti/cadangan, snapshot nama/nomor/posisi, versi/waktu pembaruan DSP dan waktu cetak. PDF privat per match, tanpa kontak. Setiap request edit/unduh memeriksa permission DSP dan Super Admin, Event Admin scope event, atau operator assignment match aktif; tidak ada URL unduh publik.

## 7.4 `match_lineup_players`

**Fungsi:** Pemain roster kompetisi yang dipilih untuk lineup pertandingan.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID pemain lineup. |
| `match_lineup_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `match_lineups.id` | Lineup. |
| `team_competition_id` | `BIGINT UNSIGNED` | Tidak | — | Composite FK → lineup | Tim historis DSP; diisi server dari lineup. |
| `competition_roster_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competition_rosters.id` | Pemain dalam roster kompetisi. |
| `full_name_snapshot` | `VARCHAR(160)` | Tidak | — | — | Nama pemain saat DSP disimpan. |
| `jersey_number_snapshot` | `VARCHAR(10)` | Tidak | — | — | Nomor roster saat DSP disimpan. |
| `position_snapshot` | `VARCHAR(60)` | Tidak | — | — | Posisi roster saat DSP disimpan. |
| `lineup_role` | `VARCHAR(30)` | Tidak | `player` | — | `player`, `goalkeeper`, `libero`, atau kode posisi yang disetujui sport. |
| `is_starter` | `BOOLEAN` | Tidak | `TRUE` | — | Starter atau cadangan. |
| `sequence_number` | `SMALLINT UNSIGNED` | Ya | `NULL` | — | Urutan tampilan. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(match_lineup_id, competition_roster_id)`, `INDEX(match_lineup_id, is_starter)`.  
**PENGUATAN:** composite FK `(match_lineup_id, team_competition_id)` → `match_lineups(id, team_competition_id)` menjaga tim historis. FK ke roster memakai ID stabil saja: composite FK ke tim roster saat ini akan menghalangi transfer sah atau merusak histori. Service mengunci dan memvalidasi roster eligible milik tim/kompetisi peserta saat penyimpanan. `is_starter` saja menentukan inti/cadangan; satu baris tidak dapat masuk keduanya. Jumlah mengikuti rule set match. Snapshot wajib tidak kosong dan disalin server dari master/roster tervalidasi, bukan identitas bebas client.

## 7.5 `match_result_revisions`

**Fungsi:** Audit khusus perubahan terhadap hasil pertandingan yang sudah final/terkonfirmasi.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID revision. |
| `match_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `matches.id` | Match yang dikoreksi. |
| `changed_by` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | User yang melakukan koreksi. |
| `reason` | `TEXT` | Tidak | — | — | Alasan wajib. |
| `previous_result` | `JSON` | Tidak | — | — | Snapshot hasil sebelum perubahan. Jangan berisi secret. |
| `new_result` | `JSON` | Tidak | — | — | Snapshot hasil setelah perubahan. |
| `changed_at` | `DATETIME` | Tidak | `CURRENT_TIMESTAMP` | IDX | Waktu koreksi. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp record. |

**Index:** `INDEX(match_id, changed_at)`, `INDEX(changed_by, changed_at)`.  
**Validasi:** hanya permission khusus yang boleh melakukan koreksi; reason wajib; perubahan dan recalculation dilakukan transactional.

---

# 8. Standings, Statistik, dan Audit

## 8.1 `standing_tables`

**Fungsi:** Identitas satu tabel klasemen untuk scope kompetisi tertentu.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID tabel klasemen. |
| `competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competitions.id` | Kompetisi. |
| `stage_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_stages.id` | Scope stage opsional. |
| `group_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `competition_groups.id` | Scope grup opsional. |
| `scope_key` | `VARCHAR(100)` | Tidak | — | UQ bersama competition | Kunci stabil: `overall`, `stage:2`, `group:15`. |
| `calculation_version` | `INT UNSIGNED` | Tidak | `1` | — | Versi algoritma kalkulasi. |
| `calculated_at` | `DATETIME` | Ya | `NULL` | — | Waktu terakhir dihitung ulang. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(competition_id, scope_key)`, `INDEX(competition_id, stage_id, group_id)`.  
**Validasi:** `scope_key` harus konsisten dengan stage/group; group/stage harus milik competition tersebut.

## 8.2 `standing_rows`

**Fungsi:** Agregat klasemen untuk satu tim yang terdaftar di satu kompetisi.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID baris klasemen. |
| `standing_table_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `standing_tables.id` | Tabel klasemen. |
| `team_competition_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `team_competitions.id` | Tim pada kompetisi. |
| `played` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Pertandingan dimainkan. |
| `wins` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Menang. |
| `draws` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Seri. |
| `losses` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Kalah. |
| `goals_for` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Gol memasukkan, football/futsal. |
| `goals_against` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Gol kemasukan. |
| `goal_difference` | `INT` | Tidak | `0` | — | Selisih gol, signed. |
| `sets_for` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Set dimenangkan, volleyball. |
| `sets_against` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Set kalah. |
| `points_for` | `INT UNSIGNED` | Tidak | `0` | — | Poin rally/angka volleyball yang diperoleh. |
| `points_against` | `INT UNSIGNED` | Tidak | `0` | — | Poin lawan. |
| `competition_points` | `DECIMAL(10,2)` | Tidak | `0.00` | — | Poin klasemen sesuai regulasi. |
| `rank` | `SMALLINT UNSIGNED` | Ya | `NULL` | IDX | Peringkat hasil kalkulasi. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Waktu kalkulasi baris. |

**Index:** `UNIQUE(standing_table_id, team_competition_id)`, `INDEX(standing_table_id, rank)`.  
**Catatan:** kolom yang tidak relevan untuk sport tertentu tetap 0; arti kolom didefinisikan berdasarkan sport dan rule set. `rank` boleh NULL selama belum dihitung.

## 8.3 `player_competition_statistics`

**Fungsi:** Agregat statistik pemain untuk roster pada satu kompetisi, bukan statistik identitas global.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID statistik. |
| `competition_roster_id` | `BIGINT UNSIGNED` | Tidak | — | FK → `competition_rosters.id` | Roster pemain. |
| `appearances` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Jumlah penampilan. |
| `starts` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Jumlah starter. |
| `goals` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Gol, football/futsal. |
| `assists` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Assist, football/futsal. |
| `yellow_cards` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Kartu kuning. |
| `red_cards` | `SMALLINT UNSIGNED` | Tidak | `0` | — | Kartu merah. |
| `sport_specific_stats` | `JSON` | Ya | `NULL` | — | Agregat tambahan, hanya untuk metrik yang belum menjadi kolom inti. |
| `calculated_at` | `DATETIME` | Ya | `NULL` | — | Waktu kalkulasi terakhir. |
| `created_at` | `DATETIME` | Ya | `NULL` | — | Timestamp dibuat. |
| `updated_at` | `DATETIME` | Ya | `NULL` | — | Timestamp diubah. |

**Index:** `UNIQUE(competition_roster_id)`.  
**Catatan:** data agregat dapat dibangun ulang dari `match_events` dan lineup/partisipasi yang sah. Statistik volleyball yang kompleks dapat dipisah ke tabel spesifik pada fase berikutnya.

## 8.4 `activity_logs`

**Fungsi:** Catatan audit lintas platform, event, kompetisi, dan pertandingan.

| Kolom | Tipe MySQL | Null | Default | Key / Constraint | Keterangan |
|---|---|---:|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto | PK | ID log. |
| `actor_user_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `users.id` | User pelaku; null untuk system actor. |
| `event_id` | `BIGINT UNSIGNED` | Ya | `NULL` | FK → `events.id` | Event terkait jika ada. |
| `action` | `VARCHAR(100)` | Tidak | — | IDX | Contoh `match.score.updated`, `roster.transferred`. |
| `subject_type` | `VARCHAR(100)` | Ya | `NULL` | IDX gabungan | Nama model/entitas. |
| `subject_id` | `BIGINT UNSIGNED` | Ya | `NULL` | IDX gabungan | ID entitas; polymorphic, tanpa FK langsung. |
| `before_data` | `JSON` | Ya | `NULL` | — | Snapshot field relevan sebelum perubahan. |
| `after_data` | `JSON` | Ya | `NULL` | — | Snapshot field relevan sesudah perubahan. |
| `ip_address` | `VARCHAR(45)` | Ya | `NULL` | — | IPv4/IPv6 bila kebijakan privasi mengizinkan. |
| `user_agent` | `VARCHAR(500)` | Ya | `NULL` | — | Metadata client terbatas. |
| `occurred_at` | `DATETIME` | Tidak | `CURRENT_TIMESTAMP` | IDX | Waktu kejadian. |

**Index:** `INDEX(event_id, occurred_at)`, `INDEX(actor_user_id, occurred_at)`, `INDEX(subject_type, subject_id)`, `INDEX(action, occurred_at)`.  
**Keamanan:** jangan pernah mencatat password, token, API key, session secret, idempotency key, atau kontak privat. Aksi submission publik memakai actor null dengan action `registration.submitted`; keputusan/koreksi/DSP memakai actor admin/operator dan event scope. Audit koreksi kontak mencatat field yang berubah dan verifikasi, bukan nilai kontak.

---

# 9. Data Type, Status, dan Rule Validation Registry

## 9.1 Status utama

| Entitas | Nilai status yang disarankan |
|---|---|
| User | `active`, `inactive`, `suspended` |
| Role scope | `platform`, `event`, `match` |
| Event | `draft`, `published`, `ongoing`, `completed`, `archived` |
| Competition | `draft`, `registration_open`, `ready`, `ongoing`, `completed`, `archived` |
| Rule set | `draft`, `active`, `superseded`, `locked` |
| Stage | `pending`, `ready`, `ongoing`, `completed` |
| Team / Player | `active`, `inactive`, `archived` |
| Submission | `pending`, `approved`, `rejected`, `withdrawn` |
| Team registration resmi | `approved`, `withdrawn`, `active`, `completed` |
| Roster | `pending`, `approved`, `active`, `suspended`, `released` |
| Venue | `active`, `inactive`, `maintenance` |
| Match | `scheduled`, `live`, `break`, `finished`, `postponed`, `cancelled`, `suspended` |
| Match set | `pending`, `live`, `finished`, `voided` |
| Match lineup | `draft`, `submitted`, `confirmed`, `locked` |
| Assignment | `active`, `revoked`, `expired` atau `completed` sesuai jenis assignment |

Simpan status sebagai `VARCHAR` dan definisikan allowed values dalam domain constants/PHP enum. Tambahkan `CHECK` constraint di database jika versi MySQL target menegakkan check constraint; jangan hanya mengandalkan default browser validation.

## 9.2 Rule validation per olahraga

| Area | Football | Futsal | Volleyball |
|---|---|---|---|
| Skor utama | `matches.home_score` / `away_score` | `matches.home_score` / `away_score` | Hasil berasal dari `match_sets`; skor utama dapat disimpan sebagai set menang hanya bila definisinya konsisten dan didokumentasikan. |
| Detail pertandingan | `match_events` | `match_events` | `match_sets` dan event/statistik tambahan bila diaktifkan. |
| Klasemen utama | P/W/D/L/GF/GA/GD/Pts | P/W/D/L/GF/GA/GD/Pts | P/W/L, SF/SA, PF/PA, set ratio, point ratio, competition points. |
| Poin menang/seri/kalah | Rule set | Rule set | Rule set berdasarkan hasil 3-0/3-1 atau 3-2 sesuai regulasi. |
| Validasi skor | Skor integer non-negatif | Skor integer non-negatif | Target poin, selisih minimum, set penentu diambil dari `sport_config`. |

**Catatan penting:** tabel dictionary generik tidak menggantikan Sport Rules Engine. Semua validasi pemenang, skor sah, tie-break, dan klasemen dihitung oleh service strategi sport yang sesuai, lalu hasilnya dipersistenkan secara transactional.

---

# 10. Unique Constraint, Composite Foreign Key, dan Check Constraint

Berikut constraint yang wajib ditetapkan pada migration atau application service. Nama constraint final mengikuti konvensi Laravel/MySQL.

| ID | Tabel | Constraint | Tujuan |
|---|---|---|---|
| UQ-001 | `users` | `UNIQUE(email)` | Email login unik. |
| UQ-002 | `roles` | `UNIQUE(code)` | Kode role unik. |
| UQ-003 | `permissions` | `UNIQUE(code)` | Kode permission unik. |
| UQ-004 | `role_permissions` | `UNIQUE(role_id, permission_id)` | Tidak ada permission ganda dalam role. |
| UQ-005 | `user_roles` | `UNIQUE(user_id, role_id)` | Role global tidak ganda. |
| UQ-006 | `event_user_assignments` | `UNIQUE(event_id, user_id, role_id)` | Assignment event tidak ganda. |
| UQ-007 | `match_user_assignments` | `UNIQUE(match_id, user_id, role_id)` | Assignment match tidak ganda. |
| UQ-008 | `sports` | `UNIQUE(code)` | Kode sport unik. |
| UQ-009 | `events` | `UNIQUE(slug)` | Slug event unik. |
| UQ-010 | `event_settings` | `UNIQUE(event_id, setting_key)` | Key setting unik per event. |
| UQ-011 | `competitions` | `UNIQUE(event_id, slug)` | Slug kompetisi unik per event. |
| UQ-012 | `competition_rule_sets` | `UNIQUE(competition_id, version)` | Versi aturan tidak ganda. |
| UQ-013 | `competition_stages` | `UNIQUE(id, competition_id)` | Referensi komposit stage. |
| UQ-014 | `competition_groups` | `UNIQUE(stage_id, name)` | Nama grup unik pada stage. |
| UQ-015 | `teams` | `UNIQUE(slug)` | Slug tim global unik. |
| UQ-016 | `team_competitions` | `UNIQUE(competition_id, team_id)` | Tim hanya satu pendaftaran per kompetisi. |
| UQ-017 | `competition_rosters` | `UNIQUE(competition_id, player_id)` | Satu roster pemain per kompetisi. |
| UQ-018 | `competition_rosters` | `UNIQUE(team_competition_id, jersey_number)` | Nomor punggung tidak ganda per tim-kompetisi. |
| UQ-019 | `group_teams` | `UNIQUE(competition_group_id, team_competition_id)` | Tim tidak ganda pada grup yang sama. |
| UQ-020 | `competition_venues` | `UNIQUE(competition_id, venue_id)` | Venue tidak ganda pada kompetisi. |
| UQ-021 | `match_sets` | `UNIQUE(match_id, set_number)` | Nomor set unik per match. |
| UQ-022 | `match_lineups` | `UNIQUE(match_id, team_competition_id)` | Satu lineup utama per tim per match. |
| UQ-023 | `match_lineup_players` | `UNIQUE(match_lineup_id, competition_roster_id)` | Pemain tidak ganda dalam lineup. |
| UQ-024 | `standing_tables` | `UNIQUE(competition_id, scope_key)` | Satu klasemen per scope. |
| UQ-025 | `standing_rows` | `UNIQUE(standing_table_id, team_competition_id)` | Satu baris per tim di tabel klasemen. |
| UQ-026 | `player_competition_statistics` | `UNIQUE(competition_roster_id)` | Satu agregat per roster. |
| UQ-027 | `team_registration_submissions` | `UNIQUE(idempotency_key)` | Retry tidak membuat pengajuan ganda. |
| UQ-028 | `team_registration_submissions` | `UNIQUE(approved_team_competition_id)` | Satu peserta resmi hasil satu pengajuan disetujui. |
| UQ-029 | `submission_players` | `UNIQUE(team_registration_submission_id, jersey_number)` | Nomor awal tidak ganda. |
| UQ-030 | `submission_players` | `UNIQUE(team_registration_submission_id, approved_competition_roster_id)` | Mapping pemain tidak ganda dalam pengajuan. |

### 10.1 Composite FK yang direkomendasikan

Untuk memastikan data tidak bisa tertaut lintas kompetisi, tambahkan unique key pasangan `(id, competition_id)` pada tabel parent terkait, kemudian gunakan composite FK:

- `team_competitions(id, competition_id)`; juga target `(approved_team_competition_id, competition_id)` pada submission.
- `competition_stages(id, competition_id)`.
- `competition_groups(id, competition_id)`.
- `competition_rule_sets(id, competition_id)`.
- `competition_venues(id, competition_id)`.
- `matches(id, competition_id)`.
- `competition_rosters(id, team_competition_id, competition_id)`.

Child records seperti `matches`, `competition_rosters`, `group_teams`, `bracket_slots`, `match_events`, dan `match_lineup_players` dapat menyimpan `competition_id` atau `team_competition_id` tambahan sebagai redundant scope key **hanya bila diperlukan untuk composite FK**. Nilai redundant wajib diisi dari parent record di server, bukan dipercaya dari payload client. Khusus DSP, composite FK hanya ke lineup; FK roster menggunakan ID stabil, membership/eligibility divalidasi saat write agar transfer tidak merusak histori.

### 10.2 Check constraint yang direkomendasikan

- `events.ends_on >= events.starts_on`.
- `competitions.registration_opens_at IS NULL OR competitions.registration_closes_at IS NULL OR competitions.registration_opens_at < competitions.registration_closes_at`; kedua batas wajib melalui CHECK saat status `registration_open`.
- `(team_registration_submissions.status = 'approved') = (approved_team_competition_id IS NOT NULL)`; approved/rejected wajib reviewer, reviewed_at, dan alasan tidak kosong.
- `match_lineups.version >= 1`; snapshot nama/nomor/posisi dan field roster/submission wajib tidak kosong setelah trim.
- `matches.ends_at IS NULL OR matches.starts_at IS NULL OR matches.ends_at >= matches.starts_at`.
- `matches.home_team_competition_id IS NULL OR matches.away_team_competition_id IS NULL OR matches.home_team_competition_id <> matches.away_team_competition_id`.
- `matches.home_score IS NULL OR matches.home_score >= 0` dan aturan setara untuk `away_score`.
- `match_sets.home_points >= 0` dan `match_sets.away_points >= 0`.
- `bracket_slots.slot_number IN (1,2)` untuk single matchup.
- `competition_rule_sets.version >= 1`.
- `standing_rows.competition_points >= 0` kecuali regulasi eksplisit mendukung penalti poin.

Beberapa aturan tidak dapat ditangani CHECK sederhana karena memerlukan lookup lintas tabel, misalnya pemenang harus salah satu peserta, roster harus milik tim pertandingan, dan venue harus milik event yang sama. Aturan tersebut wajib ditegakkan di domain service dan dites.

---

# 11. Kebijakan Foreign Key dan Penghapusan

| Relasi | Kebijakan yang disarankan | Alasan |
|---|---|---|
| `role_permissions` → roles/permissions | CASCADE pada pivot | Hanya data relasi, tidak menyimpan histori bisnis. |
| `event_settings` → events | CASCADE hanya sebelum event memiliki data operasional; setelahnya arsipkan event. | Menjaga setting tidak yatim. |
| `competitions` → events | RESTRICT | Event dengan kompetisi tidak boleh dihapus permanen. |
| `team_registration_submissions` → competitions/team_competitions | RESTRICT | Pertahankan histori keputusan; kontak mengikuti retensi privat. |
| `submission_players` → submissions/rosters | RESTRICT | Mapping approval dan histori tidak hilang; purge khusus sesuai retensi diaudit. |
| `team_competitions` → teams/competitions | RESTRICT | Histori partisipasi harus tetap tersedia. |
| `competition_rosters` → players/team_competitions | RESTRICT | Histori pemain/roster digunakan oleh match dan statistik. |
| `matches` → competitions/teams/rule sets | RESTRICT | Riwayat hasil pertandingan harus dijaga. |
| `match_events`/`match_sets` → matches | RESTRICT atau cascade hanya pada proses purge khusus yang diaudit | Data menjadi sumber statistik dan hasil. |
| `activity_logs` → users/events | SET NULL bila parent benar-benar dihapus dengan prosedur retensi; normalnya arsipkan parent. | Audit tetap dapat bertahan. |

**Prinsip:** jangan hard-delete event, competition, team registration, roster, match, hasil, atau audit records yang telah dipakai pada kompetisi berjalan/selesai. Gunakan status, archive, correction, dan retention policy.

---

# 12. Urutan Migration Laravel

Urutan berikut mengurangi masalah dependency foreign key. Foreign key circular antara `competitions.active_rule_set_id` dan `competition_rule_sets.competition_id` dibuat dengan migration tambahan setelah keduanya tersedia.

| Urutan | Migration | Catatan dependency |
|---:|---|---|
| 1 | `create_users_table` | Tabel autentikasi. |
| 2 | `create_roles_table` | Katalog role. |
| 3 | `create_permissions_table` | Katalog permission. |
| 4 | `create_role_permissions_table` | Memerlukan roles dan permissions. |
| 5 | `create_user_roles_table` | Memerlukan users dan roles. |
| 6 | `create_sports_table` | Master sport. |
| 7 | `create_events_table` | Memerlukan users untuk created_by bila FK dipasang. |
| 8 | `create_event_settings_table` | Memerlukan events. |
| 9 | `create_competitions_table` | Memerlukan events dan sports; `active_rule_set_id` belum dipasang. |
| 10 | `create_competition_rule_sets_table` | Memerlukan competitions dan users. |
| 11 | `add_active_rule_set_fk_to_competitions` | Menambahkan FK circular setelah rule sets tersedia. |
| 12 | `create_competition_stages_table` | Memerlukan competitions. |
| 13 | `create_competition_groups_table` | Memerlukan stages dan competitions. |
| 14 | `create_teams_table` | Master tim. |
| 15 | `create_players_table` | Master pemain. |
| 16 | `create_team_competitions_table` | Memerlukan teams, competitions, users. |
| 17 | `create_competition_rosters_table` | Memerlukan players dan team_competitions. |
| 18 | `create_roster_movements_table` | Memerlukan competition_rosters dan team_competitions. |
| 19 | `create_group_teams_table` | Memerlukan groups dan team_competitions. |
| 20 | `create_event_user_assignments_table` | Memerlukan events, users, roles. |
| 21 | `create_venues_table` | Memerlukan events. |
| 22 | `create_competition_venues_table` | Memerlukan competitions dan venues. |
| 23 | `create_matches_table` | Memerlukan stages, groups, rule sets, team registrations, venues. |
| 24 | `create_match_user_assignments_table` | Memerlukan matches, users, roles. |
| 25 | `create_bracket_slots_table` | Memerlukan matches, team registrations, groups. |
| 26 | `create_match_officials_table` | Memerlukan matches. |
| 27 | `create_match_sets_table` | Memerlukan matches dan team registrations. |
| 28 | `create_match_events_table` | Memerlukan matches, rosters, team registrations, users. |
| 29 | `create_match_lineups_table` | Memerlukan matches, team registrations, users. |
| 30 | `create_match_lineup_players_table` | Memerlukan lineups dan competition rosters. |
| 31 | `create_match_result_revisions_table` | Memerlukan matches dan users. |
| 32 | `create_standing_tables_table` | Memerlukan competitions, stages, groups. |
| 33 | `create_standing_rows_table` | Memerlukan standing tables dan team registrations. |
| 34 | `create_player_competition_statistics_table` | Memerlukan competition rosters. |
| 35 | `create_activity_logs_table` | Memerlukan users dan events. |
| 35a | `create_team_registration_submissions_table` | Memerlukan competitions, team_competitions, users. |
| 35b | `create_submission_players_table` | Memerlukan submissions dan competition_rosters. |
| 36 | `add_composite_foreign_keys_and_indexes` | Pasang constraint komposit setelah seluruh parent/child tersedia. |

Migration dapat digabung jika urutan dependency tetap valid, tetapi jangan mengorbankan keterbacaan atau integritas FK.

---

# 13. Rencana Seeder dan Data Referensi

Seeder awal yang direkomendasikan:

| Seeder | Isi | Aturan |
|---|---|---|
| `RoleSeeder` | `super_admin`, `event_admin`, `match_operator` | Idempotent; role code stabil. |
| `PermissionSeeder` | Permission per modul dan aksi | Idempotent; gunakan `updateOrCreate` berdasarkan code. |
| `RolePermissionSeeder` | Mapping role-permission awal | Berdasarkan matrix yang disetujui. |
| `SportSeeder` | football, futsal, volleyball | Idempotent; jangan membuat duplikat. |
| `CompetitionRuleSetSeeder` | Tidak perlu membuat rule set event nyata; gunakan factory/demo bila dibutuhkan. | Konfigurasi demo harus diberi label. |
| `DemoEventSeeder` | Event, kompetisi, tim, pemain, match contoh | Hanya untuk local/staging demo; jangan berjalan otomatis di production. |

Akun Super Admin production harus dibuat melalui proses bootstrap aman (misalnya command interaktif atau secret injection), bukan password default yang tertanam di repository.

---

# 14. Query Pattern dan Index Awal

| Kebutuhan aplikasi | Filter/query utama | Index pendukung |
|---|---|---|
| Daftar event publik | status + tanggal mulai | `events(status, starts_on)` |
| Kompetisi dalam event | event + status | `competitions(event_id, status)` |
| Antrean review privat | competition + status + submitted_at | `team_registration_submissions(competition_id, status, submitted_at)` |
| Daftar tim kompetisi | competition + status | `team_competitions(competition_id, status)` |
| Roster sebuah tim | team_competition + status | `competition_rosters(team_competition_id, status)` |
| Pertandingan hari ini | competition + starts_at + status | `matches(competition_id, starts_at, status)` |
| Jadwal tim | home/away registration + starts_at | index home/away + starts_at |
| Match pada venue | competition venue + starts_at | `matches(competition_venue_id, starts_at)` |
| Timeline pertandingan | match + occurred_at | `match_events(match_id, occurred_at)` |
| Klasemen kompetisi | competition + scope key | `standing_tables(competition_id, scope_key)` |
| Baris klasemen | table + rank | `standing_rows(standing_table_id, rank)` |
| Audit event | event + occurred_at | `activity_logs(event_id, occurred_at)` |

Setelah data uji realistis tersedia, jalankan `EXPLAIN` pada query kritis. Index tambahan harus didasarkan pada query aktual, bukan ditambahkan ke semua kolom.

---

# 15. Risiko Schema dan Hal yang Harus Diselesaikan Sebelum Migration

| ID | Risiko/ketidakjelasan | Rekomendasi penyelesaian |
|---|---|---|
| DD-001 | Tabel `competitions` mereferensikan active rule set yang juga mereferensikan competition. | Buat FK `active_rule_set_id` dalam migration terpisah setelah kedua tabel dibuat; gunakan composite FK untuk memastikan rule set milik competition yang sama. |
| DD-002 | Data registrasi roster dapat salah masuk ke kompetisi lain. | Terapkan composite FK `(team_competition_id, competition_id)`. |
| DD-003 | `group_teams` dapat menautkan group dan team registration lintas kompetisi. | Simpan scope `competition_id` dan gunakan composite FK ke kedua parent. |
| DD-004 | Match dapat mengacu ke stage, rule set, group, atau tim dari kompetisi lain. | Simpan composite scope key pada match dan pasang composite FK. |
| DD-005 | DSP dapat memilih pemain tim lawan atau histori rusak saat transfer. | Composite FK child ke lineup; FK ID stabil ke roster, validasi membership/eligibility di transaction saat menyimpan. Snapshot tidak ikut berubah saat transfer. |
| DD-006 | `bracket_slots` dapat mengambil peserta dari kompetisi yang berbeda atau membentuk siklus. | Tambahkan `competition_id`, composite FK, serta service validation untuk graph cycle. |
| DD-007 | Venue bentrok akibat dua request bersamaan. | Cek interval overlap di dalam transaction dan gunakan locking/version strategy. |
| DD-008 | Koreksi hasil menyebabkan klasemen/bracket tidak konsisten. | Koreksi hasil, revisi, recalculation, dan advancement harus idempotent serta transactional; tandai descendant matches untuk validasi ulang. |
| DD-009 | Kolom `home_score`/`away_score` bisa disalahartikan untuk volleyball. | Untuk volleyball, sumber skor per set adalah `match_sets`; score summary ditentukan secara eksplisit di service. |
| DD-010 | Detail statistik volleyball bisa meluas melebihi JSON agregat. | Tambahkan tabel statistic spesifik setelah metrik MVP disepakati; jangan membuat JSON sebagai satu-satunya sumber data. |
| DD-011 | Venue di ERD merupakan milik event, bukan master global. | Pertahankan untuk MVP; pertimbangkan `venues` global + pivot event hanya bila reuse venue lintas event menjadi kebutuhan nyata. |
| DD-012 | Status event publikasi dan status operasional berpotensi tercampur. | Evaluasi apakah perlu `publication_status` terpisah dari `status` sebelum migration. |
| DD-013 | Satu tim mungkin bermain di grup berbeda pada stage berbeda. | Unique membership harus mempertimbangkan stage; tambahkan `stage_id` ke `group_teams` atau enforce melalui relation/transaction. |
| DD-014 | DSP/PDF wajib MVP; data dapat berubah selama export. | Render snapshot read konsisten versi tersimpan; simpan snapshot pemain, versi/waktu pembaruan, audit, serta authorization scoped pada endpoint. |
| DD-015 | Retry/approval bersamaan menghasilkan duplikat atau master parsial. | Unique key/hash, row lock, approval seluruh mapping atomik; uji retry, race dan rollback. |
| DD-016 | Kontak submission bocor lewat publik/PDF/audit. | Allowlist DTO publik/PDF, policy admin scoped, redaksi audit dan kebijakan retensi sebelum production. |

---

# 16. Definition of Done — Database Dictionary

Dictionary siap menjadi dasar migration jika:

- [ ] Semua tabel pada ERD memiliki definisi kolom.
- [ ] Setiap kolom memiliki tipe, nullability, dan default yang jelas.
- [ ] PK dan FK memiliki tipe yang konsisten.
- [ ] Unique constraint dan index penting terdokumentasi.
- [ ] Status dan allowed values telah disepakati.
- [ ] Roster global/per-kompetisi dan lineup per-match tidak tercampur.
- [ ] Composite FK mencegah relasi lintas event/kompetisi yang tidak sah.
- [ ] Rule set dapat diberi versi dan dipertahankan untuk histori match.
- [ ] Skor volleyball dicatat per set.
- [ ] Klasemen diperlakukan sebagai hasil kalkulasi yang dapat dibangun ulang.
- [ ] Kebijakan soft delete/archive jelas.
- [ ] Urutan migration sesuai dependency FK.
- [ ] Risiko pada Bagian 15 sudah ditinjau dan keputusan terbuka didokumentasikan.

---

# 17. Rekomendasi Review

Sebelum menulis migration, review dan setujui terutama:

1. Apakah `publication_status` perlu dipisah dari status event/competition.
2. Batas inti/cadangan per olahraga dan kewajiban DSP sebelum kickoff; DSP/PDF sudah Must MVP.
3. Apakah transfer pemain diperbolehkan pada satu kompetisi; jika ya, apakah pemain boleh bermain untuk tim baru setelah tanggal efektif.
4. Apakah satu kompetisi mengizinkan pendaftaran tim yang sama dengan lebih dari satu skuad (misalnya U-17 dan senior harus menjadi team registration terpisah).
5. Apakah petugas pertandingan hanya nama manual atau harus memiliki akun dan login.
6. Apakah statistik volleyball MVP cukup berupa set score dan statistik tim dasar, atau harus mencatat statistik individual seperti attack, block, ace, dig, serve receive.

**Dokumen berikutnya:** `BANANUSPORTEVENT_ROLE_PERMISSION_MATRIX_v1.0.md`.

---

**Akhir Dokumen — BANANUSPORTEVENT Database Dictionary v1.0**
