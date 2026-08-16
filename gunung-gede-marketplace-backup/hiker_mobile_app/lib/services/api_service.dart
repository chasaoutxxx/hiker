import 'dart:async';
import 'dart:convert';
import 'dart:math';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:pusher_channels_flutter/pusher_channels_flutter.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../core/utils/api_config.dart';
import '../core/utils/formatters.dart';
import 'app_notification_service.dart';
import 'fcm_service.dart';
import 'local_database.dart';
import '../core/icons/app_avatars.dart';
import '../core/models/cashback_model.dart';

String _generateIdempotencyKey() {
  final r = Random.secure();
  final bytes = List<int>.generate(16, (_) => r.nextInt(256));
  return '${DateTime.now().millisecondsSinceEpoch}-${bytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join()}';
}

class ApiService extends ChangeNotifier {
  // Injectable HTTP client + base URL (testing / staging via --dart-define).
  final http.Client _client;
  final String baseUrl;
  final _secureStorage = const FlutterSecureStorage();

  String? _token;
  bool _isLoading = false;
  bool _areArticlesLoading = false;
  Map<String, dynamic>? _userProfile;
  List<dynamic> _bookings = [];
  List<dynamic> _trails = [];
  List<dynamic> _basecamps = [];
  List<dynamic> _articles = [];
  List<dynamic> _packages = [];
  bool _isGoogleAuthActive = false;
  bool _otpWhatsappActive = false;
  String? _googleServerClientId;
  String? _bookingNotice;
  String? _formDocumentUrl;
  String? _pusherKey;
  String? _pusherCluster;
  String? _csWaNumber;
  Map<String, dynamic>? _cachedWeather;
  Map<String, dynamic>? _cachedTicker;
  List<dynamic> _cachedContacts = [];
  bool _isInitialized = false;
  int _unreadNotificationCount = 0;
  bool _isOffline = false;
  String _mountainStatus = 'open'; // 'open' | 'closed'
  bool _liveTrackingEnabled = true;
  bool _certificatesEnabled = true;
  bool _popupActive = false;
  String? _popupImage;
  int _cashbackBalance = 0;
  bool _cashbackActive = false;
  double _cashbackPercent = 0.0;
  int _cashbackMinWithdrawal = 50000;
  double _taxPercent = 1.0;
  bool _ppnActive = false;
  double _ppnPercent = 11.0;
  List<CashbackHistoryItem> _cashbackHistory = [];
  List<CashbackWithdrawalItem> _cashbackWithdrawals = [];

  PusherChannelsFlutter? _pusher;
  int? _subscribedUserId;
  Timer? _notificationPollTimer;

  Map<String, dynamic>? _paymentSettingsCache;
  DateTime? _paymentSettingsCachedAt;
  Future<Map<String, dynamic>?>? _paymentSettingsInFlight;
  bool _isAppBackgrounded = false;

  // Getters
  bool get isOffline => _isOffline;

  void setOffline(bool value) {
    if (_isOffline != value) {
      _isOffline = value;
      notifyListeners();
    }
  }

  String? get token => _token;
  bool get isLoggedIn => _token != null;
  bool get isLoading => _isLoading;
  bool get isInitialized => _isInitialized;
  bool get isGoogleAuthActive => _isGoogleAuthActive;
  bool get otpWhatsappActive => _otpWhatsappActive;
  String? get googleServerClientId => _googleServerClientId;
  String? get bookingNotice => _bookingNotice;
  double get taxPercent => _taxPercent;
  bool get ppnActive => _ppnActive;
  double get ppnPercent => _ppnPercent;
  String? get formDocumentUrl => _formDocumentUrl;
  String? get pusherKey => _pusherKey;
  String? get pusherCluster => _pusherCluster;
  String? get csWaNumber => _csWaNumber;
  Map<String, dynamic>? get userProfile => _userProfile;
  List<dynamic> get bookings => _bookings;
  List<dynamic> get trails => _trails;
  List<dynamic> get basecamps => _basecamps;
  List<dynamic> get articles => _articles;
  List<dynamic> get featuredPackages => _packages;
  bool get areArticlesLoading => _areArticlesLoading;
  int get unreadNotificationCount => _unreadNotificationCount;

  /// 'open' or 'closed' — global mountain status from admin settings
  String get mountainStatus => _mountainStatus;
  bool get isMountainOpen => _mountainStatus == 'open';
  bool get liveTrackingEnabled => _liveTrackingEnabled;
  bool get certificatesEnabled => _certificatesEnabled;
  bool get popupActive => _popupActive;
  String? get popupImage => _popupImage;

  // Cashback Getters
  int get cashbackBalance => _cashbackBalance;
  bool get cashbackActive => _cashbackActive;
  double get cashbackPercent => _cashbackPercent;
  int get cashbackMinWithdrawal => _cashbackMinWithdrawal;
  List<CashbackHistoryItem> get cashbackHistory => _cashbackHistory;
  List<CashbackWithdrawalItem> get cashbackWithdrawals => _cashbackWithdrawals;

  String get userName => _userProfile?['name'] ?? 'Pendaki';
  String get userEmail => _userProfile?['email'] ?? '';
  String get userGender =>
      (_userProfile?['gender'] ?? 'L').toString().toUpperCase();
  String get userAvatarAsset =>
      (userGender == 'P') ? AppAvatars.pendakiWanita : AppAvatars.pendakiPria;

  String _extractBookingStatus(dynamic b) {
    if (b == null) return '';
    if (b is Map) return (b['status'] ?? '').toString();
    try { return (b.status ?? '').toString(); } catch (_) {}
    return '';
  }

  List<dynamic> get pendingBookings => _bookings
      .where((b) => _extractBookingStatus(b) == 'pending' || _extractBookingStatus(b) == 'unpaid')
      .toList();

  List<dynamic> get verifyingBookings => _bookings
      .where(
        (b) =>
            _extractBookingStatus(b) == 'menunggu_konfirmasi' ||
            _extractBookingStatus(b) == 'waiting_verification',
      )
      .toList();

  List<dynamic> get activeBookings => _bookings
      .where(
        (b) =>
            _extractBookingStatus(b) == 'confirmed' ||
            _extractBookingStatus(b) == 'lunas' ||
            _extractBookingStatus(b) == 'checked_in',
      )
      .toList();

  List<dynamic> get completedBookings => _bookings
      .where(
        (b) =>
            _extractBookingStatus(b) == 'completed' ||
            _extractBookingStatus(b) == 'cancelled' ||
            _extractBookingStatus(b) == 'rejected',
      )
      .toList();

  Map<String, String> get _authHeaders => {
    'Authorization': 'Bearer $_token',
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'User-Agent': 'GedeBooking/1.0.0',
  };

  Map<String, String> get _publicHeaders => {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'User-Agent': 'GedeBooking/1.0.0',
  };

  Map<String, String> get authHeaders => _authHeaders;

  // 🚀 PERFORMANCE: Lightweight constructor - no async work here!
  ApiService({http.Client? client, String? baseUrl})
      : _client = client ?? http.Client(),
        baseUrl = baseUrl ?? ApiConfig.baseUrl {
    // Initialize asynchronously after construction
    _initialize();
  }

  Future<void> _saveCache(String key, String data) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('api_cache_$key', data);
    } catch (_) {}
  }

  Future<String?> _getCache(String key) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      return prefs.getString('api_cache_$key');
    } catch (_) {
      return null;
    }
  }

  Future<http.Response> _httpGetWithRetry(
    Uri uri, {
    Map<String, String>? headers,
    int maxRetries = 2,
  }) async {
    for (int i = 0; i <= maxRetries; i++) {
      try {
        return await _client
            .get(uri, headers: headers)
            .timeout(const Duration(seconds: 25));
      } catch (e) {
        if (i == maxRetries) rethrow;
        await Future.delayed(Duration(milliseconds: 500 * (i + 1)));
      }
    }
    throw Exception('Unreachable');
  }

  Future<http.Response> _httpPostWithRetry(
    Uri uri, {
    Map<String, String>? headers,
    Object? body,
    int maxRetries = 2,
  }) async {
    for (int i = 0; i <= maxRetries; i++) {
      try {
        return await _client
            .post(uri, headers: headers, body: body)
            .timeout(const Duration(seconds: 15));
      } catch (e) {
        if (i == maxRetries) rethrow;
        await Future.delayed(Duration(seconds: 1 << i));
      }
    }
    throw Exception('Unreachable');
  }

  // 🚀 PERFORMANCE: Separate initialization method for async operations
  Future<void> _initialize() async {
    await _initializeLocalDatabase();
    await _loadSavedToken();
    // Fetch settings in parallel (non-blocking)
    fetchAuthSettings();
    fetchPlatformSettings();
  }

  // ============================================================
  // AUTH
  // ============================================================

  Future<void> _loadSavedToken() async {
    // Defensive: secure storage/platform failures must not crash the app
    // (and keeps ApiService constructible in tests with mocked storage).
    try {
      _token = await _secureStorage.read(key: 'hiker_auth_token');
    } catch (e) {
      debugPrint('Load Saved Token Error: $e');
      _token = null;
    }
    if (_token != null) {
      // Load profile from cache first (instant), then fire API refresh in background
      try {
        final cachedProfile = await LocalDatabaseService.instance.getProfile();
        if (cachedProfile != null) {
          _userProfile = cachedProfile;
          notifyListeners();
        }
      } catch (_) {}
      fetchProfile();
    }
    _isInitialized = true;
    _startNotificationPolling();
    notifyListeners();
  }

  void _startNotificationPolling() {
    _notificationPollTimer?.cancel();
    _notificationPollTimer = Timer.periodic(const Duration(seconds: 120), (_) {
      if (!_isAppBackgrounded) {
        fetchUnreadNotificationCount();
      }
    });
  }

  void stopNotificationPolling() {
    _notificationPollTimer?.cancel();
    _notificationPollTimer = null;
  }

  /// Pause background polls while app is backgrounded (battery/network savings).
  void setAppBackgrounded(bool backgrounded) {
    if (_isAppBackgrounded == backgrounded) {
      return;
    }
    _isAppBackgrounded = backgrounded;
    if (backgrounded) {
      fetchUnreadNotificationCount();
    }
  }

  Future<void> fetchAuthSettings() async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/auth/settings'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        _isGoogleAuthActive = data['google_auth_active'] == true;
        _otpWhatsappActive = data['otp_whatsapp_active'] == true;
        _googleServerClientId = data['google_server_client_id'];
        _bookingNotice = data['booking_notice'];
        _formDocumentUrl = data['form_document_url'];
        _pusherKey = data['pusher_app_key'];
        _pusherCluster = data['pusher_app_cluster'];
        _csWaNumber = data['cs_wa_number'];
        notifyListeners();
      }
    } catch (e) {
      debugPrint('Fetch Auth Settings Error: $e');
    }
  }

  /// Fetch global platform settings including mountain_status.
  Future<void> fetchPlatformSettings() async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/settings'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        final status = data['mountain_status']?.toString() ?? 'open';
        _mountainStatus = status;
        _liveTrackingEnabled =
            (data['live_tracking_enabled'] == true ||
            data['live_tracking_enabled'] == '1');
        _certificatesEnabled =
            (data['certificates_enabled'] == true ||
            data['certificates_enabled'] == '1');
        _popupActive = (data['popup_active'] == true || data['popup_active'] == '1');
        _popupImage = data['popup_image']?.toString();
        _taxPercent = SafeParser.parseDouble(data['tax_percent'], 1.0);
        _ppnActive = (data['ppn_active'] == true || data['ppn_active'] == '1');
        _ppnPercent = SafeParser.parseDouble(data['ppn_percent'], 11.0);
        notifyListeners();
      }
    } catch (e) {
      debugPrint('Fetch Platform Settings Error: $e');
    }
  }

  Future<Map<String, dynamic>> loginWithGoogle({
    required String email,
    required String name,
    String? googleId,
    String? idToken,
  }) async {
    _isLoading = true;
    notifyListeners();

    try {
      final payload = <String, dynamic>{'email': email, 'name': name};
      if (googleId != null) payload['google_id'] = googleId;
      if (idToken != null) payload['id_token'] = idToken;

      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/google-login'),
        headers: _publicHeaders,
        body: jsonEncode(payload),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        _token = body['data']?['token'] ?? body['token'];
        if (_token != null) {
          await _secureStorage.write(key: 'hiker_auth_token', value: _token!);
          await fetchProfile();
          await fetchBookings(force: true);
          _isLoading = false;
          notifyListeners();
          return {'success': true, 'message': 'Login Google berhasil'};
        }
      }

      _isLoading = false;
      notifyListeners();
      return {
        'success': false,
        'message': body['message'] ?? 'Login Google gagal',
      };
    } catch (e) {
      debugPrint('Google Login Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> login(
    String email,
    String password, {
    String? recaptchaToken,
  }) async {
    _isLoading = true;
    notifyListeners();

    try {
      final bodyMap = <String, dynamic>{'email': email, 'password': password};
      if (recaptchaToken != null) bodyMap['recaptcha_token'] = recaptchaToken;

      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/login'),
        headers: _publicHeaders,
        body: jsonEncode(bodyMap),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        _token = body['data']?['token'] ?? body['token'];
        if (_token != null) {
          await _secureStorage.write(key: 'hiker_auth_token', value: _token!);
          await fetchProfile();
          await fetchBookings(force: true);
          _isLoading = false;
          notifyListeners();
          return {'success': true, 'message': 'Login berhasil'};
        }
      }

      _isLoading = false;
      notifyListeners();
      return {
        'success': false,
        'message': body['message'] ?? 'Email atau password salah',
      };
    } catch (e) {
      debugPrint('Login Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
    String? referralCode,
    String? recaptchaToken,
  }) async {
    _isLoading = true;
    notifyListeners();

    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/register'),
        headers: _publicHeaders,
        body: jsonEncode({
          'name': name,
          'email': email,
          'phone': phone,
          'password': password,
          'password_confirmation': passwordConfirmation,
          if (referralCode != null && referralCode.trim().isNotEmpty)
            'referral_code': referralCode.trim(),
          if (recaptchaToken != null) 'recaptcha_token': recaptchaToken,
        }),
      );

      final body = jsonDecode(response.body);

      _isLoading = false;
      notifyListeners();

      if (response.statusCode == 201 || response.statusCode == 200) {
        final data = body['data'] as Map<String, dynamic>?;
        final requiresOtp = data?['requires_otp'] == true;

        if (requiresOtp) {
          return {
            'success': true,
            'requires_otp': true,
            'email': data!['email'],
            'message':
                body['message'] ??
                'Registrasi berhasil. Verifikasi WhatsApp Anda.',
          };
        }

        return {
          'success': true,
          'requires_otp': false,
          'message': body['message'] ?? 'Registrasi berhasil',
        };
      }

      // Handle validation errors
      if (body['errors'] != null) {
        final errors = body['errors'] as Map<String, dynamic>;
        final firstError = errors.values.first;
        final errorMsg = firstError is List
            ? firstError.first
            : firstError.toString();
        return {'success': false, 'message': errorMsg};
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Registrasi gagal',
      };
    } catch (e) {
      debugPrint('Register Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<void> logout() async {
    try {
      if (_token != null) {
        await _client
            .post(Uri.parse('$baseUrl/logout'), headers: _authHeaders)
            .timeout(const Duration(seconds: 25));
      }
    } catch (e) {
      debugPrint('Logout Error: $e');
    }
    stopNotificationPolling();
    if (_pusher != null) {
      try {
        await _pusher!.disconnect();
      } catch (e) {
        debugPrint("Disconnect Pusher Error: $e");
      }
      _pusher = null;
      _subscribedUserId = null;
    }

    _token = null;
    _userProfile = null;
    _bookings = [];
    _trails = [];
    _basecamps = [];
    _articles = [];

    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove('cached_unread_notifications_count');
      await LocalDatabaseService.instance.clearProfile();
    } catch (e) {
      debugPrint('Clear logout cache error: $e');
    }

    await _secureStorage.delete(key: 'hiker_auth_token');
    notifyListeners();
  }

  // ============================================================
  // PHONE VERIFICATION (OTP)
  // ============================================================

  Future<Map<String, dynamic>> verifyPhone({
    required String email,
    required String otp,
  }) async {
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/verify-phone'),
        headers: _publicHeaders,
        body: jsonEncode({'email': email, 'otp': otp}),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        final token = body['data']?['token'] ?? body['token'];
        if (token != null) {
          _token = token;
          await _secureStorage.write(key: 'hiker_auth_token', value: _token!);
          await fetchProfile();
          notifyListeners();
          return {
            'success': true,
            'message': body['message'] ?? 'Phone verified',
          };
        }
      }

      if (response.statusCode == 429) {
        return {
          'success': false,
          'message':
              body['message'] ??
              'Terlalu banyak percobaan. Silakan daftar ulang.',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Verifikasi gagal',
      };
    } catch (e) {
      debugPrint('Verify Phone Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> resendPhoneOtp({required String email}) async {
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/verify-phone/resend'),
        headers: _publicHeaders,
        body: jsonEncode({'email': email}),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        return {
          'success': true,
          'message': body['message'] ?? 'OTP dikirim ulang',
        };
      }

      if (response.statusCode == 429) {
        final seconds = body['retry_after'] ?? 60;
        return {
          'success': false,
          'message':
              body['message'] ??
              "Silakan tunggu $seconds detik sebelum meminta ulang",
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengirim ulang OTP',
      };
    } catch (e) {
      debugPrint('Resend OTP Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // PASSWORD RESET (OTP)
  // ============================================================

  /// Request password reset OTP
  Future<Map<String, dynamic>> forgotPassword({required String email}) async {
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/forgot-password'),
        headers: _publicHeaders,
        body: jsonEncode({'email': email}),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        return {
          'success': true,
          'message':
              body['message'] ?? 'Kode OTP telah dikirim ke WhatsApp Anda',
        };
      }

      if (response.statusCode == 429) {
        return {
          'success': false,
          'message':
              body['message'] ??
              'Terlalu banyak percobaan. Silakan coba lagi nanti.',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengirim OTP',
      };
    } catch (e) {
      debugPrint('Forgot Password Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  /// Verify OTP for password reset
  Future<Map<String, dynamic>> verifyResetOtp({
    required String email,
    required String otp,
  }) async {
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/verify-reset-otp'),
        headers: _publicHeaders,
        body: jsonEncode({'email': email, 'otp': otp}),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        final resetToken = body['data']?['reset_token'];
        return {
          'success': true,
          'reset_token': resetToken,
          'message': body['message'] ?? 'OTP verified',
        };
      }

      if (response.statusCode == 429) {
        return {
          'success': false,
          'message':
              body['message'] ??
              'Terlalu banyak percobaan. Silakan mulai lagi.',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Kode OTP tidak valid',
      };
    } catch (e) {
      debugPrint('Verify Reset OTP Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  /// Reset password with token
  Future<Map<String, dynamic>> resetPassword({
    required String email,
    required String resetToken,
    required String password,
    required String passwordConfirmation,
  }) async {
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/reset-password'),
        headers: _publicHeaders,
        body: jsonEncode({
          'email': email,
          'reset_token': resetToken,
          'password': password,
          'password_confirmation': passwordConfirmation,
        }),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        return {
          'success': true,
          'message': body['message'] ?? 'Kata sandi berhasil direset',
        };
      }

      // Handle validation errors
      if (body['errors'] != null) {
        final errors = body['errors'] as Map<String, dynamic>;
        final firstError = errors.values.first;
        final errorMsg = firstError is List
            ? firstError.first
            : firstError.toString();
        return {'success': false, 'message': errorMsg};
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mereset kata sandi',
      };
    } catch (e) {
      debugPrint('Reset Password Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  /// Resend password reset OTP
  Future<Map<String, dynamic>> resendResetOtp({required String email}) async {
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/forgot-password/resend'),
        headers: _publicHeaders,
        body: jsonEncode({'email': email}),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        return {
          'success': true,
          'message': body['message'] ?? 'OTP dikirim ulang',
        };
      }

      if (response.statusCode == 429) {
        final seconds = body['retry_after'] ?? 60;
        return {
          'success': false,
          'message':
              body['message'] ??
              "Silakan tunggu $seconds detik sebelum meminta ulang",
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengirim ulang OTP',
      };
    } catch (e) {
      debugPrint('Resend Reset OTP Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // PROFILE
  // ============================================================

  Future<void> fetchProfile() async {
    if (_token == null) return;

    // Load from SQLite cache first for instant profile display (0ms delay)
    try {
      final cachedProfile = await LocalDatabaseService.instance.getProfile();
      if (cachedProfile != null && _userProfile == null) {
        _userProfile = cachedProfile;
        notifyListeners();
      }
    } catch (e) {
      debugPrint('Error getting cached profile: $e');
    }

    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/profile'),
        headers: _authHeaders,
      );

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        _userProfile = body['data'] ?? body;
        notifyListeners();
        if (_userProfile != null) {
          await LocalDatabaseService.instance.saveProfile(
            Map<String, dynamic>.from(_userProfile!),
          );
        }

        // 🚀 PERFORMANCE: Defer Pusher initialization (non-blocking)
        if (_userProfile != null && _userProfile!['id'] != null) {
          final rawId = _userProfile!['id'];
          final userId = rawId is int
              ? rawId
              : int.tryParse(rawId.toString()) ?? 0;
          if (userId > 0) {
            Future.microtask(() {
              if (_pusherKey != null && _pusherCluster != null) {
                _initPusher(
                  userId: userId,
                  key: _pusherKey!,
                  cluster: _pusherCluster!,
                );
              }
            });
            // Send FCM token in background
            _sendDeviceTokenToBackend();
          }
        }
      } else if (response.statusCode == 401) {
        // Token expired
        await logout();
      }
    } catch (e) {
      debugPrint('Fetch Profile Error: $e');
    }
  }

  Future<void> _sendDeviceTokenToBackend() async {
    if (_token == null) return;

    final fcmToken = await FcmService.getFcmToken();
    if (fcmToken == null) return;

    try {
      await _httpPostWithRetry(
        Uri.parse('$baseUrl/devices/register-token'),
        headers: _authHeaders,
        body: jsonEncode({
          'fcm_token': fcmToken,
          'device_type': defaultTargetPlatform == TargetPlatform.iOS
              ? 'ios'
              : 'android',
        }),
      );
      debugPrint("FCM Token successfully registered to backend.");
    } catch (e) {
      debugPrint("Failed to register FCM Token to backend: $e");
    }
  }

  Future<Map<String, dynamic>> updateProfile({
    String? name,
    String? phone,
    String? password,
    String? passwordConfirmation,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final data = <String, dynamic>{};
      if (name != null) data['name'] = name;
      if (phone != null) data['phone'] = phone;
      if (password != null) {
        data['password'] = password;
        data['password_confirmation'] = passwordConfirmation;
      }

      final response = await _client
          .post(
            Uri.parse('$baseUrl/profile/update'),
            headers: _authHeaders,
            body: jsonEncode(data),
          )
          .timeout(const Duration(seconds: 25));

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        await fetchProfile();
        return {
          'success': true,
          'message': body['message'] ?? 'Profil diperbarui',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal memperbarui profil',
      };
    } catch (e) {
      debugPrint('Update Profile Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // TRAILS (Public)
  // ============================================================

  Future<void> fetchTrails({bool force = false}) async {
    // Load from SQLite trail_cache first for instant display
    if (_trails.isEmpty) {
      try {
        final cachedTrails = await LocalDatabaseService.instance.getTrails();
        if (cachedTrails.isNotEmpty) {
          _trails = cachedTrails;
          notifyListeners();
        }
      } catch (e) {
        debugPrint('Error loading cached trails: $e');
      }
    }

    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/trails'),
        headers: _publicHeaders,
      );

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final raw = body['data'];
        final fetched = (raw is Map) ? (raw['data'] ?? []) : (raw ?? []);
        _trails = (fetched is List) ? fetched : [];
        notifyListeners();
        await LocalDatabaseService.instance.saveTrails(_trails);
        setOffline(false);
        // Background sync logistics for offline use
        if (!force) Future.microtask(() => syncLogisticsData());
      }
    } catch (e) {
      debugPrint('Fetch Trails Error: $e');
      if (_trails.isEmpty) setOffline(true);
    }
  }

  Future<Map<String, dynamic>?> fetchTrailDetail(String slug) async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/trails/$slug'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Trail Detail Error: $e');
    }
    return null;
  }

  /// Fetches the list of packages for a given trail by its slug.
  Future<List<dynamic>> fetchTrailPackages(String trailSlug) async {
    try {
      final data = await fetchTrailDetail(trailSlug);
      if (data != null) {
        final packages = data['packages'];
        if (packages is List) return packages;
        // Sometimes nested under basecamps → packages
        final basecamps = data['basecamps'];
        if (basecamps is List) {
          final allPkgs = <dynamic>[];
          for (final bc in basecamps) {
            final pkgs = bc['packages'];
            if (pkgs is List) allPkgs.addAll(pkgs);
          }
          return allPkgs;
        }
      }
    } catch (e) {
      debugPrint('fetchTrailPackages error: $e');
    }
    return [];
  }

  /// Fetch featured/active packages for hiker dashboard.
  Future<void> fetchFeaturedPackages({bool force = false}) async {
    if (_packages.isNotEmpty && !force) return;
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/packages?limit=30'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 10));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'];
        if (data is List) {
          _packages = data;
          notifyListeners();
        }
      }
    } catch (e) {
      debugPrint('fetchFeaturedPackages error: $e');
    }
  }

  // ============================================================
  // BASECAMPS (Public)
  // ============================================================

  Future<void> fetchBasecamps({bool force = false}) async {
    // Load from SQLite basecamp_cache first (0ms instant display)
    if (_basecamps.isEmpty) {
      try {
        final cachedBasecamps = await LocalDatabaseService.instance
            .getBasecamps();
        if (cachedBasecamps.isNotEmpty) {
          _basecamps = cachedBasecamps;
          notifyListeners();
        }
      } catch (e) {
        debugPrint('Error loading cached basecamps: $e');
      }
    }

    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/basecamps'),
        headers: _publicHeaders,
      );

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final raw = body['data'];
        final fetched = (raw is Map) ? (raw['data'] ?? []) : (raw ?? []);
        _basecamps = (fetched is List) ? fetched : [];
        notifyListeners();
        await LocalDatabaseService.instance.saveBasecamps(_basecamps);
        _saveToCache('cached_basecamps', _basecamps);
        setOffline(false);
      }
    } catch (e) {
      debugPrint('Fetch Basecamps Error: $e');
      if (_basecamps.isEmpty) setOffline(true);
    }
  }

  Future<Map<String, dynamic>?> fetchBasecampDetail(String slug) async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/basecamps/$slug'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Basecamp Detail Error: $e');
    }
    return null;
  }

  Future<List<dynamic>> fetchBasecampsByTrail(int trailId) async {
    try {
      final response = await _client
          .get(
            Uri.parse('$baseUrl/basecamps/by-trail/$trailId'),
            headers: _publicHeaders,
          )
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] ?? [];
      }
    } catch (e) {
      debugPrint('Fetch Basecamps by Trail Error: $e');
    }
    return [];
  }

  /// Fetch active basecamps that have a package with the given type
  /// (reguler|private|open_trip). Each basecamp includes its matching packages.
  /// When [trailId] is provided, only basecamps on that trail are returned
  /// (parity with web checkout flow).
  final Map<String, ({List<dynamic> data, DateTime at})> _byPackageTypeCache = {};

  Future<List<dynamic>> fetchBasecampsByPackageType(
    String type, {
    int? trailId,
    String? date,
    bool force = false,
  }) async {
    final key = '$type:$trailId:$date';
    final cached = _byPackageTypeCache[key];
    if (!force &&
        cached != null &&
        DateTime.now().difference(cached.at) < const Duration(seconds: 60)) {
      return cached.data;
    }
    try {
      var url = '$baseUrl/basecamps/by-package-type/$type';
      final params = <String>[];
      if (trailId != null) params.add('trail_id=$trailId');
      if (date != null && date.isNotEmpty) params.add('date=$date');
      if (params.isNotEmpty) url = '$url?${params.join('&')}';
      final response = await _client
          .get(Uri.parse(url), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final raw = body['data'];
        final list = (raw is Map) ? (raw['data'] ?? []) : (raw ?? []);
        final result = (list is List) ? list : [];
        _byPackageTypeCache[key] = (data: result, at: DateTime.now());
        return result;
      }
    } catch (e) {
      debugPrint('Fetch Basecamps by Package Type Error: $e');
    }
    return [];
  }

  // ============================================================
  // ARTICLES (Public)
  // ============================================================

  Future<void> fetchArticles({bool force = false}) async {
    if (_areArticlesLoading) return;
    _areArticlesLoading = true;

    try {
      if (_articles.isEmpty) {
        await _loadArticlesCache();
        notifyListeners();
      }

      final response = await _client
          .get(Uri.parse('$baseUrl/articles'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final dataNode = body['data'];
        final fetched = (dataNode is Map)
            ? (dataNode['data'] ?? [])
            : (dataNode ?? []);
        if (fetched is List && fetched.isNotEmpty) {
          _articles = fetched;
          notifyListeners();
          await _saveArticlesCache();
        }
      }
    } catch (e) {
      debugPrint('Fetch Articles Error: $e');
      if (_articles.isEmpty) {
        await _loadArticlesCache();
        notifyListeners();
      }
    } finally {
      _areArticlesLoading = false;
      notifyListeners();
    }
  }

  Future<Map<String, dynamic>?> fetchArticleDetail(String slug) async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/articles/$slug'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        if (body['data'] is Map) {
          return Map<String, dynamic>.from(body['data']);
        }
      }
    } catch (e) {
      debugPrint('Fetch Article Detail Error: $e');
    }
    return null;
  }

  Future<void> _saveArticlesCache() async {
    try {
      await LocalDatabaseService.instance.saveArticles(_articles);
    } catch (e) {
      debugPrint('Save Articles Cache Error: $e');
    }
  }

  Future<void> _loadArticlesCache() async {
    try {
      final cached = await LocalDatabaseService.instance.getArticles();
      if (cached.isNotEmpty) {
        _articles = cached;
        notifyListeners();
      }
    } catch (e) {
      debugPrint('Load Articles Cache Error: $e');
    }
  }

  Future<void> _initializeLocalDatabase() async {
    try {
      await LocalDatabaseService.instance.init();
      await _loadArticlesCache();
      await _loadCachedData();
    } catch (e) {
      debugPrint('Initialize Local Database Error: $e');
    }
  }

  Future<void> _loadCachedData() async {
    try {
      final prefs = await SharedPreferences.getInstance();

      // NOTE: user profile & bookings are NOT cached for security (contains PII)

      final cachedTrails = prefs.getString('cached_trails');
      if (cachedTrails != null) {
        final parsed = jsonDecode(cachedTrails);
        if (parsed is List) _trails = parsed;
      }

      final cachedBasecamps = prefs.getString('cached_basecamps');
      if (cachedBasecamps != null) {
        final parsed = jsonDecode(cachedBasecamps);
        if (parsed is List) _basecamps = parsed;
      }

      _unreadNotificationCount =
          prefs.getInt('cached_unread_notifications_count') ?? 0;

      final cachedWeather = prefs.getString('cached_weather');
      if (cachedWeather != null) {
        _cachedWeather = jsonDecode(cachedWeather) as Map<String, dynamic>?;
      }

      final cachedTicker = prefs.getString('cached_ticker');
      if (cachedTicker != null) {
        _cachedTicker = jsonDecode(cachedTicker) as Map<String, dynamic>?;
      }

      notifyListeners();
    } catch (e) {
      debugPrint('ApiService: Load cached data error: $e');
    }
  }

  Future<void> _saveToCache(String key, dynamic data) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      if (data is int) {
        await prefs.setInt(key, data);
      } else {
        await prefs.setString(key, jsonEncode(data));
      }
    } catch (e) {
      debugPrint('ApiService: Save cache error for $key: $e');
    }
  }

  // ============================================================
  // BOOKINGS (Protected)
  // ============================================================

  Future<void> fetchBookings({bool force = false}) async {
    if (_token == null) return;

    // Load from SQLite ticket_cache for instant offline e-ticket access
    if (_bookings.isEmpty) {
      try {
        final cachedTickets = await LocalDatabaseService.instance
            .getMyTickets();
        if (cachedTickets.isNotEmpty && _bookings.isEmpty) {
          _bookings = cachedTickets;
          notifyListeners();
        }
      } catch (e) {
        debugPrint('Error loading cached tickets: $e');
      }
    }

    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/bookings'),
        headers: _authHeaders,
      );

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final raw = body['data'];
        final fetched = (raw is Map) ? (raw['data'] ?? []) : (raw ?? []);
        _bookings = (fetched is List) ? fetched : [];
        notifyListeners();
        await LocalDatabaseService.instance.saveMyTickets(_bookings);
        setOffline(false);
      } else {
        // Not a network error
      }
    } catch (e) {
      debugPrint('Fetch Bookings Error: $e');
      setOffline(true);
    }
  }

  Future<Map<String, dynamic>?> fetchBookingDetail(String uuid) async {
    if (_token == null) return null;

    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/bookings/$uuid'), headers: _authHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        if (data != null) return data;
      }
    } catch (e) {
      debugPrint('Fetch Booking Detail Error: $e');
    }

    // Fallback: search in loaded _bookings list by uuid, id, or booking_code
    try {
      for (final b in _bookings) {
        if (b is Map<String, dynamic>) {
          if (b['uuid']?.toString() == uuid ||
              b['id']?.toString() == uuid ||
              b['booking_code']?.toString() == uuid) {
            return b;
          }
        }
      }
    } catch (_) {}

    return null;
  }

  Future<Map<String, dynamic>> createBooking({
    required int basecampId,
    required int packageId,
    required String checkInDate,
    String? notes,
    String? couponCode,
    List<Map<String, dynamic>>? members,
    String? ktpFilePath,
    List<Map<String, dynamic>>? rentals,
    bool isBasecampLocked = false,
    bool useCashback = false,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    _isLoading = true;
    notifyListeners();

    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/bookings'),
      );

      // Add headers
      request.headers.addAll({
        'Authorization': 'Bearer $_token',
        'Accept': 'application/json',
        'Idempotency-Key': _generateIdempotencyKey(),
      });

      // Add basic fields
      request.fields['basecamp_id'] = basecampId.toString();
      request.fields['is_basecamp_locked'] = isBasecampLocked ? '1' : '0';
      request.fields['package_id'] = packageId.toString();
      request.fields['check_in_date'] = checkInDate;
      if (notes != null) request.fields['notes'] = notes;
      if (couponCode != null) request.fields['coupon_code'] = couponCode;
      request.fields['use_cashback'] = useCashback ? '1' : '0';

      // Add members fields in structured array format
      if (members != null) {
        for (int i = 0; i < members.length; i++) {
          final m = members[i];
          m.forEach((key, value) {
            if (value != null) {
              request.fields['members[$i][$key]'] = value.toString();
            }
          });
        }
      }

      // Add rental selections if any
      if (rentals != null && rentals.isNotEmpty) {
        for (int i = 0; i < rentals.length; i++) {
          final r = rentals[i];
          if (r['rental_item_id'] != null) {
            request.fields['rentals[$i][rental_item_id]'] = r['rental_item_id']
                .toString();
          }
          if (r['quantity'] != null) {
            request.fields['rentals[$i][quantity]'] = r['quantity'].toString();
          }
        }
      }

      // Add KTP file if selected
      if (ktpFilePath != null && ktpFilePath.isNotEmpty) {
        request.files.add(
          await http.MultipartFile.fromPath('members[0][ktp]', ktpFilePath),
        );
      }

      final streamedResponse = await _client.send(request).timeout(
        const Duration(seconds: 30),
      );
      final response = await http.Response.fromStream(streamedResponse);
      final body = jsonDecode(response.body);

      _isLoading = false;
      notifyListeners();

      if (response.statusCode == 201 || response.statusCode == 200) {
        await fetchBookings();
        return {
          'success': true,
          'message': body['message'] ?? 'Booking berhasil dibuat',
          'data': body['data'],
        };
      }

      if (body['errors'] != null) {
        final errors = body['errors'] as Map<String, dynamic>;
        final firstError = errors.values.first;
        final errorMsg = firstError is List
            ? firstError.first
            : firstError.toString();
        return {'success': false, 'message': errorMsg};
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal membuat booking',
      };
    } catch (e) {
      debugPrint('Create Booking Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> checkoutRental({
    required String startDate,
    required String endDate,
    required List<Map<String, dynamic>> items,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};
    _isLoading = true;
    notifyListeners();
    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/rentals/checkout'),
            headers: _authHeaders,
            body: jsonEncode({
              'start_date': startDate,
              'end_date': endDate,
              'items': items,
            }),
          )
          .timeout(const Duration(seconds: 30));
      final body = jsonDecode(response.body);
      _isLoading = false;
      notifyListeners();
      if (response.statusCode == 201 || response.statusCode == 200) {
        return {
          'success': true,
          'message': body['message'],
          'data': body['data'],
        };
      }
      return {
        'success': false,
        'message': body['message'] ?? 'Gagal membuat pesanan',
      };
    } catch (e) {
      debugPrint('Checkout Rental Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> uploadRentalProof(
    String uuid,
    String imagePath,
  ) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};
    _isLoading = true;
    notifyListeners();
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/rentals/$uuid/upload-proof'),
      );
      request.headers.addAll({
        'Authorization': 'Bearer $_token',
        'Accept': 'application/json',
      });
      request.files.add(
        await http.MultipartFile.fromPath('payment_proof', imagePath),
      );
      final streamedResponse = await _client.send(request).timeout(
        const Duration(seconds: 30),
      );
      final response = await http.Response.fromStream(streamedResponse);
      final body = jsonDecode(response.body);
      _isLoading = false;
      notifyListeners();
      if (response.statusCode == 200) {
        return {
          'success': true,
          'message': body['message'],
          'data': body['data'],
        };
      }
      return {
        'success': false,
        'message': body['message'] ?? 'Gagal upload bukti',
      };
    } catch (e) {
      debugPrint('Upload Rental Proof Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> uploadPaymentProof(
    String uuid,
    String imagePath,
  ) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    _isLoading = true;
    notifyListeners();

    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/payments/$uuid/upload-proof'),
      );

      request.headers.addAll({
        'Authorization': 'Bearer $_token',
        'Accept': 'application/json',
        'Idempotency-Key': _generateIdempotencyKey(),
      });

      request.files.add(
        await http.MultipartFile.fromPath('proof_of_transfer', imagePath),
      );

      final streamedResponse = await _client.send(request).timeout(
        const Duration(seconds: 30),
      );
      final response = await http.Response.fromStream(streamedResponse);
      final body = jsonDecode(response.body);

      _isLoading = false;
      notifyListeners();

      if (response.statusCode == 200) {
        await fetchBookings();
        return {
          'success': true,
          'message': body['message'] ?? 'Bukti pembayaran berhasil diupload',
        };
      }

      if (body['errors'] != null) {
        final errors = body['errors'] as Map<String, dynamic>;
        final firstError = errors.values.first;
        final errorMsg = firstError is List
            ? firstError.first
            : firstError.toString();
        return {'success': false, 'message': errorMsg};
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal upload bukti pembayaran',
      };
    } catch (e) {
      debugPrint('Upload Payment Proof Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  /// Creates an iPaymu payment URL.
  Future<Map<String, dynamic>> ipaymuCheckout(String bookingUuid) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    _isLoading = true;
    notifyListeners();

    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/payments/$bookingUuid/ipaymu/checkout'),
        headers: _authHeaders,
        body: jsonEncode({}),
      );

      _isLoading = false;
      notifyListeners();

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        return {
          'success': true,
          'payment_uuid': data?['payment_uuid'] ?? body['payment_uuid'],
          'payment_url': data?['payment_url'] ?? body['payment_url'],
        };
      }

      final body = jsonDecode(response.body);
      return {
        'success': false,
        'message':
            body['message'] ??
            body['error'] ??
            'Gagal membuat pembayaran iPaymu',
      };
    } catch (e) {
      _isLoading = false;
      notifyListeners();
      debugPrint('iPaymu Checkout Error: $e');
      return {'success': false, 'message': 'Terjadi kesalahan jaringan'};
    }
  }

  Future<Map<String, dynamic>> cancelBooking(
    String uuid, {
    String? reason,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final payload = <String, dynamic>{};
      if (reason != null) payload['reason'] = reason;

      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/bookings/$uuid/cancel'),
        headers: _authHeaders,
        body: jsonEncode(payload),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        await fetchBookings();
        return {
          'success': true,
          'message': body['message'] ?? 'Booking dibatalkan',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal membatalkan booking',
      };
    } catch (e) {
      debugPrint('Cancel Booking Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> createReview({
    required int bookingId,
    required int basecampId,
    required int rating,
    String? comment,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    _isLoading = true;
    notifyListeners();

    try {
      final Map<String, dynamic> payload = {
        'booking_id': bookingId,
        'basecamp_id': basecampId,
        'rating': rating,
      };
      if (comment != null && comment.isNotEmpty) {
        payload['comment'] = comment;
      }

      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/reviews'),
        headers: _authHeaders,
        body: jsonEncode(payload),
      );

      final body = jsonDecode(response.body);
      _isLoading = false;
      notifyListeners();

      if (response.statusCode == 201 || response.statusCode == 200) {
        return {
          'success': true,
          'message': body['message'] ?? 'Review berhasil dikirim',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengirim review',
      };
    } catch (e) {
      debugPrint('Create Review Error: $e');
      _isLoading = false;
      notifyListeners();
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // PAYMENTS (Protected)
  // ============================================================

  Future<Map<String, dynamic>?> fetchPayment(String uuid) async {
    if (_token == null) return null;

    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/payments/$uuid'), headers: _authHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Payment Error: $e');
    }
    return null;
  }

  Future<Map<String, dynamic>?> _fetchPaymentSettingsEtc() async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/payment-settings'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Payment Settings Error: $e');
    }
    return null;
  }

  /// Returns the full payment-settings payload, cached 60s + single-flight,
  /// so multiple callers (card list, deadline countdown, gateway checks) share one request.
  Future<Map<String, dynamic>?> _cachedPaymentSettingsData() async {
    final now = DateTime.now();
    if (_paymentSettingsCache != null &&
        _paymentSettingsCachedAt != null &&
        now.difference(_paymentSettingsCachedAt!) < const Duration(seconds: 60)) {
      return _paymentSettingsCache;
    }

    return _paymentSettingsInFlight ??= _fetchPaymentSettingsEtc().then((data) {
      if (data != null) {
        _paymentSettingsCache = data;
        _paymentSettingsCachedAt = DateTime.now();
      }
      _paymentSettingsInFlight = null;
      return data;
    });
  }

  Future<List<dynamic>> fetchPaymentSettings() async {
    try {
      final data = await _cachedPaymentSettingsData();
      if (data != null && data['methods'] != null) {
        return data['methods'] as List<dynamic>;
      }
    } catch (e) {
      debugPrint('Fetch Payment Settings Error: $e');
    }
    return [
      {
        'type': 'bca',
        'label': 'BCA Virtual Account',
        'name': 'Gede Booking Official',
        'number': '-',
      },
      {
        'type': 'dana',
        'label': 'DANA E-Wallet',
        'name': 'Gede Booking Official',
        'number': '-',
      },
      {
        'type': 'gopay',
        'label': 'GoPay / QRIS',
        'name': 'Gede Booking Official',
        'number': '-',
      },
    ];
  }

  /// Returns the payment deadline in hours from backend settings.
  /// Falls back to 1 hour (backend default) if the setting is unavailable.
  Future<int> fetchPaymentDeadlineHours() async {
    try {
      final data = await _cachedPaymentSettingsData();
      if (data != null && data['payment_deadline_hours'] != null) {
        return SafeParser.parseInt(data['payment_deadline_hours'], 1);
      }
    } catch (e) {
      debugPrint('Fetch Payment Deadline Hours Error: $e');
    }
    return 1; // default 1 hour (matches backend)
  }

  // ============================================================
  // TICKETS (Protected)
  // ============================================================

  Future<Map<String, dynamic>?> fetchTicket(String uuid) async {
    if (_token == null) return null;

    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/tickets/$uuid'), headers: _authHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        if (data != null) {
          _saveCache('ticket_$uuid', jsonEncode(data));
        }
        return data;
      }
    } catch (e) {
      debugPrint('Fetch Ticket Error: $e');
      final cachedStr = await _getCache('ticket_$uuid');
      if (cachedStr != null) {
        return jsonDecode(cachedStr) as Map<String, dynamic>?;
      }
    }

    // Fallback to booking detail
    final bookingData = await fetchBookingDetail(uuid);
    if (bookingData != null) {
      final tickets = bookingData['tickets'] as List?;
      if (tickets != null && tickets.isNotEmpty) {
        final first = tickets.first;
        if (first is Map) {
          final t = Map<String, dynamic>.from(first);
          t['booking'] = bookingData;
          return t;
        }
      }
      return {
        'uuid': uuid,
        'ticket_code': 'TKT-${bookingData['booking_code'] ?? uuid}',
        'status': bookingData['status'] == 'confirmed' ? 'active' : 'pending',
        'booking': bookingData,
        'member':
            (bookingData['members'] is List &&
                (bookingData['members'] as List).isNotEmpty)
            ? bookingData['members'][0]
            : null,
      };
    }
    return null;
  }

  // ============================================================
  // REVIEWS (Protected & Public)
  // ============================================================

  Future<List<dynamic>> fetchBasecampReviews(int basecampId) async {
    try {
      final response = await _client
          .get(
            Uri.parse('$baseUrl/basecamps/$basecampId/reviews'),
            headers: _publicHeaders,
          )
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] ?? [];
      }
    } catch (e) {
      debugPrint('Fetch Reviews Error: $e');
    }
    return [];
  }

  // ============================================================
  // UPDATE PROFILE EXTENDED
  // ============================================================

  Future<Map<String, dynamic>> updateProfileExtended({
    String? name,
    String? phone,
    String? instagram,
    String? bankName,
    String? bankAccount,
    String? bankHolder,
    String? currentPassword,
    String? password,
    String? passwordConfirmation,
    String? address,
    String? dateOfBirth,
    String? gender,
    String? emergencyContactName,
    String? emergencyContactPhone,
    String? emergencyContactRelation,
    bool? notifInApp,
    bool? notifEmail,
    bool? notifWhatsapp,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final data = <String, dynamic>{};
      if (name != null) data['name'] = name;
      if (phone != null) data['phone'] = phone;
      if (instagram != null) data['instagram'] = instagram;
      if (bankName != null) data['bank_name'] = bankName;
      if (bankAccount != null) data['bank_account'] = bankAccount;
      if (bankHolder != null) data['bank_holder'] = bankHolder;
      if (password != null) {
        data['current_password'] = currentPassword;
        data['password'] = password;
        data['password_confirmation'] = passwordConfirmation;
      }
      if (address != null) data['address'] = address;
      if (dateOfBirth != null) data['date_of_birth'] = dateOfBirth;
      if (gender != null) data['gender'] = gender;
      if (emergencyContactName != null) {
        data['emergency_contact_name'] = emergencyContactName;
      }
      if (emergencyContactPhone != null) {
        data['emergency_contact_phone'] = emergencyContactPhone;
      }
      if (emergencyContactRelation != null) {
        data['emergency_contact_relation'] = emergencyContactRelation;
      }
      if (notifInApp != null) data['notif_in_app'] = notifInApp;
      if (notifEmail != null) data['notif_email'] = notifEmail;
      if (notifWhatsapp != null) data['notif_whatsapp'] = notifWhatsapp;

      final response = await _client
          .post(
            Uri.parse('$baseUrl/profile/update'),
            headers: _authHeaders,
            body: jsonEncode(data),
          )
          .timeout(const Duration(seconds: 25));

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        await fetchProfile();
        return {
          'success': true,
          'message': body['message'] ?? 'Profil diperbarui',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal memperbarui profil',
      };
    } catch (e) {
      debugPrint('Update Profile Extended Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // UPDATE PASSWORD (Dedicated endpoint)
  // ============================================================

  Future<Map<String, dynamic>> updatePassword({
    required String currentPassword,
    required String newPassword,
    required String newPasswordConfirmation,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/profile/password'),
            headers: _authHeaders,
            body: jsonEncode({
              'current_password': currentPassword,
              'password': newPassword,
              'password_confirmation': newPasswordConfirmation,
            }),
          )
          .timeout(const Duration(seconds: 25));

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        return {
          'success': true,
          'message': body['message'] ?? 'Password berhasil diubah',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengubah password',
      };
    } catch (e) {
      debugPrint('Update Password Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // ACTIVITY TICKER (Social Proof)
  // ============================================================

  Future<Map<String, dynamic>?> fetchActivityTicker() async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/activity-ticker'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        if (data != null) {
          _cachedTicker = data;
          _saveToCache('cached_ticker', data);
        }
        return data;
      }
    } catch (e) {
      debugPrint('Fetch Activity Ticker Error: $e');
    }
    return _cachedTicker;
  }

  // ============================================================
  // WEATHER (via backend API)
  // ============================================================

  Future<Map<String, dynamic>?> fetchWeather() async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/weather'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        if (data != null) {
          _cachedWeather = data;
          _saveToCache('cached_weather', data);
        }
        return data;
      }
    } catch (e) {
      debugPrint('Fetch Weather Error: $e');
    }
    return _cachedWeather;
  }

  // ============================================================
  // QUOTA (Public)
  // ============================================================

  final Map<String, ({List<Map<String, dynamic>> data, DateTime at})>
      _quotaCacheBySlug = {};
  final Duration _quotaCacheTtl = const Duration(seconds: 60);

  Future<List<Map<String, dynamic>>?> fetchBasecampQuota(
    String slug, {
    int days = 14,
    bool force = false,
  }) async {
    final key = '$slug:$days';
    final cached = _quotaCacheBySlug[key];
    if (!force &&
        cached != null &&
        DateTime.now().difference(cached.at) < _quotaCacheTtl) {
      return cached.data;
    }
    try {
      final response = await _client
          .get(
            Uri.parse('$baseUrl/basecamps/$slug/quota?days=$days'),
            headers: _publicHeaders,
          )
          .timeout(const Duration(seconds: 25));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'];
        if (data is List) {
          final result = List<Map<String, dynamic>>.from(
            data.map((item) => Map<String, dynamic>.from(item as Map)),
          );
          _quotaCacheBySlug[key] = (data: result, at: DateTime.now());
          return result;
        }
      }
    } catch (e) {
      debugPrint('Fetch Basecamp Quota Error: $e');
    }
    return null;
  }

  Future<Map<String, dynamic>?> fetchTnggpQuota() async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/tnggp-quota'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      }
    } catch (e) {
      debugPrint('Fetch TNGGP Quota Error: $e');
    }
    return null;
  }

  // ============================================================
  // CONTACTS (Public)
  // ============================================================

  List<dynamic> get cachedContacts => _cachedContacts;

  Future<List<dynamic>> fetchContacts() async {
    if (_cachedContacts.isNotEmpty) {
      _fetchContactsBackground();
      return _cachedContacts;
    }

    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/contacts'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 25));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        _cachedContacts = body['data'] as List<dynamic>? ?? [];
        return _cachedContacts;
      }
    } catch (e) {
      debugPrint('Fetch Contacts Error: $e');
    }
    return [];
  }

  void _fetchContactsBackground() async {
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/contacts'), headers: _publicHeaders)
          .timeout(const Duration(seconds: 10));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        _cachedContacts = body['data'] as List<dynamic>? ?? [];
        notifyListeners();
      }
    } catch (_) {}
  }

  // ============================================================
  // DASHBOARD STATS
  // ============================================================

  int get totalBookingCount => _bookings.length;
  int get pendingBookingCount =>
      _bookings.where((b) => b['status'] == 'pending').length;
  int get menungguKonfirmasiCount =>
      _bookings.where((b) => b['status'] == 'menunggu_konfirmasi').length;
  int get confirmedBookingCount =>
      _bookings.where((b) => b['status'] == 'confirmed').length;
  int get completedBookingCount =>
      _bookings.where((b) => b['status'] == 'completed').length;
  int get cancelledBookingCount => _bookings
      .where((b) => b['status'] == 'cancelled' || b['status'] == 'ditolak')
      .length;

  // ============================================================
  // BOOKING FILTERS
  // ============================================================

  List<dynamic> get confirmedBookingsList =>
      _bookings.where((b) => b['status'] == 'confirmed').toList();

  List<dynamic> get cancelledBookingsList => _bookings
      .where((b) => b['status'] == 'ditolak' || b['status'] == 'cancelled')
      .toList();

  List<dynamic> bookingsByStatus(String status) =>
      _bookings.where((b) => b['status'] == status).toList();

  // ============================================================
  // RESCHEDULE (Protected)
  // ============================================================

  Future<Map<String, dynamic>> requestReschedule(
    String uuid,
    String newDate,
  ) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/bookings/$uuid/reschedule'),
        headers: _authHeaders,
        body: jsonEncode({'new_date': newDate}),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        await fetchBookings();
        return {
          'success': true,
          'message': body['message'] ?? 'Permintaan reschedule dikirim',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengajukan reschedule',
      };
    } catch (e) {
      debugPrint('Request Reschedule Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> cancelReschedule(String uuid) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final response = await _client
          .delete(
            Uri.parse('$baseUrl/bookings/$uuid/reschedule'),
            headers: _authHeaders,
          )
          .timeout(const Duration(seconds: 25));

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        await fetchBookings();
        return {
          'success': true,
          'message': body['message'] ?? 'Reschedule dibatalkan',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal membatalkan reschedule',
      };
    } catch (e) {
      debugPrint('Cancel Reschedule Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // REFUND REQUEST (Protected)
  // ============================================================

  Future<Map<String, dynamic>> submitRefundRequest(
    String uuid,
    String reason,
  ) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/bookings/$uuid/refund-request'),
            headers: {..._authHeaders, 'Content-Type': 'application/json'},
            body: jsonEncode({'reason': reason}),
          )
          .timeout(const Duration(seconds: 25));

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        await fetchBookings();
        return {
          'success': true,
          'message': body['message'] ?? 'Pengajuan refund berhasil dikirim',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengajukan refund',
      };
    } catch (e) {
      debugPrint('Submit Refund Request Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // INVOICE (Protected)
  // ============================================================

  Future<Map<String, dynamic>?> fetchInvoice(String uuid) async {
    if (_token == null) return null;

    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/bookings/$uuid/invoice'),
        headers: _authHeaders,
      );

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Invoice Error: $e');
    }
    return null;
  }

  // ============================================================
  // BASECAMP SELECTION (Protected, after payment)
  // ============================================================

  Future<Map<String, dynamic>?> fetchAvailableBasecamps(
    String bookingUuid,
  ) async {
    if (_token == null) return null;
    try {
      final response = await _client
          .get(
            Uri.parse('$baseUrl/bookings/$bookingUuid/available-basecamps'),
            headers: _authHeaders,
          )
          .timeout(const Duration(seconds: 25));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Available Basecamps Error: $e');
    }
    return null;
  }

  Future<Map<String, dynamic>> pickBasecamp(
    String bookingUuid,
    int basecampId,
  ) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};
    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/bookings/$bookingUuid/pick-basecamp'),
            headers: {..._authHeaders, 'Content-Type': 'application/json'},
            body: jsonEncode({'basecamp_id': basecampId}),
          )
          .timeout(const Duration(seconds: 25));
      final body = jsonDecode(response.body);
      return {
        'success': response.statusCode == 200,
        'message': body['message'] ?? 'OK',
        'data': body['data'],
      };
    } catch (e) {
      debugPrint('Pick Basecamp Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // NOTIFICATIONS (Protected)
  // ============================================================

  Future<Map<String, dynamic>?> fetchNotifications() async {
    if (_token == null) return null;

    List<dynamic> cachedList = [];
    try {
      cachedList = await LocalDatabaseService.instance.getNotifications();
    } catch (e) {
      debugPrint('Error getting cached notifications: $e');
    }

    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/notifications'), headers: _authHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        if (data != null && data['notifications'] != null) {
          final raw = data['notifications'];
          final list = (raw is List) ? raw : <dynamic>[];
          await LocalDatabaseService.instance.saveNotifications(list);

          _unreadNotificationCount = list
              .where(
                (n) =>
                    n['is_read'] == 0 ||
                    n['is_read'] == false ||
                    n['is_read'] == '0' ||
                    n['is_read'] == null,
              )
              .length;
          notifyListeners();

          return data;
        }
      }
    } catch (e) {
      debugPrint('Fetch Notifications Error: $e');
    }

    if (cachedList.isNotEmpty) {
      return {'notifications': cachedList};
    }
    return null;
  }

  Future<Map<String, dynamic>> markNotificationsRead() async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/notifications/mark-read'),
            headers: _authHeaders,
          )
          .timeout(const Duration(seconds: 25));

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        _unreadNotificationCount = 0;
        notifyListeners();
      }

      return {
        'success': response.statusCode == 200,
        'message': body['message'] ?? 'OK',
      };
    } catch (e) {
      debugPrint('Mark Notifications Read Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> markNotificationRead(int id) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};
    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/notifications/mark-read'),
            headers: _authHeaders,
            body: jsonEncode({
              'ids': [id],
            }),
          )
          .timeout(const Duration(seconds: 25));
      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        _unreadNotificationCount = _unreadNotificationCount > 0
            ? _unreadNotificationCount - 1
            : 0;
        notifyListeners();
        _saveToCache(
          'cached_unread_notifications_count',
          _unreadNotificationCount,
        );
      }

      return {
        'success': response.statusCode == 200,
        'message': body['message'] ?? 'OK',
      };
    } catch (e) {
      debugPrint('Mark Notification Read Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<void> fetchUnreadNotificationCount() async {
    if (_token == null) return;

    try {
      final response = await _client
          .get(
            Uri.parse('$baseUrl/notifications/unread-count'),
            headers: _authHeaders,
          )
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        _unreadNotificationCount = data?['unread_count'] ?? 0;
        notifyListeners();
        _saveToCache(
          'cached_unread_notifications_count',
          _unreadNotificationCount,
        );
      }
    } catch (e) {
      debugPrint('Fetch Unread Count Error: $e');
    }
  }

  // ============================================================
  // WISHLIST (Protected)
  // ============================================================

  Future<List<dynamic>> fetchWishlists() async {
    if (_token == null) return [];

    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/wishlists'), headers: _authHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] ?? [];
      }
    } catch (e) {
      debugPrint('Fetch Wishlists Error: $e');
    }
    return [];
  }

  Future<Map<String, dynamic>> toggleWishlist(int basecampId) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/wishlists/toggle/$basecampId'),
        headers: _authHeaders,
      );

      final body = jsonDecode(response.body);

      return {
        'success': response.statusCode == 200 || response.statusCode == 201,
        'message': body['message'] ?? 'OK',
        'data': body['data'],
      };
    } catch (e) {
      debugPrint('Toggle Wishlist Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // COUPON (Protected)
  // ============================================================

  Future<List<dynamic>> fetchAvailableCoupons(int packageId) async {
    if (_token == null) return [];

    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/coupons?package_id=$packageId'),
        headers: _authHeaders,
      );

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data']['coupons'] ?? [];
      }
      return [];
    } catch (e) {
      debugPrint('Fetch Available Coupons Error: $e');
      return [];
    }
  }

  Future<List<dynamic>> fetchCoupons({int? basecampId, int? trailId}) async {
    try {
      final uri = Uri.parse('$baseUrl/coupons').replace(
        queryParameters: {
          if (basecampId != null) 'basecamp_id': basecampId.toString(),
          if (trailId != null) 'trail_id': trailId.toString(),
        },
      );

      final response = await _httpGetWithRetry(uri, headers: _authHeaders);
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        if (body['success'] == true) {
          final data = body['data'];
          if (data is Map && data['coupons'] is List) {
            return data['coupons'] as List;
          }
          if (data is List) {
            return data;
          }
        }
      }
    } catch (e) {
      debugPrint('fetchCoupons error: $e');
    }
    return [];
  }

  Future<Map<String, dynamic>> applyCoupon(
    String code,
    double subtotal,
    int packageId,
  ) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};

    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/coupons/apply'),
        headers: _authHeaders,
        body: jsonEncode({
          'code': code,
          'subtotal': subtotal,
          'package_id': packageId,
        }),
      );

      final body = jsonDecode(response.body);

      if (response.statusCode == 200) {
        return {
          'success': true,
          'data': body['data'],
          'message': body['message'] ?? 'Kupon berhasil diterapkan',
        };
      }

      return {
        'success': false,
        'message': body['message'] ?? 'Kupon tidak valid',
      };
    } catch (e) {
      debugPrint('Apply Coupon Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // TICKET PDF (Protected)
  // ============================================================

  Future<String?> getTicketPdfUrl(String uuid) async {
    if (_token == null) return null;
    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/tickets/$uuid/pdf'),
        headers: _authHeaders,
      );
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        String? pdfUrl = data['pdf_url']?.toString();

        if (pdfUrl != null && pdfUrl.isNotEmpty) {
          final serverUri = Uri.parse(ApiConfig.serverBaseUrl);
          final pdfUri = Uri.parse(pdfUrl);
          if (pdfUri.isAbsolute) {
            if (pdfUri.host != serverUri.host ||
                pdfUri.port != serverUri.port) {
              pdfUrl = pdfUri
                  .replace(
                    scheme: serverUri.scheme,
                    host: serverUri.host,
                    port: serverUri.port,
                  )
                  .toString();
            }
          } else if (pdfUrl.startsWith('/')) {
            pdfUrl = '${serverUri.origin}$pdfUrl';
          }
        }
        return pdfUrl;
      }
    } catch (e) {
      debugPrint('Get Ticket PDF URL Error: $e');
    }
    return null;
  }

  // ============================================================
  // TICKET PDF DOWNLOAD (Protected + signed-url bytes)
  // ============================================================

  /// Downloads the e-ticket PDF as raw bytes, bypassing the external
  /// browser (signed URL fetched from the authenticated endpoint, then
  /// the PDF bytes are retrieved in-app). Returns null on any failure.
  Future<Uint8List?> downloadTicketPdf(String uuid) async {
    if (_token == null) return null;
    try {
      final response = await _httpGetWithRetry(
        Uri.parse('$baseUrl/tickets/$uuid/pdf'),
        headers: _authHeaders,
      );
      if (response.statusCode == 401) {
        // Session expired/invalid → clean up so the UI prompts re-login.
        await logout();
        return null;
      }
      if (response.statusCode != 200) {
        debugPrint('Get Ticket PDF URL failed: ${response.statusCode}');
        return null;
      }
      final body = jsonDecode(response.body);
      final data = body['data'] ?? body;
      String? pdfUrl = data['pdf_url']?.toString();
      if (pdfUrl == null || pdfUrl.isEmpty) {
        debugPrint('Ticket PDF URL missing in response');
        return null;
      }
      final serverUri = Uri.parse(baseUrl);
      final pdfUri = Uri.parse(pdfUrl);
      if (pdfUri.isAbsolute) {
        if (pdfUri.host != serverUri.host ||
            pdfUri.port != serverUri.port) {
          pdfUrl = pdfUri
              .replace(
                scheme: serverUri.scheme,
                host: serverUri.host,
                port: serverUri.port,
              )
              .toString();
        }
      } else if (pdfUrl.startsWith('/')) {
        pdfUrl = '${serverUri.origin}$pdfUrl';
      }
      final bytesResp = await _client
          .get(Uri.parse(pdfUrl), headers: _authHeaders)
          .timeout(const Duration(seconds: 40));
      if (bytesResp.statusCode == 200 && bytesResp.bodyBytes.isNotEmpty) {
        return bytesResp.bodyBytes;
      }
      debugPrint('Ticket PDF bytes failed: ${bytesResp.statusCode}');
      return null;
    } catch (e) {
      debugPrint('Download Ticket PDF Error: $e');
      return null;
    }
  }

  // ============================================================
  // PUSHER REAL-TIME NOTIFICATIONS
  // ============================================================

  Future<void> _initPusher({
    required String key,
    required String cluster,
    required int userId,
  }) async {
    if (_subscribedUserId == userId && _pusher != null) return;

    try {
      if (_pusher != null) {
        await _pusher!.disconnect();
      }

      _pusher = PusherChannelsFlutter.getInstance();
      await _pusher!.init(
        apiKey: key,
        cluster: cluster,
        onConnectionStateChange: (currentState, previousState) {
          debugPrint("Hiker Pusher State: $previousState → $currentState");
          if (currentState == 'DISCONNECTED' && previousState == 'CONNECTED') {
            fetchBookings();
          }
        },
        onError: (message, code, error) {
          debugPrint("Hiker Pusher Error [$code]: $message — $error");
        },
        onEvent: (PusherEvent event) {
          debugPrint(
            "Hiker Pusher Event: channel=${event.channelName} event=${event.eventName}",
          );
          _handlePusherEvent(event.eventName, event.data ?? '{}');
        },
        onAuthorizer: (channelName, socketId, options) async {
          try {
            final authResponse = await _client.post(
              Uri.parse('$baseUrl/broadcasting/auth'),
              headers: {
                'Authorization': 'Bearer $_token',
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
              },
              body: {'socket_id': socketId, 'channel_name': channelName},
            );

            if (authResponse.statusCode == 200 &&
                authResponse.body.trim().isNotEmpty) {
              return jsonDecode(authResponse.body);
            }
          } catch (e) {
            debugPrint("Pusher Auth connection error: $e");
          }
          return null;
        },
      );

      await _pusher!.subscribe(channelName: 'private-user.$userId');
      await _pusher!.connect();
      _subscribedUserId = userId;
      debugPrint("Hiker Pusher connected & subscribed to private-user.$userId");
    } catch (e) {
      debugPrint("Hiker Pusher initialization error: $e");
    }
  }

  Future<void> _handlePusherEvent(String eventName, String rawData) async {
    try {
      Map<String, dynamic> outer = jsonDecode(rawData);
      Map<String, dynamic> payload = outer;
      if (outer.containsKey('data') && outer['data'] is Map) {
        payload = Map<String, dynamic>.from(outer['data']);
      }

      const notifEvents = [
        'notification.received',
        'App\\Events\\NotificationSent',
        'Illuminate\\Notifications\\Events\\BroadcastNotificationCreated',
      ];

      if (notifEvents.any(
        (e) => eventName.contains(e.split('\\').last) || eventName == e,
      )) {
        final title =
            payload['title'] ?? payload['type'] ?? 'Notifikasi Status';
        final message =
            payload['message'] ??
            payload['body'] ??
            payload['data']?['message'] ??
            'Ada pembaruan status booking Anda.';

        AppNotificationService.showLocalNotification(
          title: title.toString(),
          body: message.toString(),
          payload: payload,
        );

        await Future.wait([fetchBookings(), fetchProfile()]);
        notifyListeners();
      }
    } catch (e) {
      debugPrint("Error handling Hiker Pusher event '$eventName': $e");
    }
  }

  // ============================================================
  // CASHBACK (Authenticated)
  // ============================================================

  Future<void> fetchCashback() async {
    if (!isLoggedIn) return;
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/cashback'), headers: _authHeaders)
          .timeout(const Duration(seconds: 25));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        final cashbackModel = CashbackModel.fromJson(
          data as Map<String, dynamic>,
        );
        _cashbackBalance = cashbackModel.balance;
        _cashbackActive = cashbackModel.active;
        _cashbackPercent = cashbackModel.percent;
        _cashbackMinWithdrawal = cashbackModel.minWithdrawal;
        _cashbackHistory = cashbackModel.history;
        _cashbackWithdrawals = cashbackModel.withdrawals;
        notifyListeners();
      }
    } catch (e) {
      debugPrint('Fetch Cashback Error: $e');
    }
  }

  Future<Map<String, dynamic>> applyCashback({
    required String bookingUuid,
    required bool useCashback,
  }) async {
    if (!isLoggedIn) {
      return {'success': false, 'message': 'Silakan login terlebih dahulu'};
    }
    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/cashback/apply'),
            headers: _authHeaders,
            body: jsonEncode({
              'booking_uuid': bookingUuid,
              'use_cashback': useCashback,
            }),
          )
          .timeout(const Duration(seconds: 25));

      final body = jsonDecode(response.body);
      if (response.statusCode == 200) {
        final data = body['data'] ?? body;
        await fetchCashback(); // Refresh balance
        return {
          'success': true,
          'message': body['message'] ?? 'Berhasil menerapkan cashback',
          'cashback_used': data['cashback_used'] ?? 0,
          'total_after_cashback': data['total_after_cashback'],
          'remaining_balance': data['remaining_balance'] ?? 0,
        };
      }
      return {
        'success': false,
        'message': body['message'] ?? 'Gagal menerapkan cashback',
      };
    } catch (e) {
      debugPrint('Apply Cashback Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> requestCashbackOtp({required int amount}) async {
    if (!isLoggedIn) {
      return {'success': false, 'message': 'Silakan login terlebih dahulu'};
    }
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/cashback/request-otp'),
        headers: _authHeaders,
        body: jsonEncode({'amount': amount}),
      );

      final body = jsonDecode(response.body);
      if (response.statusCode == 200) {
        final data = body['data'] as Map<String, dynamic>? ?? {};
        return {
          'success': true,
          'message': body['message'] ?? 'Kode OTP telah dikirim',
          'via': data['via'] ?? 'whatsapp',
        };
      }
      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengirim kode OTP',
      };
    } catch (e) {
      debugPrint('Request Cashback OTP Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> requestCashbackWithdrawal({
    required int amount,
    required String bankName,
    required String accountNumber,
    required String accountName,
    required String otp,
  }) async {
    if (!isLoggedIn) {
      return {'success': false, 'message': 'Silakan login terlebih dahulu'};
    }
    try {
      final response = await _httpPostWithRetry(
        Uri.parse('$baseUrl/cashback/withdraw'),
        headers: _authHeaders,
        body: jsonEncode({
          'amount': amount,
          'bank_name': bankName,
          'account_number': accountNumber,
          'account_name': accountName,
          'otp': otp,
        }),
      );

      final body = jsonDecode(response.body);
      if (response.statusCode == 200 || response.statusCode == 201) {
        await fetchCashback(); // Refresh balance & withdrawals
        return {
          'success': true,
          'message': body['message'] ?? 'Pengajuan pencairan berhasil dikirim',
        };
      }
      return {
        'success': false,
        'message': body['message'] ?? 'Gagal mengajukan pencairan cashback',
      };
    } catch (e) {
      debugPrint('Request Cashback Withdrawal Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  Future<Map<String, dynamic>> syncTrips(
    List<Map<String, dynamic>> trips,
  ) async {
    if (_token == null) return {'success': false, 'message': 'Belum login'};
    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/trips/sync'),
            headers: _authHeaders,
            body: jsonEncode({'trips': trips}),
          )
          .timeout(const Duration(seconds: 15));

      final body = jsonDecode(response.body);
      if (response.statusCode == 200 && (body['success'] == true)) {
        return {
          'success': true,
          'message': body['message'] ?? 'Berhasil menyinkronkan data pendakian',
          'synced_count': body['synced_count'] ?? 0,
        };
      }
      return {
        'success': false,
        'message': body['message'] ?? 'Gagal menyinkronkan data pendakian',
      };
    } catch (e) {
      debugPrint('Sync Trips Error: $e');
      return {'success': false, 'message': 'Tidak dapat terhubung ke server'};
    }
  }

  // ============================================================
  // LIVE GPS TRACKING
  // ============================================================

  Future<Map<String, dynamic>> sendLocation({
    required String bookingUuid,
    required double latitude,
    required double longitude,
    double? altitude,
    double? speed,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};
    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/tracking'),
            headers: _authHeaders,
            body: jsonEncode({
              'booking_uuid': bookingUuid,
              'latitude': latitude,
              'longitude': longitude,
              'altitude': altitude,
              'speed': speed,
              'captured_at': DateTime.now().toIso8601String(),
            }),
          )
          .timeout(const Duration(seconds: 15));
      final body = jsonDecode(response.body);
      return {
        'success': response.statusCode == 200 || response.statusCode == 201,
        'message': body['message'] ?? 'OK',
      };
    } catch (e) {
      debugPrint('Send Location Error: $e');
      return {'success': false, 'message': 'Gagal mengirim lokasi'};
    }
  }

  Future<Map<String, dynamic>> sendLocationBatch({
    required String bookingUuid,
    required List<Map<String, dynamic>> points,
  }) async {
    if (_token == null) return {'success': false, 'message': 'Sesi berakhir, silakan masuk kembali'};
    if (points.isEmpty) return {'success': true, 'message': 'No points'};
    try {
      final response = await _client
          .post(
            Uri.parse('$baseUrl/tracking/batch'),
            headers: _authHeaders,
            body: jsonEncode({
              'booking_uuid': bookingUuid,
              'points': points
                  .map(
                    (p) => <String, dynamic>{
                      'latitude': p['latitude'],
                      'longitude': p['longitude'],
                      'altitude': p['altitude'],
                      'speed': p['speed'],
                      'captured_at':
                          p['captured_at'] ?? DateTime.now().toIso8601String(),
                    },
                  )
                  .toList(),
            }),
          )
          .timeout(const Duration(seconds: 15));
      final body = jsonDecode(response.body);
      return {
        'success': response.statusCode == 200 || response.statusCode == 201,
        'message': body['message'] ?? 'OK',
      };
    } catch (e) {
      debugPrint('Send Location Batch Error: $e');
      return {'success': false, 'message': 'Gagal mengirim batch lokasi'};
    }
  }

  Future<Map<String, dynamic>?> fetchTracking(String bookingUuid) async {
    if (_token == null) return null;
    try {
      final response = await _client
          .get(
            Uri.parse('$baseUrl/tracking/$bookingUuid'),
            headers: _authHeaders,
          )
          .timeout(const Duration(seconds: 15));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Tracking Error: $e');
    }
    return null;
  }

  Future<List<dynamic>> fetchBasecampTracking() async {
    if (_token == null) return [];
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/basecamp/tracking'), headers: _authHeaders)
          .timeout(const Duration(seconds: 15));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return (body['data'] as List<dynamic>?) ?? [];
      }
    } catch (e) {
      debugPrint('Fetch Basecamp Tracking Error: $e');
    }
    return [];
  }

  // ============================================================
  // DIGITAL CERTIFICATE & REFERRAL & LOGISTICS API
  // ============================================================

  Future<Map<String, dynamic>?> fetchCertificate(String bookingUuid) async {
    if (_token == null) return null;
    try {
      final response = await _client
          .get(
            Uri.parse('$baseUrl/bookings/$bookingUuid/certificate'),
            headers: _authHeaders,
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch Certificate Error: $e');
    }
    return null;
  }

  Future<String?> getCertificatePdfUrl(String bookingUuid) async {
    if (_token == null) return null;
    final cert = await fetchCertificate(bookingUuid);
    if (cert == null) return null;
    String? downloadUrl = cert['download_url']?.toString();
    if (downloadUrl != null && downloadUrl.isNotEmpty) {
      final serverUri = Uri.parse(ApiConfig.serverBaseUrl);
      final pdfUri = Uri.parse(downloadUrl);
      if (pdfUri.host != serverUri.host || pdfUri.port != serverUri.port) {
        downloadUrl = pdfUri
            .replace(
              scheme: serverUri.scheme,
              host: serverUri.host,
              port: serverUri.port,
            )
            .toString();
      }
      return downloadUrl;
    }
    return null;
  }

  Future<Map<String, dynamic>?> fetchMyReferral() async {
    if (_token == null) return null;
    try {
      final response = await _client
          .get(Uri.parse('$baseUrl/referrals/me'), headers: _authHeaders)
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        return body['data'] as Map<String, dynamic>?;
      }
    } catch (e) {
      debugPrint('Fetch My Referral Error: $e');
    }
    return null;
  }

  Future<Map<String, dynamic>?> calculateLogistics({
    required int days,
    required int members,
    String? trailSlug,
  }) async {
    final cacheKey = 'logistics_${days}_${members}_${trailSlug ?? 'default'}';

    // Try to load from cache first if we want instant result or are offline
    try {
      final cached = await LocalDatabaseService.instance.getLogistics(cacheKey);
      if (cached != null && isOffline) {
        return cached;
      }
    } catch (e) {
      debugPrint('Error getting cached logistics: $e');
    }

    try {
      final uri = Uri.parse('$baseUrl/logistics/calculate').replace(
        queryParameters: {
          'days': days.toString(),
          'members': members.toString(),
          if (trailSlug != null) 'trail': trailSlug,
        },
      );

      final response = await _client
          .get(uri, headers: _publicHeaders)
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as Map<String, dynamic>?;
        if (data != null) {
          await LocalDatabaseService.instance.saveLogistics(cacheKey, data);
          setOffline(false);
          return data;
        }
      }
    } catch (e) {
      debugPrint('Calculate Logistics Error: $e');
      setOffline(true);
      // Return cached data as fallback on network error
      return await LocalDatabaseService.instance.getLogistics(cacheKey);
    }
    return null;
  }

  Future<List<dynamic>> fetchCashbackHistory() async {
    await fetchCashback();
    return _cashbackHistory
        .map(
          (e) => {
            'id': e.id,
            'amount': e.amount,
            'type': e.type,
            'description': e.description,
            'created_at': e.createdAt,
          },
        )
        .toList();
  }

  Future<List<dynamic>> fetchCashbackWithdrawals() async {
    await fetchCashback();
    return _cashbackWithdrawals
        .map(
          (e) => {
            'id': e.id,
            'amount': e.amount,
            'bank_name': e.bankName,
            'account_number': e.accountNumber,
            'account_name': e.accountName,
            'status': e.status,
            'proof_of_transfer': e.proofOfTransfer,
            'created_at': e.createdAt,
          },
        )
        .toList();
  }

  /// 🚀 PERFORMANCE: Pre-cache common logistics scenarios for offline use.
  Future<void> syncLogisticsData() async {
    if (isOffline || _trails.isEmpty) return;

    debugPrint('Syncing logistics data for offline use...');
    final List<String> trailSlugs = _trails
        .map((t) => t['slug'].toString())
        .toList();

    // Limit sync to common scenarios to avoid overloading
    final commonDays = [2, 3];
    final commonMembers = [2, 4, 6];

    for (final slug in trailSlugs) {
      for (final d in commonDays) {
        for (final m in commonMembers) {
          try {
            await calculateLogistics(days: d, members: m, trailSlug: slug);
          } catch (_) {}
        }
      }
    }
    debugPrint('Logistics sync completed.');
  }
}
