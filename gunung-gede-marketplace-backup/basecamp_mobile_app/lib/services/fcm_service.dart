import 'dart:convert';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import '../screens/booking_detail_screen.dart';
import '../screens/reschedule_requests_screen.dart';
import '../screens/reviews_screen.dart';
import '../screens/notifications_screen.dart';
// Top-level function for handling background messages
@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();
  debugPrint("Handling background FCM message: ${message.messageId}");

  // If the message contains data but no notification, we might want to show one manually
  // This ensures "Data-Only" messages still trigger a notification on Android
  if (message.notification == null && message.data.isNotEmpty) {
    // We can't use FcmService._showLocalNotification directly here easily because it's static
    // but the background handler runs in a separate isolate.
    // Usually Firebase shows notifications automatically if 'notification' key is present.
  }
}

class FcmService {
  FcmService._();

  static final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();

  static final FirebaseMessaging _messaging = FirebaseMessaging.instance;
  static final FlutterLocalNotificationsPlugin _localNotificationsPlugin =
      FlutterLocalNotificationsPlugin();
  // Optional callback that other services (e.g. ApiService) can register
  // to react when an FCM message arrives (foreground or when tapped).
  static Future<void> Function(Map<String, dynamic> data)? onMessageCallback;

  static Future<void> initialize() async {
    // 1. Inisialisasi Firebase & Background Handler
    FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);

    // 2. Request Notification Permission
    await _messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );

    // 3. Initialize Local Notifications for foreground
    const initializationSettingsAndroid =
        AndroidInitializationSettings('@drawable/ic_notification');
    const initializationSettingsDarwin = DarwinInitializationSettings();
    const initializationSettings = InitializationSettings(
      android: initializationSettingsAndroid,
      iOS: initializationSettingsDarwin,
    );

    await _localNotificationsPlugin.initialize(
      initializationSettings,
      onDidReceiveNotificationResponse: (details) {
        debugPrint("Local notification clicked: ${details.payload}");
        if (details.payload != null) {
          try {
            final data = jsonDecode(details.payload!) as Map<String, dynamic>;
            _handleNotificationClick(data);
          } catch (e) {
            debugPrint("Error parsing notification payload: $e");
          }
        }
      },
    );

    // Create channel proactively for background FCM messages
    final androidImplementation = _localNotificationsPlugin
        .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();

    if (androidImplementation != null) {
      await androidImplementation.createNotificationChannel(
        const AndroidNotificationChannel(
          'gunung_gede_basecamp_notifications',
          'GGM Gede Notifikasi',
          description: 'Notifikasi sistem dan pemesanan Gede Booking',
          importance: Importance.max,
        ),
      );
    }

    // 4. Foreground Listener
    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      debugPrint(
          "FCM Message received in foreground: ${message.notification?.title}");

      if (message.notification != null) {
        _showLocalNotification(message);
        try {
          if (onMessageCallback != null) {
            // call without awaiting to avoid blocking the FCM listener
            onMessageCallback!(message.data);
          }
        } catch (e) {
          debugPrint('FcmService onMessageCallback error: $e');
        }
      }
    });

    // 5. Handle clicks from background
    FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
      debugPrint("App opened via FCM notification click: ${message.data}");
      try {
        _handleNotificationClick(message.data);
        if (onMessageCallback != null) {
          onMessageCallback!(message.data);
        }
      } catch (e) {
        debugPrint('FcmService onMessageOpenedApp callback error: $e');
      }
    });
  }

  static void _handleNotificationClick(Map<String, dynamic> data) {
    final refType = data['reference_type']?.toString();
    final refId = data['reference_id']?.toString();

    if (refType == 'booking' && refId != null) {
      navigatorKey.currentState?.push(
        MaterialPageRoute(
          builder: (_) => BookingDetailScreen(
            booking: {
              'uuid': refId,
            },
          ),
        ),
      );
    } else if (refType == 'reschedule') {
      navigatorKey.currentState?.push(
        MaterialPageRoute(
          builder: (_) => const RescheduleRequestsScreen(),
        ),
      );
    } else if (refType == 'review') {
      navigatorKey.currentState?.push(
        MaterialPageRoute(
          builder: (_) => const ReviewsScreen(),
        ),
      );
    } else {
      navigatorKey.currentState?.push(
        MaterialPageRoute(
          builder: (_) => const NotificationsScreen(),
        ),
      );
    }
  }

  static Future<void> _showLocalNotification(RemoteMessage message) async {
    final androidPlatformChannelSpecifics = AndroidNotificationDetails(
      'gunung_gede_basecamp_notifications', // Matches AndroidManifest.xml
      'GGM Gede Notifikasi',
      importance: Importance.max,
      priority: Priority.max,
      fullScreenIntent: true,
      category: AndroidNotificationCategory.event,
      visibility: NotificationVisibility.public,
      styleInformation: BigTextStyleInformation(
        message.notification?.body ?? '',
        contentTitle: message.notification?.title,
      ),
    );
    const iOSPlatformChannelSpecifics = DarwinNotificationDetails();
    final platformChannelSpecifics = NotificationDetails(
      android: androidPlatformChannelSpecifics,
      iOS: iOSPlatformChannelSpecifics,
    );

    await _localNotificationsPlugin.show(
      message.hashCode,
      message.notification?.title,
      message.notification?.body,
      platformChannelSpecifics,
      payload: jsonEncode(message.data),
    );
  }

  static Future<String?> getFcmToken() async {
    try {
      return await _messaging.getToken();
    } catch (e) {
      debugPrint("Gagal mengambil FCM Token: $e");
      return null;
    }
  }
}
