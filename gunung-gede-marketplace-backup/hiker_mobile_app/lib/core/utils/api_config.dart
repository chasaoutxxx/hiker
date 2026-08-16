class ApiConfig {
  /// Production: HTTPS endpoint (default).
  /// Override via `--dart-define=API_BASE_URL=...` for dev/staging.
  ///
  /// Example: `flutter run --dart-define=API_BASE_URL=http://localhost:8000`
  static String get serverBaseUrl => const String.fromEnvironment(
        'API_BASE_URL',
        defaultValue: 'https://gedebooking.com',
      );

  static String get baseUrl => '$serverBaseUrl/api/v1';

  /// True if API_BASE_URL was explicitly provided via dart-define.
  static bool get isOverridden => const bool.fromEnvironment(
        'API_BASE_URL_OVERRIDE',
        defaultValue: false,
      );
}
