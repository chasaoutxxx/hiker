import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

class AppBackgroundWidget extends StatelessWidget {
  final String path;
  final Widget? child;
  final double opacity;

  const AppBackgroundWidget({
    super.key,
    required this.path,
    this.child,
    this.opacity = 1.0,
  });

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        Opacity(
          opacity: opacity,
          child: SvgPicture.asset(
            path,
            fit: BoxFit.cover,
          ),
        ),
        if (child != null) child!,
      ],
    );
  }
}
