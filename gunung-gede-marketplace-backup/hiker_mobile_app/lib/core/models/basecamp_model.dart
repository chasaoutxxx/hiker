class BasecampModel {
  final int? id;
  final String? uuid;
  final String name;
  final String slug;
  final String? code;
  final String? description;
  final String? logo;
  final String? coverImage;
  final String? bannerImage;
  final String? address;
  final String? phone;
  final String? whatsapp;
  final String? email;
  final String? website;
  final dynamic operatingHours; // Map<String, dynamic> or List or null
  final String? checkInInstructions;
  final String? rules;
  final double? ratingAverage;
  final int? ratingCount;
  final int? totalBookings;
  final String? bankName;
  final String? accountNumber;
  final String? accountHolder;
  final Map<String, dynamic>? trail;
  final List<dynamic>? packages;
  final List<dynamic>? facilities;
  final List<dynamic>? photos;
  final List<dynamic>? rentalItems;
  final List<dynamic>? reviews;
  final bool isActive;
  final String? status;
  final double? latitude;
  final double? longitude;
  final String? googleMapsUrl;

  String? get trailName => trail?['name']?.toString();
  String? get trailSlug => trail?['slug']?.toString();
  int? get trailId => trail != null ? (trail!['id'] is int ? trail!['id'] as int : int.tryParse(trail!['id'].toString())) : null;

  BasecampModel({
    this.isActive = true,
    this.status,
    this.id,
    this.uuid,
    required this.name,
    required this.slug,
    this.code,
    this.description,
    this.logo,
    this.coverImage,
    this.bannerImage,
    this.address,
    this.phone,
    this.whatsapp,
    this.email,
    this.website,
    this.operatingHours,
    this.checkInInstructions,
    this.rules,
    this.ratingAverage,
    this.ratingCount,
    this.totalBookings,
    this.bankName,
    this.accountNumber,
    this.accountHolder,
    this.trail,
    this.packages,
    this.facilities,
    this.photos,
    this.rentalItems,
    this.reviews,
    this.latitude,
    this.longitude,
    this.googleMapsUrl,
  });

  factory BasecampModel.fromJson(Map<String, dynamic> json) {
    return BasecampModel(
      id: json['id'] as int?,
      uuid: json['uuid'] as String?,
      name: json['name'] ?? '',
      slug: json['slug'] ?? '',
      code: json['code'] as String?,
      description: json['description'] as String?,
      logo: json['logo'] as String?,
      coverImage: json['cover_image'] as String?,
      bannerImage: json['banner_image'] as String?,
      address: json['address'] as String?,
      phone: json['phone'] as String?,
      whatsapp: json['whatsapp'] as String?,
      email: json['email'] as String?,
      website: json['website'] as String?,
      operatingHours: json['operating_hours'],
      checkInInstructions: json['check_in_instructions'] as String?,
      rules: json['rules'] as String?,
      ratingAverage: json['rating_average'] != null
          ? double.tryParse(json['rating_average'].toString())
          : null,
      ratingCount: json['rating_count'] != null
          ? int.tryParse(json['rating_count'].toString())
          : null,
      totalBookings: json['total_bookings'] != null
          ? int.tryParse(json['total_bookings'].toString())
          : null,
      bankName: json['bank_name'] as String?,
      accountNumber: json['account_number'] as String?,
      accountHolder: json['account_holder'] as String?,
      trail: json['trail'] as Map<String, dynamic>?,
      packages: json['packages'] as List?,
      facilities: json['facilities'] as List?,
      photos: json['photos'] as List?,
      rentalItems:
          json['rental_items'] as List? ?? json['rentalItems'] as List?,
      reviews: json['reviews'] as List?,
      isActive: json['is_active'] == true ||
          json['is_active'] == 1 ||
          json['is_active'] == '1',
      status: json['status']?.toString(),
      latitude: json['latitude'] != null
          ? double.tryParse(json['latitude'].toString())
          : null,
      longitude: json['longitude'] != null
          ? double.tryParse(json['longitude'].toString())
          : null,
      googleMapsUrl: json['google_maps_url'] as String?,
    );
  }
}
