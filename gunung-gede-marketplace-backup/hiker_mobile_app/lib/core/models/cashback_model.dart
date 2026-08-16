import '../utils/formatters.dart';

class CashbackHistoryItem {
  final int id;
  final int amount;
  final String type; // 'earn' or 'use'
  final String description;
  final String createdAt;

  CashbackHistoryItem({
    required this.id,
    required this.amount,
    required this.type,
    required this.description,
    required this.createdAt,
  });

  factory CashbackHistoryItem.fromJson(Map<String, dynamic> json) {
    return CashbackHistoryItem(
      id: json['id'] is int ? json['id'] : int.tryParse(json['id'].toString()) ?? 0,
      amount: json['amount'] is int ? json['amount'] : int.tryParse(json['amount'].toString()) ?? 0,
      type: json['type']?.toString() ?? 'earn',
      description: json['description']?.toString() ?? '',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

class CashbackWithdrawalItem {
  final int id;
  final int amount;
  final String bankName;
  final String accountNumber;
  final String accountName;
  final String status; // 'pending', 'approved', 'rejected'
  final String? rejectionReason;
  final String? proofOfTransfer;
  final String createdAt;

  CashbackWithdrawalItem({
    required this.id,
    required this.amount,
    required this.bankName,
    required this.accountNumber,
    required this.accountName,
    required this.status,
    this.rejectionReason,
    this.proofOfTransfer,
    required this.createdAt,
  });

  factory CashbackWithdrawalItem.fromJson(Map<String, dynamic> json) {
    return CashbackWithdrawalItem(
      id: json['id'] is int ? json['id'] : int.tryParse(json['id'].toString()) ?? 0,
      amount: json['amount'] is int ? json['amount'] : int.tryParse(json['amount'].toString()) ?? 0,
      bankName: json['bank_name']?.toString() ?? '',
      accountNumber: json['account_number']?.toString() ?? '',
      accountName: json['account_name']?.toString() ?? '',
      status: json['status']?.toString() ?? 'pending',
      rejectionReason: json['rejection_reason']?.toString(),
      proofOfTransfer: json['proof_of_transfer']?.toString(),
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

class CashbackModel {
  final int balance;
  final bool active;
  final double percent;
  final int minWithdrawal;
  final List<CashbackHistoryItem> history;
  final List<CashbackWithdrawalItem> withdrawals;

  CashbackModel({
    required this.balance,
    required this.active,
    required this.percent,
    required this.minWithdrawal,
    required this.history,
    required this.withdrawals,
  });

  factory CashbackModel.fromJson(Map<String, dynamic> json) {
    var rawHistory = json['history'] as List? ?? [];
    List<CashbackHistoryItem> parsedHistory =
        rawHistory.map((item) => CashbackHistoryItem.fromJson(item as Map<String, dynamic>)).toList();

    var rawWithdrawals = json['withdrawals'] as List? ?? [];
    List<CashbackWithdrawalItem> parsedWithdrawals =
        rawWithdrawals.map((item) => CashbackWithdrawalItem.fromJson(item as Map<String, dynamic>)).toList();

    return CashbackModel(
      balance: SafeParser.parseInt(json['balance']),
      active: json['active'] == true,
      percent: SafeParser.parseDouble(json['percent']),
      minWithdrawal: json['min_withdrawal'] is int
          ? json['min_withdrawal']
          : int.tryParse(json['min_withdrawal'].toString()) ?? 50000,
      history: parsedHistory,
      withdrawals: parsedWithdrawals,
    );
  }
}
