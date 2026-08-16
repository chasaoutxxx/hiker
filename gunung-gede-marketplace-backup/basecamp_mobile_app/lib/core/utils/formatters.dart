import 'package:intl/intl.dart';

class DateFormatter {
  static final _dateFormat = DateFormat('dd MMM yyyy');
  static final _dateTimeFormat = DateFormat('dd MMM yyyy, HH:mm');

  static const _months = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
  ];

  static const _days = [
    'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu',
  ];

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
      return _dateTimeFormat.format(date);
    } catch (_) {
      return str;
    }
  }

  /// Format tanggal Indonesia "13 Agustus 2026" tanpa bergantung locale intl.
  static String formatDateId(dynamic dateVal) {
    if (dateVal == null) return '-';
    final str = dateVal.toString().trim();
    if (str.isEmpty || str.startsWith('0000') || str == '-') return '-';
    try {
      final date = DateTime.parse(str);
      if (date.year <= 1900) return '-';
      return '${date.day} ${_months[date.month - 1]} ${date.year}';
    } catch (_) {
      return str;
    }
  }

  /// Format "13 Agustus 2026, 08:30" bahasa Indonesia.
  static String formatDateTimeId(dynamic dateVal) {
    if (dateVal == null) return '-';
    final str = dateVal.toString().trim();
    if (str.isEmpty || str.startsWith('0000') || str == '-') return '-';
    try {
      final date = DateTime.parse(str);
      if (date.year <= 1900) return '-';
      final hh = date.hour.toString().padLeft(2, '0');
      final mm = date.minute.toString().padLeft(2, '0');
      return '${date.day} ${_months[date.month - 1]} ${date.year}, $hh:$mm';
    } catch (_) {
      return str;
    }
  }

  /// Nama hari Indonesia, misal "Sabtu".
  static String dayNameId(DateTime date) => _days[date.weekday - 1];
}

class CurrencyFormatter {
  static String format(dynamic amount) {
    if (amount == null) return 'Rp 0';
    final num val = num.tryParse(amount.toString()) ?? 0;
    final formatter = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);
    return formatter.format(val);
  }
}
