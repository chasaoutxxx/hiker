import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import 'package:hiker_mobile_app/screens/faq_screen.dart';
import 'package:hiker_mobile_app/screens/terms_screen.dart';
import 'package:hiker_mobile_app/screens/privacy_policy_screen.dart';
import 'package:hiker_mobile_app/features/trails/screens/trail_map_screen.dart';
import 'package:hiker_mobile_app/features/trails/screens/trail_points_list_screen.dart';
import 'trail_comparison_screen.dart';
import 'safety_guide_screen.dart';
import 'regulation_screen.dart';
import 'flora_fauna_screen.dart';
import '../../checklist/screens/packing_checklist_screen.dart';
import '../../achievements/screens/achievement_screen.dart';
import 'package:latlong2/latlong.dart';
import '../../trails/services/tile_cache_service.dart';
import '../../trips/screens/live_recording_screen.dart';
import '../../trips/screens/trip_history_screen.dart';
import 'package:hiker_mobile_app/screens/logistics_calculator_screen.dart';

class _MenuItem {
  final IconData icon;
  final Color iconColor;
  final String title;
  final String desc;
  final String route;
  final bool isHero;

  const _MenuItem({
    required this.icon,
    required this.iconColor,
    required this.title,
    required this.desc,
    required this.route,
    this.isHero = false,
  });
}

class _MenuSection {
  final String title;
  final List<_MenuItem> items;

  const _MenuSection({required this.title, required this.items});
}

class GuideDashboardScreen extends StatelessWidget {
  const GuideDashboardScreen({super.key});

  static final _sections = [
    _MenuSection(title: 'PERSIAPAN', items: [
      _MenuItem(
        icon: Icons.calculate_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Kalkulator Logistik',
        desc: 'Hitung estimasi air, gas, tenda & porsi makan rombongan',
        route: 'calculator',
        isHero: true,
      ),
      _MenuItem(
        icon: Icons.checklist_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Checklist Perlengkapan',
        desc: 'Ceklis peralatan sesuai tingkat kesulitan pendakian',
        route: 'checklist',
      ),
      _MenuItem(
        icon: Icons.gavel_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Regulasi & Tips',
        desc: 'Syarat, larangan, dan tips keselamatan pendakian',
        route: 'regulation',
      ),
      _MenuItem(
        icon: Icons.question_answer_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'FAQ',
        desc: 'Pertanyaan yang sering diajukan seputar pendakian',
        route: 'faq',
      ),
    ]),
    _MenuSection(title: 'JALUR & NAVIGASI', items: [
      _MenuItem(
        icon: Icons.explore_rounded,
        iconColor: Colors.white,
        title: 'Rekam Pendakian',
        desc: 'Lacak posisi GPS, elevasi real-time & rute trek offline',
        route: 'record',
        isHero: true,
      ),
      _MenuItem(
        icon: Icons.history_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Riwayat Pendakian',
        desc: 'Lihat arsip rekam trek GPS & statistik pendakian Anda',
        route: 'trip_history',
      ),
      _MenuItem(
        icon: Icons.download_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Unduh Peta Offline',
        desc: 'Simpan peta Gunung Gede untuk navigasi tanpa sinyal',
        route: 'download_map',
      ),
      _MenuItem(
        icon: Icons.compare_arrows_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Bandingkan Jalur',
        desc: 'Cibodas vs Gunung Putri vs Selabintana',
        route: 'compare',
      ),
      _MenuItem(
        icon: Icons.list_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Titik Sepanjang Jalur',
        desc: 'Semua titik pos dengan peta, elevasi & estimasi waktu',
        route: 'poi',
      ),
      _MenuItem(
        icon: Icons.map_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Peta Jalur Interaktif',
        desc: 'Peta visual dengan lokasi GPS & penanda pos offline',
        route: 'map',
      ),
    ]),
    _MenuSection(title: 'KESELAMATAN', items: [
      _MenuItem(
        icon: Icons.medical_services_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Panduan Keselamatan & P3K',
        desc: 'Pertolongan hipotermia, AMS, dehidrasi, dan P3K',
        route: 'safety',
      ),
    ]),
    _MenuSection(title: 'EKSPLORASI', items: [
      _MenuItem(
        icon: Icons.nature_people_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Flora & Fauna',
        desc: 'Edelweiss, lutung jawa, elang jawa & keanekaragaman hayati',
        route: 'flora',
      ),
    ]),
    _MenuSection(title: 'INFORMASI & LEGAL', items: [
      _MenuItem(
        icon: Icons.description_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Syarat & Ketentuan',
        desc: 'Ketentuan penggunaan layanan',
        route: 'terms',
      ),
      _MenuItem(
        icon: Icons.verified_user_rounded,
        iconColor: GedeTrekColors.primary,
        title: 'Kebijakan Privasi',
        desc: 'Perlindungan data pribadi Anda',
        route: 'privacy',
      ),
    ]),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          'Panduan Pendakian',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.black87,
          ),
        ),
        centerTitle: true,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1,
          ),
        ),
      ),
      body: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: _sections.length,
        itemBuilder: (_, sectionIdx) {
          final section = _sections[sectionIdx];
          return _buildSection(context, section);
        },
      ),
    );
  }

  Widget _buildSection(BuildContext context, _MenuSection section) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(left: 4, top: 12, bottom: 10),
          child: Text(
            section.title,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
              letterSpacing: 1.2,
            ),
          ),
        ),
        ...section.items.map((item) => _buildItemCard(context, item)),
        const SizedBox(height: 12),
      ],
    );
  }

  Widget _buildItemCard(BuildContext context, _MenuItem item) {
    if (item.isHero) {
      return _buildHeroMenuCard(context, item);
    }
    return _buildStandardMenuCard(context, item);
  }

  Widget _buildHeroMenuCard(BuildContext context, _MenuItem item) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [GedeTrekColors.primary, Color(0xFF0D9488)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: GedeTrekColors.primary.withValues(alpha: 0.25),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: () => _navigate(context, item.route),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                // Clean standalone icon without container box
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  child: Icon(item.icon, color: Colors.white, size: 28),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [

                      Text(
                        item.title,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 15,
                          fontWeight: FontWeight.w900,
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        item.desc,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                          color: Colors.white.withValues(alpha: 0.92),
                          height: 1.3,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Icon(Icons.arrow_forward_rounded, color: Colors.white, size: 18),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildStandardMenuCard(BuildContext context, _MenuItem item) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: () => _navigate(context, item.route),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
            child: Row(
              children: [
                // Clean standalone icon without container box
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  child: Icon(item.icon, color: GedeTrekColors.primary, size: 24),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        item.title,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w800,
                          color: GedeTrekColors.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        item.desc,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                          color: const Color(0xFF334155),
                          height: 1.3,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Icon(Icons.chevron_right_rounded, color: Colors.grey.shade400, size: 16),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _navigate(BuildContext context, String route) {
    if (route == 'download_map') {
      _showDownloadMapDialog(context);
      return;
    }
    Widget screen;
    switch (route) {
      case 'calculator': screen = const LogisticsCalculatorScreen(); break;
      case 'record': screen = const LiveRecordingScreen(); break;
      case 'trip_history': screen = const TripHistoryScreen(); break;
      case 'compare': screen = const TrailComparisonScreen(); break;
      case 'poi': screen = const TrailPointsListScreen(initialSlug: 'cibodas'); break;
      case 'map': screen = const TrailMapScreen(trailSlug: 'jalur-cibodas'); break;
      case 'checklist': screen = const PackingChecklistScreen(); break;
      case 'regulation': screen = const RegulationScreen(); break;
      case 'faq': screen = const FaqScreen(); break;
      case 'safety': screen = const SafetyGuideScreen(); break;
      case 'flora': screen = const FloraFaunaScreen(); break;
      case 'achievement': screen = const AchievementScreen(); break;
      case 'terms': screen = const TermsScreen(); break;
      case 'privacy': screen = const PrivacyPolicyScreen(); break;
      default: return;
    }
    Navigator.push(context, MaterialPageRoute(builder: (_) => screen));
  }

  void _showDownloadMapDialog(BuildContext context) {
    double progress = 0.0;
    bool downloading = false;
    bool finished = false;

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) {
          return AlertDialog(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            title: Row(
              children: [
                Icon(Icons.download_rounded, color: GedeTrekColors.primary),
                const SizedBox(width: 8),
                Text(
                  'Peta Offline Jalur',
                  style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 16),
                ),
              ],
            ),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Unduh ubin peta topografi Google Maps HD untuk wilayah Gunung Gede Pangrango (Cibodas, Gunung Putri, Selabintana).',
                  style: GoogleFonts.hankenGrotesk(fontSize: 13, height: 1.4),
                ),
                const SizedBox(height: 16),
                if (downloading) ...[
                  LinearProgressIndicator(
                    value: progress,
                    color: GedeTrekColors.primary,
                    backgroundColor: Colors.grey.shade200,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Mengunduh ubin peta: ${(progress * 100).toStringAsFixed(0)}%',
                    style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.bold, color: GedeTrekColors.primary),
                  ),
                ] else if (finished) ...[
                  Row(
                    children: [
                      Icon(Icons.check_circle_rounded, color: GedeTrekColors.success, size: 20),
                      const SizedBox(width: 6),
                      Text(
                        'Peta berhasil tersimpan di HP!',
                        style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.bold, color: GedeTrekColors.success),
                      ),
                    ],
                  ),
                ],
              ],
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(ctx),
                child: Text(finished ? 'Tutup' : 'Batal', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold)),
              ),
              if (!downloading && !finished)
                ElevatedButton(
                  onPressed: () async {
                    setDialogState(() {
                      downloading = true;
                      progress = 0.1;
                    });

                    final service = TileCacheService();
                    final samplePoints = [
                      const LatLng(-6.739775, 106.996163), // Cibodas
                      const LatLng(-6.772500, 106.974000), // Puncak Gede
                      const LatLng(-6.780000, 107.005000), // GP / Suryakencana
                    ];

                    await service.downloadTrailMap(
                      trailSlug: 'gunung-gede-offline-region',
                      routePoints: samplePoints,
                      onProgress: (p) {
                        setDialogState(() => progress = p);
                      },
                    );

                    setDialogState(() {
                      downloading = false;
                      finished = true;
                    });
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: GedeTrekColors.primary,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                  child: Text('Unduh Sekarang', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, color: Colors.white)),
                ),
            ],
          );
        },
      ),
    );
  }
}
