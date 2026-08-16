import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

class AppCardArtwork extends StatelessWidget {
  final String path;
  final double width;
  final double height;
  final double borderRadius;

  const AppCardArtwork({
    super.key,
    required this.path,
    this.width = 320,
    this.height = 180,
    this.borderRadius = 16,
  });

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(borderRadius),
      child: SvgPicture.asset(
        path,
        width: width,
        height: height,
        fit: BoxFit.cover,
      ),
    );
  }
}
