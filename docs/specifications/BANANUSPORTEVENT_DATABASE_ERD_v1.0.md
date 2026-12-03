# BANANUSPORTEVENT — Database ERD

**Dokumen:** Database Entity Relationship Diagram (ERD)  
**Produk:** BANANUSPORTEVENT — Sports Event Management Platform  
**Versi:** 1.0  
**Tanggal:** 27 November 2026  
**Status:** Draft untuk review  
**Acuan:** `BANANUSPORTEVENT_PRD_v1.1.md` dan `BANANUSPORTEVENT_SYSTEM_ARCHITECTURE_v1.0.md`

> Dokumen ini menetapkan rancangan entitas, primary key, foreign key, relasi, dan constraint utama BANANUSPORTEVENT. Ini adalah rancangan logis/fisik awal untuk MySQL. Tipe data, panjang kolom, index final, dan migration Laravel akan dirinci dalam `DATABASE_DICTIONARY` dan diperiksa kembali sebelum Phase 2.

---

## 1. Tujuan dan Prinsip Desain

Database BANANUSPORTEVENT harus mendukung satu platform terpusat yang mengelola banyak event, banyak kompetisi, dan beberapa cabang olahraga dalam waktu bersamaan.

Prinsip yang wajib dipertahankan:

1. **Global identity:** identitas tim dan pemain disimpan satu kali dan dapat digunakan pada beberapa kompetisi.
2. **Roster per kompetisi:** pendaftaran pemain melekat pada pendaftaran tim di kompetisi tertentu, bukan pada master tim secara global.
3. **Lineup per pertandingan:** susunan pemain yang benar-benar dipilih untuk satu pertandingan dipisahkan dari roster kompetisi.
4. **Sport-specific rules:** skor, hasil, statistik, dan klasemen mengikuti cabang olahraga serta rule set kompetisi.
5. **Competition-scoped operations:** grup, jadwal, hasil, bracket, dan klasemen selalu berada dalam konteks kompetisi.
6. **Event access boundary:** Event Admin hanya mengakses event yang ditugaskan; Match Operator hanya mengakses pertandingan yang ditugaskan.
7. **MySQL is source of truth:** klasemen dan statistik adalah data turunan yang dapat dihitung ulang dari hasil pertandingan yang valid.
8. **Auditable changes:** perubahan penting, terutama roster, jadwal, skor, hasil final, aturan, dan permission, harus dapat ditelusuri.
9. **No premature microservices:** database dirancang untuk modular monolith Laravel pada MVP.

### 1.1 Notasi ERD

- `PK`: Primary Key.
- `FK`: Foreign Key.
- `UQ`: Unique constraint.
- `NN`: Not Null.
- `1 — N`: satu ke banyak.
- `1 — 0..1`: satu ke nol atau satu.
- `M — N`: banyak ke banyak melalui tabel penghubung.
- Semua tabel utama menggunakan primary key `id` (disarankan unsigned BIGINT) kecuali ada alasan khusus.
- Semua tabel transaksional menggunakan `created_at` dan `updated_at`; `deleted_at` hanya digunakan apabila soft delete memang aman untuk domain tersebut.

---

## 2. Ringkasan Domain dan Entitas

| Domain | Entitas utama | Tujuan |
|---|---|---|
| Identity & Access | `users`, `roles`, `permissions`, `role_permissions`, `user_roles`, `event_user_assignments`, `match_user_assignments` | Akun, permission global, penugasan admin dan operator. |
| Event & Sport | `sports`, `events`, `event_settings`, `competitions`, `competition_rule_sets` | Master olahraga, event, kompetisi, dan versi aturan. |
| Competition Structure | `competition_stages`, `competition_groups`, `group_teams` | Tahap kompetisi, grup, dan keanggotaan tim. |
| Registration Submissions | `team_registration_submissions`, `submission_players` | Pengajuan registrasi publik tanpa akun dan roster awal sebelum approval. |
| Participants | `teams`, `players`, `team_competitions`, `competition_rosters`, `roster_movements` | Identitas global tim/pemain, pendaftaran tim disetujui dan roster kompetisi. |
| Venue & Scheduling | `venues`, `competition_venues`, `matches`, `bracket_slots`, `match_officials` | Lokasi, ketersediaan venue, jadwal, slot bracket, dan petugas. |
| Match Operations | `match_sets`, `match_events`, `match_lineups`, `match_lineup_players`, `match_result_revisions` | Skor per set, kejadian, lineup DSP inti/cadangan, dan koreksi hasil. |
| Standings & Statistics | `standing_tables`, `standing_rows`, `player_competition_statistics` | Proyeksi klasemen dan statistik pemain. |
| Audit | `activity_logs` | Jejak perubahan dan aktivitas penting. |

---

## 3. ERD Konseptual Keseluruhan

Diagram berikut menunjukkan hubungan utama antar-domain. Diagram detail per domain tersedia pada bagian berikutnya agar lebih mudah dibaca dan dipelihara.

```mermaid
erDiagram
    USERS ||--o{ USER_ROLES : has
    ROLES ||--o{ USER_ROLES : assigned
    ROLES ||--o{ ROLE_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : included
    USERS ||--o{ EVENT_USER_ASSIGNMENTS : receives
    EVENTS ||--o{ EVENT_USER_ASSIGNMENTS : has
    ROLES ||--o{ EVENT_USER_ASSIGNMENTS : scopes
    USERS ||--o{ MATCH_USER_ASSIGNMENTS : receives
    MATCHES ||--o{ MATCH_USER_ASSIGNMENTS : has

    SPORTS ||--o{ COMPETITIONS : classifies
    EVENTS ||--o{ COMPETITIONS : contains
    EVENTS ||--o{ EVENT_SETTINGS : configures
    COMPETITIONS ||--o{ COMPETITION_RULE_SETS : versions
    COMPETITIONS ||--o{ COMPETITION_STAGES : contains
    COMPETITION_STAGES ||--o{ COMPETITION_GROUPS : contains

    COMPETITIONS ||--o{ TEAM_REGISTRATION_SUBMISSIONS : receives
    TEAM_REGISTRATION_SUBMISSIONS ||--|{ SUBMISSION_PLAYERS : contains
    TEAM_COMPETITIONS o|--o| TEAM_REGISTRATION_SUBMISSIONS : approved_as
    TEAMS ||--o{ TEAM_COMPETITIONS : registers
    COMPETITIONS ||--o{ TEAM_COMPETITIONS : accepts
    PLAYERS ||--o{ COMPETITION_ROSTERS : enters
    TEAM_COMPETITIONS ||--o{ COMPETITION_ROSTERS : owns
    COMPETITION_ROSTERS ||--o{ ROSTER_MOVEMENTS : records
    COMPETITION_GROUPS ||--o{ GROUP_TEAMS : contains
    TEAM_COMPETITIONS ||--o{ GROUP_TEAMS : assigned

    EVENTS ||--o{ VENUES : owns
    COMPETITIONS ||--o{ COMPETITION_VENUES : allows
    VENUES ||--o{ COMPETITION_VENUES : available
    COMPETITIONS ||--o{ MATCHES : schedules
    COMPETITION_STAGES ||--o{ MATCHES : organizes
    COMPETITION_GROUPS o|--o{ MATCHES : groups
    TEAM_COMPETITIONS o|--o{ MATCHES : participates
    COMPETITION_VENUES o|--o{ MATCHES : hosts
    MATCHES ||--o{ MATCH_SETS : records
    MATCHES ||--o{ MATCH_EVENTS : logs
    MATCHES ||--o{ MATCH_LINEUPS : selects
    MATCH_LINEUPS ||--o{ MATCH_LINEUP_PLAYERS : includes
    COMPETITION_ROSTERS ||--o{ MATCH_LINEUP_PLAYERS : selected
    MATCHES ||--o{ BRACKET_SLOTS : has_slots
    MATCHES o|--o{ BRACKET_SLOTS : source_for
    MATCHES ||--o{ MATCH_RESULT_REVISIONS : revises

    COMPETITIONS ||--o{ STANDING_TABLES : calculates
    STANDING_TABLES ||--o{ STANDING_ROWS : contains
    TEAM_COMPETITIONS ||--o{ STANDING_ROWS : ranked
    COMPETITION_ROSTERS ||--o| PLAYER_COMPETITION_STATISTICS : aggregates
    USERS ||--o{ ACTIVITY_LOGS : performs
```

**Catatan:** diagram konseptual menampilkan relasi domain secara ringkas. Constraint lintas event/kompetisi, keunikan roster, dan konsistensi peserta pertandingan wajib diterapkan pada migration serta service layer sebagaimana dijelaskan pada Bagian 10.

---

## 4. ERD Identity & Access Management

### 4.1 Diagram

```mermaid
erDiagram
    USERS ||--o{ USER_ROLES : has
    ROLES ||--o{ USER_ROLES : assigned
    ROLES ||--o{ ROLE_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : included
    USERS ||--o{ EVENT_USER_ASSIGNMENTS : assigned
    EVENTS ||--o{ EVENT_USER_ASSIGNMENTS : contains
    ROLES ||--o{ EVENT_USER_ASSIGNMENTS : scoped_role
    USERS ||--o{ MATCH_USER_ASSIGNMENTS : assigned
    MATCHES ||--o{ MATCH_USER_ASSIGNMENTS : contains
    ROLES ||--o{ MATCH_USER_ASSIGNMENTS : scoped_role

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        varchar status
        timestamp email_verified_at
    }
    ROLES {
        bigint id PK
        varchar code UK
        varchar name
        varchar scope
    }
    PERMISSIONS {
        bigint id PK
        varchar code UK
        varchar name
        varchar module
    }
    ROLE_PERMISSIONS {
        bigint id PK
        bigint role_id FK
        bigint permission_id FK
    }
    USER_ROLES {
        bigint id PK
        bigint user_id FK
        bigint role_id FK
    }
    EVENT_USER_ASSIGNMENTS {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        bigint role_id FK
        bigint assigned_by FK
        varchar status
    }
    MATCH_USER_ASSIGNMENTS {
        bigint id PK
        bigint match_id FK
        bigint user_id FK
        bigint role_id FK
        bigint assigned_by FK
        varchar status
    }
```

### 4.2 Entitas dan aturan

| Tabel | Fungsi | Relasi utama |
|---|---|---|
| `users` | Akun internal platform | Direferensikan oleh assignment, audit, dan data pembuat. |
| `roles` | Katalog role, minimal `super_admin`, `event_admin`, `match_operator` | Digunakan oleh user role dan assignment kontekstual. |
| `permissions` | Katalog izin berbentuk kode, misalnya `event.update` atau `match.score.update` | M:N dengan roles. |
| `role_permissions` | Pivot role dan permission | FK ke `roles` dan `permissions`. |
| `user_roles` | Role global/platform yang dimiliki user, terutama `super_admin` | M:N `users` dan `roles`; tidak menggantikan assignment event/match. |
| `event_user_assignments` | Menugaskan Event Admin kepada event tertentu | FK ke event, user, role, dan user pemberi assignment. |
| `match_user_assignments` | Menugaskan operator kepada pertandingan tertentu | FK ke match, user, role, dan user pemberi assignment. |

### 4.3 Constraint utama

- `users.email` harus unique.
- `roles.code` dan `permissions.code` harus unique.
- `role_permissions` unique pada `(role_id, permission_id)`.
- `user_roles` unique pada `(user_id, role_id)`.
- `event_user_assignments` unique pada `(event_id, user_id, role_id)`.
- `match_user_assignments` unique pada `(match_id, user_id, role_id)`.
- `event_user_assignments.role_id` hanya boleh merujuk role dengan scope event.
- `match_user_assignments.role_id` hanya boleh merujuk role yang diizinkan untuk scope match.
- Assignment nonaktif tetap dapat disimpan sebagai riwayat; status assignment tidak boleh dihapus hanya untuk mencabut akses.
- Seluruh query resource harus memeriksa role, permission, dan assignment yang relevan. Menyembunyikan tombol bukan authorization.

---

## 5. ERD Event, Sport, dan Competition

### 5.1 Diagram

```mermaid
erDiagram
    EVENTS ||--o{ EVENT_SETTINGS : configures
    EVENTS ||--o{ COMPETITIONS : contains
    SPORTS ||--o{ COMPETITIONS : classifies
    COMPETITIONS ||--o{ COMPETITION_RULE_SETS : versions
    COMPETITIONS ||--o{ COMPETITION_STAGES : contains
    COMPETITION_STAGES ||--o{ COMPETITION_GROUPS : contains
    COMPETITIONS ||--o{ TEAM_REGISTRATION_SUBMISSIONS : receives

    SPORTS {
        bigint id PK
        varchar code UK
        varchar name
        varchar scoring_model
        boolean is_active
    }
    EVENTS {
        bigint id PK
        varchar name
        varchar slug UK
        text description
        varchar organizer_name
        varchar location
        date starts_on
        date ends_on
        varchar status
        timestamp published_at
    }
    EVENT_SETTINGS {
        bigint id PK
        bigint event_id FK
        varchar setting_key
        json setting_value
    }
    COMPETITIONS {
        bigint id PK
        bigint event_id FK
        bigint sport_id FK
        varchar name
        varchar slug
        varchar format
        varchar status
        datetime registration_opens_at
        datetime registration_closes_at
        bigint active_rule_set_id FK
    }
    COMPETITION_RULE_SETS {
        bigint id PK
        bigint competition_id FK
        int version
        varchar status
        int points_for_win
        int points_for_draw
        int points_for_loss
        json tiebreaker_order
        json sport_config
        bigint created_by FK
    }
    COMPETITION_STAGES {
        bigint id PK
        bigint competition_id FK
        varchar name
        varchar stage_type
        int sort_order
        varchar status
    }
    COMPETITION_GROUPS {
        bigint id PK
        bigint competition_id FK
        bigint stage_id FK
        varchar name
        int sort_order
    }
    TEAM_REGISTRATION_SUBMISSIONS {
        bigint id PK
        bigint competition_id FK
        varchar idempotency_key UK
        char request_hash
        varchar privacy_notice_version
        datetime privacy_accepted_at
        bigint approved_team_competition_id FK
        varchar team_name
        varchar contact_name
        varchar contact_phone
        varchar contact_email
        varchar status
        text review_reason
        bigint reviewed_by FK
        datetime reviewed_at
        datetime submitted_at
    }
```

### 5.2 Entitas dan aturan

| Tabel | Fungsi | Aturan penting |
|---|---|---|
| `sports` | Master cabang olahraga | `code` stabil seperti `football`, `futsal`, `volleyball`; `scoring_model` memilih strategi domain. |
| `events` | Identitas dan lifecycle event | Slug unique; tanggal selesai tidak boleh lebih awal daripada tanggal mulai; status draft/published/ongoing/completed/archived. |
| `event_settings` | Preferensi event yang memang fleksibel | Unique `(event_id, setting_key)`; gunakan JSON hanya untuk setting yang berubah-ubah, bukan data relasional. |
| `competitions` | Kompetisi di dalam satu event | FK ke satu event dan satu sport; slug unique dalam event, bukan harus global. |
| `competition_rule_sets` | Versi regulasi/pengaturan kompetisi | Version unique per competition; rule set yang dipakai match disimpan sebagai referensi agar histori dapat ditelusuri. |
| `competition_stages` | Tahap seperti league/group stage/knockout/final | Setiap stage memiliki urutan dan tipe yang jelas. |
| `competition_groups` | Grup dalam stage tertentu | Grup hanya berada pada satu kompetisi; nama grup unique dalam kompetisi/stage. |

### 5.3 Rule set dan perubahan regulasi

- `competitions.active_rule_set_id` menunjuk rule set aktif untuk pembuatan pertandingan berikutnya.
- Setiap match menyimpan `rule_set_id` yang dipakai sebagai acuan aturan pertandingan tersebut.
- Rule set yang sudah dipakai pertandingan tidak boleh diubah diam-diam. Perubahan harus membuat versi baru.
- `tiebreaker_order` dan konfigurasi olahraga dapat disimpan sebagai JSON terstruktur karena urutan dan parameter dapat bervariasi menurut regulasi.
- Field konfigurasi bersama seperti poin menang/seri/kalah sebaiknya tetap berupa kolom terstruktur agar mudah divalidasi dan diindeks.
- Pengubahan rule set setelah pertandingan berlangsung memerlukan otorisasi dan audit; kalkulasi ulang klasemen harus menjadi tindakan eksplisit.

---

## 6. ERD Tim, Pemain, dan Roster Kompetisi

Ini adalah keputusan model data inti BANANUSPORTEVENT.

### 6.1 Diagram

```mermaid
erDiagram
    COMPETITIONS ||--o{ TEAM_REGISTRATION_SUBMISSIONS : receives
    TEAM_REGISTRATION_SUBMISSIONS ||--|{ SUBMISSION_PLAYERS : contains
    TEAM_COMPETITIONS o|--o| TEAM_REGISTRATION_SUBMISSIONS : approved_as
    TEAMS ||--o{ TEAM_COMPETITIONS : registers
    COMPETITIONS ||--o{ TEAM_COMPETITIONS : accepts
    PLAYERS ||--o{ COMPETITION_ROSTERS : registered
    TEAM_COMPETITIONS ||--o{ COMPETITION_ROSTERS : owns_roster
    COMPETITION_ROSTERS ||--o{ ROSTER_MOVEMENTS : has_history
    USERS ||--o{ ROSTER_MOVEMENTS : records
    COMPETITION_GROUPS ||--o{ GROUP_TEAMS : contains
    TEAM_COMPETITIONS ||--o{ GROUP_TEAMS : assigned

    TEAM_REGISTRATION_SUBMISSIONS {
        bigint id PK
        bigint competition_id FK
        varchar idempotency_key UK
        char request_hash
        varchar team_name
        varchar organization_name
        varchar city
        varchar contact_name
        varchar contact_phone
        varchar contact_email
        varchar privacy_notice_version
        datetime privacy_accepted_at
        varchar status
        bigint approved_team_competition_id FK
        bigint reviewed_by FK
        datetime reviewed_at
        text review_reason
        datetime submitted_at
    }
    SUBMISSION_PLAYERS {
        bigint id PK
        bigint team_registration_submission_id FK
        varchar full_name
        varchar jersey_number
        varchar position
        bigint approved_competition_roster_id FK
    }
    TEAMS {
        bigint id PK
        varchar name
        varchar slug UK
        varchar city
        varchar organization_name
        varchar logo_path
        varchar status
    }
    PLAYERS {
        bigint id PK
        varchar full_name
        date date_of_birth
        varchar photo_path
        varchar nationality
        varchar status
    }
    TEAM_COMPETITIONS {
        bigint id PK
        bigint competition_id FK
        bigint team_id FK
        varchar registration_code
        varchar status
        int seed_number
        timestamp registered_at
    }
    COMPETITION_ROSTERS {
        bigint id PK
        bigint competition_id FK
        bigint team_competition_id FK
        bigint player_id FK
        varchar jersey_number
        varchar position
        boolean is_captain
        varchar status
        date registered_on
    }
    ROSTER_MOVEMENTS {
        bigint id PK
        bigint competition_roster_id FK
        bigint from_team_competition_id FK
        bigint to_team_competition_id FK
        bigint changed_by FK
        varchar movement_type
        text reason
        timestamp effective_at
    }
    GROUP_TEAMS {
        bigint id PK
        bigint competition_id FK
        bigint competition_group_id FK
        bigint team_competition_id FK
        int seed_number
    }
```

### 6.2 Registrasi publik dan approval

- `team_registration_submissions` dan `submission_players` menyimpan pengajuan tanpa akun. Tidak ada FK pengirim ke `users`, ownership, edit token, atau endpoint status publik berbasis kontak.
- Nama tim, organisasi/kota opsional, kontak privat penanggung jawab (`contact_name`, `contact_phone`, `contact_email` opsional), persetujuan privasi, serta roster awal dengan nama, nomor punggung, dan posisi disimpan sebelum review. Nama/nomor/posisi wajib tidak kosong; nomor dinormalisasi dan unique per submission.
- `competitions.registration_opens_at` dan `registration_closes_at` adalah UTC, nullable saat draft; keduanya wajib dan `opens < closes` sebelum membuka pendaftaran. Submit baru hanya ketika event dipublikasikan, kompetisi `registration_open`, dan `opens <= now < closes`. Cek ulang dalam transaksi insert.
- `idempotency_key` acak berentropi tinggi dari form, unique secara global, bukan token akses. `request_hash` menyimpan SHA-256 payload kanonis awal. Retry key/hash sama memberi tanda terima generik sama tanpa kontak/status privat; key sama dengan hash berbeda ditolak. Hash awal tidak diubah oleh koreksi admin. Rate limit/validasi server tetap wajib; nama/kontak bukan unique key atau bukti kepemilikan.
- Approval hanya Super Admin atau Event Admin sesuai event dan permission. Lock submission serta kompetisi dalam transaction; status harus `pending`. Admin memeriksa duplikasi dan secara eksplisit memilih atau membuat master `teams`/`players`, tanpa merge otomatis nama/kontak. Buat atau tautkan satu `team_competitions` disetujui dan seluruh roster aktif; isi FK hasil approval pada submission/child, reviewer/waktu/alasan dan audit, lalu ubah menjadi `approved` dalam commit sama. Gagal satu langkah berarti rollback seluruhnya. Unique key dan lock mencegah approval bersamaan; retry approval sukses mengembalikan hasil tersimpan.
- `approved_team_competition_id` unique dan composite FK dengan `competition_id` ke `team_competitions`. Mapping child `approved_competition_roster_id` harus milik tim/kompetisi hasil approval, divalidasi service dalam transaction. Pending/rejected tidak mengubah master dan tidak masuk query peserta resmi/grup/jadwal/klasemen.
- Penolakan memerlukan alasan dan audit tanpa membuat master. Koreksi hanya admin setelah verifikasi kontak, dicatat audit. Kontak tidak otomatis disalin ke master atau dipakai klaim ownership. Kontak lama pada master, bila tersedia, tetap privat.
- Submission/kontak hanya untuk admin sesuai scope, bukan operator DSP/publik/PDF. Audit meredaksi kontak dan key; retensi/anonymization kontak ditetapkan sebelum production tanpa menghapus histori approval.

### 6.3 Identitas global vs data kompetisi

| Data | Scope | Lokasi penyimpanan |
|---|---|---|
| Nama, logo, kota, organisasi tim | Global | `teams` |
| Identitas dasar pemain | Global | `players` |
| Status keikutsertaan sebuah tim | Per kompetisi | `team_competitions` |
| Roster dan nomor punggung | Per kompetisi | `competition_rosters` |
| Posisi pemain untuk kompetisi tertentu | Per kompetisi | `competition_rosters` |
| Riwayat transfer/perpindahan tim | Per kompetisi | `roster_movements` |
| Penempatan tim di grup | Per kompetisi dan stage | `group_teams` |
| Pemain yang diturunkan dalam satu pertandingan | Per pertandingan | `match_lineup_players` |

### 6.4 Constraint roster yang wajib

- `team_competitions` unique pada `(competition_id, team_id)`: satu tim hanya memiliki satu pendaftaran aktif/utama dalam kompetisi yang sama.
- `team_competitions` menyediakan unique composite key `(id, competition_id)` untuk validasi foreign key lintas kompetisi.
- `competition_rosters` menyimpan `competition_id` bersama `team_competition_id` agar database dapat memastikan pendaftaran tim berasal dari kompetisi yang sama melalui composite FK.
- `competition_rosters` unique pada `(competition_id, player_id)`: satu pemain hanya memiliki satu entri roster pada satu kompetisi pada satu waktu.
- `competition_rosters` unique pada `(team_competition_id, jersey_number)` untuk mencegah nomor punggung ganda pada tim-kompetisi yang sama.
- Jika transfer pemain diaktifkan, update tim pada entri roster dilakukan dalam transaction dan dicatat di `roster_movements`; jangan membuat dua entri aktif pemain pada kompetisi yang sama.
- Perubahan identitas global pemain tidak boleh otomatis mengubah nomor punggung atau posisi roster di kompetisi lain.
- Peraturan eligibility tambahan, misalnya batas umur atau kuota pemain, diterapkan sebagai validation service berdasarkan regulasi kompetisi.

### 6.5 Group assignment

- `group_teams` menghubungkan `competition_groups` dengan `team_competitions`.
- Satu tim-kompetisi tidak boleh terdaftar dua kali pada grup yang sama.
- Untuk format yang hanya mengizinkan satu grup pada satu stage, validasi harus mencegah satu tim berada di dua grup dalam stage tersebut.
- Tim harus sudah terdaftar pada kompetisi sebelum masuk ke grup.

---

## 7. ERD Venue, Jadwal, dan Struktur Bracket

### 7.1 Diagram

```mermaid
erDiagram
    EVENTS ||--o{ VENUES : owns
    COMPETITIONS ||--o{ COMPETITION_VENUES : permits
    VENUES ||--o{ COMPETITION_VENUES : assigned
    COMPETITIONS ||--o{ MATCHES : contains
    COMPETITION_STAGES ||--o{ MATCHES : schedules
    COMPETITION_GROUPS o|--o{ MATCHES : scopes
    COMPETITION_VENUES o|--o{ MATCHES : hosts
    TEAM_COMPETITIONS o|--o{ MATCHES : home_or_away
    MATCHES ||--o{ BRACKET_SLOTS : has_slots
    MATCHES o|--o{ BRACKET_SLOTS : source_for
    MATCHES ||--o{ MATCH_OFFICIALS : appoints

    VENUES {
        bigint id PK
        bigint event_id FK
        varchar name
        text address
        int capacity
        varchar status
    }
    COMPETITION_VENUES {
        bigint id PK
        bigint competition_id FK
        bigint venue_id FK
        boolean is_primary
    }
    MATCHES {
        bigint id PK
        bigint competition_id FK
        bigint stage_id FK
        bigint group_id FK
        bigint rule_set_id FK
        bigint home_team_competition_id FK
        bigint away_team_competition_id FK
        bigint competition_venue_id FK
        datetime starts_at
        datetime ends_at
        varchar status
        int home_score
        int away_score
        bigint winner_team_competition_id FK
    }
    BRACKET_SLOTS {
        bigint id PK
        bigint match_id FK
        tinyint slot_number
        varchar source_type
        bigint team_competition_id FK
        bigint source_match_id FK
        varchar source_outcome
        bigint source_group_id FK
        int source_group_rank
    }
    MATCH_OFFICIALS {
        bigint id PK
        bigint match_id FK
        varchar official_name
        varchar official_role
        varchar organization
    }
```

### 7.2 Aturan jadwal dan peserta pertandingan

- Setiap match wajib terhubung ke satu competition dan satu stage.
- `group_id` boleh kosong untuk knockout/final atau kompetisi tanpa grup.
- Peserta pertandingan direferensikan melalui `team_competitions`, bukan langsung ke master `teams`, agar pendaftaran dan kelayakan peserta dapat diverifikasi.
- Tim kandang dan tandang harus berbeda.
- Kedua tim harus terdaftar pada kompetisi yang sama dengan match.
- Untuk pertandingan yang peserta belum diketahui karena menunggu hasil grup/round sebelumnya, kolom peserta dapat kosong sampai bracket slot berhasil di-resolve.
- Hanya match yang sudah memenuhi aturan peserta, stage, jadwal, dan venue yang boleh dipublikasikan/dimulai.
- `home_score` dan `away_score` digunakan untuk model skor langsung seperti gol sepak bola/futsal. Untuk volleyball, nilai utama disimpan per set di `match_sets`; jumlah set menang diturunkan dari record tersebut.

### 7.3 Venue dan konflik penggunaan

- `venues` pada rancangan MVP dimiliki oleh event. Venue yang sama secara fisik dapat direkam ulang untuk event yang berbeda; master venue global dapat dipertimbangkan pada versi berikutnya.
- `competition_venues` membatasi venue mana yang boleh dipakai kompetisi.
- Match hanya boleh menggunakan venue yang telah ditautkan ke kompetisinya.
- Konflik venue dan tim adalah interval overlap, sehingga tidak cukup diselesaikan dengan unique constraint biasa.
- Validasi konflik wajib dilakukan di application service di dalam transaction, dengan strategi locking/version check yang sesuai.
- Index awal yang disarankan: `(competition_id, starts_at, status)`, `(home_team_competition_id, starts_at)`, `(away_team_competition_id, starts_at)`, dan `(competition_venue_id, starts_at)`.

### 7.4 Bracket slots

`bracket_slots` mendefinisikan dari mana peserta sebuah slot pertandingan berasal.

Nilai `source_type` yang disarankan:

- `manual`: peserta ditetapkan admin; `team_competition_id` terisi.
- `group_rank`: peserta berasal dari peringkat grup; `source_group_id` dan `source_group_rank` terisi.
- `match_winner`: peserta berasal dari pemenang match sebelumnya; `source_match_id` dan `source_outcome = winner` terisi.
- `match_loser`: digunakan hanya jika format/aturan memerlukan; `source_outcome = loser`.

Constraint:
- Unique `(match_id, slot_number)`; slot utama bernomor 1 dan 2.
- `slot_number` dibatasi ke nilai yang valid.
- Hanya satu sumber peserta boleh dipilih untuk satu slot.
- Sumber harus berada di kompetisi yang sama dan tidak boleh membentuk siklus advancement.
- `source_match_id` tidak boleh menunjuk match yang sama atau match downstream.
- Jika hasil match sumber dikoreksi, sistem harus menandai match downstream terkait untuk validasi ulang sebelum advancement dipastikan.

---

## 8. ERD Operasional Pertandingan

### 8.1 Diagram

```mermaid
erDiagram
    MATCHES ||--o{ MATCH_SETS : records
    MATCHES ||--o{ MATCH_EVENTS : logs
    MATCHES ||--o{ MATCH_LINEUPS : uses
    MATCH_LINEUPS ||--o{ MATCH_LINEUP_PLAYERS : selects
    COMPETITION_ROSTERS ||--o{ MATCH_LINEUP_PLAYERS : eligible_player
    COMPETITION_ROSTERS o|--o{ MATCH_EVENTS : attributed_to
    USERS ||--o{ MATCH_EVENTS : enters
    MATCHES ||--o{ MATCH_RESULT_REVISIONS : corrected
    USERS ||--o{ MATCH_RESULT_REVISIONS : authorizes
    USERS ||--o{ MATCH_USER_ASSIGNMENTS : assigned

    MATCH_SETS {
        bigint id PK
        bigint match_id FK
        int set_number
        int home_points
        int away_points
        varchar status
        bigint winner_team_competition_id FK
    }
    MATCH_EVENTS {
        bigint id PK
        bigint match_id FK
        bigint competition_roster_id FK
        bigint related_roster_id FK
        bigint team_competition_id FK
        varchar event_type
        int period_number
        int clock_minute
        datetime occurred_at
        json event_data
        bigint created_by FK
    }
    MATCH_LINEUPS {
        bigint id PK
        bigint match_id FK
        bigint team_competition_id FK
        varchar status
        bigint submitted_by FK
        timestamp submitted_at
        int version
        bigint updated_by FK
    }
    MATCH_LINEUP_PLAYERS {
        bigint id PK
        bigint match_lineup_id FK
        bigint team_competition_id FK
        bigint competition_roster_id FK
        varchar full_name_snapshot
        varchar jersey_number_snapshot
        varchar position_snapshot
        varchar lineup_role
        boolean is_starter
        int sequence_number
    }
    MATCH_RESULT_REVISIONS {
        bigint id PK
        bigint match_id FK
        bigint changed_by FK
        text reason
        json previous_result
        json new_result
        timestamp changed_at
    }
```

### 8.2 `match_sets`

Digunakan khusus untuk skor per set volleyball (dan dapat diperluas untuk sport berbasis periode bila desain final memerlukan).

Kolom inti:
- `match_id` FK.
- `set_number` urutan set.
- `home_points` dan `away_points`.
- `status` seperti pending/live/finished.
- `winner_team_competition_id` FK hasil validasi.
- Timestamp jika dibutuhkan untuk live operations.

Constraint:
- Unique `(match_id, set_number)`.
- Skor tidak boleh negatif.
- Pemenang set ditentukan oleh rule set kompetisi, termasuk target poin dan selisih minimum.
- Set tambahan setelah pertandingan sudah sah selesai tidak boleh dibuat tanpa tindakan koreksi/administrasi yang tercatat.

### 8.3 `match_events`

Mencatat kejadian pertandingan, misalnya:
- Sepak bola/futsal: goal, own_goal, assist, yellow_card, red_card, substitution, foul, timeout.
- Volleyball: event/statistik spesifik dapat ditambahkan sesuai scope yang disetujui.

Simpan pemain melalui `competition_roster_id`, bukan hanya `player_id`, agar hubungan pemain dengan tim-kompetisi jelas. `event_data` JSON hanya untuk detail opsional yang berbeda antarjenis kejadian; atribut inti tetap menjadi kolom tersendiri.

### 8.4 `match_lineups` dan `match_lineup_players`

- `match_lineups` menyimpan satu lineup untuk satu tim peserta pada satu match.
- `match_lineup_players` menyimpan pemain dari roster kompetisi yang dipilih ke lineup tersebut.
- Pemain lineup harus berasal dari roster tim yang sedang bermain pada match tersebut.
- Satu pemain tidak boleh tercatat dua kali pada lineup yang sama.
- Batasi starter/substitute dan jumlah pemain sesuai konfigurasi olahraga/kompetisi.
- DSP inti/cadangan dan PDF adalah **Must** MVP. `is_starter` menentukan inti/cadangan; `lineup_role` tetap peran olahraga, bukan kategori ganda.
- Nama, nomor punggung, dan posisi wajib disimpan dalam `full_name_snapshot`, `jersey_number_snapshot`, `position_snapshot`. Saat menyimpan, salin dari master/roster eligible yang divalidasi; bukan identitas bebas client. Perubahan master/roster tidak menimpa snapshot tersimpan.
- Simpan parent/child DSP dalam satu transaction, naikkan `version`, isi `updated_by`/`updated_at`, dan audit. Row lock/version check menolak update stale. PDF membaca versi tersimpan konsisten kedua tim, bukan payload form atau identitas pemain terkini.
- Child memakai composite FK `(match_lineup_id, team_competition_id)` ke lineup dan FK ID stabil ke roster. Kesesuaian tim serta eligibility diperiksa dan dikunci saat penyimpanan; jangan memakai composite FK ke tim roster saat ini karena transfer sah tidak boleh merusak histori DSP.
- Endpoint DSP/PDF memeriksa permission dan scope setiap request: Super Admin, Event Admin pada event terkait, atau operator assignment match aktif dengan izin DSP. PDF privat per match memuat identitas event/kompetisi/match/tim, jadwal/venue bila ada (kosong: belum ditetapkan), inti/cadangan snapshot nama/nomor/posisi, versi/waktu pembaruan DSP, dan waktu cetak. Tanpa kontak penanggung jawab atau tautan unduh publik.

### 8.5 Finalisasi dan koreksi hasil

- Perubahan skor disimpan melalui application use case, bukan update tabel langsung dari UI.
- Finalisasi harus memvalidasi status, skor, rule set, dan pemenang.
- Hasil final memicu kalkulasi klasemen dan bracket advancement dalam proses yang idempotent.
- Koreksi hasil final membutuhkan permission khusus, alasan wajib, dan record pada `match_result_revisions`.
- Snapshot previous/new result dapat menggunakan JSON karena merupakan rekaman keadaan sebelum/sesudah, bukan sumber data operasional utama.
- Update pertandingan yang bersamaan harus ditangani dengan transaction dan row lock atau optimistic version check.

---

## 9. ERD Klasemen, Statistik, dan Audit

### 9.1 Diagram

```mermaid
erDiagram
    COMPETITIONS ||--o{ STANDING_TABLES : has
    COMPETITION_STAGES o|--o{ STANDING_TABLES : scopes
    COMPETITION_GROUPS o|--o{ STANDING_TABLES : scopes
    STANDING_TABLES ||--o{ STANDING_ROWS : contains
    TEAM_COMPETITIONS ||--o{ STANDING_ROWS : ranked
    COMPETITION_ROSTERS ||--o| PLAYER_COMPETITION_STATISTICS : aggregates
    USERS ||--o{ ACTIVITY_LOGS : performs

    STANDING_TABLES {
        bigint id PK
        bigint competition_id FK
        bigint stage_id FK
        bigint group_id FK
        varchar scope_key
        int calculation_version
        datetime calculated_at
    }
    STANDING_ROWS {
        bigint id PK
        bigint standing_table_id FK
        bigint team_competition_id FK
        int played
        int wins
        int draws
        int losses
        int goals_for
        int goals_against
        int goal_difference
        int sets_for
        int sets_against
        int points_for
        int points_against
        decimal competition_points
        int rank
    }
    PLAYER_COMPETITION_STATISTICS {
        bigint id PK
        bigint competition_roster_id FK
        int appearances
        int starts
        int goals
        int assists
        int yellow_cards
        int red_cards
        json sport_specific_stats
        datetime calculated_at
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint actor_user_id FK
        bigint event_id FK
        varchar action
        varchar subject_type
        bigint subject_id
        json before_data
        json after_data
        datetime occurred_at
    }
```

### 9.2 Klasemen sebagai data turunan

`standing_tables` dan `standing_rows` adalah proyeksi hasil kalkulasi, bukan sumber kebenaran hasil pertandingan.

- `standing_tables` mewakili satu cakupan klasemen, misalnya overall atau grup tertentu.
- `scope_key` memberikan nilai unik yang stabil dalam kompetisi, misalnya `overall`, `stage:2`, atau `group:15`. Ini menghindari masalah unique constraint MySQL pada kolom nullable.
- `standing_rows` berisi satu baris per team registration pada standing table.
- Kolom statistik olahraga yang tidak relevan boleh bernilai `NULL` atau `0` sesuai konvensi yang ditetapkan di Database Dictionary.
- `competition_points` disimpan sebagai decimal bila regulasi memungkinkan nilai pecahan; bila tidak, integer dapat dipilih.
- Data klasemen harus bisa dihapus dan dibangun ulang dari match final yang valid.
- Simpan `calculated_at` dan `calculation_version` untuk mengidentifikasi versi hasil kalkulasi.

### 9.3 Statistik pemain

`player_competition_statistics` merupakan agregasi per roster kompetisi, bukan identitas global pemain.

- Statistik dasar sepak bola/futsal dapat mencakup penampilan, starter, gol, assist, kartu.
- Statistik volleyball yang lebih rinci dapat dikembangkan sesuai kebutuhan produk.
- Detail kejadian yang menjadi dasar statistik dicatat di `match_events`; tabel agregat harus dapat dibangun ulang.
- Jika metrik volleyball berkembang besar dan memiliki validasi khusus, pindahkan ke tabel statistik spesifik volleyball pada versi schema berikutnya; jangan menjejalkan seluruh metrik ke satu kolom JSON.

### 9.4 Audit

`activity_logs` mencatat aksi penting di seluruh aplikasi, termasuk perubahan event, kompetisi, assignment, roster, jadwal, skor, finalisasi, koreksi hasil, rule set, dan pengaturan.

Kolom `subject_type`/`subject_id` bersifat polymorphic sehingga tidak memiliki FK langsung ke semua tabel. Karena itu:
- actor harus FK ke `users` bila tersedia; aksi sistem boleh menggunakan actor null dengan metadata actor system.
- `event_id` boleh null untuk aksi level platform.
- before/after snapshot hanya menyimpan field relevan; jangan merekam password, token, atau secret.
- retention, indeks, dan ukuran log ditetapkan pada tahap implementasi.

---

## 10. Constraint dan Integritas Data Lintas Entitas

Constraint berikut tidak boleh hanya bergantung pada validasi frontend.

| ID | Aturan integritas | Implementasi yang disarankan |
|---|---|---|
| DB-001 | Satu kompetisi berada pada satu event dan satu sport. | FK `competitions.event_id`, `competitions.sport_id`. |
| DB-002 | Slug event unique secara global. | Unique index `events.slug`. |
| DB-003 | Slug kompetisi unique dalam satu event. | Unique index `(event_id, slug)`. |
| DB-004 | Satu tim hanya sekali terdaftar dalam kompetisi yang sama. | Unique `(competition_id, team_id)` pada `team_competitions`. |
| DB-005 | Satu pemain hanya mempunyai satu roster pada satu kompetisi. | Unique `(competition_id, player_id)` pada `competition_rosters`; transfer mengubah membership dan membuat movement log. |
| DB-006 | Nomor punggung tidak duplikat dalam satu tim-kompetisi. | Unique `(team_competition_id, jersey_number)` dengan normalisasi format nomor. |
| DB-007 | Roster harus milik pendaftaran tim pada kompetisi yang sama. | Composite FK `(team_competition_id, competition_id)`. |
| DB-008 | Tim grup harus terdaftar pada kompetisi yang sama. | Composite FK dari `group_teams` ke group/team competition. |
| DB-009 | Kedua tim pertandingan berasal dari kompetisi yang sama. | Composite FK peserta match ke `team_competitions`; service validation. |
| DB-010 | Tim home dan away tidak boleh sama. | CHECK constraint dan validasi service. |
| DB-011 | Venue harus tersedia untuk kompetisi terkait. | FK `competition_venue_id` dan validasi association. |
| DB-012 | Jadwal tim/venue tidak boleh overlap. | Query overlap dalam transaction, index pendukung, dan locking/version check. |
| DB-013 | Skor dan skor per set tidak boleh negatif. | CHECK constraint + Form Request/domain validation. |
| DB-014 | Hanya match final dan valid dihitung ke klasemen. | Query/rebuild service memfilter status dan validity. |
| DB-015 | Rule set historis tidak diubah diam-diam. | Versioned `competition_rule_sets`; match menyimpan `rule_set_id`. |
| DB-016 | Operator hanya mengubah match yang ditugaskan. | Policy + match assignment lookup pada setiap request. |
| DB-017 | Event Admin hanya mengubah data event yang ditugaskan. | Policy + event assignment scope. |
| DB-018 | Finalisasi dan advancement tidak boleh terduplikasi. | Transaction, idempotency, unique key, dan state transition validation. |
| DB-019 | Satu pemain tidak boleh dua kali pada lineup match yang sama. | Unique `(match_lineup_id, competition_roster_id)`; satu lineup per tim per match, service memeriksa peserta/eligibility. |
| DB-020 | Koreksi hasil final harus memiliki alasan dan histori. | `match_result_revisions` + `activity_logs`; permission koreksi khusus. |
| DB-021 | Retry registrasi tidak menggandakan submission. | Unique idempotency key dan hash payload awal; respons generik, rate limit tetap wajib. |
| DB-022 | Approval lengkap atau tidak terjadi sama sekali. | Row lock, transaction seluruh master/partisipasi/roster/mapping/keputusan/audit; unique hasil approval. |
| DB-023 | Submission bukan peserta resmi sebelum approval. | Tabel terpisah, query publik hanya peserta resmi dan publication scope. |
| DB-024 | DSP/PDF tidak membocorkan kontak dan tidak memakai form belum tersimpan. | Snapshot nama/nomor/posisi, versi tersimpan konsisten, policy permission dan assignment pada endpoint. |

### 10.1 Composite foreign key

Untuk mencegah record lintas kompetisi yang tidak valid, siapkan unique composite key yang mendukung FK seperti:

- `team_competitions`: `UNIQUE(id, competition_id)`.
- `competition_groups`: `UNIQUE(id, competition_id)`.
- `competition_rosters`: `UNIQUE(id, team_competition_id, competition_id)` bila diperlukan oleh relasi event; DSP memakai FK ID stabil agar transfer tidak merusak snapshot.
- `matches`: `UNIQUE(id, competition_id)`.
- `competition_venues`: `UNIQUE(id, competition_id)`.

Kolom `competition_id` yang diulang pada tabel anak hanya boleh ditambahkan ketika dibutuhkan untuk composite FK dan integrity enforcement. Dokumentasikan sebagai denormalisasi terkontrol; nilainya harus dipastikan konsisten melalui FK, bukan diisi bebas.

### 10.2 Konflik jadwal

Konflik waktu merupakan aturan interval, bukan sekadar kesamaan timestamp. Dua pertandingan bertabrakan bila intervalnya overlap. Validasi harus mempertimbangkan:

- Home dan away team pada jadwal lain yang belum cancelled.
- Venue yang sama.
- Status match yang dianggap memblokir jadwal (misalnya scheduled, live, suspended; definisikan finalnya di business rule).
- Buffer waktu setup/cleanup venue bila event menggunakannya.
- Zona waktu event/venue dan penyimpanan timestamp konsisten (disarankan simpan UTC, tampilkan sesuai timezone event/venue).

Lakukan pengecekan ulang di dalam transaction sebelum menyimpan jadwal agar dua request bersamaan tidak sama-sama lolos berdasarkan data stale.

---

## 11. Status dan Lifecycle Data

### 11.1 Event

`draft → published → ongoing → completed → archived`

Transisi dapat melewati tahap tertentu hanya jika kebijakan platform memperbolehkan. Status publikasi dan status operasional harus disepakati pada tahap Database Dictionary; bila perlu dipisah menjadi `status` dan `publication_status` agar status ongoing tidak otomatis berarti tampil ke publik.

### 11.2 Competition

Status yang disarankan: `draft`, `registration_open`, `ready`, `ongoing`, `completed`, `archived`.

### 11.3 Team registration dan roster

- Submission: `pending`, `approved`, `rejected`, `withdrawn`; approval/penolakan hanya dari pending.
- Team competition resmi: `approved`, `withdrawn`, `active`, `completed`; pending/rejected hanya pada submission.
- Roster: `pending`, `approved`, `active`, `suspended`, `released`.
- Perubahan status harus tercatat; status roster tidak boleh dipakai sebagai pengganti penghapusan sejarah transfer.

### 11.4 Match

Status sesuai PRD: `scheduled`, `live`, `break`, `finished`, `postponed`, `cancelled`, `suspended`.

- Hanya status `finished` dengan result validation yang sukses dihitung ke klasemen.
- Status `cancelled` dan `postponed` tidak boleh menyumbang statistik hasil.
- Match `suspended` belum final; kelanjutan atau keputusan administratif harus mengikuti regulasi kompetisi.
- Perubahan status hanya boleh melalui transition rules yang eksplisit.

---

## 12. Index dan Strategi Query Awal

Index final akan mengikuti query aktual dan EXPLAIN plan, tetapi rancangan awal perlu mempertimbangkan:

| Tabel | Index/unique yang disarankan | Tujuan |
|---|---|---|
| `events` | `UNIQUE(slug)`, `(status, starts_on)` | Lookup event dan daftar event publik. |
| `competitions` | `UNIQUE(event_id, slug)`, `(event_id, status)`, `(sport_id, status)` | Filter kompetisi. |
| `team_registration_submissions` | `UNIQUE(idempotency_key)`, `UNIQUE(approved_team_competition_id)`, `(competition_id, status, submitted_at)` | Retry aman dan antrean review privat. |
| `submission_players` | `UNIQUE(team_registration_submission_id, jersey_number)` | Nomor roster awal tidak ganda. |
| `team_competitions` | `UNIQUE(competition_id, team_id)`, `(team_id, status)` | Lookup keikutsertaan tim. |
| `competition_rosters` | `UNIQUE(competition_id, player_id)`, `UNIQUE(team_competition_id, jersey_number)`, `(player_id, status)` | Validasi roster dan pencarian pemain. |
| `group_teams` | `UNIQUE(competition_group_id, team_competition_id)`, `(team_competition_id)` | Keanggotaan grup. |
| `matches` | `(competition_id, starts_at, status)`, `(home_team_competition_id, starts_at)`, `(away_team_competition_id, starts_at)`, `(competition_venue_id, starts_at)` | Fixture, kalender, dan konflik jadwal. |
| `match_sets` | `UNIQUE(match_id, set_number)` | Skor per set. |
| `match_events` | `(match_id, occurred_at)`, `(competition_roster_id, event_type)` | Timeline dan statistik. |
| `match_user_assignments` | `UNIQUE(match_id, user_id, role_id)`, `(user_id, status)` | Daftar tugas operator. |
| `standing_tables` | `UNIQUE(competition_id, scope_key)` | Menemukan satu tabel klasemen sesuai scope. |
| `standing_rows` | `UNIQUE(standing_table_id, team_competition_id)`, `(standing_table_id, rank)` | Rendering klasemen. |
| `activity_logs` | `(event_id, occurred_at)`, `(actor_user_id, occurred_at)`, `(subject_type, subject_id)` | Audit dan histori. |

Jangan menambahkan index ke setiap kolom tanpa dasar. Periksa query nyata dan beban tulis karena index berlebih meningkatkan biaya insert/update.

---

## 13. Soft Delete, Retention, dan Penghapusan

Entitas yang memiliki histori kompetisi tidak boleh dihapus permanen jika sudah direferensikan oleh pertandingan atau hasil.

Rekomendasi:

- `teams`, `players`, `events`, dan `competitions`: gunakan status aktif/nonaktif/archived; soft delete hanya jika kebijakan dan relasi historis aman.
- `matches`, `match_sets`, `match_events`, `competition_rosters`, dan `match_result_revisions`: jangan soft-delete tanpa audit; koreksi atau pembatalan dilakukan melalui status dan revision record.
- Role/permission yang sudah dipakai sebaiknya dinonaktifkan, bukan dihapus sembarangan.
- Activity log mengikuti kebijakan retensi; jangan memasukkan rahasia atau data sensitif yang tidak diperlukan.
- Media yang tidak terpakai dapat dihapus melalui cleanup job setelah memastikan tidak lagi direferensikan.

---

## 14. Asumsi dan Keputusan yang Perlu Dikonfirmasi

Rancangan ERD ini menggunakan asumsi berikut sebagai baseline. Item yang belum dipastikan harus dikonfirmasi sebelum migration dibuat.

| ID | Asumsi/keputusan | Baseline yang dipakai | Dampak jika berubah |
|---|---|---|---|
| ERD-DEC-001 | Identitas tim | Global, satu record tim lintas kompetisi | Jika tim harus punya identitas berbeda per event, model registrasi perlu diubah. |
| ERD-DEC-002 | Identitas pemain | Global, satu record pemain lintas tim/kompetisi | Perlu mekanisme verifikasi/merge untuk menghindari duplikasi identitas. |
| ERD-DEC-003 | Roster | Per kompetisi melalui `competition_rosters` | Menjadi dasar nomor punggung, posisi, status, dan eligibility. |
| ERD-DEC-004 | Transfer pemain | Mengubah team registration pada satu entri roster dan menyimpan riwayat `roster_movements` | Kebijakan transfer perlu disepakati per kompetisi. |
| ERD-DEC-005 | Multi-role | Role global dan role assignment pada scope event/match | Bila satu user memiliki beberapa permission berbeda dalam satu event, assignment dapat diperluas. |
| ERD-DEC-006 | Venue | Venue dicatat per event pada MVP | Venue global lintas event dapat ditambahkan melalui master venue dan pivot event. |
| ERD-DEC-007 | DSP | Must MVP, inti/cadangan dan snapshot nama/nomor/posisi per match, PDF privat scoped | Batas pemain dan kewajiban sebelum kickoff mengikuti regulasi kompetisi. |
| ERD-DEC-008 | Bracket | MVP fokus single elimination | Double elimination membutuhkan struktur advancement tambahan. |
| ERD-DEC-009 | Klasemen | Disimpan sebagai hasil kalkulasi yang bisa dibangun ulang | Jika perlu audit setiap snapshot historis, tambahkan tabel calculation runs/snapshots. |
| ERD-DEC-010 | Database | MySQL versi stabil yang mendukung FK dan CHECK constraints yang dipakai | Versi server menentukan syntax dan fitur migration. |
| ERD-DEC-011 | Registrasi tim | Form publik tanpa akun, submission terpisah master, approval atomik admin | Tidak ada edit/status publik; admin verifikasi kontak sebelum koreksi. |
| ERD-DEC-012 | Login pemain/tim | Tidak diperlukan pada MVP | Jika nantinya ada portal kapten tim, model akun dan ownership perlu ditambah. |

---

## 15. Persiapan untuk Database Dictionary dan Migration

Sebelum migration Laravel ditulis, langkah berikut harus diselesaikan:

1. Review dan setujui semua entitas serta relasi pada dokumen ini.
2. Konfirmasi keputusan pada Bagian 14 yang memengaruhi schema.
3. Tentukan tipe data, panjang kolom, nullability, default, dan format enum/string status.
4. Tentukan timezone strategy dan konvensi timestamp.
5. Tetapkan seluruh composite FK, unique constraint, check constraint, dan index.
6. Pastikan urutan migration mengikuti dependency FK.
7. Tentukan strategi seeder untuk sports, roles, permissions, dan data demo.
8. Buat test integritas untuk roster lintas kompetisi, assignment, skor, dan klasemen.

**Dokumen berikutnya:** `BANANUSPORTEVENT_DATABASE_DICTIONARY_v1.0.md`.

---

## 16. Definition of Done — ERD

ERD dapat dianggap siap masuk ke tahap Database Dictionary apabila:

- [ ] Seluruh domain wajib pada PRD telah memiliki entitas.
- [ ] Relasi event → competition → match sudah jelas.
- [ ] Identitas tim dan pemain global terpisah dari pendaftaran dan roster kompetisi.
- [ ] Roster per kompetisi terpisah dari lineup pertandingan.
- [ ] Aturan sepak bola/futsal dan volleyball mempunyai struktur skor yang sesuai.
- [ ] Rule set kompetisi dapat diberi versi dan ditelusuri dari match.
- [ ] Group, stage, bracket, dan advancement memiliki relasi yang jelas.
- [ ] Event assignment dan match assignment dapat membatasi akses.
- [ ] Klasemen diperlakukan sebagai data turunan yang dapat direbuild.
- [ ] Koreksi hasil dan aktivitas penting memiliki audit trail.
- [ ] Composite FK/unique/check constraint telah ditinjau.
- [ ] Keputusan terbuka telah dicatat dan disetujui sebelum migration.

---

**Akhir Dokumen — BANANUSPORTEVENT Database ERD v1.0**
