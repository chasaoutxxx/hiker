class TrailDetail {
  final String name;
  final String slug;
  final double? totalDistanceKm;
  final int? estimatedHours;
  final String? difficulty;
  final int? elevationM;
  final int? elevationAscent;
  final int? elevationDescent;
  final int? temperatureMin;
  final int? temperatureMax;
  final String? mountainStatus;
  final String? weatherDescription;
  final String? description;
  final String? coverImage;

  const TrailDetail({
    required this.name,
    required this.slug,
    this.totalDistanceKm,
    this.estimatedHours,
    this.difficulty,
    this.elevationM,
    this.elevationAscent,
    this.elevationDescent,
    this.temperatureMin,
    this.temperatureMax,
    this.mountainStatus,
    this.weatherDescription,
    this.description,
    this.coverImage,
  });

  factory TrailDetail.fromJson(Map<String, dynamic> json) {
    return TrailDetail(
      name: json['name'] ?? '',
      slug: json['slug'] ?? '',
      totalDistanceKm: json['distance_km'] != null
          ? double.tryParse(json['distance_km'].toString())
          : null,
      estimatedHours: json['estimated_hours'] != null
          ? int.tryParse(json['estimated_hours'].toString())
          : null,
      difficulty: json['difficulty']?.toString(),
      elevationM: json['elevation_m'] != null
          ? int.tryParse(json['elevation_m'].toString())
          : null,
      elevationAscent: json['elevation_ascent'] != null
          ? int.tryParse(json['elevation_ascent'].toString())
          : null,
      elevationDescent: json['elevation_descent'] != null
          ? int.tryParse(json['elevation_descent'].toString())
          : null,
      temperatureMin: json['temperature_min'] != null
          ? int.tryParse(json['temperature_min'].toString())
          : null,
      temperatureMax: json['temperature_max'] != null
          ? int.tryParse(json['temperature_max'].toString())
          : null,
      mountainStatus: json['mountain_status']?.toString(),
      weatherDescription: json['weather_description']?.toString(),
      description: json['description']?.toString(),
      coverImage: json['cover_image']?.toString(),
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
}
