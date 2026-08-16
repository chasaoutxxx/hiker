import '../utils/formatters.dart';

class TrailModel {
  final int? id;
  final String? uuid;
  final String name;
  final String slug;
  final String? code;
  final String? description;
  final String? coverImage;
  final double? distanceKm;
  final int? estimatedHours;
  final String? difficulty;
  final int? elevationM;
  final int? temperatureMin;
  final int? temperatureMax;
  final String? routeDescription;
  final String? highlights;
  final String? precautions;
  final List<String>? galleryImages;
  final double? latitude;
  final double? longitude;
  final String? googleMapsUrl;
  final String? startingPoint;
  final String? endingPoint;
  final bool isActive;
  final List<dynamic>? basecamps;
  final List<dynamic>? packages;
  final String? routeCoordinates; // GeoJSON-like string or JSON array

  TrailModel({
    this.id,
    this.uuid,
    required this.name,
    required this.slug,
    this.code,
    this.description,
    this.coverImage,
    this.distanceKm,
    this.estimatedHours,
    this.difficulty,
    this.elevationM,
    this.temperatureMin,
    this.temperatureMax,
    this.routeDescription,
    this.highlights,
    this.precautions,
    this.galleryImages,
    this.latitude,
    this.longitude,
    this.googleMapsUrl,
    this.startingPoint,
    this.endingPoint,
    this.isActive = true,
    this.basecamps,
    this.packages,
    this.routeCoordinates,
  });

  factory TrailModel.fromJson(Map<String, dynamic> json) {
    return TrailModel(
      id: SafeParser.parseInt(json['id']),
      uuid: json['uuid']?.toString(),
      name: SafeParser.parseString(json['name'], ''),
      slug: SafeParser.parseString(json['slug'], ''),
      code: json['code']?.toString(),
      description: json['description']?.toString(),
      coverImage: json['cover_image']?.toString(),
      distanceKm: SafeParser.parseDouble(json['distance_km']),
      estimatedHours: SafeParser.parseInt(json['estimated_hours']),
      difficulty: json['difficulty']?.toString(),
      elevationM: SafeParser.parseInt(json['elevation_m']),
      temperatureMin: SafeParser.parseInt(json['temperature_min']),
      temperatureMax: SafeParser.parseInt(json['temperature_max']),
      routeDescription: json['route_description']?.toString(),
      highlights: json['highlights']?.toString(),
      precautions: json['precautions']?.toString(),
      galleryImages: (json['gallery_images'] is List)
          ? (json['gallery_images'] as List).map((e) => e.toString()).toList()
          : null,
      latitude: SafeParser.parseDouble(json['latitude']),
      longitude: SafeParser.parseDouble(json['longitude']),
      googleMapsUrl: json['google_maps_url']?.toString(),
      startingPoint: json['starting_point']?.toString(),
      endingPoint: json['ending_point']?.toString(),
      isActive:
          json['is_active'] == true ||
          json['is_active'] == 1 ||
          json['is_active'] == '1',
      basecamps: json['basecamps'] is List ? (json['basecamps'] as List) : null,
      packages: json['packages'] is List ? (json['packages'] as List) : null,
      routeCoordinates:
          json['route_coordinates']?.toString() ??
          json['route_points']?.toString(),
    );
  }

  String get difficultyLabel {
    switch (difficulty) {
      case 'easy':
        return 'Mudah';
      case 'medium':
        return 'Sedang';
      case 'hard':
        return 'Sulit';
      case 'extreme':
        return 'Ekstrem';
      default:
        return difficulty ?? '-';
    }
  }

  String get temperatureLabel {
    if (temperatureMin != null && temperatureMax != null) {
      return '$temperatureMin°C - $temperatureMax°C';
    }
    return '-';
  }
}
