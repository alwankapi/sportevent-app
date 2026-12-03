# Starter UI BANANUSPORTEVENT

Token warna, 3 layout, dan komponen Blade dari desain. Semua komponen menerima data lewat props (view model) dan tidak menyentuh database.

## 1. Pasang dependency
```
npm i -D tailwindcss @tailwindcss/vite
npm i @fontsource/anton @fontsource-variable/inter
```
Sidebar admin memakai Alpine (`x-data`). Jika Livewire 3 sudah terpasang, Alpine sudah ikut dimuat; kalau belum: `npm i alpinejs` lalu jalankan `Alpine.start()` di `app.js`.
Jika project dibuat dari starter kit Laravel terbaru, Tailwind v4 dan Vite biasanya sudah ada. Pastikan `vite.config.js` memuat plugin `@tailwindcss/vite`.

## 2. Salin file
Salin isi folder `resources/` ke project. Jika `css/app.css` dan `js/app.js` sudah ada, gabungkan isinya, jangan ditimpa buta.

## 3. Coba halaman beranda
```php
// routes/web.php
Route::view('/', 'public.home', [
    'liveMatch' => null, 'featuredEvents' => [], 'upcoming' => [], 'standings' => [],
]);
```
Hasilnya menampilkan empty state. Ganti dengan data dari controller/service. Jangan isi data dummy di Blade.

## 4. Bentuk view model
- match: `home`, `away` (`name`, `initials`, `logo`), `status` (scheduled/live/break/finished/...), `score` [a,b], `meta`, `url`, `date`, `time`, `updated_at`
- event: `name`, `sport`, `meta`, `poster`, `url`
- baris klasemen: `position`, `team`, `played`, `won`, `drawn`, `lost`, `gd`, `points`

## 5. Pemakaian layout
```blade
<x-layouts.admin heading="Event" title="Event">
  <x-slot:eventSwitcher> ... </x-slot:eventSwitcher>
  ...
</x-layouts.admin>
```

## 6. Yang dijaga komponen
Status selalu berlabel teks. Fokus keyboard terlihat (hitam di area terang, lime di area gelap). Teks di atas lime selalu hitam. Kolom klasemen bisa diganti lewat prop `columns` (mis. volleyball). Klasemen dan aturan pertandingan dihitung backend, bukan di Blade.

## Belum termasuk
Event switcher, form pendaftaran tim publik, review pendaftaran, DSP, dan konsol skor Livewire. Itu langkah berikutnya.
