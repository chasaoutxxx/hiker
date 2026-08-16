import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

class AppSvgIcon extends StatelessWidget {
  final String path;
  final double size;
  final Color? color;
  final String? semanticLabel;
  final BoxFit? fit;
  final EdgeInsets? padding;

  // Standard size variants
  static const double sizeSmall = 16;
  static const double sizeMedium = 20;
  static const double sizeLarge = 24;
  static const double sizeXLarge = 32;
  static const double sizeXXLarge = 40;
  static const double sizeHuge = 48;
  static const double sizeGiant = 64;

  const AppSvgIcon({
    super.key,
    required this.path,
    this.size = sizeLarge,
    this.color,
    this.semanticLabel,
    this.fit,
    this.padding,
  });

  // Factory methods for common sizes
  factory AppSvgIcon.small(String path, {Color? color, String? semanticLabel}) {
    return AppSvgIcon(
      path: path,
      size: sizeSmall,
      color: color,
      semanticLabel: semanticLabel,
    );
  }

  factory AppSvgIcon.medium(String path, {Color? color, String? semanticLabel}) {
    return AppSvgIcon(
      path: path,
      size: sizeMedium,
      color: color,
      semanticLabel: semanticLabel,
    );
  }

  factory AppSvgIcon.large(String path, {Color? color, String? semanticLabel}) {
    return AppSvgIcon(
      path: path,
      size: sizeLarge,
      color: color,
      semanticLabel: semanticLabel,
    );
  }

  factory AppSvgIcon.xlarge(String path, {Color? color, String? semanticLabel}) {
    return AppSvgIcon(
      path: path,
      size: sizeXLarge,
      color: color,
      semanticLabel: semanticLabel,
    );
  }

  factory AppSvgIcon.xxlarge(String path, {Color? color, String? semanticLabel}) {
    return AppSvgIcon(
      path: path,
      size: sizeXXLarge,
      color: color,
      semanticLabel: semanticLabel,
    );
  }

  @override
  Widget build(BuildContext context) {
    final iconColor = color ?? Theme.of(context).colorScheme.onSurface;
    final widget = SvgPicture.asset(
      path,
      width: size,
      height: size,
      colorFilter: ColorFilter.mode(iconColor, BlendMode.srcIn),
      semanticsLabel: semanticLabel,
      fit: fit ?? BoxFit.contain,
    );

    return padding != null ? Padding(padding: padding!, child: widget) : widget;
  }

  // Static method to pre-cache SVG assets
  static Future<void> preCacheAllSVGs(BuildContext context) async {
    // No-op
  }
}
