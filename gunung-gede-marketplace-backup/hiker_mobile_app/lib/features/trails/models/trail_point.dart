enum TrailPointType {
  basecamp,
  pos1,
  pos2,
  pos3,
  pos4,
  pos5,
  spring,
  telaga,
  rawa,
  airPanas,
  shelter,
  campingGround,
  viewPoint,
  summit;

  String get label {
    switch (this) {
      case TrailPointType.basecamp:
        return 'Basecamp';
      case TrailPointType.pos1:
        return 'Pos 1';
      case TrailPointType.pos2:
        return 'Pos 2';
      case TrailPointType.pos3:
        return 'Pos 3';
      case TrailPointType.pos4:
        return 'Pos 4';
      case TrailPointType.pos5:
        return 'Pos 5';
      case TrailPointType.spring:
        return 'Mata Air';
      case TrailPointType.telaga:
        return 'Telaga';
      case TrailPointType.rawa:
        return 'Rawa';
      case TrailPointType.airPanas:
        return 'Air Panas';
      case TrailPointType.shelter:
        return 'Shelter';
      case TrailPointType.campingGround:
        return 'Camping Ground';
      case TrailPointType.viewPoint:
        return 'View Point';
      case TrailPointType.summit:
        return 'Puncak';
    }
  }

  String get svgAsset {
    switch (this) {
      case TrailPointType.basecamp:
        return 'assets/icons/camp/camp_site.svg';
      case TrailPointType.pos1:
      case TrailPointType.pos2:
      case TrailPointType.pos3:
      case TrailPointType.pos4:
      case TrailPointType.pos5:
        return 'assets/icons/tracking/checkpoint.svg';
      case TrailPointType.spring:
        return 'assets/icons/hiking/water.svg';
      case TrailPointType.telaga:
        return 'assets/icons/hiking/lake.svg';
      case TrailPointType.rawa:
        return 'assets/icons/hiking/river.svg';
      case TrailPointType.airPanas:
        return 'assets/icons/hiking/campfire.svg';
      case TrailPointType.shelter:
        return 'assets/icons/camp/rest_area.svg';
      case TrailPointType.campingGround:
        return 'assets/icons/hiking/tent.svg';
      case TrailPointType.viewPoint:
        return 'assets/icons/hiking/mountain.svg';
      case TrailPointType.summit:
        return 'assets/icons/hiking/summit.svg';
    }
  }

  String get iconColorHex {
    switch (this) {
      case TrailPointType.basecamp:
        return '#012D1D'; // Dark Green
      case TrailPointType.pos1:
      case TrailPointType.pos2:
      case TrailPointType.pos3:
      case TrailPointType.pos4:
      case TrailPointType.pos5:
        return '#D97706'; // Amber Checkpoints
      case TrailPointType.spring:
        return '#0EA5E9'; // Sky Blue Spring
      case TrailPointType.telaga:
        return '#0284C7'; // Blue Lake
      case TrailPointType.rawa:
        return '#0F766E'; // Teal River/Swamp
      case TrailPointType.airPanas:
        return '#EA580C'; // Orange-Red Hot Spring
      case TrailPointType.shelter:
        return '#475569'; // Slate Grey Shelter
      case TrailPointType.campingGround:
        return '#16A34A'; // Green Camping Ground
      case TrailPointType.viewPoint:
        return '#7C3AED'; // Purple View Point
      case TrailPointType.summit:
        return '#DC2626'; // Red Summit
    }
  }
}

class TrailPoint {
  final String id;
  final String name;
  final TrailPointType type;
  final double latitude;
  final double longitude;
  final double? elevation;
  final double? distanceFromBasecamp;
  final String? estimatedTime;
  final String? photoUrl;
  final String? description;

  const TrailPoint({
    required this.id,
    required this.name,
    required this.type,
    required this.latitude,
    required this.longitude,
    this.elevation,
    this.distanceFromBasecamp,
    this.estimatedTime,
    this.photoUrl,
    this.description,
  });

  factory TrailPoint.fromJson(Map<String, dynamic> json) {
    return TrailPoint(
      id: json['id']?.toString() ?? '',
      name: json['name'] ?? '',
      type: _parseType(json['type']?.toString() ?? ''),
      latitude: (json['latitude'] ?? 0).toDouble(),
      longitude: (json['longitude'] ?? 0).toDouble(),
      elevation: json['elevation'] != null
          ? double.tryParse(json['elevation'].toString())
          : null,
      distanceFromBasecamp: json['distance_from_basecamp'] != null
          ? double.tryParse(json['distance_from_basecamp'].toString())
          : null,
      estimatedTime: json['estimated_time']?.toString(),
      photoUrl: json['photo_url']?.toString(),
      description: json['description']?.toString(),
    );
  }

  static TrailPointType _parseType(String raw) {
    switch (raw) {
      case 'basecamp':
        return TrailPointType.basecamp;
      case 'pos1':
      case 'pos_1':
        return TrailPointType.pos1;
      case 'pos2':
      case 'pos_2':
        return TrailPointType.pos2;
      case 'pos3':
      case 'pos_3':
        return TrailPointType.pos3;
      case 'pos4':
      case 'pos_4':
        return TrailPointType.pos4;
      case 'pos5':
      case 'pos_5':
        return TrailPointType.pos5;
      case 'spring':
      case 'mata_air':
        return TrailPointType.spring;
      case 'telaga':
        return TrailPointType.telaga;
      case 'rawa':
        return TrailPointType.rawa;
      case 'air_panas':
      case 'airPanas':
        return TrailPointType.airPanas;
      case 'shelter':
        return TrailPointType.shelter;
      case 'camping_ground':
        return TrailPointType.campingGround;
      case 'view_point':
        return TrailPointType.viewPoint;
      case 'summit':
      case 'puncak':
        return TrailPointType.summit;
      default:
        return TrailPointType.viewPoint;
    }
  }
}
