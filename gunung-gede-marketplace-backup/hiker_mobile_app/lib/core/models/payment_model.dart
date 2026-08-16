import '../utils/formatters.dart';

class PaymentModel {
  final int? id;
  final String uuid;
  final String? paymentCode;
  final String? paymentMethod;
  final String? paymentGateway;
  final String? transactionId;
  final double amount;
  final String status;
  final Map<String, dynamic>? paymentDetails;
  final String? proofOfTransfer;
  final String? paidAt;
  final String? expiredAt;
  final Map<String, dynamic>? booking;

  PaymentModel({
    this.id,
    required this.uuid,
    this.paymentCode,
    this.paymentMethod,
    this.paymentGateway,
    this.transactionId,
    required this.amount,
    required this.status,
    this.paymentDetails,
    this.proofOfTransfer,
    this.paidAt,
    this.expiredAt,
    this.booking,
  });

  factory PaymentModel.fromJson(Map<String, dynamic> json) {
    return PaymentModel(
      id: SafeParser.parseInt(json['id']),
      uuid: json['uuid'] ?? '',
      paymentCode: json['payment_code'] as String?,
      paymentMethod: json['payment_method'] as String?,
      paymentGateway: json['payment_gateway'] as String?,
      transactionId: json['transaction_id'] as String?,
      amount: SafeParser.parseDouble(json['amount']),
      status: json['status'] ?? 'pending',
      paymentDetails: json['payment_details'] as Map<String, dynamic>?,
      proofOfTransfer: json['proof_of_transfer'] as String?,
      paidAt: json['paid_at'] as String?,
      expiredAt: json['expired_at'] as String?,
      booking: json['booking'] as Map<String, dynamic>?,
    );
  }

  bool get isPaid => status == 'confirmed' || status == 'settlement';
  bool get isExpired => status == 'expired';
  bool get isPending => status == 'pending';
}
