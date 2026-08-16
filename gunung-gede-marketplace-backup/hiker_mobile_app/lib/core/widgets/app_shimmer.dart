import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';

class AppShimmer extends StatelessWidget {
  final double width;
  final double height;
  final BorderRadius? borderRadius;
  final ShapeBorder shapeBorder;

  const AppShimmer.rectangular({
    super.key,
    this.width = double.infinity,
    required this.height,
    this.borderRadius,
  }) : shapeBorder = const RoundedRectangleBorder();

  const AppShimmer.circular({
    super.key,
    required this.width,
    required this.height,
    this.borderRadius,
  }) : shapeBorder = const CircleBorder();

  @override
  Widget build(BuildContext context) {
    return Shimmer.fromColors(
      baseColor: Colors.grey.shade200,
      highlightColor: Colors.white,
      period: const Duration(milliseconds: 1500),
      child: Container(
        width: width,
        height: height,
        decoration: ShapeDecoration(
          color: Colors.grey[400]!,
          shape: borderRadius != null
            ? RoundedRectangleBorder(borderRadius: borderRadius!)
            : shapeBorder,
        ),
      ),
    );
  }
}

class ShimmerCard extends StatelessWidget {
  final double height;
  const ShimmerCard({super.key, this.height = 100});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const AppShimmer.rectangular(height: 60, width: 60, borderRadius: BorderRadius.all(Radius.circular(8))),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const AppShimmer.rectangular(height: 14, width: 120),
                const SizedBox(height: 8),
                const AppShimmer.rectangular(height: 12),
                const SizedBox(height: 4),
                const AppShimmer.rectangular(height: 12, width: 200),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
