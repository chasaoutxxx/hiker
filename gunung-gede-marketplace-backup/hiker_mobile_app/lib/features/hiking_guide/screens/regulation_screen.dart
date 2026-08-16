import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../models/hiking_data.dart';

class RegulationScreen extends StatefulWidget {
  const RegulationScreen({super.key});

  @override
  State<RegulationScreen> createState() => _RegulationScreenState();
}

class _RegulationScreenState extends State<RegulationScreen> {
  @override
  Widget build(BuildContext context) {
    final regs = Regulation.all();
    final safetyGuides = SafetyGuide.all();

    // Grouping regulations into categories
    final regSimaksi = regs.where((r) =>
      r.title.contains('Umum') ||
      r.title.contains('Dokumen') ||
      r.title.contains('Check-In') ||
      r.title.contains('Etika') ||
      r.title.contains('Sanksi')
    ).toList();

    final regLogistik = regs.where((r) =>
      r.title.contains('Perlengkapan') ||
      r.title.contains('Logistik')
    ).toList();

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: const Color(0xFF012D1D),
        foregroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        iconTheme: const IconThemeData(color: Colors.white),
        title: Text(
          'Regulasi & Tips Pendakian',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 17,
            fontWeight: FontWeight.w900,
            color: Colors.white,
          ),
        ),
        centerTitle: true,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // SECTION 1: REGULASI SIMAKSI
          _buildSectionHeader(
            title: 'REGULASI & SYARAT SIMAKSI TNGGP',
            subtitle: 'Aturan resmi, dokumen wajib, dan alur check-in',
            icon: Icons.gavel_rounded,
            color: const Color(0xFF047857),
            bgColor: const Color(0xFFECFDF5),
          ),
          const SizedBox(height: 10),
          ...regSimaksi.map((r) => _buildRegulationCard(r)),
          const SizedBox(height: 20),

          // SECTION 2: HIPOTERMIA & SAFETY P3K
          _buildSectionHeader(
            title: 'TIPS KESELAMATAN, HIPOTERMIA & P3K',
            subtitle: 'Penanganan darurat hipotermia, AMS, dehidrasi & P3K',
            icon: Icons.medical_services_rounded,
            color: const Color(0xFFB91C1C),
            bgColor: const Color(0xFFFEF2F2),
          ),
          const SizedBox(height: 10),
          ...safetyGuides.map((g) => _buildSafetyGuideCard(g)),
          const SizedBox(height: 20),

          // SECTION 3: PERLENGKAPAN & LOGISTIK
          _buildSectionHeader(
            title: 'PERLENGKAPAN & TIPS LOGISTIK',
            subtitle: 'Daftar perlengkapan wajib & persiapan musim hujan',
            icon: Icons.backpack_rounded,
            color: const Color(0xFF1D4ED8),
            bgColor: const Color(0xFFEFF6FF),
          ),
          const SizedBox(height: 10),
          ...regLogistik.map((r) => _buildRegulationCard(r)),
          const SizedBox(height: 16),
        ],
      ),
    );
  }

  Widget _buildSectionHeader({
    required String title,
    required String subtitle,
    required IconData icon,
    required Color color,
    required Color bgColor,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Row(
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w900,
                    color: color,
                    letterSpacing: 0.5,
                  ),
                ),
                Text(
                  subtitle,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                    color: color.withValues(alpha: 0.8),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRegulationCard(Regulation r) {
    final iconMap = {
      'gavel': Icons.gavel_rounded,
      'id_card': Icons.badge_rounded,
      'check_in': Icons.fact_check_rounded,
      'etika': Icons.nature_people_rounded,
      'sanksi': Icons.warning_rounded,
      'perlengkapan': Icons.backpack_rounded,
    };
    final icon = iconMap[r.icon] ?? Icons.info_rounded;

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Theme(
        data: ThemeData(
          dividerColor: Colors.transparent,
          colorScheme: ColorScheme.fromSeed(
            seedColor: GedeTrekColors.primary,
            primary: GedeTrekColors.primary,
          ),
        ),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 2),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          collapsedShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          leading: Icon(icon, color: GedeTrekColors.primary, size: 22),
          title: Text(
            r.title,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(14, 0, 14, 14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: r.items
                    .map((item) => Padding(
                          padding: const EdgeInsets.only(bottom: 6),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Icon(
                                Icons.check_circle_rounded,
                                size: 15,
                                color: GedeTrekColors.primary,
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  item,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 12,
                                    color: GedeTrekColors.textSecondary,
                                    height: 1.4,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ))
                    .toList(),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSafetyGuideCard(SafetyGuide guide) {
    const color = Color(0xFFB91C1C);
    final sections = <Widget>[];

    if (guide.symptoms.isNotEmpty) {
      sections.add(Text(
        'GEJALA & TANDA-TANDA',
        style: GoogleFonts.hankenGrotesk(
          fontSize: 10,
          fontWeight: FontWeight.w900,
          color: color,
          letterSpacing: 0.8,
        ),
      ));
      sections.add(const SizedBox(height: 6));
      for (final s in guide.symptoms) {
        sections.add(Padding(
          padding: const EdgeInsets.only(bottom: 4),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.error_outline_rounded, size: 14, color: color),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  s,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    color: GedeTrekColors.textSecondary,
                    height: 1.35,
                  ),
                ),
              ),
            ],
          ),
        ));
      }
      sections.add(const SizedBox(height: 10));
    }

    if (guide.actions.isNotEmpty) {
      if (guide.symptoms.isNotEmpty) {
        sections.add(Divider(color: Colors.grey.shade200, height: 1));
        sections.add(const SizedBox(height: 8));
      }
      sections.add(Text(
        'TINDAKAN PERTOLONGAN & PENANGANAN',
        style: GoogleFonts.hankenGrotesk(
          fontSize: 10,
          fontWeight: FontWeight.w900,
          color: const Color(0xFF047857),
          letterSpacing: 0.8,
        ),
      ));
      sections.add(const SizedBox(height: 6));
      for (int i = 0; i < guide.actions.length; i++) {
        sections.add(Padding(
          padding: const EdgeInsets.only(bottom: 5),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.check_circle_rounded, size: 14, color: Color(0xFF047857)),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  guide.actions[i],
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    color: GedeTrekColors.textSecondary,
                    height: 1.35,
                  ),
                ),
              ),
            ],
          ),
        ));
      }
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Theme(
        data: ThemeData(
          dividerColor: Colors.transparent,
          colorScheme: ColorScheme.fromSeed(
            seedColor: color,
            primary: color,
          ),
        ),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 2),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          collapsedShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          leading: const Icon(Icons.health_and_safety_rounded, color: color, size: 22),
          title: Text(
            guide.title,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(14, 0, 14, 14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: sections,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
