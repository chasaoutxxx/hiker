import '../utils/formatters.dart';

class TicketModel {
  final int? id;
  final String uuid;
  final String ticketCode;
  final String status;
  final String? checkedInAt;
  final String? checkedInBy;
  final Map<String, dynamic>? booking;
  final Map<String, dynamic>? member;

  TicketModel({
    this.id,
    required this.uuid,
    required this.ticketCode,
    this.status = 'active',
    this.checkedInAt,
    this.checkedInBy,
    this.booking,
    this.member,
  });

  factory TicketModel.fromJson(Map<String, dynamic> json) {
    return TicketModel(
      id: SafeParser.parseInt(json['id']),
      uuid: json['uuid']?.toString() ?? '',
      ticketCode: json['ticket_code']?.toString() ?? json['booking_code']?.toString() ?? '',
      status: json['status']?.toString() ?? 'active',
      checkedInAt: json['checked_in_at']?.toString(),
      checkedInBy: json['checked_in_by']?.toString(),
      booking: json['booking'] is Map ? (json['booking'] as Map<String, dynamic>) : json,
      member: json['member'] is Map ? (json['member'] as Map<String, dynamic>) : (json['members'] is List && (json['members'] as List).isNotEmpty ? (json['members'] as List)[0] : null),
    );
  }

  bool get isCheckedIn => status == 'checked_in';
  bool get isActive => status == 'active';
  bool get isUsed => status == 'used';
}
