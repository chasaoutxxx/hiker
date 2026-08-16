import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'app_colors.dart';

class AppTheme {
  AppTheme._();

  static ThemeData get light {
    return ThemeData(
      useMaterial3: true,
      colorScheme: ColorScheme(
        brightness: Brightness.light,
        primary: AppColors.forestGreen,
        onPrimary: Colors.white,
        primaryContainer: AppColors.mossPale,
        onPrimaryContainer: AppColors.forestDark,
        secondary: AppColors.mossGreen,
        onSecondary: Colors.white,
        secondaryContainer: Colors.white,
        onSecondaryContainer: const Color(0xFF0F4C46),
        tertiary: AppColors.sunriseOrange,
        onTertiary: Colors.white,
        tertiaryContainer: AppColors.sunriseLight.withValues(alpha: 0.2),
        onTertiaryContainer: const Color(0xFF0F4C46),
        error: AppColors.error,
        onError: Colors.white,
        surface: AppColors.mossPale,
        onSurface: AppColors.charcoal,
        surfaceContainerLowest: Colors.white,
        surfaceContainerLow: const Color(0xFFF6F3F2),
        surfaceContainer: const Color(0xFFF0EDED),
        surfaceContainerHigh: const Color(0xFFEAE7E7),
        surfaceContainerHighest: const Color(0xFFE4E2E1),
        outline: AppColors.stoneGray,
        outlineVariant: AppColors.stoneGray.withValues(alpha: 0.3),
      ),
      scaffoldBackgroundColor: AppColors.scaffoldLight,
      cardTheme: CardThemeData(
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
        ),
        margin: EdgeInsets.zero,
        color: Colors.white,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: Colors.white,
        foregroundColor: AppColors.charcoal,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: GoogleFonts.hankenGrotesk(
          fontSize: 16,
          fontWeight: FontWeight.w900,
          color: AppColors.charcoal,
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: Colors.white,
        elevation: 0,
        indicatorColor: AppColors.forestGreen.withValues(alpha: 0.1),
        labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
        iconTheme: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return const IconThemeData(color: AppColors.forestGreen, size: 24);
          }
          return const IconThemeData(color: AppColors.stoneGray, size: 24);
        }),
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return GoogleFonts.hankenGrotesk(
              fontWeight: FontWeight.bold,
              fontSize: 11,
              color: AppColors.forestGreen,
            );
          }
          return GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.w500,
            color: AppColors.stoneGray,
          );
        }),
      ),
      textTheme: GoogleFonts.hankenGroteskTextTheme().apply(
        bodyColor: AppColors.charcoal,
        displayColor: AppColors.charcoal,
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.forestGreen,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          elevation: 0,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.forestGreen,
          side: BorderSide(color: AppColors.stoneGray.withValues(alpha: 0.3)),
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppColors.forestGreen,
          foregroundColor: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: Colors.white,
        selectedColor: AppColors.forestGreen.withValues(alpha: 0.12),
        secondarySelectedColor: AppColors.forestGreen.withValues(alpha: 0.12),
        labelStyle: GoogleFonts.hankenGrotesk(
          fontSize: 13,
          fontWeight: FontWeight.w500,
          color: AppColors.charcoal,
        ),
        secondaryLabelStyle: GoogleFonts.hankenGrotesk(
          fontSize: 13,
          fontWeight: FontWeight.w600,
          color: AppColors.forestGreen,
        ),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
        ),
        side: BorderSide(color: AppColors.stoneGray.withValues(alpha: 0.3)),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.snowWhite,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: AppColors.stoneGray.withValues(alpha: 0.3)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: AppColors.stoneGray.withValues(alpha: 0.3)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppColors.forestGreen, width: 2),
        ),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),

    );
  }

  static ThemeData get dark {
    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      colorScheme: ColorScheme(
        brightness: Brightness.dark,
        primary: AppColors.forestLight,
        onPrimary: AppColors.charcoal,
        secondary: AppColors.mossLight,
        onSecondary: AppColors.charcoal,
        tertiary: AppColors.sunriseLight,
        onTertiary: AppColors.charcoal,
        error: AppColors.error,
        onError: Colors.white,
        surface: AppColors.darkSurface,
        onSurface: AppColors.snowWhite,
        surfaceContainerHighest: AppColors.cardDark,
        outline: AppColors.mountainLight,
        outlineVariant: AppColors.mountainLight.withValues(alpha: 0.3),
      ),
      scaffoldBackgroundColor: AppColors.darkSurface,
      cardTheme: CardThemeData(
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.zero,
        ),
        margin: EdgeInsets.zero,
        color: AppColors.cardDark,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: AppColors.charcoal,
        foregroundColor: AppColors.snowWhite,
        elevation: 0,
        scrolledUnderElevation: 0,
        titleTextStyle: GoogleFonts.hankenGrotesk(
          fontSize: 16,
          fontWeight: FontWeight.w900,
          color: AppColors.snowWhite,
        ),
      ),
      textTheme: GoogleFonts.hankenGroteskTextTheme(ThemeData.dark().textTheme).apply(
        bodyColor: AppColors.snowWhite,
        displayColor: AppColors.snowWhite,
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.forestLight,
          foregroundColor: AppColors.charcoal,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.zero,
          ),
        ),
      ),
    );
  }
}
