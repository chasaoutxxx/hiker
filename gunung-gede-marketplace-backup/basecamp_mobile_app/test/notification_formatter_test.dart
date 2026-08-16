import 'package:flutter_test/flutter_test.dart';
import 'package:basecamp_mobile_app/services/notification_formatter.dart';

void main() {
  group('NotificationDisplay', () {
    test('strips nominal price from all notifications', () {
      final result = NotificationFormatter.formatForRole(
        title: 'Booking Baru',
        message: 'Booking baru: ABC123 - Mitra - Rp 250.000',
      );

      expect(result.title, 'Booking Baru');
      expect(result.message, 'Booking baru: ABC123 - Mitra');
    });
  });
}
