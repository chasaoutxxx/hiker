class PackageModel {
  final int? id;
  final String? uuid;
  final String name;
  final String? slug;
  final String? code;
  final String? description;
  final String? type;
  final double price;
  final double? originalPrice;
  final double? discountPrice;
  final int minParticipants;
  final int maxParticipants;
  final int durationDays;
  final int? durationNights;
  final List<String>? includes;
  final List<String>? excludes;
  final List<dynamic>? itinerary;
  final String? coverImage;
  final bool isActive;
  final bool isFeatured;
  final String? basecampName;

  PackageModel({
    this.id,
    this.uuid,
    required this.name,
    this.slug,
    this.code,
    this.description,
    this.type,
    this.price = 0,
    this.originalPrice,
    this.discountPrice,
    this.minParticipants = 1,
    this.maxParticipants = 10,
    this.durationDays = 1,
    this.durationNights,
    this.includes,
    this.excludes,
    this.itinerary,
    this.coverImage,
    this.isActive = true,
    this.isFeatured = false,
    this.basecampName,
  });

  factory PackageModel.fromJson(Map<String, dynamic> json) {
    return PackageModel(
      id: json['id'] as int?,
      uuid: json['uuid'] as String?,
      name: json['name'] ?? '',
      slug: json['slug'] as String?,
      code: json['code'] as String?,
      description: json['description'] as String?,
      type: json['type'] as String?,
      price: json['price'] != null ? (double.tryParse(json['price'].toString()) ?? 0) : 0,
      originalPrice: json['original_price'] != null ? double.tryParse(json['original_price'].toString()) : null,
      discountPrice: json['discount_price'] != null ? double.tryParse(json['discount_price'].toString()) : null,
      minParticipants: json['min_participants'] != null ? (int.tryParse(json['min_participants'].toString()) ?? 1) : 1,
      maxParticipants: json['max_participants'] != null ? (int.tryParse(json['max_participants'].toString()) ?? 10) : 10,
      durationDays: json['duration_days'] != null ? (int.tryParse(json['duration_days'].toString()) ?? 1) : 1,
      durationNights: json['duration_nights'] != null ? int.tryParse(json['duration_nights'].toString()) : null,
      includes: (json['includes'] as List?)?.cast<String>(),
      excludes: (json['excludes'] as List?)?.cast<String>(),
      itinerary: json['itinerary'] as List?,
      coverImage: json['cover_image'] as String?,
      isActive: json['is_active'] ?? true,
      isFeatured: json['is_featured'] ?? false,
      basecampName: json['basecamp'] is Map ? json['basecamp']['name'] : null,
    );
  }

  double get finalPrice => discountPrice ?? price;
  bool get hasDiscount => discountPrice != null && discountPrice! < price;
  double get discountPercentage =>
      hasDiscount ? ((price - discountPrice!) / price * 100).roundToDouble() : 0;

  String get typeLabel {
    switch ((type ?? 'reguler').toLowerCase()) {
      case 'reguler':
        return '🎟️ Paket Reguler';
      case 'hemat':
        return '🎒 Paket Hemat (+ Porter)';
      case 'lengkap':
        return '⛺ Paket Lengkap (+ Alat Camp)';
      case 'vip':
        return '👑 Paket VIP All-Inclusive';
      default:
        return '📦 ${type ?? 'Paket Pendakian'}';
    }
  }
}
