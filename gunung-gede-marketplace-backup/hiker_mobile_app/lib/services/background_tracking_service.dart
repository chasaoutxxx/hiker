import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:flutter_background_service/flutter_background_service.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:geolocator/geolocator.dart';
import 'package:http/http.dart' as http;
import '../core/utils/api_config.dart';
import 'local_database.dart';

class BackgroundTrackingService {
  static Future<void> initializeService() async {
    final service = FlutterBackgroundService();

    // 🚀 MANDATORY: Create notification channel for Android 8.0+
    const AndroidNotificationChannel channel = AndroidNotificationChannel(
      'hiker_tracking_channel',
      'Hiker Tracking Service',
      description: 'Layanan pemantauan lokasi pendaki untuk keamanan.',
      importance: Importance.low,
    );

    final FlutterLocalNotificationsPlugin flutterLocalNotificationsPlugin =
        FlutterLocalNotificationsPlugin();

    if (Platform.isAndroid) {
      await flutterLocalNotificationsPlugin
          .resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>()
          ?.createNotificationChannel(channel);
    }

    await service.configure(
      androidConfiguration: AndroidConfiguration(
        onStart: onStart,
        autoStart: false,
        isForegroundMode: true,
        notificationChannelId: 'hiker_tracking_channel',
        initialNotificationTitle: 'Tracking Aktif',
        initialNotificationContent: 'Mengirim lokasi Anda ke basecamp...',
        foregroundServiceNotificationId: 888,
      ),
      iosConfiguration: IosConfiguration(
        autoStart: false,
        onForeground: onStart,
        onBackground: onIosBackground,
      ),
    );
  }

  @pragma('vm:entry-point')
  static Future<bool> onIosBackground(ServiceInstance service) async {
    return true;
  }

  @pragma('vm:entry-point')
  static void onStart(ServiceInstance service) async {
    // 🛡️ SECURITY: Wrap everything in a top-level try-catch to prevent SIG 9
    try {
      DartPluginRegistrant.ensureInitialized();
    } catch (e) {
      debugPrint('Background Service Registrant Error: $e');
    }

    // 🚀 PERFORMANCE: Defer DB initialization to avoid blocking onStart
    LocalDatabaseService? db;
    Future<void> initDb() async {
      try {
        db = LocalDatabaseService.instance;
        await db!.init();
      } catch (e) {
        debugPrint('Background Service DB Init Error: $e');
      }
    }

    if (service is AndroidServiceInstance) {
      service.on('setAsForeground').listen((event) {
        service.setAsForegroundService();
      });

      service.on('setAsBackground').listen((event) {
        service.setAsBackgroundService();
      });
    }

    service.on('stopService').listen((event) {
      service.stopSelf();
    });

    String? bookingUuid;
    String? token;

    service.on('updateConfig').listen((event) {
      if (event != null) {
        bookingUuid = event['bookingUuid'];
        token = event['token'];
      }
    });

    // Tracking loop
    Timer.periodic(const Duration(seconds: 30), (timer) async {
      if (bookingUuid == null || token == null) return;

      // Ensure DB is ready before first use
      if (db == null) await initDb();

      try {
        // 🚀 PERFORMANCE: Faster location check with shorter timeout and Medium accuracy
        final position = await Geolocator.getCurrentPosition(
          desiredAccuracy: LocationAccuracy.medium,
          timeLimit: const Duration(seconds: 10),
        );

        final locationData = {
          'booking_uuid': bookingUuid,
          'latitude': position.latitude,
          'longitude': position.longitude,
          'altitude': position.altitude,
          'speed': position.speed,
        };

        // 1. Try to sync current position
        bool success = await _sendToApi(locationData, token!);

        if (!success && db != null) {
          // 2. If failed, save locally
          await db!.saveUnsyncedLocation(locationData);
        } else if (success && db != null) {
          // 3. If current sync succeeded, try to sync pending ones from DB
          await _syncPendingLocations(token!, db!);
        }

        if (service is AndroidServiceInstance) {
          if (await service.isForegroundService()) {
            service.setForegroundNotificationInfo(
              title: success ? "Tracking Mendaki Aktif" : "Tracking Aktif (Offline Mode)",
              content: "Lokasi: ${position.latitude.toStringAsFixed(4)}, ${position.longitude.toStringAsFixed(4)}",
            );
          }
        }
      } catch (e) {
        debugPrint('Background Tracking Loop Error: $e');
      }
    });
  }

  static Future<bool> _sendToApi(Map<String, dynamic> data, String token) async {
    try {
      final url = Uri.parse('${ApiConfig.baseUrl}/tracking');
      final response = await http.post(
        url,
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({
          'booking_uuid': data['booking_uuid'],
          'latitude': data['latitude'] ?? data['lat'],
          'longitude': data['longitude'] ?? data['lng'],
          'altitude': data['altitude'] ?? data['alt'],
          'speed': data['speed'],
          'captured_at': data['captured_at'] ?? data['timestamp'] ?? data['time'] ?? DateTime.now().toIso8601String(),
        }),
      ).timeout(const Duration(seconds: 10));
      return response.statusCode == 200 || response.statusCode == 201;
    } catch (_) {
      return false;
    }
  }

  static Future<void> _syncPendingLocations(String token, LocalDatabaseService db) async {
    try {
      final pending = await db.getUnsyncedLocations();
      if (pending.isEmpty) return;

      debugPrint('Background Tracking: Syncing ${pending.length} pending locations via batch...');

      final first = Map<String, dynamic>.from(pending.first);
      final bookingUuid = first['booking_uuid'] as String?;
      if (bookingUuid == null) return;

      // Collect all points for this booking_uuid
      final allIds = <int>[];
      final points = <Map<String, dynamic>>[];

      for (final item in pending) {
        final id = item['id'] as int;
        final uuid = item['booking_uuid'] as String?;
        if (uuid == null || uuid != bookingUuid) continue;
        allIds.add(id);
        points.add({
          'latitude': item['latitude'] ?? item['lat'],
          'longitude': item['longitude'] ?? item['lng'],
          'altitude': item['altitude'] ?? item['alt'],
          'speed': item['speed'],
          'captured_at': item['captured_at'] ?? item['timestamp'] ?? item['time'] ?? DateTime.now().toIso8601String(),
        });
      }

      final url = Uri.parse('${ApiConfig.baseUrl}/tracking/batch');
      final response = await http.post(
        url,
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({
          'booking_uuid': bookingUuid,
          'points': points,
        }),
      ).timeout(const Duration(seconds: 15));

      if (response.statusCode == 200 || response.statusCode == 201) {
        for (final id in allIds) {
          await db.deleteUnsyncedLocation(id);
        }
        debugPrint('Background Tracking: Batch sync success — ${allIds.length} points sent');
      } else {
        debugPrint('Background Tracking: Batch sync failed — ${response.statusCode}');
      }
    } catch (e) {
      debugPrint('Background Tracking Batch Sync Error: $e');
    }
  }
}
