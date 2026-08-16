class UserModel {
  final int? id;
  final String? uuid;
  final String name;
  final String email;
  final String? phone;
  final String? nik;
  final String? address;
  final String? dateOfBirth;
  final String? gender;
  final String? avatar;
  final String? ktpPath;
  final String? healthCertificatePath;
  final String? emergencyContactName;
  final String? emergencyContactPhone;
  final String? emergencyContactRelation;
  final bool isActive;
  final String? roleName;
  final String? instagram;
  final String? bankName;
  final String? bankAccount;
  final String? bankHolder;
  final bool notifInApp;
  final bool notifEmail;
  final bool notifWhatsapp;

  UserModel({
    this.id,
    this.uuid,
    required this.name,
    required this.email,
    this.phone,
    this.nik,
    this.address,
    this.dateOfBirth,
    this.gender,
    this.avatar,
    this.ktpPath,
    this.healthCertificatePath,
    this.emergencyContactName,
    this.emergencyContactPhone,
    this.emergencyContactRelation,
    this.isActive = true,
    this.roleName,
    this.instagram,
    this.bankName,
    this.bankAccount,
    this.bankHolder,
    this.notifInApp = true,
    this.notifEmail = false,
    this.notifWhatsapp = false,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] as int?,
      uuid: json['uuid'] as String?,
      name: json['name'] ?? '',
      email: json['email'] ?? '',
      phone: json['phone'] as String?,
      nik: json['nik'] as String?,
      address: json['address'] as String?,
      dateOfBirth: json['date_of_birth'] as String?,
      gender: json['gender'] as String?,
      avatar: json['avatar'] as String?,
      ktpPath: json['ktp_path'] as String?,
      healthCertificatePath: json['health_certificate_path'] as String?,
      emergencyContactName: json['emergency_contact_name'] as String?,
      emergencyContactPhone: json['emergency_contact_phone'] as String?,
      emergencyContactRelation: json['emergency_contact_relation'] as String?,
      isActive: json['is_active'] ?? true,
      roleName: json['role'] is Map ? json['role']['name'] : json['role_name'],
      instagram: json['instagram'] as String?,
      bankName: json['bank_name'] as String?,
      bankAccount: json['bank_account'] as String?,
      bankHolder: json['bank_holder'] as String?,
      notifInApp: json['notif_in_app'] ?? true,
      notifEmail: json['notif_email'] ?? false,
      notifWhatsapp: json['notif_whatsapp'] ?? false,
    );
  }

  Map<String, dynamic> toJson() => {
        if (name.isNotEmpty) 'name': name,
        if (phone != null) 'phone': phone,
        if (instagram != null) 'instagram': instagram,
        if (bankName != null) 'bank_name': bankName,
        if (bankAccount != null) 'bank_account': bankAccount,
        if (bankHolder != null) 'bank_holder': bankHolder,
      };
}
