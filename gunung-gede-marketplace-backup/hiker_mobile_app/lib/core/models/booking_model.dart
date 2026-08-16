class BookingModel {
  final int? id;
  final String uuid;
  final String bookingCode;
  final String status;
  final String? checkInDate;
  final double subtotal;
  final double totalAmount;
  final double? unitCost;
  final double? discount;
  final double? tax;
  final double? ppnAmount;
  final String? notes;
  final String? rescheduleStatus;
  final double? refundAmount;
  final String? refundedAt;
  final bool refundRequestAllowed;
  final String? refundRequestStatus;
  final String? cancelledAt;
  final String? cancelledBy;
  final String? cancellationReason;
  final String? confirmedAt;
  final String? createdAt;
  final Map<String, dynamic>? basecamp;
  final Map<String, dynamic>? package;
  final List<dynamic>? members;
  final List<dynamic>? payments;
  final List<dynamic>? tickets;
  final List<dynamic>? rentals;
  final Map<String, dynamic>? review;
  final bool canPickBasecamp;

  BookingModel({
    this.id,
    required this.uuid,
    required this.bookingCode,
    this.status = 'pending',
    this.checkInDate,
    this.subtotal = 0,
    this.totalAmount = 0,
    this.unitCost,
    this.discount,
    this.tax,
    this.ppnAmount,
    this.notes,
    this.rescheduleStatus,
    this.refundAmount,
    this.refundedAt,
    this.refundRequestAllowed = false,
    this.refundRequestStatus,
    this.cancelledAt,
    this.cancelledBy,
    this.cancellationReason,
    this.confirmedAt,
    this.createdAt,
    this.basecamp,
    this.package,
    this.members,
    this.payments,
    this.tickets,
    this.rentals,
    this.review,
    this.canPickBasecamp = false,
  });

  bool get hasReview => review != null;

  static double _toDouble(dynamic val) {
    if (val == null) return 0.0;
    if (val is num) return val.toDouble();
    if (val is String) return double.tryParse(val) ?? 0.0;
    return 0.0;
  }

  static double? _toNullableDouble(dynamic val) {
    if (val == null) return null;
    if (val is num) return val.toDouble();
    if (val is String) return double.tryParse(val);
    return null;
  }

  factory BookingModel.fromJson(Map<String, dynamic> json) {
    return BookingModel(
      id: (json['id'] is num)
          ? (json['id'] as num).toInt()
          : int.tryParse(json['id']?.toString() ?? ''),
      uuid: json['uuid']?.toString() ?? '',
      bookingCode: json['booking_code']?.toString() ?? '',
      status: json['status']?.toString() ?? 'pending',
      checkInDate: json['check_in_date']?.toString(),
      subtotal: _toDouble(json['subtotal']),
      totalAmount: _toDouble(json['total_amount']),
      unitCost: _toDouble(json['package_price'] ?? json['unit_cost']),
      discount: _toDouble(json['discount']),
      tax: _toDouble(json['tax']),
      ppnAmount: _toDouble(json['ppn_amount']),
      notes: json['notes']?.toString(),
      rescheduleStatus: json['reschedule_status']?.toString(),
      refundAmount: _toNullableDouble(json['refund_amount']),
      refundedAt: json['refunded_at']?.toString(),
      refundRequestAllowed: json['refund_request_allowed'] == true || json['refund_request_allowed'] == '1',
      refundRequestStatus: json['refund_request_status']?.toString(),
      cancelledAt: json['cancelled_at']?.toString(),
      cancelledBy: json['cancelled_by']?.toString(),
      cancellationReason: json['cancellation_reason']?.toString(),
      confirmedAt: json['confirmed_at']?.toString(),
      createdAt: json['created_at']?.toString(),
      basecamp: json['basecamp'] is Map
          ? (json['basecamp'] as Map<String, dynamic>)
          : null,
      package: json['package'] is Map
          ? (json['package'] as Map<String, dynamic>)
          : null,
      members: json['members'] is List ? (json['members'] as List) : null,
      payments: json['payments'] is List ? (json['payments'] as List) : null,
      tickets: json['tickets'] is List ? (json['tickets'] as List) : null,
      rentals: json['rentals'] is List ? (json['rentals'] as List) : null,
      review: json['review'] is Map ? (json['review'] as Map<String, dynamic>) : null,
      canPickBasecamp: json['can_pick_basecamp'] == true,
    );
  }

  String get statusLabel {
    switch (status) {
      case 'pending':
        return 'Pending';
      case 'menunggu_konfirmasi':
        return 'Menunggu Konfirmasi';
      case 'confirmed':
        return 'Terkonfirmasi';
      case 'lunas':
        return 'Lunas';
      case 'checked_in':
        return 'Check-in';
      case 'completed':
        return 'Selesai';
      case 'ditolak':
        return 'Ditolak';
      case 'cancelled':
        return 'Dibatalkan';
      default:
        return status;
    }
  }

  int get totalParticipants {
    if (members == null) return 0;
    return members!.length;
  }

  String get refundRequestStatusLabel {
    switch (refundRequestStatus) {
      case 'pending':
        return 'Menunggu Proses';
      case 'approved':
        return 'Disetujui';
      case 'rejected':
        return 'Ditolak';
      default:
        return '';
    }
  }
}
