import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

class NotificationPayload {
  final String title;
  final String body;

  const NotificationPayload({required this.title, required this.body});
}

class AppNotificationService {
  AppNotificationService._();

  static final FlutterLocalNotificationsPlugin _notifications =
      FlutterLocalNotificationsPlugin();

  /// Channel for all admin booking/payment notifications (high priority)
  static const _channelId = 'gunung_gede_basecamp_notifications';
  static const _channelName = 'GGM Gede Notifikasi';
  static const _channelDesc =
      'Notifikasi real-time booking, pembayaran, check-in, dan aktivitas admin';

  static Future<void> initialize() async {
    const initSettingsAndroid =
        AndroidInitializationSettings('@drawable/ic_notification');
    const initSettings = InitializationSettings(android: initSettingsAndroid);

    await _notifications.initialize(initSettings);

    // Create high-importance channel so notifications appear on lock screen
    await _notifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(
          const AndroidNotificationChannel(
            _channelId,
            _channelName,
            description: _channelDesc,
            importance: Importance.max,          // heads-up + lock screen
            playSound: true,
            enableVibration: true,
            enableLights: true,
            ledColor: Color(0xFF012D1D),         // green LED
            showBadge: true,
          ),
        );

    // Request permission (Android 13+)
    final androidImpl = _notifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>();
    await androidImpl?.requestNotificationsPermission();
  }

  /// Request notification permissions explicitly at runtime
  static Future<bool> requestPermission() async {
    final androidImpl = _notifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>();
    final granted = await androidImpl?.requestNotificationsPermission();
    return granted ?? false;
  }

  /// Show a persistent (sticky) notification in the Android tray
  static Future<void> showPersistentStatus({
    required String title,
    required String body,
  }) async {
    final androidDetails = AndroidNotificationDetails(
      'basecamp_persistent',
      'Status Operasional',
      channelDescription: 'Menunjukkan status aktif sistem di latar belakang',
      importance: Importance.low,        // low importance = no heads-up, silent in tray
      priority: Priority.low,
      ongoing: true,                     // STICKY: cannot be swiped away
      autoCancel: false,
      showWhen: false,
      icon: '@drawable/ic_notification',
      category: AndroidNotificationCategory.service,
    );

    final details = NotificationDetails(android: androidDetails);

    await _notifications.show(
      888, // Constant ID for persistent notification
      title,
      body,
      details,
    );
  }

  static Future<void> hidePersistentStatus() async {
    await _notifications.cancel(888);
  }

  static Future<void> showLocalNotification({
    required String title,
    required String body,
    Map<String, dynamic>? payload,
    bool sticky = false,
  }) async {
    final androidDetails = AndroidNotificationDetails(
      _channelId,
      _channelName,
      channelDescription: _channelDesc,
      importance: Importance.max,         // lock screen + heads-up banner
      priority: Priority.max,
      playSound: true,
      enableVibration: true,
      enableLights: true,
      ledColor: const Color(0xFF012D1D),
      ledOnMs: 500,
      ledOffMs: 500,
      ongoing: sticky,
      autoCancel: !sticky,
      styleInformation: BigTextStyleInformation(
        body,
        htmlFormatBigText: false,
        contentTitle: title,
        summaryText: 'Basecamp Admin',
      ),
      visibility: NotificationVisibility.public, // show on lock screen
      ticker: title,
      icon: '@drawable/ic_notification',
    );

    final details = NotificationDetails(android: androidDetails);

    await _notifications.show(
      DateTime.now().millisecondsSinceEpoch.remainder(100000),
      title,
      body,
      details,
      payload: payload != null ? jsonEncode(payload) : null,
    );
  }

  static NotificationPayload resolveNotificationPayload(
    Map<String, dynamic> payload, {
    required String fallbackTitle,
  }) {
    final title =
        (payload['title'] ?? payload['message'] ?? fallbackTitle).toString().trim();
    final body =
        (payload['body'] ?? payload['message'] ?? 'Ada pembaruan terbaru')
            .toString()
            .trim();

    return NotificationPayload(
      title: title.isNotEmpty ? title : fallbackTitle,
      body: body.isNotEmpty ? body : 'Ada pembaruan terbaru',
    );
  }

  static Map<String, dynamic> parsePayload(String? rawPayload) {
    if (rawPayload == null || rawPayload.trim().isEmpty) {
      return {};
    }

    try {
      final decoded = jsonDecode(rawPayload);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      debugPrint('Unable to parse notification payload: $e');
    }

    return {'message': rawPayload};
  }
}
