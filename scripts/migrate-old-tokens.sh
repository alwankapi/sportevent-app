#!/usr/bin/env bash
# Migrasi nama class dari @theme lama ke token baru (DESIGN.md bagian 1).
# Aman dijalankan ulang. Varian (hover:, md:, dst.) dan sufiks opasitas (/50) tetap terjaga.
# Setelah ini jalankan: npm run lint:design  lalu periksa sisa yang butuh keputusan manual.
cd "$(dirname "$0")/.." || exit 1
FILES=$(grep -rlE --include='*.php' --include='*.js' --include='*.css' --exclude=tokens.css \
  --exclude-dir=node_modules --exclude-dir=vendor -e 'text-text-|bg-surface|border-border|accent-(50|600|700)|brand-(sky|pale)' \
  resources app 2>/dev/null)
[ -z "$FILES" ] && { echo "Tidak ada nama token lama ditemukan."; exit 0; }
B='(?<![\w-])'; A='(?![\w-])'   # batas class agar tidak memotong nama lain
for f in $FILES; do
  perl -pi -e "
    s/${B}text-text-primary${A}/text-midnight/g;
    s/${B}text-text-secondary${A}/text-muted/g;
    s/${B}text-text-muted${A}/text-muted/g;
    s/${B}border-border-subtle${A}/border-line-subtle/g;
    s/${B}border-border${A}/border-line/g;
    s/${B}bg-surface${A}/bg-white/g;
    s/${B}bg-accent-600${A}/bg-lime/g;
    s/${B}hover:bg-accent-700${A}/hover:bg-lime-hover/g;
    s/${B}bg-accent-700${A}/bg-lime-hover/g;
    s/${B}bg-accent-50${A}/bg-line-subtle/g;
    s/${B}text-accent-(600|700)${A}/text-midnight/g;
    s/${B}border-accent-(600|700)${A}/border-midnight/g;
  " "$f"
done
echo "Selesai. Sisa yang perlu keputusan manual (brand-sky/brand-pale, teks putih di atas lime, hex):"
grep -rnE --exclude=tokens.css --exclude-dir=node_modules --exclude-dir=vendor -e 'brand-(sky|pale)|accent-[0-9]+' resources app 2>/dev/null | head -20
bash scripts/check-design.sh
