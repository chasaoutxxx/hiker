import 'package:flutter/material.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../utils/api_config.dart';
import 'app_shimmer.dart';

/// 🚀 PERFORMANCE: Optimized image widget with caching and lazy loading
class OptimizedImage extends StatelessWidget {
  final String imageUrl;
  final double? width;
  final double? height;
  final BoxFit fit;
  final BorderRadius? borderRadius;
  final Widget? placeholder;
  final Widget? errorWidget;
  final Color? placeholderColor;
  final Map<String, String>? httpHeaders;

  const OptimizedImage({
    super.key,
    required this.imageUrl,
    this.width,
    this.height,
    this.fit = BoxFit.cover,
    this.borderRadius,
    this.placeholder,
    this.errorWidget,
    this.placeholderColor,
    this.httpHeaders,
  });

  String get _formattedUrl {
    if (imageUrl.isEmpty) return '';
    String url = imageUrl.trim();

    // Dynamically replace hardcoded localhost/127.0.0.1 with active server IP
    if (url.contains('localhost:8000') || url.contains('127.0.0.1:8000')) {
      url = url
          .replaceAll('http://localhost:8000', ApiConfig.serverBaseUrl)
          .replaceAll('http://127.0.0.1:8000', ApiConfig.serverBaseUrl)
          .replaceAll('https://localhost:8000', ApiConfig.serverBaseUrl)
          .replaceAll('https://127.0.0.1:8000', ApiConfig.serverBaseUrl);
    }

    // Fix relative storage paths
    if (url.startsWith('/storage/') || url.startsWith('storage/')) {
      final cleanPath = url.startsWith('/') ? url : '/$url';
      url = '${ApiConfig.serverBaseUrl}$cleanPath';
    }

    return url;
  }

  @override
  Widget build(BuildContext context) {
    final finalUrl = _formattedUrl;
    if (finalUrl.isEmpty) {
      return Container(
        width: width,
        height: height,
        color: Colors.grey[100],
        child: Icon(
          Icons.image_not_supported_outlined,
          size: 32,
          color: Colors.grey[400],
        ),
      );
    }

    final Widget imageWidget = CachedNetworkImage(
      imageUrl: finalUrl,
      width: width,
      height: height,
      fit: fit,
      httpHeaders: httpHeaders,
      fadeInDuration: const Duration(milliseconds: 300),
      fadeOutDuration: const Duration(milliseconds: 150),
      placeholder: (context, url) {
        return placeholder ??
            AppShimmer.rectangular(
              height: height ?? double.infinity,
              width: width ?? double.infinity,
              borderRadius: borderRadius,
            );
      },
      errorWidget: (context, url, error) {
        return errorWidget ??
            Container(
              width: width,
              height: height,
              color: Colors.grey[100],
              child: Icon(
                Icons.broken_image_outlined,
                size: 32,
                color: Colors.grey[400],
              ),
            );
      },
      // 🚀 PERFORMANCE: Limit memory usage by setting max dimensions
      memCacheWidth: (width != null && width!.isFinite && !width!.isNaN && width! > 0) ? (width! * 2).toInt() : null,
      memCacheHeight: (height != null && height!.isFinite && !height!.isNaN && height! > 0) ? (height! * 2).toInt() : null,
    );

    if (borderRadius != null) {
      return ClipRRect(
        borderRadius: borderRadius!,
        child: imageWidget,
      );
    }

    return imageWidget;
  }
}

/// 🚀 PERFORMANCE: Optimized circular avatar with caching
class OptimizedCircleAvatar extends StatelessWidget {
  final String imageUrl;
  final double radius;
  final Color? backgroundColor;
  final Widget? errorWidget;

  const OptimizedCircleAvatar({
    super.key,
    required this.imageUrl,
    this.radius = 20,
    this.backgroundColor,
    this.errorWidget,
  });

  @override
  Widget build(BuildContext context) {
    return CircleAvatar(
      radius: radius,
      backgroundColor: backgroundColor ?? Colors.grey[200],
      child: ClipOval(
        child: CachedNetworkImage(
          imageUrl: imageUrl,
          width: radius * 2,
          height: radius * 2,
          fit: BoxFit.cover,
          fadeInDuration: const Duration(milliseconds: 300),
          placeholder: (context, url) => SizedBox(
            width: radius * 2,
            height: radius * 2,
            child: const Center(
              child: SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  valueColor: AlwaysStoppedAnimation<Color>(Colors.grey),
                ),
              ),
            ),
          ),
          errorWidget: (context, url, error) =>
              errorWidget ??
              Icon(
                Icons.person_outline,
                size: radius,
                color: Colors.grey[400],
              ),
          // 🚀 PERFORMANCE: Limit memory cache size
          memCacheWidth: (radius.isFinite && !radius.isNaN && radius > 0) ? (radius * 4).toInt() : null,
          memCacheHeight: (radius.isFinite && !radius.isNaN && radius > 0) ? (radius * 4).toInt() : null,
        ),
      ),
    );
  }
}

/// 🚀 PERFORMANCE: Optimized thumbnail image (smaller cache size)
class OptimizedThumbnail extends StatelessWidget {
  final String imageUrl;
  final double width;
  final double height;
  final BoxFit fit;
  final BorderRadius? borderRadius;

  const OptimizedThumbnail({
    super.key,
    required this.imageUrl,
    required this.width,
    required this.height,
    this.fit = BoxFit.cover,
    this.borderRadius,
  });

  @override
  Widget build(BuildContext context) {
    final Widget imageWidget = CachedNetworkImage(
      imageUrl: imageUrl,
      width: width,
      height: height,
      fit: fit,
      fadeInDuration: const Duration(milliseconds: 250),
      placeholder: (context, url) => Container(
        width: width,
        height: height,
        color: Colors.grey[200],
      ),
      errorWidget: (context, url, error) => Container(
        width: width,
        height: height,
        color: Colors.grey[100],
        child: Icon(
          Icons.image_not_supported_outlined,
          size: 20,
          color: Colors.grey[400],
        ),
      ),
      // 🚀 PERFORMANCE: Smaller cache size for thumbnails
      memCacheWidth: (width.isFinite && !width.isNaN && width > 0) ? width.toInt() : null,
      memCacheHeight: (height.isFinite && !height.isNaN && height > 0) ? height.toInt() : null,
    );

    if (borderRadius != null) {
      return ClipRRect(
        borderRadius: borderRadius!,
        child: imageWidget,
      );
    }

    return imageWidget;
  }
}
