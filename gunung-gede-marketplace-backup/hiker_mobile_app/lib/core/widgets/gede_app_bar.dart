import 'package:flutter/material.dart';
import '../theme/gede_trek_colors.dart';
import 'gede_trek_icon.dart';

/// Standardized [AppBar] for the Gede Booking hiker app.
///
/// Provides:
/// - Brand back button ([GedeTrekIconGlyph.arrowBack])
/// - Title rendered with the theme's [AppBarTheme.titleTextStyle]
///   (HankenGrotesk 18 / w800 / [GedeTrekColors.primary])
/// - Centered title by default (matches the existing visual rhythm)
/// - Zero elevation; white background unless overridden
///
/// Usage:
/// ```dart
/// Scaffold(appBar: GedeAppBar(title: 'Tiket Saya'), body: ...)
/// ```
import 'package:google_fonts/google_fonts.dart';

class GedeAppBar extends StatelessWidget implements PreferredSizeWidget {
  final String title;
  final List<Widget>? actions;
  final Widget? leading;
  final bool centerTitle;
  final bool showBackButton;
  final Color? backgroundColor;
  final PreferredSizeWidget? bottom;
  final double? titleSpacing;

  const GedeAppBar({
    super.key,
    required this.title,
    this.actions,
    this.leading,
    this.centerTitle = true,
    this.showBackButton = true,
    this.backgroundColor,
    this.bottom,
    this.titleSpacing,
  });

  @override
  Widget build(BuildContext context) {
    final canPop = Navigator.of(context).canPop();
    final bg = backgroundColor ?? Colors.white;
    final isDarkBg = bg == const Color(0xFF012D1D) || bg.computeLuminance() < 0.4;
    final fgColor = isDarkBg ? Colors.white : GedeTrekColors.onSurface;

    return AppBar(
      backgroundColor: bg,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: centerTitle,
      automaticallyImplyLeading: false,
      titleSpacing: titleSpacing,
      iconTheme: IconThemeData(color: fgColor),
      leading: leading ??
          (showBackButton && canPop
              ? IconButton(
                  icon: GedeTrekIcon(
                    GedeTrekIconGlyph.arrowBack,
                    color: fgColor,
                    size: 20,
                  ),
                  tooltip: 'Kembali',
                  onPressed: () => Navigator.of(context).maybePop(),
                )
              : null),
      title: Text(
        title,
        style: GoogleFonts.hankenGrotesk(
          fontSize: 16,
          fontWeight: FontWeight.w900,
          color: fgColor,
        ),
      ),
      actions: actions,
      bottom: bottom,
    );
  }
  Size get preferredSize {
    final bottomHeight = bottom?.preferredSize.height ?? 0;
    return Size.fromHeight(kToolbarHeight + bottomHeight);
  }
}