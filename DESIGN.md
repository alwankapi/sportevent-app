# DESIGN.md: Sistem Desain BANANUSPORTEVENT

Dokumen ini adalah **sumber kebenaran** tampilan. Jika ada konflik antara dokumen lain dan file ini untuk urusan visual, file ini yang berlaku. Token ada di `resources/css/tokens.css`; pemeriksa otomatis ada di `scripts/check-design.sh`.

Arah visual: **Modern Sports Operations**. Gelap dan tegas untuk area merek (navbar, hero, footer, sidebar), terang dan bersih untuk konten, satu aksen lime untuk aksi dan status. Skor, jadwal, dan klasemen harus selalu menjadi hal paling mudah dibaca.

## 1. Warna

Pakai **nama token Tailwind**, tidak pernah kode hex dan tidak pernah palet bawaan Tailwind (`bg-blue-500`, `text-gray-600`, dst.).

| Token | Nilai | Peran |
|---|---|---|
| `midnight` | `#101114` | Navbar, hero, footer, sidebar admin; teks utama di area terang |
| `graphite` | `#252A32` | Kartu gelap, elemen sekunder di area gelap |
| `graphite-soft` | `#3A414C` | Avatar/logo placeholder, garis pada area gelap |
| `lime` | `#C7F000` | Aksen: tombol utama, menu aktif, status pertandingan, sorotan |
| `lime-hover` | `#B3D800` | Hover/pressed tombol utama |
| `page` | `#F3F5F7` | Latar halaman dan section informasi |
| (putih) `white` | `#FFFFFF` | Kartu, tabel, panel; teks di area gelap |
| `muted` | `#5B6470` | Teks sekunder dan metadata di area terang |
| `on-dark-muted` | `#B4BAC4` | Teks sekunder di area gelap |
| `line` / `line-subtle` | `#DDE1E6` / `#E8EBEF` | Border kartu/tabel / pemisah ringan |
| `success` | `#2F6B3F` | Hanya untuk "Tersimpan"/sukses, bukan aksen merek |
| `danger` | `#B42318` | Hanya untuk error validasi dan aksi destruktif |
| `live` | `#DC2626` | Hanya untuk badge status LIVE (pengecualian khusus) |

Aturan kontras (wajib):
1. **Teks di atas `lime` selalu `midnight`.** Jangan `text-white` di atas lime.
2. **Lime tidak dipakai sebagai warna teks atau garis tipis di latar terang** (kontras rendah). Di latar terang gunakan `midnight`. Lime sebagai teks hanya di atas `midnight`/`graphite`.
3. Teks sekunder di area terang memakai `muted`; di area gelap memakai `on-dark-muted`.
4. Status tidak boleh dibedakan hanya dengan warna: selalu ada label teks atau ikon.
5. Dilarang: gradient, glow, neon, glassmorphism (`backdrop-blur`), bayangan tebal.

## 2. Tipografi

- **Display:** Anton, huruf kapital, `leading-[.95]`. Dipakai untuk judul halaman, judul section, skor besar, dan angka statistik. Kelas utilitas: `.display`.
- **Isi/UI:** Inter. Body 14-16 px, label 12-14 px. Teks 12 px hanya untuk metadata singkat.
- Angka skor, waktu, dan statistik memakai `.num` (tabular-nums).
- Judul section tidak dibuat dengan `font-bold` biasa; pakai `.display`. Judul kartu/komponen memakai Inter `font-semibold`.
- Label kecil di atas judul memakai `.label` (kapital, tracking lebar, `muted`).

| Peran | Kelas |
|---|---|
| Hero | `display text-[clamp(64px,9.5vw,136px)]` |
| Judul halaman/section | `display text-5xl` (mobile `text-4xl`) |
| Judul kartu | `text-lg font-semibold` |
| Skor | `display num text-7xl sm:text-8xl` |
| Body | `text-[15px]` |

## 3. Bentuk, jarak, elevasi

- Skala jarak 4 px (kelipatan Tailwind standar). Container publik `max-w-[1200px]`, padding `px-5`. Antar-section publik `space-y-16`; dashboard `space-y-6`.
- Kartu: `rounded-card` (24 px). Kartu kecil/ubin: `rounded-[22px]`. Panel besar gelap: `rounded-[28px]`.
- **Tombol dan pil: `rounded-full`.** Input: `rounded-xl`.
- Bayangan hanya untuk dropdown, popover, header sticky, dan modal. Kartu biasa tanpa bayangan.
- Target sentuh minimal 44 px (`min-h-11`); tombol standar `min-h-12`.
- Ikon: satu keluarga (Lucide), ukuran 16/18/20/24 px.

## 4. Komponen: pakai yang ada, jangan buat ulang

Semua di `resources/views/components/`. Komponen menerima data lewat props, tidak query database.

`x-ui.button` (primary/secondary/ghost) · `x-ui.icon` · `x-ui.icon-button` · `x-ui.action-menu` · `x-ui.stat-card` · `x-ui.empty-state` · `x-match.status-badge` · `x-match.team-logo` · `x-match.card` (sorotan) · `x-match.fixture-card` · `x-match.bracket` · `x-event.card` · `x-standings.table` · `x-admin.sidebar-link` · `x-admin.competition-tabs` · `x-form.field` / `x-form.input` / `x-form.validation-summary`.

Aturan:
- Tombol aksi utama = `x-ui.button` varian primary (lime). Maksimal **satu** tombol primary per area.
- Butuh pola yang belum ada? Buat komponen baru di folder yang sesuai dengan token di atas, lalu daftarkan di bagian ini. Jangan menyalin class string panjang ke banyak halaman.
- Setiap data-view wajib punya 4 state: loading, kosong (`x-ui.empty-state`), error (dengan retry), dan sukses.
- Tombol disabled harus punya alasan yang bisa dipahami.

## 5. Layout

| Layout | File | Dipakai untuk |
|---|---|---|
| Publik | `components/layouts/public.blade.php` | Navbar pil gelap + hero gelap, lembar `bg-page` bersudut atas bulat menumpuk di bawah hero, footer gelap |
| Admin | `components/layouts/admin.blade.php` | Sidebar gelap `w-64` (drawer di mobile), konteks event selalu terlihat, judul `display` |
| Operator | `components/layouts/operator.blade.php` | Satu kolom `max-w-md`, mobile-first, tombol besar, status simpan terlihat |

Konteks event/kompetisi aktif wajib terlihat di semua halaman admin. Menu disaring sesuai permission, tetapi backend tetap memvalidasi setiap aksi.

## 6. Status dan istilah (Bahasa Indonesia)

Pendaftaran: Menunggu review / Disetujui / Ditolak. Event: Draft / Dipublikasikan / Berlangsung / Selesai / Diarsipkan. Pertandingan: Terjadwal / **LIVE** / Istirahat / Selesai / Ditunda / Dibatalkan / Dihentikan sementara.

Badge LIVE: pil `live` (merah) dengan teks `white` dan titik berkedip; hanya tampil untuk pertandingan yang benar-benar live.

Istilah baku: Event, Kompetisi, Jadwal, Hasil, Klasemen, Daftar pemain, Susunan Pemain (DSP), Venue, Operator Pertandingan. Satu konsep, satu istilah. Tanggal/waktu memakai locale Indonesia dan zona waktu event (default Asia/Jakarta, tulis "WIB"); sertakan tanggal absolut pada jadwal penting.

## 7. Ketentuan per cabang olahraga

- Sepak bola/futsal: klasemen P, W, D, L, GF, GA, GD, Pts. Skor tunggal.
- Volleyball: klasemen P, W, L, Sets For/Against, Set Ratio, Points For/Against, Point Ratio, Pts. Skor per set tampil terpisah.
- Klasemen dan validasi aturan dihitung di backend; Blade hanya menampilkan.

## 8. Kejujuran data

- Tidak ada skor, klasemen, statistik, atau badge LIVE palsu di UI produksi. Data contoh hanya di seed/test, tidak pernah di-hardcode di Blade.
- Data belum tersedia ditandai "belum tersedia", bukan angka isian.
- Kontak privat penanggung jawab tidak boleh tampil di halaman publik atau PDF.

## 9. Aksesibilitas (minimal WCAG 2.1 AA)

Semua field punya label; error dekat field dan diringkas di atas form; fokus keyboard terlihat (`:focus-visible`: hitam di area terang, lime di area gelap via `.on-dark`); semua fungsi tersedia lewat keyboard dan sentuh (tanpa hover-only); heading berurutan; hormati `prefers-reduced-motion`. Setiap area gelap diberi kelas `on-dark`.

## 10. Checklist sebelum menganggap UI selesai

- [ ] `npm run lint:design` lulus (tanpa hex, tanpa palet bawaan Tailwind, tanpa gradient).
- [ ] Warna/font/radius hanya dari token; komponen yang ada dipakai ulang.
- [ ] Teks di atas lime berwarna `midnight`.
- [ ] State loading/kosong/error/sukses ada.
- [ ] Diuji di mobile, tablet, desktop; navigasi keyboard berfungsi.
- [ ] Tidak ada data dummy sebagai data aktual.



## 11. Status Badge Colors (Competition Admin Index)

Warna badge status kompetisi berdasar kombinasi `status` manual dan tanggal pendaftaran:

| Status Label | Kondisi | Warna | Visual |
|--------------|---------|-------|--------|
| **Pendaftaran Dibuka** | `registration_open` + tanggal aktif | `border-lime bg-lime text-midnight` | Lime terang (aksen aktif) |
| **Pendaftaran Belum Dibuka** | `registration_open` + belum dimulai | `border-line-subtle bg-white text-muted` | Putih tipis (netral terang) |
| **Pendaftaran Ditutup** | `registration_open` + sudah lewat | `border-line bg-page text-muted` | Abu-abu page (non-aktif) |
| **Berlangsung** | `ongoing` | `border-midnight bg-midnight text-lime` | Midnight + teks lime (merek) |
| **Selesai** | `completed` | `border-line-subtle bg-page text-midnight` | Abu-abu lembut (informasi) |
| **Draft / Archived** | lainnya | `border-line bg-white text-muted` | Putih netral |

Hanya token dari `tokens.css`, tanpa palet Tailwind bawaan.
