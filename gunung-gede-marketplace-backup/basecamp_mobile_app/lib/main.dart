import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:provider/provider.dart';
import 'package:firebase_core/firebase_core.dart';
import 'firebase_options.dart';
import 'services/fcm_service.dart';
import 'core/theme/app_theme.dart';
import 'services/api_service.dart';
import 'services/app_notification_service.dart';
import 'screens/splash_screen.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // 🔒 SECURITY: Matikan output debugPrint di build release — log error
  // API/koneksi tidak boleh bocor ke logcat perangkat pengguna.
  if (kReleaseMode) {
    debugPrint = (String? message, {int? wrapWidth}) {};
  }

  // Jalankan aplikasi langsung agar UI (Splash Screen) langsung muncul
  runApp(
    MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => ApiService()),
      ],
      child: const MyApp(),
    ),
  );

  // Inisialisasi Firebase & Notifikasi di latar belakang agar tidak memblokir UI
  _initializeBackgroundServices();
}

Future<void> _initializeBackgroundServices() async {
  debugPrint("APP_START_DEBUG: Initializing Firebase...");
  try {
    await Firebase.initializeApp(
      options: DefaultFirebaseOptions.currentPlatform,
    );
    debugPrint("APP_START_DEBUG: Firebase initialized successfully.");
    
    await FcmService.initialize();
    debugPrint("APP_START_DEBUG: FCM Service initialized successfully.");
  } catch (e) {
    debugPrint("APP_START_DEBUG: Firebase initialization failed: $e");
  }

  await AppNotificationService.initialize();
  debugPrint("APP_START_DEBUG: Local notification service initialized.");
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      navigatorKey: FcmService.navigatorKey,
      title: 'GGM Basecamp Mobile',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      darkTheme: AppTheme.dark,
      themeMode: ThemeMode.system,
      home: const SplashScreen(),
    );
  }
}
