# BANANUSPORTEVENT Design System v1.0

**Berdasarkan:** `BANANUSPORTEVENT_DESAIN_v1.0.md`  
**Status:** Implemented  
**Tanggal:** 2026-12-01

---

## Overview

Design system mengikuti spesifikasi **Modern Sports Operations** dengan skema warna **Midnight Black** dan **Electric Lime**. Fokus pada keterbacaan, kontras yang baik, dan pengalaman konsisten untuk platform manajemen event olahraga.

---

## Design Tokens

Semua design tokens didefinisikan di `/resources/css/app.css` menggunakan CSS custom properties.

### Color Palette

```css
/* Primary Colors */
--color-midnight: #101114;      /* Navbar, hero, footer, sidebar admin */
--color-lime: #C7F000;          /* CTA, tombol utama, aksen */
--color-lime-hover: #B3D800;    /* Hover state tombol lime */
--color-white: #FFFFFF;         /* Teks pada area gelap, kartu */
--color-page: #F3F5F7;          /* Ice Gray - latar halaman */
--color-graphite: #252A32;      /* Kartu gelap, elemen sekunder */

/* Text Colors */
--color-text-primary: #101114;
--color-text-secondary: #5B6470;
--color-text-on-dark: #FFFFFF;
--color-text-on-dark-muted: #B4BAC4;
--color-on-lime: #101114;       /* Teks di atas lime (BUKAN putih) */

/* Borders */
--color-border: #DDE1E6;
--color-border-subtle: #E8EBEF;

/* Focus States */
--color-focus-ring: #101114;         /* Fokus pada area terang */
--color-focus-ring-dark: #C7F000;    /* Fokus pada area gelap */

/* Status Colors */
--color-status-success: #2F6B3F;
--color-destructive: #DC2626;
--color-on-destructive: #FFFFFF;
```

### Typography

Font: **Inter**

**Weights:** 400 (regular), 500 (medium), 600 (semibold), 700 (bold), 800 (extrabold)

**Scale:**
- Display: 40-48px, weight 700
- H1: 32px, weight 700
- H2: 24px, weight 700
- H3: 20px, weight 600
- Body: 14-16px, weight 400
- Label: 12-14px, weight 500
- Score: 32-48px, weight 700/800 dengan `.tabular-nums`

### Spacing (4px scale)

```
4px, 8px, 12px, 16px, 20px, 24px, 32px, 40px, 48px, 64px, 80px
```

### Border Radius

- Input/button: 8-10px (`--radius-sm`, `--radius-md`)
- Card: 12-16px (`--radius-lg`, `--radius-xl`)

### Shadows

Gunakan ringan untuk dropdown, popover, sticky header, modal. Jangan shadow tebal ke seluruh kartu.

---

## Components

### Layouts

**Public:** `resources/views/layouts/public.blade.php`
- Header midnight black dengan navigasi
- Footer midnight black

**Admin:** `resources/views/layouts/admin.blade.php`
- Sidebar midnight black (16rem wide)
- Topbar dengan breadcrumb
- Content area bg-page

### Navigation

- `<x-navigation.public-header />` - Header sticky dengan bg-midnight
- `<x-navigation.public-footer />` - Footer midnight dengan link hover lime
- `<x-navigation.page-header title="" description="" />`
- `<x-navigation.section-header title="" />`

### Buttons

- `<x-forms.primary-button>` - bg-lime, text-midnight (BUKAN putih)
- `<x-forms.secondary-button>` - border gray, hover midnight

### Forms

- `<x-forms.text-input name="" label="" :required="true" error="" />`
- `<x-forms.textarea name="" label="" :rows="4" />`
- `<x-forms.select name="" label="" :options="[]" />`

### Data Display

- `<x-data-display.event-card :event="$event" />`
- `<x-data-display.match-card :match="$match" />`
- `<x-data-display.match-status-badge status="live|scheduled|finished|postponed|cancelled" />`
- `<x-badge variant="default|success|warning|lime" />`

### Feedback

- `<x-feedback.alert type="success|error|warning|info" :dismissible="false" />`
- `<x-feedback.empty-state title="" description="" :icon="true" />`
- `<x-feedback.loading-skeleton :rows="3" />`

---

## Usage Rules

### Electric Lime (#C7F000)

**Gunakan untuk:**
- Tombol primary action
- Menu aktif
- Status LIVE
- CTA utama

**JANGAN:**
- Teks pada latar terang (kontras rendah)
- Border tipis
- Background tanpa kontras

**Teks di atas lime:** WAJIB `--color-on-lime` (#101114), bukan putih.

### Status LIVE

```blade
<x-data-display.match-status-badge status="live" />
```

Badge bg-midnight, text lime, animated dot, label "LIVE" selalu ada.

### Accessibility

- Min-height 44px untuk touch target
- Focus state visible 2px outline
- Status dengan label/icon, bukan warna saja
- Form error menjelaskan masalah
- Alt text untuk gambar informatif

---

## Development

### Build

```bash
npm run build  # Production
npm run dev    # Development with watch
```

**Requirement:** Node.js 20.19+ atau 22.12+

### Struktur Components

```
resources/views/components/
├── navigation/
│   ├── public-header.blade.php
│   ├── public-footer.blade.php
│   ├── page-header.blade.php
│   └── section-header.blade.php
├── forms/
│   ├── primary-button.blade.php
│   ├── secondary-button.blade.php
│   ├── text-input.blade.php
│   ├── textarea.blade.php
│   └── select.blade.php
├── data-display/
│   ├── event-card.blade.php
│   ├── match-card.blade.php
│   └── match-status-badge.blade.php
├── feedback/
│   ├── alert.blade.php
│   ├── empty-state.blade.php
│   └── loading-skeleton.blade.php
└── badge.blade.php
```

---

## Checklist

- [x] Design tokens di app.css
- [x] Public/admin layouts
- [x] Primary/secondary buttons
- [x] Form components
- [x] Event/match cards
- [x] Match status badge dengan LIVE
- [x] Empty state, alert, skeleton
- [ ] Standings table
- [ ] Bracket view
- [ ] Match console operator
- [ ] DSP form
- [ ] Mobile drawer navigation

---

Refer ke `/docs/specifications/BANANUSPORTEVENT_DESAIN_v1.0.md` untuk spec lengkap.
