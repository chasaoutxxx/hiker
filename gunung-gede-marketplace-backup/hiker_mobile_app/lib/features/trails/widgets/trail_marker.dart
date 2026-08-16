import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import '../models/trail_point.dart';

class TrailMarkerWidget extends StatelessWidget {
  final TrailPoint point;
  final bool isSelected;
  final VoidCallback onTap;

  const TrailMarkerWidget({
    super.key,
    required this.point,
    this.isSelected = false,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final color = Color(int.parse(point.type.iconColorHex.replaceFirst('#', '0xFF')));

    if (!isSelected) {
      return GestureDetector(
        onTap: onTap,
        child: Center(
          child: Container(
            width: 26,
            height: 26,
            padding: const EdgeInsets.all(5),
            decoration: BoxDecoration(
              color: Colors.white,
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.18),
                  blurRadius: 4,
                  offset: const Offset(0, 2),
                ),
              ],
              border: Border.all(
                color: color,
                width: 1.8,
              ),
            ),
            child: SvgPicture.asset(
              point.type.svgAsset,
              colorFilter: ColorFilter.mode(color, BlendMode.srcIn),
              fit: BoxFit.contain,
            ),
          ),
        ),
      );
    }

    final labelHeight = 22.0;
    final spacingHeight = 3.0;
    final bottomHeight = labelHeight + spacingHeight;

    return GestureDetector(
      onTap: onTap,
      child: SizedBox(
        width: 130,
        height: 95,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            SizedBox(height: bottomHeight),
            Container(
              width: 40,
              height: 40,
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.25),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
                border: Border.all(
                  color: color,
                  width: 2.5,
                ),
              ),
              child: SvgPicture.asset(
                point.type.svgAsset,
                colorFilter: ColorFilter.mode(color, BlendMode.srcIn),
                fit: BoxFit.contain,
              ),
            ),
            SizedBox(height: spacingHeight),
            SizedBox(
              height: labelHeight,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(8),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.12),
                      blurRadius: 4,
                    ),
                  ],
                ),
                child: Center(
                  child: Text(
                    point.name,
                    style: const TextStyle(
                      fontSize: 9.5,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF1F2937),
                    ),
                    textAlign: TextAlign.center,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Marker toMarker() {
    return Marker(
      point: LatLng(point.latitude, point.longitude),
      width: isSelected ? 130 : 28,
      height: isSelected ? 95 : 28,
      child: this,
    );
  }
}
