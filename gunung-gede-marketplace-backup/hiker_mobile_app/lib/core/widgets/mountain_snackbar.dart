import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutter_animate/flutter_animate.dart';

enum MountainSnackbarType { success, error, info, warning, nature }

class MountainSnackbar {
  MountainSnackbar._();

  static void show({
    required BuildContext context,
    required String message,
    MountainSnackbarType type = MountainSnackbarType.info,
    Duration duration = const Duration(seconds: 3),
    String? svgAsset,
  }) {
    final config = _config(type);

    final svgPath = svgAsset ?? config.svgPath;

    final overlay = Overlay.of(context);
    late OverlayEntry entry;

    entry = OverlayEntry(
      builder: (context) => _MountainSnackbarWidget(
        message: message,
        svgPath: svgPath,
        backgroundColor: config.bgColor,
        iconColor: config.iconColor,
        onDismiss: () => entry.remove(),
      ),
    );

    overlay.insert(entry);
    Future.delayed(duration, () {
      if (entry.mounted) entry.remove();
    });
  }

  static void success(BuildContext context, String msg, {Duration? duration}) =>
      show(context: context, message: msg, type: MountainSnackbarType.success, duration: duration ?? const Duration(seconds: 3));

  static void error(BuildContext context, String msg, {Duration? duration}) =>
      show(context: context, message: msg, type: MountainSnackbarType.error, duration: duration ?? const Duration(seconds: 4));

  static void info(BuildContext context, String msg, {Duration? duration}) =>
      show(context: context, message: msg, type: MountainSnackbarType.info, duration: duration ?? const Duration(seconds: 3));

  static void warning(BuildContext context, String msg, {Duration? duration}) =>
      show(context: context, message: msg, type: MountainSnackbarType.warning, duration: duration ?? const Duration(seconds: 4));
}

class _Config {
  final Color bgColor;
  final Color iconColor;
  final String svgPath;
  const _Config({required this.bgColor, required this.iconColor, required this.svgPath});
}

_Config _config(MountainSnackbarType type) {
  switch (type) {
    case MountainSnackbarType.success:
      return const _Config(
        bgColor: Color(0xFF059669), // Emerald Green
        iconColor: Colors.white,
        svgPath: 'assets/icons/status/success.svg',
      );
    case MountainSnackbarType.error:
      return const _Config(
        bgColor: Color(0xFFDC2626), // Rose Red
        iconColor: Colors.white,
        svgPath: 'assets/icons/status/error.svg',
      );
    case MountainSnackbarType.info:
      return const _Config(
        bgColor: Color(0xFF0284C7), // Sky Blue
        iconColor: Colors.white,
        svgPath: 'assets/icons/navigation/compass.svg',
      );
    case MountainSnackbarType.warning:
      return const _Config(
        bgColor: Color(0xFFD97706), // Amber Orange
        iconColor: Colors.white,
        svgPath: 'assets/icons/safety/warning.svg',
      );
    case MountainSnackbarType.nature:
      return const _Config(
        bgColor: Color(0xFF012D1D), // Dark Forest Green
        iconColor: Colors.white,
        svgPath: 'assets/icons/hiking/mountain.svg',
      );
  }
}

class _MountainSnackbarWidget extends StatefulWidget {
  final String message;
  final String svgPath;
  final Color backgroundColor;
  final Color iconColor;
  final VoidCallback onDismiss;

  const _MountainSnackbarWidget({
    required this.message,
    required this.svgPath,
    required this.backgroundColor,
    required this.iconColor,
    required this.onDismiss,
  });

  @override
  State<_MountainSnackbarWidget> createState() => _MountainSnackbarWidgetState();
}

class _MountainSnackbarWidgetState extends State<_MountainSnackbarWidget> {
  @override
  Widget build(BuildContext context) {
    final top = MediaQuery.of(context).padding.top + 12;

    return Positioned(
      left: 16,
      right: 16,
      top: top,
      child: SafeArea(
        bottom: false,
        child: Material(
          color: Colors.transparent,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            decoration: BoxDecoration(
              color: widget.backgroundColor,
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.20),
                  blurRadius: 16,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Row(
              children: [
                Container(
                  width: 32,
                  height: 32,
                  padding: const EdgeInsets.all(6),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: SvgPicture.asset(
                    widget.svgPath,
                    colorFilter: ColorFilter.mode(widget.iconColor, BlendMode.srcIn),
                    fit: BoxFit.contain,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    widget.message,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: Colors.white,
                      height: 1.3,
                    ),
                  ),
                ),
                GestureDetector(
                  onTap: widget.onDismiss,
                  child: Container(
                    padding: const EdgeInsets.all(4),
                    child: Icon(Icons.close_rounded, color: Colors.white.withValues(alpha: 0.7), size: 18),
                  ),
                ),
              ],
            ),
          )
              .animate()
              .fadeIn(duration: 280.ms, curve: Curves.easeOut)
              .slideY(begin: -0.5, end: 0, duration: 280.ms, curve: Curves.easeOutCubic),
        ),
      ),
    );
  }
}
