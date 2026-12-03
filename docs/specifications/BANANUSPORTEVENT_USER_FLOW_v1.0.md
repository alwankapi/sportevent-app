# BANANUSPORTEVENT — User Flow Specification

**Nama dokumen:** User Flow  
**Versi:** 1.0  
**Status:** Draft untuk review  
**Tanggal:** 21 November 2026  
**Berdasarkan:** PRD v1.1, System Architecture v1.0, Database ERD v1.0, Database Dictionary v1.0, DESAIN v1.0, dan Role Permission Matrix v1.0

---

## 1. Tujuan Dokumen

Dokumen ini menjelaskan perjalanan pengguna dan alur operasional BANANUSPORTEVENT dari pengelolaan platform hingga informasi pertandingan ditampilkan kepada publik. Dokumen menjadi acuan untuk:

- Merancang navigasi dan halaman berdasarkan tugas pengguna.
- Menentukan urutan interaksi, input, validasi, dan hasil setiap proses.
- Menyelaraskan UI dengan permission dan scope akses.
- Menentukan status objek dan transisi proses.
- Menyusun feature test dan acceptance test.
- Menghindari proses bisnis yang hanya tersedia sebagai tombol tanpa alur backend yang lengkap.

Dokumen ini melengkapi PRD, arsitektur, ERD, dictionary, permission matrix, dan DESAIN. Jika terdapat konflik, requirement dan aturan bisnis PRD menjadi rujukan utama; permission matrix mengendalikan otorisasi; ERD dan dictionary mengendalikan bentuk penyimpanan data.

## 2. Prinsip Umum User Flow

1. **Context-aware:** halaman admin selalu menunjukkan event, kompetisi, atau pertandingan yang sedang dikelola.
2. **Authorization di backend:** menyembunyikan menu bukan mekanisme keamanan. Setiap request dan resource harus diperiksa menggunakan role, permission, assignment, dan policy.
3. **Global identity, scoped participation:** tim dan pemain merupakan master global; pendaftaran tim, roster pemain, dan nomor punggung berada pada tingkat kompetisi; lineup berada pada tingkat pertandingan.
4. **Save before publish:** data belum boleh ditampilkan sebagai informasi publik sebelum status publikasi dan validasinya terpenuhi.
5. **Result integrity:** hasil final tidak boleh diubah diam-diam. Koreksi wajib memiliki alasan, aktor, waktu, nilai sebelum/sesudah, dan kalkulasi ulang data turunannya.
6. **Sport-specific:** sepak bola, futsal, dan volleyball menggunakan form, validasi, serta proses pencatatan yang sesuai dengan regulasi kompetisi masing-masing.
7. **Recoverable operation:** kegagalan jaringan atau request tidak boleh menyebabkan skor terduplikasi atau status pertandingan berubah sebagian.
8. **Public-safe data:** website publik hanya menerima data berstatus publik dan field yang memang aman untuk ditampilkan.

## 3. Aktor dan Ruang Lingkup

| Aktor | Cara masuk | Scope | Tugas utama |
|---|---|---|---|
| Super Admin | Login | Platform | Mengelola master global, event, pengguna, assignment, permission, dan audit global. |
| Event Admin | Login | Event yang ditugaskan | Mengelola kompetisi, peserta, roster, grup, jadwal, operator, dan publikasi event. |
| Match Operator / Scorekeeper | Login | Pertandingan yang ditugaskan | Mengoperasikan pertandingan dan memasukkan skor/kejadian sesuai cabang olahraga. |
| Public Visitor | Tanpa login | Data publik | Menemukan data publik dan submit pendaftaran tim tanpa akun; tanpa edit/status pengajuan. |
| Technical Administrator | Akses infrastruktur terpisah | Runtime/infrastruktur | Memelihara deployment, Docker, server, backup, secret, dan monitoring. Bukan role bisnis default dalam aplikasi. |

Satu akun internal dapat memiliki lebih dari satu assignment dan, bila kebijakan mengizinkan, beberapa role. Scope harus tetap diperiksa pada setiap request. Role Super Admin tidak boleh diberikan hanya karena seseorang bertugas memelihara server.

## 4. Peta Navigasi Berdasarkan Aktor

### 4.1 Public Visitor

```text
Home
├── Events
│   └── Event Detail
│       ├── Overview
│       ├── Competitions
│       │   └── Competition Detail
│       │       ├── Daftar Tim (pendaftaran terbuka; tanpa akun)
│       │       ├── Fixtures
│       │       ├── Results
│       │       ├── Live Matches
│       │       ├── Standings / Groups
│       │       ├── Teams
│       │       │   └── Team Detail
│       │       ├── Players / Player Detail (jika dipublikasikan)
│       │       ├── Statistics
│       │       └── Bracket
│       └── Contact / Organizer
├── Live Matches
├── Fixtures & Results
├── About
└── Contact
```

### 4.2 Super Admin

```text
Admin Login
└── Platform Dashboard
    ├── Events
    ├── Global Sports Master
    ├── Global Teams
    ├── Global Players
    ├── Users & Roles
    ├── Event Assignments
    ├── Audit Log
    └── Platform Settings
```

Super Admin dapat masuk ke workspace event untuk melakukan pengelolaan dengan scope global. Saat berada di workspace, identitas event tetap terlihat agar perubahan tidak salah konteks.

### 4.3 Event Admin

```text
Admin Login
└── My Event Workspaces
    └── Select Assigned Event
        ├── Event Dashboard
        ├── Event Profile & Publication
        ├── Competitions
        │   └── Competition Workspace
        │       ├── Rules & Format
        │       ├── Team Registration / Pending Review
        │       ├── Competition Roster
        │       ├── Groups & Stages
        │       ├── Fixtures & Schedule
        │       ├── Match Management / DSP / PDF
        │       ├── Standings & Bracket
        │       └── Statistics
        ├── Venues
        ├── Match Operator Assignments
        ├── Event Reports
        └── Event Activity Log
```

Menu yang terlihat harus mengikuti permission granular pada assignment pengguna. Flow tidak boleh mengasumsikan setiap Event Admin mempunyai semua permission.

### 4.4 Match Operator

```text
Operator Login
└── Operator Home
    ├── Assigned Matches
    ├── Upcoming
    ├── In Progress
    ├── Completed (read-only)
    └── Match Console
        ├── Pre-match Check
        ├── DSP Review / Kelola / PDF (sesuai permission)
        ├── Start Match
        ├── Score / Event Entry
        ├── Pause / Resume (jika sesuai aturan)
        ├── End Match
        └── Final Result Confirmation
```

Operator hanya dapat membuka console pertandingan dengan assignment aktif. Pertandingan final menjadi read-only bagi operator pada konfigurasi default.

## 5. Flow Publik

### 5.1 Menemukan Event

```mermaid
flowchart TD
    A[Visitor membuka Home] --> B{Event unggulan tersedia?}
    B -- Ya --> C[Pilih kartu event]
    B -- Tidak --> D[Buka daftar Events]
    C --> E[Event Detail]
    D --> F[Filter status, tanggal, olahraga]
    F --> G[Pilih event]
    G --> E
    E --> H{Event berstatus Published/Ongoing/Completed dan publik?}
    H -- Tidak --> I[Tampilkan 404 atau halaman tidak tersedia]
    H -- Ya --> J[Tampilkan overview dan kompetisi publik]
    J --> K[Pilih Competition]
```

**Aturan:**

- Event `Draft` tidak muncul pada listing publik.
- Event `Archived` tidak muncul sebagai event aktif. Bila kebijakan mengizinkan arsip publik, tampilkan sebagai arsip dan bukan sebagai event berjalan.
- Slug atau ID yang diketahui tidak boleh melewati pemeriksaan status publikasi.
- Filter publik tidak boleh mengungkap kompetisi atau peserta yang belum dipublikasikan.

### 5.2 Melihat Jadwal dan Hasil

1. Visitor membuka Event Detail atau Competition Detail.
2. Visitor memilih tab Fixtures & Results.
3. Sistem menampilkan pertandingan publik dengan filter tanggal, grup, stage, tim, dan status.
4. Visitor memilih pertandingan.
5. Sistem menampilkan detail yang aman: peserta, waktu, venue, skor yang dipublikasikan, status, dan kejadian publik bila tersedia.
6. Bila data pertandingan belum dipublikasikan, halaman menampilkan informasi sesuai kebijakan kompetisi dan tidak membocorkan catatan internal.

### 5.3 Melihat Live Score

```mermaid
flowchart TD
    A[Visitor membuka Live Matches] --> B[Ambil pertandingan publik berstatus Live/Break]
    B --> C[Tampilkan skor dan status terakhir]
    C --> D[Polling berkala]
    D --> E{Ada versi/data baru?}
    E -- Ya --> F[Perbarui komponen skor]
    E -- Tidak --> G[Pertahankan tampilan]
    F --> D
    G --> D
```

**MVP:** gunakan polling dengan interval yang dapat dikonfigurasi dan tidak membebani server. Jangan mengasumsikan WebSocket aktif. Jika kemudian Reverb diaktifkan, broadcast dilakukan setelah transaksi database berhasil commit. Polling tetap dapat menjadi fallback.

### 5.4 Melihat Klasemen dan Bracket

- Visitor memilih kompetisi dan, bila relevan, grup.
- Sistem hanya memasukkan pertandingan final yang valid sesuai aturan kompetisi.
- Klasemen menampilkan definisi singkatan statistik agar pengguna memahami kolom yang ditampilkan.
- Untuk volleyball, tampilkan set menang/kalah, rasio set/poin, dan poin kompetisi sesuai konfigurasi.
- Bracket hanya menampilkan stage dan pertandingan publik. Slot yang belum terisi ditampilkan sebagai placeholder, bukan nama tim rekaan.
- Jika hasil pertandingan dikoreksi, klasemen dan bracket publik diperbarui setelah kalkulasi selesai dan hasil koreksi disetujui sesuai kebijakan.

### 5.5 Pendaftaran Tim Tanpa Akun — MVP

1. Visitor membuka kompetisi published dengan pendaftaran terbuka, lalu memilih Daftar Tim.
2. Isi nama tim, nama penanggung jawab, nomor kontak privat, dan roster awal berisi nama pemain, nomor punggung, serta posisi. Setujui pemberitahuan privasi.
3. Server memvalidasi periode/status pendaftaran, input/roster, CSRF, batas laju, dan pencegahan submit ganda. Retry request yang sama tidak membuat pengajuan kedua.
4. Simpan pengajuan dan roster awal sebagai `Pending` secara atomik. Belum membuat/mengubah master tim/pemain atau peserta resmi.
5. Tampilkan konfirmasi penerimaan tanpa kontak privat atau data pengajuan lain. Jangan memberi tautan edit, pencarian status memakai telepon, atau portal tim.
6. Untuk koreksi setelah submit, pendaftar menghubungi admin; admin memverifikasi kontak sebelum perubahan. Nomor kontak sendiri bukan bukti kepemilikan tim.

**Penolakan:** kompetisi private/tidak tersedia tidak mengungkap detail; pendaftaran tertutup menolak submit; input invalid menampilkan error field; rate limit menolak spam. Kegagalan simpan tidak meninggalkan pengajuan/roster parsial. Kontak tidak masuk respons publik, daftar peserta, atau PDF DSP.

## 6. Flow Autentikasi Internal

```mermaid
flowchart TD
    A[User membuka Admin Login] --> B[Masukkan kredensial]
    B --> C{Kredensial valid?}
    C -- Tidak --> D[Tampilkan error generik dan rate limit]
    D --> B
    C -- Ya --> E[Load role dan assignment aktif]
    E --> F{Ada scope aplikasi yang valid?}
    F -- Tidak --> G[Tampilkan akses belum diberikan / hubungi Super Admin]
    F -- Ya --> H{Jenis akses}
    H -- Super Admin --> I[Platform Dashboard]
    H -- Event Admin --> J[My Event Workspaces]
    H -- Match Operator --> K[Assigned Matches]
    I --> L[Request berikutnya tetap melewati policy]
    J --> L
    K --> L
```

**Validasi wajib:**

- Login berhasil tidak berarti akses ke seluruh resource.
- Assignment yang kedaluwarsa, dicabut, atau nonaktif tidak boleh memberi akses.
- Logout mengakhiri sesi sesuai kebijakan keamanan.
- Form login dan endpoint autentikasi menerapkan proteksi brute-force/rate limiting.
- Perubahan role atau assignment berlaku pada request berikutnya dan tidak boleh bergantung pada menu yang masih terbuka di browser.

## 7. Flow Super Admin

### 7.1 Membuat Event dan Menetapkan Event Admin

```mermaid
flowchart TD
    A[Super Admin buka Events] --> B[Create Event]
    B --> C[Isi identitas event]
    C --> D[Validasi field dan slug]
    D --> E{Valid?}
    E -- Tidak --> C
    E -- Ya --> F[Simpan event Draft]
    F --> G[Pilih user Event Admin]
    G --> H[Atur permission dan masa assignment]
    H --> I[Konfirmasi assignment]
    I --> J[Catat audit log]
    J --> K[Event muncul di workspace admin terkait]
```

**Aturan:**

- Event baru dibuat sebagai `Draft` secara default.
- Slug unik sesuai aturan sistem.
- Assignment harus aktif, memiliki scope event yang benar, dan dapat dibatasi tanggal berlakunya.
- Penghapusan atau pencabutan assignment harus tercatat.
- Super Admin tidak boleh menghapus jejak audit.

### 7.2 Mengelola Master Tim dan Pemain Global

1. Super Admin membuka Global Teams atau Global Players.
2. Sistem mencari potensi duplikasi berdasarkan nama dan atribut identifikasi yang tersedia.
3. Super Admin memilih record yang ada atau membuat identitas baru.
4. Data master disimpan tanpa mengikatnya ke satu kompetisi.
5. Pendaftaran ke kompetisi dilakukan melalui proses Team Registration dan Competition Roster.
6. Jika ada duplikasi, proses merge harus berupa fitur terkontrol pada tahap lanjutan; jangan menggabungkan data hanya berdasarkan kemiripan nama.

**Pemisahan data:**

- `teams` dan `players`: identitas global.
- `team_competitions`: pendaftaran tim pada kompetisi.
- `competition_rosters`: pemain yang terdaftar untuk tim tersebut dalam kompetisi.
- `match_lineups` dan anggota lineup: pemain yang dipilih/bermain pada pertandingan.

### 7.3 Mengelola Role dan Assignment

1. Super Admin membuka User Management.
2. Memilih akun yang akan ditugaskan.
3. Memilih role internal dan scope yang sesuai.
4. Untuk Event Admin, pilih event dan permission yang diberikan.
5. Untuk Operator, assignment pertandingan dilakukan oleh Event Admin atau Super Admin sesuai policy.
6. Tentukan status aktif dan masa berlaku bila dibutuhkan.
7. Simpan dan catat audit.
8. User melihat workspace sesuai assignment aktif.

## 8. Flow Event Admin

### 8.1 Memilih Workspace Event

1. Event Admin login.
2. Sistem mengambil event dengan assignment aktif.
3. Jika hanya satu event, sistem dapat membuka workspace itu langsung.
4. Jika beberapa event, tampilkan pilihan workspace.
5. Setelah event dipilih, tampilkan nama, logo, status, dan identitas event di header.
6. Setiap query dan aksi backend memverifikasi assignment dan permission untuk event tersebut.

Jika assignment tidak ada atau sudah dicabut, tampilkan akses ditolak tanpa membocorkan detail event lain.

### 8.2 Setup Kompetisi

```mermaid
flowchart TD
    A[Event Admin pilih Event Workspace] --> B[Buka Competitions]
    B --> C[Create Competition]
    C --> D[Isi nama, kategori, dan deskripsi]
    D --> E[Pilih cabang olahraga]
    E --> F[Pilih format kompetisi]
    F --> G[Konfigurasi rules dan tie-break]
    G --> H[Validasi konfigurasi sport]
    H --> I{Valid?}
    I -- Tidak --> G
    I -- Ya --> J[Simpan Competition Draft]
    J --> K[Tambah Tim Peserta]
    K --> L[Susun Group/Stage]
    L --> M[Atur Venue dan Jadwal]
    M --> N[Review kesiapan]
    N --> O{Semua syarat publikasi terpenuhi?}
    O -- Tidak --> P[Tampilkan checklist kekurangan]
    P --> K
    O -- Ya --> Q[Publish sesuai kebijakan]
```

**Validasi awal kompetisi:**

- Kompetisi terhubung ke satu event.
- Cabang olahraga ditentukan pada tingkat kompetisi.
- Format kompetisi didukung MVP.
- Aturan skor dan klasemen sesuai cabang olahraga.
- Tiebreaker dan konfigurasi pertandingan tersimpan sebagai snapshot/versi yang dapat ditelusuri.
- Jumlah peserta memenuhi batas format yang dipilih atau sistem menjelaskan kekurangannya.

### 8.3 Pendaftaran Tim ke Kompetisi

1. Event Admin membuka Participants → Team Registration / Pending Review dalam event assigned. Backend memeriksa `registrations.view` dan scope sebelum menampilkan pengajuan serta kontak privat.
2. Admin meninjau identitas tim, roster awal, dan duplikasi calon master/peserta. Nama atau nomor kontak sama tidak otomatis berarti identitas sama; tidak ada merge otomatis.
3. Bila perlu koreksi, admin memverifikasi kontak dan memakai `registrations.update`; perubahan dan verifikasi dicatat tanpa menyalin kontak ke log umum.
4. Admin dengan `registrations.review` memilih Approve atau Reject dan mengisi alasan keputusan.
5. Approve memvalidasi ulang status pending, duplikasi dan kelayakan roster; dalam transaksi menghubungkan/membuat master yang diperlukan, peserta kompetisi, roster, status approved, serta audit. Kegagalan menggagalkan seluruh transaksi; retry tidak menggandakan peserta.
6. Reject menyimpan status rejected, alasan, aktor, waktu, dan audit. Tidak membuat peserta resmi/master/roster aktif; pengajuan tidak tampil publik. Tidak ada notifikasi otomatis atau halaman status publik pada MVP.
7. Peserta approved baru dapat dipakai untuk grup/jadwal dan tampil publik jika kebijakan publikasi terpenuhi.

Pendaftaran manual admin tetap tersedia melalui `team_competitions.manage`: pilih master yang ada; pembuatan/edit master global di luar approval memerlukan permission global atau bantuan Super Admin. Satu master tim dapat mengikuti beberapa kompetisi tanpa disalin. Review dua admin bersamaan harus memeriksa status terkini sehingga keputusan tidak saling menimpa.

### 8.4 Mengelola Competition Roster

```mermaid
flowchart TD
    A[Event Admin buka Team Registration] --> B[Pilih tim terdaftar]
    B --> C[Buka Roster]
    C --> D[Cari Global Player atau buat melalui admin berwenang]
    D --> E[Isi nomor punggung dan posisi kompetisi]
    E --> F[Validasi kelayakan dan duplikasi]
    F --> G{Valid?}
    G -- Tidak --> H[Tampilkan alasan dan perbaiki]
    H --> E
    G -- Ya --> I[Simpan Competition Roster]
    I --> J[Set status roster Active/Pending]
    J --> K[Audit perubahan]
```

**Aturan roster:**

- Pemain yang sama tidak boleh terdaftar aktif pada dua tim dalam kompetisi yang sama kecuali ada pengecualian yang dirancang eksplisit, diizinkan regulasi, dan diaudit.
- Nomor punggung dan posisi merupakan atribut roster kompetisi, bukan master global pemain.
- Pemain yang dikeluarkan dari roster tidak dihapus dari master global.
- Perubahan roster setelah deadline mengikuti regulasi kompetisi dan permission khusus.
- Roster yang sudah dipakai dalam lineup pertandingan tidak boleh dihapus dengan cara yang merusak riwayat pertandingan.

### 8.5 Membuat Grup dan Tahapan

1. Event Admin memilih kompetisi.
2. Membuat stage, misalnya Group Stage atau Knockout.
3. Jika fase grup dipakai, buat grup.
4. Masukkan tim terdaftar ke grup.
5. Validasi jumlah tim, keunikan membership, dan aturan promosi.
6. Jika kompetisi memakai grup + knockout, atur jumlah tim yang lolos dan mapping slot bracket.
7. Simpan konfigurasi stage sebelum fixture dibuat.

MVP memprioritaskan group stage/round robin dasar dan single elimination. Format yang belum didukung harus dinonaktifkan atau diberi label belum tersedia; jangan membangkitkan fixture parsial seolah berhasil.

### 8.6 Mengelola Venue dan Jadwal

1. Event Admin membuat/memilih venue.
2. Membuka Schedule / Fixtures.
3. Memilih stage/grup dan tim peserta yang valid.
4. Menentukan tanggal, waktu, durasi/buffer, venue, dan petugas bila didukung.
5. Sistem memeriksa konflik jadwal tim, venue, dan aturan jeda minimum yang dikonfigurasi.
6. Jika konflik ditemukan, tampilkan record konflik dan opsi mengubah jadwal.
7. Jika lolos, simpan pertandingan berstatus `Scheduled`.
8. Event Admin meninjau jadwal dan memublikasikannya sesuai status event/kompetisi.

Jadwal yang telah berlangsung atau terkait hasil final tidak boleh diubah tanpa aturan koreksi/otorisasi yang jelas.

### 8.7 Menugaskan Match Operator

1. Event Admin membuka detail pertandingan.
2. Pilih operator yang memiliki akun aktif.
3. Sistem memastikan operator dapat ditugaskan pada scope event dan pertandingan tersebut.
4. Tentukan assignment aktif, role tugas, dan masa berlaku jika digunakan.
5. Simpan assignment dan audit log.
6. Pertandingan muncul pada Operator Home.

Operator hanya melihat pertandingan yang ditugaskan. Event Admin tidak boleh menganggap operator otomatis memiliki hak mengedit jadwal atau roster.

### 8.8 Memublikasikan Event/Kompetisi

Sebelum publish, sistem menampilkan readiness checklist:

- Informasi dasar event lengkap.
- Banner/logo opsional sesuai kebijakan, tanpa menjadikannya syarat teknis mutlak kecuali ditentukan.
- Kompetisi dan cabang olahraga valid.
- Aturan kompetisi tersimpan.
- Status peserta dan roster valid sesuai tahap kompetisi.
- Jadwal awal tersedia bila event akan menampilkan fixtures.
- Konten publik yang diwajibkan telah disiapkan.
- Tidak ada pelanggaran integritas data yang belum diselesaikan.

Event Admin memilih Publish. Sistem memeriksa permission dan status, lalu mengubah status serta mencatat audit. Jika gagal, tampilkan checklist error yang dapat ditindaklanjuti.

### 8.9 Menyusun DSP dan Mengunduh PDF — MVP

1. Super Admin atau Event Admin membuka pertandingan dalam scope; operator mengikuti alur sama hanya untuk match assigned aktif. Backend memeriksa `match_lineups.view` untuk baca, `match_lineups.manage` untuk simpan, dan `match_lineups.export_pdf` untuk unduh secara terpisah. Izin skor tidak memberi izin DSP otomatis.
2. Pilih pemain eligible dari roster kompetisi tim yang bertanding, lalu bagi menjadi inti dan cadangan. Simpan nama, nomor punggung, dan posisi sebagai data pertandingan, terpisah dari roster kompetisi.
3. Validasi tim/kompetisi, eligibility, larangan pemain ganda atau sekaligus inti/cadangan, batas jumlah sesuai regulasi, serta status pertandingan. Tolak data invalid tanpa menyimpan sebagian. DSP terkunci/final tidak boleh diubah melalui alur biasa.
4. Simpan DSP secara transaksional dengan audit before/after dan pemeriksaan versi agar perubahan tidak tertimpa. Perubahan roster berikutnya tidak diam-diam mengubah snapshot DSP tersimpan.
5. Pilih Unduh PDF. Backend memeriksa ulang permission ekspor dan scope aktif, lalu menghasilkan PDF dari versi DSP tersimpan, bukan perubahan form yang belum disimpan.
6. PDF mencantumkan identitas event/kompetisi, pertandingan, tim, jadwal/venue bila tersedia, inti/cadangan dengan nama, nomor punggung, posisi, waktu pembaruan DSP, dan waktu cetak. Data hilang ditandai belum ditetapkan, bukan direkayasa.
7. Unduh melalui endpoint terautentikasi; PDF bukan tautan publik dan tidak berisi kontak penanggung jawab. Catat aktor, match, versi/waktu pembaruan DSP, dan waktu ekspor.

**Penolakan:** permission manage tidak menggantikan permission export atau sebaliknya. Assignment dicabut/kedaluwarsa, match lintas scope, atau akses langsung tanpa izin ditolak sebelum data/file diberikan. Kegagalan render PDF memberi feedback gagal dan retry tanpa mengubah DSP. PDF DSP wajib MVP; CSV dan laporan ekspor lain tetap lanjutan.

## 9. Flow Match Operator

### 9.1 Membuka Pertandingan yang Ditugaskan

1. Operator login.
2. Sistem menampilkan daftar pertandingan berdasarkan assignment aktif.
3. Operator memilih tab Upcoming atau In Progress.
4. Operator membuka detail pertandingan.
5. Backend memvalidasi `match_user_assignment`, scope event, permission, dan status pertandingan.
6. Jika tidak valid, akses ditolak dan aktivitas dicatat bila relevan.

### 9.2 Pre-match Check

Sebelum memulai pertandingan, console menunjukkan:

- Nama kompetisi, event, dan cabang olahraga.
- Tim lawan, logo, dan venue.
- Waktu kickoff/awal pertandingan.
- Roster dan lineup yang tersedia.
- Petugas pertandingan bila digunakan.
- Status pertandingan dan peringatan data yang belum lengkap.

Operator mengonfirmasi kesiapan. Bila lineup wajib menurut konfigurasi belum tersedia, sistem mencegah start atau menampilkan peringatan sesuai aturan kompetisi. Persyaratan final harus dikunci saat implementasi sport rules.

### 9.3 Sepak Bola dan Futsal

```mermaid
flowchart TD
    A[Operator buka Match Console] --> B[Pre-match validation]
    B --> C{Boleh dimulai?}
    C -- Tidak --> D[Tampilkan alasan: jadwal, assignment, lineup, status]
    C -- Ya --> E[Start Match]
    E --> F[Status Live]
    F --> G[Input goal/card/substitution/foul/event]
    G --> H[Validasi event dan timestamp]
    H --> I[Simpan skor + match event + audit]
    I --> J[Tampilkan konfirmasi tersimpan]
    J --> K{Pertandingan selesai?}
    K -- Tidak --> G
    K -- Ya --> L[End Match / Finalize Result]
    L --> M[Validasi skor dan status]
    M --> N[Set Finished dan hasil final]
    N --> O[Recalculate standings/statistics/bracket]
    O --> P[Publikasikan update sesuai kebijakan]
```

Jenis kejadian yang dapat dicatat bergantung pada sport configuration, antara lain goal, own goal, assist, kartu, pergantian, foul, dan timeout bila digunakan. UI tidak boleh menampilkan field yang tidak relevan untuk cabang olahraga/kompetisi tersebut.

### 9.4 Volleyball

1. Operator membuka Match Console volleyball.
2. Sistem menampilkan format best-of-three atau best-of-five dari ruleset kompetisi.
3. Operator memulai pertandingan.
4. Operator memasukkan skor untuk set aktif.
5. Sistem memvalidasi target poin dan selisih minimal sesuai ruleset.
6. Sistem menentukan apakah set selesai dan tim pemenang set.
7. Jika belum ada tim yang mencapai jumlah set kemenangan yang disyaratkan, sistem membuka set berikutnya.
8. Jika jumlah set kemenangan tercapai, sistem meminta konfirmasi finalisasi pertandingan.
9. Sistem menyimpan hasil, skor per set, event audit, dan status final secara transaksional.
10. Sistem menghitung ulang klasemen volleyball dan memperbarui bracket jika berlaku.

**Guardrail:**

- Tidak boleh menambahkan set di luar format yang dikonfigurasi.
- Skor tidak boleh final jika set belum memenuhi aturan kemenangan.
- Tie-break set menggunakan target poin yang dikonfigurasi.
- Koreksi skor set setelah set/pertandingan terkunci memerlukan permission dan audit.

### 9.5 Gangguan Jaringan dan Retry

- UI menampilkan state `Saving`, `Saved`, atau `Failed`; jangan memberi kesan tersimpan sebelum server mengonfirmasi.
- Request update penting harus mempunyai strategi idempotency atau deteksi duplikasi agar retry tidak menggandakan goal/event.
- Setelah koneksi pulih, UI mengambil snapshot server sebagai sumber kebenaran.
- Bila konflik versi ditemukan, tampilkan data server dan minta operator menyelesaikan konflik; jangan menimpa perubahan secara diam-diam.
- Offline score entry bukan kemampuan MVP kecuali ditambahkan requirement khusus.

### 9.6 Mengakhiri Pertandingan

1. Operator menekan End/Finalize.
2. Sistem menampilkan ringkasan skor dan event yang tercatat.
3. Operator memeriksa hasil.
4. Backend memvalidasi status, format skor, set (untuk volleyball), dan permission.
5. Sistem menyimpan hasil final serta audit dalam transaksi.
6. Pertandingan menjadi `Finished` dan operator tidak dapat mengedit hasil final pada permission default.
7. Kalkulasi klasemen/statistik/bracket dijalankan dan status prosesnya ditangani.
8. Halaman publik diperbarui setelah data turunan siap atau menampilkan status pembaruan bila proses asinkron.

## 10. Flow Koreksi Hasil Final

```mermaid
flowchart TD
    A[Admin berwenang membuka hasil final] --> B[Request Correction]
    B --> C[Masukkan alasan dan data koreksi]
    C --> D[Authorize correction permission]
    D --> E{Diizinkan?}
    E -- Tidak --> F[Tolak dan catat percobaan sesuai kebijakan]
    E -- Ya --> G[Preview dampak pada standings/bracket]
    G --> H{Ada pertandingan lanjutan yang terdampak?}
    H -- Ya --> I[Review admin dan keputusan eksplisit]
    H -- Tidak --> J[Konfirmasi koreksi]
    I --> J
    J --> K[Transaction: simpan before/after dan audit]
    K --> L[Recalculate standings/statistics/bracket]
    L --> M[Verifikasi konsistensi]
    M --> N[Publish corrected result]
```

**Ketentuan:**

- Koreksi harus menyertakan alasan.
- Nilai lama dan baru disimpan; histori tidak dihapus.
- Koreksi hasil pertandingan grup dapat mengubah klasemen dan kelolosan.
- Koreksi pertandingan knockout dapat memengaruhi seluruh jalur bracket berikutnya. Jika pertandingan lanjutan sudah berlangsung, sistem wajib menahan perubahan otomatis dan meminta keputusan admin yang eksplisit.
- Proses rebuild harus idempotent dan dapat dipantau.

## 11. Lifecycle dan Transisi Status

### 11.1 Event

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Published: Publish
    Published --> Ongoing: Competition/event mulai
    Ongoing --> Completed: Event selesai
    Published --> Completed: Tidak ada pertandingan berlangsung
    Completed --> Archived: Archive
    Draft --> Archived: Abandon/archive
```

Transisi tertentu dapat dibatasi oleh permission dan kondisi data. `Archived` bukan pengganti penghapusan; histori tetap disimpan.

### 11.2 Competition

Status rekomendasi mengikuti PRD: `Draft`, `Registration Open`, `Registration Closed`, `Scheduled`, `Ongoing`, `Completed`, `Archived`. Transisi harus memeriksa kesiapan peserta, format, dan pertandingan. Kompetisi tidak boleh `Ongoing` tanpa data operasional yang valid.

### 11.3 Team Registration dan Roster

- Pengajuan publik selalu `Pending → Approved/Rejected` melalui review admin dengan alasan dan audit; hanya approval membentuk peserta resmi/roster. Tidak ada status/edit publik. Pendaftaran manual admin dapat langsung approved sesuai policy; `Approved → Withdrawn` sesuai aturan.
- Roster player: `Pending → Active`; `Active → Suspended/Released`; perpindahan status harus mempertimbangkan pertandingan yang sudah menggunakan pemain.
- Nomor punggung unik per kompetisi/tim jika regulasi mengharuskannya; aturan constraint harus mengikuti konfigurasi kompetisi.

### 11.4 Match

```mermaid
stateDiagram-v2
    [*] --> Scheduled
    Scheduled --> Live: Start
    Scheduled --> Postponed: Postpone
    Scheduled --> Cancelled: Cancel
    Live --> Break: Pause/half-time/set break
    Break --> Live: Resume
    Live --> Finished: Finalize
    Break --> Finished: Finalize, jika diizinkan
    Live --> Suspended: Suspend
    Break --> Suspended: Suspend
    Suspended --> Live: Resume
    Suspended --> Postponed: Reschedule
    Finished --> Finished: Correction melalui flow khusus dan audit
```

Tidak semua pertandingan harus menggunakan state `Break`; detail period/set dapat disimpan secara spesifik. Operator tidak boleh mengubah `Finished` kembali menjadi `Live` melalui tombol normal.

## 12. Flow Error, Empty State, dan Recovery

| Kondisi | Respons sistem | Yang tidak boleh dilakukan |
|---|---|---|
| Tidak ada event yang ditugaskan | Tampilkan empty state dan arahkan hubungi Super Admin. | Menampilkan event milik user lain. |
| Assignment dicabut saat halaman terbuka | Tolak request berikutnya dan tampilkan akses berakhir. | Mengandalkan state menu lama di browser. |
| Tim sudah terdaftar di kompetisi | Admin scoped mendapat konflik dan tautan internal; publik mendapat pesan aman tanpa data/tautan pengajuan lain. | Membuat pendaftaran duplikat. |
| Pemain sudah aktif pada tim lain di kompetisi yang sama | Blokir atau minta pengecualian resmi yang diaudit. | Memindahkan pemain diam-diam. |
| Venue/tim bentrok | Tampilkan detail konflik dan sarankan slot lain. | Menyimpan jadwal konflik tanpa peringatan/izin yang ditetapkan. |
| Skor invalid | Tolak input dan tampilkan aturan yang gagal. | Mengubah skor sebagian. |
| Request skor timeout | Tampilkan status belum pasti dan sinkronkan ulang ke server. | Mengirim ulang event secara buta sehingga terduplikasi. |
| Klasemen gagal dihitung | Tandai proses gagal/pending, sediakan retry/rebuild, beri tahu admin. | Menampilkan hasil turunan lama seolah baru dan valid. |
| Koreksi hasil memengaruhi bracket berjalan | Tahan perubahan sampai review admin. | Mengubah tim pada pertandingan lanjutan secara diam-diam. |
| Event belum dipublikasikan | Jangan tampilkan pada public listing/detail. | Mengungkap data draft melalui URL langsung. |

## 13. Audit dan Notifikasi dalam Flow

### 13.1 Aksi yang Wajib Diaudit

- Pembuatan/perubahan event dan kompetisi penting.
- Perubahan ruleset, format, dan tiebreaker.
- Penambahan/pencabutan assignment role, event, dan pertandingan.
- Submit anonim, persetujuan pemberitahuan privasi, review approve/reject dengan alasan, koreksi setelah verifikasi kontak, serta perubahan status tim dan roster.
- Perubahan DSP dan ekspor PDF dengan versi tersimpan; jangan salin kontak privat ke log umum.
- Perubahan jadwal dan venue.
- Start, suspend, resume, finalize pertandingan.
- Setiap perubahan skor dan kejadian pertandingan yang dipersistenkan.
- Koreksi hasil final.
- Perubahan klasemen manual yang diizinkan oleh regulasi.
- Publish, unpublish, complete, dan archive.

Audit paling tidak memuat aktor, aksi, target/resource, waktu, hasil, alasan bila wajib, serta before/after untuk perubahan sensitif.

### 13.2 Notifikasi

Notifikasi email/WhatsApp bukan prasyarat MVP. UI tetap harus memberikan feedback in-app/toast untuk hasil aksi. Integrasi notifikasi eksternal dapat menjadi fase lanjutan setelah kanal, template, retry, dan consent ditetapkan.

## 14. Keterkaitan Flow dengan UI/UX

| Flow | Halaman utama | Elemen UI wajib |
|---|---|---|
| Public discovery | Home, Events, Event Detail | Search/filter, event card, status, breadcrumb. |
| Competition browsing | Competition Detail | Tabs, fixtures, results, standings, teams, bracket. |
| Super Admin event setup | Event Form, Assignment Form | Form validation, scope selector, confirmation, audit feedback. |
| Event Admin setup | Competition Workspace | Event context, setup checklist, tab/modular navigation. |
| Pendaftaran publik | Form Daftar Tim, konfirmasi penerimaan | Kontak privat, roster awal, persetujuan privasi, validasi; tanpa edit/status publik. |
| DSP dan PDF | Match DSP Editor, Unduh PDF | Inti/cadangan, nama, nomor punggung, posisi, save feedback, permission terpisah. |
| Registration and roster | Team Registration, Roster Editor | Global search, roster table, validation summary, status. |
| Schedule planning | Schedule/Fixture Manager | Calendar/table, conflict warning, venue/time selector. |
| Operator match flow | Operator Home, Match Console | Large score controls, persistent status, save feedback, confirmation. |
| Result correction | Result Detail, Correction Review | Before/after comparison, reason field, impact preview. |

Ikuti detail visual dan token pada `BANANUSPORTEVENT_DESAIN_v1.0.md`. Flow ini menentukan perilaku dan urutan tugas; DESAIN menentukan presentasi visual.

## 15. Daftar Skenario Uji Berbasis User Flow

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| UF-001 | Visitor membuka event Draft melalui URL langsung. | Data tidak ditampilkan. |
| UF-002 | Visitor membuka event Published. | Informasi publik tampil. |
| UF-003 | Event Admin tanpa assignment membuka workspace event lain. | Akses ditolak backend. |
| UF-004 | Event Admin mengelola event assignment aktif. | Aksi hanya berhasil sesuai permission. |
| UF-005 | Operator membuka match yang tidak ditugaskan. | Akses ditolak. |
| UF-006 | Super Admin membuat event baru. | Event tersimpan Draft dan audit tercatat. |
| UF-007 | Tim global didaftarkan ke dua kompetisi. | Identitas tim tetap satu; dua registration berbeda. |
| UF-008 | Pemain memiliki roster berbeda di dua kompetisi. | Atribut roster tidak saling menimpa. |
| UF-009 | Pemain didaftarkan aktif ke dua tim dalam satu kompetisi. | Ditolak kecuali pengecualian yang sah diaktifkan. |
| UF-010 | Event Admin membuat jadwal dengan venue bentrok. | Validasi menolak atau memberi penanganan sesuai aturan. |
| UF-011 | Operator mencatat gol dan retry request yang sama. | Tidak ada duplikasi kejadian. |
| UF-012 | Operator memasukkan skor volleyball yang belum memenuhi syarat set selesai. | Set tidak difinalisasi. |
| UF-013 | Pertandingan final disimpan. | Hasil, audit, dan kalkulasi turunan konsisten. |
| UF-014 | Hasil final dikoreksi dengan alasan dan permission sah. | Before/after tercatat dan data turunan dibangun ulang. |
| UF-015 | Koreksi mengubah pemenang bracket yang sudah dimainkan. | Perubahan ditahan untuk review admin. |
| UF-016 | Assignment operator dicabut saat sesi aktif. | Request selanjutnya ditolak. |
| UF-017 | Polling publik gagal sesaat. | UI menunjukkan data terakhir dan status koneksi; tidak menampilkan data palsu. |
| UF-018 | Klasemen gagal dihitung. | Status error/pending dapat diketahui dan proses dapat diulang. |
| UF-019 | Visitor submit tim, kontak privat dan roster valid pada pendaftaran terbuka. | Pending atomik, tanpa master/peserta resmi; respons tanpa kontak. |
| UF-020 | Submit pada kompetisi private/tertutup, input invalid, spam, atau retry. | Penolakan aman, validasi server/rate limit; retry tidak duplikat. |
| UF-021 | Admin scoped approve setelah pemeriksaan duplikasi. | Master dihubungkan/dibuat tanpa merge otomatis; peserta/roster dan audit tersimpan atomik. |
| UF-022 | Admin scoped reject pending dengan alasan. | Rejected dan audit tersimpan; tidak muncul peserta/master/roster aktif. |
| UF-023 | Admin lintas event atau operator mencoba review/kontak. | Ditolak tanpa membocorkan pengajuan/kontak. |
| UF-024 | Visitor mencoba baca status via telepon/ID, edit pengajuan/roster, atau PDF. | Ditolak; tidak tersedia akses mandiri. |
| UF-025 | Admin koreksi tanpa verifikasi kontak atau dua admin review bersamaan. | Koreksi ditolak; keputusan concurrent tidak tertimpa, approval tidak duplikat. |
| UF-026 | Admin scoped/operator assigned dengan permission DSP eksplisit menyimpan dan ekspor. | DSP dan PDF memuat inti/cadangan, nama, nomor, posisi; tanpa kontak privat. |
| UF-027 | DSP berisi pemain ineligible/lintas tim/kompetisi, ganda, inti sekaligus cadangan, atau melebihi batas. | Ditolak tanpa perubahan parsial. |
| UF-028 | Operator tanpa permission manage/export, scope salah, assignment revoked/expired memanggil endpoint langsung. | Aksi/unduh ditolak; izin skor tidak cukup. |
| UF-029 | Roster/form berubah setelah DSP disimpan, lalu PDF diunduh. | PDF memakai versi DSP tersimpan, waktu pembaruan/cetak; data hilang ditandai belum ditetapkan. |
| UF-030 | Render PDF gagal. | Feedback gagal dan retry tersedia; DSP tidak berubah; file tidak dipublikasikan. |

## 16. Asumsi dan Keputusan Terbuka

1. Bahasa antarmuka awal adalah Bahasa Indonesia.
2. Zona waktu default adalah `Asia/Jakarta`, namun waktu disimpan dan ditampilkan dengan penanganan timezone yang konsisten.
3. Pendaftaran tim tanpa akun dengan kontak privat dan roster awal termasuk MVP. Pengajuan pending wajib review admin; setelah submit hanya admin berwenang melakukan koreksi setelah verifikasi kontak. Akun tim, edit mandiri, dan status publik tidak termasuk MVP.
4. Approval roster, deadline pendaftaran, dan pengecualian transfer pemain diaktifkan sesuai regulasi kompetisi.
5. WebSocket bukan syarat MVP; polling menjadi baseline.
6. Format MVP yang diprioritaskan adalah group stage/round robin dasar dan single elimination.
7. DSP inti/cadangan dan PDF wajib tersedia pada MVP; kewajiban DSP lengkap sebelum kickoff, batas jumlah, durasi, pergantian, akumulasi foul, dan statistik lanjutan mengikuti regulasi sport/competition.
8. Kebijakan publikasi data profil pemain dan foto harus disetujui penyelenggara.

## 17. Definition of Done

User Flow v1.0 dapat dianggap siap menjadi acuan implementasi setelah:

- [ ] Pemilik produk menyetujui alur Super Admin, Event Admin, Operator, dan Public Visitor.
- [ ] Permission matrix sudah dipetakan ke setiap aksi sensitif.
- [ ] Transisi status Event, Competition, Registration, Roster, dan Match disepakati.
- [ ] Flow koreksi hasil dan dampak bracket disetujui.
- [ ] Registrasi tanpa akun, review/rejection, privasi kontak, dan larangan edit/status publik diuji.
- [ ] DSP dan PDF MVP diuji untuk admin scoped/operator assigned dengan permission eksplisit, termasuk akses langsung ditolak.
- [ ] Ketentuan roster/lineup dan publikasi data pemain dikonfirmasi.
- [ ] Skenario uji user flow dipakai sebagai dasar feature test.

---

## 18. Riwayat Versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 21 November 2026 | Dokumen user flow awal berdasarkan PRD v1.1 dan dokumen arsitektur pendukung. |
