# CSS Cleanup Plan — Gede Booking

## Tujuan
- Pangkas CSS yang tidak terpakai (unused CSS)
- Hilangkan duplikasi aturan
- Standarisasi design token
- Kecilkan ukuran bundle CSS
- Pastikan konsisten antar halaman

---

## Sumber CSS Saat Ini

| File | Lokasi | Fungsi |
|---|---|---|
| `resources/css/app.css` | Vite build | CSS utama semua halaman (~200KB) |
| `public/css/basecamp.css` | Static | Khusus halaman basecamp detail (~35KB) |
| Inline `<style>` di blade | layouts/app.blade.php | Global: border-radius, scroll-margin |
| Tailwind CDN | layouts/app.blade.php | Utility classes (via Vite, bukan CDN) |

---

## Langkah 1: Audit Unused CSS

### Tools
Gunakan salah satu:
- **PurgeCSS** — built-in di Tailwind (via `content:` config)
- **Chrome DevTools** → Coverage tab → Record → lihat CSS yang tidak dipakai
- **purgecss** CLI: `npx purgecss --css public/build/assets/app-*.css --content resources/views/**/*.blade.php --output trimmed.css`

### Yang dicari
1. Class Tailwind yang tidak dipakai di blade mana pun
2. Custom CSS yang tidak direference
3. CSS untuk component/plugin yang sudah dihapus (Merchandise, Rental)
4. CSS untuk halaman yang sudah tidak ada

---

## Langkah 2: Hapus CSS Merchant & Rental

Controller + view Merchant dan Rental sudah dihapus. Tapi CSS-nya mungkin masih ada di `app.css`.

Cari:
- `.merchandise-*`
- `.rental-*`
- `.cart-*`
- `.checkout-rental`

---

## Langkah 3: Standarisasi Design Token

Dari `app.css`, ekstrak variable yang konsisten:

```css
:root {
  --color-primary: #012d1d;
  --color-primary-hover: #014a31;
  --color-bg: #f8faf8;
  --color-surface: #ffffff;
  --color-border: #e5e7eb;
  --color-text: #191c1b;
  --color-text-secondary: #6b7280;
  --font-heading: 'Hanken Grotesk', sans-serif;
  --font-body: 'Inter', sans-serif;
  --spacing-card: 1.25rem;
  --spacing-section: 2rem;
}
```

Gunakan variable ini di seluruh CSS untuk konsistensi.

---

## Langkah 4: Hapus Duplikasi

Cari aturan CSS yang sama muncul di beberapa tempat:

- `.card { ... }` — muncul di `app.css` dan mungkin di inline style blade
- `border-radius: 0 !important` — di `app.css` dan `layouts/app.blade.php`
- `.btn-primary`, `.btn-secondary` — mungkin di `app.css` dan component

---

## Langkah 5: Minimalisir `!important`

Saat ini banyak `!important` di `app.css`. Target:
- Kurangi jadi seminimal mungkin
- Gunakan specificity, bukan `!important`
- Exception: `border-radius: 0 !important` global (diperlukan)

---

## Langkah 6: basecamp.css → Tailwind

`public/css/basecamp.css` (~35KB) berisi ~600 baris CSS kustom.
Target: Konversi bertahap ke Tailwind utility classes.

Prioritas:
1. `.bc-container` → `max-w-5xl w-full mx-auto px-4`
2. `.bc-hero-grid` → `grid grid-cols-1 lg:grid-cols-2 gap-6`
3. `.bc-package-card` → `border border-gray-200 p-5`
4. `.bc-facilities-grid` → `grid grid-cols-3 sm:grid-cols-4 gap-2`
5. Hapus CSS yang sudah di-tailwind-kan

---

## Langkah 7: Optimasi Build

1. Pastikan `tailwind.config.js` punya `content: ['./resources/**/*.blade.php']`
2. PurgeCSS otomatis jalan saat `npm run build` (production)
3. Gunakan `@layer` directive untuk organize CSS
4. Minimalisir custom CSS — maksimalkan utility classes

---

## Checklist Eksekusi

- [ ] 1. Jalankan coverage audit (Chrome DevTools)
- [ ] 2. Hapus merchant/rental CSS
- [ ] 3. Ekstrak design token ke CSS variables
- [ ] 4. Hapus duplikasi aturan
- [ ] 5. Kurangi !important
- [ ] 6. Konversi basecamp.css ke Tailwind
- [ ] 7. Build & measure: target < 150KB CSS
