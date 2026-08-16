import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

class AppBadgeWidget extends StatelessWidget {
  final String path;
  final double size;
  final String? label;
  final TextStyle? labelStyle;

  const AppBadgeWidget({
    super.key,
    required this.path,
    this.size = 60,
    this.label,
    this.labelStyle,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        SvgPicture.asset(
          path,
          width: size,
          height: size,
        ),
        if (label != null) ...[
          const SizedBox(height: 4),
          Text(
            label!,
            style: labelStyle ??
                Theme.of(context).textTheme.labelSmall?.copyWith(
                      fontWeight: FontWeight.w600,
                    ),
          ),
        ],
      ],
    );
  }
}
