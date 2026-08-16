class BookingMemberModel {
  final int? id;
  final int? bookingId;
  final String name;
  final String? nik;
  final String? phone;
  final String? gender;
  final String? ktpPath;
  final String? healthCertificatePath;
  final String? address;
  final String? emergencyContactName;
  final String? emergencyContactPhone;
  final String? emergencyContactRelation;
  final bool isLeader;
  final Map<String, dynamic>? ticket;

  BookingMemberModel({
    this.id,
    this.bookingId,
    required this.name,
    this.nik,
    this.phone,
    this.gender,
    this.ktpPath,
    this.healthCertificatePath,
    this.address,
    this.emergencyContactName,
    this.emergencyContactPhone,
    this.emergencyContactRelation,
    this.isLeader = false,
    this.ticket,
  });

  factory BookingMemberModel.fromJson(Map<String, dynamic> json) {
    return BookingMemberModel(
      id: json['id'] as int?,
      bookingId: json['booking_id'] as int?,
      name: json['name'] ?? '',
      nik: json['nik'] as String?,
      phone: json['phone'] as String?,
      gender: json['gender'] as String?,
      ktpPath: json['ktp_path'] as String?,
      healthCertificatePath: json['health_certificate_path'] as String?,
      address: json['address'] as String?,
      emergencyContactName: json['emergency_contact_name'] as String?,
      emergencyContactPhone: json['emergency_contact_phone'] as String?,
      emergencyContactRelation: json['emergency_contact_relation'] as String?,
      isLeader: json['is_leader'] ?? false,
      ticket: json['ticket'] as Map<String, dynamic>?,
    );
  }
}
