import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:hiker_mobile_app/services/api_service.dart';

http.Response _json(Map<String, dynamic> body, int status) => http.Response(
      jsonEncode(body),
      status,
      headers: {'content-type': 'application/json'},
    );

/// MockClient yang mensimulasikan endpoint backend yang dipakai alur login.
MockClient _mockApi({required http.Response Function(http.Request) onLogin}) {
  return MockClient((request) async {
    final path = request.url.path;
    if (path.endsWith('/auth/settings')) {
      return _json({'data': <String, dynamic>{}}, 200);
    }
    if (path.endsWith('/settings')) {
      return _json({'data': <String, dynamic>{}}, 200);
    }
    if (path.endsWith('/login')) {
      return onLogin(request);
    }
    if (path.endsWith('/profile')) {
      return _json({
        'data': {'id': 1, 'name': 'Test User', 'email': 'test@example.com'},
      }, 200);
    }
    if (path.endsWith('/bookings')) {
      return _json({'data': <dynamic>[]}, 200);
    }
    return _json({'message': 'not found'}, 404);
  });
}

void main() {
  setUp(() {
    FlutterSecureStorage.setMockInitialValues({});
    SharedPreferences.setMockInitialValues({});
  });

  test('login sukses: menyimpan token dan menandai isLoggedIn', () async {
    final api = ApiService(
      client: _mockApi(
        onLogin: (_) => _json({'data': {'token': 'tok-123'}}, 200),
      ),
      baseUrl: 'http://test.local/api/v1',
    );
    addTearDown(api.stopNotificationPolling);

    final result = await api.login('test@example.com', 'password123');

    expect(result['success'], isTrue);
    expect(api.isLoggedIn, isTrue);
    expect(api.token, 'tok-123');
  });

  test('login gagal: kredensial salah → pesan dari server', () async {
    final api = ApiService(
      client: _mockApi(
        onLogin: (_) => _json({'message': 'Email atau password salah'}, 401),
      ),
      baseUrl: 'http://test.local/api/v1',
    );
    addTearDown(api.stopNotificationPolling);

    final result = await api.login('test@example.com', 'salah');

    expect(result['success'], isFalse);
    expect(result['message'], 'Email atau password salah');
    expect(api.isLoggedIn, isFalse);
  });

  test('login gagal: network error → pesan tidak dapat terhubung', () async {
    final api = ApiService(
      client: MockClient((request) async {
        throw http.ClientException('connection refused');
      }),
      baseUrl: 'http://test.local/api/v1',
    );
    addTearDown(api.stopNotificationPolling);

    final result = await api.login('test@example.com', 'password123');

    expect(result['success'], isFalse);
    expect(result['message'], 'Tidak dapat terhubung ke server');
    expect(api.isLoggedIn, isFalse);
  });
}
