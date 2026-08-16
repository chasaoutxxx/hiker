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
  static int _notificationId = DateTime.now().microsecondsSinceEpoch ~/ 1000;

  /// High importance notification channel for status updates & alerts
  static const _channelId = 'hiker_status_channel';
  static const _channelName = 'Status Pendakian & Tiket';
  static const _channelDesc =
      'Notifikasi utama status booking, pembayaran, e-tiket, dan pengumuman pendakian';

  static Future<void> initialize() async {
    const initSettingsAndroid =
        AndroidInitializationSettings('@mipmap/ic_launcher');
    const initSettings = InitializationSettings(android: initSettingsAndroid);

    await _notifications.initialize(initSettings);

    // Create high-importance channel so notifications appear on lock screen & heads-up banner
    await _notifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(
          const AndroidNotificationChannel(
            _channelId,
            _channelName,
            description: _channelDesc,
            importance: Importance.max, // Heads-up banner + lock screen
            playSound: true,
            enableVibration: true,
            enableLights: true,
            ledColor: Color(0xFF2D6A4F), // Forest green LED
            showBadge: true,
          ),
        );

    // Request runtime permission for Android 13+
    final androidImpl = _notifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>();
    await androidImpl?.requestNotificationsPermission();
  }

  /// Explicitly request notification permission
  static Future<bool> requestPermission() async {
    final androidImpl = _notifications
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>();
    final granted = await androidImpl?.requestNotificationsPermission();
    return granted ?? false;
  }

  /// Show high priority local notification (heads-up banner)
  static Future<void> showLocalNotification({
    required String title,
    required String body,
    Map<String, dynamic>? payload,
  }) async {
    final androidDetails = AndroidNotificationDetails(
      _channelId,
      _channelName,
      channelDescription: _channelDesc,
      importance: Importance.max, // Max importance for immediate popup
      priority: Priority.max,
      playSound: true,
      enableVibration: true,
      enableLights: true,
      ledColor: const Color(0xFF2D6A4F),
      ledOnMs: 500,
      ledOffMs: 500,
      styleInformation: BigTextStyleInformation(
        body,
        htmlFormatBigText: false,
        contentTitle: title,
        summaryText: 'Gede Booking',
      ),
      visibility: NotificationVisibility.public,
      ticker: title,
      icon: '@mipmap/ic_launcher',
    );

    final details = NotificationDetails(android: androidDetails);

    await _notifications.show(
      ++_notificationId,
      title,
      body,
      details,
      payload: payload != null ? jsonEncode(payload) : null,
    );
  }
}
