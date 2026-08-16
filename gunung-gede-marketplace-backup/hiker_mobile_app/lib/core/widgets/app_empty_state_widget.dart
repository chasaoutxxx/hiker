import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_animate/flutter_animate.dart';
import '../theme/gede_trek_colors.dart';
import 'gede_trek_icon.dart';

/// Standardized empty / error state.
///
/// Use EITHER [path] (SVG illustration asset under `assets/empty_state/`)
/// OR [icon] (a [GedeTrekIconGlyph]) as the visual. When both are provided,
/// the SVG illustration takes precedence.
class AppEmptyStateWidget extends StatelessWidget {
  final String? path;
  final GedeTrekIconGlyph? icon;
  final String title;
  final String? message;
  final double illustrationSize;
  final Widget? action;

  /// Only used when [icon] is provided.
  final Color? iconColor;
  final Color? iconBgColor;

  const AppEmptyStateWidget({
    super.key,
    this.path,
    this.icon,
    required this.title,
    this.message,
    this.illustrationSize = 160,
    this.action,
    this.iconColor,
    this.iconBgColor,
  }) : assert(
          path != null || icon != null,
          'Either path or icon must be provided',
        );

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            _buildVisual()
                .animate(onPlay: (controller) => controller.repeat(reverse: true))
                .scale(
                  begin: const Offset(0.95, 0.95),
                  end: const Offset(1.05, 1.05),
                  duration: 2000.ms,
                  curve: Curves.easeInOut,
                ),
            const SizedBox(height: 24),
            Text(
              title,
              style: theme.textTheme.titleMedium?.copyWith(
                fontWeight: FontWeight.w900,
                color: GedeTrekColors.primary,
                letterSpacing: -0.2,
              ),
              textAlign: TextAlign.center,
            ),
            if (message != null) ...[
              const SizedBox(height: 10),
              Text(
                message!,
                style: theme.textTheme.bodySmall?.copyWith(
                  color: GedeTrekColors.onSurfaceVariant,
                  height: 1.5,
                  fontWeight: FontWeight.w500,
                ),
                textAlign: TextAlign.center,
              ),
            ],
            if (action != null) ...[
              const SizedBox(height: 32),
              action!,
            ],
          ],
        ),
      ),
    ).animate().fadeIn(duration: 400.ms).moveY(begin: 10, end: 0);
  }

  Widget _buildVisual() {
    if (path != null) {
      return SvgPicture.asset(
        path!,
        width: illustrationSize,
        height: illustrationSize,
      );
    }
    final size = illustrationSize * 0.42;
    return Container(
      width: illustrationSize,
      height: illustrationSize,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: (iconBgColor ?? GedeTrekColors.primaryFixed).withValues(alpha: 0.35),
        shape: BoxShape.circle,
      ),
      child: GedeTrekIcon(
        icon!,
        size: size,
        color: iconColor ?? GedeTrekColors.primary,
        strokeWidth: 2,
      ),
    );
  }
}
