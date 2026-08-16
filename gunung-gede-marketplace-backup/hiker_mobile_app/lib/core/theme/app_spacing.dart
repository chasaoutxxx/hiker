/// Design System - Spacing & Sizing Constants
/// Matches web app spacing scale (0.25rem increments)
class AppSpacing {
  AppSpacing._();

  // ══════════════════════════════════════════════════════════
  // Base Spacing Scale (4px = 0.25rem)
  // ══════════════════════════════════════════════════════════
  
  static const double xs = 4.0;    // 0.25rem
  static const double sm = 8.0;    // 0.5rem
  static const double md = 12.0;   // 0.75rem
  static const double lg = 16.0;   // 1rem
  static const double xl = 20.0;   // 1.25rem
  static const double xl2 = 24.0;  // 1.5rem
  static const double xl3 = 32.0;  // 2rem
  static const double xl4 = 40.0;  // 2.5rem
  static const double xl5 = 48.0;  // 3rem
  static const double xl6 = 64.0;  // 4rem

  // ══════════════════════════════════════════════════════════
  // Component Specific Spacing
  // ══════════════════════════════════════════════════════════
  
  /// Card padding (mobile)
  static const double cardPaddingMobile = 20.0;
  
  /// Card padding (desktop)
  static const double cardPadding = 24.0;
  
  /// Screen horizontal padding
  static const double screenHorizontal = 20.0;
  
  /// Screen vertical padding
  static const double screenVertical = 16.0;
  
  /// List item spacing
  static const double listItemGap = 12.0;
  
  /// Section spacing (between major sections)
  static const double sectionGap = 32.0;
  
  /// Form field spacing
  static const double formFieldGap = 16.0;
  
  /// Button internal padding (vertical)
  static const double buttonPaddingVertical = 14.0;
  
  /// Button internal padding (horizontal)
  static const double buttonPaddingHorizontal = 24.0;
  
  /// Input field padding (vertical)
  static const double inputPaddingVertical = 14.0;
  
  /// Input field padding (horizontal)
  static const double inputPaddingHorizontal = 16.0;
}

/// Border Radius Constants
class AppRadius {
  AppRadius._();

  // ══════════════════════════════════════════════════════════
  // Border Radius Scale
  // ══════════════════════════════════════════════════════════
  
  static const double none = 0.0;
  static const double xs = 4.0;
  static const double sm = 6.0;
  static const double md = 8.0;
  static const double lg = 10.0;
  static const double xl = 12.0;
  static const double xl2 = 16.0;
  static const double xl3 = 20.0;
  static const double full = 9999.0;

  // ══════════════════════════════════════════════════════════
  // Component Specific Radius
  // ══════════════════════════════════════════════════════════
  
  /// Button border radius (matching web: sharp corners)
  static const double button = 8.0;
  
  /// Card border radius
  static const double card = 8.0;
  
  /// Input field border radius
  static const double input = 8.0;
  
  /// Badge/Tag border radius
  static const double badge = 9999.0;
  
  /// Dialog border radius
  static const double dialog = 8.0;
  
  /// Bottom sheet border radius
  static const double bottomSheet = 8.0;
  
  /// Image thumbnail radius
  static const double thumbnail = 8.0;
}

/// UI Dimensions & Sizes
class AppSizes {
  AppSizes._();

  // ══════════════════════════════════════════════════════════
  // Touch Targets (WCAG AA Compliant)
  // ══════════════════════════════════════════════════════════
  
  /// Minimum touch target (WCAG AA)
  static const double minTouchTarget = 44.0;
  
  /// Recommended touch target
  static const double touchTarget = 48.0;
  
  /// Large touch target
  static const double largeTouchTarget = 56.0;

  // ══════════════════════════════════════════════════════════
  // Button Heights
  // ══════════════════════════════════════════════════════════
  
  static const double buttonSmall = 36.0;
  static const double buttonMedium = 44.0;
  static const double buttonLarge = 48.0;
  static const double buttonXLarge = 56.0;

  // ══════════════════════════════════════════════════════════
  // Input Field Heights
  // ══════════════════════════════════════════════════════════
  
  static const double inputSmall = 40.0;
  static const double inputMedium = 48.0;
  static const double inputLarge = 56.0;

  // ══════════════════════════════════════════════════════════
  // Icon Sizes
  // ══════════════════════════════════════════════════════════
  
  static const double iconXS = 16.0;
  static const double iconSM = 18.0;
  static const double iconMD = 20.0;
  static const double iconLG = 24.0;
  static const double iconXL = 32.0;
  static const double iconXL2 = 40.0;
  static const double iconXL3 = 48.0;

  // ══════════════════════════════════════════════════════════
  // Avatar Sizes
  // ══════════════════════════════════════════════════════════
  
  static const double avatarSmall = 32.0;
  static const double avatarMedium = 40.0;
  static const double avatarLarge = 56.0;
  static const double avatarXLarge = 80.0;

  // ══════════════════════════════════════════════════════════
  // Image Aspect Ratios
  // ══════════════════════════════════════════════════════════
  
  static const double aspectRatioSquare = 1.0;
  static const double aspectRatioLandscape = 16 / 9;
  static const double aspectRatioPortrait = 3 / 4;
  static const double aspectRatioWide = 21 / 9;

  // ══════════════════════════════════════════════════════════
  // Loading Indicators
  // ══════════════════════════════════════════════════════════
  
  static const double loadingSmall = 16.0;
  static const double loadingMedium = 20.0;
  static const double loadingLarge = 24.0;
  
  /// Loading stroke width
  static const double loadingStroke = 2.0;
  static const double loadingStrokeThick = 3.0;

  // ══════════════════════════════════════════════════════════
  // Divider
  // ══════════════════════════════════════════════════════════
  
  static const double dividerThin = 1.0;
  static const double dividerMedium = 1.5;
  static const double dividerThick = 2.0;

  // ══════════════════════════════════════════════════════════
  // Max Widths (for responsive layouts)
  // ══════════════════════════════════════════════════════════
  
  static const double maxWidthMobile = 480.0;
  static const double maxWidthTablet = 768.0;
  static const double maxWidthDesktop = 1024.0;
  static const double maxWidthWide = 1280.0;
  
  /// Max content width (matching web app)
  static const double maxContentWidth = 1024.0;

  // ══════════════════════════════════════════════════════════
  // OTP Input Box Size
  // ══════════════════════════════════════════════════════════
  
  static const double otpBoxSize = 50.0;
  static const double otpBoxGap = 8.0;
}

/// Elevation (Shadow) Constants
class AppElevation {
  AppElevation._();

  static const double none = 0.0;
  static const double xs = 1.0;
  static const double sm = 2.0;
  static const double md = 4.0;
  static const double lg = 8.0;
  static const double xl = 12.0;
  static const double xl2 = 16.0;
  static const double xl3 = 24.0;
}

/// Animation Durations
class AppDuration {
  AppDuration._();

  static const Duration fast = Duration(milliseconds: 150);
  static const Duration normal = Duration(milliseconds: 250);
  static const Duration slow = Duration(milliseconds: 400);
  static const Duration verySlow = Duration(milliseconds: 600);
  
  /// Snackbar/Toast duration
  static const Duration snackbar = Duration(seconds: 4);
  
  /// OTP resend cooldown
  static const Duration otpCooldown = Duration(seconds: 60);
  
  /// Network timeout
  static const Duration networkTimeout = Duration(seconds: 15);
  
  /// Short timeout
  static const Duration shortTimeout = Duration(seconds: 10);
}
