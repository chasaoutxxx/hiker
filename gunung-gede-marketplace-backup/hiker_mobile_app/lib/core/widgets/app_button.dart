import 'package:flutter/material.dart';
import '../theme/gede_trek_colors.dart';
import '../theme/app_typography.dart';
import '../theme/app_spacing.dart';

/// Primary button (filled, dark green background)
class AppPrimaryButton extends StatelessWidget {
  final String text;
  final VoidCallback? onPressed;
  final bool isLoading;
  final IconData? icon;
  final double? width;
  final double height;

  const AppPrimaryButton({
    super.key,
    required this.text,
    required this.onPressed,
    this.isLoading = false,
    this.icon,
    this.width,
    this.height = AppSizes.buttonLarge,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: width ?? double.infinity,
      height: height,
      child: ElevatedButton(
        style: ElevatedButton.styleFrom(
          backgroundColor: GedeTrekColors.primary,
          foregroundColor: GedeTrekColors.onPrimary,
          elevation: 0,
          shape: const StadiumBorder(),
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.buttonPaddingHorizontal,
            vertical: AppSpacing.buttonPaddingVertical,
          ),
        ),
        onPressed: isLoading ? null : onPressed,
        child: isLoading
            ? const SizedBox(
                width: AppSizes.loadingMedium,
                height: AppSizes.loadingMedium,
                child: CircularProgressIndicator(
                  strokeWidth: AppSizes.loadingStroke,
                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                ),
              )
            : Row(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (icon != null) ...[
                    Icon(icon, size: AppSizes.iconSM),
                    const SizedBox(width: AppSpacing.sm),
                  ],
                  Text(
                    text.toUpperCase(),
                    style: AppTypography.button,
                  ),
                ],
              ),
      ),
    );
  }
}

/// Secondary button (outlined, green border)
class AppSecondaryButton extends StatelessWidget {
  final String text;
  final VoidCallback? onPressed;
  final bool isLoading;
  final IconData? icon;
  final double? width;
  final double height;

  const AppSecondaryButton({
    super.key,
    required this.text,
    required this.onPressed,
    this.isLoading = false,
    this.icon,
    this.width,
    this.height = AppSizes.buttonLarge,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: width ?? double.infinity,
      height: height,
      child: OutlinedButton(
        style: OutlinedButton.styleFrom(
          foregroundColor: GedeTrekColors.primary,
          side: const BorderSide(
            color: GedeTrekColors.primary,
            width: 1.5,
          ),
          shape: const StadiumBorder(),
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.buttonPaddingHorizontal,
            vertical: AppSpacing.buttonPaddingVertical,
          ),
        ),
        onPressed: isLoading ? null : onPressed,
        child: isLoading
            ? const SizedBox(
                width: AppSizes.loadingMedium,
                height: AppSizes.loadingMedium,
                child: CircularProgressIndicator(
                  strokeWidth: AppSizes.loadingStroke,
                  valueColor: AlwaysStoppedAnimation<Color>(GedeTrekColors.primary),
                ),
              )
            : Row(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (icon != null) ...[
                    Icon(icon, size: AppSizes.iconSM),
                    const SizedBox(width: AppSpacing.sm),
                  ],
                  Text(
                    text.toUpperCase(),
                    style: AppTypography.button.copyWith(
                      color: GedeTrekColors.primary,
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}

/// Text button (minimal styling)
class AppTextButton extends StatelessWidget {
  final String text;
  final VoidCallback? onPressed;
  final Color? color;

  const AppTextButton({
    super.key,
    required this.text,
    required this.onPressed,
    this.color,
  });

  @override
  Widget build(BuildContext context) {
    return TextButton(
      onPressed: onPressed,
      style: TextButton.styleFrom(
        foregroundColor: color ?? GedeTrekColors.primary,
        padding: EdgeInsets.zero,
        minimumSize: Size.zero,
        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
      ),
      child: Text(
        text,
        style: AppTypography.labelMedium.copyWith(
          color: color ?? GedeTrekColors.primary,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

/// Icon button with consistent sizing
class AppIconButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback? onPressed;
  final Color? color;
  final Color? backgroundColor;
  final double size;

  const AppIconButton({
    super.key,
    required this.icon,
    required this.onPressed,
    this.color,
    this.backgroundColor,
    this.size = AppSizes.minTouchTarget,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: backgroundColor ?? Colors.transparent,
      shape: const CircleBorder(),
      child: InkWell(
        onTap: onPressed,
        customBorder: const CircleBorder(),
        child: SizedBox(
          width: size,
          height: size,
          child: Icon(
            icon,
            color: color ?? GedeTrekColors.primary,
            size: AppSizes.iconMD,
          ),
        ),
      ),
    );
  }
}

/// Google Sign-In button (matches web app styling)
class GoogleSignInButton extends StatelessWidget {
  final VoidCallback? onPressed;
  final bool isLoading;

  const GoogleSignInButton({
    super.key,
    required this.onPressed,
    this.isLoading = false,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: AppSizes.buttonLarge,
      child: OutlinedButton(
        style: OutlinedButton.styleFrom(
          backgroundColor: Colors.white,
          foregroundColor: const Color(0xFF3C4043),
          side: const BorderSide(color: Color(0xFFDADCE0), width: 1),
          shape: const StadiumBorder(),
          elevation: 0,
        ),
        onPressed: isLoading ? null : onPressed,
        child: isLoading
            ? const SizedBox(
                width: AppSizes.loadingMedium,
                height: AppSizes.loadingMedium,
                child: CircularProgressIndicator(
                  strokeWidth: AppSizes.loadingStroke,
                ),
              )
            : Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  _GoogleIcon(),
                  const SizedBox(width: 10),
                  Text(
                    'Masuk dengan Google',
                    style: AppTypography.labelLarge.copyWith(
                      color: const Color(0xFF3C4043),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}

/// Standard Google "G" logo (simplified version)
class _GoogleIcon extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return CustomPaint(
      size: const Size(20, 20),
      painter: _GoogleLogoPainter(),
    );
  }
}

class _GoogleLogoPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final double s = size.width;
    final double cx = s / 2;
    final double cy = s / 2;
    final double r = s / 2;

    canvas.clipPath(Path()..addOval(Rect.fromCircle(center: Offset(cx, cy), radius: r)));
    canvas.drawCircle(Offset(cx, cy), r, Paint()..color = Colors.white);

    final rect = Rect.fromLTWH(0, 0, s, s);
    final Paint paint = Paint()..style = PaintingStyle.fill;

    const blue = Color(0xFF4285F4);
    const red = Color(0xFFEA4335);
    const yellow = Color(0xFFFBBC04);
    const green = Color(0xFF34A853);

    paint.color = blue;
    canvas.drawArc(rect, -90 * (3.14159 / 180), 210 * (3.14159 / 180), true, paint);

    paint.color = red;
    canvas.drawArc(rect, 120 * (3.14159 / 180), 120 * (3.14159 / 180), true, paint);

    paint.color = yellow;
    canvas.drawArc(rect, 240 * (3.14159 / 180), 60 * (3.14159 / 180), true, paint);

    paint.color = green;
    canvas.drawArc(rect, 300 * (3.14159 / 180), 60 * (3.14159 / 180), true, paint);

    canvas.drawCircle(Offset(cx, cy), r * 0.6, Paint()..color = Colors.white);

    final barPaint = Paint()
      ..color = blue
      ..style = PaintingStyle.fill;
    canvas.drawRect(Rect.fromLTWH(cx, cy - r * 0.15, r * 0.9, r * 0.3), barPaint);

    canvas.drawCircle(Offset(cx, cy), r * 0.58, Paint()..color = Colors.white);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
