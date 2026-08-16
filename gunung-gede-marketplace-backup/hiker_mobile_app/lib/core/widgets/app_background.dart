import 'package:flutter/material.dart';

/// Widget untuk background halaman dengan berbagai variasi tema pendakian
class AppBackground extends StatelessWidget {
  final Widget child;
  final BackgroundType type;
  final bool showPattern;
  final double opacity;

  const AppBackground({
    super.key,
    required this.child,
    this.type = BackgroundType.mountain,
    this.showPattern = true,
    this.opacity = 0.05,
  });

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        // Base gradient background
        Positioned.fill(
          child: Container(
            decoration: BoxDecoration(
              gradient: _getGradient(type),
            ),
          ),
        ),
        // Pattern overlay
        if (showPattern)
          Positioned.fill(
            child: Opacity(
              opacity: opacity,
              child: CustomPaint(
                painter: _getPatternPainter(type),
              ),
            ),
          ),
        // Subtle vignette effect
        Positioned.fill(
          child: Container(
            decoration: BoxDecoration(
              gradient: RadialGradient(
                center: Alignment.center,
                radius: 1.5,
                colors: [
                  Colors.transparent,
                  Colors.black.withValues(alpha: 0.02),
                ],
              ),
            ),
          ),
        ),
        // Content
        child,
      ],
    );
  }

  LinearGradient _getGradient(BackgroundType type) {
    return const LinearGradient(
      begin: Alignment.topCenter,
      end: Alignment.bottomCenter,
      colors: [
        Color(0xFFF4F9F6), // Very light sage green
        Color(0xFFE8F0EC), // Fresh light green
      ],
    );
  }

  CustomPainter _getPatternPainter(BackgroundType type) {
    switch (type) {
      case BackgroundType.mountain:
        return MountainPatternPainter();
      case BackgroundType.forest:
        return TreePatternPainter();
      case BackgroundType.sunrise:
      case BackgroundType.sky:
        return CirclePatternPainter();
      case BackgroundType.mist:
        return WavePatternPainter();
      case BackgroundType.clean:
        return DotPatternPainter();
    }
  }
}

enum BackgroundType {
  mountain,
  forest,
  sunrise,
  sky,
  mist,
  clean,
}

// Mountain pattern painter
class MountainPatternPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0xFF0D9488)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.5;

    final spacing = size.width / 6;
    for (var i = 0; i < 6; i++) {
      final x = i * spacing;
      final path = Path()
        ..moveTo(x, size.height)
        ..lineTo(x + spacing / 2, size.height - spacing / 1.5)
        ..lineTo(x + spacing, size.height);
      canvas.drawPath(path, paint);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

// Tree pattern painter
class TreePatternPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0xFF0D9488)
      ..style = PaintingStyle.fill;

    final spacing = 80.0;
    final rows = (size.height / spacing).ceil();
    final cols = (size.width / spacing).ceil();

    for (var row = 0; row < rows; row++) {
      for (var col = 0; col < cols; col++) {
        final x = col * spacing + (row % 2 == 0 ? 0 : spacing / 2);
        final y = row * spacing;
        
        // Draw simple tree shape
        final path = Path()
          ..moveTo(x, y + 15)
          ..lineTo(x - 8, y + 15)
          ..lineTo(x, y)
          ..lineTo(x + 8, y + 15)
          ..close();
        canvas.drawPath(path, paint);
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

// Circle pattern painter
class CirclePatternPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0xFFD97706)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.0;

    final spacing = 60.0;
    final rows = (size.height / spacing).ceil();
    final cols = (size.width / spacing).ceil();

    for (var row = 0; row < rows; row++) {
      for (var col = 0; col < cols; col++) {
        final x = col * spacing;
        final y = row * spacing;
        canvas.drawCircle(Offset(x, y), 4, paint);
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

// Wave pattern painter
class WavePatternPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0xFF64748B)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.0;

    final waveHeight = 20.0;
    final waveLength = 60.0;
    final rows = (size.height / (waveHeight * 2)).ceil();

    for (var row = 0; row < rows; row++) {
      final y = row * waveHeight * 2;
      final path = Path()..moveTo(0, y);
      
      for (var x = 0.0; x <= size.width; x += waveLength) {
        path.quadraticBezierTo(
          x + waveLength / 4, y - waveHeight,
          x + waveLength / 2, y,
        );
        path.quadraticBezierTo(
          x + 3 * waveLength / 4, y + waveHeight,
          x + waveLength, y,
        );
      }
      canvas.drawPath(path, paint);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

// Dot pattern painter
class DotPatternPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = const Color(0xFFE2E8F0)
      ..style = PaintingStyle.fill;

    final spacing = 30.0;
    final rows = (size.height / spacing).ceil();
    final cols = (size.width / spacing).ceil();

    for (var row = 0; row < rows; row++) {
      for (var col = 0; col < cols; col++) {
        final x = col * spacing;
        final y = row * spacing;
        canvas.drawCircle(Offset(x, y), 1.5, paint);
      }
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// Simplified background untuk halaman dengan banyak content
class SimpleBackground extends StatelessWidget {
  final Widget child;
  final Color baseColor;

  const SimpleBackground({
    super.key,
    required this.child,
    this.baseColor = const Color(0xFFF8FAFC),
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [
            baseColor,
            baseColor.withValues(alpha: 0.95),
          ],
        ),
      ),
      child: child,
    );
  }
}

/// Card background dengan subtle shadow dan gradient
class CardBackground extends StatelessWidget {
  final Widget child;
  final EdgeInsets? padding;
  final BorderRadius? borderRadius;

  const CardBackground({
    super.key,
    required this.child,
    this.padding,
    this.borderRadius,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: padding ?? const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            Colors.white,
            Color(0xFFFAFAFA),
          ],
        ),
        borderRadius: borderRadius ?? BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: child,
    );
  }
}
