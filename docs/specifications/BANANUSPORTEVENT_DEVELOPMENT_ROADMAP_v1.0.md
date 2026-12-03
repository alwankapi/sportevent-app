# BANANUSPORTEVENT — Development Roadmap

**Nama dokumen:** Development Roadmap  
**Versi:** 1.0  
**Status:** Baseline plan untuk review  
**Tanggal:** 21 November 2026  
**Berdasarkan:** PRD v1.1, System Architecture v1.0, Database ERD v1.0, Database Dictionary v1.0, DESAIN v1.0, Role Permission Matrix v1.0, dan User Flow v1.0

---

## 1. Tujuan Roadmap

Dokumen ini mengubah requirement BANANUSPORTEVENT menjadi urutan pekerjaan yang dapat dikerjakan, diuji, dan dirilis secara bertahap. Roadmap mengutamakan MVP yang benar-benar dapat mengelola beberapa event dan kompetisi secara bersamaan, bukan sekadar prototype tampilan.

Roadmap menjadi acuan untuk:

- Membagi pekerjaan ke milestone yang jelas.
- Mengurutkan pekerjaan berdasarkan dependensi teknis dan bisnis.
- Menentukan deliverable serta Definition of Done setiap fase.
- Menetapkan test gate sebelum suatu modul dianggap selesai.
- Mengendalikan scope agar fitur lanjutan tidak menghambat MVP.
- Menyiapkan Docker, CI/CD, staging, backup, dan deployment sejak awal.

Dokumen ini tidak menetapkan estimasi hari atau tanggal rilis yang kaku. Durasi aktual ditentukan setelah repository, lingkungan developer, kapasitas tim, dan penyedia hosting diperiksa.

## 2. Target Produk

### 2.1 Target MVP

MVP BANANUSPORTEVENT harus mampu:

1. Mengelola beberapa event secara bersamaan pada satu platform terpusat.
2. Memiliki beberapa kompetisi dalam satu event, dengan cabang olahraga dipilih pada tingkat kompetisi.
3. Menerapkan akses Super Admin, Event Admin, dan Match Operator sesuai scope assignment.
4. Menggunakan master tim dan pemain global.
5. Menerima pendaftaran tim tanpa akun, kontak privat dan roster awal (nama, nomor punggung, posisi), lalu review approval/rejection admin sebelum menjadi peserta resmi.
6. Mengelola DSP inti/cadangan terpisah per pertandingan dan ekspor PDF oleh admin/operator berwenang.
7. Membuat grup, stage, venue, jadwal, dan single-elimination bracket dasar.
8. Mencatat hasil sepak bola/futsal serta skor volleyball per set.
9. Menghitung klasemen sesuai rule engine cabang olahraga.
10. Menampilkan event, jadwal, hasil, live score berbasis polling, klasemen, tim, dan bracket pada website publik.
11. Menyediakan audit trail, automated tests, Docker workflow, baseline CI/CD, serta prosedur deployment dan backup.

### 2.2 Di Luar MVP

Fitur berikut tidak boleh masuk sprint MVP tanpa keputusan scope baru:

- Pembayaran, ticketing, refund, dan settlement.
- Akun pengelola tim, edit mandiri, dan verifikasi dokumen kompleks; form tanpa akun dan approval admin termasuk MVP.
- Aplikasi mobile native.
- Live video streaming.
- Integrasi federasi/data provider eksternal.
- Prediksi, fantasy league, fitur sosial, dan taruhan.
- Kubernetes, service mesh, microservices, dan autoscaling kompleks.
- Double elimination penuh bila belum disepakati sebagai prioritas.
- WhatsApp/email notification automation dan fitur lanjutan lain yang belum menjadi acceptance criteria MVP.

## 3. Prinsip Pelaksanaan

1. **Dokumen menjadi baseline:** perubahan scope dicatat sebagai change request dan diperiksa dampaknya.
2. **Satu domain pada satu waktu:** selesaikan model, use case, authorization, UI, dan test minimum untuk modul sebelum pindah ke modul lain.
3. **Database dahulu untuk data kritis:** migration mengikuti ERD dan dictionary yang telah direview.
4. **Docker sejak awal:** semua developer dan CI menjalankan environment yang dapat direproduksi.
5. **Backend authorization wajib:** jangan menganggap menu tersembunyi sebagai keamanan.
6. **Sport engine terpisah:** jangan menumpuk if/else olahraga di controller atau view.
7. **MySQL adalah source of truth:** cache, polling, dan broadcast tidak menggantikan data transaksi.
8. **Test sebelum merge/release:** business rules, scope authorization, dan result integrity punya test otomatis.
9. **Staging sebelum production:** setiap image rilis harus diuji pada environment menyerupai production.
10. **Jangan destructive:** backup dan persetujuan diperlukan sebelum perintah yang dapat menghapus data atau mengubah database production.

## 4. Dependency Map

```mermaid
flowchart TD
    A[Dokumen & Keputusan Produk] --> B[Repository dan Docker Foundation]
    B --> C[Laravel Skeleton dan CI]
    C --> D[Authentication & Authorization]
    D --> E[Database Core dan Master Data]
    E --> F[Events & Competitions]
    F --> G[Teams, Players, Public Registration, Approval, Roster]
    G --> H[Groups, Stages, Venue, Scheduling]
    H --> DSP[DSP Management dan PDF]
    DSP --> I[Match Domain dan Sport Rules]
    I --> J[Score Entry & Result Finalization]
    J --> K[Standings, Statistics, Bracket]
    K --> L[Public Website]
    J --> M[Polling / Real-time Enhancement]
    L --> N[System QA & Security Review]
    M --> N
    N --> O[Staging & UAT]
    O --> P[Production Release]
    P --> Q[Monitoring, Backup, Maintenance]
```

**Catatan dependensi:** layout dan komponen visual dasar dapat dikerjakan paralel dengan backend skeleton. Halaman publik yang memakai data kompetisi nyata sebaiknya diintegrasikan setelah API/query domain dan status publikasi stabil.

## 5. Fase dan Milestone

### Phase 0 — Product & Technical Baseline

**Tujuan:** mengunci keputusan yang memengaruhi desain data dan operasional sebelum implementasi.

**Input dokumen:** PRD v1.1, System Architecture v1.0, Database ERD v1.0, Database Dictionary v1.0, DESAIN v1.0, Role Permission Matrix v1.0, User Flow v1.0.

**Pekerjaan:**

- Review seluruh dokumen dan catat konflik/duplikasi.
- Konfirmasi aturan kompetisi sepak bola, futsal, volleyball.
- Konfirmasi MVP: group stage/round robin dasar dan single elimination.
- Konfirmasi batasan roster, transfer, deadline, dan lineup.
- Konfirmasi siapa yang menjadi pemilik Platform/Super Admin.
- Tentukan kebijakan data publik pemain dan foto.
- Tentukan standar nama branch, commit, pull request, dan code review.
- Buat issue backlog dari requirement/acceptance criteria.

**Deliverable:**

- Dokumen perencanaan yang disetujui.
- Daftar keputusan terbuka dan pemilik keputusan.
- Product backlog ber-ID yang dapat ditelusuri ke requirement.
- Environment readiness checklist.

**Exit criteria:** tidak ada keputusan kritis yang belum jelas untuk migration awal, scope MVP, atau otorisasi.

### Phase 1 — Repository, Docker & Development Foundation

**Tujuan:** semua developer dapat menjalankan aplikasi melalui Docker Compose dari repository yang sama.

**Pekerjaan:**

1. Periksa OS, CPU architecture, RAM, versi Docker Engine, Docker Compose, Git, dan resource yang tersedia.
2. Buat repository dan branch protection bila digunakan bersama tim.
3. Siapkan Dockerfile multi-stage atau build yang sesuai untuk PHP/Laravel; pisahkan dependency development dan production.
4. Siapkan Compose untuk service baseline: `app` (PHP-FPM), `webserver` (Nginx), dan `database` (MySQL).
5. Tambahkan Redis hanya bila dibutuhkan untuk queue/cache; gunakan service terpisah untuk queue worker dan scheduler saat proses aplikasi mulai memerlukannya.
6. Simpan database dan file penting dalam persistent volume/bind mount development yang tepat.
7. Siapkan `.env.example`, konfigurasi environment, dan aturan secret.
8. Buat health check, logging dasar, network internal, dan startup dependency yang benar.
9. Buat dokumentasi `docker compose up`, build, down, logs, exec, migration, seeding, dan test.
10. Pastikan image tidak membawa `.env`, key, password, dump database, atau credential.

**Struktur service baseline yang disarankan:**

| Service | Tanggung jawab | Tahap |
|---|---|---|
| `webserver` | Nginx dan routing HTTP ke PHP-FPM | Wajib sejak awal |
| `app` | Laravel PHP-FPM | Wajib sejak awal |
| `database` | MySQL | Wajib sejak awal |
| `redis` | Cache/queue broker | Saat kebutuhan queue/cache dikunci |
| `queue-worker` | Menjalankan queued jobs | Saat job asynchronous diaktifkan |
| `scheduler` | Menjalankan Laravel Scheduler | Saat scheduled tasks dibutuhkan |
| `reverb` | WebSocket | Enhancement; bukan syarat MVP jika polling cukup |

**Testing:**

- Container build sukses pada mesin target.
- Aplikasi dapat diakses melalui Nginx.
- Laravel dapat terhubung ke MySQL.
- Volume mempertahankan data setelah container dibuat ulang.
- Log dapat dibaca.
- `docker compose config` valid.
- Tidak ada secret di image/repository.

**Deliverable:** Dockerfile, Compose file, Nginx config, `.env.example`, dokumentasi lokal, health checks, dan baseline repository.

**Exit criteria:** developer baru dapat clone repository, mengikuti README, dan menjalankan aplikasi tanpa instalasi dependency runtime manual di host selain Docker/Git dan tools yang didokumentasikan.

### Phase 2 — Laravel Skeleton, UI Shell & CI

**Tujuan:** membangun kerangka aplikasi, layout, pipeline kualitas, dan fondasi test.

**Pekerjaan:**

- Bootstrap Laravel 13.x pada PHP 8.3.x setelah runtime, ekstensi, dan kompatibilitas package diverifikasi; commit composer.lock. Jangan bypass platform requirements.
- Konfigurasi MySQL, timezone, locale `id`, dan timezone tampilan `Asia/Jakarta`.
- Pasang dan konfigurasi Blade, Tailwind CSS, Livewire, Alpine.js seperlunya.
- Buat layout public dan admin berdasarkan `DESAIN.md`.
- Buat komponen navigasi, breadcrumb, form controls, table, modal, toast, status badge, empty/loading/error state.
- Buat route group public dan internal.
- Siapkan error handling, logging, request validation baseline.
- Konfigurasi Pest atau PHPUnit.
- Buat CI pipeline awal untuk dependency install, lint/format check, test, dan build image.
- Tambahkan static analysis bila cocok dengan stack dan tidak menunda feature delivery.

**Testing:** route smoke test, view rendering test, CI pipeline, responsive baseline.

**Deliverable:** Laravel skeleton, public/admin shell, reusable UI components, test harness, CI workflow.

**Exit criteria:** pipeline berjalan; halaman shell publik dan admin dapat ditampilkan; tidak ada akses dashboard tanpa autentikasi.

**Catatan implementasi lokal — 27 November 2026 (parsial, bukan exit criteria selesai):**

- Selesai lokal: Laravel 13/PHP 8.3 platform check, Boost sesuai AGENTS, Blade/Tailwind 4, token cream/charcoal/brick, layout publik/admin responsif, navigasi semantik, breadcrumb, badge, empty state, halaman placeholder berlabel tanpa data palsu.
- Route internal selalu HTTP 403 dengan holding shell; tidak ada dashboard operasional, login, role, policy, atau IAM Phase 3.
- Konfigurasi default locale `id`, timezone `Asia/Jakarta`, contoh MySQL Compose; `.env` dan data lama dipertahankan (override locale lama perlu diperiksa pemilik).
- Node 18 default tidak cocok dengan Vite 8; build berhasil memakai Node 22.23.5 yang sudah tersedia, direkam pada `.nvmrc`. Tidak ada upgrade host.
- PHPUnit lokal lulus: 14 tests / 48 assertions; Composer validate/platform check dan Pint lulus; build Vite lulus.
- Workflow CI disiapkan: PHP 8.3, Node sesuai `.nvmrc`, install, format check, tests, frontend build, Docker image build. **Belum dijalankan di GitHub**: folder belum menjadi repository Git. Commit lockfile dan status pipeline belum dapat diklaim.
- Belum selesai: komponen form/table/modal/toast/loading/error yang lengkap, validasi request domain (belum ada write endpoint), static analysis, pengujian browser/responsif manual, dan verifikasi image CI. Navigasi mobile sementara membungkus dan tetap terlihat, bukan drawer; font memakai fallback lokal tanpa unduhan eksternal. Livewire/Alpine tidak ditambahkan karena shell belum memerlukan interaksi.

### Phase 3 — Identity, Authentication & Authorization

**Tujuan:** memastikan user hanya dapat melakukan tugas pada scope yang ditugaskan.

**Pekerjaan:**

- Login/logout dan pengelolaan sesi.
- Role dan permission granular.
- Assignment Event Admin ke event.
- Assignment Match Operator ke pertandingan.
- Policies/Gates dan middleware.
- Scope query dan resource authorization.
- User management dan assignment management untuk Super Admin.
- Workspace selector untuk Event Admin.
- Operator Home berdasarkan match assignment.
- Activity log untuk perubahan role/assignment.

**Testing wajib:**

- Super Admin akses lintas event.
- Event Admin A tidak dapat membaca/mengubah event B.
- Operator A tidak dapat mengoperasikan match yang tidak ditugaskan.
- Assignment dicabut/expired langsung membatasi request berikutnya.
- Direct URL dan manipulasi ID tidak melewati policy.
- Public Visitor tidak memperoleh akses route internal.

**Deliverable:** authentication, authorization, user management, assignment workflow, access tests.

**Exit criteria:** seluruh test authorization pada Role Permission Matrix lulus dan resource scope ditegakkan di backend.

#### Status implementasi 28 November 2026 — foundation parsial

- Login/logout internal Laravel session tersedia; tanpa registrasi akun publik atau akun/password seed. Validasi, batas percobaan login, regenerasi sesi, invalidasi logout, CSRF, dan pemeriksaan status aktif diterapkan.
- Migration IAM (`roles`, `permissions`, `role_permissions`, `user_roles`, status user) dan audit platform tersedia. Seeder role/permission platform idempotent; command interaktif `php artisan admin:provision` membuat Super Admin dengan password tersembunyi dan audit atomik. Tidak ada migrasi atau provisioning pada MySQL nyata yang dijalankan.
- `/admin` dan `/admin/dashboard` memakai auth, status aktif, role platform Super Admin, dan permission `platform.dashboard.view`. Modul internal lain tetap HTTP 403 setelah login. Permission event/match tidak mendapat fallback akses global; kemampuan tak dikenal ditolak.
- Holding shell bukan dashboard operasional. UI user/role management, assignment workflow/revocation/expiry, workspace selector, Operator Home, resource policies/query scope dan audit perubahan assignment **belum selesai**. Assignment FK menunggu domain event (Phase 4) dan match (Phase 6); kolom event pada audit ditunda bersama FK valid.
- Verifikasi lokal: PHPUnit 42 tests / 143 assertions lulus, termasuk provisioning interaktif, penolakan duplikasi/konfirmasi/password pendek, CSRF, sesi, pembatasan login dan privilege. Pint dan build Vite dengan Node 22.23.5 lulus. `--dirty` Pint tidak tersedia karena folder belum menjadi repository Git.
- Pengujian memakai SQLite in-memory, bukan MySQL nyata. Uji assignment lintas event/match, expiry, constraint MySQL dan acceptance matrix lengkap belum dapat diklaim. Phase 3 **belum memenuhi exit criteria**.

### Phase 4 — Database Core, Global Masters & Event Management

**Tujuan:** mengimplementasikan skema inti dan pengelolaan event.

**Pekerjaan:**

- Review final ERD/Dictionary sebelum migration.
- Implementasikan migrations dengan PK, FK, unique constraints, indexes, check/validation strategy, dan transaction boundary.
- Seed master sports dan role/permission awal.
- CRUD sports master oleh role berwenang.
- CRUD events dan event settings.
- Global team master.
- Global player master.
- Media upload dengan validasi MIME, ukuran, storage path, dan akses.
- Event dashboard dan event publication lifecycle.
- Audit event dan master data penting.

**Testing:** migration up/down pada database test, constraint, duplikasi slug, upload, policy, status event, dan audit.

**Deliverable:** schema core, master data, event management, media handling, seeder, test.

**Exit criteria:** Super Admin dapat membuat beberapa event bersamaan; event dapat berada dalam status dan scope publik yang benar.

**Status implementasi 28 November 2026: PARTIAL, exit criteria belum terpenuhi.**

- Tersedia schema sports/events/event_settings/teams/players/event_user_assignments dan event FK audit. JSON CRUD internal `/admin/core/v1/{sports|events|teams|players}` memakai sesi login, active-user middleware, CSRF, permission/policy, validasi, transaksi audit, archive/deactivate tanpa DELETE.
- Event scope berasal dari assignment aktif (status, waktu mulai/akhir, scope role dan permission), bukan role event pada `user_roles`. List/detail/update/archive dibatasi event ditugaskan; revoke/expiry langsung berlaku. Global team/player tetap platform-only.
- Status lifecycle dan `published_at` server-owned; audit menyimpan actor/action/resource/status/field berubah, tanpa nilai kontak/tanggal lahir privat. Seeder sports idempotent tidak menimpa edit; seeder permission memulihkan mapping bawaan.
- Verifikasi: 55 tests / 360 assertions SQLite in-memory lulus; Pint lulus; Vite build Node 22.23.5 lulus; migration up/down/up SQLite isolated lulus. Perbaikan rollback index status users terdahulu disertakan. Database nyata dan `.env` tidak diubah; perintah Docker migrate/seed tersedia di README.
- UI admin `/admin/masters/{sports|events|teams|players}` tersedia: daftar berpaginasi, tambah/ubah, konfirmasi arsip, navigasi sesuai izin, validasi/error linked, input tersimpan, tabel semantik scroll keyboard. Write logic/policy/audit dipakai ulang; palet approved dan antislop during.
- Ditunda: ringkasan dashboard operasional, search/filter daftar, halaman publik publication, media upload/storage, settings CRUD (baru schema), pengelolaan assignment dan audit assignment, validasi integrasi MySQL/concurrency, browser visual/accessibility. Belum boleh dinyatakan Phase 4 selesai.

### Phase 5 — Competition, Registration & Roster

**Tujuan:** menghubungkan event dengan cabang olahraga dan peserta tanpa menduplikasi identitas global.

**Pekerjaan:**

- Competition CRUD dan status.
- Ruleset serta konfigurasi format kompetisi.
- Form publik tanpa akun per kompetisi: identitas tim, kontak privat penanggung jawab, roster awal nama/nomor punggung/posisi, dan persetujuan pemberitahuan privasi.
- Validasi server, periode pendaftaran, CSRF, rate limit, dan deduplikasi submit; komponen form/error/rate-limit serta konfirmasi pending.
- Simpan pengajuan pending terpisah dari peserta resmi. Review list/detail admin sesuai scope dengan approval/rejection dan audit.
- Approval atomik menghubungkan/membuat master setelah review duplikasi dan membentuk peserta/roster resmi; tidak merge otomatis berdasarkan nama/kontak.
- Koreksi hanya oleh admin setelah verifikasi kontak; tanpa portal tim, tautan edit publik, atau pencarian status dengan nomor telepon.
- Competition roster pemain per tim/kompetisi.
- Status pendaftaran dan roster.
- Validasi eligibility dan pemain ganda dalam kompetisi.
- Nomor punggung/posisi per roster.
- Lineup pertandingan belum harus dioperasikan penuh, namun relasi dan readiness diperiksa.
- UI untuk pencarian master global saat memilih tim/pemain.

**Testing:**

- Tim global yang sama dapat ikut beberapa kompetisi tanpa duplikasi.
- Roster pada dua kompetisi tidak saling menimpa.
- Pemain tidak aktif ganda di dua tim pada kompetisi yang sama kecuali exception resmi.
- Roster released tidak menghapus riwayat lineup/pertandingan.
- Event Admin tidak mengakses kompetisi di event lain.
- Submit tanpa akun valid menghasilkan pending; validasi gagal, periode tutup, rate limit, dan retry tidak menghasilkan peserta/duplikasi.
- Approval/rejection diaudit; keputusan bersamaan tidak menggandakan master/peserta/roster. Pending/rejected tidak masuk peserta publik atau jadwal.
- Kontak privat tidak muncul pada halaman publik; publik tidak memperoleh akses tulis selain form pengajuan baru.

**Deliverable:** competition management, form registrasi publik, review approval/rejection, roster management, ruleset baseline.

**Exit criteria:** model global identity + competition-scoped registration/roster berjalan dan diuji.

### Phase 6 — Competition Structure, Venue & Scheduling

**Tujuan:** membangun format grup/tahapan dan fixture sebelum pertandingan dioperasikan.

**Pekerjaan:**

- Competition stages.
- Group management.
- Penempatan tim ke grup.
- Konfigurasi round robin dasar.
- Single-elimination stages/bracket slots.
- Venue CRUD.
- Fixture generation atau manual fixture entry sesuai kebutuhan MVP.
- Schedule editing dengan audit.
- Konflik jadwal tim dan venue.
- Operator assignment pada match.
- Readiness checklist sebelum publish jadwal.

**Testing:** jumlah peserta, grup ganda, tim tidak terdaftar, konflik waktu, venue bertabrakan, timezone, dan bracket slot invalid.

**Deliverable:** group/stage manager, venue, schedule/fixture manager, assignment operator.

**Exit criteria:** kompetisi dapat memiliki jadwal valid dan pertandingan terhubung ke peserta kompetisi yang sah.

### Phase 6A — DSP Management & PDF Export

**Dependensi:** Phase 5 approval/roster dan Phase 6 fixture/assignment selesai; wajib lulus sebelum Phase 7 match operations.

**Pekerjaan:**
- UI admin/operator berizin untuk memilih pemain eligible dari roster kedua tim peserta menjadi inti/cadangan.
- Simpan snapshot nama, nomor punggung, dan posisi per pertandingan; validasi duplikasi, jumlah sesuai regulasi, scope, dan perubahan bersamaan.
- Template PDF DSP berisi identitas event/kompetisi/pertandingan, jadwal, venue, kedua tim, tabel inti/cadangan; header berulang dan nama panjang tidak terpotong.
- Ekspor hanya dari data tersimpan, dengan otorisasi setiap unduh dan tanpa kontak privat atau URL publik.

**Testing:** eligibility, isolasi pertandingan, izin admin/operator serta pencabutan assignment, snapshot tidak berubah akibat edit roster, PDF berisi nama/nomor/posisi inti/cadangan tanpa kontak privat, dan kegagalan ekspor ditampilkan jelas.

**Deliverable:** pengelolaan DSP, template/unduhan PDF DSP, dan tests.

**Exit criteria:** DSP tersimpan dapat diunduh oleh pengguna berwenang; izin, integritas snapshot, isi PDF, dan privasi lulus.

### Phase 7 — Match Domain & Sport Rules Engine

**Tujuan:** membangun fondasi pencatatan pertandingan dengan validasi sesuai olahraga.

**Pekerjaan umum:**

- Match lifecycle dan status transition service.
- Match detail dan match console shell.
- Match officials bila masuk scope implementasi.
- Integrasikan DSP yang selesai pada Phase 6A dengan pre-match validation dan match console.
- Match event ledger.
- Transaction, locking/concurrency strategy, dan idempotency untuk update skor.
- Audit setiap perubahan penting.
- Service/strategy interface untuk sport rules.

**Sepak Bola:**

- Goal, own goal bila dipakai, assist, yellow/red card, substitution bila termasuk scope.
- Skor akhir dan validasi hasil.

**Futsal:**

- Goal, own goal, assist, card, foul, timeout sesuai konfigurasi.
- Aturan durasi/period dan regulasi khusus yang dikonfigurasi.

**Volleyball:**

- Best-of-three/five.
- Skor per set.
- Target poin set dan selisih minimal.
- Set penentuan.
- Penentuan pemenang pertandingan.

**Testing wajib:** Unit Test terpisah per sport, status transition, invalid score, set validation, concurrent update, duplicate request, dan lineup eligibility.

**Deliverable:** sport rules services, match operations, lineups, event records, result validation, audit.

**Exit criteria:** operator dapat menjalankan simulasi pertandingan pada masing-masing olahraga dengan hasil valid dan dapat ditelusuri.

### Phase 8 — Standings, Statistics & Bracket

**Tujuan:** menghasilkan data turunan yang konsisten dari hasil pertandingan final.

**Pekerjaan:**

- Standings calculation service sepak bola.
- Standings calculation service futsal.
- Standings calculation service volleyball.
- Tiebreaker configuration.
- Statistik tim dan pemain sesuai data yang tersedia.
- Bracket advancement single elimination.
- Rebuild/recalculate dari sumber hasil pertandingan.
- Correction workflow untuk final result.
- Penanganan bracket downstream yang sudah dimainkan.
- Audit adjustment poin manual jika regulasi mengizinkan.

**Testing wajib:**

- Menang/seri/kalah dan poin sepak bola/futsal.
- GD, GF, GA, dan tiebreaker.
- Poin volleyball 3-0/3-1 dan 3-2 sesuai konfigurasi.
- Rasio set/poin dan kondisi tie-break.
- Recalculation idempotent.
- Koreksi hasil mengubah klasemen dengan benar.
- Bracket memajukan pemenang yang benar.
- Koreksi pemenang menahan advancement yang sudah memiliki hasil lanjutan.

**Deliverable:** standings, statistics, bracket engine, correction and rebuild services.

**Exit criteria:** hasil perhitungan sama dengan hasil expected test cases yang telah disetujui; sumber data turunan dapat dibangun ulang.

### Phase 9 — Public Website & Publishing

**Tujuan:** menampilkan data kompetisi yang benar dan aman kepada pengunjung.

**Pekerjaan:**

- Homepage dan event listing.
- Event detail dan competition detail.
- Fixtures/results dan filter.
- Live matches dengan polling.
- Standings per grup/kompetisi.
- Team detail dan player detail sesuai kebijakan publikasi.
- Statistics dan bracket.
- SEO metadata, slug, sitemap/robots bila relevan.
- Cache query publik yang aman dan invalidation setelah perubahan.
- Responsive UI dan accessibility pass.

**Testing:** published vs draft visibility, direct URL, pagination/filter, mobile layout, data consistency, query performance dasar, dan privacy of player information.

**Deliverable:** website publik yang seluruh datanya terhubung dengan backend dan aturan publikasi.

**Exit criteria:** semua halaman publik MVP menampilkan data nyata dari database; draft/private data tidak bocor.

### Phase 10 — Real-time Enhancement & Operational Jobs

**Tujuan:** meningkatkan pengalaman live score tanpa menjadikan WebSocket sebagai sumber kebenaran.

**Baseline MVP:** polling yang efisien, query berindex, dan response cache yang terkontrol.

**Enhancement bila siap:**

- Redis queue untuk proses background.
- Queue worker container.
- Scheduler container.
- Laravel Reverb/Broadcasting.
- Broadcast setelah transaction commit.
- Reconnect dan fallback polling.
- Observability job gagal dan retry.

**Testing:** event broadcast hanya setelah commit, reconnect, duplicate event, fallback polling, queue retry, dan worker restart.

**Deliverable:** polling stabil; Reverb/Redis bila telah disetujui dan diuji.

**Exit criteria:** update publik konsisten terhadap MySQL dan fallback berfungsi saat WebSocket/queue tidak tersedia.

### Phase 11 — System QA, Security & Performance

**Tujuan:** memvalidasi seluruh acceptance criteria sebelum UAT.

**Pekerjaan:**

- Regression test end-to-end.
- Authorization test lintas event/kompetisi/pertandingan.
- Sport rules and standings test.
- Database integrity test.
- Upload and file access review.
- CSRF/XSS/injection/rate limiting/security configuration review.
- Query profiling dan index review.
- Responsive/browser testing.
- Error handling, logs, health check, and queue monitoring.
- Backup and restore rehearsal.
- Docker image scan/dependency review jika tooling tersedia.
- Review tidak ada secret di repository/image.

**Deliverable:** QA report, bug list, security checklist, performance baseline, backup/restore test evidence.

**Exit criteria:** tidak ada blocker/critical bug; seluruh AC wajib MVP lulus; backup dan restore terbukti berjalan.

### Phase 12 — Staging, UAT & Production Release

**Tujuan:** menerapkan aplikasi ke lingkungan produksi dengan prosedur rilis dan rollback terkontrol.

**Pekerjaan:**

1. Build image ter-version dari commit yang telah lulus CI.
2. Publish ke registry yang dipilih atau siapkan proses delivery image yang aman.
3. Siapkan staging dengan konfigurasi terpisah dari development.
4. Jalankan migrations secara terkendali.
5. Seed hanya master data yang diperlukan; jangan memasukkan demo data ke production tanpa persetujuan.
6. Jalankan smoke test dan UAT alur utama.
7. Siapkan domain, HTTPS, environment secrets, storage, database, dan backup.
8. Verifikasi health check, logs, worker/scheduler bila digunakan.
9. Buat database backup sebelum migration/perubahan berisiko.
10. Deploy image versioned.
11. Jalankan post-deployment smoke test.
12. Siapkan rollback aplikasi dan prosedur database recovery yang sesuai.

**Deliverable:** staging sign-off, UAT approval, deployment checklist, runbook, production release.

**Exit criteria:** aplikasi sehat, smoke test lulus, data persisten, HTTPS aktif, backup terjadwal, dan prosedur restore/rollback tersedia.

### Phase 13 — Post-launch Operations & Iteration

**Tujuan:** menjaga sistem tetap sehat dan menentukan peningkatan berdasarkan penggunaan nyata.

**Pekerjaan:**

- Pantau error rate, response time, queue, database, disk, container health.
- Tinjau audit log dan aktivitas koreksi hasil.
- Uji backup restore secara periodik.
- Triage bug dan permintaan perubahan.
- Prioritaskan fitur lanjutan berdasarkan data penggunaan dan feedback.
- Rilis patch melalui pipeline yang sama; jangan hotfix production tanpa pencatatan.

**Kandidat fase berikutnya:** akun pengelola tim/edit mandiri, verifikasi dokumen kompleks, notifikasi, ekspor laporan selain PDF DSP, multi-language, double elimination lanjutan, operator assignment lebih kaya, dan Reverb bila belum dilakukan.

## 6. Prioritas Backlog

Gunakan klasifikasi berikut:

- **P0 — Must-have:** diperlukan untuk menjalankan MVP secara benar dan aman.
- **P1 — Should-have:** penting untuk kualitas rilis, tetapi dapat mengikuti core flow jika scope harus dijaga.
- **P2 — Later:** peningkatan setelah MVP stabil.

| Area | Prioritas | Catatan |
|---|---|---|
| Docker dev environment + MySQL | P0 | Fondasi lingkungan reproducible. |
| Laravel skeleton + CI + test runner | P0 | Pipeline sejak awal. |
| Authentication dan backend authorization | P0 | Security gate seluruh aplikasi. |
| Event dan competition management | P0 | Inti multi-event/multi-competition. |
| Global team/player + registration/roster | P0 | Keputusan model data utama. |
| Groups/stages, venue, schedule | P0 | Menyiapkan fixture kompetisi. |
| Football/futsal/volleyball score validation | P0 | Masing-masing punya aturan terpisah. |
| DSP inti/cadangan, PDF DSP dan audit | P0 | Phase 6A sebelum match operations. |
| Standings + single elimination | P0 | Keluaran inti kompetisi. |
| Public pages dan polling live score | P0 | Akses publik utama. |
| Staging, backup/restore, health checks | P0 | Release readiness. |
| Redis queue dan Laravel Reverb | P1 | Aktifkan setelah kebutuhan jelas. Polling tetap fallback. |
| Statistik pemain lanjutan | P1/P2 | Bergantung kelengkapan input pertandingan. |
| Notifikasi WhatsApp/email | P2 | Bukan blocker MVP. |
| Form tanpa akun dan review approval/rejection | P0 | Phase 5; kontak privat, roster awal, validasi dan rate limit. |
| Akun tim/edit mandiri dan document verification kompleks | P2 | Scope lanjutan. |
| Double elimination penuh | P2 | Sesuai keputusan produk. |
| Mobile native dan streaming | P2 | Di luar MVP. |

## 7. Milestone dan Release Gate

| Milestone | Hasil yang dapat didemokan | Release gate |
|---|---|---|
| M0 — Foundation | Docker berjalan, Laravel skeleton, CI, layout awal. | Build/test dasar lulus. |
| M1 — Secure Admin | Login, roles, assignments, scoped dashboard. | Authorization test lulus. |
| M2 — Event Core | Multi-event, sport master, competition. | Event isolation dan lifecycle test lulus. |
| M3 — Participants | Global teams/players, form publik, approval/rejection, roster. | Pending terpisah, privasi, deduplikasi, rate limit dan scope lulus. |
| M4 — Competition Setup | Groups, stages, venues, schedules, operator assignments. | Schedule and participant validation lulus. |
| M4A — DSP Ready | DSP inti/cadangan dan PDF tersimpan. | Eligibility, scope unduhan, snapshot dan privasi PDF lulus sebelum M5. |
| M5 — Match Operations | Match console, lineup, score, sport rules. | Unit/feature tests tiap cabang lulus. |
| M6 — Competition Results | Standings, stats, bracket, correction. | Rebuild dan correction tests lulus. |
| M7 — Public Launch Candidate | Semua halaman publik dan polling. | Draft privacy, responsive, and end-to-end tests lulus. |
| M8 — Production Candidate | Staging/UAT, backup/restore, security, deployment. | AC MVP lulus dan sign-off. |

## 8. Strategi Branch dan Code Review

Contoh alur Git (sesuaikan dengan ukuran tim):

```text
main                  -> kode siap production
 develop              -> integrasi fitur (opsional untuk tim kecil)
 feature/<module>      -> pekerjaan fitur
 fix/<issue>           -> perbaikan bug
 hotfix/<issue>        -> perbaikan production mendesak
```

Aturan minimum:

- Jangan commit `.env`, secret, dump production, atau file credential.
- Setiap fitur punya issue/task dan acceptance criteria.
- Pull request harus menjelaskan perubahan, migration, test yang dijalankan, dan risiko.
- Perubahan permission, ruleset, schema, skor, atau koreksi hasil wajib mendapat review lebih teliti.
- Merge hanya jika CI wajib lulus.
- Migration yang destructive harus ditandai, direview, dan memiliki rencana backup/rollback.

## 9. Docker dan CI/CD Delivery Plan

### 9.1 Development

- `docker compose up -d --build` untuk menjalankan environment.
- Source code dapat di-mount untuk development, sedangkan dependency runtime tetap terkontrol di container.
- MySQL menggunakan persistent volume.
- File upload memakai volume/object storage sesuai konfigurasi.
- Redis/Reverb/worker/scheduler ditambahkan sesuai fase.

### 9.2 CI Pipeline

Pipeline minimum:

1. Checkout source.
2. Install dependencies dengan lockfile.
3. Validasi format/lint bila tersedia.
4. Build Docker image.
5. Jalankan migration pada database test sementara.
6. Jalankan Unit Test dan Feature Test.
7. Jalankan static analysis bila disepakati.
8. Verifikasi tidak ada secret yang ikut ter-build.
9. Simpan artifact/build metadata.
10. Hentikan pipeline jika test wajib gagal.

### 9.3 CD Pipeline

- Deploy ke staging hanya dari branch/commit yang ditentukan.
- Jalankan migration dengan prosedur terkontrol.
- Jalankan health check dan smoke test.
- Minta UAT/sign-off sebelum release production sesuai kebijakan.
- Production memakai image versioned yang sama dengan image yang telah diuji.
- Jangan membangun ulang image yang berbeda pada saat deploy production.
- Sediakan rollback aplikasi dan database recovery plan yang realistis.

## 10. Data Migration dan Release Safety

- Migration diuji pada database kosong dan database berisi data uji representatif.
- Perubahan schema mengutamakan kompatibilitas saat deployment bertahap.
- Hindari rename/drop kolom secara langsung bila aplikasi versi sebelumnya masih berjalan; pertimbangkan pola expand/contract.
- Backup database sebelum migration berisiko.
- Backup bukan pengganti uji restore.
- Seeder production hanya untuk data master yang diperlukan dan harus idempotent.
- Demo fixtures tidak boleh tercampur dengan data production.

## 11. Quality Gates per Modul

| Area | Gate wajib |
|---|---|
| Identity/Authorization | Feature tests per role, assignment, revoked access, direct URL. |
| Event/Competition | Lifecycle, publication status, unique slug, cross-event isolation. |
| Teams/Players/Roster | Global identity reuse, duplicate registration, roster eligibility. |
| Registration | Form tanpa akun, validasi, CSRF, rate limit, deduplikasi, review atomik, audit, kontak privat. |
| DSP/PDF | Eligibility, inti/cadangan, snapshot, scope simpan/unduh, isi PDF dan tanpa kontak privat. |
| Schedule | Timezone, venue conflict, team conflict, status restrictions. |
| Match Operations | State transition, idempotency, transaction, audit. |
| Sport Rules | Unit tests per cabang dan regulasi yang dikonfigurasi. |
| Standings | Expected scenarios, tiebreaker, rebuild idempotency. |
| Bracket | Advancement, empty slot, corrected result impact. |
| Public Website | Published-only visibility, responsive, privacy, no fake live data. |
| Docker/DevOps | Reproducible build, volumes, secrets, health checks, backup/restore. |

## 12. Risiko Delivery dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Terlalu banyak fitur sebelum core flow selesai | MVP terlambat dan tidak stabil. | Kunci P0; pindahkan fitur P2 ke backlog lanjutan. |
| Aturan olahraga belum final | Perhitungan skor/klasemen harus dirombak. | Review regulasi dan test case sebelum sport engine dikunci. |
| Permission baru dipasang belakangan | Kebocoran data lintas event. | Bangun authorization sebelum modul event/competition. |
| Schema diubah tanpa sinkron dokumen | Migration saling bertentangan. | Jadikan ERD/dictionary baseline; semua perubahan dicatat. |
| Live update terlalu dini | Kompleksitas infra meningkat. | Polling dahulu; Reverb setelah kebutuhan MVP terbukti. |
| Docker dianggap jaminan bebas bug | Testing dan observability diabaikan. | CI, staging, QA, backup, dan monitoring tetap wajib. |
| Resource server terbatas | Build/runtime lambat atau OOM. | Ukur resource aktual; batasi worker/concurrency; optimasi image. |
| Data production tidak punya backup teruji | Kehilangan data. | Backup terjadwal, retensi, monitoring, dan restore drill. |
| Deployment mengubah schema secara tidak aman | Downtime/data corruption. | Migration review, backup, expand/contract, rollback plan. |

## 13. Dokumen dan Artefak Repository yang Disarankan

```text
docs/
├── product/
│   └── BANANUSPORTEVENT_PRD_v1.1.md
├── architecture/
│   └── BANANUSPORTEVENT_SYSTEM_ARCHITECTURE_v1.0.md
├── database/
│   ├── BANANUSPORTEVENT_DATABASE_ERD_v1.0.md
│   └── BANANUSPORTEVENT_DATABASE_DICTIONARY_v1.0.md
├── design/
│   └── BANANUSPORTEVENT_DESAIN_v1.0.md
├── security/
│   └── BANANUSPORTEVENT_ROLE_PERMISSION_MATRIX_v1.0.md
└── planning/
    ├── BANANUSPORTEVENT_USER_FLOW_v1.0.md
    └── BANANUSPORTEVENT_DEVELOPMENT_ROADMAP_v1.0.md
```

Nama file pada repository dapat dipendekkan (`PRD.md`, `ARCHITECTURE.md`, dan seterusnya) bila tim menyetujui; isi dan nomor versi tetap dicatat. Jangan simpan dua dokumen yang dianggap authoritative dengan isi berbeda.

## 14. Definition of Done untuk MVP

MVP dinyatakan siap rilis setelah seluruh kondisi berikut dipenuhi:

- [ ] Super Admin dapat mengelola setidaknya dua event aktif/berjalan pada satu platform.
- [ ] Satu event dapat memuat beberapa kompetisi dan cabang olahraga ditetapkan per kompetisi.
- [ ] Event Admin hanya dapat mengelola event assignment aktif.
- [ ] Match Operator hanya dapat mengoperasikan pertandingan yang ditugaskan.
- [ ] Master tim dan pemain digunakan lintas kompetisi tanpa duplikasi identitas.
- [ ] Form publik tanpa akun menerima tim, kontak privat dan roster awal; validasi, rate limit, CSRF, deduplikasi serta pending berjalan.
- [ ] Admin sesuai scope dapat approve/reject dengan audit; hanya approved menjadi peserta resmi, tanpa merge identitas otomatis.
- [ ] Roster terisolasi per kompetisi dan DSP inti/cadangan terisolasi per pertandingan.
- [ ] PDF DSP memuat identitas pertandingan, nama, nomor punggung, posisi; hanya pengguna berwenang dapat mengunduh dan tidak ada kontak privat.
- [ ] Grup, stage, venue, jadwal, dan single elimination berjalan sesuai scope MVP.
- [ ] Sepak bola, futsal, dan volleyball memiliki validasi hasil/score rules masing-masing.
- [ ] Klasemen dapat dibangun ulang dan hasilnya konsisten.
- [ ] Koreksi hasil final memiliki audit dan penanganan dampak bracket.
- [ ] Website publik hanya menampilkan informasi yang dipublikasikan.
- [ ] Live score publik diperbarui melalui polling atau WebSocket yang telah diuji.
- [ ] Automated tests wajib lulus pada CI.
- [ ] Docker image dapat dibangun dengan reproducible dan tidak menyertakan secrets.
- [ ] Staging/UAT selesai dan smoke test lulus.
- [ ] Production memiliki HTTPS, health checks, logs, persistent storage, backup, serta prosedur restore/rollback.
- [ ] Dokumentasi deployment dan pemeliharaan tersedia.

## 15. Keputusan yang Harus Dikunci Sebelum Coding

| ID | Keputusan | Rekomendasi awal | Dampak bila ditunda |
|---|---|---|---|
| DR-01 | Versi Laravel/PHP | Diputuskan 27 November 2026: Laravel 13.x + PHP 8.3.x; patch stabil terbaru, composer.lock, dan verifikasi package wajib. | Runtime PHP lokal 8.3.6 digunakan tanpa upgrade; kompatibilitas package dan ekstensi diperiksa sebelum bootstrap. |
| DR-02 | Format MVP | Group stage/round robin dasar + single elimination. | Fixture/bracket design belum final. |
| DR-03 | Aturan volleyball | Konfigurasi default best-of-five dan aturan set dapat diubah per kompetisi. | Validasi skor dan klasemen tidak dapat diuji penuh. |
| DR-04 | Aturan futsal | Definisikan durasi, foul, dan event yang dicatat sesuai penyelenggara. | Match console dan statistik tidak final. |
| DR-05 | Lineup | Tentukan apakah wajib sebelum match start dan aturan jumlah pemain. | Pre-match validation belum dapat dikunci. |
| DR-06 | Roster deadline | Tentukan apakah perubahan roster dibatasi sebelum/tengah kompetisi. | Eligibility dan status roster belum lengkap. |
| DR-07 | Approval peserta | Form tanpa akun dan approval/rejection admin wajib MVP; kunci periode, validasi, duplikasi dan verifikasi kontak. | Phase 5 harus selesai sebelum peserta dipakai pada jadwal/DSP. |
| DR-08 | Realtime | Polling sebagai baseline; Reverb enhancement. | Hindari setup WebSocket terlalu awal. |
| DR-09 | Production infrastructure | Tentukan provider VPS/hosting, domain, storage, dan backup target saat deployment planning. | CD dan runbook belum bisa final. |
| DR-10 | CI/CD provider | Pilih GitHub Actions atau layanan pipeline lain setelah repository ditetapkan. | Workflow file belum dapat ditulis final. |

## 16. Langkah Berikutnya — Phase 2

Setelah dokumen perencanaan disetujui, mulai Phase 2 dengan urutan:

1. Periksa repository dan kondisi environment yang akan digunakan.
2. Tetapkan versi PHP/Laravel/Node yang kompatibel dan pin dependency.
3. Buat struktur repository dan branch strategy.
4. Buat Dockerfile, Compose, Nginx, PHP-FPM, MySQL, dan volume.
5. Buat `.env.example` dan dokumentasi Docker.
6. Bootstrap Laravel.
7. Jalankan aplikasi dan test pertama dari dalam container.
8. Tambahkan CI baseline.
9. Simpan bukti command dan hasil test pada README/development log.

**Penting:** jangan membuat semua migration sebelum ERD dan dictionary direview. Jangan melakukan perintah yang menghapus database, volume, atau file user tanpa persetujuan eksplisit.

## 17. Riwayat Versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 21 November 2026 | Roadmap baseline untuk implementasi MVP BANANUSPORTEVENT. |

| 1.0 (revisi scope) | 27 November 2026 | Registrasi publik tanpa akun, review admin, DSP dan PDF menjadi P0; Phase 6A sebelum match operations. |

> **Keputusan environment — 27 November 2026:** development awal memakai PHP lokal 8.3.6 tanpa upgrade dan tanpa Docker. Laravel 13.x mensyaratkan PHP minimal 8.3. Validasi ekstensi dan dependency wajib; jangan gunakan `--ignore-platform-reqs`. Docker ditunda, bukan prasyarat development lokal. Milestone container/CI berbasis Docker tetap belum selesai sampai diverifikasi.
