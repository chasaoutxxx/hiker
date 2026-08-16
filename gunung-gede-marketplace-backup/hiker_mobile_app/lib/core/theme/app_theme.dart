import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'gede_trek_colors.dart';

class AppTheme {
  AppTheme._();

  static ThemeData get light {
    return ThemeData(
      useMaterial3: true,
      colorScheme: const ColorScheme(
        brightness: Brightness.light,
        primary: GedeTrekColors.primary,
        onPrimary: GedeTrekColors.onPrimary,
        primaryContainer: GedeTrekColors.primaryContainer,
        onPrimaryContainer: GedeTrekColors.onPrimaryContainer,
        secondary: GedeTrekColors.secondary,
        onSecondary: GedeTrekColors.onSecondary,
        secondaryContainer: GedeTrekColors.secondaryContainer,
        onSecondaryContainer: GedeTrekColors.onSecondaryContainer,
        tertiary: GedeTrekColors.tertiary,
        onTertiary: GedeTrekColors.onTertiary,
        tertiaryContainer: GedeTrekColors.tertiaryContainer,
        onTertiaryContainer: GedeTrekColors.onTertiaryContainer,
        error: GedeTrekColors.error,
        onError: GedeTrekColors.onError,
        errorContainer: GedeTrekColors.errorContainer,
        onErrorContainer: GedeTrekColors.onErrorContainer,
        surface: GedeTrekColors.surface,
        onSurface: GedeTrekColors.onSurface,
        surfaceContainerLowest: GedeTrekColors.surfaceContainerLowest,
        surfaceContainerLow: GedeTrekColors.surfaceContainerLow,
        surfaceContainer: GedeTrekColors.surfaceContainer,
        surfaceContainerHigh: GedeTrekColors.surfaceContainerHigh,
        surfaceContainerHighest: GedeTrekColors.surfaceContainerHighest,
        outline: GedeTrekColors.outline,
        outlineVariant: GedeTrekColors.outlineVariant,
      ),
      scaffoldBackgroundColor: GedeTrekColors.background,
      cardTheme: CardThemeData(
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
        ),
        margin: EdgeInsets.zero,
        color: Colors.white,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: Colors.white,
        foregroundColor: GedeTrekColors.onSurface,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: GoogleFonts.hankenGrotesk(
          fontSize: 18,
          fontWeight: FontWeight.w800,
          color: GedeTrekColors.primary,
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: Colors.white,
        elevation: 0,
        indicatorColor: GedeTrekColors.primary.withValues(alpha: 0.1),
        labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
        iconTheme: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return const IconThemeData(color: GedeTrekColors.primary, size: 24);
          }
          return const IconThemeData(color: GedeTrekColors.outline, size: 24);
        }),
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return GoogleFonts.hankenGrotesk(
              fontWeight: FontWeight.bold,
              fontSize: 12,
              color: GedeTrekColors.primary,
            );
          }
          return GoogleFonts.hankenGrotesk(
            fontSize: 12,
            fontWeight: FontWeight.w500,
            color: GedeTrekColors.outline,
          );
        }),
      ),
      textTheme: GoogleFonts.hankenGroteskTextTheme().apply(
        bodyColor: GedeTrekColors.onSurface,
        displayColor: GedeTrekColors.onSurface,
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: GedeTrekColors.primary,
          foregroundColor: GedeTrekColors.onPrimary,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: const StadiumBorder(),
          elevation: 0,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: GedeTrekColors.primary,
          side: const BorderSide(color: GedeTrekColors.outlineVariant),
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: const StadiumBorder(),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: GedeTrekColors.primary,
          foregroundColor: GedeTrekColors.onPrimary,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: const StadiumBorder(),
        ),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: GedeTrekColors.surfaceContainerLow,
        selectedColor: GedeTrekColors.primary.withValues(alpha: 0.12),
        secondarySelectedColor: GedeTrekColors.primary.withValues(alpha: 0.12),
        labelStyle: GoogleFonts.hankenGrotesk(
          fontSize: 13,
          fontWeight: FontWeight.w500,
          color: GedeTrekColors.textPrimary,
        ),
        secondaryLabelStyle: GoogleFonts.hankenGrotesk(
          fontSize: 13,
          fontWeight: FontWeight.w600,
          color: GedeTrekColors.primary,
        ),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
        ),
        side: const BorderSide(color: GedeTrekColors.outlineVariant),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: GedeTrekColors.surfaceContainerLow,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: GedeTrekColors.outlineVariant),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: GedeTrekColors.outlineVariant),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: GedeTrekColors.primary, width: 1.5),
        ),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
      checkboxTheme: CheckboxThemeData(
        fillColor: WidgetStateProperty.resolveWith((states) {
          if (states.contains(WidgetState.selected)) {
            return GedeTrekColors.primary;
          }
          return null;
        }),
      ),
    );
  }

  static ThemeData get dark {
    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      colorScheme: const ColorScheme(
        brightness: Brightness.dark,
        primary: GedeTrekColors.primaryFixed,
        onPrimary: GedeTrekColors.onPrimaryFixed,
        secondary: GedeTrekColors.secondaryFixed,
        onSecondary: GedeTrekColors.onSecondaryFixed,
        tertiary: GedeTrekColors.tertiaryContainer,
        onTertiary: GedeTrekColors.onTertiaryContainer,
        error: GedeTrekColors.error,
        onError: GedeTrekColors.onError,
        surface: Color(0xFF121212),
        onSurface: Color(0xFFE4E2E1),
        surfaceContainerHighest: Color(0xFF2C2C2C),
        outline: GedeTrekColors.outline,
        outlineVariant: Color(0xFF444444),
      ),
      scaffoldBackgroundColor: const Color(0xFF121212),
      cardTheme: CardThemeData(
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
        ),
        margin: EdgeInsets.zero,
        color: const Color(0xFF1E1E1E),
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: const Color(0xFF1E1E1E),
        foregroundColor: const Color(0xFFE4E2E1),
        elevation: 0,
        scrolledUnderElevation: 0,
        titleTextStyle: GoogleFonts.hankenGrotesk(
          fontSize: 18,
          fontWeight: FontWeight.w800,
          color: GedeTrekColors.primaryFixed,
        ),
      ),
      textTheme: GoogleFonts.hankenGroteskTextTheme(ThemeData.dark().textTheme).apply(
        bodyColor: const Color(0xFFE4E2E1),
        displayColor: const Color(0xFFE4E2E1),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: GedeTrekColors.primaryFixed,
          foregroundColor: GedeTrekColors.onPrimaryFixed,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
          shape: const StadiumBorder(),
        ),
      ),
    );
  }
}

