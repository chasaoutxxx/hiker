import 'dart:async';
import 'package:flutter/material.dart';

/// 🚀 PERFORMANCE: Helper widgets untuk optimasi performa

/// Separator dengan const constructor untuk mengurangi rebuild
class ConstSeparator extends StatelessWidget {
  final double height;
  final Color? color;

  const ConstSeparator({
    super.key,
    this.height = 1.0,
    this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      height: height,
      color: color ?? Colors.grey[200],
    );
  }
}

/// Spacer vertikal dengan const constructor
class ConstVerticalSpacer extends StatelessWidget {
  final double height;

  const ConstVerticalSpacer(this.height, {super.key});

  @override
  Widget build(BuildContext context) {
    return SizedBox(height: height);
  }
}

/// Spacer horizontal dengan const constructor
class ConstHorizontalSpacer extends StatelessWidget {
  final double width;

  const ConstHorizontalSpacer(this.width, {super.key});

  @override
  Widget build(BuildContext context) {
    return SizedBox(width: width);
  }
}

/// Loading indicator khas dengan App Icon di tengahnya
class ConstLoadingIndicator extends StatelessWidget {
  final Color? color;
  final double? size;
  final double strokeWidth;

  const ConstLoadingIndicator({
    super.key,
    this.color,
    this.size,
    this.strokeWidth = 2.5,
  });

  @override
  Widget build(BuildContext context) {
    final displaySize = size ?? 64.0;
    final iconSize = displaySize * 0.68;

    return Center(
      child: SizedBox(
        width: displaySize,
        height: displaySize,
        child: Stack(
          alignment: Alignment.center,
          children: [
            CircularProgressIndicator(
              valueColor: AlwaysStoppedAnimation<Color>(
                color ?? const Color(0xFF012D1D),
              ),
              strokeWidth: strokeWidth,
            ),
            ClipRRect(
              borderRadius: BorderRadius.circular(100),
              child: Image.asset(
                'assets/app_icon.png',
                width: iconSize,
                height: iconSize,
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => const Icon(
                  Icons.terrain_rounded,
                  size: 24,
                  color: Color(0xFF012D1D),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Convenient global App Loading widget featuring the custom App Icon & spinner
class AppLoadingWidget extends StatelessWidget {
  final double size;
  final Color? color;
  final double strokeWidth;

  const AppLoadingWidget({super.key, this.size = 52.0, this.color, this.strokeWidth = 2.5});

  @override
  Widget build(BuildContext context) {
    return ConstLoadingIndicator(size: size, color: color, strokeWidth: strokeWidth);
  }
}

/// Empty state widget dengan const constructor
class ConstEmptyState extends StatelessWidget {
  final IconData icon;
  final String message;
  final String? subtitle;
  final Color? iconColor;

  const ConstEmptyState({
    super.key,
    required this.icon,
    required this.message,
    this.subtitle,
    this.iconColor,
  });

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 64,
              color: iconColor ?? Colors.grey[400],
            ),
            const SizedBox(height: 16),
            Text(
              message,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w600,
                color: Colors.grey[800],
              ),
            ),
            if (subtitle != null) ...[
              const SizedBox(height: 8),
              Text(
                subtitle!,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 14,
                  color: Colors.grey[600],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// 🚀 PERFORMANCE: RepaintBoundary wrapper untuk isolasi repaint
/// 
/// Gunakan untuk widget yang sering di-animate atau di-rebuild
/// tetapi tidak perlu mempengaruhi parent/sibling widgets
class PerformanceIsolatedWidget extends StatelessWidget {
  final Widget child;

  const PerformanceIsolatedWidget({
    super.key,
    required this.child,
  });

  @override
  Widget build(BuildContext context) {
    return RepaintBoundary(child: child);
  }
}

/// 🚀 PERFORMANCE: Lazy builder untuk widget yang mahal di-build
/// 
/// Widget hanya di-build saat pertama kali visible
class LazyWidget extends StatefulWidget {
  final Widget Function(BuildContext context) builder;

  const LazyWidget({
    super.key,
    required this.builder,
  });

  @override
  State<LazyWidget> createState() => _LazyWidgetState();
}

class _LazyWidgetState extends State<LazyWidget> {
  bool _hasBuilt = false;
  Widget? _cachedWidget;

  @override
  Widget build(BuildContext context) {
    if (!_hasBuilt) {
      _cachedWidget = widget.builder(context);
      _hasBuilt = true;
    }
    return _cachedWidget!;
  }
}

/// 🚀 PERFORMANCE: Debounced text field untuk mengurangi rebuild
class DebouncedTextField extends StatefulWidget {
  final Duration debounceDuration;
  final ValueChanged<String> onChanged;
  final TextEditingController? controller;
  final InputDecoration? decoration;
  final TextInputType? keyboardType;
  final int? maxLines;

  const DebouncedTextField({
    super.key,
    this.debounceDuration = const Duration(milliseconds: 500),
    required this.onChanged,
    this.controller,
    this.decoration,
    this.keyboardType,
    this.maxLines,
  });

  @override
  State<DebouncedTextField> createState() => _DebouncedTextFieldState();
}

class _DebouncedTextFieldState extends State<DebouncedTextField> {
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(widget.debounceDuration, () {
      widget.onChanged(value);
    });
  }

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: widget.controller,
      decoration: widget.decoration,
      keyboardType: widget.keyboardType,
      maxLines: widget.maxLines,
      onChanged: _onChanged,
    );
  }
}


