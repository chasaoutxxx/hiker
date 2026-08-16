import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'package:hiker_mobile_app/core/utils/formatters.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('id_ID', null);
  });

  group('SafeParser', () {
    test('parseString: null / empty / whitespace memakai fallback', () {
      expect(SafeParser.parseString(null), '-');
      expect(SafeParser.parseString(''), '-');
      expect(SafeParser.parseString('   '), '-');
      expect(SafeParser.parseString('  Andi  '), 'Andi');
      expect(SafeParser.parseString('x', 'fallback'), 'x');
      expect(SafeParser.parseString(null, 'fallback'), 'fallback');
    });

    test('parseDouble: angka / string / garbage', () {
      expect(SafeParser.parseDouble(null), 0.0);
      expect(SafeParser.parseDouble(3), 3.0);
      expect(SafeParser.parseDouble(2.5), 2.5);
      expect(SafeParser.parseDouble('3.5'), 3.5);
      expect(SafeParser.parseDouble('abc'), 0.0);
      expect(SafeParser.parseDouble('abc', 9.0), 9.0);
    });

    test('parseInt: angka / string / pecahan dibulatkan ke bawah', () {
      expect(SafeParser.parseInt(null), 0);
      expect(SafeParser.parseInt(42), 42);
      expect(SafeParser.parseInt('42'), 42);
      expect(SafeParser.parseInt('3.7'), 3);
      expect(SafeParser.parseInt('abc'), 0);
      expect(SafeParser.parseInt('abc', 7), 7);
    });
  });

  group('CurrencyFormatter', () {
    test('format: angka & string menjadi Rp dengan pemisah ribuan', () {
      expect(CurrencyFormatter.format(15000), 'Rp15.000');
      expect(CurrencyFormatter.format('25000'), 'Rp25.000');
      expect(CurrencyFormatter.format(null), 'Rp0');
      expect(CurrencyFormatter.format(0), 'Rp0');
    });

    test('formatWithoutRp: tanpa prefiks Rp', () {
      expect(CurrencyFormatter.formatWithoutRp(1234567), '1.234.567');
    });
  });

  group('DateFormatter', () {
    test('formatDate: null / 0000 / tahun <= 1900 → "-"', () {
      expect(DateFormatter.formatDate(null), '-');
      expect(DateFormatter.formatDate(''), '-');
      expect(DateFormatter.formatDate('0000-00-00'), '-');
      expect(DateFormatter.formatDate('1899-12-31'), '-');
    });

    test('formatDate: tanggal valid diformat id_ID', () {
      expect(DateFormatter.formatDate('2026-08-15'), '15 Agu 2026');
    });

    test('formatDate: string tak terparse dikembalikan apa adanya', () {
      expect(DateFormatter.formatDate('nanti-saja'), 'nanti-saja');
    });

    test('toJakarta: timestamp UTC digeser +7 jam', () {
      final utc = DateTime.utc(2026, 8, 15, 10, 30);
      final jakarta = DateFormatter.toJakarta(utc);
      expect(jakarta.hour, 17);
      expect(jakarta.minute, 30);
    });

    test('formatJakartaTime: dari string UTC tampil jam WIB', () {
      final result = DateFormatter.formatJakartaTime('2026-08-15T10:00:00Z');
      expect(result, '17:00');
    });

    test('toApiDate: format yyyy-MM-dd', () {
      expect(DateFormatter.toApiDate(DateTime(2026, 8, 15)), '2026-08-15');
    });
  });

  group('StatusFormatter', () {
    test('getLabel: mapping status bahasa Indonesia', () {
      expect(StatusFormatter.getLabel('pending'), 'Pending');
      expect(StatusFormatter.getLabel('menunggu_konfirmasi'), 'Menunggu Konfirmasi');
      expect(StatusFormatter.getLabel('lunas'), 'Lunas');
      expect(StatusFormatter.getLabel('checked_in'), 'Check-in');
      expect(StatusFormatter.getLabel('completed'), 'Selesai');
      expect(StatusFormatter.getLabel('cancelled'), 'Dibatalkan');
      expect(StatusFormatter.getLabel('status_aneh'), 'status_aneh');
    });

    test('getIcon: status dikenal memakai ikon berbeda dari default', () {
      expect(StatusFormatter.getIcon('lunas'), isNot(StatusFormatter.getIcon('default_unknown')));
      expect(StatusFormatter.getIcon('cancelled'), isNot(StatusFormatter.getIcon('pending')));
    });
  });

  group('formatImageUrl', () {
    test('null / kosong → ""', () {
      expect(formatImageUrl(null), '');
      expect(formatImageUrl('   '), '');
    });

    test('URL http(s) absolut diteruskan apa adanya', () {
      expect(formatImageUrl('https://cdn.example.com/img.png'),
          'https://cdn.example.com/img.png');
    });

    test('dokumen privat dirutekan ke /api/v1/private-file/', () {
      expect(formatImageUrl('ktp/abc.jpg'),
          'https://gedebooking.com/api/v1/private-file/ktp/abc.jpg');
      expect(formatImageUrl('/proofs/xyz.webp'),
          'https://gedebooking.com/api/v1/private-file/proofs/xyz.webp');
      expect(formatImageUrl('health_certs/hc.png'),
          'https://gedebooking.com/api/v1/private-file/health_certs/hc.png');
      expect(formatImageUrl('payment-proofs/pp.png'),
          'https://gedebooking.com/api/v1/private-file/payment-proofs/pp.png');
    });

    test('path public dirutekan ke /storage/', () {
      expect(formatImageUrl('logo.png'),
          'https://gedebooking.com/storage/logo.png');
      expect(formatImageUrl('storage/logo.png'),
          'https://gedebooking.com/storage/logo.png');
      expect(formatImageUrl('/storage/logo.png'),
          'https://gedebooking.com/storage/logo.png');
    });
  });
}
