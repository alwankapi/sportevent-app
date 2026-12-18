#!/usr/bin/env bash
# Pemeriksa konsistensi desain. Jalankan: npm run lint:design  (atau bash scripts/check-design.sh)
# Keluar dengan kode 1 jika ada pelanggaran. Aturan lengkap: DESIGN.md
cd "$(dirname "$0")/.." || exit 1

DIRS=()
for d in resources/views resources/js resources/css app/Livewire; do [ -d "$d" ] && DIRS+=("$d"); done
[ ${#DIRS[@]} -eq 0 ] && { echo "Tidak ada folder UI ditemukan."; exit 0; }
EXCL=(--exclude=tokens.css --exclude-dir=node_modules --exclude-dir=vendor)
fail=0

check() { # $1 judul, $2 regex, $3 saran
  local out
  out=$(grep -rnE "${EXCL[@]}" -- "$2" "${DIRS[@]}" 2>/dev/null)
  # Approved reference-only PDF font; all other checks still cover this file.
  if [ "$1" = "font-family langsung di view/JS" ]; then
    out=$(printf "%s\n" "$out" | grep -v "^resources/views/admin/matches/summary-poc.blade.php:")
  fi
  if [ -n "$out" ]; then
    echo "✗ $1"; echo "$out" | head -25 | sed 's/^/    /'
    echo "  → $3"; echo; fail=1
  fi
}

check "Kode warna hex di luar tokens.css" '#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?\b' "Pakai token warna (mis. bg-midnight, text-muted). Tambah token di tokens.css bila memang perlu."
check "Palet warna bawaan Tailwind" '\b(bg|text|border|ring|fill|stroke|divide|outline|accent|from|via|to)-(red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|slate|gray|zinc|neutral|stone)-[0-9]{2,3}\b' "Gunakan token dari DESIGN.md bagian 1."
check "Nilai warna arbitrer Tailwind" '\b(bg|text|border|ring|fill|stroke)-\[(#|rgb|hsl|oklch)' "Gunakan token, bukan nilai arbitrer."
check "Teks putih di atas lime (kontras rendah)" "'[^']*bg-lime[^']*text-white[^']*'|\"[^\"]*bg-lime[^\"]*text-white[^\"]*\"|'[^']*text-white[^']*bg-lime[^']*'|\"[^\"]*text-white[^\"]*bg-lime[^\"]*\"" "Teks di atas lime wajib text-midnight."
check "Gradient / glassmorphism (dilarang)" 'bg-gradient-|bg-linear-|linear-gradient\(|radial-gradient\(|backdrop-blur' "Pakai warna solid."
check "font-family langsung di view/JS" 'font-family\s*:' "Pakai font-display / font-sans dari tokens.css."
check "Bayangan tebal pada kartu" 'shadow-(xl|2xl)' "Bayangan hanya untuk dropdown, popover, header sticky, modal (shadow-sm/md)."

if [ $fail -eq 0 ]; then echo "✓ Desain konsisten: tidak ada pelanggaran."; else echo "Perbaiki pelanggaran di atas. Rujukan: DESIGN.md"; exit 1; fi
