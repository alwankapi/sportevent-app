# Paket konsistensi desain: cara pasang

Taruh di **root project Laravel** (satu level dengan `composer.json`):

```
DESIGN.md                      sumber kebenaran desain
CLAUDE.md                      aturan wajib untuk asisten AI (Claude Code, dll.)
AGENTS.md                      penunjuk untuk agen/alat lain
resources/css/tokens.css       token warna, font, radius
scripts/check-design.sh        pemeriksa otomatis
```

## 1. Hubungkan token
Di `resources/css/app.css`, hapus blok `@theme { ... }` lama dan ganti dengan impor:
```css
@import "tailwindcss";
@import "./tokens.css";
```
Jika di starter UI sebelumnya ada `bg-[#3A414C]` di `team-logo.blade.php`, ganti dengan `bg-graphite-soft`.

## 2. Tambah skrip di `package.json`
```json
"scripts": {
  "lint:design": "bash scripts/check-design.sh"
}
```
Jalankan: `npm run lint:design`. Di Windows pakai Git Bash/WSL.

## 3. (Disarankan) Jalankan otomatis sebelum commit
Buat `.git/hooks/pre-commit` berisi:
```sh
#!/bin/sh
bash scripts/check-design.sh
```
lalu `chmod +x .git/hooks/pre-commit`. Jika memakai CI, tambahkan langkah `npm run lint:design` sebelum build.

## 4. Cara memakainya sehari-hari
- Saat meminta Claude Code mengerjakan UI, `CLAUDE.md` otomatis dibaca dan mengarahkan ke `DESIGN.md`. Untuk percakapan di claude.ai, lampirkan `DESIGN.md` di awal.
- Mau mengubah gaya (mis. warna aksen)? Ubah **hanya** `tokens.css`, lalu perbarui tabel warna di `DESIGN.md`.
- Komponen baru: buat di `resources/views/components/`, lalu daftarkan di `DESIGN.md` bagian 4.

## 5. Migrasi view lama (nama token dari @theme lama)
Jika view lama masih memakai `text-text-primary`, `bg-surface`, `border-border`, `bg-accent-600`, dst.:
```
bash scripts/migrate-old-tokens.sh
```
Skrip mengganti nama class otomatis (varian `hover:`/`md:` dan sufiks `/50` tetap), lalu menjalankan `lint:design`. Sisanya (mis. `bg-lime` dengan `text-white`, `brand-sky`, hex) diperbaiki manual. Pasang pre-commit hook **setelah** lint bersih.
