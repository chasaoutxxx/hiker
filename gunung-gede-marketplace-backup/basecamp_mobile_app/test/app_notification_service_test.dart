import 'package:flutter_test/flutter_test.dart';
import 'package:basecamp_mobile_app/services/app_notification_service.dart';

void main() {
  group('AppNotificationService', () {
    test('builds notification content from payload', () {
      final content = AppNotificationService.resolveNotificationPayload(
        {
          'title': 'Pesanan baru',
          'message': 'Ada pesanan baru yang perlu diproses'
        },
        fallbackTitle: 'Pemberitahuan',
      );

      expect(content.title, 'Pesanan baru');
      expect(content.body, 'Ada pesanan baru yang perlu diproses');
    });

    test('falls back to defaults when payload is empty', () {
      final content = AppNotificationService.resolveNotificationPayload(
        {},
        fallbackTitle: 'Pemberitahuan',
      );

      expect(content.title, 'Pemberitahuan');
      expect(content.body, 'Ada pembaruan terbaru');
    });
  });
}
