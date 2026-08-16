import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart' hide ChangeNotifierProvider, Consumer;
import 'package:provider/provider.dart';
import 'package:firebase_core/firebase_core.dart';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'firebase_options.dart';
import 'services/fcm_service.dart';

import 'core/theme/app_theme.dart';
import 'services/api_service.dart';
import 'services/app_notification_service.dart';
import 'services/background_tracking_service.dart';
import 'services/deep_link_service.dart';
import 'screens/splash_screen.dart';

class MyHttpOverrides extends HttpOverrides {
  @override
  HttpClient createHttpClient(SecurityContext? context) {
    return super.createHttpClient(context);
  }
}

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // 🔒 SECURITY: Matikan output debugPrint di build release — log error
  // API/koneksi tidak boleh bocor ke logcat perangkat pengguna.
  if (kReleaseMode) {
    debugPrint = (String? message, {int? wrapWidth}) {};
  }

  if (kDebugMode) {
    HttpOverrides.global = MyHttpOverrides();
  }

  // 🚀 PERFORMANCE: Show UI immediately, defer heavy initialization
  // Firebase, FCM, and notifications will be initialized after first frame
  runApp(
    ProviderScope(
      child: const HikerApp(),
    ),
  );
}

class HikerApp extends StatefulWidget {
  /// Optional injected ApiService (widget tests). Defaults to real service.
  final ApiService? apiService;

  const HikerApp({super.key, this.apiService});

  @override
  State<HikerApp> createState() => _HikerAppState();
}

class _HikerAppState extends State<HikerApp> with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    // 🚀 PERFORMANCE: Initialize heavy services after first frame render
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initializeServicesAsync();
    });
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final api = context.read<ApiService>();
    if (state == AppLifecycleState.resumed) {
      api.setAppBackgrounded(false);
    } else if (state == AppLifecycleState.paused ||
        state == AppLifecycleState.detached ||
        state == AppLifecycleState.hidden) {
      api.setAppBackgrounded(true);
    }
  }

  Future<void> _initializeServicesAsync() async {
    debugPrint("APP_PERF: Initializing services after first frame...");

    try {
      // Firebase first (needed by FCM)
      await Firebase.initializeApp(
        options: DefaultFirebaseOptions.currentPlatform,
      );
      debugPrint("APP_PERF: Firebase initialized.");

      // Then run FCM + Notifications + Background service + Deep links in parallel
      await Future.wait([
        FcmService.initialize(),
        AppNotificationService.initialize(),
        BackgroundTrackingService.initializeService(),
      ]);
      DeepLinkService.initialize();
      debugPrint("APP_PERF: All services initialized.");
    } catch (e) {
      debugPrint("APP_PERF: Service initialization error: $e");
    }
  }

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider(
      create: (_) => widget.apiService ?? ApiService(),
      child: Consumer<ApiService>(
        builder: (context, api, _) {
          return MaterialApp(
          title: 'Gede Booking',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: ThemeMode.light,
          localizationsDelegates: const [
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          supportedLocales: const [
            Locale('id', 'ID'),
            Locale('en', 'US'),
          ],
          navigatorKey: FcmService.navigatorKey,
            home: const SplashScreen(),
          );
        },
      ),
    );
  }
}
