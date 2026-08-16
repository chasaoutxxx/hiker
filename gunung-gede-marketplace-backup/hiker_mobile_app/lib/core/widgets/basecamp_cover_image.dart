import 'package:flutter/material.dart';

import '../theme/gede_trek_colors.dart';
import '../utils/formatters.dart';
import 'optimized_image.dart';

/// Basecamp cover image from the backend with a neutral placeholder fallback.
/// The brand SVG (`DefaultBasecampCover`) is reserved for e-ticket covers only.
class BasecampCoverImage extends StatelessWidget {
  final String? coverUrl;
  final double? width;
  final double? height;
  final BoxFit fit;
  final BorderRadius? borderRadius;

  const BasecampCoverImage({
    super.key,
    this.coverUrl,
    this.width,
    this.height,
    this.fit = BoxFit.cover,
    this.borderRadius,
  });

  Widget _buildPlaceholder() {
    return Container(
      width: width,
      height: height,
      color: GedeTrekColors.surfaceContainerLowest,
      child: Center(
        child: Icon(
          Icons.terrain_rounded,
          size: (width != null && width!.isFinite) ? width! * 0.4 : 40,
          color: GedeTrekColors.primary.withValues(alpha: 0.35),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final url = formatImageUrl(coverUrl);
    if (url.isEmpty) {
      return _buildPlaceholder();
    }

    return OptimizedImage(
      imageUrl: url,
      width: width,
      height: height,
      fit: fit,
      borderRadius: borderRadius,
      errorWidget: _buildPlaceholder(),
    );
  }
}
