import 'dart:convert';

class TrackPoint {
  final double latitude;
  final double longitude;
  final double? altitude;
  final double? accuracy;
  final DateTime timestamp;

  TrackPoint({
    required this.latitude,
    required this.longitude,
    this.altitude,
    this.accuracy,
    required this.timestamp,
  });

  Map<String, dynamic> toJson() => {
    'lat': latitude,
    'lng': longitude,
    'alt': altitude,
    'acc': accuracy,
    'ts': timestamp.toIso8601String(),
  };

  factory TrackPoint.fromJson(Map<String, dynamic> json) => TrackPoint(
    latitude: (json['lat'] as num).toDouble(),
    longitude: (json['lng'] as num).toDouble(),
    altitude: json['alt'] != null ? (json['alt'] as num).toDouble() : null,
    accuracy: json['acc'] != null ? (json['acc'] as num).toDouble() : null,
    timestamp: DateTime.parse(json['ts'] as String),
  );
}

class TripRecord {
  final int? id;
  final String trailName;
  final DateTime startTime;
  final DateTime? endTime;
  final double totalDistanceKm;
  final double elevationGain;
  final double elevationLoss;
  final double avgSpeedKmh;
  final double maxSpeedKmh;
  final List<TrackPoint> path;

  TripRecord({
    this.id,
    this.trailName = 'Pendakian Gunung Gede',
    required this.startTime,
    this.endTime,
    this.totalDistanceKm = 0,
    this.elevationGain = 0,
    this.elevationLoss = 0,
    this.avgSpeedKmh = 0,
    this.maxSpeedKmh = 0,
    this.path = const [],
  });

  Duration get duration {
    if (endTime == null) return Duration.zero;
    return endTime!.difference(startTime);
  }

  String get formattedDuration {
    final d = duration;
    final h = d.inHours;
    final m = d.inMinutes.remainder(60);
    final s = d.inSeconds.remainder(60);
    if (h > 0) return '${h}j ${m}m';
    if (m > 0) return '${m}m ${s}s';
    return '${s}s';
  }

  Map<String, dynamic> toMap() => {
    'trail_name': trailName,
    'start_time': startTime.toIso8601String(),
    'end_time': endTime?.toIso8601String(),
    'total_distance_km': totalDistanceKm,
    'elevation_gain': elevationGain,
    'elevation_loss': elevationLoss,
    'avg_speed_kmh': avgSpeedKmh,
    'max_speed_kmh': maxSpeedKmh,
    'path_json': jsonEncode(path.map((p) => p.toJson()).toList()),
  };

  factory TripRecord.fromMap(Map<String, dynamic> map) {
    final pathStr = map['path_json'] as String?;
    final List<TrackPoint> path = pathStr != null
        ? (jsonDecode(pathStr) as List)
            .map((e) => TrackPoint.fromJson(e as Map<String, dynamic>))
            .toList()
        : [];

    return TripRecord(
      id: map['id'] as int?,
      trailName: map['trail_name'] as String? ?? 'Pendakian Gunung Gede',
      startTime: DateTime.parse(map['start_time'] as String),
      endTime: map['end_time'] != null
          ? DateTime.parse(map['end_time'] as String)
          : null,
      totalDistanceKm: (map['total_distance_km'] as num?)?.toDouble() ?? 0,
      elevationGain: (map['elevation_gain'] as num?)?.toDouble() ?? 0,
      elevationLoss: (map['elevation_loss'] as num?)?.toDouble() ?? 0,
      avgSpeedKmh: (map['avg_speed_kmh'] as num?)?.toDouble() ?? 0,
      maxSpeedKmh: (map['max_speed_kmh'] as num?)?.toDouble() ?? 0,
      path: path,
    );
  }
}
