import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

class AppAvatarWidget extends StatelessWidget {
  final String path;
  final double size;
  final double borderWidth;
  final Color? borderColor;

  const AppAvatarWidget({
    super.key,
    required this.path,
    this.size = 80,
    this.borderWidth = 2,
    this.borderColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(
          color: borderColor ?? Theme.of(context).colorScheme.primary.withValues(alpha: 0.3),
          width: borderWidth,
        ),
      ),
      child: ClipOval(
        child: path.endsWith('.svg')
            ? SvgPicture.asset(
                path,
                width: size,
                height: size,
                fit: BoxFit.cover,
              )
            : Image.asset(
                path,
                width: size,
                height: size,
                fit: BoxFit.cover,
              ),
      ),
    );
  }
}
