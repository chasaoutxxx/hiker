import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_trek_icon.dart';
import 'main_navigation_screen.dart';

import 'package:provider/provider.dart';
import '../services/api_service.dart';

class OnboardingScreen extends StatefulWidget {
  const OnboardingScreen({super.key});

  @override
  State<OnboardingScreen> createState() => _OnboardingScreenState();
}

class _OnboardingScreenState extends State<OnboardingScreen> {
  Map<String, dynamic>? _weatherData;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      final api = Provider.of<ApiService>(context, listen: false);
      final weather = await api.fetchWeather();
      if (mounted) setState(() => _weatherData = weather);
    });
  }

  @override
  Widget build(BuildContext context) {
    final temp = '${_weatherData?['current']?['temp'] ?? 12}°C';
    final condition = _weatherData?['current']?['condition'] ?? 'Cerah';

    final titleStyle = GoogleFonts.hankenGrotesk(
      fontSize: 26,
      fontWeight: FontWeight.w700,
      color: GedeTrekColors.onSurface,
      letterSpacing: -0.5,
    );

    final descStyle = GoogleFonts.hankenGrotesk(
      fontSize: 16,
      fontWeight: FontWeight.w400,
      color: GedeTrekColors.onSurfaceVariant,
      height: 1.5,
    );

    return Scaffold(
      backgroundColor: const Color(0xFF012D1D),
      body: Stack(
        children: [
          Positioned.fill(
            child: Image.asset(
              'assets/backgrounds/gede_bg.png',
              fit: BoxFit.cover,
            ),
          ),
          Positioned.fill(
            child: Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [
                    Colors.black.withValues(alpha: 0.3),
                    Colors.black.withValues(alpha: 0.75),
                  ],
                ),
              ),
            ),
          ),
          SafeArea(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20.0, vertical: 24.0),
              child: Stack(
                children: [
                  Column(
                    mainAxisAlignment: MainAxisAlignment.end,
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      Align(
                        alignment: Alignment.topCenter,
                        child: Container(
                          constraints: BoxConstraints(maxWidth: MediaQuery.of(context).size.width - 72),
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.9),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const GedeTrekIcon(GedeTrekIconGlyph.sun, size: 16, color: GedeTrekColors.primary),
                              const SizedBox(width: 8),
                              Flexible(
                                child: Text(
                                  'Suhu Puncak: $temp • $condition',
                                  style: GoogleFonts.hankenGrotesk(
                                    color: GedeTrekColors.primary,
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                  maxLines: 1,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const Spacer(),
                      Container(
                        padding: const EdgeInsets.all(24),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(8),
                          boxShadow: [
                            BoxShadow(color: Colors.black.withValues(alpha: 0.08), blurRadius: 16),
                          ],
                        ),
                        child: Column(
                          children: [
                            Text(
                              'GEDE BOOKING',
                              style: GoogleFonts.hankenGrotesk(
                                color: GedeTrekColors.primary,
                                fontSize: 20, fontWeight: FontWeight.w800, letterSpacing: 2.0,
                              ),
                            ),
                            const SizedBox(height: 24),
                            Text(
                              'Mulai Petualanganmu',
                              style: titleStyle, textAlign: TextAlign.center,
                            ),
                            const SizedBox(height: 8),
                            Padding(
                              padding: const EdgeInsets.symmetric(horizontal: 16.0),
                              child: Text(
                                'Persiapkan diri Anda untuk menaklukkan puncak megah Gede Pangrango dengan aman dan nyaman.',
                                style: descStyle, textAlign: TextAlign.center,
                              ),
                            ),
                            const SizedBox(height: 36),
                            SizedBox(
                              width: double.infinity, height: 56,
                              child: ElevatedButton(
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: GedeTrekColors.primary,
                                  foregroundColor: GedeTrekColors.onPrimary,
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                ),
                                onPressed: () {
                                  Navigator.pushReplacement(context, MaterialPageRoute(builder: (context) => const MainNavigationScreen()));
                                },
                                child: Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Text('Booking Tiket Sekarang', style: GoogleFonts.hankenGrotesk(fontSize: 16, fontWeight: FontWeight.bold)),
                                    const SizedBox(width: 8),
                                    const GedeTrekIcon(GedeTrekIconGlyph.arrowForward, size: 18, color: Colors.white),
                                  ],
                                ),
                              ),
                            ),
                            const SizedBox(height: 24),
                            Text(
                              'Dengan mendaftar, Anda menyetujui\nSyarat & Ketentuan serta Kebijakan Privasi kami.',
                              textAlign: TextAlign.center,
                              style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.onSurfaceVariant, fontSize: 11, height: 1.5),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
