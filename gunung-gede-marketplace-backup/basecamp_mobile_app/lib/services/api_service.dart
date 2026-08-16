import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';
import '../core/utils/api_config.dart';
import 'app_notification_service.dart';
import 'local_database.dart';
import 'fcm_service.dart';

class ApiService extends ChangeNotifier {
  static String get serverBaseUrl => ApiConfig.serverBaseUrl;

  static String get baseUrl => ApiConfig.baseUrl;
  final _secureStorage = const FlutterSecureStorage();
  String? _token;
  bool _isOffline = false;
  Map<String, dynamic> _basecamp = {};
  Map<String, dynamic> _stats = {};
  List<dynamic> _bookings = [];
  List<dynamic> _rentals = [];
  List<dynamic> _packages = [];
  List<dynamic> _quotas = [];
  List<dynamic> _todayArrivals = [];
  List<dynamic> _recentBookings = [];
  List<dynamic> _rescheduleRequests = [];
  List<dynamic> _reviews = [];
  List<dynamic> _notifications = [];
  Map<String, dynamic> _contacts = {};

  List<dynamic> _facilities = [];
  List<int> _selectedFacilities = [];
  List<dynamic> _gallery = [];
  List<dynamic> _lowStockRentals = [];
  List<dynamic> _recentReviews = [];
  Map<String, dynamic> _revenueReport = {};

  bool _fetchingDashboard = false;
  bool _fetchingBookings = false;
  bool _fetchingPackages = false;
  bool _fetchingRentals = false;
  bool _fetchingNotifications = false;
  bool _fetchingQuotas = false;
  bool _fetchingReschedule = false;
  bool _fetchingReviews = false;
  String? _lastArrivalsSnapshot;

  String? get token => _token;
  bool get isOffline => _isOffline;

  Future<void> checkConnectivity() async {
    try {
      final result = await InternetAddress.lookup('google.com')
          .timeout(const Duration(seconds: 2));
      _isOffline = result.isEmpty || result[0].rawAddress.isEmpty;
    } catch (_) {
      try {
        final uri = Uri.parse(serverBaseUrl);
        final port = uri.hasPort ? uri.port : (uri.scheme == 'https' ? 443 : 80);
        final socket = await Socket.connect(uri.host, port, timeout: const Duration(seconds: 2));
        socket.destroy();
        _isOffline = false;
      } catch (inner) {
        _isOffline = true;
      }
    }
    notifyListeners();
  }
  Map<String, dynamic> get basecamp => _basecamp;
  Map<String, dynamic> get stats => _stats;
  List<dynamic> get bookings => _bookings;
  List<dynamic> get rentals => _rentals;
  List<dynamic> get packages => _packages;
  List<dynamic> get quotas => _quotas;
  List<dynamic> get todayArrivals => _todayArrivals;
  List<dynamic> get recentBookings => _recentBookings;
  List<dynamic> get rescheduleRequests => _rescheduleRequests;
  List<dynamic> get reviews => _reviews;
  List<dynamic> get notifications => _notifications;
  Map<String, dynamic> get contacts =>
      _basecamp.isNotEmpty ? _basecamp : _contacts;

  List<dynamic> get lowStockRentals => _lowStockRentals;
  List<dynamic> get recentReviews => _recentReviews;
  Map<String, dynamic> get revenueReport => _revenueReport;

  int get unreadNotificationsCount =>
      _notifications.where((n) => n['is_read'] == false).length;
  List<dynamic> get facilities => _facilities;
  List<int> get selectedFacilities => _selectedFacilities;
  List<dynamic> get gallery => _gallery;

  String? _userRole;
  String? _userName;
  Map<String, dynamic>? _userProfile;
  String? _authErrorMessage;
  int? _selectedBasecampId;
  List<dynamic> _allBasecamps = [];
  bool _liveTrackingEnabled = true;

  bool get liveTrackingEnabled => _liveTrackingEnabled;


  String? get userRole => _userRole;
  String? get userName => _userName;
  Map<String, dynamic>? get userProfile => _userProfile;
  String? get authErrorMessage => _authErrorMessage;

  // New permission helpers for role-based access
  bool get canConfirmPayments {
    final role = (_userRole ?? '').toLowerCase().replaceAll(' ', '_');
    return role == 'super_admin' || role == 'superadmin';
  }

  bool get canManageBookings {
    final role = (_userRole ?? '').toLowerCase();
    return role == 'super_admin' ||
        role == 'admin_basecamp' ||
        role == 'basecamp_operator' ||
        role == 'operator' ||
        role == 'admin_rental' ||
        role == 'basecamp operator';
  }

  bool get isBasecampOperator {
    final role = (_userRole ?? '').toLowerCase();
    return role == 'admin_basecamp' ||
        role == 'basecamp_operator' ||
        role == 'operator' ||
        role == 'admin_rental' ||
        role == 'basecamp operator';
  }

  bool get isAuthorizedForApp {
    final normalizedRole = (_userRole ?? '').toLowerCase().trim();
    return normalizedRole == 'super_admin' ||
        normalizedRole == 'admin_basecamp' ||
        normalizedRole == 'basecamp_operator' ||
        normalizedRole == 'operator' ||
        normalizedRole == 'basecamp operator' ||
        normalizedRole == 'admin_rental';
  }

  int? get selectedBasecampId => _selectedBasecampId;
  List<dynamic> get allBasecamps => _allBasecamps;

  void setSelectedBasecampId(int? id) {
    _selectedBasecampId = id;
    fetchDashboardStats();
    fetchBookings();
    fetchPackages();
    fetchRentalItems();
    fetchRescheduleRequests();
    fetchReviews();
    fetchNotifications();
  }

  Uri _parseUrl(String url) {
    final parsed = Uri.parse(url);
    // Don't auto-filter if it's a list basecamps endpoint or if specifically bypassed
    if (_selectedBasecampId != null &&
        (url.contains('/basecamp/') || url.endsWith('/basecamp')) &&
        !url.endsWith('/basecamps') &&
        !url.contains('/admin/basecamps')) {
      final params = Map<String, String>.from(parsed.queryParameters);
      params['basecamp_id'] = _selectedBasecampId.toString();
      return parsed.replace(queryParameters: params);
    }
    return parsed;
  }

  /// GET dengan retry + backoff eksponensial untuk area sinyal lemah.
  /// Hanya dipakai untuk request read (idempoten) — mutasi tetap sekali jalan.
  Future<http.Response> _get(Uri uri, {Map<String, String>? headers}) async {
    http.Response response;
    var attempt = 0;
    while (true) {
      try {
        response = await http
            .get(uri, headers: headers)
            .timeout(const Duration(seconds: 15));
        break;
      } catch (e) {
        if (attempt >= 2) rethrow;
        attempt++;
        await Future.delayed(Duration(milliseconds: 500 * attempt));
      }
    }
    await _handleUnauthorized(response);
    return response;
  }

  Future<http.Response> _post(Uri uri,
      {Map<String, String>? headers, Object? body}) async {
    final response =
        await http.post(uri, headers: headers, body: body).timeout(const Duration(seconds: 15));
    await _handleUnauthorized(response);
    return response;
  }

  /// If the server says the token is invalid, end the session immediately so
  /// the app doesn't keep showing stale cached data.
  Future<void> _handleUnauthorized(http.Response response) async {
    if (response.statusCode == 401 && _token != null) {
      debugPrint("Session revoked (401) on ${response.request?.url} — logging out");
      await _clearSession(clearAuthMessage: false);
      _authErrorMessage = 'Sesi Anda telah berakhir. Silakan masuk kembali.';
      notifyListeners();
    }
  }

  PusherChannelsFlutter? _pusher;
  int? _subscribedUserId;
  String? _lastNotificationAlert;

  String? get lastNotificationAlert => _lastNotificationAlert;

  void clearLastNotificationAlert() {
    _lastNotificationAlert = null;
    notifyListeners();
  }

  late Future<void> initFuture;

  ApiService() {
    initFuture = _loadSavedToken();
  }

  Future<void> _loadSavedToken() async {
    final prefs = await SharedPreferences.getInstance();
    try {
      _token = await _secureStorage.read(key: 'auth_token');
    } catch (e) {
      debugPrint("SecureStorage read error: $e");
      notifyListeners();
      return;
    }
    _userRole = prefs.getString('user_role');
    _userName = prefs.getString('user_name');

    // Check connectivity in background without blocking UI
    checkConnectivity();

    if (_token != null) {
      // Load from cache first for instant display
      await _loadFromCache();

      // Try to refresh profile from server. Returns false only when the
      // token is confirmed revoked (HTTP 401) — network errors keep the
      // session so users aren't logged out just for being offline.
      final profileOk = await fetchUserProfile();
      if (!profileOk || _token == null) {
        notifyListeners();
        return;
      }

      if (!isAuthorizedForApp) {
        _authErrorMessage =
            'Aplikasi ini hanya untuk admin dan operator basecamp.';
        await _clearSession(clearAuthMessage: false);
        notifyListeners();
        return;
      }

      fetchDashboardStats();
      fetchPackages();
      fetchRentalItems();
      fetchNotifications();
      flushPendingMutations();
      fetchPlatformSettings();

      // Register FCM callback so that when push arrives we refresh notifications
      try {
        FcmService.onMessageCallback = (data) async {
          try {
            await fetchNotifications();
            notifyListeners();
          } catch (e) {
            debugPrint('Error refreshing notifications from FCM callback: $e');
          }
        };
      } catch (e) {
        debugPrint('Failed to register FCM onMessage callback: $e');
      }
    }
    notifyListeners();
  }

  Future<void> _loadFromCache() async {
    final cached = await LocalDatabase.cacheGet('basecamp');
    if (cached != null) _basecamp = Map<String, dynamic>.from(cached);
    final cachedStats = await LocalDatabase.cacheGet('stats');
    if (cachedStats != null) _stats = Map<String, dynamic>.from(cachedStats);
    final cachedBookings = await LocalDatabase.cacheGet('bookings');
    if (cachedBookings != null) _bookings = List<dynamic>.from(cachedBookings);
    final cachedPackages = await LocalDatabase.cacheGet('packages');
    if (cachedPackages != null) _packages = List<dynamic>.from(cachedPackages);
    final cachedRentals = await LocalDatabase.cacheGet('rentals');
    if (cachedRentals != null) _rentals = List<dynamic>.from(cachedRentals);
    final cachedNotifications = await LocalDatabase.cacheGet('notifications');
    if (cachedNotifications != null) {
      _notifications = List<dynamic>.from(cachedNotifications);
    }
    final cachedTodayArrivals = await LocalDatabase.cacheGet('today_arrivals');
    if (cachedTodayArrivals != null) {
      _todayArrivals = List<dynamic>.from(cachedTodayArrivals);
    }
    final cachedRecentBookings =
        await LocalDatabase.cacheGet('recent_bookings');
    if (cachedRecentBookings != null) {
      _recentBookings = List<dynamic>.from(cachedRecentBookings);
    }
    final cachedReschedule =
        await LocalDatabase.cacheGet('reschedule_requests');
    if (cachedReschedule != null) {
      _rescheduleRequests = List<dynamic>.from(cachedReschedule);
    }
    final cachedReviews = await LocalDatabase.cacheGet('reviews');
    if (cachedReviews != null) _reviews = List<dynamic>.from(cachedReviews);
    final cachedFacilities = await LocalDatabase.cacheGet('facilities');
    if (cachedFacilities != null) {
      _facilities = List<dynamic>.from(cachedFacilities);
    }
    final cachedSelectedFacilities =
        await LocalDatabase.cacheGet('selected_facilities');
    if (cachedSelectedFacilities != null) {
      _selectedFacilities = List<int>.from(cachedSelectedFacilities);
    }
    final cachedGallery = await LocalDatabase.cacheGet('gallery');
    if (cachedGallery != null) _gallery = List<dynamic>.from(cachedGallery);
    final cachedLowStock = await LocalDatabase.cacheGet('low_stock_rentals');
    if (cachedLowStock != null) {
      _lowStockRentals = List<dynamic>.from(cachedLowStock);
    }
    final cachedRecentReviews = await LocalDatabase.cacheGet('recent_reviews');
    if (cachedRecentReviews != null) {
      _recentReviews = List<dynamic>.from(cachedRecentReviews);
    }
    final cachedRevenue = await LocalDatabase.cacheGet('revenue_report');
    if (cachedRevenue != null) {
      _revenueReport = Map<String, dynamic>.from(cachedRevenue);
    }
  }

  Future<bool> login(String email, String password) async {
    _authErrorMessage = null;
    await checkConnectivity();
    try {
      final response = await _post(
        _parseUrl('$baseUrl/login'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({'email': email, 'password': password}),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        _token = data['data'] != null ? data['data']['token'] : data['token'];
        if (_token == null) {
          _authErrorMessage = 'Token tidak ditemukan dalam respon server.';
          return false;
        }

        await _secureStorage.write(key: 'auth_token', value: _token!);

        await fetchUserProfile();
        if (!isAuthorizedForApp) {
          _authErrorMessage =
              'Aplikasi ini hanya untuk admin dan operator basecamp. Role Anda: $_userRole';
          await _clearSession(clearAuthMessage: false);
          return false;
        }


        await fetchDashboardStats();
        await fetchPackages();
        await fetchRentalItems();
        await fetchNotifications();
        notifyListeners();
        return true;
      } else if (response.statusCode == 401) {
        _authErrorMessage = 'Email atau password salah.';
      } else if (response.statusCode == 429) {
        _authErrorMessage = 'Terlalu banyak percobaan login. Silakan coba lagi nanti.';
      } else {
        _authErrorMessage = 'Gagal terhubung ke server (Error ${response.statusCode}).';
      }
    } catch (e) {
      debugPrint("Login Error: $e");
      _authErrorMessage = 'Terjadi kesalahan: $e';
    }
    return false;
  }

  Future<void> logout() async {
    // Revoke token on backend first
    try {
      if (_token != null) {
        await _post(
          _parseUrl('$baseUrl/logout'),
          headers: {
            'Authorization': 'Bearer $_token',
            'Content-Type': 'application/json',
            'Accept': 'application/json',
          },
        );
      }
    } catch (e) {
      debugPrint('Logout backend call failed (non-fatal): $e');
    }
    await _clearSession();
  }

  Future<void> _clearSession({bool clearAuthMessage = true}) async {
    if (_pusher != null) {
      try {
        await _pusher!.disconnect();
      } catch (e) {
        debugPrint("Error disconnecting Pusher on logout: $e");
      }
      _pusher = null;
      _subscribedUserId = null;
    }
    _token = null;
    _userRole = null;
    _userName = null;
    _userProfile = null;
    _selectedBasecampId = null;
    _allBasecamps = [];
    if (clearAuthMessage) {
      _authErrorMessage = null;
    }
    _clearState();
    final prefs = await SharedPreferences.getInstance();
    await _secureStorage.delete(key: 'auth_token');
    await prefs.remove('user_role');
    await prefs.remove('user_name');
    await LocalDatabase.cacheClear();
    notifyListeners();
  }

  void _clearState() {
    _basecamp = {};
    _stats = {};
    _bookings = [];
    _packages = [];
    _rentals = [];
    _quotas = [];
    _todayArrivals = [];
    _recentBookings = [];
    _rescheduleRequests = [];
    _reviews = [];
    _notifications = [];
    _facilities = [];
    _selectedFacilities = [];
    _gallery = [];
    _lowStockRentals = [];
    _recentReviews = [];
    _revenueReport = {};
  }

  /// Fetch public platform settings (live tracking flag, etc).
  /// Public endpoint — runs without requiring the session to be valid.
  Future<void> fetchPlatformSettings() async {
    try {
      final response = await _get(
        _parseUrl('$baseUrl/settings'),
        headers: {'Accept': 'application/json'},
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final settings = data['data'] ?? data;
        _liveTrackingEnabled = (settings['live_tracking_enabled'] == true || settings['live_tracking_enabled'] == '1');
        notifyListeners();
      }
    } catch (e) {
      debugPrint("Platform Settings Fetch Error: $e");
    }
  }

  Future<bool> fetchUserProfile() async {
    try {
      final response = await _get(
        _parseUrl('$baseUrl/profile'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final user = data['data'] ?? data;
        final roleRaw = user['role'];
        _userRole = roleRaw is Map ? roleRaw['name'] : roleRaw?.toString();
        _userName = user['name'] ?? 'Admin';
        _userProfile = user;

        final prefs = await SharedPreferences.getInstance();
        if (_userRole != null) await prefs.setString('user_role', _userRole!);
        if (_userName != null) await prefs.setString('user_name', _userName!);

        notifyListeners();
        _sendDeviceTokenToBackend();
        return true;
      } else if (response.statusCode == 401) {
        // Token expired/revoked on server — only here do we log the user out
        await _clearSession(clearAuthMessage: false);
        _authErrorMessage = 'Sesi Anda telah berakhir. Silakan masuk kembali.';
        notifyListeners();
        return false;
      }
    } catch (e) {
      // Network error: keep the session so offline users are not logged out
      debugPrint("Profile Fetch Error: $e");
    }
    return true;
  }

  Future<void> _sendDeviceTokenToBackend() async {
    if (_token == null) return;

    final fcmToken = await FcmService.getFcmToken();
    if (fcmToken == null) return;

    try {
      await _post(
        Uri.parse('$baseUrl/devices/register-token'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({
          'fcm_token': fcmToken,
          'device_type':
              defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android',
        }),
      );
      debugPrint("FCM Token successfully registered to backend.");
    } catch (e) {
      debugPrint("Failed to register FCM Token to backend: $e");
    }
  }


  Future<void> fetchDashboardStats() async {
    if (_fetchingDashboard) return;
    _fetchingDashboard = true;
    try {
      String url = '$baseUrl/basecamp/dashboard';
      final response = await _get(
        _parseUrl(url),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        _basecamp = data['basecamp'] ?? {};
        _contacts = _basecamp;

        _stats = data['stats'] ?? {};
        _todayArrivals = data['today_arrivals'] ?? [];
        _recentBookings = data['recent_bookings'] ?? [];
        _facilities = data['facilities'] ?? [];
        _selectedFacilities = List<int>.from(data['selected_facilities'] ?? []);
        _gallery = data['gallery'] ?? [];
        _lowStockRentals = data['low_stock_rentals'] ?? [];
        _recentReviews = data['recent_reviews'] ?? [];

        // FIX: Timpa _allBasecamps jika backend mengirim daftar (super admin).
        // Backend mengembalikan null untuk operator/basecamp owner, jadi jangan
        // timpa dengan list kosong di kasus tersebut (agar dropdown tidak hilang).
        if (data['basecamps'] != null) {
          _allBasecamps = List<dynamic>.from(data['basecamps']);
        }

        await _cacheDashboardData(data);

        // 🚀 NATIVE PERFORMANCE: Pre-cache documents for today's arrivals
        _precacheArrivalDocuments();

        if (data['pusher'] != null &&
            data['pusher']['active'] == true &&
            data['user_id'] != null) {
          _initPusher(
            key: data['pusher']['key'],
            cluster: data['pusher']['cluster'],
            userId: data['user_id'],
          );
        }
        notifyListeners();
      }
    } catch (e) {
      debugPrint("API Error: $e");
    } finally {
      _fetchingDashboard = false;
    }
  }

  /// 🚀 NATIVE PERFORMANCE: Pre-fetch KTP and Health Certs for offline use
  void _precacheArrivalDocuments() {
    if (_todayArrivals.isEmpty) return;

    final snapshot = _todayArrivals
        .map((b) {
          final members = b['members'] as List? ?? [];
          final paths = members
              .expand((m) => [
                    m['ktp_path']?.toString(),
                    m['health_certificate_path']?.toString(),
                  ])
              .whereType<String>()
              .where((p) => p.isNotEmpty)
              .join('|');
          return '${b['uuid'] ?? b['id'] ?? ''}:$paths';
        })
        .join(';;');
    if (snapshot == _lastArrivalsSnapshot) return;
    _lastArrivalsSnapshot = snapshot;

    // Using simple microtask to not block UI
    Future.microtask(() {
      for (var b in _todayArrivals) {
        final members = b['members'] as List? ?? [];
        for (var m in members) {
          final ktp = m['ktp_path']?.toString();
          if (ktp != null && ktp.isNotEmpty) {
            _prewarmImage(ktp);
          }
          final health = m['health_certificate_path']?.toString();
          if (health != null && health.isNotEmpty) {
            _prewarmImage(health);
          }
        }
      }
    });
  }

  void _prewarmImage(String path) {
    final url = _formatImageUrl(path);
    if (url.isEmpty) return;

    // 🚀 NATIVE PERFORMANCE: Pre-cache image into system memory/disk cache
    try {
      final context = FcmService.navigatorKey.currentContext;
      if (context != null) {
        final isPrivate = url.contains('/api/v1/private-file/');
        final headers = isPrivate && _token != null
            ? {'Authorization': 'Bearer $_token'}
            : null;
        precacheImage(NetworkImage(url, headers: headers), context);
      }
    } catch (e) {
      debugPrint("Prewarm Error: $e");
    }
  }

  String _formatImageUrl(String? path) {
    if (path == null || path.trim().isEmpty) return '';
    var p = path.trim();
    if (p.startsWith('http')) return p;
    final cleanPath = p.startsWith('/') ? p.substring(1) : p;
    if (cleanPath.startsWith('ktp/') ||
        cleanPath.startsWith('health_certs/') ||
        cleanPath.startsWith('payment-proofs/') ||
        cleanPath.startsWith('proofs/')) {
      return '$serverBaseUrl/api/v1/private-file/$cleanPath';
    }
    return '$serverBaseUrl/storage/$cleanPath';
  }

  /// Public wrapper for [_formatImageUrl] — turns a raw path from the API
  /// (e.g. `proofs/xxx.webp`) into a fully-qualified URL, routing private
  /// files through `/api/v1/private-file/...`.
  String formatImageUrl(String? path) => _formatImageUrl(path);

  /// True when [url] points at a private-file endpoint (requires auth header).
  bool isPrivateFileUrl(String url) => url.contains('/api/v1/private-file/');

  Future<void> _cacheDashboardData(Map<String, dynamic> data) async {
    await Future.wait([
      LocalDatabase.cachePut('basecamp', data['basecamp'] ?? {}),
      LocalDatabase.cachePut('stats', data['stats'] ?? {}),
      LocalDatabase.cachePut('today_arrivals', data['today_arrivals'] ?? []),
      LocalDatabase.cachePut('recent_bookings', data['recent_bookings'] ?? []),
      LocalDatabase.cachePut('facilities', data['facilities'] ?? []),
      LocalDatabase.cachePut(
          'selected_facilities', data['selected_facilities'] ?? []),
      LocalDatabase.cachePut('gallery', data['gallery'] ?? []),
      LocalDatabase.cachePut(
          'low_stock_rentals', data['low_stock_rentals'] ?? []),
      LocalDatabase.cachePut('recent_reviews', data['recent_reviews'] ?? []),
    ]);
  }

  Future<void> fetchBookings() async {
    if (_fetchingBookings) return;
    _fetchingBookings = true;
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/bookings'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final raw = data['data'];
        _bookings = (raw is List) ? raw : [];
        await LocalDatabase.cachePut('bookings', _bookings);
        notifyListeners();
      }
    } catch (e) {
      debugPrint("API Error: $e");
      final cached = await LocalDatabase.cacheGet('bookings');
      if (cached != null && _bookings.isEmpty) {
        _bookings = List<dynamic>.from(cached);
        notifyListeners();
      }
    } finally {
      _fetchingBookings = false;
    }
  }

  Future<void> fetchRevenueReport() async {
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/revenue-report?page=1&per_page=10'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          _revenueReport = data['data'] ?? {};
          await LocalDatabase.cachePut('revenue_report', _revenueReport);
          notifyListeners();
        }
      }
    } catch (e) {
      debugPrint("API Error: $e");
      final cached = await LocalDatabase.cacheGet('revenue_report');
      if (cached != null) {
        _revenueReport = Map<String, dynamic>.from(cached);
        notifyListeners();
      }
    }
  }

  bool _isLoadingMoreRevenue = false;
  bool get isLoadingMoreRevenue => _isLoadingMoreRevenue;

  List<dynamic> get revenueRecords =>
      List<dynamic>.from(_revenueReport['records'] ?? const []);
  Map<String, dynamic> get revenuePagination =>
      Map<String, dynamic>.from(_revenueReport['pagination'] ?? const {});

  /// Muat halaman berikutnya dari riwayat transaksi dan tempelkan ke
  /// [_revenueReport] yang sudah ada (infinite scroll).
  Future<bool> fetchRevenueReportNextPage() async {
    if (_isLoadingMoreRevenue) return false;
    final pagination = revenuePagination;
    final current = int.tryParse(pagination['current_page']?.toString() ?? '1') ?? 1;
    final last = int.tryParse(pagination['last_page']?.toString() ?? '1') ?? 1;
    final hasMore = pagination['has_more'] == true || current < last;
    if (!hasMore) return false;

    _isLoadingMoreRevenue = true;
    notifyListeners();
    try {
      final next = current + 1;
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/revenue-report?page=$next&per_page=10'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          final pageData = data['data'] ?? {};
          final existing = List<dynamic>.from(_revenueReport['records'] ?? const []);
          final more = List<dynamic>.from(pageData['records'] ?? const []);
          _revenueReport['records'] = [...existing, ...more];
          _revenueReport['pagination'] = pageData['pagination'] ?? _revenueReport['pagination'];
          await LocalDatabase.cachePut('revenue_report', _revenueReport);
          notifyListeners();
          return true;
        }
      }
      return false;
    } catch (e) {
      debugPrint("API Error (next page): $e");
      return false;
    } finally {
      _isLoadingMoreRevenue = false;
      notifyListeners();
    }
  }

  Future<Map<String, dynamic>?> fetchBookingDetail(String uuid) async {
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/bookings/$uuid'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final b = data['booking'] as Map<String, dynamic>?;
        if (b == null) return null;
        final customer = data['customer'] as Map<String, dynamic>?;
        final package = data['package'] as Map<String, dynamic>?;
        final payment = data['payment'] as Map<String, dynamic>?;
        final members = data['members'] as List<dynamic>? ?? [];
        final rentals = data['rentals'] as List<dynamic>? ?? [];
        final tickets = data['tickets'] as List<dynamic>? ?? [];
        final result = {
          ...b,
          'customer_name': customer?['name'] ?? 'N/A',
          'customer_email': customer?['email'] ?? 'N/A',
          'customer_phone': customer?['phone'] ?? 'N/A',
          'package_name': package?['name'] ?? 'N/A',
          'participants_count': members.length,
          'basecamp': b['basecamp'] ?? _basecamp,
          'members': members,
          'rentals': rentals,
          'tickets': tickets,
          'payments': payment != null ? [payment] : [],
        };
        await LocalDatabase.cachePut('booking_detail_$uuid', result);
        return result;
      }
    } catch (e) {
      debugPrint("API Error: $e");
    }
    final fallback = await LocalDatabase.cacheGet('booking_detail_$uuid');
    if (fallback != null) return Map<String, dynamic>.from(fallback);
    return null;
  }

  Future<Map<String, dynamic>?> confirmBooking(String uuid) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/bookings/$uuid/confirm'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
      );
      final body = jsonDecode(response.body);
      if (response.statusCode == 200 && body['success'] == true) {
        // Trigger Haptic feedback for success
        HapticFeedback.vibrate();
        debugPrint("Booking confirmed successfully, triggering local notification...");

        await Future.wait([
          fetchDashboardStats(),
          fetchBookings(),
          fetchNotifications(),
        ]);

        await _showLocalNotification(
          title: 'Konfirmasi Berhasil',
          body: 'Pembayaran untuk booking #${body['booking']?['booking_code'] ?? uuid} telah diterbitkan.',
          payload: {'type': 'booking_confirmed', 'booking': body['booking']},
        );

        if (body['booking'] != null) {
          final mergedDetail = {
            ...body['booking'],
            'customer_name': body['customer']?['name'] ?? 'N/A',
            'customer_email': body['customer']?['email'] ?? 'N/A',
            'customer_phone': body['customer']?['phone'] ?? 'N/A',
            'package_name': body['package']?['name'] ?? 'N/A',
            'participants_count':
                (body['members'] as List<dynamic>? ?? []).length,
            'members': body['members'] ?? [],
            'rentals': body['rentals'] ?? [],
            'tickets': body['tickets'] ?? [],
            'payments': body['payment'] != null ? [body['payment']] : [],
          };
          await LocalDatabase.cachePut('booking_detail_$uuid', mergedDetail);
        }
      } else {
        debugPrint("Confirm Booking failed: ${response.statusCode} - ${response.body}");
      }
      return body;
    } catch (e) {
      debugPrint("Confirm Booking Error: $e");
      return {'success': false, 'message': 'Koneksi ke server gagal.'};
    }
  }

  Future<Map<String, dynamic>?> rejectBooking(
      String uuid, String reason) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/bookings/$uuid/reject'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({'rejection_reason': reason}),
      );
      final body = jsonDecode(response.body);
      if (response.statusCode == 200 && body['success'] == true) {
        await Future.wait([
          fetchDashboardStats(),
          fetchBookings(),
          fetchNotifications(),
        ]);
        await _showLocalNotification(
          title: 'Booking ditolak',
          body: body['message'] ?? 'Booking berhasil ditolak.',
          payload: {'type': 'booking_rejected'},
        );
      }
      return body;
    } catch (e) {
      debugPrint("Reject Booking Error: $e");
      return {'success': false, 'message': 'Koneksi ke server gagal.'};
    }
  }

  Future<Map<String, dynamic>?> sendInvoice(String uuid) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/bookings/$uuid/send-invoice'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
      );
      final body = jsonDecode(response.body);
      if (response.statusCode == 200 && body['success'] == true) {
        await _showLocalNotification(
          title: 'Invoice terkirim',
          body: body['message'] ?? 'Invoice berhasil dikirim.',
          payload: {'type': 'invoice_sent'},
        );
      }
      return body;
    } catch (e) {
      debugPrint("Send Invoice Error: $e");
      return {'success': false, 'message': 'Koneksi ke server gagal.'};
    }
  }

  Future<Map<String, dynamic>?> sendTicket(String uuid) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/bookings/$uuid/send-ticket'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
      );
      final body = jsonDecode(response.body);
      if (response.statusCode == 200 && body['success'] == true) {
        await _showLocalNotification(
          title: 'E-Tiket terkirim',
          body: body['message'] ?? 'Informasi tiket berhasil dikirim.',
          payload: {'type': 'ticket_sent'},
        );
      }
      return body;
    } catch (e) {
      debugPrint("Send Ticket Error: $e");
      return {'success': false, 'message': 'Koneksi ke server gagal.'};
    }
  }

  Future<Map<String, dynamic>?> checkInTicket(String ticketCode) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/ticket/check-in'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({'ticket_code': ticketCode}),
      );
      if (response.statusCode == 200) {
        unawaited(_refreshAfterCheckIn());
        await _showLocalNotification(
          title: 'Tiket berhasil dicek',
          body: 'Status tiket berhasil diperbarui.',
          payload: {'type': 'ticket_checked_in', 'ticket_code': ticketCode},
        );
      }
      return jsonDecode(response.body);
    } catch (e) {
      debugPrint("Check-in Error: $e");
      return {'success': false, 'message': 'Koneksi ke server gagal.'};
    }
  }

  Future<Map<String, dynamic>?> groupCheckIn(String uuid) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/bookings/$uuid/check-in-group'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
      );
      final body = jsonDecode(response.body);
      if (response.statusCode == 200 && body['success'] == true) {
        unawaited(_refreshAfterCheckIn());
      }
      return body;
    } catch (e) {
      debugPrint("Group Check-in Error: $e");
      return {'success': false, 'message': 'Koneksi ke server gagal.'};
    }
  }

  Future<void> _refreshAfterCheckIn() async {
    try {
      await Future.wait([
        fetchDashboardStats(),
        fetchBookings(),
        fetchNotifications(),
      ]);
    } catch (e) {
      debugPrint("Check-in refresh error: $e");
    }
  }

  Future<void> _showLocalNotification({
    required String title,
    required String body,
    Map<String, dynamic>? payload,
  }) async {
    try {
      await AppNotificationService.showLocalNotification(
        title: title,
        body: body,
        payload: payload ?? {'title': title, 'message': body},
      );
    } catch (e) {
      debugPrint('Local notification error: $e');
    }
  }

  Future<void> updateRentalStock(int id, int newStock) async {
    final idx = _rentals.indexWhere((r) => r['id'] == id);
    if (idx != -1) {
      _rentals[idx]['stock'] = newStock;
      notifyListeners();
    }

    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/rental-items/$id/update-stock'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({'stock': newStock}),
      );
      if (response.statusCode < 200 || response.statusCode >= 300) {
        await fetchRentalItems(); // rollback
      }
    } catch (e) {
      debugPrint("API Error: $e");
      await fetchRentalItems(); // rollback on failure
    }
  }

  Future<bool> fetchQuotas() async {
    if (_fetchingQuotas) return false;
    _fetchingQuotas = true;
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/quota'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        if (body['success'] == true && body['quotas'] != null) {
          _quotas = List<Map<String, dynamic>>.from(body['quotas']);
          notifyListeners();
          return true;
        }
      } else {
        final body = jsonDecode(response.body);
        final msg = body['message'] ?? body['error'] ?? 'Gagal memuat kuota (${response.statusCode})';
        throw Exception(msg);
      }
    } catch (e) {
      debugPrint("Fetch Quotas Error: $e");
      _fetchingQuotas = false;
      rethrow;
    }
    _fetchingQuotas = false;
    return false;
  }

  Future<Map<String, dynamic>?> fetchTnggpQuota() async {
    try {
      final response = await _get(
        _parseUrl('$baseUrl/tnggp-quota'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      ).timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      }
    } catch (e) {
      debugPrint('Fetch TNGGP Quota Error: $e');
    }
    return null;
  }

  Future<void> updateQuota(String date, int limit) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/quota/update'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({'date': date, 'quota_limit': limit}),
      );
      if (response.statusCode == 200) {
        await fetchQuotas();
        await fetchDashboardStats();
      } else {
        final body = jsonDecode(response.body);
        // Collect validation errors if any
        if (body['errors'] != null) {
          final errors = body['errors'] as Map<String, dynamic>;
          final msgs = errors.values
              .map((v) => (v is List) ? v.join(', ') : v.toString())
              .join('\n');
          throw Exception(msgs);
        }
        final msg = body['message'] ?? body['error'] ?? 'Gagal menyimpan kuota (${response.statusCode})';
        throw Exception(msg);
      }
    } catch (e) {
      debugPrint("Update Quota Error: $e");
      rethrow;
    }
  }

  Future<void> togglePackage(int id) async {
    final idx = _packages.indexWhere((p) => p['id'] == id);
    if (idx != -1) {
      _packages[idx]['is_active'] = !_packages[idx]['is_active'];
      notifyListeners();
    }

    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/packages/$id/toggle-active'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode < 200 || response.statusCode >= 300) {
        await fetchPackages(); // rollback
      }
    } catch (e) {
      debugPrint("API Error: $e");
      await fetchPackages(); // rollback
    }
  }

  Future<void> updatePackagePrice(int id, double originalPrice) async {
    final idx = _packages.indexWhere((p) => p['id'] == id);
    if (idx != -1) {
      _packages[idx]['original_price'] = originalPrice;
      _packages[idx]['price'] = originalPrice;
      notifyListeners();
    }

    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/packages/$id/update-price'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({'original_price': originalPrice}),
      );
      if (response.statusCode < 200 || response.statusCode >= 300) {
        await fetchPackages(); // rollback
      }
    } catch (e) {
      debugPrint("API Error: $e");
      await fetchPackages(); // rollback
    }
  }

  Future<bool> addPackage({
    required String name,
    required String type,
    required double originalPrice,
    double? markupPrice,
    required int minParticipants,
    required int maxParticipants,
    required String description,
    List<int>? facilityIds,
  }) async {
    try {
      final body = <String, dynamic>{
        'name': name,
        'type': type,
        'original_price': originalPrice,
        'price': markupPrice ?? originalPrice,
        'min_participants': minParticipants,
        'max_participants': maxParticipants,
        'description': description,
      };
      if (facilityIds != null && facilityIds.isNotEmpty) {
        body['facilities'] = facilityIds;
      }
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/packages/store'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode(body),
      );
      if (response.statusCode >= 200 && response.statusCode < 300) {
        await fetchPackages();
        await _showLocalNotification(
          title: 'Paket ditambahkan',
          body: 'Paket berhasil ditambahkan.',
          payload: {'type': 'package_created', 'name': name},
        );
        return true;
      }
      debugPrint("addPackage HTTP ${response.statusCode}: ${response.body}");
      return false;
    } catch (e) {
      debugPrint("API Error: $e");
      return false;
    }
  }

  Future<bool> updatePackage({
    required int id,
    required String name,
    required String type,
    required double originalPrice,
    double? markupPrice,
    required int minParticipants,
    required int maxParticipants,
    required String description,
    List<int>? facilityIds,
  }) async {
    try {
      final body = <String, dynamic>{
        'name': name,
        'type': type,
        'original_price': originalPrice,
        'price': markupPrice ?? originalPrice,
        'min_participants': minParticipants,
        'max_participants': maxParticipants,
        'description': description,
      };
      if (facilityIds != null && facilityIds.isNotEmpty) {
        body['facilities'] = facilityIds;
      }
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/packages/$id/update'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode(body),
      );
      if (response.statusCode >= 200 && response.statusCode < 300) {
        await fetchPackages();
        await _showLocalNotification(
          title: 'Paket diperbarui',
          body: 'Paket berhasil diperbarui.',
          payload: {'type': 'package_updated', 'id': id},
        );
        return true;
      }
      debugPrint("updatePackage HTTP ${response.statusCode}: ${response.body}");
      return false;
    } catch (e) {
      debugPrint("API Error: $e");
      return false;
    }
  }

  Future<void> deletePackage(int id) async {
    _packages.removeWhere((p) => p['id'] == id);
    await LocalDatabase.cachePut('packages', _packages);
    notifyListeners();
    try {
      await _post(
        _parseUrl('$baseUrl/basecamp/packages/$id/delete'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      await fetchPackages();
      await _showLocalNotification(
        title: 'Paket dihapus',
        body: 'Paket berhasil dihapus.',
        payload: {'type': 'package_deleted', 'id': id},
      );
    } catch (e) {
      debugPrint("API Error: $e");
      await LocalDatabase.addMutation('delete_package',
          'basecamp/packages/$id/delete', method: 'POST');
    }
  }

  Future<void> updateProfile({
    required String description,
    required String address,
    String? phoneOwner,
    required String whatsapp,
    required String email,
    required String website,
    required String googleMapsUrl,
    double? latitude,
    double? longitude,
    String? bankName,
    String? accountNumber,
    String? accountHolder,
    String? logoPath,
    String? coverImagePath,
    bool? isGalleryActive,
    bool? isWhatsappActive,
    bool? isEmailActive,
    bool? isWebsiteActive,
    List<int>? facilityIds,
    List<String>? newGalleryPaths,
  }) async {
    try {
      final uri = _parseUrl('$baseUrl/basecamp/profile/update');
      final request = http.MultipartRequest('POST', uri);

      request.headers.addAll({
        'Authorization': 'Bearer $_token',
        'Accept': 'application/json',
      });

      request.fields.addAll({
        'description': description,
        'address': address,
        'phone_owner': phoneOwner ?? '',
        'whatsapp': whatsapp,
        'email': email,
        'website': website,
        'google_maps_url': googleMapsUrl,
        'latitude': latitude != null ? latitude.toString() : '',
        'longitude': longitude != null ? longitude.toString() : '',
        'is_gallery_active': (isGalleryActive == true) ? '1' : '0',
        'is_whatsapp_active': (isWhatsappActive == true) ? '1' : '0',
        'is_email_active': (isEmailActive == true) ? '1' : '0',
        'is_website_active': (isWebsiteActive == true) ? '1' : '0',
        'bank_name': bankName ?? '',
        'account_number': accountNumber ?? '',
        'account_holder': accountHolder ?? '',
      });

      if (facilityIds != null) {
        request.fields['facilities'] = facilityIds.join(',');
      }

      if (newGalleryPaths != null) {
        for (var i = 0; i < newGalleryPaths.length; i++) {
          request.files.add(await http.MultipartFile.fromPath(
              'gallery_photos[$i]', newGalleryPaths[i]));
        }
      }

      if (logoPath != null) {
        request.files.add(await http.MultipartFile.fromPath('logo', logoPath));
      }

      if (coverImagePath != null) {
        request.files.add(
            await http.MultipartFile.fromPath('cover_image', coverImagePath));
      }

      final streamedResponse = await request.send();
      final response = await http.Response.fromStream(streamedResponse);

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          _basecamp = data['basecamp'] ?? {};
          _selectedFacilities =
              List<int>.from(data['selected_facilities'] ?? []);
          _gallery = data['gallery'] ?? [];
          notifyListeners();
          await _showLocalNotification(
            title: 'Profil diperbarui',
            body: 'Data basecamp berhasil diperbarui.',
            payload: {'type': 'profile_updated'},
          );
        } else {
          throw Exception(data['message'] ?? 'Gagal memperbarui profil');
        }
      } else {
        throw Exception('Server error: ${response.statusCode}');
      }
    } catch (e) {
      debugPrint("API Error: $e");
      await LocalDatabase.addMutation(
        'update_profile',
        'basecamp/profile/update',
        body: {
          'description': description,
          'address': address,
          'whatsapp': whatsapp,
          'email': email,
          'website': website,
          'google_maps_url': googleMapsUrl,
          'is_gallery_active': (isGalleryActive == true) ? '1' : '0',
        },
      );
      rethrow;
    }
  }

  Future<bool> deleteGalleryPhoto(int photoId) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/profile/gallery/$photoId/delete'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          _gallery.removeWhere((p) => p['id'] == photoId);
          notifyListeners();
          return true;
        }
      }
    } catch (e) {
      debugPrint("deleteGalleryPhoto Error: $e");
    }
    return false;
  }

  Future<void> _initPusher({
    required String key,
    required String cluster,
    required int userId,
  }) async {
    if (_subscribedUserId == userId && _pusher != null) {
      return;
    }

    try {
      if (_pusher != null) {
        await _pusher!.disconnect();
      }

      _pusher = PusherChannelsFlutter.getInstance();
      await _pusher!.init(
        apiKey: key,
        cluster: cluster,
        onConnectionStateChange: (currentState, previousState) {
          debugPrint("Pusher State: $previousState → $currentState");
          // If disconnected unexpectedly, do a data refresh
          if (currentState == 'DISCONNECTED' && previousState == 'CONNECTED') {
            fetchDashboardStats();
            fetchBookings();
            fetchNotifications();
          }
        },
        onError: (message, code, error) {
          debugPrint("Pusher Error [$code]: $message — $error");
        },
        onEvent: (PusherEvent event) {
          debugPrint(
              "Pusher Event: channel=${event.channelName} event=${event.eventName}");
          // Handle Laravel broadcast events (wrapped in 'data' key)
          _handlePusherEvent(event.eventName, event.data ?? '{}');
        },
        onAuthorizer: (channelName, socketId, options) async {
          try {
            final authResponse = await _post(
              _parseUrl('$baseUrl/broadcasting/auth'),
              headers: {
                'Authorization': 'Bearer $_token',
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
              },
              body: {
                'socket_id': socketId,
                'channel_name': channelName,
              },
            );

            if (authResponse.statusCode == 200) {
              return jsonDecode(authResponse.body);
            } else {
              debugPrint(
                  "Pusher Auth failed: ${authResponse.statusCode} — ${authResponse.body}");
              return null;
            }
          } catch (e) {
            debugPrint("Pusher Auth connection error: $e");
            return null;
          }
        },
      );

      await _pusher!.subscribe(channelName: 'private-user.$userId');
      await _pusher!.connect();
      _subscribedUserId = userId;
      debugPrint("Pusher connected & subscribed to private-user.$userId");
    } catch (e) {
      debugPrint("Pusher initialization failed: $e");
      // Fallback: fetch data once even if Pusher fails
      await fetchDashboardStats();
      await fetchNotifications();
    }
  }

  void _handlePusherEvent(String eventName, String rawData) {
    try {
      if (rawData.isEmpty) return;
      Map<String, dynamic> outer = jsonDecode(rawData);
      Map<String, dynamic> payload = outer;
      if (outer.containsKey('data') && outer['data'] is Map) {
        payload = Map<String, dynamic>.from(outer['data']);
      }

      // Supported event names from Laravel NotificationSent / custom events
      const notifEvents = [
        'notification.received',
        'App\\Events\\NotificationSent',
        'Illuminate\\Notifications\\Events\\BroadcastNotificationCreated',
        'booking.status.updated',
        'payment.confirmed',
        'checkin.completed',
      ];

      if (notifEvents.any(
          (e) => eventName.contains(e.split('\\').last) || eventName == e)) {
        final title = payload['title'] ?? payload['type'] ?? 'Notifikasi Baru';
        final message = payload['message'] ??
            payload['body'] ??
            payload['data']?['message'] ??
            'Ada pembaruan';
        _lastNotificationAlert = message.toString();

        fetchDashboardStats();
        fetchBookings();
        fetchRescheduleRequests();
        fetchNotifications();

        _showLocalNotification(
          title: title.toString(),
          body: message.toString(),
          payload: payload,
        );
        notifyListeners();
      }
    } catch (e) {
      debugPrint("Error handling Pusher event '$eventName': $e");
    }
  }

  Future<void> fetchRescheduleRequests() async {
    if (_fetchingReschedule) return;
    _fetchingReschedule = true;
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/reschedule-requests'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        _rescheduleRequests = data['data'] ?? [];
        await LocalDatabase.cachePut(
            'reschedule_requests', _rescheduleRequests);
        notifyListeners();
      }
    } catch (e) {
      debugPrint("API Error: $e");
    } finally {
      _fetchingReschedule = false;
    }
  }

  Future<void> fetchPackages() async {
    if (_fetchingPackages) return;
    _fetchingPackages = true;
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/packages'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        _packages = data['packages'] ?? [];
        await LocalDatabase.cachePut('packages', _packages);
        notifyListeners();
      }
    } catch (e) {
      debugPrint("API Error: $e");
      final cached = await LocalDatabase.cacheGet('packages');
      if (cached != null && _packages.isEmpty) {
        _packages = List<dynamic>.from(cached);
        notifyListeners();
      }
    } finally {
      _fetchingPackages = false;
    }
  }

  Future<void> fetchRentalItems() async {
    if (_fetchingRentals) return;
    _fetchingRentals = true;
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/rental-items'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        _rentals = data['data'] ?? data['rental_items'] ?? [];
        await LocalDatabase.cachePut('rentals', _rentals);
        notifyListeners();
      }
    } catch (e) {
      debugPrint("API Error: $e");
      final cached = await LocalDatabase.cacheGet('rentals');
      if (cached != null && _rentals.isEmpty) {
        _rentals = List<dynamic>.from(cached);
        notifyListeners();
      }
    } finally {
      _fetchingRentals = false;
    }
  }

  Future<bool> approveReschedule(String uuid) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/reschedule-requests/$uuid/approve'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        await fetchRescheduleRequests();
        await fetchDashboardStats();
        return true;
      }
    } catch (e) {
      debugPrint("API Error: $e");
    }
    return false;
  }

  Future<bool> rejectReschedule(String uuid) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/reschedule-requests/$uuid/reject'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        await fetchRescheduleRequests();
        return true;
      }
    } catch (e) {
      debugPrint("API Error: $e");
    }
    return false;
  }

  Future<void> fetchReviews() async {
    if (_fetchingReviews) return;
    _fetchingReviews = true;
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/reviews'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        _reviews = data['data'] ?? [];
        await LocalDatabase.cachePut('reviews', _reviews);
        notifyListeners();
      }
    } catch (e) {
      debugPrint("API Error: $e");
    } finally {
      _fetchingReviews = false;
    }
  }

  Future<bool> replyReview(int id, String replyText) async {
    final idx = _reviews.indexWhere((r) => r['id'] == id);
    if (idx != -1) {
      _reviews[idx]['reply'] = replyText;
      notifyListeners();
    }
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/reviews/$id/reply'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({'reply': replyText}),
      );
      if (response.statusCode != 200) {
        await fetchReviews(); // rollback
        return false;
      }
      return true;
    } catch (e) {
      debugPrint("API Error: $e");
      await fetchReviews(); // rollback
    }
    return false;
  }

  Future<bool> createRentalItem(
      String name, String desc, double price, int stock,
      {String? imagePath, bool isActive = true}) async {
    try {
      final uri = _parseUrl('$baseUrl/basecamp/rental-items/store');
      final request = http.MultipartRequest('POST', uri)
        ..headers['Authorization'] = 'Bearer $_token'
        ..headers['Accept'] = 'application/json'
        ..fields['name'] = name
        ..fields['description'] = desc
        ..fields['price_per_day'] = price.toString()
        ..fields['stock'] = stock.toString()
        ..fields['is_active'] = isActive ? '1' : '0';

      if (imagePath != null) {
        request.files
            .add(await http.MultipartFile.fromPath('cover_image', imagePath));
      }

      final streamed = await request.send();
      final response = await http.Response.fromStream(streamed);

      if (response.statusCode == 201) {
        final data = jsonDecode(response.body);
        _rentals.add(data['data']);
        await fetchRentalItems();
        await _showLocalNotification(
          title: 'Item sewa ditambahkan',
          body: 'Item sewa berhasil ditambahkan ke daftar.',
          payload: {'type': 'rental_created', 'item': data['data']},
        );
        return true;
      }
    } catch (e) {
      debugPrint("API Error: $e");
    }
    return false;
  }

  Future<bool> updateRentalItem(
      int id, String name, String desc, double price, int stock,
      {String? imagePath, bool isActive = true}) async {
    final idx = _rentals.indexWhere((r) => r['id'] == id);
    if (idx != -1) {
      _rentals[idx]['name'] = name;
      _rentals[idx]['description'] = desc;
      _rentals[idx]['price_per_day'] = price;
      _rentals[idx]['stock'] = stock;
      _rentals[idx]['is_active'] = isActive ? 1 : 0;
      notifyListeners();
    }
    try {
      final uri = _parseUrl('$baseUrl/basecamp/rental-items/$id/update');
      final request = http.MultipartRequest('POST', uri)
        ..headers['Authorization'] = 'Bearer $_token'
        ..headers['Accept'] = 'application/json'
        ..fields['name'] = name
        ..fields['description'] = desc
        ..fields['price_per_day'] = price.toString()
        ..fields['stock'] = stock.toString()
        ..fields['is_active'] = isActive ? '1' : '0';

      if (imagePath != null) {
        request.files
            .add(await http.MultipartFile.fromPath('cover_image', imagePath));
      }

      final streamed = await request.send();
      final response = await http.Response.fromStream(streamed);

      if (response.statusCode == 200) {
        await fetchRentalItems();
        await _showLocalNotification(
          title: 'Item sewa diperbarui',
          body: 'Item sewa berhasil diperbarui.',
          payload: {'type': 'rental_updated', 'id': id},
        );
      } else {
        await fetchRentalItems(); // rollback
      }
      return response.statusCode == 200;
    } catch (e) {
      debugPrint("API Error: $e");
      await fetchRentalItems(); // rollback
    }
    return false;
  }

  Future<bool> deleteRentalItem(int id) async {
    final removed = _rentals.where((r) => r['id'] == id).toList();
    _rentals.removeWhere((r) => r['id'] == id);
    notifyListeners();
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/rental-items/$id/delete'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        await fetchRentalItems();
        await _showLocalNotification(
          title: 'Item sewa dihapus',
          body: 'Item sewa berhasil dihapus.',
          payload: {'type': 'rental_deleted', 'id': id},
        );
      } else {
        await fetchRentalItems(); // rollback
      }
      return response.statusCode == 200;
    } catch (e) {
      debugPrint("API Error: $e");
      if (removed.isNotEmpty) {
        _rentals.addAll(removed);
        notifyListeners();
      }
      await fetchRentalItems(); // rollback
    }
    return false;
  }

  Future<void> fetchNotifications() async {
    if (_fetchingNotifications) return;
    _fetchingNotifications = true;
    try {
      final response = await _get(
        _parseUrl('$baseUrl/basecamp/notifications'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        _notifications = data['notifications'] ?? [];
        await LocalDatabase.cachePut('notifications', _notifications);
        notifyListeners();
      }
    } catch (e) {
      debugPrint("fetchNotifications Error: $e");
      final cached = await LocalDatabase.cacheGet('notifications');
      if (cached != null && _notifications.isEmpty) {
        _notifications = List<dynamic>.from(cached);
        notifyListeners();
      }
    } finally {
      _fetchingNotifications = false;
    }
  }

  Future<void> markNotificationsAsRead() async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/notifications/mark-read'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      if (response.statusCode == 200) {
        for (var n in _notifications) {
          n['is_read'] = true;
        }
        notifyListeners();
      }
    } catch (e) {
      debugPrint("markNotificationsAsRead Error: $e");
    }
  }

  Future<void> markSingleNotificationAsRead(int notificationId) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/notifications/mark-read'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({
          'id': notificationId,
        }),
      );
      if (response.statusCode == 200) {
        final index = _notifications.indexWhere((n) => n['id'] == notificationId);
        if (index != -1) {
          _notifications[index]['is_read'] = true;
          notifyListeners();
        }
      }
    } catch (e) {
      debugPrint("markSingleNotificationAsRead Error: $e");
    }
  }

  Future<void> flushPendingMutations() async {
    final mutations = await LocalDatabase.getPendingMutations();
    if (mutations.isEmpty) return;
    for (final m in mutations) {
      try {
        final uri = _parseUrl('$baseUrl/${m['endpoint']}');
        final headers = {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json',
        };
        if (m['method'] == 'POST') {
          final body =
              m['body'] != null ? jsonDecode(m['body'] as String) : null;
          final response = await _post(
            uri,
            headers: {
              ...headers,
              if (body != null) 'Content-Type': 'application/json'
            },
            body: body != null ? jsonEncode(body) : null,
          );
          if (response.statusCode >= 200 && response.statusCode < 300) {
            await LocalDatabase.removeMutation(m['id'] as int);
          }
        }
      } catch (e) {
        debugPrint("Flush mutation ${m['id']} error: $e");
      }
    }
  }

  Future<Map<String, dynamic>> toggleOwnBasecamp() async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/basecamp/toggle-active'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json'
        },
      );
      final body = jsonDecode(response.body);
      if (response.statusCode == 200) {
        _basecamp['is_active'] = body['is_active'] ?? !(_basecamp['is_active'] == true);
        notifyListeners();
        return {'success': true, 'message': body['message'] ?? 'Status basecamp diperbarui.'};
      }
      return {'success': false, 'message': body['message'] ?? 'Gagal memperbarui status basecamp.'};
    } catch (e) {
      debugPrint("API Error toggleOwnBasecamp: $e");
      return {'success': false, 'message': 'Terjadi kesalahan koneksi.'};
    }
  }

  // ── User Profile Update (name, phone, password) ──

  Future<bool> updateUserProfile({
    String? name,
    String? phone,
    String? instagram,
    String? bankName,
    String? bankAccount,
    String? bankHolder,
  }) async {
    try {
      final body = <String, dynamic>{};
      if (name != null) body['name'] = name;
      if (phone != null) body['phone'] = phone;
      if (instagram != null) body['instagram'] = instagram;
      if (bankName != null) body['bank_name'] = bankName;
      if (bankAccount != null) body['bank_account'] = bankAccount;
      if (bankHolder != null) body['bank_holder'] = bankHolder;
      final response = await _post(
        _parseUrl('$baseUrl/profile/update'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode(body),
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        if (data['success'] == true) {
          _userName = data['data']?['name'] ?? name ?? _userName;
          notifyListeners();
          return true;
        }
      }
    } catch (e) {
      debugPrint("updateUserProfile Error: $e");
    }
    return false;
  }

  Future<bool> changePassword({
    required String currentPassword,
    required String newPassword,
    String? newPasswordConfirmation,
  }) async {
    try {
      final response = await _post(
        _parseUrl('$baseUrl/profile/password'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: jsonEncode({
          'current_password': currentPassword,
          'password': newPassword,
          'password_confirmation': newPasswordConfirmation ?? newPassword,
        }),
      );
      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        return data['success'] == true;
      }
      debugPrint("changePassword failed: ${response.statusCode} - ${response.body}");
    } catch (e) {
      debugPrint("changePassword Error: $e");
    }
    return false;
  }

  // ============================================================
  // LIVE GPS TRACKING
  // ============================================================

  Future<Map<String, dynamic>?> fetchTracking(String bookingUuid) async {
    if (_token == null) return null;
    try {
      final response = await _get(
        Uri.parse('$baseUrl/tracking/$bookingUuid'),
        headers: {
          'Authorization': 'Bearer $_token',
          'Accept': 'application/json',
        },
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body)['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Tracking Error: $e');
    }
    return null;
  }
}
