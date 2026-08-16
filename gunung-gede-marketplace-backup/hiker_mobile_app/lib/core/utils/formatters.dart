import 'package:intl/intl.dart';
import 'package:flutter/material.dart';
import 'api_config.dart';
import '../theme/gede_trek_colors.dart';

String formatImageUrl(String? path) {
  if (path == null || path.trim().isEmpty) return '';
  var p = path.trim();
  
  final serverBaseUrl = ApiConfig.serverBaseUrl;
  
  if (p.startsWith('http://') || p.startsWith('https://')) {
    try {
      final uri = Uri.parse(p);
      final activeUri = Uri.parse(serverBaseUrl);
      // Only rewrite old local dev server URLs (localhost/127.0.0.1/etc), leave external CDN/news URLs untouched!
      if (uri.host == 'localhost' || uri.host == '127.0.0.1' || uri.host == activeUri.host) {
        if (uri.host != activeUri.host || uri.port != activeUri.port) {
          final oldBase = '${uri.scheme}://${uri.host}${uri.port != 80 && uri.port != 443 && uri.port != 0 ? ":${uri.port}" : ""}';
          p = p.replaceAll(oldBase, serverBaseUrl);
        }
      }
    } catch (_) {}
    return p;
  }
  
  final cleanPath = p.startsWith('/') ? p.substring(1) : p;
  
  if (cleanPath.startsWith('private-file/')) {
    return '$serverBaseUrl/api/v1/$cleanPath';
  }
  if (cleanPath.startsWith('storage/')) {
    return '$serverBaseUrl/$cleanPath';
  }
  if (cleanPath.startsWith('payment-proofs/') || cleanPath.startsWith('ktp/') || cleanPath.startsWith('proofs/') || cleanPath.startsWith('health_certs/')) {
    return '$serverBaseUrl/api/v1/private-file/$cleanPath';
  }
  
  return '$serverBaseUrl/storage/$cleanPath';
}

class SafeParser {
  static String parseString(dynamic val, [String fallback = '-']) {
    if (val == null) return fallback;
    final str = val.toString().trim();
    return str.isEmpty ? fallback : str;
  }

  static double parseDouble(dynamic val, [double fallback = 0.0]) {
    if (val == null) return fallback;
    if (val is num) return val.toDouble();
    if (val is String) return double.tryParse(val) ?? fallback;
    return fallback;
  }

  static int parseInt(dynamic val, [int fallback = 0]) {
    if (val == null) return fallback;
    if (val is num) return val.toInt();
    if (val is String) {
      return int.tryParse(val) ?? (double.tryParse(val)?.toInt() ?? fallback);
    }
    return fallback;
  }
}

class CurrencyFormatter {
  static final _format = NumberFormat('#,###', 'id_ID');

  static String format(dynamic amount) {
    final num value = SafeParser.parseDouble(amount);
    return 'Rp${_format.format(value)}';
  }

  static String formatWithoutRp(dynamic amount) {
    final num value = SafeParser.parseDouble(amount);
    return _format.format(value);
  }
}

class DateFormatter {
  static final _dateFormat = DateFormat('dd MMM yyyy', 'id_ID');
  static final _dateTimeFormat = DateFormat('dd MMM yyyy, HH:mm', 'id_ID');
  static final _apiFormat = DateFormat('yyyy-MM-dd');
  static final _timeFormat = DateFormat('HH:mm', 'id_ID');
  static final _shortDateFormat = DateFormat('dd MMM, HH:mm', 'id_ID');

  /// Backend app timezone is Asia/Jakarta. Flutter's [DateFormat] renders in the
  /// device timezone by default, so the same server timestamp can show a
  /// different clock on devices outside WIB. These helpers normalize every
  /// timestamp to Jakarta (UTC+7) so display is consistent everywhere.
  static DateTime toJakarta(DateTime dt) {
    final utc = dt.toUtc();
    return DateTime(utc.year, utc.month, utc.day, utc.hour + 7, utc.minute, utc.second);
  }

  /// Format any server timestamp as Jakarta time only (HH:mm).
  static String formatJakartaTime(dynamic dateVal) {
    if (dateVal == null) return '-';
    final str = dateVal.toString().trim();
    if (str.isEmpty || str.startsWith('0000') || str == '-') return '-';
    try {
      return _timeFormat.format(toJakarta(DateTime.parse(str)));
    } catch (_) {
      return str;
    }
  }

  /// Format any server timestamp as Jakarta date + time (dd MMM, HH:mm).
  static String formatJakartaDateTime(dynamic dateVal) {
    if (dateVal == null) return '-';
    final str = dateVal.toString().trim();
    if (str.isEmpty || str.startsWith('0000') || str == '-') return '-';
    try {
      return _shortDateFormat.format(toJakarta(DateTime.parse(str)));
    } catch (_) {
      return str;
    }
  }

  static String formatDate(dynamic dateVal) {
    if (dateVal == null) return '-';
    final str = dateVal.toString().trim();
    if (str.isEmpty || str.startsWith('0000') || str == '-') return '-';
    try {
      final date = DateTime.parse(str);
      if (date.year <= 1900) return '-';
      return _dateFormat.format(date);
    } catch (_) {
      return str;
    }
  }

  static String formatDateTime(dynamic dateVal) {
    if (dateVal == null) return '-';
    final str = dateVal.toString().trim();
    if (str.isEmpty || str.startsWith('0000') || str == '-') return '-';
    try {
      final date = DateTime.parse(str);
      if (date.year <= 1900) return '-';
      return '${_dateTimeFormat.format(date)} WIB';
    } catch (_) {
      return str;
    }
  }

  static String toApiDate(DateTime date) {
    return _apiFormat.format(date);
  }
}

class StatusFormatter {
  static Color getColor(String status) {
    switch (status) {
      case 'pending':
        return GedeTrekColors.warning;
      case 'menunggu_konfirmasi':
        return GedeTrekColors.secondary;
      case 'confirmed':
      case 'lunas':
        return GedeTrekColors.success;
      case 'checked_in':
        return GedeTrekColors.info;
      case 'completed':
        return GedeTrekColors.primary;
      case 'ditolak':
        return GedeTrekColors.error;
      case 'cancelled':
        return GedeTrekColors.error;
      default:
        return GedeTrekColors.outline;
    }
  }

  static IconData getIcon(String status) {
    switch (status) {
      case 'pending':
        return Icons.hourglass_empty;
      case 'menunggu_konfirmasi':
        return Icons.pending_actions;
      case 'confirmed':
      case 'lunas':
        return Icons.check_circle;
      case 'checked_in':
        return Icons.directions_walk;
      case 'completed':
        return Icons.verified;
      case 'ditolak':
        return Icons.cancel;
      case 'cancelled':
        return Icons.block;
      default:
        return Icons.help_outline;
    }
  }

  static String getLabel(String status) {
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

  static Color getStatusBgColor(String status) {
    switch (status) {
      case 'confirmed':
      case 'lunas':
        return GedeTrekColors.primaryFixed;
      case 'checked_in':
        return GedeTrekColors.secondaryFixed;
      case 'completed':
        return GedeTrekColors.success;
      case 'menunggu_konfirmasi':
        return GedeTrekColors.primaryFixed.withValues(alpha: 0.5);
      case 'pending':
        return GedeTrekColors.secondaryFixed.withValues(alpha: 0.5);
      case 'ditolak':
        return GedeTrekColors.error;
      case 'cancelled':
        return GedeTrekColors.error;
      default:
        return GedeTrekColors.secondaryFixed;
    }
  }

  static Color getStatusTextColor(String status) {
    switch (status) {
      case 'confirmed':
      case 'lunas':
        return GedeTrekColors.onPrimaryFixed;
      case 'checked_in':
        return GedeTrekColors.onSecondaryFixed;
      case 'completed':
        return GedeTrekColors.onSuccess;
      case 'menunggu_konfirmasi':
        return GedeTrekColors.onPrimaryFixedVariant;
      case 'pending':
        return GedeTrekColors.onSecondaryFixedVariant;
      case 'ditolak':
        return GedeTrekColors.onError;
      case 'cancelled':
        return GedeTrekColors.onError;
      default:
        return GedeTrekColors.onSecondaryFixed;
    }
  }
}
