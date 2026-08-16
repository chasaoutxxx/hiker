# Visual Redesign Guidelines & Design System (Hiker App)

All screens in the Hiker Mobile App must follow this design system to ensure visual consistency, premium aesthetics, and native feel matching the redesign mockups.

## 1. Color System (Fresh Nature Palette)

- **Primary Dark Green**: `Color(0xFF012D1D)` — Used for main navigation, key primary buttons, and dark header cards.
- **Secondary Teal**: `Color(0xFF0D9488)` — Used for secondary elements, accent borders, and gradients.
- **Container Light Teal**: `Color(0xFFCCFBF1)` — Used for background chips or highlights.
- **Warning Sky Blue**: `Color(0xFF0EA5E9)` — Used instead of amber warning colors.
- **Success Green**: `Color(0xFF10B981)` or `Color(0xFF059669)` — Used for open badges, success checks, and positive highlights.
- **Error Red**: `Color(0xFFEF4444)` or `Color(0xFFDC2626)` — Used for canceled states, notifications, and alert details.
- **Background Grey**: `Color(0xFFF8FAFC)` — Clean light background.

## 2. Typography

- **Font Family**: Always use `GoogleFonts.hankenGrotesk`.
- **Text Sizing**:
  - Main headers: size `18`, weight `FontWeight.w900` or `FontWeight.w800`.
  - Section headers: size `14` to `15`, weight `FontWeight.w800`.
  - Body text: size `11` to `12`, weight `FontWeight.w500` or `FontWeight.w600`.
  - Micro-details (captions, sub-labels): size `8.5` to `9.5`, weight `FontWeight.bold`.

## 3. Card & Container Aesthetics

- **Rounded Corners**: Use `BorderRadius.circular(16)` or `BorderRadius.circular(18)` for cards and dialogs.
- **Subtle Shadows**: All white cards should have a subtle shadow instead of heavy borders:
  ```dart
  boxShadow: [
    BoxShadow(
      color: Colors.black.withOpacity(0.02),
      blurRadius: 8,
      offset: const Offset(0, 3),
    ),
  ]
  ```
- **Borders**: For unselected cards, use a very light border: `Border.all(color: Colors.grey.shade100)`. For selected cards, highlight with primary green/teal border with `width: 1.8`.

## 4. Header & Hero Layouts

- **Mount Gede Backdrop Banner**:
  - Use `AssetImage('assets/backgrounds/gede_bg.png')` with height `150` to `220`.
  - Overlay a bottom-up dark gradient: `colors: [Colors.transparent, Colors.black.withOpacity(0.55)]`.
  - Position text (Title, Ratings) inside the bottom left corner with white text and drop shadows.
- **Circular Avatar**:
  - Circular avatar with thick white border `width: 2` overlaying the backdrop, accompanied by a small floating action badge (like camera icon or edit badge).

## 5. Icon Styling

- **Circular Backgrounds**: Wrap icons in circular colored backgrounds representing their categories:
  - Blue (`Color(0xFFEFF6FF)`) for general docs/receipts.
  - Orange/Amber (`Color(0xFFFEF3C7)`) for pending/hourglass items.
  - Green (`Color(0xFFD1FAE5)`) for checkmarks/maps.
  - Purple (`Color(0xFFF3E8FF)`) for completed flag items.

## 6. Language Guidelines

- Always use **Indonesian** for user-facing labels:
  - `OPEN` / `Open` -> `BUKA`
  - `Intermediate` -> `Menengah`
  - `Booking` / `Bookings` -> `Pemesanan` / `Booking`
  - `Total` -> `Total`
  - `Pending` -> `Pending`
  - `Lunas` -> `Lunas`
  - `Selesai` -> `Selesai`

## 7. Text Overlay on Image Styles (Gaya Tulisan Menempel di Gambar)

Untuk menyajikan teks di atas gambar banner/hero dengan kontras tinggi dan estetika premium, gunakan salah satu dari 4 gaya terstandardisasi berikut:

### Opsi A: Bottom-Left Overlay dengan Gradien Gelap (Fade-to-Black)
Teks putih diletakkan di kiri bawah, didukung gradien linier hitam transparan di sisi bawah gambar.
```dart
Stack(
  children: [
    Image.network(imageUrl, fit: BoxFit.cover, width: double.infinity, height: 220),
    Positioned.fill(
      child: DecoratedBox(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.bottomCenter,
            end: Alignment.topCenter,
            colors: [Colors.black.withOpacity(0.6), Colors.transparent],
            stops: const [0.0, 0.5],
          ),
        ),
      ),
    ),
    Positioned(
      left: 16,
      bottom: 16,
      child: Text(
        title,
        style: GoogleFonts.hankenGrotesk(
          color: Colors.white,
          fontSize: 18,
          fontWeight: FontWeight.w900,
          shadows: [Shadow(color: Colors.black.withOpacity(0.4), blurRadius: 4)],
        ),
      ),
    ),
  ],
)
```

### Opsi B: Floating Card Badge (Lencana Melayang)
Teks diletakkan di dalam container lencana solid dengan warna kontras (misal: Hijau Gelap atau Putih).
```dart
Positioned(
  left: 12,
  bottom: 12,
  child: Container(
    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
    decoration: BoxDecoration(
      color: const Color(0xFF012D1D),
      borderRadius: BorderRadius.circular(8),
    ),
    child: Text(
      statusLabel,
      style: GoogleFonts.hankenGrotesk(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w900),
    ),
  ),
)
```

### Opsi C: Frosted Glass / Glassmorphism Bar
Menggunakan BackdropFilter blur untuk memberikan efek kaca buram estetis di baris bawah tempat teks berada.
```dart
Positioned(
  left: 0,
  right: 0,
  bottom: 0,
  child: ClipRRect(
    child: BackdropFilter(
      filter: ImageFilter.blur(sigmaX: 10, sigmaY: 10),
      child: Container(
        padding: const EdgeInsets.all(12),
        color: Colors.white.withOpacity(0.15),
        child: Text(
          title,
          style: GoogleFonts.hankenGrotesk(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w800),
        ),
      ),
    ),
  ),
)
```

### Opsi D: Centered Banner Title dengan Full Tint
Teks putih tebal diposisikan di tengah-tengah banner gambar dengan filter gelap transparan penuh (35%).
```dart
Stack(
  children: [
    Image.network(imageUrl, fit: BoxFit.cover, width: double.infinity, height: 160),
    Positioned.fill(child: Container(color: Colors.black.withOpacity(0.35))),
    Center(
      child: Text(
        categoryName.toUpperCase(),
        textAlign: TextAlign.center,
        style: GoogleFonts.hankenGrotesk(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w900, letterSpacing: 2),
      ),
    ),
  ],
)
```
