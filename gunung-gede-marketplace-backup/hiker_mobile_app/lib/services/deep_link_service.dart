import 'dart:async';
import 'package:app_links/app_links.dart';
import 'package:flutter/material.dart';
import '../screens/booking_detail_screen.dart';
import '../screens/article_detail_screen.dart';
import '../screens/notification_screen.dart';
import 'fcm_service.dart';

class DeepLinkService {
  DeepLinkService._();

  static final _appLinks = AppLinks();
  static StreamSubscription<Uri>? _linkSubscription;

  static void initialize() {
    debugPrint("DeepLinkService: Initializing...");

    // 1. Handle link when app is opened from terminated state
    _appLinks.getInitialLink().then((uri) {
      if (uri != null) {
        debugPrint("DeepLinkService: Initial link found: $uri");
        // Give a small delay to ensure navigator is ready
        Future.delayed(const Duration(milliseconds: 500), () {
          _handleDeepLink(uri);
        });
      }
    });

    // 2. Handle link when app is in background or foreground
    _linkSubscription = _appLinks.uriLinkStream.listen((uri) {
      debugPrint("DeepLinkService: New link stream: $uri");
      _handleDeepLink(uri);
    }, onError: (err) {
      debugPrint("DeepLinkService: Stream error: $err");
    });
  }

  static void _handleDeepLink(Uri uri) {
    final path = uri.path;
    debugPrint("DeepLinkService: Processing path: $path");

    // Route logic based on path
    if (path.contains('/booking/')) {
      final parts = path.split('/');
      final uuid = parts.lastWhere((element) => element.isNotEmpty, orElse: () => '');
      if (uuid.isNotEmpty) {
        _navigate(BookingDetailScreen(uuid: uuid));
      }
    }
    else if (path.contains('/article/')) {
      final parts = path.split('/');
      final slug = parts.lastWhere((element) => element.isNotEmpty, orElse: () => '');
      if (slug.isNotEmpty) {
        _navigate(ArticleDetailScreen(slug: slug));
      }
    }
    else if (path.contains('/notification')) {
      _navigate(const NotificationScreen());
    }
  }

  static void _navigate(Widget screen) {
    final context = FcmService.navigatorKey.currentContext;
    if (context != null) {
      Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => screen),
      );
    } else {
      // Fallback if context is not yet available
      FcmService.navigatorKey.currentState?.push(
        MaterialPageRoute(builder: (_) => screen),
      );
    }
  }

  static void dispose() {
    _linkSubscription?.cancel();
  }
}
