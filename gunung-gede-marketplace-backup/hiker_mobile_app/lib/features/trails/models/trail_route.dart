import 'package:latlong2/latlong.dart';

class TrailRoute {
  final List<LatLng> points;
  final String colorHex;
  final double strokeWidth;

  const TrailRoute({
    required this.points,
    this.colorHex = '#16A34A',
    this.strokeWidth = 4.0,
  });

  factory TrailRoute.fromJson(Map<String, dynamic> json) {
    final rawPoints = json['points'] as List<dynamic>? ?? [];
    final points = rawPoints.map((p) {
      if (p is List && p.length >= 2) {
        return LatLng(
          (p[0] as num).toDouble(),
          (p[1] as num).toDouble(),
        );
      }
      if (p is Map<String, dynamic>) {
        return LatLng(
          (p['lat'] as num).toDouble(),
          (p['lng'] as num).toDouble(),
        );
      }
      return null;
    }).whereType<LatLng>().toList();

    return TrailRoute(
      points: points,
      colorHex: json['color']?.toString() ?? '#16A34A',
      strokeWidth: (json['stroke_width'] as num?)?.toDouble() ?? 4.0,
    );
  }

  double get totalDistanceKm {
    double dist = 0;
    for (int i = 0; i < points.length - 1; i++) {
      dist += const Distance().distance(points[i], points[i + 1]);
    }
    return dist / 1000;
  }
}
