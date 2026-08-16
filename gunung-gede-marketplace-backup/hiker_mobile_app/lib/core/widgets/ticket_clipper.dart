import 'package:flutter/material.dart';

class TicketClipper extends CustomClipper<Path> {
  final double holeRadius;
  final double? yOffset; // If null, centers vertically. If > 0, distance from top. If < 0, distance from bottom.

  TicketClipper({this.holeRadius = 12.0, this.yOffset});

  @override
  Path getClip(Size size) {
    final path = Path();
    path.lineTo(0, size.height);
    path.lineTo(size.width, size.height);
    path.lineTo(size.width, 0);
    path.close();

    final actualYOffset = yOffset == null
        ? size.height / 2
        : yOffset! > 0
            ? yOffset!
            : size.height + yOffset!;

    // Left hole
    final leftHole = Path()
      ..addOval(Rect.fromCircle(
          center: Offset(0, actualYOffset), radius: holeRadius));

    // Right hole
    final rightHole = Path()
      ..addOval(Rect.fromCircle(
          center: Offset(size.width, actualYOffset), radius: holeRadius));

    final holes = Path.combine(PathOperation.union, leftHole, rightHole);
    return Path.combine(PathOperation.difference, path, holes);
  }

  @override
  bool shouldReclip(covariant TicketClipper oldClipper) {
    return oldClipper.holeRadius != holeRadius || oldClipper.yOffset != yOffset;
  }
}
