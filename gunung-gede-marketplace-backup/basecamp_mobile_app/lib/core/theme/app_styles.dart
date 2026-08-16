import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'app_colors.dart';

class AppStyles {
  AppStyles._();

  /// Standar bayangan untuk card putih
  static List<BoxShadow> get defaultShadow => [
        BoxShadow(
          color: Colors.black.withValues(alpha: 0.04),
          blurRadius: 8,
          offset: const Offset(0, 3),
        ),
      ];

  /// Dekorasi standar untuk card putih
  static BoxDecoration get cardDecoration => BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: defaultShadow,
      );

  /// Gaya teks untuk header section (hijau tebal kapital)
  static TextStyle get sectionHeader => GoogleFonts.hankenGrotesk(
        fontSize: 11,
        fontWeight: FontWeight.w800,
        color: AppColors.forestGreen,
        letterSpacing: 0.5,
      );

  /// Gaya teks untuk label kecil abu-abu
  static TextStyle get captionText => GoogleFonts.hankenGrotesk(
        fontSize: 11,
        fontWeight: FontWeight.w600,
        color: AppColors.stoneGray,
      );

  /// Gaya teks untuk nilai tebal (hitam/charcoal)
  static TextStyle get valueText => GoogleFonts.hankenGrotesk(
        fontSize: 13,
        fontWeight: FontWeight.w700,
        color: AppColors.charcoal,
      );
}
