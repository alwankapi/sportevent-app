**BANANUSPORTEVENT**

**SPORTS EVENT MANAGEMENT PLATFORM**

**PRODUCT REQUIREMENTS**

**DOCUMENT (PRD)**

Dokumen kebutuhan produk untuk platform manajemen event dan kompetisi multi-olahraga.

| **Nama produk**      | BANANUSPORTEVENT                                           |
|----------------------|----------------------------------------------------|
| **Jenis dokumen**    | Product Requirements Document (PRD)                |
| **Versi**            | 1.1                                                |
| **Status**           | Draft - diperbarui dengan persyaratan Docker dan DevOps         |
| **Tanggal**          | 20 November 2026                                   |
| **Platform**         | Web application - Public Website & Admin Dashboard |
| **Target teknologi** | Laravel 13.x, PHP 8.3.x, MySQL, Blade, Tailwind CSS, Livewire, Docker, Docker Compose, Nginx      |

*Dokumen ini menjadi acuan kebutuhan produk, desain sistem, implementasi, dan pengujian MVP BANANUSPORTEVENT.*

# Kontrol Dokumen

| **Versi** | **Tanggal** | **Perubahan**                                                                 | **Status** |
|-----------|-------------|-------------------------------------------------------------------------------|------------|
| 1.0       | 20 Nov 2026 | Penyusunan PRD awal berdasarkan konsep multi-event, multi-sport, multi-admin. | Superseded  |
| 1.1       | 20 Nov 2026 | Penambahan standar Docker, containerization, CI/CD, staging, deployment, backup, dan health checks. | Draft      |

## Persetujuan dan Review

| **Peran**                   | **Nama**       | **Status Review** | **Catatan** |
|-----------------------------|----------------|-------------------|-------------|
| Product Owner               | Diisi kemudian | Pending           | -          |
| Technical Reviewer          | Diisi kemudian | Pending           | -          |
| Stakeholder / Penyelenggara | Diisi kemudian | Pending           | -          |

> **Catatan status dokumen**
>
> PRD ini merupakan baseline rancangan produk. Aturan kompetisi, detail operasional, target performa, dan kebutuhan integrasi yang belum dikonfirmasi ditulis sebagai asumsi atau keputusan yang perlu disetujui sebelum implementasi.

# Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [Latar Belakang dan Masalah](#2-latar-belakang-dan-masalah)
3. [Visi, Tujuan, dan Indikator Keberhasilan](#3-visi-tujuan-dan-indikator-keberhasilan)
4. [Stakeholder dan Pengguna](#4-stakeholder-dan-pengguna)
5. [Ruang Lingkup Produk](#5-ruang-lingkup-produk)
6. [Struktur Produk dan Navigasi](#6-struktur-produk-dan-navigasi)
7. [Kebutuhan Fungsional](#7-kebutuhan-fungsional)
8. [Aturan Bisnis dan Engine Cabang Olahraga](#8-aturan-bisnis-dan-engine-cabang-olahraga)
9. [Model Data dan Relasi Utama](#9-model-data-dan-relasi-utama)
10. [Alur Pengguna dan Proses Bisnis](#10-alur-pengguna-dan-proses-bisnis)
11. [Kebutuhan Nonfungsional](#11-kebutuhan-nonfungsional)
12. [Keamanan dan Audit](#12-keamanan-dan-audit)
13. [Integrasi dan Arsitektur Teknis](#13-integrasi-dan-arsitektur-teknis)
    - [13.1 Rekomendasi Stack](#131-rekomendasi-stack)
    - [13.2 Prinsip Arsitektur](#132-prinsip-arsitektur)
    - [13.3 Integrasi Eksternal](#133-integrasi-eksternal)
    - [13.4 Docker dan Containerization](#134-docker-dan-containerization)
    - [13.5 CI/CD dan Deployment Workflow](#135-cicd-dan-deployment-workflow)
14. [Kriteria Penerimaan MVP](#14-kriteria-penerimaan-mvp)
15. [Risiko, Ketergantungan, dan Mitigasi](#15-risiko-ketergantungan-dan-mitigasi)
16. [Asumsi dan Keputusan yang Perlu Dikonfirmasi](#16-asumsi-dan-keputusan-yang-perlu-dikonfirmasi)
17. [Roadmap Implementasi](#17-roadmap-implementasi)
18. [Glosarium](#18-glosarium)
# 1. Ringkasan Produk
BANANUSPORTEVENT adalah platform berbasis web untuk mengelola banyak event olahraga dan kompetisi dalam satu sistem. Platform menyediakan website publik untuk pengunjung serta dashboard administratif untuk penyelenggara, admin event, dan operator pertandingan.

Fokus utama BANANUSPORTEVENT adalah mengelola siklus kompetisi dari pembuatan event, pembentukan kompetisi, pendaftaran tim dan pemain, penyusunan jadwal, operasional pertandingan, pencatatan skor, perhitungan klasemen, hingga publikasi hasil dan statistik.

> **Keputusan domain utama**
>
> Identitas tim dan pemain bersifat global. Keikutsertaan tim didaftarkan per kompetisi, roster pemain juga ditetapkan per kompetisi, dan susunan pemain yang benar-benar tampil dicatat per pertandingan (match lineup). Perubahan roster pada satu kompetisi tidak otomatis mengubah roster kompetisi lain.

## 1.1 Ringkasan Konsep

| **Dimensi**          | **Keputusan produk**                                                                 |
|----------------------|--------------------------------------------------------------------------------------|
| Model platform       | Multi-event, multi-sport, multi-competition, multi-admin.                            |
| Cabang olahraga awal | Sepak bola, futsal, dan volleyball.                                                  |
| Pengguna utama       | Super Admin, Event Admin, Match Operator / Scorekeeper, Public Visitor.              |
| Antarmuka            | Public Website dan Admin Dashboard.                                                  |
| Pengelolaan tim      | Master tim global; pendaftaran tim per kompetisi.                                    |
| Pengelolaan pemain   | Master pemain global; roster per kompetisi; lineup per pertandingan.                 |
| Hasil kompetisi      | Skor, kejadian pertandingan, klasemen, statistik, dan bracket.                       |
| Teknologi target     | Laravel + MySQL + Blade + Tailwind CSS + Livewire; realtime dengan Reverb bila siap. |

# 2. Latar Belakang dan Masalah
Penyelenggaraan turnamen olahraga sering menggunakan beberapa media terpisah untuk menyimpan data peserta, membuat jadwal, mencatat skor, memperbarui klasemen, serta menyampaikan informasi kepada penonton. Pola ini dapat menyebabkan duplikasi data, perubahan informasi yang tidak seragam, dan pekerjaan administrasi berulang.

## 2.1 Masalah yang Ingin Diselesaikan
- Data event, kompetisi, tim, pemain, dan pertandingan tersebar di banyak file atau aplikasi.

- Jadwal dan hasil pertandingan sulit diperbarui secara konsisten di satu sumber informasi.

- Klasemen berisiko salah hitung atau terlambat diperbarui setelah hasil pertandingan berubah.

- Setiap cabang olahraga memiliki kebutuhan pencatatan skor dan aturan klasemen yang berbeda.

- Satu tim dapat mengikuti beberapa kompetisi, tetapi roster, nomor punggung, dan status pemain dapat berbeda di masing-masing kompetisi.

- Penyelenggara membutuhkan pembagian akses agar admin event dan operator hanya mengelola bagian yang menjadi tanggung jawabnya.

## 2.2 Peluang Produk
BANANUSPORTEVENT menyatukan proses tersebut ke dalam satu platform dengan master data terpusat, aturan kompetisi yang dapat dikonfigurasi, pemisahan akses per event, dan kanal publik untuk menyampaikan informasi pertandingan.

# 3. Visi, Tujuan, dan Indikator Keberhasilan
## 3.1 Visi Produk
Menjadi platform manajemen kompetisi olahraga yang memudahkan penyelenggara mengelola berbagai event dan cabang olahraga serta membantu penonton memperoleh informasi kompetisi yang akurat dan terkini.

## 3.2 Tujuan Produk
- Menyediakan satu dashboard untuk mengelola banyak event yang dapat berjalan bersamaan.

- Mendukung konfigurasi kompetisi dan aturan pertandingan untuk sepak bola, futsal, dan volleyball.

- Menyediakan pencatatan skor dan hasil yang konsisten serta dapat diaudit.

- Menghitung klasemen dari hasil pertandingan yang sah, dengan aturan khusus setiap cabang olahraga.

- Memisahkan hak akses pengguna berdasarkan peran dan penugasan event atau pertandingan.

- Mempublikasikan jadwal, hasil, klasemen, statistik, dan bracket melalui website publik.

## 3.3 Indikator Keberhasilan Awal

| **Indikator**         | **Target / definisi keberhasilan MVP**                                                          |
|-----------------------|-------------------------------------------------------------------------------------------------|
| Pembuatan event       | Super Admin dapat membuat, mengubah, menerbitkan, menyelesaikan, dan mengarsipkan event.        |
| Isolasi akses         | Admin event tidak dapat mengakses data event yang tidak ditugaskan kepadanya.                   |
| Pendaftaran peserta   | Tim dapat didaftarkan ke kompetisi dan roster pemain disimpan per kompetisi.                    |
| Akurasi klasemen      | Perhitungan klasemen lulus unit test untuk skenario dasar dan tie-break yang dikonfigurasi.     |
| Pencatatan volleyball | Skor tiap set dapat disimpan dan pemenang ditentukan berdasarkan konfigurasi format set.        |
| Publikasi informasi   | Pengunjung dapat melihat event terbit, jadwal, hasil, klasemen, tim, dan bracket yang tersedia. |
| Audit hasil           | Perubahan skor atau hasil pertandingan dapat ditelusuri berdasarkan pengguna dan waktu.         |

*Target kuantitatif untuk jumlah pengguna bersamaan, volume event, dan performa produksi perlu ditentukan setelah estimasi kapasitas dan profil hosting disepakati.*

# 4. Stakeholder dan Pengguna

| **Stakeholder / role**       | **Kebutuhan utama**                               | **Tanggung jawab**                                                                 |
|------------------------------|---------------------------------------------------|------------------------------------------------------------------------------------|
| Platform Owner               | Visibilitas dan kendali seluruh platform.         | Menetapkan kebijakan penggunaan dan prioritas produk.                              |
| Super Admin                  | Pengelolaan seluruh event dan konfigurasi global. | Mengelola master data, akun, penugasan, serta audit keseluruhan.                   |
| Event Admin                  | Pengelolaan event yang ditugaskan.                | Mengatur kompetisi, peserta, roster, jadwal, venue, dan operator.                  |
| Match Operator / Scorekeeper | Antarmuka operasional yang cepat dan aman.        | Memulai pertandingan dan mencatat skor atau kejadian pertandingan yang ditugaskan. |
| Public Visitor               | Informasi kompetisi yang jelas dan mudah diakses. | Melihat informasi publik dan mengirim pengajuan tim tanpa akun; tanpa akses pengajuan orang lain.                                              |
| Technical Administrator      | Keandalan, keamanan, dan pemeliharaan.            | Deployment, monitoring, backup, dan pemeliharaan sistem.                           |

## 4.1 Matriks Hak Akses Ringkas

| **Fungsi**                  | **Super Admin** | **Event Admin**           | **Operator**               | **Publik**  |
|-----------------------------|-----------------|---------------------------|----------------------------|-------------|
| Kelola konfigurasi platform | Ya              | Tidak                     | Tidak                      | Tidak       |
| Kelola event                | Semua           | Ditugaskan                | Tidak                      | Baca publik |
| Kelola kompetisi/tim/roster | Semua           | Ditugaskan                | Baca terbatas              | Baca publik |
| Kelola jadwal               | Semua           | Ditugaskan                | Baca tugas                 | Baca publik |
| Input skor/kejadian         | Semua           | Sesuai izin               | Pertandingan tugas         | Tidak       |
| Koreksi hasil selesai       | Dengan audit    | Dengan izin/audit         | Tidak default              | Tidak       |
| Kelola pengguna/penugasan   | Global          | Terbatas sesuai kebijakan | Tidak                      | Tidak       |
| Lihat audit log             | Global          | Event sendiri             | Aktivitas sendiri/terbatas | Tidak       |

*Catatan: “Semua” tetap tunduk pada validasi, status data, dan audit trail. Matriks final perlu diterjemahkan menjadi permission granular saat desain teknis.*

# 5. Ruang Lingkup Produk
## 5.1 In Scope - MVP
- Autentikasi dan otorisasi berbasis role serta penugasan event/pertandingan.

- Manajemen event dan halaman publik untuk setiap event yang dipublikasikan.

- Master cabang olahraga dan konfigurasi kompetisi.

- Master tim global dan master pemain global.

- Pendaftaran tim ke kompetisi dan roster pemain per kompetisi.

- Pencatatan lineup per pertandingan untuk tim yang bertanding.

- Manajemen grup, venue, jadwal, hasil, dan status pertandingan.

- Input skor sepak bola/futsal dan pencatatan skor per set untuk volleyball.

- Perhitungan klasemen otomatis berdasarkan aturan cabang olahraga.

- Pengelolaan fase grup dan single-elimination bracket dasar.

- Halaman publik: event, kompetisi, jadwal, hasil, live score, klasemen, tim, dan bracket.

- Activity log/audit trail untuk tindakan penting.

- Environment development dan testing berbasis Docker Compose.

- Dockerfile, Docker Compose, dan dokumentasi perintah operasional dasar.

- Automated test yang dapat dijalankan di dalam container.

- Baseline deployment production berbasis container, health check, persistent storage, dan backup procedure.

- Pembaruan data publik melalui polling berkala; WebSocket/Reverb dapat diaktifkan bila infrastruktur siap.

- Pendaftaran tim tanpa akun, kontak penanggung jawab, roster awal, dan review admin.

- Pengelolaan DSP inti/cadangan per pertandingan dan ekspor PDF oleh admin/operator berwenang.

## 5.2 Out of Scope - MVP
- Pembayaran online, ticketing, refund, dan settlement.

- Verifikasi dokumen peserta yang kompleks; pendaftaran tim tanpa akun dengan kontak penanggung jawab tetap termasuk MVP.

- Aplikasi native Android/iOS.

- Streaming video pertandingan dan integrasi kamera.

- Prediksi skor, fantasy league, taruhan, atau fitur sosial kompleks.

- Integrasi otomatis dengan federasi, penyedia data olahraga, atau sistem eksternal resmi.

- Payroll, honor wasit, akomodasi, dan manajemen logistik event secara penuh.

- Dukungan semua cabang olahraga sejak rilis pertama.

- Kubernetes, multi-node orchestration, service mesh, dan autoscaling kompleks pada MVP.

## 5.3 Pengembangan Lanjutan
Fitur lanjutan setelah MVP meliputi akun pengelola tim dan edit mandiri, notifikasi email/WhatsApp otomatis, multi-bahasa, ekspor laporan selain PDF DSP, double-elimination yang lebih lengkap, manajemen wasit, statistik lanjutan, dan aplikasi mobile. Pendaftaran tim tanpa akun, review admin, dan ekspor PDF DSP termasuk MVP.

## 5.4 Klarifikasi Scope MVP — 27 November 2026

Keputusan ini menggantikan asumsi lama bahwa registrasi online dan seluruh ekspor laporan ditunda. Versi file tetap 1.1; revisi scope dicatat di sini.

**Alur operasional:** pengunjung memilih kompetisi yang membuka pendaftaran, mengirim data tim dan roster awal tanpa akun; admin memeriksa pengajuan dan menyetujui atau menolak. Setelah disetujui, admin mengelola roster dan jadwal. Admin/operator berwenang menyusun DSP per pertandingan dan mengunduh PDF. Publik melihat jadwal, hasil, dan klasemen tanpa login.

- **Roster kompetisi:** seluruh pemain terdaftar untuk satu tim dalam satu kompetisi.
- **DSP / match lineup:** pemain yang dipilih dari roster untuk pertandingan tertentu, dibagi inti dan cadangan. Nama, nomor punggung, dan posisi wajib tercantum.
- Tanpa akun tidak berarti akses edit publik: perubahan setelah pengiriman dilakukan melalui admin setelah verifikasi kontak. Tidak ada pencarian status memakai nomor telepon, tautan edit publik, atau portal tim pada MVP.
- Kontak penanggung jawab bersifat privat; tidak dimuat pada halaman publik atau PDF DSP. Nomor kontak tidak dianggap bukti kepemilikan tim.
- ERD, dictionary, role matrix, user flow, desain, arsitektur, dan roadmap mengikuti revisi scope registrasi tanpa akun dan PDF DSP ini.

# 6. Struktur Produk dan Navigasi
## 6.1 Public Website

| **Halaman**         | **Konten / fungsi**                                                             |
|---------------------|---------------------------------------------------------------------------------|
| Home                | Hero, event unggulan, pertandingan live, jadwal terdekat, hasil terbaru.        |
| Events              | Daftar event berdasarkan status, tanggal, dan cabang olahraga.                  |
| Event Detail        | Informasi event, kompetisi yang tersedia, peserta, jadwal, hasil, dan klasemen. |
| Competition Detail  | Format kompetisi, grup, jadwal, hasil, klasemen, statistik, dan bracket.        |
| Fixtures & Results  | Daftar pertandingan dengan filter tanggal, kompetisi, grup, dan status.         |
| Live Matches        | Pertandingan yang sedang berlangsung dan skor terkini.                          |
| Standings           | Tabel klasemen sesuai kompetisi/grup dan aturan cabang olahraga.                |
| Teams & Team Detail | Identitas tim dan keikutsertaan pada kompetisi yang dipublikasikan.             |
| Player Detail       | Profil publik dan statistik yang memang diizinkan untuk ditampilkan.            |
| Statistics          | Statistik kompetisi dan pemain sesuai ketersediaan data.                        |
| Bracket             | Bagan fase gugur dan perkembangan tim.                                          |
| About / Contact     | Informasi platform dan kanal kontak penyelenggara.                              |

## 6.2 Admin Dashboard

| **Area navigasi** | **Menu utama**                                                   |
|-------------------|------------------------------------------------------------------|
| Overview          | Dashboard, ringkasan event, aktivitas terbaru.                   |
| Event Workspace   | Event, kompetisi, cabang olahraga, pengaturan event.             |
| Participants      | Tim, pemain, pendaftaran tim, roster, lineup.                    |
| Competition Setup | Grup, tahapan, bracket, aturan kompetisi.                        |
| Match Operations  | Jadwal, pertandingan, live score, hasil, venue, petugas.         |
| Reports           | Klasemen, statistik, laporan hasil.                              |
| Administration    | Pengguna, role/permission, penugasan, activity log, konfigurasi. |

# 7. Kebutuhan Fungsional
*Prioritas: Must = wajib untuk MVP; Should = penting tetapi dapat menyusul; Could = pengembangan opsional. ID digunakan untuk referensi backlog dan pengujian.*

| **ID**          | **Area**                  | **Requirement**                                                                                                                          | **Prioritas** |
|-----------------|---------------------------|------------------------------------------------------------------------------------------------------------------------------------------|---------------|
| **FR-AUTH-001** | Autentikasi               | Pengguna internal dapat login dan logout dengan kredensial yang aman.                                                                    | Must          |
| **FR-AUTH-002** | Otorisasi                 | Akses fitur dan data dibatasi berdasarkan role, event assignment, dan match assignment.                                                  | Must          |
| **FR-AUTH-003** | Penugasan event           | Super Admin dapat menugaskan satu pengguna ke satu atau beberapa event dengan peran tertentu.                                            | Must          |
| **FR-AUTH-004** | Penugasan pertandingan    | Event Admin dapat menugaskan operator ke pertandingan yang menjadi tanggung jawabnya sesuai permission.                                  | Must          |
| **FR-EVT-001**  | CRUD event                | Super Admin dapat membuat, melihat, mengubah, menerbitkan, menyelesaikan, dan mengarsipkan event.                                        | Must          |
| **FR-EVT-002**  | Detail event              | Event menyimpan nama, slug, deskripsi, logo/poster, penyelenggara, lokasi, tanggal, status, dan kontak.                                  | Must          |
| **FR-EVT-003**  | Multi event               | Platform mendukung beberapa event aktif pada periode yang sama.                                                                          | Must          |
| **FR-SPT-001**  | Master sport              | Super Admin dapat mengelola cabang olahraga dan konfigurasi dasar masing-masing.                                                         | Must          |
| **FR-CMP-001**  | Kompetisi                 | Event Admin dapat membuat lebih dari satu kompetisi dalam satu event.                                                                    | Must          |
| **FR-CMP-002**  | Format kompetisi          | Kompetisi dapat memilih format league/round robin, group stage, single elimination, atau kombinasi grup dan knockout.                    | Must          |
| **FR-CMP-003**  | Aturan kompetisi          | Kompetisi memiliki konfigurasi sistem poin, durasi/periode, format set, tiebreaker, dan regulasi relevan.                                | Must          |
| **FR-TEAM-001** | Master tim global         | Tim dibuat sekali sebagai identitas global dan dapat didaftarkan ke lebih dari satu kompetisi.                                           | Must          |
| **FR-TEAM-002** | Pendaftaran tim           | Tim harus didaftarkan ke kompetisi melalui entitas pendaftaran yang menyimpan status dan metadata keikutsertaan.                         | Must          |
| **FR-REG-001** | Form publik tanpa akun | Form kompetisi menerima identitas tim, kontak privat penanggung jawab, dan roster awal. Validasi server, periode pendaftaran, batas laju, serta pencegahan submit ganda wajib diterapkan. | Must |
| **FR-REG-002** | Review pendaftaran | Pengajuan pending dipisahkan dari peserta resmi. Admin sesuai scope menyetujui/menolak dengan audit; approval menghubungkan atau membuat master setelah pemeriksaan duplikasi, tanpa merge otomatis berdasarkan nama/kontak. | Must |
| **FR-REG-003** | Koreksi pengajuan | MVP tidak menyediakan edit mandiri; admin memverifikasi kontak sebelum koreksi. Persetujuan pemberitahuan privasi dicatat; kontak tidak dipublikasikan. | Must |
| **FR-DSP-001** | Pengelolaan DSP | Admin sesuai scope atau operator ditugaskan dengan izin DSP memilih pemain eligible dari roster tim peserta menjadi inti/cadangan; nomor punggung dan posisi mengikuti data pertandingan yang tersimpan. | Must |
| **FR-DSP-002** | Ekspor PDF DSP | Admin/operator berwenang mengunduh PDF DSP per pertandingan, berisi identitas pertandingan dan daftar inti/cadangan beserta nama, nomor punggung, posisi; tanpa kontak privat. | Must |
| **FR-PLY-001**  | Master pemain global      | Identitas pemain disimpan sebagai master global, terpisah dari pendaftaran roster kompetisi.                                             | Must          |
| **FR-PLY-002**  | Roster per kompetisi      | Pemain didaftarkan ke roster melalui pendaftaran tim pada kompetisi tertentu.                                                            | Must          |
| **FR-PLY-003**  | Nomor punggung            | Nomor punggung dan posisi roster dapat berbeda antar kompetisi; duplikasi nomor dalam satu tim-kompetisi dicegah sesuai regulasi.        | Must          |
| **FR-PLY-004**  | Eligibility pemain        | Sistem mencegah pemain terdaftar aktif pada lebih dari satu tim di kompetisi yang sama, kecuali aturan transfer/pengecualian diaktifkan. | Must          |
| **FR-PLY-005** | DSP / lineup pertandingan | Sistem menyimpan susunan pemain per pertandingan, termasuk inti dan cadangan, nama, nomor punggung, serta posisi; terpisah dari roster kompetisi. | Must |
| **FR-GRP-001**  | Manajemen grup            | Event Admin dapat membuat grup dan menetapkan tim peserta ke setiap grup.                                                                | Must          |
| **FR-VEN-001**  | Manajemen venue           | Event Admin dapat mengelola venue dan ketersediaannya untuk penjadwalan.                                                                 | Must          |
| **FR-MCH-001**  | Jadwal pertandingan       | Event Admin dapat membuat dan mengubah jadwal, tim peserta, venue, fase, grup, dan petugas.                                              | Must          |
| **FR-MCH-002**  | Konflik jadwal            | Sistem memvalidasi konflik waktu tim dan venue sebelum jadwal disimpan atau dipublikasikan.                                              | Must          |
| **FR-MCH-003**  | Status pertandingan       | Pertandingan mendukung scheduled, live, break, finished, postponed, cancelled, dan suspended.                                            | Must          |
| **FR-SCR-001**  | Input skor                | Operator dapat memperbarui skor untuk pertandingan yang ditugaskan kepadanya.                                                            | Must          |
| **FR-SCR-002**  | Match events              | Sistem dapat merekam gol, kartu, pergantian, pelanggaran, dan kejadian relevan lainnya sesuai olahraga.                                  | Must          |
| **FR-SCR-003**  | Skor volleyball           | Sistem merekam skor per set, jumlah set menang, dan kondisi penentuan pemenang.                                                          | Must          |
| **FR-SCR-004**  | Penyelesaian pertandingan | Operator berwenang dapat mengakhiri pertandingan; hasil final memicu perhitungan turunan.                                                | Must          |
| **FR-STN-001**  | Klasemen otomatis         | Klasemen dihitung dari hasil pertandingan final dan aturan kompetisi yang aktif.                                                         | Must          |
| **FR-STN-002**  | Rebuild klasemen          | Admin berwenang dapat membangun ulang klasemen dari hasil pertandingan sebagai mekanisme koreksi.                                        | Must          |
| **FR-BRK-001**  | Bracket knockout          | Sistem menampilkan dan mengelola bracket single elimination serta memajukan pemenang ke babak berikutnya.                                | Must          |
| **FR-PUB-001**  | Publikasi event           | Pengunjung hanya melihat event dan informasi yang status publikasinya mengizinkan.                                                       | Must          |
| **FR-PUB-002**  | Live score publik         | Halaman publik menampilkan skor dan status pertandingan terkini.                                                                         | Must          |
| **FR-PUB-003**  | Filter data publik        | Pengunjung dapat memfilter jadwal, hasil, klasemen, tim, dan kompetisi.                                                                  | Should        |
| **FR-AUD-001**  | Audit log                 | Perubahan data penting menyimpan aktor, waktu, jenis aksi, dan nilai sebelum/sesudah bila relevan.                                       | Must          |
| **FR-REP-001**  | Laporan                   | Admin dapat melihat ringkasan event, kompetisi, pertandingan, dan statistik dasar.                                                       | Should        |
| **FR-RT-001**   | Pembaruan live            | Data live diperbarui melalui polling dan dapat memakai WebSocket bila layanan real-time tersedia.                                        | Should        |
| **FR-EXP-001**  | Ekspor data               | Admin dapat mengekspor jadwal, klasemen, dan hasil ke CSV/PDF.                                                                           | Could         |

# 8. Aturan Bisnis dan Engine Cabang Olahraga
## 8.1 Prinsip Umum
- Setiap kompetisi terhubung ke satu event dan satu cabang olahraga utama.

- Setiap pertandingan berada di dalam satu kompetisi dan memiliki dua peserta tim yang terdaftar pada kompetisi tersebut, kecuali format khusus yang secara eksplisit didukung.

- Hanya hasil pertandingan yang valid dan berstatus finished yang dihitung ke klasemen.

- Koreksi skor atau hasil pertandingan final harus mencatat alasan koreksi, aktor, waktu, dan nilai sebelum/sesudah.

- Klasemen diturunkan dari hasil pertandingan, bukan diedit manual sebagai sumber data utama. Admin dapat mengelola penyesuaian poin secara eksplisit jika aturan kompetisi mengizinkannya, dan penyesuaian wajib diaudit.

- Tiebreaker, sistem poin, durasi pertandingan, dan aturan kompetisi dikonfigurasi per kompetisi; nilai default bukan pengganti regulasi resmi penyelenggara.

## 8.2 Sepak Bola
Pencatatan dasar meliputi skor gol, own goal bila digunakan, assist bila tersedia, kartu kuning, kartu merah, pergantian pemain, dan waktu kejadian. Statistik yang lebih rinci dapat ditambahkan tanpa mengubah perhitungan dasar klasemen.

| **Statistik klasemen** | **Definisi**                                                            |
|------------------------|-------------------------------------------------------------------------|
| P                      | Jumlah pertandingan yang selesai dan dihitung.                          |
| W / D / L              | Menang / seri / kalah.                                                  |
| GF / GA                | Gol memasukkan / gol kemasukan.                                         |
| GD                     | Selisih gol = GF - GA.                                                  |
| Pts                    | Poin kompetisi; default 3 menang, 1 seri, 0 kalah, dapat dikonfigurasi. |

*Urutan tiebreaker default yang disarankan: poin, selisih gol, gol memasukkan, lalu head-to-head apabila diaktifkan. Urutan final harus mengikuti regulasi kompetisi.*

## 8.3 Futsal
Futsal menggunakan struktur klasemen dasar yang serupa dengan sepak bola, tetapi konfigurasi durasi pertandingan, jumlah babak, aturan akumulasi pelanggaran, timeout, dan regulasi kartu harus disimpan pada konfigurasi kompetisi. Pencatatan kejadian dapat meliputi gol, own goal, assist, kartu, foul, dan timeout bila diperlukan.

## 8.4 Volleyball
Volleyball wajib menyimpan skor tiap set secara terpisah. Format pertandingan (best of three atau best of five), target poin set, target set kemenangan, dan aturan selisih minimal dua poin harus dapat dikonfigurasi per kompetisi.

| **Konfigurasi default awal** | **Nilai awal**           | **Catatan**                               |
|------------------------------|--------------------------|-------------------------------------------|
| Format                       | Best of 5                | Dapat diubah menjadi best of 3.           |
| Set reguler                  | 25 poin                  | Menang dengan selisih minimal 2 poin.     |
| Set penentuan                | 15 poin                  | Menang dengan selisih minimal 2 poin.     |
| Set kemenangan               | 3 set                    | Untuk format best of 5.                   |
| Menang 3-0 / 3-1             | Pemenang 3 poin; lawan 0 | Nilai default klasemen yang dapat diubah. |
| Menang 3-2                   | Pemenang 2 poin; lawan 1 | Nilai default klasemen yang dapat diubah. |

> **Penting - konfigurasi aturan**
>
> Nilai poin klasemen volleyball di atas merupakan default rancangan untuk MVP, bukan klaim bahwa semua turnamen memakai regulasi identik. Event Admin harus dapat mengubahnya sesuai peraturan resmi kompetisi.

## 8.5 Format Kompetisi dan Babak Gugur
- MVP mendukung round robin/league, group stage, single elimination, serta kombinasi group stage + single elimination.

- Sistem dapat menentukan tim yang lolos dari grup berdasarkan jumlah slot dan aturan klasemen.

- Pada fase knockout, aturan penentuan pemenang harus mengikuti cabang olahraga dan konfigurasi kompetisi.

- Football/futsal dapat menyediakan extra time dan penalty shootout sebagai opsi konfigurasi untuk pertandingan knockout.

- Bracket hanya memajukan tim setelah hasil pertandingan final dan tervalidasi.

# 9. Model Data dan Relasi Utama
*Daftar berikut adalah logical data model untuk menjadi dasar ERD dan migration. Nama tabel dapat disesuaikan saat desain teknis, tetapi pemisahan konsep dan relasi harus dipertahankan.*

## 9.1 Keputusan Model Tim dan Roster
> **Model yang disepakati**
>
> Tim dan pemain adalah master data global. Tim diikutsertakan ke kompetisi melalui team_competitions. Roster disimpan per pendaftaran tim pada kompetisi tersebut. Lineup pertandingan adalah snapshot pemilihan pemain untuk satu pertandingan. Dengan model ini, satu tim dapat mengikuti banyak kompetisi dan setiap kompetisi dapat memiliki roster yang berbeda.

| **Entitas**         | **Level**              | **Fungsi utama**                                                                                               |
|---------------------|------------------------|----------------------------------------------------------------------------------------------------------------|
| teams               | Global                 | Identitas tim: nama, slug, logo, organisasi, kota, kontak, dan metadata.                                       |
| players             | Global                 | Identitas pemain: nama, foto, tanggal lahir, dan informasi profil.                                             |
| team_competitions   | Per kompetisi          | Pendaftaran satu tim ke satu kompetisi, termasuk status, grup, kode peserta, dan metadata.                     |
| competition_rosters | Per kompetisi          | Pendaftaran pemain ke team_competition, nomor punggung, posisi, status, kapten, dan masa berlaku.              |
| match_lineups       | Per pertandingan       | Header DSP per tim-pertandingan; detail inti/cadangan serta snapshot nama, nomor punggung, posisi disimpan pada match_lineup_players. |
| match_events        | Per pertandingan       | Kejadian pertandingan yang terkait tim dan, jika relevan, pemain.                                              |
| player_statistics   | Per kompetisi/periodik | Agregat statistik yang diturunkan dari pertandingan; detail sumber harus dapat ditelusuri.                     |

## 9.2 Entitas dan Tabel Kandidat

| **Tabel kandidat**     | **Tanggung jawab**                                               |
|------------------------|------------------------------------------------------------------|
| users                  | Akun pengguna dan kredensial.                                    |
| roles / permissions    | Definisi role dan hak akses.                                     |
| event_user_assignments | Penugasan pengguna ke event beserta role dalam konteks event.    |
| sports                 | Master cabang olahraga.                                          |
| events                 | Event induk.                                                     |
| event_settings         | Konfigurasi tambahan event.                                      |
| competitions           | Kompetisi di dalam event.                                        |
| competition_settings   | Aturan dan konfigurasi kompetisi.                                |
| teams                  | Master tim global.                                               |
| players                | Master pemain global.                                            |
| team_competitions      | Pendaftaran tim ke kompetisi.                                    |
| competition_rosters    | Roster pemain pada pendaftaran tim-kompetisi.                    |
| competition_groups     | Grup kompetisi.                                                  |
| group_teams            | Penempatan team_competition ke grup.                             |
| competition_stages     | Tahapan kompetisi: group, quarter final, semi final, final, dll. |
| venues                 | Lokasi pertandingan.                                             |
| matches                | Data pertandingan, jadwal, peserta, status, dan hasil ringkas.   |
| match_officials        | Petugas/wasit yang ditugaskan ke pertandingan.                   |
| match_lineups          | Pemain yang dipilih dalam pertandingan.                          |
| match_events           | Gol, kartu, foul, pergantian, dan kejadian lain.                 |
| match_set_scores       | Skor per set volleyball atau periode skor jika relevan.          |
| standings              | Cache/rebuildable hasil kalkulasi klasemen.                      |
| team_statistics        | Agregat statistik tim.                                           |
| player_statistics      | Agregat statistik pemain.                                        |
| activity_logs          | Audit perubahan dan aksi pengguna.                               |

## 9.3 Relasi Kunci
- events 1..N competitions; satu event dapat memuat beberapa kompetisi.

- sports 1..N competitions; satu cabang olahraga dapat digunakan oleh banyak kompetisi.

- teams N..N competitions melalui team_competitions.

- team_competitions 1..N competition_rosters; satu pendaftaran tim memiliki banyak roster entry.

- players 1..N competition_rosters; satu pemain dapat didaftarkan pada kompetisi yang berbeda.

- competitions 1..N matches; setiap pertandingan termasuk tepat ke satu kompetisi.

- matches 1..N match_events, match_lineups, dan match_set_scores sesuai cabang olahraga.

- users N..N events melalui event_user_assignments; operator dapat pula memiliki penugasan per pertandingan.

## 9.4 Constraint dan Integritas Data
- Slug event dan kode kompetisi harus unik pada ruang lingkup yang ditentukan.

- Kombinasi team_id dan competition_id pada team_competitions harus unik untuk satu pendaftaran aktif.

- Pemain tidak boleh memiliki dua roster aktif pada dua tim berbeda dalam kompetisi yang sama, kecuali mekanisme transfer/pengecualian disetujui.

- Nomor punggung harus unik pada satu roster tim-kompetisi jika regulasi kompetisi mensyaratkannya.

- Tim pada pertandingan harus merupakan peserta terdaftar di kompetisi tersebut.

- Skor set hanya berlaku pada kompetisi volleyball atau format olahraga yang menggunakan set.

- Klasemen merupakan data turunan yang dapat dibangun ulang dari hasil pertandingan final dan penyesuaian poin yang diaudit.

- Penghapusan data yang telah dipakai pada pertandingan harus dibatasi; gunakan status, soft delete, atau aturan arsip agar histori tetap konsisten.

# 10. Alur Pengguna dan Proses Bisnis
## 10.1 Alur Setup Kompetisi
1. Super Admin membuat event dan menetapkan Event Admin.
2. Event Admin membuat kompetisi, memilih cabang olahraga, dan mengatur regulasi.
3. Event Admin mendaftarkan tim global ke kompetisi.
4. Event Admin memilih atau membuat pemain global dan mendaftarkannya ke roster kompetisi.
5. Event Admin membuat grup/tahapan, menetapkan venue, dan menyusun jadwal.
6. Event Admin menugaskan Match Operator ke pertandingan yang relevan.
7. Event dan kompetisi diterbitkan ketika data wajib sudah valid.

## 10.2 Alur Operasional Pertandingan
1. Operator membuka daftar pertandingan yang ditugaskan dan memilih pertandingan yang akan dioperasikan.
2. Sistem memvalidasi status jadwal, peserta, dan penugasan operator.
3. Operator memulai pertandingan; status berubah menjadi live.
4. Operator memasukkan skor dan kejadian sesuai cabang olahraga. Volleyball menyimpan skor per set.
5. Sistem menyimpan setiap perubahan secara transaksional dan mencatat audit log.
6. Ketika pertandingan diakhiri, sistem memvalidasi hasil dan mengubah status menjadi finished.
7. Sistem memperbarui statistik dan membangun ulang klasemen terkait; bracket memajukan pemenang bila berlaku.
8. Website publik menampilkan data terbaru berdasarkan status publikasi.

## 10.3 Aturan Status

| **Objek**       | **Status yang disarankan**                                                             | **Keterangan**                                                                             |
|-----------------|----------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------|
| Event           | Draft, Published, Ongoing, Completed, Archived                                         | Status publik dan lifecycle event.                                                         |
| Kompetisi       | Draft, Registration Open, Registration Closed, Scheduled, Ongoing, Completed, Archived | Status operasional kompetisi.                                                              |
| Pendaftaran tim | Pending, Approved, Rejected, Withdrawn                                                 | Untuk alur approval; MVP dapat memakai Approved langsung jika pendaftaran dilakukan admin. |
| Pertandingan    | Scheduled, Live, Break, Finished, Postponed, Cancelled, Suspended                      | Break mencakup jeda antar babak/set; detail period disimpan terpisah bila perlu.           |
| Roster pemain   | Pending, Active, Suspended, Released                                                   | Masa berlaku dan kelayakan pemain per kompetisi.                                           |

## 10.4 Alur Koreksi Hasil
Hasil pertandingan yang telah selesai tidak boleh diedit diam-diam. Pengguna berwenang harus mengajukan atau melakukan koreksi dengan alasan. Sistem menyimpan hasil lama dan hasil baru, mencatat aktor dan waktu, lalu menghitung ulang klasemen, statistik, dan bracket yang terdampak. Perubahan yang membuat pertandingan lanjutan tidak valid harus ditandai untuk review admin.

# 11. Kebutuhan Nonfungsional

| **ID**           | **Kategori**    | **Kebutuhan**                                                                                                                                              |
|------------------|-----------------|------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **NFR-SEC-001**  | Security        | Semua halaman administratif memerlukan autentikasi; setiap request memeriksa permission dan scope event/pertandingan.                                      |
| **NFR-SEC-002**  | Data protection | Password disimpan dengan hashing standar framework; secret dan credential tidak boleh disimpan di repository.                                              |
| **NFR-SEC-003**  | Input safety    | Validasi server-side, proteksi CSRF, escaping output, serta pembatasan upload file wajib diterapkan.                                                       |
| **NFR-DAT-001**  | Integrity       | Operasi skor, hasil, klasemen, dan bracket menggunakan transaksi atau mekanisme konsistensi yang sesuai.                                                   |
| **NFR-AUD-001**  | Auditability    | Aksi sensitif dan koreksi hasil harus dapat ditelusuri.                                                                                                    |
| **NFR-PERF-001** | Performance     | Query listing harus menggunakan pagination, eager loading, dan index pada kolom filter/relasi.                                                             |
| **NFR-PERF-002** | Response time   | Target awal p95 halaman dashboard/publik yang umum di bawah 2 detik pada baseline beban yang disepakati; wajib diuji dan disesuaikan dengan infrastruktur. |
| **NFR-AVL-001**  | Availability    | Aplikasi harus memiliki proses backup dan prosedur pemulihan yang terdokumentasi.                                                                          |
| **NFR-UX-001**   | Usability       | Alur input skor harus dapat digunakan operator pada perangkat desktop maupun mobile.                                                                       |
| **NFR-UX-002**   | Responsive      | Public website dan dashboard harus mendukung desktop, tablet, dan mobile.                                                                                  |
| **NFR-ACC-001**  | Accessibility   | Kontras, label form, navigasi keyboard, dan struktur heading perlu memperhatikan aksesibilitas dasar.                                                      |
| **NFR-MNT-001**  | Maintainability | Business logic per cabang olahraga dipisah melalui service/strategy agar penambahan sport tidak merusak modul lain.                                        |
| **NFR-LOC-001**  | Localization    | Zona waktu dan format tanggal/jam ditampilkan konsisten; default awal Asia/Jakarta dapat diubah sesuai event.                                              |
| **NFR-OBS-001**  | Observability   | Error penting dicatat melalui logging dan dapat ditelusuri tanpa membocorkan data rahasia.                                                                 |
| **NFR-DOCKER-001** | Containerization | Aplikasi wajib dapat dijalankan pada environment development dan testing menggunakan Docker dan Docker Compose dengan konfigurasi yang terdokumentasi. |
| **NFR-DOCKER-002** | Image security | Docker image production menggunakan base image yang terkontrol, dependency yang dipin, proses non-root bila memungkinkan, dan tidak menyertakan secret. |
| **NFR-DOCKER-003** | Environment parity | Konfigurasi development, testing, staging, dan production harus dipisahkan melalui environment variables/configuration tanpa mengubah source code aplikasi. |
| **NFR-DOCKER-004** | Persistence | Data MySQL dan file unggahan yang diperlukan harus disimpan pada persistent volume atau object storage; data penting tidak boleh bergantung pada writable container layer. |
| **NFR-DOCKER-005** | Health & recovery | Service utama harus menyediakan health check yang sesuai, kebijakan restart yang wajar, logging, serta prosedur backup dan restore yang diuji. |
| **NFR-CICD-001** | CI/CD | Pipeline wajib menjalankan build image dan automated tests sebelum image dinyatakan layak untuk staging atau production. |
| **NFR-DEPLOY-001** | Deployment | Production menggunakan image versioned/immutable yang telah diuji; deployment harus memiliki prosedur migrasi database dan rollback yang terdokumentasi. |

# 12. Keamanan dan Audit
- Terapkan autentikasi yang aman dan kebijakan session yang sesuai.

- Gunakan middleware, policy, atau permission check pada setiap resource administratif.

- Pastikan query selalu dibatasi sesuai event_id atau match assignment pengguna yang sedang login.

- Validasi file upload berdasarkan tipe, ukuran, dan ekstensi; simpan file dengan nama yang aman.

- Lindungi endpoint input skor dengan otorisasi, validasi status pertandingan, dan rate limiting bila dibutuhkan.

- Simpan audit trail untuk perubahan skor, hasil, status, roster, jadwal, role, dan penugasan pengguna.

- Hindari menampilkan credential, token, atau data pribadi yang tidak relevan pada halaman publik maupun log.

- Lakukan backup database secara terjadwal dan uji proses restore sebelum production.

## 12.1 Audit Minimal

| **Field audit**         | **Deskripsi**                                                                        |
|-------------------------|--------------------------------------------------------------------------------------|
| actor_user_id           | Pengguna yang melakukan aksi; dapat null untuk proses sistem yang memang terotomasi. |
| action                  | Jenis aksi, misalnya match.score.updated atau roster.player.approved.                |
| entity_type / entity_id | Objek yang diubah.                                                                   |
| before / after          | Snapshot perubahan terpilih; hindari menyimpan credential atau data sensitif.        |
| reason                  | Alasan wajib untuk koreksi hasil atau tindakan sensitif.                             |
| created_at              | Waktu aksi disimpan.                                                                 |
| request metadata        | IP/user agent dapat dicatat sesuai kebijakan privasi dan kebutuhan keamanan.         |

# 13. Integrasi dan Arsitektur Teknis
## 13.1 Rekomendasi Stack

| **Lapisan**  | **Teknologi target**                    | **Catatan**                                                                  |
|--------------|-----------------------------------------|------------------------------------------------------------------------------|
| Backend | Laravel 13.x + PHP 8.3.x | Baseline disetujui 27 November 2026; gunakan patch stabil terbaru dalam versi ini, validasi kompatibilitas package, dan commit composer.lock. |
| Database     | MySQL                                   | Relasional, foreign key, index, transaction; container untuk dev/test.       |
| Frontend     | Blade + Tailwind CSS                    | Server-rendered, responsive, komponen reusable.                              |
| Interaksi UI | Livewire + Alpine.js                    | Untuk form, filter, modal, dan interaksi dashboard.                          |
| Web server   | Nginx                                   | Reverse proxy dan penyaji request HTTP ke PHP-FPM.                           |
| Runtime      | PHP-FPM                                 | Menjalankan aplikasi Laravel di container aplikasi.                          |
| Container    | Docker Engine + Docker Compose          | Environment reproducible untuk development, testing, staging, dan production. |
| Cache/Queue  | Redis (bila diperlukan)                 | Cache, queue, dan kebutuhan koordinasi background jobs.                      |
| Realtime     | Laravel Reverb / Broadcasting           | Opsional pada tahap awal; fallback polling tetap tersedia.                   |
| Charts       | Chart.js                                | Grafik statistik ringkas.                                                    |
| Testing      | PHPUnit atau Pest                       | Unit test dan feature test; dijalankan pada environment container.           |
| CI/CD        | CI pipeline (provider ditentukan)        | Build, test, image validation, dan deployment terkontrol.                    |
| Deployment   | VPS atau container hosting              | HTTPS, persistent storage, health checks, backup, monitoring, dan rollback. |

## 13.2 Prinsip Arsitektur
- Gunakan modular monolith untuk MVP: satu aplikasi Laravel dengan batas modul yang jelas.

- Pisahkan controller, validation/request, authorization/policy, service, model, dan view/component.

- Gunakan service/strategy untuk perhitungan skor, hasil, statistik, dan klasemen per cabang olahraga.

- Simpan aturan kompetisi sebagai konfigurasi terstruktur yang tervalidasi, bukan hardcode di controller.

- Gunakan database sebagai sumber kebenaran; cache standings/statistik harus dapat dibangun ulang.

- Kirim broadcast setelah transaksi database berhasil commit agar publik tidak menerima data yang belum tersimpan.

- Sediakan fallback polling apabila WebSocket tidak tersedia atau koneksi klien terputus.

- Jalankan aplikasi melalui Docker container; gunakan Docker Compose untuk mendefinisikan service dan dependensi pada baseline MVP.

- Pisahkan proses web, queue worker, scheduler, dan Reverb menjadi service/container sesuai kebutuhan operasional; jangan menjalankan beberapa proses jangka panjang yang tidak terkoordinasi dalam satu container.

- Gunakan image yang dapat direproduksi dan diberi versi; hindari penggunaan tag `latest` untuk image production.

- Source code production dikemas ke image; jangan menggunakan bind mount source code sebagai mekanisme deployment production.

- Simpan database dan file unggahan penting pada persistent volume atau object storage.

- Jangan menganggap container sebagai pengganti backup, monitoring, automated testing, atau keamanan aplikasi.

## 13.3 Integrasi Eksternal
Tidak ada integrasi pihak ketiga yang diwajibkan untuk MVP. Email, WhatsApp, payment gateway, penyedia data skor, dan integrasi federasi adalah kandidat fase lanjutan. Integrasi hanya boleh diaktifkan setelah kebutuhan, biaya, kredensial, dan kebijakan data disepakati.

## 13.4 Docker dan Containerization

### Tujuan
Docker menjadi standar lingkungan aplikasi BANANUSPORTEVENT agar service dan dependency dapat dijalankan secara konsisten pada komputer developer, testing, staging, dan production. Containerization ditujukan untuk meningkatkan reproducibility, mempermudah onboarding, menyederhanakan deployment, dan mengurangi bug yang disebabkan perbedaan konfigurasi lingkungan.

> **Batasan penting:** Docker tidak menjamin aplikasi bebas bug. Kualitas production tetap bergantung pada automated testing, review kode, konfigurasi keamanan, observability, backup, dan proses deployment yang benar.

### Komponen Container

| **Service/container** | **Tanggung jawab** | **Ketentuan** |
|-----------------------|--------------------|---------------|
| `app` | Menjalankan aplikasi Laravel melalui PHP-FPM. | Image aplikasi dibangun dari Dockerfile proyek. |
| `webserver` | Menerima HTTP/HTTPS dan meneruskan request ke PHP-FPM. | Nginx; konfigurasi production tidak menampilkan detail internal. |
| `database` | Menyediakan MySQL. | Wajib persistent storage pada development dan production jika database dijalankan sebagai container. |
| `redis` | Cache dan queue backend. | Opsional sesuai kebutuhan; bukan prasyarat untuk menjalankan MVP sederhana. |
| `queue-worker` | Menjalankan Laravel queue worker. | Service terpisah; harus dapat dihentikan dan dimulai ulang dengan aman. |
| `scheduler` | Menjalankan Laravel scheduler. | Pastikan hanya satu scheduler aktif untuk satu deployment kecuali desain mendukung koordinasi terdistribusi. |
| `reverb` | Menyediakan WebSocket melalui Laravel Reverb. | Diaktifkan jika fitur realtime digunakan; endpoint harus dilindungi dan dikonfigurasi melalui environment variables. |

Tidak semua service harus diaktifkan pada setiap tahap. `app`, `webserver`, dan database merupakan baseline development; service lain ditambahkan ketika fitur terkait diterapkan.

### Dockerfile dan Image Requirements
- Sediakan `Dockerfile` yang terdokumentasi untuk membangun image aplikasi.
- Gunakan build stage yang sesuai agar tool development tidak ikut ke image runtime production.
- Gunakan base image yang spesifik dan terkontrol; pin versi dependency dan hindari tag `latest` untuk production.
- Jalankan proses aplikasi dengan user non-root jika kompatibel dengan kebutuhan runtime.
- Sediakan `.dockerignore` untuk mencegah file lokal, cache, secret, dan dependency yang tidak diperlukan masuk build context.
- Jangan memasukkan `.env`, password, API key, private key, atau credential lain ke dalam image, build argument, maupun repository.
- Image production harus berisi asset dan dependency yang diperlukan runtime, bukan seluruh tool development.
- Build image harus dapat direproduksi dari source code dan file dependency yang tersimpan di repository.

### Docker Compose Requirements
Sediakan file Docker Compose untuk menjalankan service lokal secara terkoordinasi. Konfigurasi development dan production harus dipisahkan atau menggunakan override/configuration yang jelas agar port, volume, logging, dan environment tidak tertukar.

Persyaratan minimum:
- Service memiliki nama, network, dependency, dan environment variables yang jelas.
- Gunakan health check untuk service yang mendukung pemeriksaan kesiapan.
- Atur persistent volume untuk database dan data unggahan yang perlu dipertahankan.
- Jangan mempublikasikan port MySQL/Redis ke jaringan publik pada production.
- Gunakan restart policy yang sesuai untuk service production.
- Log container diarahkan ke stdout/stderr atau mekanisme logging yang dapat dikumpulkan.
- Sediakan perintah terdokumentasi untuk build, start, stop, restart, status, logs, migration, seeding, dan test.

### Pemisahan Environment

| **Environment** | **Tujuan** | **Konfigurasi utama** |
|-----------------|------------|-----------------------|
| Development | Pengembangan harian. | Docker Compose, data lokal, debug sesuai kebutuhan, bind mount source code diperbolehkan. |
| Testing | Menjalankan unit/feature test secara konsisten. | Database/test service terisolasi; data uji dapat dibuat dan dibersihkan dengan aman. |
| Staging | Simulasi sebelum production dan User Acceptance Test. | Konfigurasi mendekati production, secret terpisah, tidak memakai data pribadi production tanpa izin. |
| Production | Melayani pengguna sebenarnya. | Debug nonaktif, HTTPS, secret aman, image versioned, persistent storage, monitoring, backup, dan akses jaringan terbatas. |

`APP_ENV`, `APP_DEBUG`, database credentials, broadcasting credentials, dan konfigurasi sensitif lain harus diberikan melalui environment/secret management yang sesuai. Nilai production tidak boleh disalin ke file konfigurasi development atau repository.

### Persistent Data dan Database
- Data MySQL tidak boleh hanya berada pada writable layer container.
- Gunakan Docker named volume atau storage persisten yang dikelola platform.
- File unggahan event, logo, poster, dan foto harus disimpan pada persistent volume atau object storage; jangan mengandalkan filesystem container yang dapat diganti saat deployment.
- Backup database harus dijadwalkan, dienkripsi sesuai kebutuhan, disimpan terpisah dari host utama, dan diuji melalui proses restore berkala.
- Jika MySQL production ditempatkan di luar Docker (misalnya layanan database terkelola atau server database terpisah), aplikasi container harus dapat terhubung secara aman tanpa mengekspos credential.
- Migration production dijalankan sebagai langkah deployment terkontrol, bukan otomatis oleh setiap replica/container aplikasi saat startup.

### Production Runtime
- Gunakan Nginx dan PHP-FPM atau pola runtime production lain yang disetujui setelah validasi teknis.
- Jangan menggunakan `php artisan serve` sebagai web server production.
- Jangan menggunakan bind mount source code sebagai mekanisme deployment production.
- Jalankan web app, queue worker, scheduler, dan Reverb sesuai kebutuhan sebagai service terkelola.
- Siapkan graceful shutdown agar request atau job yang sedang berjalan dapat ditangani dengan benar.
- Terapkan HTTPS melalui reverse proxy/load balancer atau terminasi TLS yang sesuai.
- Batasi akses jaringan ke database, Redis, Reverb, dan service internal hanya untuk komponen yang memerlukannya.
- Sediakan health/readiness check yang memeriksa kesiapan aplikasi dan dependency penting tanpa membocorkan detail sensitif.
- Tetapkan resource limit dan restart policy berdasarkan kapasitas server dan hasil uji beban.

### Docker Architecture Overview

```mermaid
flowchart TB
    CLIENT[Pengunjung dan Admin] --> HTTPS[HTTPS / Reverse Proxy]
    HTTPS --> NGINX[Nginx Container]
    NGINX --> APP[Laravel App / PHP-FPM]
    APP --> DB[(MySQL / Persistent Storage)]
    APP --> REDIS[(Redis - opsional)]
    APP --> WORKER[Queue Worker]
    SCHED[Scheduler] --> APP
    APP --> REVERB[Reverb - opsional]
    REVERB --> CLIENT
```

Diagram ini menggambarkan pemisahan tanggung jawab secara konseptual. Implementasi final harus menyesuaikan kebutuhan deployment dan kemampuan hosting.

## 13.5 CI/CD dan Deployment Workflow

### Pipeline Otomatis
Pipeline CI/CD wajib dapat menjalankan tahapan berikut ketika ada perubahan kode yang akan digabungkan atau dirilis:
1. Checkout source code dan memvalidasi konfigurasi pipeline.
2. Memasang dependency aplikasi secara konsisten.
3. Membangun Docker image.
4. Menjalankan pemeriksaan format/lint dan static analysis bila dikonfigurasi.
5. Menjalankan unit test dan feature test.
6. Menjalankan pemeriksaan migration dan konfigurasi penting pada environment uji.
7. Melakukan pemeriksaan image/dependency vulnerabilities sesuai kemampuan tool yang dipilih.
8. Memberi versi/tag unik pada image yang lulus dan menyimpannya pada registry yang disetujui.
9. Mempromosikan image yang sama ke staging dan production setelah persetujuan yang diperlukan.

Pipeline wajib menghentikan proses rilis jika pemeriksaan atau test wajib gagal. Test harus memakai database dan service uji, bukan database production.

### Deployment Workflow
1. Developer membuat perubahan dan menjalankan test lokal.
2. Perubahan ditinjau melalui pull request/code review.
3. CI membangun image dan menjalankan automated tests.
4. Image yang lulus dideploy ke staging.
5. Tim melakukan smoke test dan User Acceptance Test sesuai cakupan rilis.
6. Backup database dilakukan sebelum perubahan yang berisiko pada data/schema.
7. Rilis production menggunakan image versioned yang sudah diuji.
8. Migration database dijalankan sebagai langkah terkontrol dengan rencana kompatibilitas dan rollback.
9. Health check, log, error rate, queue, dan koneksi database dipantau setelah deployment.
10. Jika rilis gagal, jalankan prosedur rollback aplikasi dan pemulihan database sesuai rencana yang sudah diuji.

### Migration dan Rollback
- Migration harus ditinjau sebelum dijalankan pada production.
- Utamakan migration yang kompatibel dengan versi aplikasi sebelumnya selama rolling/redeploy diperlukan.
- Perubahan data yang tidak dapat dibalik harus memiliki backup dan recovery plan.
- Rollback image tidak otomatis membalikkan perubahan schema atau data; prosedur database harus direncanakan terpisah.
- Jangan menghapus volume, database, atau file production saat menjalankan perintah cleanup/rebuild container.

### Dokumentasi Operasional Wajib
Repository harus menyediakan dokumentasi yang menjelaskan:
- Prasyarat Docker Engine dan Docker Compose.
- Cara menyiapkan file environment tanpa membagikan secret.
- Cara build dan menjalankan seluruh service.
- Cara menjalankan migration, seeder, dan automated test.
- Cara melihat status dan log container.
- Cara restart service dan menjalankan queue/scheduler.
- Cara backup dan restore database serta file unggahan.
- Cara deploy image baru dan melakukan rollback.
- Cara memeriksa health check dan menangani service yang gagal.

Penyedia CI/CD, container registry, dan secret manager dapat dipilih saat setup repository dan infrastruktur. PRD tidak mengunci vendor tertentu.

# 14. Kriteria Penerimaan MVP

| **ID**     | **Kriteria penerimaan**                                                                                                                   |
|------------|-------------------------------------------------------------------------------------------------------------------------------------------|
| **AC-001** | Super Admin dapat membuat dan mengelola sedikitnya dua event yang berjalan bersamaan.                                                     |
| **AC-002** | Satu event dapat memiliki lebih dari satu kompetisi dan cabang olahraga dapat dipilih pada level kompetisi.                               |
| **AC-003** | Event Admin hanya dapat melihat dan mengelola event yang ditugaskan.                                                                      |
| **AC-004** | Match Operator hanya dapat mengoperasikan pertandingan yang ditugaskan.                                                                   |
| **AC-005** | Satu master tim dapat didaftarkan ke lebih dari satu kompetisi tanpa membuat duplikasi identitas tim.                                     |
| **AC-006** | Satu master pemain dapat memiliki roster yang berbeda pada kompetisi berbeda.                                                             |
| **AC-007** | Sistem mencegah pendaftaran aktif ganda seorang pemain ke dua tim dalam kompetisi yang sama, kecuali pengecualian diaktifkan dan diaudit. |
| **AC-008** | DSP per pertandingan tersimpan terpisah dari roster kompetisi, memuat nama, nomor punggung, posisi, dan pembagian inti/cadangan. |
| **AC-009** | Sistem dapat membuat jadwal dan menolak konflik waktu tim atau venue berdasarkan aturan yang ditetapkan.                                  |
| **AC-010** | Skor sepak bola dan futsal dapat dimasukkan dan disimpan dengan audit perubahan.                                                          |
| **AC-011** | Volleyball menyimpan skor per set dan menentukan pemenang berdasarkan konfigurasi kompetisi.                                              |
| **AC-012** | Hanya pertandingan final yang valid yang dihitung ke klasemen.                                                                            |
| **AC-013** | Klasemen dapat dihitung ulang dan hasilnya konsisten dengan seluruh pertandingan final yang valid.                                        |
| **AC-014** | Single-elimination bracket dapat memajukan pemenang ke pertandingan berikutnya setelah hasil final.                                       |
| **AC-015** | Pengunjung dapat melihat event terbit, kompetisi, jadwal, hasil, klasemen, tim, dan bracket yang tersedia.                                |
| **AC-016** | Live score publik diperbarui melalui polling atau WebSocket tanpa memerlukan refresh manual penuh.                                        |
| **AC-017** | Koreksi hasil final menyimpan nilai sebelum/sesudah, alasan, aktor, dan waktu serta memicu kalkulasi ulang data terkait.                  |
| **AC-018** | Unit test dan feature test untuk aturan olahraga, authorization, penjadwalan, dan alur hasil lulus.                                       |
| **AC-019** | Developer dapat menjalankan aplikasi dan service baseline menggunakan Docker Compose berdasarkan dokumentasi repository.                         |
| **AC-020** | Docker image aplikasi dapat dibangun secara reproducible dan tidak mengandung file `.env` atau credential rahasia.                               |
| **AC-021** | Automated test wajib dapat dijalankan pada environment containerized dan pipeline menolak rilis jika test wajib gagal.                            |
| **AC-022** | Database dan file unggahan penting tetap tersedia setelah container dibuat ulang karena disimpan pada persistent storage.                        |
| **AC-023** | Environment staging dan production menggunakan konfigurasi terpisah; production menjalankan debug mode nonaktif dan HTTPS.                      |
| **AC-024** | Service production utama memiliki health check/logging, serta backup database dan prosedur restore yang terdokumentasi dan pernah diuji.          |
| **AC-025** | Deployment menggunakan image versioned yang sudah lulus test, dengan prosedur migration, verifikasi pascadeploy, dan rollback terdokumentasi.     |

## 14.1 Kriteria Penerimaan Tambahan — Registrasi dan DSP

| ID | Kriteria |
|---|---|
| **AC-026** | Pengunjung tanpa akun dapat mengirim nama tim, nama penanggung jawab, nomor kontak, dan roster awal berisi nama pemain, nomor punggung, serta posisi ke kompetisi yang sedang membuka pendaftaran. |
| **AC-027** | Pengajuan dimulai sebagai pending, tidak tampil sebagai peserta resmi, dan tidak mengubah master tim/pemain sebelum disetujui admin. Admin dapat menyetujui atau menolak dengan alasan dan audit trail. |
| **AC-028** | Submit berulang tidak menggandakan pengajuan akibat retry; batas laju dan validasi server menolak spam serta data tidak valid. Kontak tidak muncul dalam respons atau halaman publik. |
| **AC-029** | Admin hanya dapat review dalam event yang ditugaskan. Pengunjung tidak dapat membaca pengajuan orang lain atau mengubah roster/master melalui formulir publik. |
| **AC-030** | DSP hanya menerima pemain eligible dari roster tim yang bertanding; pemain tidak boleh terdaftar dua kali atau sekaligus menjadi inti dan cadangan. Batas jumlah mengikuti regulasi olahraga/kompetisi. |
| **AC-031** | Super Admin, Event Admin sesuai scope, dan operator yang ditugaskan dengan izin DSP dapat mengelola DSP serta mengunduh PDF; akses langsung ke endpoint juga diperiksa. |
| **AC-032** | PDF memuat identitas event/kompetisi, pertandingan, tim, jadwal/venue bila tersedia, daftar inti/cadangan dengan nama, nomor punggung, posisi, serta waktu cetak. Data hilang ditandai belum ditetapkan, bukan direkayasa. |
| **AC-033** | Perubahan DSP diaudit; PDF selalu dihasilkan dari versi tersimpan dan mencantumkan waktu pembaruan DSP. PDF bukan tautan publik; data kontak penanggung jawab tidak dicetak. |

# 15. Risiko, Ketergantungan, dan Mitigasi

| **Risiko**                                            | **Dampak**                                                     | **Mitigasi**                                                                  |
|-------------------------------------------------------|----------------------------------------------------------------|-------------------------------------------------------------------------------|
| Aturan kompetisi berbeda antar penyelenggara.         | Klasemen atau hasil tidak sesuai regulasi.                     | Konfigurasi aturan per kompetisi; review aturan sebelum event dipublikasikan. |
| Model roster tidak dipisahkan dari master tim/pemain. | Data pemain dan nomor punggung saling menimpa antar kompetisi. | Pertahankan model global identity + roster per kompetisi + lineup per match.  |
| Koreksi skor tidak diaudit.                           | Klasemen dan bracket sulit dipercaya.                          | Wajibkan audit log, alasan koreksi, dan rebuild data turunan.                 |
| Hak akses hanya diperiksa di UI.                      | Pengguna dapat mengakses data event lain melalui URL/API.      | Lakukan authorization di backend pada setiap request/resource.                |
| Konflik jadwal tidak dicegah.                         | Tim atau venue dijadwalkan ganda.                              | Validasi konflik saat create/update dan sediakan peringatan benturan.         |
| Realtime bergantung pada infrastruktur.               | Live score tidak selalu langsung tampil.                       | Fallback polling dan status koneksi yang jelas.                               |
| Ruang lingkup MVP melebar.                            | Pengembangan terlambat dan kualitas turun.                     | Kunci MVP dan pindahkan fitur nice-to-have ke roadmap lanjutan.               |
| Data pertandingan belum lengkap.                      | Statistik pemain kurang akurat.                                | Tentukan field wajib per sport dan sediakan indikator kelengkapan data.       |
| Environment Docker berbeda antar developer/server.   | Aplikasi berjalan di lokal tetapi gagal di staging/production. | Gunakan image terkontrol, Compose, environment terpisah, dan smoke test staging. |
| Container dianggap sebagai jaminan bebas bug.         | Pengujian, backup, dan monitoring diabaikan.                   | Tegaskan Docker sebagai konsistensi runtime; tetap wajibkan QA, security, backup, dan observability. |
| Data disimpan di filesystem container.                | Data hilang ketika container diganti.                          | Gunakan persistent volume/object storage dan uji restore. |
| Migration production tidak kompatibel.               | Deployment gagal atau data production rusak.                   | Review migration, backup, strategi expand/contract, dan rollback terpisah. |
| Secret masuk ke image atau repository.               | Credential bocor dan layanan dapat diakses pihak tidak berwenang. | Gunakan environment/secret management; lakukan pemeriksaan repository dan image. |

## 15.1 Ketergantungan
- Keputusan regulasi kompetisi dari penyelenggara untuk masing-masing cabang olahraga.

- Ketersediaan lingkungan PHP/Laravel, MySQL, storage, dan konfigurasi server.

- Aset visual event seperti logo, poster, identitas tim, dan foto pemain jika digunakan.

- Penetapan siapa yang bertanggung jawab sebagai Super Admin, Event Admin, dan Operator.

- Kebijakan publikasi profil pemain dan data pribadi.

# 16. Asumsi dan Keputusan yang Perlu Dikonfirmasi
## 16.1 Asumsi Baseline

| **ID** | **Asumsi**                                                                                                      |
|--------|-----------------------------------------------------------------------------------------------------------------|
| A-01   | Platform BANANUSPORTEVENT dikelola secara terpusat; setiap event dapat memiliki admin dan operator tersendiri.          |
| A-02   | Cabang olahraga awal yang diprioritaskan adalah sepak bola, futsal, dan volleyball.                             |
| A-03   | Tim dan pemain memiliki identitas global, sedangkan pendaftaran tim dan roster berada di tingkat kompetisi.     |
| A-04   | MVP menerima pendaftaran tim melalui formulir publik tanpa akun, dengan kontak penanggung jawab dan review admin; pengelolaan setelah pengiriman hanya oleh admin berwenang.                       |
| A-05   | Public website hanya menampilkan event dan data yang dipublikasikan.                                            |
| A-06   | Bahasa utama awal adalah Bahasa Indonesia dan zona waktu default adalah Asia/Jakarta.                           |
| A-07   | Laravel 13.x + PHP 8.3.x + MySQL menjadi stack target; instalasi runtime dan kompatibilitas package wajib diverifikasi sebelum bootstrap.            |
| A-08   | MVP mendukung single elimination; double elimination penuh dapat menjadi pengembangan lanjutan bila dibutuhkan. |
| A-09   | Docker dan Docker Compose menjadi standar containerization untuk development, testing, staging, dan deployment MVP. |
| A-10   | CI/CD wajib menjalankan build dan automated tests; penyedia pipeline dan registry dipilih saat setup repository. |
| A-11   | Database production dapat berjalan sebagai service terpisah atau container dengan persistent storage; pilihan final mengikuti kapasitas dan kebijakan infrastruktur. |

## 16.2 Keputusan yang Masih Terbuka

| **ID** | **Pertanyaan keputusan**                                                | **Rekomendasi awal**                                                                  |
|--------|-------------------------------------------------------------------------|---------------------------------------------------------------------------------------|
| D-01   | Apakah satu event dapat memiliki kompetisi lintas cabang olahraga?      | Rekomendasi: ya; cabang olahraga ditentukan per kompetisi.                            |
| D-02   | Apakah pendaftaran tim perlu approval?                                  | Diputuskan: pendaftaran publik tanpa akun; admin menyetujui atau menolak setelah review.               |
| D-03   | Apakah satu pemain boleh pindah tim dalam kompetisi yang sama?          | MVP: tidak boleh memiliki dua roster aktif; transfer perlu proses dan riwayat khusus. |
| D-04   | Apakah lineup wajib sebelum pertandingan dimulai?                       | DSP per pertandingan dan ekspor PDF wajib tersedia pada MVP; kewajiban pengisian sebelum kickoff mengikuti regulasi kompetisi.                       |
| D-05   | Apakah klasemen boleh mendapat pengurangan/penambahan poin manual?      | Rekomendasi: ya, hanya melalui adjustment terpisah yang diaudit.                      |
| D-06   | Apakah live score harus WebSocket sejak peluncuran pertama?             | Rekomendasi: polling sebagai baseline; WebSocket diaktifkan jika hosting mendukung.   |
| D-07   | Apakah statistik pemain yang ditampilkan publik memerlukan persetujuan? | Perlu kebijakan privasi dan aturan publikasi data pemain.                             |
| D-08   | Apakah fitur ekspor PDF/CSV wajib pada MVP?                             | Diputuskan: PDF DSP wajib pada MVP; CSV dan ekspor laporan lain tetap lanjutan.         |
| D-09   | CI/CD provider dan container registry apa yang digunakan?                | Vendor-neutral pada PRD; pilih berdasarkan repository dan infrastruktur saat setup.  |
| D-10   | Apakah MySQL production dijalankan di container yang sama host atau layanan terpisah? | Rekomendasi: database terpisah/managed bila tersedia; jika satu VPS, wajib persistent volume, firewall, backup off-host, dan restore test. |

# 17. Roadmap Implementasi

| **Tahap** | **Fokus**                | **Output utama**                                                                         |
|-----------|--------------------------|------------------------------------------------------------------------------------------|
| Phase 1   | Analisis & desain sistem | Finalisasi PRD, ERD, data dictionary, permission matrix, user flow, acceptance criteria. |
| Phase 2   | Project foundation       | Repository, Dockerfile, Docker Compose development, Laravel setup, database, authentication, role/permission, layout dasar. |
| Phase 3   | Core management          | Dashboard, event, sports, competition, users, team, player, registration, roster.        |
| Phase 4   | Competition setup        | Grup, stage, venue, schedule, fixture, bracket dasar.                                    |
| Phase 5   | Match operations         | Match center, input skor, match events, volleyball set score, audit trail.               |
| Phase 6   | Competition engine       | Standing calculator per sport, statistik, rebuild, advancement bracket.                  |
| Phase 7   | Public website           | Homepage, event detail, fixtures, results, live score, standings, teams, bracket.        |
| Phase 8   | Realtime & hardening     | Reverb/broadcasting, fallback polling, Docker production image, CI pipeline, security review, performance, health checks, backup. |
| Phase 9   | UAT & deployment         | Test skenario, perbaikan bug, dokumentasi Docker/operasional, staging/UAT, backup/restore test, deployment production, dan rollback drill. |

## 17.1 Definition of Done per Modul
- Requirement dan alur pengguna telah dipahami dan disetujui.

- Migration, relasi, validasi, authorization, dan UI sudah diterapkan.

- Tidak ada tombol atau aksi utama yang bersifat dekoratif/tidak berfungsi.

- Unit test atau feature test sesuai risiko modul telah dijalankan dan lulus.

- Empty state, loading state, error state, dan feedback sukses/gagal tersedia.

- Dokumentasi perubahan dan keterbatasan telah diperbarui.
- Service yang dibutuhkan dapat dibangun dan dijalankan melalui Docker Compose sesuai dokumentasi.
- Automated tests yang relevan lulus di environment containerized.
- Tidak ada secret atau file environment sensitif yang ikut ke repository maupun Docker image.
- Perubahan database dan file penting memiliki strategi persistence, backup, dan recovery yang sesuai.

# 18. Glosarium

| **Istilah**                   | **Definisi**                                                                                  |
|-------------------------------|-----------------------------------------------------------------------------------------------|
| Event                         | Kegiatan olahraga yang menjadi wadah satu atau lebih kompetisi.                               |
| Competition                   | Kompetisi dalam suatu event, dengan cabang olahraga dan regulasi tertentu.                    |
| Sport                         | Cabang olahraga seperti sepak bola, futsal, atau volleyball.                                  |
| Global Team                   | Identitas tim yang dibuat satu kali dan dapat digunakan di beberapa kompetisi.                |
| Team Competition Registration | Catatan keikutsertaan suatu tim pada kompetisi tertentu.                                      |
| Global Player                 | Identitas pemain yang disimpan terpusat dan dapat didaftarkan pada kompetisi berbeda.         |
| Competition Roster            | Daftar pemain yang didaftarkan oleh suatu tim untuk satu kompetisi.                           |
| Match Lineup                  | Pemain yang dipilih/diturunkan pada satu pertandingan tertentu.                               |
| Fixture                       | Jadwal pertandingan yang direncanakan.                                                        |
| Standings                     | Tabel klasemen yang dihitung dari hasil pertandingan dan aturan kompetisi.                    |
| Bracket                       | Bagan babak gugur yang menunjukkan jalur pertandingan dan tim yang lolos.                     |
| Match Event                   | Kejadian di dalam pertandingan, misalnya gol, kartu, pergantian, atau foul.                   |
| Audit Trail                   | Riwayat tindakan/perubahan yang merekam aktor, waktu, dan detail perubahan.                   |
| MVP                           | Minimum Viable Product: versi pertama dengan rangkaian fungsi inti yang siap diuji/digunakan. |
| Docker                        | Platform untuk membangun dan menjalankan aplikasi dalam container.                            |
| Container                     | Unit runtime terisolasi yang berisi aplikasi dan dependency yang diperlukan.                   |
| Docker Image                  | Paket immutable yang digunakan untuk membuat container.                                        |
| Docker Compose                | Tool untuk mendefinisikan dan menjalankan beberapa service container bersama-sama.              |
| Persistent Volume              | Penyimpanan yang tetap tersedia meskipun container dibuat ulang atau diganti.                   |
| Health Check                  | Pemeriksaan untuk mengetahui apakah service siap dan berfungsi.                                |
| CI/CD                         | Otomatisasi proses integrasi, pengujian, build, dan deployment aplikasi.                        |
| Staging                       | Environment pra-production untuk pengujian sebelum rilis ke pengguna sebenarnya.               |

# Penutup
PRD versi 1.1 ini menetapkan baseline kebutuhan BANANUSPORTEVENT sebagai platform multi-event, multi-sport, dan multi-admin, serta menambahkan Docker/containerization dan pipeline delivery sebagai standar teknis proyek. Keputusan penting tentang model tim global, pemain global, roster per kompetisi, lineup per pertandingan, konsistensi environment, persistent storage, dan deployment yang dapat dipulihkan harus dipertahankan dalam desain teknis. Docker membantu menjaga konsistensi runtime, tetapi tidak menggantikan automated testing, security review, backup, monitoring, dan pengujian pada staging. Sebelum development penuh dimulai, stakeholder perlu meninjau bagian asumsi dan keputusan terbuka, terutama regulasi cabang olahraga, proses peserta, kebijakan transfer pemain, kebutuhan real-time, serta detail infrastruktur production.

> **Langkah berikutnya**
>
> Gunakan PRD versi 1.1 ini untuk menyusun Software Requirement Specification (SRS), ERD final, data dictionary, permission matrix terperinci, Docker development setup, CI pipeline plan, dan backlog implementasi Phase 1. Setelah rancangan tersebut disetujui, lanjutkan ke setup proyek Laravel berbasis Docker.

> **Keputusan environment — 27 November 2026:** development awal memakai PHP lokal 8.3.6 tanpa upgrade dan tanpa Docker. Laravel 13.x mensyaratkan PHP minimal 8.3. Validasi ekstensi dan dependency wajib; jangan gunakan `--ignore-platform-reqs`. Docker ditunda, bukan prasyarat development lokal. Milestone container/CI berbasis Docker tetap belum selesai sampai diverifikasi.
