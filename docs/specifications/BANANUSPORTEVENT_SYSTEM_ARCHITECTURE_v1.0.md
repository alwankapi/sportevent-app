# BANANUSPORTEVENT — System Architecture

**Dokumen:** System Architecture Document (SAD)  
**Produk:** BANANUSPORTEVENT — Sports Event Management Platform  
**Versi:** 1.0  
**Tanggal:** 20 November 2026  
**Status:** Draft untuk review  
**Acuan:** `BANANUSPORTEVENT_PRD_v1.1.md`

> Dokumen ini menerjemahkan kebutuhan produk pada PRD v1.1 menjadi rancangan arsitektur aplikasi, batas modul, alur data, deployment Docker, serta keputusan teknis awal. Dokumen ini belum menggantikan ERD dan Database Dictionary.

---

## 1. Ringkasan Arsitektur

BANANUSPORTEVENT dibangun sebagai **modular monolith** berbasis Laravel. Satu aplikasi backend menangani website publik, dashboard administratif, proses kompetisi, pencatatan pertandingan, dan publikasi data. Modul dipisahkan berdasarkan tanggung jawab domain agar mudah dikembangkan dan diuji, tetapi tetap dideploy sebagai satu aplikasi pada MVP.

Arsitektur awal menggunakan:

- **Backend:** Laravel 13.x dan PHP 8.3.x (baseline disetujui 27 November 2026). Gunakan patch stabil terbaru pada cabang ini; commit `composer.lock` dan verifikasi kompatibilitas package serta ekstensi PHP sebelum bootstrap. Runtime development memakai PHP lokal 8.3.6 tanpa upgrade; target CI dan production harus kompatibel dengan PHP 8.3.x.
- **Database:** MySQL sebagai sumber data utama.
- **UI:** Blade, Tailwind CSS, Livewire, dan Alpine.js seperlunya.
- **Web server/runtime:** Nginx dan PHP-FPM.
- **Containerization:** Docker dan Docker Compose.
- **Background jobs/cache:** Redis dan Laravel Queue apabila dibutuhkan.
- **Live update:** polling sebagai baseline; Laravel Broadcasting dan Reverb sebagai opsi peningkatan.
- **Quality:** PHPUnit atau Pest, static analysis/lint sesuai kebutuhan, CI pipeline, staging, dan health checks.

### 1.1 Keputusan arsitektur utama

| Area | Keputusan awal | Alasan |
|---|---|---|
| Gaya arsitektur | Modular monolith | Lebih sederhana untuk MVP, transaksi domain tetap berada dalam satu aplikasi, dan batas modul tetap jelas. |
| Model platform | Satu platform terpusat, multi-event | Data global seperti tim dan pemain dapat dipakai lintas kompetisi; akses data dibatasi melalui penugasan event/pertandingan. |
| Isolasi akses | Role + event assignment + match assignment | Event Admin dan Operator hanya boleh mengakses ruang kerja yang ditugaskan. |
| Domain olahraga | Sport-specific strategy/services | Aturan sepak bola, futsal, dan volleyball tidak dicampur dalam satu kalkulator generik. |
| Sumber kebenaran | MySQL | Hasil pertandingan dan konfigurasi tersimpan di database; cache dapat dibangun ulang. |
| Pembaruan publik | Polling dahulu, WebSocket kemudian | MVP tetap dapat berjalan tanpa infrastruktur real-time tambahan. |
| Deployment | Docker Compose pada development; image ter-version untuk deployment | Lingkungan lebih konsisten dan mudah direproduksi. |
| File media | Persistent volume atau object storage | File harus tetap tersedia saat container diganti. |

### 1.2 Batasan arsitektur MVP

- Tidak menggunakan microservices pada MVP.
- Tidak menggunakan Kubernetes, service mesh, atau distributed event bus pada MVP.
- Tidak membuat database terpisah untuk setiap event.
- Tidak membuat skema tenant/workspace organisasi yang terisolasi penuh kecuali kebutuhan bisnis kemudian berubah.
- Tidak menjadikan cache atau WebSocket sebagai sumber kebenaran data pertandingan.

---

## 2. Konteks Sistem

### 2.1 Aktor dan interaksi

| Aktor | Akses utama | Batas akses |
|---|---|---|
| Super Admin | Seluruh event, master data, user, konfigurasi, dan audit | Tetap mengikuti validasi domain dan pencatatan audit. |
| Event Admin | Event, kompetisi, peserta, roster, jadwal, venue, serta operator yang ditugaskan | Hanya event yang ditugaskan kepadanya dan permission yang diberikan. |
| Match Operator / Scorekeeper | Pertandingan dan input kejadian/skor | Hanya pertandingan yang ditugaskan dan tindakan yang diizinkan. |
| Public Visitor | Event yang dipublikasikan, jadwal, hasil, klasemen, tim, pemain, bracket | Baca data terbit dan kirim pengajuan tim tanpa akun; tidak dapat membaca pengajuan atau mengedit data internal. |
| Platform/Technical Administrator | Operasional server, deployment, backup, monitoring | Tidak otomatis mendapatkan akses data bisnis melalui UI aplikasi. |

### 2.2 System context diagram

```mermaid
flowchart LR
    SA[Super Admin] --> APP[BANANUSPORTEVENT]
    EA[Event Admin] --> APP
    OP[Match Operator] --> APP
    PV[Public Visitor] --> PUB[Public Website]
    PUB --> APP
    APP --> DB[(MySQL)]
    APP --> FS[(Persistent Media Storage)]
    APP -. optional .-> REDIS[(Redis)]
    APP -. optional .-> RT[Laravel Reverb]
    RT -. score/status updates .-> PUB
```

### 2.3 Model platform dan isolasi data

BANANUSPORTEVENT merupakan satu instalasi platform dengan banyak event. Data master tertentu bersifat global, sedangkan data operasional dibatasi pada event, kompetisi, atau pertandingan.

- Identitas **team** dan **player** disimpan satu kali secara global.
- Tim ikut serta melalui pendaftaran pada kompetisi tertentu.
- Roster pemain terkait dengan pendaftaran tim pada kompetisi tertentu.
- Lineup menyimpan pemain yang dipilih untuk satu pertandingan.
- Jadwal, hasil, klasemen, dan bracket selalu berada dalam konteks kompetisi.
- Event Admin mendapat akses melalui penugasan event.
- Operator mendapat akses melalui penugasan pertandingan.

Pemisahan ini merupakan **logical access boundary**, bukan isolasi database per pelanggan. Query administratif harus menerapkan authorization dan scope yang tepat pada setiap request.

---

## 3. Arsitektur Logis

### 3.1 Layer aplikasi

```mermaid
flowchart TB
    subgraph Presentation[Presentation Layer]
      PUBLIC[Public Routes / Controllers / Blade]
      ADMIN[Admin Routes / Livewire Components]
      API[Internal/Ajax Endpoints]
    end
    subgraph Application[Application Layer]
      ACTIONS[Use Cases / Actions]
      DTO[DTOs / Input Models]
      AUTH[Policies / Authorization]
      EVENTS[Application Events / Listeners]
    end
    subgraph Domain[Domain Layer]
      EVENTS_DOMAIN[Event & Competition]
      PARTICIPANTS[Teams, Players & Rosters]
      MATCHES[Match Operations]
      SPORT_ENGINE[Sport Rules & Calculators]
      STANDINGS[Standings & Brackets]
    end
    subgraph Infrastructure[Infrastructure Layer]
      ELOQUENT[Eloquent Persistence]
      CACHE[Cache / Queue]
      BROADCAST[Broadcasting]
      STORAGE[File Storage]
    end
    PUBLIC --> ACTIONS
    ADMIN --> ACTIONS
    API --> ACTIONS
    ACTIONS --> AUTH
    ACTIONS --> EVENTS_DOMAIN
    ACTIONS --> PARTICIPANTS
    ACTIONS --> MATCHES
    MATCHES --> SPORT_ENGINE
    MATCHES --> STANDINGS
    EVENTS_DOMAIN --> ELOQUENT
    PARTICIPANTS --> ELOQUENT
    MATCHES --> ELOQUENT
    STANDINGS --> ELOQUENT
    EVENTS --> CACHE
    EVENTS --> BROADCAST
    ACTIONS --> STORAGE
```

### 3.2 Tanggung jawab setiap layer

**Presentation Layer**
- Menangani HTTP request, route, controller, Blade, dan Livewire.
- Menampilkan data serta mengumpulkan input pengguna.
- Tidak menjadi tempat aturan klasemen, validasi hasil domain, atau kalkulasi olahraga.

**Application Layer**
- Menjalankan use case seperti `RegisterTeamToCompetition`, `SubmitCompetitionRoster`, `ScheduleMatch`, `UpdateMatchScore`, `FinalizeMatch`, dan `RebuildStandings`.
- Mengatur transaksi dan urutan pemanggilan domain service.
- Memanggil authorization sebelum mengubah data.
- Menerbitkan application event setelah perubahan berhasil disimpan.

**Domain Layer**
- Menyimpan aturan bisnis inti.
- Memvalidasi status kompetisi/pertandingan.
- Menentukan aturan skor, pemenang, klasemen, tiebreaker, dan advancement.
- Tidak bergantung pada komponen UI.

**Infrastructure Layer**
- Mengimplementasikan persistence melalui Eloquent dan MySQL.
- Menangani cache, queue, broadcasting, file storage, dan integrasi framework.
- Bukan sumber aturan bisnis utama.

### 3.3 Prinsip dependency

- Presentation memanggil Application; Presentation tidak mengakses kalkulator domain secara langsung.
- Application mengorkestrasi Domain dan Infrastructure.
- Domain tidak mengimpor Controller, Livewire, Blade, Redis, atau detail deployment.
- Persistence dapat menggunakan Eloquent, tetapi aturan kompetisi sebaiknya tidak tertanam dalam callback model yang sulit dilacak.
- Setiap perubahan skor final dan kalkulasi turunannya harus dikelola melalui use case yang eksplisit.

---

## 4. Batas Modul dan Tanggung Jawab

| Modul | Tanggung jawab | Data/kapabilitas utama |
|---|---|---|
| Identity & Access | Login, logout, role, permission, event assignment, match assignment | User, role, permission, assignment, policy |
| Platform Configuration | Konfigurasi global, master cabang olahraga, preferensi platform | Sports, global settings |
| Event Management | Siklus hidup dan informasi event | Event, event settings, event status |
| Competition Management | Kompetisi dan aturan kompetisi | Competition, competition settings, stages, format |
| Participant Management | Identitas tim/pemain dan keikutsertaan | Teams, players, team competition registration, roster |
| Competition Structure | Grup, stage, bracket, jalur lolos | Groups, group membership, stages, bracket nodes/slots |
| Venue & Scheduling | Venue, ketersediaan, fixture, konflik jadwal | Venues, matches, officials, scheduling rules |
| Match Operations | Operasional pertandingan dan pencatatan hasil | Match status, score, match events, set scores, lineups |
| Sport Rules Engine | Validasi dan aturan spesifik olahraga | Football, futsal, volleyball rule strategies |
| Standings & Statistics | Klasemen, statistik tim/pemain, rebuild | Standings projections, stat calculations |
| Public Publishing | Query data publik dan status publikasi | Public event/competition/match views |
| Notification & Realtime | Pengiriman event, broadcast, notifikasi | Queue jobs, broadcast events; sebagian opsional |
| Audit & Reporting | Audit perubahan dan laporan | Activity logs, reports |
| Infrastructure/Operations | Docker, CI/CD, logs, health, backup | Docker images, Compose, operational scripts |

### 4.1 Aturan antar-modul

1. Modul tidak boleh mengubah tabel modul lain secara langsung melalui query acak dari controller.
2. Perubahan lintas modul harus menggunakan application action/service yang jelas.
3. Keterkaitan lintas modul harus didokumentasikan, khususnya ketika menyelesaikan pertandingan mengubah klasemen dan bracket.
4. Hindari circular dependency. Contoh: Match Operations dapat meminta Standings & Statistics menghitung ulang; Standings tidak boleh memanggil UI Match Operations.
5. Modul yang belum diperlukan tidak perlu dibuat sebagai package atau service terpisah.

---

## 5. Arsitektur Domain Olahraga

### 5.1 Prinsip

Satu platform mendukung banyak olahraga, tetapi aturan pertandingan dan klasemen dipisahkan per olahraga. Modul bersama mengelola lifecycle pertandingan, sedangkan strategi olahraga menangani detail aturan.

### 5.2 Kontrak layanan domain

Kontrak berikut merupakan rancangan konseptual; nama class dan method final dapat disesuaikan ketika implementasi:

- `MatchRules`: memvalidasi input skor dan perubahan status pertandingan.
- `MatchResultResolver`: menentukan hasil/pemenang dari skor dan konfigurasi kompetisi.
- `StandingsCalculator`: menghitung baris klasemen dari daftar hasil pertandingan yang valid.
- `PlayerStatisticsCalculator`: mengagregasi statistik pemain bila fitur tersebut masuk cakupan kompetisi.
- `CompetitionFormatStrategy`: menangani aturan fase grup, round robin, atau knockout yang didukung.

Setiap strategi dipilih berdasarkan `sport.code` dan format kompetisi, bukan berdasarkan nama olahraga yang ditulis berulang dalam controller.

### 5.3 Implementasi strategi olahraga

| Strategi | Sepak Bola | Futsal | Volleyball |
|---|---|---|---|
| Validasi skor | Skor gol integer non-negatif; aturan pertandingan terkait | Skor gol integer non-negatif; regulasi futsal terkait | Skor disimpan per set; validasi target dan selisih poin |
| Hasil | Menang/seri/kalah | Menang/seri/kalah | Menang berdasarkan jumlah set |
| Klasemen | P, W, D, L, GF, GA, GD, Pts | P, W, D, L, GF, GA, GD, Pts | P, W, L, Sets For/Against, ratio, Points For/Against, competition points |
| Match events | Gol, own goal, assist, kartu, pergantian | Gol, own goal, assist, kartu, foul, timeout bila digunakan | Peristiwa/rotasi/statistik jika disepakati |
| Tie-break | Konfigurasi kompetisi | Konfigurasi kompetisi | Poin kompetisi, set ratio, point ratio, aturan tambahan |

### 5.4 Volleyball: model skor per set

- Satu pertandingan volleyball memiliki satu atau beberapa record skor set.
- Set memiliki urutan, skor tim A, skor tim B, status set, dan penanda set penentuan jika diperlukan.
- Set reguler dan set penentuan memakai konfigurasi kompetisi yang tervalidasi.
- Pemenang pertandingan ditentukan berdasarkan jumlah set yang dimenangkan sesuai format best-of.
- Tidak boleh menghitung skor set sebagai skor gol sepak bola/futsal.
- Kalkulasi klasemen mengambil set dan poin dari hasil final yang sah.

### 5.5 Konfigurasi aturan

- Aturan default disediakan sebagai template, bukan nilai yang tidak dapat diubah.
- Konfigurasi harus divalidasi pada saat disimpan dan sebelum kompetisi dimulai.
- Perubahan aturan setelah pertandingan berjalan harus dibatasi, memerlukan izin, serta menghasilkan audit log.
- Versi konfigurasi atau snapshot aturan yang digunakan untuk pertandingan/kompetisi perlu dipertimbangkan agar perubahan regulasi di kemudian hari tidak mengubah interpretasi hasil historis tanpa sengaja.
- Skema final konfigurasi ditetapkan pada tahap ERD dan Data Dictionary.

---

## 6. Model Data Konseptual dan Boundary

Dokumen ini hanya menetapkan boundary dan relasi konseptual. Tipe data, kolom final, constraint, index, dan kardinalitas terperinci akan ditetapkan pada `DATABASE_ERD.md` dan `DATABASE_DICTIONARY.md`.

### 6.1 Relasi domain utama

```mermaid
erDiagram
    EVENTS ||--o{ COMPETITIONS : contains
    SPORTS ||--o{ COMPETITIONS : classifies
    COMPETITIONS ||--o{ TEAM_COMPETITIONS : registers
    TEAMS ||--o{ TEAM_COMPETITIONS : participates
    TEAM_COMPETITIONS ||--o{ COMPETITION_ROSTERS : owns
    PLAYERS ||--o{ COMPETITION_ROSTERS : registered
    COMPETITIONS ||--o{ GROUPS : organizes
    GROUPS ||--o{ GROUP_TEAMS : contains
    TEAM_COMPETITIONS ||--o{ GROUP_TEAMS : assigned
    COMPETITIONS ||--o{ MATCHES : schedules
    VENUES ||--o{ MATCHES : hosts
    MATCHES ||--o{ MATCH_EVENTS : records
    MATCHES ||--o{ MATCH_PERIOD_SCORES : contains
    MATCHES ||--o{ MATCH_LINEUPS : selects
    MATCH_LINEUPS ||--o{ MATCH_LINEUP_PLAYERS : includes
    COMPETITION_ROSTERS ||--o{ MATCH_LINEUP_PLAYERS : selected
```

### 6.2 Tim global, pemain global, roster kompetisi

Model ini wajib dipertahankan:

1. `teams` menyimpan identitas tim global.
2. `players` menyimpan identitas pemain global.
3. `team_competitions` menyimpan keikutsertaan tim pada sebuah kompetisi.
4. `competition_rosters` menghubungkan pemain dengan pendaftaran tim pada kompetisi tersebut.
5. `match_lineups` menyimpan header DSP per tim-pertandingan; `match_lineup_players` menyimpan pemain inti/cadangan yang dipilih dari roster beserta nama, nomor punggung, dan posisi historis.

Contoh konsekuensi:
- Tim yang sama dapat mengikuti beberapa kompetisi tanpa membuat identitas tim duplikat.
- Satu pemain dapat memiliki nomor punggung/posisi berbeda pada kompetisi berbeda.
- Perubahan roster Kompetisi A tidak otomatis mengubah roster Kompetisi B.
- Lineup pertandingan menyimpan siapa yang benar-benar dipilih pada pertandingan itu, bukan sekadar daftar roster.
- Aturan larangan pendaftaran aktif ganda pemain dalam kompetisi yang sama harus ditegakkan di application/domain layer dan didukung constraint database yang sesuai.

### 6.2.1 Pengajuan tim publik dan approval

- Form tanpa akun merupakan satu-satunya write endpoint anonim: menerima nama tim, nama penanggung jawab, nomor kontak, dan roster awal (nama, nomor punggung, posisi).
- Simpan pengajuan pending beserta pemainnya terpisah dari master `teams`, `players`, dan peserta resmi. Tidak ada akun tim, akses status publik, atau edit mandiri pada MVP.
- Validasi server memeriksa kompetisi terbit dengan pendaftaran terbuka, panjang/nilai input, jumlah pemain sesuai regulasi, nomor punggung, dan format kontak. Terapkan CSRF, batas laju, batas ukuran request, serta idempotency submit; jangan mencatat kontak mentah ke log akses.
- Admin sesuai event assignment memverifikasi kontak, memeriksa identitas/duplikasi secara manual, lalu menyetujui atau menolak dengan alasan. Nama/kontak bukan identitas tepercaya untuk merge otomatis.
- Approval menggunakan transaksi dan row lock pengajuan: cek masih pending, validasi ulang kapasitas/eligibility, buat atau tautkan master serta peserta dan roster, simpan hasil approval dan audit secara atomik. Retry tidak boleh menggandakan peserta; kegagalan rollback seluruh perubahan.
- Kontak hanya untuk admin review, tidak masuk DTO publik, cache publik, PDF DSP, atau akses operator. Kebijakan retensi dan consent harus ditetapkan sebelum peluncuran.

### 6.2.2 DSP dan PDF operasional

- DSP per tim-pertandingan memilih pemain dari roster kompetisi, membagi inti/cadangan, dan mencegah pemain ganda. Simpan nama, nomor punggung, serta posisi sebagai snapshot agar perubahan master tidak mengubah cetakan historis diam-diam.
- Pengelolaan dan ekspor memeriksa permission serta assignment aktif di backend. Operator hanya mengakses pertandingan yang ditugaskan; pengelolaan DSP tidak memberikan izin mengubah roster atau review pengajuan.
- PDF dibuat dari DSP tersimpan, bukan payload browser; tampilkan event/kompetisi, pertandingan, tim, jadwal/venue tersedia, inti/cadangan, waktu pembaruan DSP dan waktu cetak. Escape input dan larang renderer mengambil URL/file arbitrer dari input pengguna.
- Respons PDF privat (`Cache-Control: private, no-store`), tidak disimpan di public storage. Generate sinkron untuk dokumen kecil; queue hanya bila pengukuran membuktikan perlu. Tidak memerlukan tabel ekspor baru pada MVP.
- Perubahan DSP diaudit dan pembaruan bersamaan ditolak bila versi data sudah berubah. PDF membaca satu snapshot konsisten agar header dan daftar pemain tidak berbeda versi.

### 6.3 Data turunan

Klasemen dan statistik merupakan data turunan dari pertandingan final yang valid. Implementasi boleh menyimpan hasil kalkulasi untuk performa, tetapi harus menyediakan mekanisme rebuild dari sumber data utama.

Sumber data utama yang harus dipertahankan:
- Match record dan status.
- Skor/score per set.
- Match events yang telah dikonfirmasi.
- Konfigurasi aturan kompetisi yang berlaku.
- Koreksi hasil yang diaudit.

### 6.4 Integritas lintas event dan kompetisi

- Setiap pertandingan harus merujuk dua pendaftaran tim yang berada pada kompetisi yang sama.
- Anggota grup harus berasal dari pendaftaran tim pada kompetisi yang sama.
- Roster harus terkait pada pendaftaran tim yang benar.
- DSP wajib memilih pemain eligible dari roster tim yang bertanding; pengecualian regulasi harus diselesaikan melalui roster yang sah, bukan memasukkan pemain di luar roster ke DSP.
- Venue dan jadwal harus divalidasi untuk mencegah konflik.
- Semua relasi dan unique constraints final dirancang pada ERD.

---

## 7. Alur Use Case Utama

### 7.1 Pembuatan dan penyiapan kompetisi

```mermaid
flowchart TD
    A[Super Admin membuat Event] --> B[Menetapkan Event Admin]
    B --> C[Event Admin membuat Competition]
    C --> D[Memilih Sport dan Format]
    D --> E[Mengatur Rules dan Tie-break]
    E --> F[Memilih atau membuat Global Team]
    F --> G[Mendaftarkan Team ke Competition]
    G --> H[Mendaftarkan Pemain ke Competition Roster]
    H --> I[Membuat Group dan Stage]
    I --> J[Membuat Venue dan Fixture]
    J --> K[Memublikasikan Event/Competition]
```

### 7.2 Input dan penyelesaian pertandingan

```mermaid
sequenceDiagram
    actor OP as Match Operator
    participant UI as Admin UI
    participant APP as Application Use Case
    participant DB as MySQL
    participant RULE as Sport Rules Engine
    participant ST as Standings/Bracket
    participant RT as Queue/Broadcast (optional)
    participant PUB as Public Website

    OP->>UI: Input skor/kejadian
    UI->>APP: Submit update + match identifier
    APP->>APP: Authorize event/match assignment
    APP->>DB: Load and lock match in transaction
    APP->>RULE: Validate sport-specific input
    RULE-->>APP: Valid / errors
    APP->>DB: Persist score, events, status, audit
    APP->>DB: Commit transaction
    APP->>ST: Recalculate dependent standings/bracket
    APP->>RT: Dispatch update after commit (optional)
    RT-->>PUB: Broadcast public-safe update
    PUB->>DB: Poll/query latest data if needed
```

**Catatan implementasi:** Untuk mencegah ketidakkonsistenan, perubahan hasil dan kalkulasi turunannya harus dikelola dalam alur aplikasi yang terencana. Bila kalkulasi berat dikerjakan async, gunakan status/job yang dapat dipantau, idempotency, dan mekanisme rebuild. Jangan mengirim broadcast sebelum transaksi sumber berhasil commit.

### 7.3 Koreksi hasil final

1. Pengguna meminta koreksi dan menyertakan alasan.
2. Policy memeriksa permission khusus untuk koreksi.
3. Sistem mencatat nilai sebelum perubahan.
4. Hasil dikoreksi dalam transaksi.
5. Sistem mencatat nilai sesudah perubahan dan aktor.
6. Klasemen, statistik, dan advancement terkait dihitung ulang.
7. Jika bracket lanjutan sudah memiliki hasil/pertandingan berjalan, sistem menerapkan aturan konflik koreksi dan meminta tindakan admin eksplisit; jangan mengubah jalur knockout secara diam-diam.
8. Perubahan yang berhasil dipublikasikan sesuai kebijakan event.

---

## 8. Otorisasi dan Keamanan Aplikasi

### 8.1 Lapisan authorization

- **Authentication:** identifikasi akun internal.
- **Role/permission:** tindakan apa yang boleh dilakukan role.
- **Event assignment:** event apa yang boleh dikelola pengguna.
- **Match assignment:** pertandingan apa yang boleh dioperasikan pengguna.
- **Resource policy:** apakah pengguna boleh melihat/mengubah record yang sedang diminta.
- **Domain validation:** apakah tindakan valid terhadap status dan aturan kompetisi.

Keempat pemeriksaan authorization dan domain validation tidak boleh digantikan hanya dengan menyembunyikan tombol di UI.

### 8.2 Aturan implementasi

- Terapkan middleware untuk route group internal.
- Gunakan Laravel Policy/Gate untuk akses resource.
- Setiap query admin harus dibatasi oleh scope assignment atau policy query yang dapat diuji.
- Jangan percaya `event_id`, `competition_id`, `team_id`, atau `match_id` dari browser tanpa memverifikasi relasi dan hak akses.
- Operator tidak boleh mengubah pertandingan yang tidak ditugaskan kepadanya.
- Koreksi hasil final membutuhkan permission terpisah dan alasan.
- Public query hanya mengembalikan data yang dipublikasikan dan aman ditampilkan.
- Catat perubahan role, assignment, roster, jadwal, skor, hasil, dan konfigurasi rules.

### 8.3 Data sensitif dan file

- Secret hanya diberikan melalui environment/secret management.
- Validasi tipe dan ukuran file; simpan dengan nama acak/aman.
- Jangan menyajikan file internal secara publik hanya karena mengetahui path.
- Hindari menaruh credential atau data pribadi pada log.
- Terapkan HTTPS untuk staging dan production.

---

## 9. Data Consistency, Transaction, dan Event Handling

### 9.1 Prinsip transaksi

Operasi berikut perlu transaction boundary:
- Pendaftaran tim dan roster awal.
- Pemindahan/transfer pemain jika fitur diaktifkan.
- Penjadwalan atau perubahan jadwal yang memengaruhi konflik tim/venue.
- Pencatatan skor dan kejadian pertandingan.
- Finalisasi pertandingan.
- Koreksi hasil final.
- Rebuild atau adjustment klasemen.
- Advancement hasil knockout.

### 9.2 Concurrency

Dua operator bisa saja mencoba mengubah pertandingan yang sama. Implementasi harus:
- Mengunci record pertandingan saat menyimpan perubahan kritis (misalnya row-level lock/transaction) atau memakai mekanisme version check.
- Memvalidasi ulang status pertandingan di server pada saat simpan.
- Menolak update stale yang dapat menimpa update baru.
- Menyimpan actor dan timestamp untuk setiap perubahan.
- Menghindari double-finalization dan double-advancement.

### 9.3 Idempotency

Untuk request yang dapat dikirim ulang karena jaringan lambat atau retry:
- Identifikasi operasi kritis dengan request/idempotency key bila sesuai.
- Pastikan event finalisasi tidak menjalankan advancement dua kali.
- Pastikan job rebuild dapat dijalankan ulang tanpa menggandakan hasil.
- Gunakan unique constraint dan transaction sebagai pertahanan tambahan.

### 9.4 Event dan queue

Gunakan application events/jobs untuk pekerjaan non-blocking seperti:
- Broadcast skor setelah commit.
- Mengirim notifikasi jika fitur notifikasi diaktifkan.
- Memproses ekspor laporan.
- Menghitung agregasi berat jika volume data membutuhkannya.

Data inti pertandingan tetap disimpan secara sinkron sebelum UI menyatakan update berhasil. Gunakan queue untuk pekerjaan turunan yang aman dijalankan ulang, bukan untuk menunda penyimpanan fakta utama pertandingan tanpa status yang jelas.

---

## 10. Klasemen, Statistik, dan Bracket

### 10.1 Recalculation strategy

- Hanya pertandingan berstatus final/finished dan valid dihitung.
- Perubahan hasil memicu kalkulasi ulang untuk kompetisi/grup yang terdampak.
- Klasemen harus dapat dibangun ulang dari hasil final dan konfigurasi aturan yang berlaku.
- Simpan `calculated_at`/version atau metadata sejenis jika dibutuhkan untuk mendeteksi data turunan yang stale.
- Cache standings hanya optimasi; cache harus bisa dihapus dan dibangun ulang.

### 10.2 Strategi per cabang olahraga

**Sepak bola dan futsal**
- Statistik inti berupa played, won, drawn, lost, goals for, goals against, goal difference, dan points.
- Poin kemenangan/seri/kalah berasal dari pengaturan kompetisi.
- Tiebreaker diurutkan sesuai konfigurasi kompetisi.

**Volleyball**
- Hasil pertandingan berasal dari kemenangan set.
- Statistik set dan poin dipisahkan: sets for/against dan points for/against.
- Ratio dan competition points dihitung sesuai formula yang disepakati.
- Sistem tidak boleh menurunkan skor volleyball dari satu field home_score/away_score saja.

### 10.3 Bracket

- MVP fokus pada single elimination.
- Setiap slot babak berikutnya memiliki sumber peserta yang jelas, misalnya pemenang match sebelumnya atau tim yang lolos dari grup.
- Penentuan pemenang harus memakai resolver olahraga/format yang sesuai.
- Koreksi pertandingan sumber harus menandai pertandingan downstream yang terdampak untuk validasi ulang.

---

## 11. Public Website dan Query Architecture

### 11.1 Prinsip publikasi

- Website publik hanya membaca event/kompetisi/pertandingan yang status publikasinya mengizinkan.
- Admin dashboard dan public website menggunakan backend dan sumber data yang sama, tetapi query serta permission berbeda.
- Jangan membuka seluruh model Eloquent ke public route.
- Bentuk view model/DTO untuk response publik agar field internal tidak bocor.

### 11.2 Query dan performa

- Gunakan pagination untuk daftar panjang.
- Gunakan eager loading untuk mencegah N+1 query.
- Tambahkan index berdasarkan hasil ERD dan query nyata, terutama pencarian event, kompetisi, jadwal, status match, dan relasi assignment.
- Filter jadwal/hasil berdasarkan kompetisi, grup, tanggal, dan status.
- Cache halaman atau query publik yang stabil bila diperlukan.
- Invalidate cache saat event, jadwal, skor, hasil, atau klasemen berubah.

### 11.3 Polling dan WebSocket

**Baseline MVP: polling**
- Halaman live meminta data terbaru pada interval yang dapat dikonfigurasi.
- Polling hanya berjalan saat halaman/komponen relevan aktif.
- Gunakan interval yang wajar dan hindari polling agresif.

**Peningkatan: Reverb/Broadcasting**
- Broadcast event hanya setelah database commit.
- Payload publik hanya berisi field yang aman ditampilkan.
- Private/admin channel harus diotorisasi.
- Client tetap perlu menangani disconnect dan kembali ke polling/fetch untuk sinkronisasi.

---

## 12. Docker dan Runtime Architecture

### 12.1 Development topology

```mermaid
flowchart TB
    DEV[Developer Browser] --> NGINX[Nginx Container]
    NGINX --> APP[Laravel / PHP-FPM Container]
    APP --> DB[(MySQL Container + Named Volume)]
    APP -. optional .-> REDIS[(Redis Container)]
    WORKER[Queue Worker Container] --> DB
    WORKER -. optional .-> REDIS
    SCHED[Scheduler Container] --> APP
    APP -. optional .-> REVERB[Reverb Container]
    REVERB -. websocket .-> DEV
```

Service baseline dan opsional:

| Service | Status awal | Catatan |
|---|---|---|
| `app` | Wajib | Laravel + PHP-FPM. |
| `webserver` | Wajib | Nginx; source code/asset disajikan sesuai konfigurasi. |
| `database` | Wajib untuk local stack | MySQL dengan named volume. Production boleh memakai DB terkelola/terpisah. |
| `redis` | Opsional | Aktif saat cache/queue backend membutuhkannya. |
| `queue-worker` | Saat queue digunakan | Proses terpisah dari web request. |
| `scheduler` | Saat scheduled tasks dibuat | Satu scheduler aktif per deployment kecuali ada koordinasi lain. |
| `reverb` | Saat WebSocket diaktifkan | Tidak wajib untuk MVP polling. |

### 12.2 Struktur konfigurasi Docker

Struktur usulan repository:

```text
.
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── tests/
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   ├── php/
│   │   └── Dockerfile
│   └── scripts/
├── compose.yaml
├── compose.dev.yaml          # override development bila diperlukan
├── compose.prod.yaml         # konfigurasi production terpisah
├── .dockerignore
├── .env.example
└── README.md
```

Nama file Compose dapat disesuaikan saat Phase 2. Jangan menyimpan nilai rahasia di file Compose yang dikomit.

### 12.3 Build image

- Gunakan build stage untuk Composer dependency dan frontend asset build bila diperlukan.
- Pisahkan dependency development dari runtime production.
- Pin versi base image dan dependency; jangan menggunakan tag `latest` untuk production.
- Gunakan user non-root jika kompatibel.
- Terapkan `.dockerignore` untuk mengecualikan `.env`, `.git`, cache lokal, log, dan file yang tidak diperlukan.
- Jangan memasukkan secret ke image layer, build args, atau repository.
- Build image dari source/revision yang diketahui dan beri tag versi/commit.

### 12.4 Development vs production

| Concern | Development | Production |
|---|---|---|
| Source code | Bind mount diperbolehkan | Image immutable; tidak bind mount source |
| Debug | Boleh aktif secara lokal | Wajib nonaktif |
| Port DB/Redis | Boleh diakses lokal untuk tooling | Tidak diekspos ke internet publik |
| Secret | File lokal yang tidak dikomit | Environment/secret management |
| Asset | Dapat menggunakan workflow dev | Asset build production |
| Storage | Volume lokal | Persistent volume/object storage + backup |
| Deployment | Rebuild/restart manual | Image versioned, CI/CD, approval, rollback |
| HTTPS | Opsional untuk local | Wajib |

### 12.5 Production deployment pattern

Untuk MVP, deployment dapat dimulai pada satu VPS dengan Docker Compose:

1. Reverse proxy/TLS menerima HTTPS.
2. Nginx meneruskan request ke PHP-FPM.
3. Laravel app memakai MySQL yang aman di jaringan internal atau database terpisah.
4. Queue worker, scheduler, dan Reverb berjalan sebagai service terpisah jika digunakan.
5. Media disimpan pada volume persisten atau object storage.
6. Backup database disalin ke lokasi terpisah dari host utama.
7. Health checks dan logs dipantau setelah deployment.

Satu VPS merupakan baseline sederhana, bukan arsitektur high availability. Kebutuhan redundansi, failover, horizontal scaling, dan orchestration lanjutan baru ditambahkan bila target beban dan anggaran menuntutnya.

### 12.6 Backup dan recovery

- Database dan media penting memiliki jadwal backup.
- Backup disimpan di luar container dan idealnya di luar host utama.
- Restore diuji sebelum aplikasi dinyatakan siap produksi.
- Volume production tidak boleh dihapus saat rebuild image/container.
- Migration production ditinjau, dijalankan terkontrol, dan memiliki recovery plan.
- Rollback image tidak otomatis membatalkan perubahan schema/data; rencana keduanya harus dipisahkan.

---

## 13. CI/CD, Observability, dan Operasional

### 13.1 Pipeline minimum

```mermaid
flowchart TD
    A[Push / Pull Request] --> B[Install Dependencies]
    B --> C[Build Docker Image]
    C --> D[Lint / Static Analysis]
    D --> E[Unit & Feature Tests]
    E --> F[Image / Dependency Checks]
    F --> G[Tag & Store Image]
    G --> H[Deploy Staging]
    H --> I[Smoke Test / UAT]
    I --> J{Approval}
    J -- Approved --> K[Deploy Production]
    J -- Rejected --> L[Fix / Hold]
    K --> M[Health Check & Monitoring]
```

Pipeline wajib menghentikan rilis apabila test wajib gagal. Provider CI, registry, dan secret manager belum dikunci pada dokumen ini.

### 13.2 Observability minimum

- Application log dengan level dan konteks yang sesuai.
- Nginx/PHP runtime logs.
- Container stdout/stderr collection.
- Health endpoint/check yang tidak membocorkan credential.
- Monitoring status database dan koneksi.
- Monitoring queue length/failure jika queue digunakan.
- Monitoring backup result dan kapasitas storage.
- Notifikasi operasional untuk kegagalan service atau job penting.

### 13.3 Health checks

Minimal memeriksa:
- Nginx dapat melayani request.
- PHP-FPM/Laravel dapat merespons health check.
- Aplikasi dapat terhubung ke MySQL.
- Redis tersedia bila diwajibkan konfigurasi.
- Queue worker dan Reverb berjalan bila fitur tersebut diaktifkan.

Health check harus ringan, memiliki timeout, dan tidak menampilkan detail internal ke publik.

---

## 14. Struktur Kode yang Disarankan

Struktur berikut adalah target awal. Struktur dapat diselaraskan dengan konvensi Laravel yang dipilih saat setup, tanpa membuat abstraksi berlebihan.

```text
app/
├── Modules/
│   ├── IdentityAccess/
│   │   ├── Actions/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Services/
│   ├── Events/
│   ├── Sports/
│   ├── Competitions/
│   ├── Participants/
│   │   ├── Teams/
│   │   ├── Players/
│   │   └── Rosters/
│   ├── CompetitionStructure/
│   ├── Scheduling/
│   ├── Matches/
│   ├── SportRules/
│   │   ├── Contracts/
│   │   ├── Football/
│   │   ├── Futsal/
│   │   └── Volleyball/
│   ├── Standings/
│   ├── Brackets/
│   ├── Publishing/
│   ├── Reporting/
│   └── Audit/
├── Providers/
└── Support/

resources/
├── views/
│   ├── layouts/
│   ├── public/
│   ├── admin/
│   └── components/
└── css/

tests/
├── Unit/
│   ├── SportRules/
│   ├── Standings/
│   └── Domain/
└── Feature/
    ├── Authorization/
    ├── Events/
    ├── Competitions/
    ├── Participants/
    ├── Scheduling/
    ├── Matches/
    └── PublicWebsite/
```

### 14.1 Aturan struktur kode

- `Actions` merepresentasikan use case yang eksplisit.
- `Policies` berisi authorization resource-level.
- `Services` berisi layanan domain/application yang memang digunakan lintas aksi.
- `Contracts` menyimpan interface untuk strategi olahraga.
- `Models` berisi model persistence dan relasi; hindari menaruh seluruh aturan kompetisi di model.
- `DTOs`/input objects dapat ditambahkan jika membantu validasi dan komunikasi antar-layer.
- Hindari membuat Repository untuk setiap model secara otomatis; gunakan bila ada kebutuhan abstraksi persistence yang nyata.
- Struktur folder bukan alasan untuk mengubah Laravel menjadi framework khusus yang sulit dipelihara.

---

## 15. Strategi Testing

### 15.1 Unit tests

Fokus pada logika domain yang deterministik:
- Football standings calculator.
- Futsal standings calculator.
- Volleyball set validation dan match result resolver.
- Tie-breaker calculation.
- Match state transition.
- Competition format/advancement rules.
- Roster eligibility.
- Schedule conflict rule.

### 15.2 Feature tests

Uji alur nyata pada aplikasi:
- Login dan hak akses.
- Event Admin hanya melihat event assignment.
- Operator hanya mengubah pertandingan assignment.
- Registrasi tim dan roster.
- Pembuatan jadwal serta validasi konflik.
- Input skor dan finalisasi pertandingan.
- Koreksi hasil dan audit log.
- Klasemen publik.
- Public publishing rules.

### 15.3 Integration / container tests

- Container app dapat terhubung ke MySQL.
- Migration berjalan dari database kosong.
- Queue dan Redis berfungsi jika diaktifkan.
- Nginx meneruskan request ke PHP-FPM.
- Reverb dapat diakses dan melakukan broadcast jika diaktifkan.
- Persistent volume mempertahankan data setelah container dibuat ulang.
- Backup dapat dipulihkan pada environment uji.

### 15.4 Test data

Gunakan factory/seeder untuk data uji yang eksplisit. Jangan memakai data production yang mengandung informasi pribadi tanpa dasar dan izin. Pastikan test dapat dijalankan berulang dengan hasil konsisten.

---

## 16. Kinerja, Skalabilitas, dan Reliability

### 16.1 Baseline

- Gunakan pagination, eager loading, dan query yang terindeks.
- Cache hanya data yang aman dan dapat dibangun ulang.
- Proses berat dipindahkan ke queue bila diperlukan.
- Batasi interval polling dan payload live update.
- Lakukan profiling query sebelum optimasi prematur.
- Tetapkan target concurrent users, request rate, dan volume event melalui uji beban sebelum mengunci sizing server.

### 16.2 Jalur evolusi

Jika penggunaan meningkat, evaluasi bertahap:
1. Optimasi query dan index.
2. Pisahkan database dari host aplikasi atau gunakan managed database.
3. Tambahkan worker/replica aplikasi pada infrastruktur yang mendukung.
4. Gunakan object storage/CDN untuk media publik.
5. Tingkatkan monitoring dan log aggregation.
6. Pisahkan layanan tertentu hanya bila bottleneck dan batas domain sudah jelas.

Jangan memecah aplikasi menjadi microservices hanya karena modul berada di folder terpisah.

---

## 17. Risiko Arsitektur dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Aturan olahraga tercampur | Klasemen/hasil salah | Strategy per sport, kontrak yang diuji, skenario uji per regulasi. |
| Akses lintas event bocor | Data event tidak sah terlihat/diubah | Policy, assignment scope, feature test negatif untuk akses lintas event. |
| Roster tidak konsisten | Pemain terdaftar pada tim/kompetisi yang salah | Relasi roster melalui team registration, constraint, eligibility validation. |
| Dua operator mengubah skor bersamaan | Update tertimpa atau audit tidak akurat | Transaction, row lock/version check, audit, idempotency. |
| Koreksi hasil merusak bracket | Jalur knockout tidak konsisten | Tandai downstream match terdampak dan wajibkan tindakan admin terkontrol. |
| Cache klasemen stale | Informasi publik salah | Cache invalidation dan rebuild dari hasil final. |
| WebSocket tidak tersedia | Live update terganggu | Polling fallback; simpan data utama di MySQL. |
| Data hilang saat container diganti | Kehilangan database/media | Persistent volume/object storage, backup off-host, restore drill. |
| Production berbeda dari development | Bug konfigurasi | Image ter-version, staging, CI, environment contract. |
| Satu VPS menjadi single point of failure | Downtime | Backup, monitoring, rencana pemulihan; evaluasi HA ketika dibutuhkan. |

---

## 18. Keputusan Arsitektur (ADR Ringkas)

| ID | Keputusan | Status | Konsekuensi |
|---|---|---|---|
| ADR-001 | Menggunakan modular monolith Laravel untuk MVP | Direkomendasikan | Satu deployment utama; modul dipisah secara logis. |
| ADR-002 | Satu platform terpusat dengan isolasi akses per event/pertandingan | Direkomendasikan | Tidak ada database terpisah per event pada MVP. |
| ADR-003 | Tim dan pemain global; pendaftaran tim dan roster per kompetisi; lineup per pertandingan | Diputuskan pada PRD | Perlu model registration/roster/lineup yang eksplisit. |
| ADR-004 | Aturan olahraga menggunakan strategi/service terpisah | Direkomendasikan | Setiap olahraga mempunyai unit test khusus. |
| ADR-005 | MySQL sebagai sumber kebenaran hasil dan kompetisi | Direkomendasikan | Cache dan broadcast hanya saluran turunan. |
| ADR-006 | Polling sebagai baseline, Reverb sebagai opsi peningkatan | Diputuskan pada PRD | MVP tidak bergantung pada WebSocket. |
| ADR-007 | Docker Compose untuk development dan baseline deployment | Diputuskan pada PRD | Perlu Dockerfile, Compose, volumes, health checks, dokumentasi. |
| ADR-008 | Tidak menggunakan microservices/Kubernetes pada MVP | Direkomendasikan | Infrastruktur lebih sederhana; evaluasi ulang berbasis kebutuhan. |

---

## 19. Keputusan yang Masih Perlu Divalidasi

Hal berikut tidak menghalangi rancangan modular monolith, tetapi perlu diselesaikan sebelum implementasi modul terkait:

1. Apakah satu event benar-benar boleh berisi kompetisi dari cabang olahraga berbeda? Rekomendasi PRD: ya, cabang olahraga dipilih pada level kompetisi.
2. Apakah satu pemain boleh pindah tim di kompetisi yang sama? Rekomendasi awal: tidak memiliki dua roster aktif; transfer harus melalui proses dan riwayat khusus.
3. DSP inti/cadangan dan ekspor PDF wajib tersedia pada MVP; kewajiban pengisian sebelum kickoff mengikuti regulasi kompetisi.
4. Apakah perubahan hasil final dapat dilakukan oleh Event Admin atau hanya Super Admin? Tetapkan permission granular.
5. Apakah data statistik pemain dipublikasikan, dan apakah ada batasan usia/consent? Tetapkan kebijakan privasi.
6. Apakah Reverb dibutuhkan pada peluncuran pertama? Rekomendasi: polling dahulu.
7. Apakah database production berjalan di Docker pada VPS yang sama atau layanan terpisah? Putuskan sesuai kapasitas, anggaran, dan kemampuan operasional.
8. Provider CI/CD, container registry, dan secret manager belum dipilih.
9. Target jumlah pengguna bersamaan dan volume pertandingan belum ditetapkan; lakukan estimasi kapasitas dan load testing.

---

## 20. Output Lanjutan Phase 1

Berdasarkan dokumen arsitektur ini, deliverable berikutnya adalah:

| Urutan | Dokumen | Tujuan |
|---|---|---|
| 1 | `DATABASE_ERD.md` | Menetapkan entitas, relasi, kardinalitas, dan constraint utama. |
| 2 | `DATABASE_DICTIONARY.md` | Menetapkan kolom, tipe data, index, nullable, default, dan aturan tiap tabel. |
| 3 | `ROLE_PERMISSION_MATRIX.md` | Menjabarkan permission granular per modul dan scope event/match. |
| 4 | `USER_FLOW.md` | Menjabarkan alur Super Admin, Event Admin, Operator, dan Visitor. |
| 5 | `DEVELOPMENT_ROADMAP.md` | Menyusun backlog implementasi, dependency, urutan sprint, dan Definition of Done. |

Setelah rancangan Phase 1 ditinjau, Phase 2 dapat dimulai dengan pemeriksaan environment, setup repository Laravel, Dockerfile, Docker Compose, database development, authentication, dan layout dasar.

---

## Penutup

Arsitektur BANANUSPORTEVENT v1.0 menetapkan modular monolith Laravel sebagai fondasi MVP, satu platform terpusat dengan pembatasan akses per event/pertandingan, master tim dan pemain global, roster per kompetisi, lineup per pertandingan, serta rule engine terpisah untuk sepak bola, futsal, dan volleyball. Docker dan Docker Compose menjadi standar lingkungan dan deployment awal. Keputusan arsitektur ini dirancang agar sistem tetap mudah dikembangkan tanpa menambahkan kompleksitas microservices sebelum kebutuhan nyata muncul.

> **Keputusan environment — 27 November 2026:** development awal memakai PHP lokal 8.3.6 tanpa upgrade dan tanpa Docker. Laravel 13.x mensyaratkan PHP minimal 8.3. Validasi ekstensi dan dependency wajib; jangan gunakan `--ignore-platform-reqs`. Docker ditunda, bukan prasyarat development lokal. Milestone container/CI berbasis Docker tetap belum selesai sampai diverifikasi.
