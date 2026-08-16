import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

/// Typography system matching web app (Google Fonts: Hanken Grotesk & Outfit)
class AppTypography {
  AppTypography._();

  // ══════════════════════════════════════════════════════════
  // Display Styles (Brand Typography - Outfit)
  // ══════════════════════════════════════════════════════════

  static TextStyle displayLarge = GoogleFonts.outfit(
    fontSize: 32,
    fontWeight: FontWeight.w900,
    height: 1.2,
    letterSpacing: -0.5,
  );

  static TextStyle displayMedium = GoogleFonts.outfit(
    fontSize: 28,
    fontWeight: FontWeight.w900,
    height: 1.2,
    letterSpacing: -0.3,
  );

  static TextStyle displaySmall = GoogleFonts.outfit(
    fontSize: 24,
    fontWeight: FontWeight.w900,
    height: 1.3,
  );

  // ══════════════════════════════════════════════════════════
  // Headline Styles (Section Headers - Outfit)
  // ══════════════════════════════════════════════════════════

  static TextStyle headlineLarge = GoogleFonts.outfit(
    fontSize: 22,
    fontWeight: FontWeight.w800,
    height: 1.3,
  );

  static TextStyle headlineMedium = GoogleFonts.outfit(
    fontSize: 20,
    fontWeight: FontWeight.w800,
    height: 1.3,
  );

  static TextStyle headlineSmall = GoogleFonts.outfit(
    fontSize: 18,
    fontWeight: FontWeight.w800,
    height: 1.4,
  );

  // ══════════════════════════════════════════════════════════
  // Title Styles (Card Headers - Outfit)
  // ══════════════════════════════════════════════════════════

  static TextStyle titleLarge = GoogleFonts.outfit(
    fontSize: 16,
    fontWeight: FontWeight.w700,
    height: 1.4,
  );

  static TextStyle titleMedium = GoogleFonts.outfit(
    fontSize: 14,
    fontWeight: FontWeight.w700,
    height: 1.4,
  );

  static TextStyle titleSmall = GoogleFonts.outfit(
    fontSize: 13,
    fontWeight: FontWeight.w700,
    height: 1.4,
  );

  // ══════════════════════════════════════════════════════════
  // Body Styles (Content Text - Hanken Grotesk)
  // ══════════════════════════════════════════════════════════

  static TextStyle bodyLarge = GoogleFonts.hankenGrotesk(
    fontSize: 15,
    fontWeight: FontWeight.w500,
    height: 1.6,
  );

  static TextStyle bodyMedium = GoogleFonts.hankenGrotesk(
    fontSize: 14,
    fontWeight: FontWeight.w500,
    height: 1.6,
  );

  static TextStyle bodySmall = GoogleFonts.hankenGrotesk(
    fontSize: 13,
    fontWeight: FontWeight.w500,
    height: 1.5,
  );

  // ══════════════════════════════════════════════════════════
  // Label Styles (Buttons, Form Labels - Hanken Grotesk)
  // ══════════════════════════════════════════════════════════

  static TextStyle labelLarge = GoogleFonts.hankenGrotesk(
    fontSize: 14,
    fontWeight: FontWeight.w700,
    height: 1.4,
    letterSpacing: 0.3,
  );

  static TextStyle labelMedium = GoogleFonts.hankenGrotesk(
    fontSize: 13,
    fontWeight: FontWeight.w700,
    height: 1.4,
    letterSpacing: 0.3,
  );

  static TextStyle labelSmall = GoogleFonts.hankenGrotesk(
    fontSize: 11,
    fontWeight: FontWeight.w700,
    height: 1.3,
    letterSpacing: 0.5,
  );

  // ══════════════════════════════════════════════════════════
  // Caption Styles (Helper Text, Metadata - Hanken Grotesk)
  // ══════════════════════════════════════════════════════════

  static TextStyle captionLarge = GoogleFonts.hankenGrotesk(
    fontSize: 13,
    fontWeight: FontWeight.w500,
    height: 1.4,
  );

  static TextStyle captionMedium = GoogleFonts.hankenGrotesk(
    fontSize: 12,
    fontWeight: FontWeight.w500,
    height: 1.4,
  );

  static TextStyle captionSmall = GoogleFonts.hankenGrotesk(
    fontSize: 11,
    fontWeight: FontWeight.w500,
    height: 1.3,
  );

  // ══════════════════════════════════════════════════════════
  // Specialized Styles
  // ══════════════════════════════════════════════════════════

  /// Button Text (UPPERCASE)
  static TextStyle button = GoogleFonts.hankenGrotesk(
    fontSize: 14,
    fontWeight: FontWeight.w800,
    height: 1.2,
    letterSpacing: 0.5,
  );

  /// Button Text Small (UPPERCASE)
  static TextStyle buttonSmall = GoogleFonts.hankenGrotesk(
    fontSize: 13,
    fontWeight: FontWeight.w800,
    height: 1.2,
    letterSpacing: 0.5,
  );

  /// Input Field Text
  static TextStyle input = GoogleFonts.hankenGrotesk(
    fontSize: 15,
    fontWeight: FontWeight.w500,
    height: 1.4,
  );

  /// Input Hint Text
  static TextStyle inputHint = GoogleFonts.hankenGrotesk(
    fontSize: 11,
    fontWeight: FontWeight.w600,
    height: 1.3,
    letterSpacing: 1.0,
  );

  /// Error Message
  static TextStyle error = GoogleFonts.hankenGrotesk(
    fontSize: 11,
    fontWeight: FontWeight.w600,
    height: 1.3,
    color: const Color(0xFFEF4444),
  );

  /// Success Message
  static TextStyle success = GoogleFonts.hankenGrotesk(
    fontSize: 13,
    fontWeight: FontWeight.w600,
    height: 1.3,
    color: const Color(0xFF059669),
  );

  /// Price Text (Large, Bold)
  static TextStyle price = GoogleFonts.hankenGrotesk(
    fontSize: 20,
    fontWeight: FontWeight.w900,
    height: 1.2,
  );

  /// Price Small
  static TextStyle priceSmall = GoogleFonts.hankenGrotesk(
    fontSize: 16,
    fontWeight: FontWeight.w900,
    height: 1.2,
  );

  /// Badge/Tag Text
  static TextStyle badge = GoogleFonts.hankenGrotesk(
    fontSize: 10,
    fontWeight: FontWeight.w700,
    height: 1.2,
    letterSpacing: 0.8,
  );

  /// Overline (Small uppercase labels)
  static TextStyle overline = GoogleFonts.hankenGrotesk(
    fontSize: 10,
    fontWeight: FontWeight.w800,
    height: 1.2,
    letterSpacing: 1.2,
  );
}
