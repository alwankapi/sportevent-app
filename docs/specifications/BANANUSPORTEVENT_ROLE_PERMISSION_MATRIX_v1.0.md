# BANANUSPORTEVENT — Role & Permission Matrix

**Dokumen:** Role & Permission Matrix  
**Versi:** 1.0  
**Status:** Draft untuk review dan persetujuan  
**Basis:** `BANANUSPORTEVENT_PRD_v1.1.md`, `BANANUSPORTEVENT_SYSTEM_ARCHITECTURE_v1.0.md`, `BANANUSPORTEVENT_DATABASE_ERD_v1.0.md`, dan `BANANUSPORTEVENT_DATABASE_DICTIONARY_v1.0.md`  
**Tanggal:** 20 November 2026

---

## 1. Tujuan

Dokumen ini menetapkan siapa yang boleh melihat, membuat, mengubah, menerbitkan, mengoperasikan, mengoreksi, dan mengarsipkan data di BANANUSPORTEVENT.

Aplikasi menggunakan **Role-Based Access Control (RBAC) ditambah scope assignment**. Role menjawab *tindakan apa yang boleh dilakukan*, sedangkan assignment menjawab *data event atau pertandingan mana yang boleh diakses*.

Matriks ini menjadi acuan untuk:

- Seeder role dan permission Laravel.
- Middleware, Gate, dan Laravel Policy.
- Navigasi dan tombol pada dashboard.
- Query scope untuk membatasi data.
- Feature test otorisasi.
- Audit log untuk tindakan sensitif.

Menyembunyikan menu atau tombol pada frontend **tidak** dianggap sebagai kontrol keamanan. Setiap request tetap wajib diperiksa di backend.

## 2. Prinsip Otorisasi

1. **Deny by default:** akses ditolak kecuali permission dan scope sama-sama valid.
2. **Least privilege:** pengguna hanya memperoleh akses minimum yang dibutuhkan untuk tugasnya.
3. **Global identity, contextual access:** akun pengguna bersifat global; kewenangan Event Admin dan Operator berasal dari assignment.
4. **Explicit scope:** Event Admin dibatasi ke event yang ditugaskan; Operator dibatasi ke pertandingan yang ditugaskan.
5. **Server-side enforcement:** seluruh operasi baca dan tulis administratif diperiksa di backend.
6. **No privilege escalation:** pengguna tidak dapat menaikkan role atau permission miliknya sendiri.
7. **Auditable sensitive actions:** perubahan role, assignment, skor, hasil final, regulasi, dan penyesuaian klasemen wajib tercatat.
8. **Business rules remain mandatory:** Super Admin pun tidak boleh melewati validasi domain seperti validasi skor, relasi kompetisi, atau integritas data.
9. **Public data only:** pengunjung anonim hanya dapat membaca data yang memang sudah dipublikasikan, dengan pengecualian submit pendaftaran tim tanpa akun pada kompetisi yang membuka pendaftaran.
10. **Revocation takes effect immediately:** assignment yang dicabut atau kedaluwarsa tidak boleh tetap memberi akses melalui session lama.

## 3. Role dan Scope

BANANUSPORTEVENT menggunakan tiga role internal utama. Public Visitor bukan role administratif dan tidak memerlukan akun.

| Role | Scope | Cara pemberian | Ruang akses |
|---|---|---|---|
| `super_admin` | Platform | `user_roles` | Seluruh event, master data, pengguna, role/permission, konfigurasi platform, dan audit global. |
| `event_admin` | Event | `event_user_assignments` | Hanya event yang memiliki assignment aktif untuk pengguna tersebut. |
| `match_operator` | Match | `match_user_assignments` | Hanya pertandingan yang memiliki assignment aktif untuk pengguna tersebut. |
| Public Visitor | Publik | Tanpa login | Informasi published dan submit pendaftaran tim tanpa akun; bukan akses edit/status pengajuan. |

### 3.1 Super Admin

Super Admin mengelola platform secara keseluruhan. Hak akses global diberikan melalui `user_roles` dengan role yang memiliki `scope = platform`.

Tanggung jawab:

- Mengelola akun internal, role, dan katalog permission.
- Membuat, mengubah, menerbitkan, menyelesaikan, dan mengarsipkan event.
- Mengelola master cabang olahraga dan konfigurasi global.
- Melihat serta mengelola seluruh kompetisi, peserta, pertandingan, dan data turunan.
- Menetapkan Event Admin dan mengelola assignment event.
- Mengelola audit global dan melakukan tindakan koreksi yang diizinkan.

Super Admin tetap wajib mengikuti validasi, transaksi database, dan audit trail. Hak global bukan izin untuk menghapus jejak atau memanipulasi data tanpa catatan.

### 3.2 Event Admin

Event Admin ditugaskan ke satu atau beberapa event melalui `event_user_assignments`.

Tanggung jawab:

- Mengelola informasi event dalam batas permission yang diberikan.
- Mengatur kompetisi, regulasi, grup, peserta, roster, venue, dan jadwal.
- Mengelola penugasan Match Operator pada pertandingan di event tersebut.
- Melihat hasil, klasemen, bracket, statistik, dan audit event.
- Mengelola publikasi informasi event sesuai permission.
- Review pengajuan publik pending, koreksi setelah verifikasi kontak, serta kelola dan ekspor PDF DSP dalam event assigned sesuai permission.

Event Admin tidak otomatis memperoleh akses ke event lain, meskipun ia mengelola event lain pada akun yang sama. Setiap resource harus divalidasi berdasarkan `event_id` yang terhubung dengan assignment aktif.

### 3.3 Match Operator / Scorekeeper

Operator ditugaskan ke pertandingan tertentu melalui `match_user_assignments`.

Tanggung jawab:

- Melihat informasi operasional pertandingan yang ditugaskan.
- Memulai, menjeda, melanjutkan, dan menyelesaikan pertandingan sesuai kewenangan.
- Memperbarui skor, kejadian, dan skor setiap set volleyball.
- Melihat roster/lineup yang relevan untuk pertandingan.
- Mengelola DSP dan mengunduh PDF hanya dengan permission eksplisit masing-masing dan assignment pertandingan aktif; bukan izin mengubah roster kompetisi.
- Melihat aktivitas operasional sendiri.

Operator tidak berwenang mengubah event, kompetisi, peserta, roster, venue, jadwal, assignment pengguna, atau hasil final yang telah dikunci, kecuali terdapat permission khusus yang disetujui dan dicatat.

### 3.4 Public Visitor

Pengunjung publik tidak memiliki akses dashboard atau data internal. Endpoint baca publik hanya mengembalikan data published dan field aman. Pengecualian tulis publik hanya submit pendaftaran tanpa akun: identitas tim, kontak privat penanggung jawab, roster awal, dan persetujuan pemberitahuan privasi. Tidak ada akses membaca pengajuan, pencarian status berdasarkan telepon, edit mandiri, atau PDF DSP publik.

### 3.5 Technical Administrator

Technical Administrator disebut dalam PRD sebagai tanggung jawab operasional infrastruktur, bukan role bisnis bawaan aplikasi. Akses server, Docker, CI/CD, database backup, secret, dan monitoring dikelola melalui akun/credential infrastruktur yang terpisah.

Jangan otomatis memberi Technical Administrator role `super_admin`. Apabila kelak dibutuhkan peran teknis di dalam aplikasi, definisikan sebagai role baru dengan scope dan permission minimum.

---

## 4. Arti Notasi Matriks

| Notasi | Arti |
|---|---|
| **A** | Diizinkan pada scope role tersebut. |
| **C** | Conditional: hanya jika permission granular tersedia dan scope assignment valid; kondisi tambahan ditulis pada kolom catatan. |
| **R** | Read-only. |
| **O** | Hanya data/aktivitas milik sendiri atau pertandingan yang ditugaskan. |
| **P** | Hanya data yang sudah dipublikasikan. |
| **—** | Tidak diizinkan. |

`A` tidak menghapus kewajiban validasi, audit, dan aturan bisnis.

## 5. Ringkasan Hak Akses per Modul

| Modul / Tindakan | Super Admin | Event Admin | Match Operator | Public Visitor |
|---|:---:|:---:|:---:|:---:|
| Dashboard platform | A | — | — | — |
| Dashboard event | A | A: event assigned | R: match assigned | — |
| Kelola akun pengguna | A | — | — | — |
| Kelola role dan permission | A | — | — | — |
| Master cabang olahraga | A | R | R terbatas | P |
| Buat dan kelola event | A | C: event assigned | — | — |
| Publikasi event | A | C: event assigned | — | — |
| Kelola kompetisi dan aturan | A | A: event assigned | R terbatas | P |
| Kelola tim global | A | C: hanya untuk kebutuhan event; tidak mengubah identitas global tanpa izin | R terbatas | P |
| Kelola pemain global | A | C: hanya untuk kebutuhan event; tidak mengubah identitas global tanpa izin | R terbatas | P |
| Submit pendaftaran tim tanpa akun | A | A | — | C: kompetisi published, pendaftaran terbuka, validasi dan rate limit |
| Review/koreksi pengajuan dan kontak privat | A | C: permission + event assigned | — | — |
| Kelola peserta resmi kompetisi | A | A: event assigned | — | P: peserta disetujui dan dipublikasikan |
| Kelola DSP per pertandingan | A | C: `match_lineups.manage` + event assigned | C: `match_lineups.manage` + match assigned | — |
| Unduh PDF DSP | A | C: `match_lineups.export_pdf` + event assigned | C: `match_lineups.export_pdf` + match assigned | — |
| Kelola roster kompetisi | A | A: event assigned | R untuk match assigned | P |
| Kelola grup dan stage | A | A: event assigned | R untuk match assigned | P |
| Kelola venue | A | A: event assigned | R untuk match assigned | P |
| Kelola jadwal pertandingan | A | A: event assigned | R untuk match assigned | P |
| Kelola assignment operator | A | A: hanya pertandingan di event assigned | — | — |
| Mulai / jeda / lanjut pertandingan | A | C: permission match operation | C: match assigned | P: status saja |
| Input skor dan kejadian | A | C: permission match score + event scope | C: match assigned | P: hasil/status saja |
| Input skor set volleyball | A | C: permission match score + event scope | C: match assigned | P: skor set yang dipublikasikan |
| Selesaikan pertandingan | A | C: permission match finish + event scope | C: match assigned | P: hasil final saja |
| Koreksi hasil final | A: alasan dan audit wajib | C: permission khusus + alasan dan audit | — secara default | — |
| Kelola bracket | A | A: event assigned | R untuk match assigned | P |
| Lihat klasemen dan statistik | A | A: event assigned | R terbatas | P |
| Rebuild klasemen | A | C: permission khusus | — | — |
| Penyesuaian poin manual | A: aturan + audit | C: permission khusus + alasan + audit | — | — |
| Lihat audit log | A: global | A: event assigned | O: aktivitas sendiri/terbatas | — |
| Pengaturan platform | A | — | — | — |

**Kebijakan default:** Event Admin tidak otomatis dapat mengoperasikan skor hanya karena ditugaskan ke event. Permission skor/operasi harus diberikan pada konfigurasi role dan assignment scope tetap harus valid. Operator hanya dapat melakukan aksi pertandingan jika memiliki assignment aktif ke pertandingan tersebut.

---

## 6. Katalog Permission Granular

Kode permission bersifat stabil dan digunakan oleh backend. Label yang terlihat di UI boleh berubah tanpa mengubah kode.

### 6.1 Platform & Identity Management

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `platform.dashboard.view` | Melihat dashboard platform. | platform | Super Admin |
| `users.view` | Melihat daftar akun internal. | platform | Super Admin |
| `users.create` | Membuat akun internal. | platform | Super Admin |
| `users.update` | Mengubah profil/status akun internal. | platform | Super Admin |
| `users.deactivate` | Menonaktifkan akun. | platform | Super Admin |
| `users.assign_platform_role` | Memberi/mencabut role platform. | platform | Super Admin |
| `roles.view` | Melihat definisi role. | platform | Super Admin |
| `roles.manage` | Membuat/memperbarui role. | platform | Super Admin |
| `permissions.view` | Melihat katalog permission. | platform | Super Admin |
| `permissions.manage` | Mengatur katalog dan mapping role-permission. | platform | Super Admin |
| `activity_logs.view_global` | Melihat audit log seluruh platform. | platform | Super Admin |

**Catatan:** pengubahan permission berpotensi mengubah akses banyak pengguna. Aktivitas ini wajib diaudit dan sebaiknya memerlukan konfirmasi ulang kredensial atau MFA jika MFA diaktifkan.

### 6.2 Global Sports Master

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `sports.view` | Melihat master cabang olahraga. | platform | Super Admin, Event Admin (read), Operator (read terbatas) |
| `sports.create` | Membuat cabang olahraga. | platform | Super Admin |
| `sports.update` | Mengubah master cabang olahraga. | platform | Super Admin |
| `sports.deactivate` | Menonaktifkan cabang olahraga untuk pendaftaran baru. | platform | Super Admin |

Cabang olahraga yang sudah dipakai oleh kompetisi historis tidak boleh dihapus secara fisik. Gunakan status aktif/nonaktif.

### 6.3 Event Management

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `events.view_all` | Melihat seluruh event di platform. | platform | Super Admin |
| `events.create` | Membuat event. | platform | Super Admin |
| `events.update` | Mengubah detail event. | event | Super Admin, Event Admin |
| `events.settings.manage` | Mengubah pengaturan event. | event | Super Admin, Event Admin |
| `events.publish` | Menerbitkan event. | event | Super Admin; Event Admin jika diberikan |
| `events.unpublish` | Menarik publikasi event. | event | Super Admin; Event Admin jika diberikan |
| `events.complete` | Menandai event selesai. | event | Super Admin; Event Admin jika diberikan |
| `events.archive` | Mengarsipkan event. | platform/event | Super Admin |
| `events.assignment.manage` | Menetapkan Event Admin pada event. | platform | Super Admin |
| `events.assignment.view` | Melihat daftar admin event. | event | Super Admin, Event Admin |
| `activity_logs.view_event` | Melihat audit log event. | event | Super Admin, Event Admin |

Event Admin hanya dapat menjalankan permission di atas pada event yang memiliki assignment aktif.

### 6.4 Competition, Rules, dan Stage

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `competitions.view` | Melihat kompetisi. | event | Super Admin, Event Admin; Operator read terbatas |
| `competitions.create` | Membuat kompetisi. | event | Super Admin, Event Admin |
| `competitions.update` | Mengubah detail kompetisi. | event | Super Admin, Event Admin |
| `competitions.publish` | Menerbitkan halaman kompetisi. | event | Super Admin; Event Admin jika diberikan |
| `competitions.manage_rules` | Mengubah regulasi dan tie-break. | event | Super Admin, Event Admin |
| `competitions.manage_stages` | Mengelola fase, grup, dan struktur kompetisi. | event | Super Admin, Event Admin |
| `competitions.close` | Menutup kompetisi. | event | Super Admin; Event Admin jika diberikan |

Perubahan regulasi yang berpengaruh pada hasil pertandingan yang telah dimulai/selesai harus ditolak atau melalui prosedur perubahan khusus yang diaudit. Jangan menghitung ulang data historis dengan aturan baru secara diam-diam.

### 6.5 Teams, Players, Registration, dan Roster

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `teams.view` | Melihat tim. | event/platform | Super Admin, Event Admin; Operator read terbatas |
| `teams.create_global` | Membuat identitas tim global. | platform | Super Admin |
| `teams.update_global` | Mengubah identitas tim global. | platform | Super Admin |
| `teams.manage_event_profile` | Mengubah profil tim untuk konteks event jika disediakan. | event | Super Admin, Event Admin |
| `players.view` | Melihat pemain. | event/platform | Super Admin, Event Admin; Operator read terbatas |
| `players.create_global` | Membuat identitas pemain global. | platform | Super Admin |
| `players.update_global` | Mengubah identitas pemain global. | platform | Super Admin |
| `players.manage_event_profile` | Mengubah informasi event-specific pemain jika disediakan. | event | Super Admin, Event Admin |
| `registrations.view` | Membaca pengajuan dan kontak privat untuk review. | competition/event | Super Admin, Event Admin |
| `registrations.review` | Menyetujui/menolak pengajuan pending dengan alasan dan audit. | competition/event | Super Admin, Event Admin |
| `registrations.update` | Koreksi pengajuan setelah verifikasi kontak, dengan audit. | competition/event | Super Admin, Event Admin |
| `team_competitions.manage` | Mendaftarkan/mengeluarkan tim dari kompetisi. | competition/event | Super Admin, Event Admin |
| `competition_rosters.view` | Melihat roster kompetisi. | competition/event | Super Admin, Event Admin; Operator read match assigned |
| `competition_rosters.manage` | Menambah/mengubah/menghapus pendaftaran pemain pada roster. | competition/event | Super Admin, Event Admin |
| `competition_rosters.lock` | Mengunci roster sesuai deadline/aturan kompetisi. | competition/event | Super Admin; Event Admin jika diberikan |
| `match_lineups.view` | Melihat lineup pertandingan. | match | Super Admin, Event Admin; Operator match assigned |
| `match_lineups.manage` | Mengelola DSP inti/cadangan, nama, nomor punggung, posisi tersimpan per pertandingan. | match/event | Super Admin, Event Admin sesuai event; Operator hanya dengan permission eksplisit + match assigned |
| `match_lineups.export_pdf` | Mengunduh PDF DSP dari versi tersimpan tanpa kontak privat. | match/event | Super Admin, Event Admin sesuai event; Operator hanya dengan permission eksplisit + match assigned |

**Pemisahan data wajib:** `teams` dan `players` adalah identitas global; `competition_rosters` adalah hubungan pemain dengan tim pada kompetisi; `match_lineups` adalah susunan pemain pada satu pertandingan. Permission mengubah satu lapisan tidak otomatis memberi hak mengubah lapisan lain.

**Batas registrasi:** submit publik membuat pengajuan pending dan roster awal terpisah, bukan master/peserta resmi. Approval memeriksa duplikasi lalu menghubungkan atau membuat master dan peserta/roster secara transaksional; izin review tidak memberi hak edit master global bebas. Tidak ada merge otomatis berdasarkan nama/kontak. Rejection menyimpan alasan dan audit tanpa membentuk peserta resmi. Kontak hanya untuk admin berwenang, bukan operator; nomor kontak bukan bukti kepemilikan.

**Batas DSP:** pemain wajib eligible dari roster tim peserta pertandingan, tanpa duplikasi atau rangkap inti/cadangan, jumlah sesuai regulasi. PDF MVP memakai snapshot tersimpan, mencantumkan event/kompetisi, pertandingan, tim, jadwal/venue bila tersedia, waktu cetak dan pembaruan DSP; data hilang ditandai belum ditetapkan. Setiap unduh memeriksa permission + scope; file bukan tautan publik.

### 6.6 Groups, Venues, dan Schedule

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `groups.view` | Melihat grup. | competition/event | Super Admin, Event Admin; Operator read terbatas |
| `groups.manage` | Membuat/mengubah grup dan penempatan tim. | competition/event | Super Admin, Event Admin |
| `venues.view` | Melihat venue. | event | Super Admin, Event Admin; Operator read terbatas |
| `venues.manage` | Mengelola venue dan ketersediaannya. | event | Super Admin, Event Admin |
| `matches.view_event` | Melihat semua pertandingan event. | event | Super Admin, Event Admin |
| `matches.view_assigned` | Melihat pertandingan yang ditugaskan. | match | Match Operator |
| `matches.create` | Membuat pertandingan. | event | Super Admin, Event Admin |
| `matches.schedule.update` | Mengubah waktu, venue, peserta, dan fase pertandingan. | event | Super Admin, Event Admin |
| `matches.schedule.publish` | Menerbitkan jadwal. | event | Super Admin, Event Admin |
| `matches.cancel` | Membatalkan pertandingan. | event | Super Admin; Event Admin jika diberikan |
| `matches.postpone` | Menunda pertandingan. | event | Super Admin, Event Admin |
| `matches.assignment.manage` | Menetapkan/mencabut petugas pertandingan. | event/match | Super Admin, Event Admin pada event assigned |

Sebelum membuat atau mengubah jadwal, sistem wajib memeriksa bentrok tim, venue, waktu, status pertandingan, dan relasi kompetisi.

### 6.7 Match Operations & Scorekeeping

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `matches.operate.start` | Memulai pertandingan. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.operate.pause` | Menjeda pertandingan. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.operate.resume` | Melanjutkan pertandingan. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.score.update` | Memperbarui skor utama. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.events.create` | Mencatat kejadian pertandingan. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.events.update` | Memperbaiki kejadian pertandingan yang belum terkunci. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.events.delete` | Menghapus kejadian yang salah sebelum hasil dikunci. | match | Super Admin; Match Operator assigned hanya jika diperbolehkan dan diaudit |
| `matches.set_scores.update` | Memperbarui skor per set volleyball. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.operate.finish` | Menyelesaikan pertandingan. | match | Super Admin; Match Operator assigned; Event Admin jika diberikan |
| `matches.result.confirm` | Mengonfirmasi hasil untuk dikunci. | match | Super Admin; Match Operator assigned sesuai alur kompetisi |
| `matches.result.correct` | Mengoreksi hasil yang sudah final. | match | Super Admin; Event Admin hanya jika permission secara eksplisit diberikan |
| `matches.result.reopen` | Membuka kembali pertandingan yang sudah selesai. | match | Super Admin saja untuk MVP |
| `matches.audit.view` | Melihat riwayat perubahan pertandingan. | match | Super Admin, Event Admin pada event assigned; Operator aktivitas sendiri/terbatas |

**Aturan default yang direkomendasikan:**

- Operator hanya dapat mengubah pertandingan dengan assignment `active`.
- Assignment harus valid pada saat request diproses, bukan hanya saat login.
- Skor dan kejadian disimpan melalui service transaksional.
- Aksi start, pause, resume, finish, dan koreksi harus memvalidasi status pertandingan.
- Perubahan hasil final membutuhkan alasan koreksi dan audit before/after.
- Operator tidak dapat mengoreksi hasil final secara default.
- Jika dua operator mengubah pertandingan yang sama, gunakan row lock atau optimistic concurrency/version check untuk mencegah lost update.

### 6.8 Standings, Bracket, dan Statistics

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `standings.view` | Melihat klasemen. | competition/event | Super Admin, Event Admin; Operator read terbatas; Public P |
| `standings.rebuild` | Membangun ulang klasemen dari hasil valid. | competition/event | Super Admin; Event Admin jika diberikan |
| `standings.adjustments.create` | Membuat penyesuaian poin manual. | competition/event | Super Admin; Event Admin jika diberikan |
| `standings.adjustments.approve` | Menyetujui penyesuaian poin manual. | competition/event | Super Admin saja untuk MVP |
| `brackets.view` | Melihat bracket. | competition/event | Super Admin, Event Admin; Public P |
| `brackets.manage` | Mengelola struktur bracket dan seed. | competition/event | Super Admin, Event Admin |
| `statistics.view` | Melihat statistik tim dan pemain. | competition/event | Super Admin, Event Admin; Operator read terbatas; Public P |
| `statistics.recalculate` | Menghitung ulang statistik turunan. | competition/event | Super Admin; Event Admin jika diberikan |

Klasemen dan statistik merupakan data turunan dari hasil pertandingan yang valid. Penyesuaian manual harus disimpan sebagai entitas terpisah, memiliki alasan, aktor, waktu, dan approval jika kebijakan mengharuskannya.

### 6.9 Audit & Reporting

| Permission code | Deskripsi | Scope | Default role |
|---|---|---|---|
| `activity_logs.view_global` | Melihat audit seluruh platform. | platform | Super Admin |
| `activity_logs.view_event` | Melihat audit dalam event assigned. | event | Super Admin, Event Admin |
| `activity_logs.view_own` | Melihat aktivitas yang dilakukan sendiri. | user | Match Operator |
| `reports.view_global` | Melihat laporan lintas event. | platform | Super Admin |
| `reports.view_event` | Melihat laporan event. | event | Super Admin, Event Admin |
| `reports.export` | Mengekspor laporan yang dapat diakses. | sesuai scope data | Super Admin, Event Admin pada event assigned |

`reports.export` adalah katalog untuk ekspor laporan lanjutan, bukan pengganti `match_lineups.export_pdf` yang wajib pada MVP.

Export wajib menerapkan filter scope yang sama dengan halaman sumber. File export tidak boleh menjadi jalur bypass authorization.

### 6.10 Akses Publik dan Pengecualian Submit

Public Visitor tidak menggunakan role internal. Akses publik dilakukan melalui route/controller/query publik yang secara default hanya mengambil data dengan status publikasi yang valid.

| Public resource | Akses |
|---|---|
| Event published | Read |
| Event draft/unpublished/archived privat | No access |
| Kompetisi published | Read |
| Jadwal yang dipublikasikan | Read |
| Live score yang boleh ditampilkan | Read |
| Hasil final yang dipublikasikan | Read |
| Klasemen dan bracket publik | Read |
| Profil tim/pemain publik | Read untuk field publik saja |
| Form pendaftaran kompetisi published dan terbuka | Submit tanpa akun; validasi server, CSRF, rate limit, idempotency/retry aman |
| Pengajuan, kontak penanggung jawab, status pengajuan, edit mandiri, PDF DSP | No access |
| Data akun, assignment, audit, dan konfigurasi internal | No access |

---

## 7. Assignment dan Scope Enforcement

### 7.1 Platform Scope

Super Admin harus memiliki:

- Role dengan `scope = platform`.
- Relasi aktif pada `user_roles`.
- Permission yang sesuai.

Pemeriksaan harus dilakukan pada seluruh endpoint platform.

### 7.2 Event Scope

Event Admin harus memenuhi semua kondisi berikut:

1. User terautentikasi dan aktif.
2. Memiliki assignment pada `event_user_assignments` untuk `event_id` resource.
3. Assignment berstatus `active`.
4. Waktu sekarang berada dalam rentang `starts_at`/`ends_at` jika diisi.
5. Role assignment memiliki scope `event`.
6. Role memiliki permission yang diminta.
7. Resource benar-benar berada di event tersebut, termasuk saat diakses melalui nested relation.

Contoh validasi: Event Admin yang ditugaskan ke Event A tidak boleh membaca atau mengubah kompetisi, tim pendaftaran, jadwal, atau audit Event B dengan mengganti ID pada URL/request.

### 7.3 Match Scope

Match Operator harus memenuhi semua kondisi berikut:

1. User terautentikasi dan aktif.
2. Memiliki assignment aktif pada `match_user_assignments` untuk pertandingan yang diminta.
3. Role assignment memiliki scope `match`.
4. Role memiliki permission untuk aksi tersebut.
5. Pertandingan berada dalam status yang mengizinkan aksi.
6. Aksi dan perubahan data sesuai regulasi cabang olahraga.

Operator dapat melihat informasi kompetisi/tim/roster yang diperlukan untuk menjalankan pertandingan, tetapi akses tersebut bersifat read-only dan diturunkan dari match assignment yang valid.

### 7.4 Assignment Revocation dan Expiry

- Pencabutan assignment memperbarui status menjadi `revoked`; jangan menghapus histori assignment.
- Assignment yang berakhir menjadi tidak aktif berdasarkan waktu.
- Semua request baru harus memeriksa status terkini dari database/cache yang tervalidasi.
- Cache permission harus di-invalidate saat role, permission, atau assignment berubah.
- Session pengguna boleh tetap aktif, tetapi hak akses yang sudah dicabut tidak boleh tetap berlaku.

### 7.5 Multiple Roles

Satu user dapat:

- Menjadi Event Admin pada Event A.
- Menjadi Event Admin pada Event B.
- Menjadi Match Operator pada pertandingan lain.

Hak akses dihitung berdasarkan role dan scope yang sedang digunakan oleh resource. Jangan menggabungkan assignment dari Event A untuk memberi akses ke Event B.

Jika user memiliki beberapa assignment untuk resource yang sama, permission yang efektif adalah gabungan permission yang secara eksplisit diberikan pada assignment valid tersebut, tetapi tidak boleh memperluas scope data.

---

## 8. Aturan Delegasi dan Administrasi

| Aksi | Pelaksana | Ketentuan |
|---|---|---|
| Membuat akun internal | Super Admin | Email/username unik, akun tercatat. |
| Menonaktifkan akun | Super Admin | Assignment tetap disimpan untuk histori; akses dihentikan. |
| Menetapkan Super Admin | Super Admin berwenang | Wajib audit; lindungi agar tidak terjadi penguncian seluruh platform. |
| Menetapkan Event Admin | Super Admin | Assignment menunjuk event spesifik. |
| Mencabut Event Admin | Super Admin | Status assignment menjadi `revoked`. |
| Menetapkan Match Operator | Super Admin atau Event Admin dengan permission | Event Admin hanya dapat menetapkan untuk pertandingan dalam event assigned. |
| Mencabut Match Operator | Super Admin atau Event Admin dengan permission | Hanya assignment dalam lingkup event yang dikelola. |
| Memberikan permission baru ke role | Super Admin | Tidak boleh dilakukan oleh Event Admin atau Operator. |
| Mengubah permission diri sendiri | Tidak diizinkan | Perubahan role/permission harus dilakukan oleh admin lain yang berwenang. |

### 8.1 Guardrails Administratif

- Jangan izinkan user menghapus atau menonaktifkan satu-satunya Super Admin aktif tanpa proses pengganti yang tervalidasi.
- Role Super Admin tidak dapat ditetapkan oleh Event Admin.
- Event Admin tidak dapat menetapkan Event Admin lain kecuali kebijakan platform kelak secara eksplisit mengizinkannya.
- Event Admin hanya dapat menugaskan petugas ke pertandingan di event yang menjadi scope-nya.
- Operator tidak dapat mengubah assignment dirinya sendiri.
- Perubahan role, permission, assignment, dan status akun harus tercatat dalam audit log.
- Penghapusan permanen role/permission yang telah digunakan tidak dianjurkan; gunakan status nonaktif dan pertahankan referensi historis.

---

## 9. Alur Pemeriksaan Authorization

### 9.1 Alur umum request administratif

```mermaid
flowchart TD
    A[Request masuk] --> B{Sudah login?}
    B -- Tidak --> X[401 / Redirect Login]
    B -- Ya --> C{Akun aktif?}
    C -- Tidak --> Y[403 / Account Disabled]
    C -- Ya --> D{Role memiliki permission?}
    D -- Tidak --> Z[403 Forbidden]
    D -- Ya --> E{Scope assignment valid?}
    E -- Tidak --> Z
    E -- Ya --> F{Resource dan status valid?}
    F -- Tidak --> G[Validation / Not Found]
    F -- Ya --> H[Eksekusi Service]
    H --> I[Audit jika tindakan sensitif]
    I --> J[Response]
```

### 9.2 Contoh: Event Admin mengubah jadwal

1. Auth middleware memastikan akun aktif.
2. Policy memeriksa `matches.schedule.update`.
3. Event assignment aktif diperiksa untuk event pertandingan.
4. Sistem memastikan pertandingan berada pada event yang sama.
5. Domain service memeriksa konflik tim dan venue.
6. Perubahan disimpan dalam transaksi.
7. Activity log mencatat aktor dan perubahan penting.

### 9.3 Contoh: Operator mengubah skor

1. Auth middleware memastikan akun aktif.
2. Policy memeriksa `matches.score.update`.
3. Match assignment aktif diperiksa untuk pertandingan yang diminta.
4. Sistem memvalidasi status pertandingan.
5. Sport-specific service memvalidasi perubahan skor.
6. Transaction/row lock atau concurrency check mencegah update tertimpa.
7. Skor dan audit disimpan.
8. Broadcast/polling memperbarui tampilan publik hanya setelah transaksi berhasil.

---

## 10. Audit Wajib untuk Tindakan Sensitif

Audit minimum untuk tindakan berikut:

| Tindakan | Data yang dicatat |
|---|---|
| Login gagal/aktivitas keamanan penting | User jika diketahui, IP/metadata sesuai kebijakan, waktu, hasil. |
| Perubahan status akun | Aktor, target user, nilai sebelum/sesudah, alasan bila relevan. |
| Perubahan role/permission | Aktor, target, permission/role sebelum-sesudah. |
| Pembuatan/pencabutan assignment | Aktor, user penerima, event/match, role, masa berlaku, status. |
| Perubahan regulasi kompetisi | Nilai aturan sebelum/sesudah, kompetisi, aktor, waktu, alasan. |
| Review/koreksi pengajuan | Aktor admin, pengajuan, status sebelum/sesudah, alasan keputusan, waktu; bukti verifikasi kontak untuk koreksi, tanpa menyalin kontak privat ke log umum. |
| Submit pengajuan publik | Aktor anonim, pengajuan, waktu, persetujuan pemberitahuan privasi dan metadata minimum; tanpa mengungkap kontak. |
| Ekspor PDF DSP | Aktor, match, versi/waktu pembaruan DSP, waktu cetak; tanpa kontak privat. |
| Perubahan roster dan lineup | Pemain/tim, kompetisi/match, nilai sebelum/sesudah, aktor. |
| Perubahan jadwal/venue/peserta | Nilai sebelum/sesudah, alasan jika relevan, aktor. |
| Input skor/kejadian | Skor/kejadian sebelum-sesudah, match, aktor, waktu. |
| Finish/reopen pertandingan | Status sebelum-sesudah, aktor, alasan jika diperlukan. |
| Koreksi hasil final | Nilai lama/baru, alasan wajib, aktor, waktu, dampak recalculation. |
| Penyesuaian klasemen | Nilai adjustment, alasan, pembuat, penyetuju, waktu. |
| Export laporan sensitif | User, scope export, jenis data, waktu. |

Audit log tidak boleh bisa diubah melalui antarmuka pengguna biasa. Retensi dan akses audit harus mengikuti kebijakan operasional platform.

---

## 11. Penanganan Penolakan Akses

Gunakan respons yang konsisten:

| Kondisi | Respons yang disarankan |
|---|---|
| Belum login pada route internal | `401 Unauthorized` atau redirect ke login. |
| Akun nonaktif | `403 Forbidden` dengan pesan akun tidak aktif. |
| Permission tidak dimiliki | `403 Forbidden`. |
| Resource tidak berada dalam scope | `404 Not Found` dapat digunakan untuk mengurangi kebocoran keberadaan resource. |
| Assignment dicabut/kedaluwarsa | `403` atau `404` sesuai kebijakan route; jangan tampilkan data. |
| Status pertandingan tidak mengizinkan aksi | `409 Conflict` atau validation response yang sesuai. |
| Data input tidak valid | `422 Unprocessable Entity`. |

Pesan publik tidak boleh membocorkan nama event privat, email pengguna, struktur internal, atau detail permission.

---

## 12. Panduan Implementasi Laravel

### 12.1 Komponen yang direkomendasikan

- Authentication middleware untuk route internal.
- Middleware `role` atau `permission` hanya sebagai pemeriksaan awal.
- Laravel Policies untuk akses model/resource.
- Laravel Gates untuk permission lintas modul.
- Query scopes/repository untuk membatasi event dan match assignment.
- Form Request untuk validasi input.
- Service Layer untuk operasi bisnis dan transaksi.
- Activity/Audit service untuk tindakan sensitif.

### 12.2 Pola pengecekan

Pemeriksaan authorization sebaiknya terpusat dan dapat diuji, misalnya melalui layanan berikut (nama kelas dapat disesuaikan saat implementasi):

- `PermissionService`: memeriksa kode permission berdasarkan user dan scope.
- `EventAccessService`: memastikan user memiliki assignment event aktif.
- `MatchAccessService`: memastikan user memiliki assignment pertandingan aktif.
- `EventPolicy`: otorisasi resource event.
- `CompetitionPolicy`: otorisasi resource kompetisi.
- `MatchPolicy`: otorisasi operasi pertandingan.

Jangan mengulang aturan authorization dengan implementasi berbeda di banyak controller.

### 12.3 Catatan skema database

Matriks ini menggunakan struktur yang telah digambarkan pada Database Dictionary:

- `roles` dengan atribut scope.
- `permissions` sebagai katalog kode permission.
- `role_permissions` untuk mapping permission per role.
- `user_roles` untuk role platform.
- `event_user_assignments` untuk role pada event.
- `match_user_assignments` untuk role pada pertandingan.

**Batasan desain saat ini:** mapping `role_permissions` bersifat per role, bukan override unik untuk setiap assignment. Artinya, perubahan permission pada role `event_admin` berlaku untuk semua pengguna yang menerima role tersebut. Jika kelak diperlukan permission berbeda per event atau per pengguna, tambahkan tabel override assignment (misalnya `event_assignment_permissions` atau `match_assignment_permissions`) melalui perubahan ERD dan Database Dictionary terlebih dahulu. Jangan menyimulasikan override dengan pengecualian hardcoded.

### 12.4 Seed data

Buat seeder idempotent untuk:

1. Role `super_admin` dengan scope `platform`.
2. Role `event_admin` dengan scope `event`.
3. Role `match_operator` dengan scope `match`.
4. Seluruh permission berdasarkan kode pada Bagian 6.
5. Mapping role-permission default yang telah disetujui.

Gunakan `updateOrCreate` atau mekanisme idempotent yang setara. Seeder tidak boleh menimpa akun, password, atau assignment produksi secara tidak sengaja.

---

## 13. Matriks Default Role-Permission

Ringkasan default awal untuk seeder. `✓` berarti diberikan pada role; `—` berarti tidak diberikan. Permission conditional dapat ditambahkan ke role setelah kebijakan platform disetujui.

| Permission group | Super Admin | Event Admin | Match Operator |
|---|:---:|:---:|:---:|
| Platform dashboard & user management | ✓ | — | — |
| Role / permission management | ✓ | — | — |
| Global sports master write | ✓ | — | — |
| Event management | ✓ | ✓ (event scope) | — |
| Event publication | ✓ | — default | — |
| Competition & rules management | ✓ | ✓ (event scope) | — |
| Team/player global identity write | ✓ | — default | — |
| Event team/player profile | ✓ | ✓ (event scope) | — |
| Registration view/review/update & competition roster | ✓ | ✓ (event scope) | — |
| DSP manage & export_pdf | ✓ | ✓ (event scope) | — default; masing-masing permission eksplisit + match scope |
| Groups, stages, venues, schedules | ✓ | ✓ (event scope) | — |
| Match assignment management | ✓ | ✓ (event scope) | — |
| Read assigned match details | ✓ | ✓ (event scope) | ✓ (match scope) |
| Match operation start/pause/resume | ✓ | — default | ✓ (match scope) |
| Match score/events/set score update | ✓ | — default | ✓ (match scope) |
| Finish and confirm match | ✓ | — default | ✓ (match scope; flow rules apply) |
| Correct final result / reopen | ✓ (audit) | — default | — |
| Standings / bracket / statistics read | ✓ | ✓ (event scope) | ✓ limited |
| Standings rebuild | ✓ | — default | — |
| Manual standings adjustment | ✓ (audit) | — default | — |
| Global/event audit | ✓ | Event audit only | Own/limited activity |
| Public website read | ✓ | ✓ | ✓ |

Default Event Admin permissions deliberately avoid global identity writes and direct score operation. A platform owner may decide to enable selected conditional permissions later, but the change must be reflected in the role seeder, test suite, and release notes.

---

## 14. Test Matrix — Authorization

Setiap kombinasi yang relevan perlu diuji, termasuk skenario negatif. Minimal feature test:

| ID | Aktor | Kondisi | Aksi | Hasil yang diharapkan |
|---|---|---|---|---|
| AUTH-001 | Guest | Route dashboard | Membuka dashboard | Ditolak/redirect login. |
| AUTH-002 | Super Admin | Role aktif | Membuka event mana pun | Diizinkan sesuai permission. |
| AUTH-003 | Event Admin A | Assignment Event A aktif | Membuka Event A | Diizinkan sesuai permission. |
| AUTH-004 | Event Admin A | Tidak ada assignment Event B | Membuka Event B melalui URL/ID | Ditolak; tidak ada data bocor. |
| AUTH-005 | Event Admin | Assignment dicabut | Mengubah jadwal event tersebut | Ditolak segera. |
| AUTH-006 | Event Admin | Assignment kedaluwarsa | Membaca resource event | Ditolak. |
| AUTH-007 | Event Admin | Hanya permission read | Mengubah kompetisi | Ditolak. |
| AUTH-008 | Event Admin | Role default tanpa score permission | Mengubah skor pertandingan | Ditolak. |
| AUTH-009 | Match Operator A | Assignment Match A aktif | Membuka Match A | Diizinkan sesuai permission. |
| AUTH-010 | Match Operator A | Tidak ada assignment Match B | Mengubah skor Match B | Ditolak. |
| AUTH-011 | Match Operator | Assignment Match A dicabut | Mengirim request skor | Ditolak segera. |
| AUTH-012 | Match Operator | Pertandingan sudah final | Mengubah skor | Ditolak. |
| AUTH-013 | Match Operator | Permission finish tersedia | Menyelesaikan match live | Diizinkan, divalidasi, dan diaudit. |
| AUTH-014 | Match Operator | Tidak punya assignment | Mengubah lineup | Ditolak. |
| AUTH-015 | Event Admin | Event A assignment aktif | Menugaskan operator ke match Event B | Ditolak. |
| AUTH-016 | Event Admin | Ingin menetapkan Super Admin | Mengubah role user | Ditolak. |
| AUTH-017 | Public Visitor | Event published | Membaca jadwal dan hasil publik | Diizinkan hanya field publik. |
| AUTH-018 | Public Visitor | Event draft/private | Membaca event melalui slug/ID | Tidak ditemukan/tidak dapat diakses. |
| AUTH-019 | User biasa | Memanggil endpoint role assignment sendiri | Menaikkan role/permission sendiri | Ditolak. |
| AUTH-020 | Super Admin | Koreksi hasil final | Mengirim alasan koreksi | Diizinkan, audit before/after tersimpan, turunan dihitung ulang. |
| AUTH-021 | Event Admin | Melihat audit event assigned | Membaca audit Event A | Diizinkan sesuai permission. |
| AUTH-022 | Event Admin | Membaca audit Event B | Mengakses audit Event B | Ditolak. |
| AUTH-023 | Match Operator | Membaca audit | Melihat aktivitas operator lain yang tidak terkait | Ditolak. |
| AUTH-024 | Beberapa role | Memiliki assignment berbeda | Mengakses resource lintas scope | Hanya assignment relevan yang berlaku. |
| AUTH-025 | Guest | Kompetisi published dan pendaftaran terbuka | Submit tim, kontak privat, roster awal valid | Pending saja; master/peserta resmi belum berubah; respons tidak berisi kontak. |
| AUTH-026 | Guest | Pendaftaran tertutup/private atau input invalid | Submit langsung | Ditolak server; tidak ada penulisan parsial. |
| AUTH-027 | Guest | Retry request sama / batas laju terlampaui | Submit ulang | Tidak duplikat / rate limit; tidak membocorkan pengajuan lain. |
| AUTH-028 | Guest | Mengetahui ID/nomor kontak | Baca status, edit pengajuan/roster, unduh PDF | Ditolak; kontak bukan kredensial. |
| AUTH-029 | Event Admin | Scope + permission review valid | Approve/reject pending dengan alasan | Audit tersimpan; approval atomik tanpa merge otomatis; rejection tidak membentuk peserta. |
| AUTH-030 | Event Admin / Operator | Lintas event / operator assigned | Baca kontak atau review pengajuan | Admin lintas event dan operator ditolak. |
| AUTH-031 | Event Admin | Koreksi tanpa verifikasi kontak | Update pengajuan | Ditolak; verifikasi dan permission wajib. |
| AUTH-032 | Admin / Operator | Permission DSP masing-masing + scope aktif | Manage / export PDF DSP | Diizinkan; snapshot inti/cadangan, nama, nomor, posisi; tanpa kontak privat. |
| AUTH-033 | Operator | Tanpa permission DSP atau assignment dicabut/expired/lintas match | Manage/export lewat endpoint langsung | Ditolak pada tiap aksi termasuk unduh. |
| AUTH-034 | Admin berwenang | Pemain tidak eligible, tim/kompetisi lain, duplikat inti/cadangan atau batas jumlah dilanggar | Simpan DSP | Ditolak tanpa perubahan parsial. |
| AUTH-035 | Admin berwenang | Roster berubah setelah DSP disimpan | Export PDF | Menggunakan versi DSP tersimpan; waktu pembaruan/cetak ada; kontak tidak tercetak. |

### 14.1 Test data minimum

- Dua event: Event A dan Event B.
- Dua Event Admin dengan assignment event berbeda.
- Dua Match Operator dengan assignment pertandingan berbeda.
- Minimal dua pertandingan pada masing-masing event.
- Satu Super Admin.
- Satu guest tanpa login.
- Variasi status assignment: `active`, `revoked`, dan expired.
- Variasi status match: `scheduled`, `live`, `finished`, dan `cancelled`.

---

## 15. Acceptance Criteria

Dokumen Role & Permission Matrix dinyatakan siap menjadi dasar implementasi jika:

- [ ] Scope setiap role sudah disetujui.
- [ ] Super Admin hanya diperoleh melalui role platform.
- [ ] Event Admin hanya mempunyai akses terhadap event dengan assignment aktif.
- [ ] Match Operator hanya dapat mengoperasikan match dengan assignment aktif.
- [ ] Public Visitor membaca data published dan dapat submit pendaftaran tanpa akun; tidak dapat membaca/edit pengajuan atau mengunduh PDF DSP.
- [ ] Review/koreksi dan kontak privat dibatasi ke admin sesuai event; PDF DSP tersedia MVP melalui permission eksplisit dan scope valid.
- [ ] Permission granular memiliki kode stabil dan scope yang jelas.
- [ ] Aksi skor, hasil final, dan koreksi memiliki aturan terpisah.
- [ ] Perubahan role, permission, assignment, skor, dan hasil tercatat dalam audit.
- [ ] Backend memeriksa permission dan assignment pada setiap request.
- [ ] Feature test negatif untuk akses lintas event/match direncanakan.
- [ ] Seeder role dan permission dapat dijalankan berulang tanpa duplikasi.
- [ ] Batasan role-level permission vs assignment override dipahami dan disetujui.

## 16. Keputusan yang Direkomendasikan untuk Dikunci

| ID | Keputusan | Rekomendasi v1.0 |
|---|---|---|
| ADR-RP-01 | Model otorisasi | RBAC + assignment scope; deny by default. |
| ADR-RP-02 | Super Admin | Role global/platform melalui `user_roles`. |
| ADR-RP-03 | Event Admin | Role event melalui `event_user_assignments`. |
| ADR-RP-04 | Match Operator | Role match melalui `match_user_assignments`. |
| ADR-RP-05 | Public Visitor | Tanpa akun; baca published dan submit pendaftaran terbuka saja, tanpa edit/status pengajuan atau PDF DSP. |
| ADR-RP-06 | Event Admin mengubah skor | Tidak diaktifkan secara default; perlu permission khusus. |
| ADR-RP-07 | Operator koreksi hasil final | Tidak diizinkan pada MVP. |
| ADR-RP-08 | Koreksi hasil final | Super Admin dengan alasan wajib dan audit before/after. |
| ADR-RP-09 | Permission override per assignment | Belum masuk MVP; perlu tabel tambahan jika dibutuhkan. |
| ADR-RP-10 | Technical Administrator | Akses infra terpisah; bukan otomatis Super Admin aplikasi. |

## 17. Hubungan dengan Dokumen Lain

| Dokumen | Hubungan |
|---|---|
| `BANANUSPORTEVENT_PRD_v1.1.md` | Sumber kebutuhan produk, role, dan batasan MVP. |
| `BANANUSPORTEVENT_SYSTEM_ARCHITECTURE_v1.0.md` | Menjelaskan lapisan authentication, authorization, dan assignment scope. |
| `BANANUSPORTEVENT_DATABASE_ERD_v1.0.md` | Menyediakan relasi users, roles, permissions, assignments, dan activity logs. |
| `BANANUSPORTEVENT_DATABASE_DICTIONARY_v1.0.md` | Menentukan field dan constraint untuk tabel IAM. |
| `BANANUSPORTEVENT_DESAIN_v1.0.md` | Menentukan menu, dashboard, dan state UI per role. |

Dokumen berikutnya dalam Phase 1 adalah `BANANUSPORTEVENT_USER_FLOW_v1.0.md` dan `BANANUSPORTEVENT_DEVELOPMENT_ROADMAP_v1.0.md`.

---

**Akhir dokumen — BANANUSPORTEVENT Role & Permission Matrix v1.0**
