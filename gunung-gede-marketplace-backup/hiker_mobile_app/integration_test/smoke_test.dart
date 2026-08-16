import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

import 'package:hiker_mobile_app/main.dart' as app;

/// Smoke E2E test: app boot tanpa crash → splash → salah satu layar utama
/// (onboarding / login / dashboard).
///
/// Jalankan (device/emulator tersambung):
///   cd hiker_mobile_app
///   flutter test integration_test/smoke_test.dart -d <device> \
///     --dart-define=API_BASE_URL=http://100.113.128.16:8000
void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('app boot → splash → layar utama', (tester) async {
    app.main();

    // Frame pertama (splash)
    await tester.pump();
    expect(find.byType(app.HikerApp), findsOneWidget);

    // Tunggu inisialisasi ApiService + navigasi splash (fallback 3 detik)
    // + transisi. Bounded pumps: dashboard punya animasi berulang sehingga
    // pumpAndSettle tidak akan pernah settle.
    for (var i = 0; i < 50; i++) {
      await tester.pump(const Duration(milliseconds: 200)); // total 10 dtk
    }

    // Harus mencapai salah satu layar utama. Robust terhadap status login:
    // token lama di device → dashboard; tanpa token → onboarding/login.
    final onRootScreen =
        find.text('GEDE BOOKING').evaluate().isNotEmpty ||
            find.text('MASUK AKUN').evaluate().isNotEmpty ||
            find.text('Dashboard').evaluate().isNotEmpty;
    expect(
      onRootScreen,
      isTrue,
      reason: 'App harus mencapai onboarding/login/dashboard setelah splash',
    );
  });
}
