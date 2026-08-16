import 'package:flutter/material.dart';

/// Static e-ticket cover image (bundled asset — no network needed).
/// Used as the hero cover on e-tickets (list & detail).
class DefaultBasecampCover extends StatelessWidget {
  final double? width;
  final double? height;

  const DefaultBasecampCover({super.key, this.width, this.height});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: width,
      height: height,
      color: const Color(0xFF012D1D),
      child: Image.asset(
        'assets/images/etiket_cover.jpg',
        width: width,
        height: height,
        fit: BoxFit.cover,
        gaplessPlayback: true,
        errorBuilder: (context, error, stackTrace) {
          // Fallback: dark green banner with a simple mountain glyph.
          return Container(
            width: width,
            height: height,
            color: const Color(0xFF012D1D),
            alignment: Alignment.center,
            child: const Text(
              'E-TIKET GEDE',
              style: TextStyle(
                color: Colors.white,
                fontSize: 14,
                fontWeight: FontWeight.w900,
                letterSpacing: 1.5,
              ),
            ),
          );
        },
      ),
    );
  }
}
