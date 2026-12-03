# BANANUSPORTEVENT — UI/UX Design Specification

**Dokumen:** `BANANUSPORTEVENT_DESAIN_v1.0.md`  
**Versi:** 1.0  
**Status:** Draft untuk review — scope registrasi dan DSP diselaraskan 27 November 2026  
**Berdasarkan:** `BANANUSPORTEVENT_PRD_v1.1.md` dan `BANANUSPORTEVENT_SYSTEM_ARCHITECTURE_v1.0.md`  
**Platform:** Responsive web application  
**Bahasa antarmuka awal:** Bahasa Indonesia  

---

## 1. Tujuan Dokumen

Dokumen ini menjadi acuan visual dan pengalaman pengguna untuk BANANUSPORTEVENT. Dokumen menjelaskan design direction, design tokens, pola layout, navigasi, komponen, perilaku responsif, dan kebutuhan antarmuka untuk website publik serta dashboard pengelola.

Dokumen ini melengkapi PRD, System Architecture, dan Database ERD. Dokumen ini bukan pengganti requirement fungsional dan bukan keputusan implementasi backend.

### 1.1 Tujuan UX

1. Pengunjung dapat menemukan event, jadwal, hasil, klasemen, tim, dan statistik dengan cepat.
2. Admin dapat mengelola banyak event tanpa tertukar konteks event yang sedang dikerjakan.
3. Operator dapat memperbarui skor dengan cepat dan minim kesalahan, termasuk dari perangkat mobile.
4. Informasi pertandingan mudah dipindai secara visual dan statusnya selalu jelas.
5. Pola antarmuka konsisten di seluruh cabang olahraga, sambil tetap menampilkan detail aturan setiap olahraga.

### 1.2 Prinsip Desain

- **Clarity first:** informasi pertandingan, status, dan tindakan utama harus langsung terbaca.
- **Sport-aware, not sport-locked:** sistem visual konsisten, tetapi komponen skor dan statistik mengikuti karakter olahraga.
- **Context always visible:** event dan kompetisi aktif harus terlihat di dashboard admin.
- **Action safety:** tindakan yang mengubah hasil resmi memerlukan konfirmasi dan umpan balik yang jelas.
- **Responsive by default:** halaman publik dan alat operator tetap dapat digunakan di layar kecil.
- **Accessible:** jangan mengandalkan warna saja untuk menyampaikan status.
- **Data honesty:** jangan menampilkan skor, klasemen, statistik, atau status live palsu sebagai data aktual.

---

## 2. Product Experience dan Brand Direction

### 2.1 Brand Positioning

BANANUSPORTEVENT adalah platform manajemen event olahraga multi-event dan multi-sport. Identitas visual harus terasa profesional, energik, tepercaya, dan cocok untuk kompetisi komunitas hingga penyelenggara yang lebih besar.

### 2.2 Arah Visual

**Arah utama: Modern Sports Operations.**

Karakter visual:
- Tampilan modern, rapi, dan fungsional.
- Midnight Black untuk navbar, hero, dan footer; Ice Gray sebagai latar konten; Electric Lime sebagai aksen untuk CTA, tombol, dan status pertandingan; Graphite untuk kartu gelap dan elemen sekunder.
- Latar netral agar tabel, skor, dan statistik mudah dibaca.
- Warna aksen digunakan secara terukur untuk tindakan utama dan status penting.
- Foto olahraga digunakan pada area editorial seperti hero dan kartu event, bukan sebagai dekorasi di setiap komponen.
- Hindari efek neon berlebihan, gradient berlebihan, glassmorphism yang mengurangi keterbacaan, dan animasi yang tidak membantu tugas.

### 2.3 Logo dan Wordmark

- Gunakan wordmark teks `BANANUSPORTEVENT` sebagai placeholder sampai aset logo resmi tersedia.
- Jangan membuat atau mengasumsikan logo final tanpa persetujuan pemilik produk.
- Sediakan area untuk logo pada header publik, sidebar admin, halaman login, dan footer.
- Logo harus memiliki varian untuk latar terang dan gelap apabila aset final sudah tersedia.

---

## 3. Design Tokens

Gunakan CSS variables atau konfigurasi theme Tailwind sebagai sumber token tunggal. Hindari mendefinisikan warna berbeda secara acak pada setiap halaman.

### 3.1 Color Palette

| Token | Nilai | Penggunaan |
|---|---|---|
| `midnight` | `#101114` | Warna utama: navbar, hero, footer, sidebar admin; juga teks utama pada area terang |
| `lime` | `#C7F000` | Warna aksen: CTA, tombol utama, menu aktif, status pertandingan |
| `lime-hover` | `#B3D800` | Hover/pressed tombol utama (turunan `lime`, diperlukan karena belum ada di palet awal) |
| `white` | `#FFFFFF` | Warna kontras: teks pada area gelap, kartu, tabel, panel |
| `page` | `#F3F5F7` | Ice Gray: latar halaman, konten, dan section informasi |
| `graphite` | `#252A32` | Warna pendukung: kartu gelap, elemen sekunder, border pada area gelap |
| `text-primary` | `#101114` | Teks utama dan heading pada area terang |
| `text-secondary` | `#5B6470` | Teks sekunder dan metadata pada area terang |
| `text-on-dark` | `#FFFFFF` | Teks utama pada `midnight` dan `graphite` |
| `text-on-dark-muted` | `#B4BAC4` | Teks sekunder pada area gelap |
| `on-lime` | `#101114` | Teks dan ikon di atas `lime` (jangan memakai putih) |
| `border` | `#DDE1E6` | Garis tabel dan border kartu pada area terang |
| `border-subtle` | `#E8EBEF` | Garis pemisah ringan |
| `focus-ring` | `#101114` / `#C7F000` | Fokus keyboard: hitam pada area terang, lime pada area gelap |
| `status-success` | `#2F6B3F` | Indikator `Tersimpan` dan konfirmasi sukses (bukan aksen merek) |

Ketentuan:
- Electric Lime hanya untuk tombol primary action, menu aktif, dan penekanan penting seperti status pertandingan. Tombol sekunder memakai border abu.
- Lime tidak boleh dipakai sebagai warna teks atau garis tipis pada latar terang karena kontrasnya rendah; di latar terang gunakan `midnight`.
- Badge LIVE berupa pil `midnight` dengan teks dan titik `lime`, selalu disertai teks `LIVE`.
- Warna status wajib disertai label atau ikon, bukan warna saja.
- Pastikan kombinasi teks dan latar memenuhi kontras WCAG AA (teks di atas `lime` memakai `#101114`, bukan putih).
- Hindari gradient, glow, glassmorphism. Utamakan keterbacaan jadwal dan skor.

### 3.2 Typography

Font utama: **Inter** atau **Plus Jakarta Sans**. Pilih satu sebagai font utama pada implementasi; gunakan fallback `system-ui, sans-serif`.

| Style | Ukuran awal | Weight | Penggunaan |
|---|---:|---:|---|
| Display | 40–48 px | 700 | Hero headline desktop |
| H1 | 32 px | 700 | Judul halaman utama |
| H2 | 24 px | 700 | Judul section |
| H3 | 20 px | 600 | Judul kartu/panel |
| H4 | 16 px | 600 | Judul komponen |
| Body | 14–16 px | 400 | Konten utama |
| Label | 12–14 px | 500 | Label field dan metadata |
| Caption | 12 px | 400 | Timestamp dan helper text |
| Score | 32–48 px | 700/800 | Skor pertandingan |

Ketentuan:
- Gunakan angka tabular (`font-variant-numeric: tabular-nums`) untuk skor, waktu, dan statistik.
- Hindari teks body terlalu kecil; ukuran 12 px hanya untuk metadata singkat.
- Judul dan label menggunakan Bahasa Indonesia yang konsisten.

### 3.3 Spacing dan Layout

Gunakan skala berbasis 4 px:

`4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80 px`.

- Container publik desktop: maksimum sekitar 1200–1280 px.
- Konten dashboard: fluid dengan padding horizontal 24 px desktop.
- Padding mobile: 16 px.
- Jarak antar-section: 48–64 px pada halaman publik; 24–32 px pada dashboard.
- Gunakan grid dan alignment yang konsisten, bukan margin ad hoc.

### 3.4 Radius, Border, dan Elevation

- Input dan tombol: radius 8–10 px.
- Kartu: radius 12–16 px.
- Modal/drawer: radius 16 px.
- Border default: 1 px solid token `border`.
- Shadow gunakan secara ringan untuk dropdown, popover, sticky header, dan modal.
- Jangan memberi shadow tebal ke seluruh kartu.

### 3.5 Iconography

- Gunakan satu keluarga ikon yang konsisten, direkomendasikan Lucide.
- Ikon harus memiliki ukuran konsisten: 16, 18, 20, atau 24 px.
- Ikon tanpa teks hanya digunakan untuk tindakan yang sudah umum dan wajib memiliki accessible label/tooltip.
- Hindari mencampur ikon outline dan filled dari keluarga yang berbeda.

---

## 4. Information Architecture dan Navigasi

Aplikasi memiliki dua pengalaman utama: **Public Website** dan **Admin Dashboard**. Match Operator memiliki tampilan operasional yang lebih ringkas.

### 4.1 Public Navigation

Navigasi desktop:

1. Beranda
2. Event
3. Pertandingan
4. Live
5. Klasemen
6. Statistik
7. Tentang

Tombol/area tambahan:
- Logo BANANUSPORTEVENT.
- Pencarian event atau tim jika fitur pencarian diaktifkan.
- Pilihan bahasa hanya jika bahasa tambahan sudah didukung.

Navigasi mobile:
- Header ringkas dengan logo dan tombol menu.
- Menu drawer atau full-screen menu.
- Prioritaskan akses Event, Pertandingan, Live, dan Klasemen.

### 4.2 Admin Navigation

Sidebar admin desktop:

**Workspace**
- Dashboard
- Event
- Kompetisi

**Competition Management**
- Tim
- Pemain
- Pendaftaran & Roster
- Grup & Babak
- Jadwal & Venue
- Pertandingan
- Klasemen & Statistik
- Bracket

**Administration**
- Pengguna & Penugasan
- Activity Log
- Pengaturan

Menu yang tampil harus disesuaikan dengan role dan permission pengguna. Jangan hanya menyembunyikan menu; backend tetap wajib memvalidasi izin setiap aksi.

### 4.3 Event Context

Dashboard harus menampilkan konteks event/kompetisi yang sedang dikelola.

- Sediakan event switcher untuk pengguna yang memiliki akses ke beberapa event.
- Tampilkan nama event aktif pada breadcrumb atau context header.
- Filter event harus tetap terlihat pada halaman yang datanya bergantung pada event.
- Jangan menganggap event pertama sebagai event aktif secara diam-diam.
- Ketika pengguna berpindah event, tampilkan indikator perubahan konteks dan muat data event yang benar.

---

## 5. Public Website — Page Design

### 5.1 Home

Tujuan: membantu pengunjung menemukan event dan pertandingan yang relevan.

Urutan section yang direkomendasikan:

1. **Header:** wordmark dan navigasi.
2. **Hero:** headline singkat, deskripsi produk/event, CTA `Jelajahi Event`.
3. **Live Now:** daftar pertandingan yang benar-benar berstatus live; tampilkan hanya jika ada.
4. **Featured Events:** kartu event unggulan.
5. **Upcoming Fixtures:** pertandingan terdekat.
6. **Recent Results:** hasil pertandingan terbaru.
7. **Standings Preview:** cuplikan klasemen dari kompetisi yang dipilih atau ditampilkan secara editorial.
8. **Sports Categories:** sepak bola, futsal, volleyball, serta olahraga lain yang tersedia.
9. **Footer:** navigasi sekunder, informasi platform, kontak.

Aturan:
- Jika tidak ada pertandingan live, jangan tampilkan badge LIVE palsu; tampilkan empty state atau ganti dengan jadwal mendatang.
- Homepage tidak boleh mengasumsikan hanya ada satu event atau satu cabang olahraga.
- Featured event harus berasal dari pengaturan/publikasi data, bukan data hardcoded.

### 5.2 Event Listing

Elemen:
- Page title dan deskripsi singkat.
- Search.
- Filter cabang olahraga.
- Filter status event.
- Filter tanggal jika dibutuhkan.
- Grid/list kartu event.
- Pagination.

Kartu event menampilkan:
- Poster atau thumbnail.
- Nama event.
- Penyelenggara.
- Cabang olahraga.
- Lokasi.
- Rentang tanggal.
- Status event.
- CTA `Lihat Event`.

### 5.3 Event Detail

Hero event:
- Poster/banner.
- Nama event.
- Penyelenggara.
- Tanggal dan lokasi.
- Status.
- Deskripsi singkat.

Tab/section:
- Ringkasan
- Kompetisi
- Jadwal
- Hasil
- Klasemen
- Tim
- Statistik
- Bracket jika relevan

Tab yang tidak relevan untuk format kompetisi tertentu tidak perlu ditampilkan.

### 5.4 Competition Detail

Tampilkan:
- Nama kompetisi dan cabang olahraga.
- Event induk.
- Format kompetisi.
- Status kompetisi.
- Jumlah peserta.
- Navigasi subhalaman.

Subhalaman:
- Overview
- Fixtures
- Results
- Standings
- Teams
- Statistics
- Bracket

### 5.4.1 Pendaftaran Tim Publik — MVP

- CTA `Daftarkan Tim` pada kompetisi yang membuka pendaftaran; tampilkan periode dan status tutup dengan jelas.
- Form tanpa akun: identitas tim, nama penanggung jawab dan nomor kontak privat, serta baris roster awal berisi nama pemain, nomor punggung, dan posisi.
- Sediakan tambah/hapus baris roster dengan label keyboard-accessible; persetujuan pemberitahuan privasi wajib dicatat.
- Validasi server untuk field wajib, format kontak, jumlah pemain/nomor sesuai regulasi, periode pendaftaran, dan kompetisi tujuan. Tampilkan ringkasan error serta pesan dekat field; input tetap tersedia saat validasi gagal.
- Proteksi CSRF, rate limit, dan pencegahan submit ganda wajib. State `Mengirim`, gagal, dan batas laju menjelaskan kapan boleh mencoba kembali; tombol disabled bukan pengganti deduplikasi server.
- Setelah berhasil: `Pengajuan diterima — Menunggu review admin`, bukan peserta resmi. Tampilkan kanal penyelenggara untuk koreksi setelah verifikasi kontak.
- Publik hanya boleh menulis pengajuan baru melalui form ini; tidak boleh mengubah master, roster resmi, hasil, atau DSP. Tidak ada portal tim, tautan edit publik, maupun pencarian status memakai nomor telepon.
- Kontak penanggung jawab tidak tampil pada halaman publik atau PDF DSP; nomor kontak bukan bukti kepemilikan tim.

### 5.5 Fixtures dan Results

Gunakan daftar pertandingan yang dapat dikelompokkan berdasarkan tanggal, grup, dan babak.

Match card minimal berisi:
- Logo/nama tim.
- Skor jika pertandingan selesai atau sedang berjalan.
- Jadwal lokal dan venue jika belum dimulai.
- Status pertandingan.
- Label grup/babak.
- Link ke detail pertandingan.

Sediakan filter kompetisi, tanggal, grup, status, dan tim sesuai kebutuhan halaman.

### 5.6 Live Matches

- Gunakan label `LIVE` dengan warna status dan teks yang jelas.
- Tampilkan waktu/period pertandingan sesuai olahraga.
- Tampilkan skor paling menonjol.
- Tampilkan indikator kapan data terakhir diperbarui bila menggunakan polling.
- Jika koneksi live terputus, tampilkan status koneksi atau waktu pembaruan terakhir; jangan menyamarkan data stale sebagai live terkini.

### 5.7 Standings

Tabel klasemen harus menyesuaikan cabang olahraga.

Sepak bola/futsal default:
- Posisi, Tim, P, W, D, L, GF, GA, GD, Pts.

Volleyball default:
- Posisi, Tim, P, W, L, Sets For, Sets Against, Set Ratio, Points For, Points Against, Point Ratio, Pts.

Aturan tampilan:
- Tampilkan aturan tie-break atau tooltip penjelasan jika tersedia.
- Tampilkan legenda singkatan.
- Sorot zona lolos hanya jika peraturan kompetisi mendefinisikannya.
- Sediakan tampilan tabel yang tetap dapat digunakan pada mobile; gunakan horizontal scroll terkontrol atau versi ringkas.
- Jangan menghitung klasemen di frontend; tampilkan hasil perhitungan dari backend.

### 5.8 Team Detail

Tampilkan:
- Logo dan identitas tim.
- Kompetisi yang diikuti.
- Roster terdaftar pada kompetisi yang dipilih.
- Jadwal dan hasil tim.
- Statistik tim.

Karena roster bersifat per kompetisi, halaman harus meminta atau menampilkan konteks kompetisi sebelum menyajikan daftar pemain. Jangan gabungkan seluruh pemain dari semua kompetisi sebagai satu metrik yang menyesatkan.

### 5.9 Player Detail

Tampilkan:
- Profil pemain.
- Tim dan kompetisi terkait.
- Nomor punggung sesuai roster kompetisi.
- Statistik sesuai olahraga dan kompetisi.

Jika satu pemain memiliki catatan di beberapa kompetisi, tampilkan statistik per kompetisi atau filter yang jelas. Jangan menjumlahkan statistik lintas olahraga menjadi satu metrik yang menyesatkan.

### 5.10 Match Detail

Header pertandingan:
- Nama kompetisi.
- Tahap/grup.
- Status.
- Tim dan skor.
- Jadwal/venue atau waktu pertandingan.

Tab/section yang relevan:
- Ringkasan
- Timeline/kejadian
- Lineup
- Statistik
- Set Score untuk volleyball

Tampilkan detail sesuai cabang olahraga. Data yang belum tersedia harus ditandai sebagai belum tersedia, bukan diisi angka dummy.

### 5.11 Bracket

- Tampilkan babak dan jalur menuju final.
- Kartu pertandingan menampilkan tim, skor, status, dan pemenang.
- Peserta yang belum diketahui ditampilkan sebagai `TBD` atau `Menunggu pemenang ...`.
- Pastikan bracket tetap dapat dibaca pada mobile melalui scroll horizontal atau mode daftar per babak.

---

## 6. Admin Dashboard — Page Design

### 6.1 Global Admin Shell

Desktop:
- Sidebar kiri sekitar 248–264 px.
- Sidebar dapat collapse menjadi sekitar 72–80 px.
- Topbar berisi breadcrumb, event context, notifikasi jika diimplementasikan, dan profile menu.
- Area konten menggunakan latar `page`.
- Konten utama memiliki lebar fleksibel.

Mobile/tablet:
- Sidebar menjadi drawer.
- Topbar ringkas dengan hamburger, judul halaman, dan profile action.
- Filter dan tindakan utama tidak boleh tersembunyi tanpa affordance yang jelas.

### 6.2 Dashboard Overview

Kartu ringkasan:
- Total event yang dapat diakses.
- Event aktif.
- Kompetisi.
- Tim terdaftar.
- Pertandingan mendatang.
- Pertandingan live.
- Pertandingan selesai.

Konten lanjutan:
- Jadwal terdekat.
- Hasil terbaru.
- Aktivitas terbaru.
- Statistik ringkas.

Dashboard Super Admin dan Event Admin harus menampilkan cakupan data berbeda sesuai izin. Jangan menampilkan agregat event di luar akses pengguna.

### 6.3 Event Management

List page:
- Search.
- Filter status dan tanggal.
- Tombol `Buat Event` sesuai permission.
- Tabel atau kartu dengan nama, tanggal, lokasi, status, dan action.

Create/edit form:
- Informasi dasar.
- Poster/banner.
- Penyelenggara.
- Lokasi dan tanggal.
- Status publikasi.
- Pengaturan lanjutan.

Pisahkan field penting dan pengaturan lanjutan agar form tidak terasa terlalu padat.

### 6.4 Competition Management

- Tampilkan event induk dengan jelas.
- Form cabang olahraga, format, peserta, regulasi, dan pengaturan tie-break.
- Gunakan stepper/wizard jika proses konfigurasi panjang.
- Ringkasan aturan harus dapat ditinjau sebelum kompetisi dipublikasikan.

### 6.5 Team & Player Management

Tim:
- Master team list bersifat global.
- Search dan filter.
- Tampilkan kompetisi yang diikuti.
- Jangan menyamakan master team dengan pendaftaran tim ke kompetisi.

Pemain:
- Master player list bersifat global.
- Profil dasar pemain.
- Riwayat keterlibatan pada tim/kompetisi bila tersedia.

### 6.6 Registration & Roster Management

**Review pengajuan:** daftar terpisah dari peserta resmi, dengan filter kompetisi/status, nama tim, waktu kirim, badge `Menunggu review`, dan aksi `Tinjau`. Kontak privat hanya tersedia bagi admin sesuai scope.

Detail review menampilkan identitas tim, kontak, roster awal, dan kandidat duplikasi master. Admin memeriksa duplikasi lalu memilih master atau membuat identitas baru; jangan merge otomatis berdasarkan nama/kontak. Aksi `Setujui` dan `Tolak` memakai konfirmasi dengan konteks tim/kompetisi dan alasan keputusan. Tampilkan hasil, aktor, waktu, dan audit; cegah keputusan ganda saat admin lain telah memproses pengajuan. Approval atomik membentuk/menghubungkan peserta dan roster resmi; pending/rejected tidak masuk jadwal atau daftar peserta publik. Koreksi melalui admin hanya setelah verifikasi kontak.

Halaman roster wajib memiliki konteks:
- Event.
- Kompetisi.
- Tim yang terdaftar.

Tampilkan daftar pemain terdaftar dengan:
- Nama pemain.
- Foto/avatar opsional.
- Nomor punggung pada kompetisi tersebut.
- Posisi.
- Status registrasi.
- Penanda kapten jika ditetapkan.

Aksi:
- Tambah pemain global ke roster kompetisi.
- Edit atribut roster.
- Ubah status pendaftaran.
- Hapus dari roster dengan konfirmasi.

Peringatan penting:
- Perubahan roster kompetisi A tidak boleh mengubah roster kompetisi B.
- Validasi eligibility dilakukan backend dan error harus menyebut alasan dengan jelas.

### 6.7 Groups & Stages

- Tampilkan grup dan daftar tim di dalamnya.
- Sediakan aksi pindah tim dengan validasi.
- Tampilkan jumlah peserta dan konfigurasi tim lolos.
- Tampilkan tahapan kompetisi dengan urutan yang jelas.

### 6.8 Schedule & Venue

Pilihan tampilan:
- List view sebagai default yang mudah difilter.
- Calendar view sebagai tampilan tambahan.

Form jadwal:
- Kompetisi, grup/tahap.
- Tim peserta.
- Tanggal dan jam.
- Zona waktu.
- Venue.
- Petugas jika digunakan.

Konflik jadwal harus ditampilkan dekat field terkait dan dirangkum sebelum penyimpanan. Jangan hanya menampilkan pesan error generik.

### 6.9 Match Management

Tabel pertandingan memuat:
- Kompetisi.
- Tim.
- Jadwal.
- Venue.
- Status.
- Operator.
- Skor jika ada.

Filter:
- Event/kompetisi.
- Tanggal.
- Status.
- Tim.
- Venue.

Aksi:
- Lihat detail.
- Edit jadwal sesuai permission.
- Assign operator.
- Buka match console.
- Tinjau hasil.

### 6.9.1 DSP / Susunan Pemain dan PDF — MVP

- Aksi `Kelola DSP` dan `Unduh PDF DSP` tersedia pada detail pertandingan untuk admin sesuai scope atau operator ditugaskan dengan izin DSP; backend memeriksa izin pada setiap simpan/unduh.
- Pisahkan kedua tim, masing-masing dengan daftar inti dan cadangan. Pilihan hanya pemain eligible dari roster kompetisi tim peserta; cegah pemain ganda dan jumlah tidak sesuai regulasi.
- Baris DSP memuat nama, nomor punggung, dan posisi dari data pertandingan tersimpan; perubahan roster kemudian tidak diam-diam mengubah snapshot pertandingan.
- Tampilkan status simpan, error eligibility, dan perubahan bersamaan. PDF memakai DSP tersimpan, bukan perubahan form yang belum disimpan; tampilkan alasan bila DSP belum valid atau ekspor gagal.
- Template PDF DSP: judul, event/kompetisi, identitas pertandingan, kedua tim, jadwal beserta zona waktu, venue, dan tabel inti/cadangan berkolom nomor punggung, nama, posisi. Header tabel berulang pada halaman lanjutan; teks panjang tetap terbaca dan tidak terpotong.
- Kontak privat tidak disertakan. Unduhan tidak menjadi URL publik; izin scope tetap berlaku. Ekspor laporan lain dapat ditunda, tetapi PDF DSP wajib MVP.

### 6.10 Standings & Statistics

- Tampilkan cabang olahraga dan kompetisi yang menjadi konteks.
- Sediakan waktu/indikator pembaruan data.
- Berikan aksi rebuild/recalculate hanya untuk role yang berwenang.
- Aksi rebuild harus memiliki konfirmasi dan audit log.
- Statistik harus memiliki definisi/metrik yang jelas.

### 6.11 User & Assignment Management

- Tampilkan user, role global, event assignment, dan status akun.
- Jelaskan cakupan akses sebelum menyimpan penugasan.
- Hindari form permission yang terlalu teknis bagi pengguna biasa; gunakan role template dengan rincian akses yang dapat ditinjau.
- Perubahan penugasan harus tercatat di activity log.

### 6.12 Activity Log

Tampilkan:
- Pengguna.
- Aksi.
- Objek terkait.
- Event/kompetisi terkait jika ada.
- Waktu.
- Ringkasan perubahan.

Sediakan filter tanggal, user, event, dan jenis aksi.

---

## 7. Match Operator Experience

Match Operator membutuhkan antarmuka khusus yang mengutamakan kecepatan, keterbacaan, dan pencegahan salah input.

### 7.1 Operator Home

- Daftar pertandingan yang ditugaskan.
- Kelompokkan berdasarkan hari dan status.
- Tampilkan waktu, venue, kompetisi, dan tim.
- Tombol `Buka Pertandingan`.
- Jangan tampilkan pertandingan di luar assignment operator.

### 7.2 Match Console — Football/Futsal

Komponen utama:
- Nama/logo kedua tim.
- Skor besar dan kontras.
- Jam pertandingan/period.
- Tombol tambah gol untuk masing-masing tim.
- Form pencetak gol dan assist jika diwajibkan.
- Input kartu, pergantian, dan kejadian lain yang diaktifkan.
- Tombol pause/resume atau status pertandingan sesuai aturan.
- Tombol `Akhiri Pertandingan` dengan konfirmasi.

Ketentuan:
- Aksi skor harus mudah dijangkau pada tablet/mobile.
- Setelah aksi disimpan, tampilkan umpan balik berhasil.
- Sediakan koreksi skor melalui alur khusus yang meminta alasan dan mencatat audit trail.
- Jangan mengubah hasil resmi hanya melalui perubahan angka tanpa pencatatan kejadian yang sesuai, jika event tracking diwajibkan.

### 7.3 Match Console — Volleyball

Komponen utama:
- Kedua tim dan skor total set.
- Indikator set aktif.
- Skor poin untuk masing-masing tim pada set aktif.
- Tombol tambah/kurangi poin dengan guardrail.
- Riwayat set yang telah selesai.
- Tombol tutup set dan akhiri pertandingan sesuai aturan.

Ketentuan:
- Skor per set harus terlihat terpisah.
- Validasi kemenangan set dan pertandingan dilakukan backend.
- Operator tidak boleh mengakhiri pertandingan sebelum kondisi kemenangan valid kecuali tindakan override berizin.
- Perubahan koreksi harus dapat diaudit.

### 7.4 Network and Save Feedback

- Tampilkan status `Tersimpan`, `Menyimpan`, atau `Gagal menyimpan`.
- Jangan optimistis menampilkan skor sebagai hasil final bila server belum mengonfirmasi penyimpanan.
- Jika offline/connection lost, tampilkan peringatan jelas.
- Hindari retry otomatis yang dapat menggandakan event skor; gunakan idempotency/deduplication di backend dan tampilkan state yang jelas.

---

## 8. Shared UI Components

Bangun komponen reusable berikut.

### 8.1 Navigation & Layout

- PublicHeader
- PublicFooter
- AdminSidebar
- AdminTopbar
- Breadcrumbs
- EventSwitcher
- PageHeader
- SectionHeader
- ResponsiveDrawer

### 8.2 Data Display

- EventCard
- CompetitionCard
- MatchCard
- TeamIdentity
- PlayerIdentity
- ScoreDisplay
- MatchStatusBadge
- EventStatusBadge
- StandingsTable
- FixtureList
- ResultList
- BracketView
- StatisticCard
- EmptyState
- ErrorState
- LoadingSkeleton
- RegistrationReviewList dan RegistrationStatusBadge
- DSPPlayerList dan DSPPdfTemplate

### 8.3 Forms & Actions

- TextInput
- Textarea
- Select
- SearchableSelect
- DatePicker
- TimePicker
- FileUpload
- Checkbox
- RadioGroup
- Switch
- FormField
- FormSection
- PublicRegistrationForm dan InitialRosterRows
- ValidationSummary dan RateLimitFeedback
- PrimaryButton
- SecondaryButton
- DestructiveButton
- IconButton
- DropdownMenu
- Modal
- ConfirmationDialog
- Toast/Alert

### 8.4 Component Rules

- Komponen menerima data melalui props/view model, bukan mengambil data database sendiri.
- Tampilkan label dan helper text pada input yang tidak jelas.
- Error validasi ditampilkan dekat field terkait.
- Tombol disabled harus memiliki alasan yang dapat dipahami.
- Semua komponen interaktif mendukung keyboard.
- Komponen skor menggunakan angka tabular dan ukuran yang konsisten.

---

## 9. Status, Feedback, dan Micro-interactions

### 9.1 Status Labels

Gunakan label Bahasa Indonesia yang konsisten untuk pengguna:

| Internal status | Label UI |
|---|---|
| Pending | Menunggu review |
| Approved | Disetujui |
| Rejected | Ditolak |
| Draft | Draft |
| Published | Dipublikasikan |
| Ongoing | Berlangsung |
| Completed | Selesai |
| Archived | Diarsipkan |
| Scheduled | Terjadwal |
| Live | Live |
| Half Time | Babak/Set Istirahat |
| Finished | Selesai |
| Postponed | Ditunda |
| Cancelled | Dibatalkan |
| Suspended | Dihentikan sementara |

Label status pertandingan dapat disesuaikan dengan olahraga dan konteks agar istilah tidak membingungkan.

### 9.2 Feedback Types

- Success: aksi berhasil disimpan.
- Info: informasi tambahan atau status proses.
- Warning: konsekuensi atau kondisi yang perlu diperhatikan.
- Error: aksi gagal dan cara mengatasinya.
- Pending: proses masih berlangsung.

### 9.3 Confirmation

Konfirmasi wajib untuk:
- Menghapus event, tim, pemain, atau data penting.
- Membatalkan atau menunda pertandingan yang sudah dipublikasikan.
- Mengakhiri pertandingan.
- Mengubah hasil pertandingan yang telah selesai.
- Rebuild klasemen atau bracket jika dampaknya signifikan.
- Mengubah role atau assignment yang memengaruhi akses.

Dialog konfirmasi harus menyebut objek dan akibat tindakan, bukan sekadar bertanya `Apakah Anda yakin?`.

### 9.4 Loading and Empty States

Setiap halaman data harus memiliki:
- Loading skeleton atau indikator proses.
- Empty state dengan penjelasan dan CTA jika pengguna berwenang.
- Error state dengan opsi retry bila sesuai.
- State filter kosong yang membedakan `belum ada data` dari `tidak ada hasil yang cocok`.

---

## 10. Responsive Behavior

Breakpoint awal (dapat diselaraskan dengan konfigurasi Tailwind):

| Breakpoint | Lebar | Perilaku |
|---|---:|---|
| Mobile | `< 640 px` | Single column, drawer navigation, form full width |
| Tablet | `640–1023 px` | Grid 2 kolom bila sesuai, sidebar drawer/collapsible |
| Desktop | `1024–1279 px` | Sidebar dan konten utama |
| Wide | `>= 1280 px` | Container lebih lebar, dashboard multi-column |

Ketentuan:
- Jangan mengurangi fitur inti operator pada mobile.
- Tabel lebar dapat menggunakan horizontal scroll dengan header/kolom penting yang tetap jelas.
- Jangan mengecilkan semua teks agar tabel muat; sediakan versi ringkas atau detail per baris.
- Target sentuh minimal sekitar 44 × 44 px untuk aksi utama mobile.
- Modal desktop dapat berubah menjadi full-screen sheet pada mobile.
- Hindari hover-only interaction; seluruh fungsi harus tersedia melalui tap/keyboard.

---

## 11. Accessibility dan Usability

Target minimal: praktik WCAG 2.1 AA untuk alur inti.

- Kontras teks dan komponen memadai.
- Semua field memiliki label.
- Navigasi dapat digunakan dengan keyboard.
- Fokus keyboard terlihat jelas.
- Tombol memiliki nama aksi yang dapat dimengerti screen reader.
- Gambar informatif memiliki alt text; gambar dekoratif menggunakan alt kosong.
- Status tidak dibedakan berdasarkan warna saja.
- Gunakan heading hierarchy yang logis.
- Validasi error menjelaskan masalah dan cara memperbaikinya.
- Hindari animasi yang berlebihan; hormati `prefers-reduced-motion`.

---

## 12. Content and Localization Rules

Bahasa awal aplikasi adalah Bahasa Indonesia.

Istilah UI yang disarankan:
- Event → Event
- Competition → Kompetisi
- Fixture → Jadwal
- Result → Hasil
- Standings → Klasemen
- Roster → Roster/Pemain Terdaftar
- Lineup → Susunan Pemain
- Venue → Venue/Lokasi Pertandingan
- Match Operator → Operator Pertandingan

Ketentuan:
- Gunakan satu istilah yang sama untuk konsep yang sama di seluruh aplikasi.
- Format tanggal dan waktu mengikuti locale Indonesia.
- Timezone harus jelas; gunakan timezone event/venue untuk jadwal pertandingan.
- Simpan waktu secara konsisten di backend dan formatkan sesuai timezone tampilan.
- Jangan menampilkan tanggal relatif saja untuk jadwal penting; sertakan tanggal absolut.
- Format skor dan angka harus konsisten.

---

## 13. Design and Frontend Implementation Guidance

### 13.1 Recommended Frontend Structure

Contoh struktur konseptual Blade components:

```text
resources/views/
├── layouts/
│   ├── public.blade.php
│   ├── admin.blade.php
│   └── operator.blade.php
├── components/
│   ├── navigation/
│   ├── forms/
│   ├── feedback/
│   ├── data-display/
│   ├── sports/
│   └── dashboard/
├── public/
│   ├── home.blade.php
│   ├── events/
│   ├── competitions/
│   ├── matches/
│   ├── teams/
│   └── players/
├── admin/
│   ├── dashboard/
│   ├── events/
│   ├── competitions/
│   ├── teams/
│   ├── players/
│   ├── rosters/
│   ├── schedules/
│   ├── matches/
│   ├── standings/
│   ├── users/
│   └── activity-logs/
└── operator/
    ├── dashboard.blade.php
    └── matches/
```

Struktur final harus diselaraskan dengan modul Laravel dan keputusan implementasi. Hindari menyalin semua UI ke satu file Blade besar.

### 13.2 Tailwind and Tokens

- Simpan warna, radius, shadow, dan breakpoint khusus pada konfigurasi/theme atau CSS variables.
- Buat reusable Blade components untuk pola yang berulang.
- Hindari class string sangat panjang yang diduplikasi di banyak halaman.
- Jangan membuat komponen generik yang terlalu kompleks untuk kebutuhan sederhana.
- Pastikan style focus, hover, active, disabled, loading, dan error dibuat konsisten.

### 13.3 UI Data Contract

- UI hanya menampilkan data yang diberikan backend.
- Perhitungan klasemen dan validasi aturan pertandingan adalah tanggung jawab domain/backend.
- Public UI hanya menerima data yang memang boleh dipublikasikan.
- Admin UI harus menerima permission/context untuk menentukan aksi yang tersedia.
- Jangan hardcode daftar event, tim, hasil, atau klasemen untuk menggantikan data database.

---

## 14. Wireframe Outline

Wireframe di bawah bersifat struktural, bukan pixel-perfect mockup.

### 14.1 Public Home — Desktop

```text
┌─────────────────────────────────────────────────────────────────────┐
│ LOGO BANANUSPORTEVENT   Beranda Event Pertandingan Live Klasemen   │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  HERO: Kelola dan ikuti kompetisi olahraga dalam satu platform      │
│  Deskripsi singkat                         [Jelajahi Event]           │
│                                                                     │
├─────────────────────────────────────────────────────────────────────┤
│ LIVE NOW                                                            │
│ [Match Card]               [Match Card]               [Match Card]   │
├─────────────────────────────────────────────────────────────────────┤
│ EVENT UNGGULAN                                       [Lihat Semua]   │
│ [Event Card]               [Event Card]               [Event Card]   │
├─────────────────────────────────────────────────────────────────────┤
│ JADWAL MENDATANG                     HASIL TERBARU                   │
│ [Fixture list]                       [Result list]                   │
├─────────────────────────────────────────────────────────────────────┤
│ KLASEMEN PILIHAN / STATISTIK                                        │
├─────────────────────────────────────────────────────────────────────┤
│ FOOTER                                                              │
└─────────────────────────────────────────────────────────────────────┘
```

### 14.2 Admin Dashboard — Desktop

```text
┌───────────────────┬─────────────────────────────────────────────────┐
│ LOGO              │ Breadcrumb  Event Switcher       Profile        │
├───────────────────┤─────────────────────────────────────────────────┤
│ Workspace         │ Dashboard                                       │
│  Dashboard        │                                                 │
│  Event            │ [Total Event] [Kompetisi] [Tim] [Pertandingan]  │
│  Kompetisi        │                                                 │
│                   │ Jadwal Terdekat             Aktivitas Terbaru   │
│ Competition      │ [Fixture list]             [Activity list]       │
│ Management        │                                                 │
│  Tim              │ Hasil Terbaru / Statistik                        │
│  Pemain           │                                                 │
│  Roster           │                                                 │
│  Jadwal           │                                                 │
│  Pertandingan     │                                                 │
│                   │                                                 │
│ Administration    │                                                 │
│  Pengguna         │                                                 │
│  Activity Log     │                                                 │
│  Pengaturan       │                                                 │
└───────────────────┴─────────────────────────────────────────────────┘
```

### 14.3 Operator Match Console — Mobile

```text
┌──────────────────────────────────┐
│ ← Pertandingan                   │
│ Liga Sepak Bola • Lapangan 1      │
│                                  │
│             LIVE                 │
│                                  │
│  [Logo]       2 - 1       [Logo]  │
│  Tim A                     Tim B │
│                                  │
│          Babak Kedua             │
│                                  │
│  [ + Gol Tim A ] [ + Gol Tim B ] │
│                                  │
│  Kejadian Pertandingan           │
│  • Gol Tim A — 42'               │
│  • Gol Tim B — 57'               │
│                                  │
│  Status penyimpanan: Tersimpan   │
│                                  │
│       [Akhiri Pertandingan]      │
└──────────────────────────────────┘
```

---

## 15. Design QA Checklist

Sebelum halaman dianggap selesai, periksa:

### Visual Consistency
- [ ] Warna memakai design tokens.
- [ ] Typography dan hierarchy konsisten.
- [ ] Spacing, radius, dan border konsisten.
- [ ] Ikon berasal dari satu keluarga.
- [ ] Tidak ada layout yang overflow tanpa alasan.

### Functionality
- [ ] Semua tombol memiliki aksi nyata.
- [ ] Semua form memiliki label dan validasi.
- [ ] Loading, empty, error, dan success state tersedia.
- [ ] Filter dan pagination bekerja.
- [ ] Permission memengaruhi aksi yang tampil dan backend tetap memvalidasi.
- [ ] Event/competition context tidak tertukar.

### Sports Logic Presentation
- [ ] Skor sepak bola/futsal tampil berbeda dari skor volleyball per set.
- [ ] Klasemen menampilkan kolom sesuai olahraga.
- [ ] Roster diberi konteks kompetisi.
- [ ] Lineup pertandingan tidak disamakan dengan roster kompetisi.
- [ ] Status live hanya tampil untuk pertandingan yang benar-benar live.

### Responsive and Accessibility
- [ ] Halaman diuji pada mobile, tablet, dan desktop.
- [ ] Target sentuh mobile memadai.
- [ ] Keyboard navigation berfungsi.
- [ ] Focus state terlihat.
- [ ] Kontras dan label aksesibilitas diperiksa.

---

## 16. Design Acceptance Criteria

Desain dianggap siap menjadi acuan implementasi apabila:

1. Public Website dan Admin Dashboard memiliki layout dan navigasi yang dibedakan dengan jelas.
2. Dashboard menampilkan event context yang sedang dikelola.
3. Menu admin disesuaikan dengan role dan permission.
4. Tim global, roster per kompetisi, dan lineup per pertandingan dibedakan secara visual dan alur penggunaan.
5. Tampilan pertandingan sepak bola/futsal dan volleyball sesuai kebutuhan masing-masing olahraga.
6. Komponen jadwal, hasil, live score, klasemen, dan bracket memiliki pola visual konsisten.
7. Operator dapat mengakses kontrol pertandingan melalui perangkat mobile.
8. Semua halaman penting memiliki loading, empty, error, dan success state.
9. Layout responsif pada mobile, tablet, dan desktop.
10. Tidak ada data dummy yang disajikan sebagai informasi pertandingan aktual.
11. UI mendukung aksesibilitas dasar dan keyboard navigation.
12. Komponen reusable dapat digunakan di seluruh modul tanpa membuat ketergantungan yang berlebihan.
13. Form publik tanpa akun memiliki roster awal, kontak privat, validasi, rate limit, deduplikasi, dan konfirmasi pending tanpa akses edit publik.
14. Admin dapat meninjau serta menyetujui/menolak pengajuan sesuai scope tanpa memasukkan pending/rejected sebagai peserta resmi.
15. Admin/operator berizin dapat menyimpan DSP inti/cadangan dan mengunduh PDF sesuai snapshot; kontak privat tidak bocor pada halaman atau PDF.

---

## 17. Open Design Decisions

Hal berikut belum perlu menghambat perancangan awal, tetapi perlu diputuskan sebelum finalisasi UI dan implementasi detail:

| No. | Keputusan | Rekomendasi awal | Status |
|---:|---|---|---|
| 1 | Tema admin | Midnight Black, Electric Lime, Pure White, Ice Gray, dan Graphite (lihat 3.1) | Approved |
| 2 | Dark mode | Tidak wajib untuk MVP; dapat ditambahkan kemudian | Deferred |
| 3 | Bahasa tambahan | Bahasa Indonesia untuk MVP | Proposed |
| 4 | Public event branding | Gunakan tema platform; branding per event dapat dikembangkan | Proposed |
| 5 | Upload poster/logo | Crop/preview sebelum simpan | Proposed |
| 6 | Live score transport | Polling fallback; WebSocket saat Reverb siap | Aligned with Architecture |
| 7 | Skema mobile standings | Tabel scroll atau row detail ringkas | To validate in prototype |
| 8 | Brand logo final | Menunggu aset/approval pemilik produk | Open |

---

## 18. Handoff ke Tahap Berikutnya

Dokumen ini menjadi input untuk:

1. **Role & Permission Matrix:** memastikan setiap menu dan aksi mengikuti role.
2. **User Flow:** merinci alur dari navigasi hingga penyelesaian tugas.
3. **Database Dictionary:** memastikan field yang dibutuhkan UI didukung model data.
4. **Implementation:** membangun layout publik, admin, dan operator menggunakan Blade, Tailwind CSS, dan Livewire sesuai arsitektur.

Urutan pengembangan UI yang direkomendasikan setelah fondasi sistem disetujui:

1. Design tokens dan shared components.
2. Admin shell dan authentication screens.
3. Admin dashboard dan event management.
4. Competition, team, player, form pendaftaran publik, review approval/rejection, dan roster management.
5. Schedule, pengelolaan DSP dan PDF, kemudian match operator console.
6. Public event pages, fixtures, results, dan standings.
7. Volleyball score console, bracket, statistics, dan responsive refinement.

**Prinsip akhir:** desain BANANUSPORTEVENT harus membantu pengguna mengelola kompetisi dengan tepat dan cepat. Estetika penting, tetapi keterbacaan skor, kejelasan konteks event, validasi tindakan, dan keandalan alur kerja adalah prioritas utama.
