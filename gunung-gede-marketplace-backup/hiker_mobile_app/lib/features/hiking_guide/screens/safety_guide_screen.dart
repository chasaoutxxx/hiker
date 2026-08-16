import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../models/hiking_data.dart';

class SafetyGuideScreen extends StatelessWidget {
  const SafetyGuideScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final guides = SafetyGuide.all();

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(backgroundColor: Colors.white, foregroundColor: Colors.black87, elevation: 0, scrolledUnderElevation: 0,
        title: Text('Keselamatan & P3K', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.black87)),
        centerTitle: true,
        bottom: PreferredSize(preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1))),
      body: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: guides.length,
        itemBuilder: (_, i) => _buildGuideCard(context, guides[i]),
      ),
    );
  }

  Widget _buildGuideCard(BuildContext context, SafetyGuide guide) {
    const color = GedeTrekColors.primary;
    final sections = <Widget>[];

    if (guide.symptoms.isNotEmpty) {
      sections.add(Text('GEJALA', style: GoogleFonts.hankenGrotesk(fontSize: 10, fontWeight: FontWeight.w800, color: color, letterSpacing: 1)));
      sections.add(const SizedBox(height: 6));
      for (final s in guide.symptoms) {
        sections.add(Padding(padding: const EdgeInsets.only(bottom: 4), child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          const Icon(Icons.circle, size: 4, color: color), const SizedBox(width: 8),
          Expanded(child: Text(s, style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.textSecondary))),
        ])));
      }
      sections.add(const SizedBox(height: 12));
    }

    if (guide.actions.isNotEmpty) {
      if (guide.symptoms.isNotEmpty) {
        sections.add(Divider(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)));
        sections.add(const SizedBox(height: 8));
      }
      sections.add(Text('TINDAKAN', style: GoogleFonts.hankenGrotesk(fontSize: 10, fontWeight: FontWeight.w800, color: color, letterSpacing: 1)));
      sections.add(const SizedBox(height: 6));
      for (int i = 0; i < guide.actions.length; i++) {
        sections.add(Padding(padding: const EdgeInsets.only(bottom: 4), child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('. ', style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w700, color: color)),
          Expanded(child: Text(guide.actions[i], style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.textSecondary))),
        ])));
      }
    }

    return Container(margin: const EdgeInsets.only(bottom: 12),
      child: Material(color: Colors.white, borderRadius: BorderRadius.circular(8), elevation: 0,
        shadowColor: Colors.black.withValues(alpha: 0.04),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          collapsedShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          leading: const Icon(Icons.warning_rounded, color: color, size: 24),
          title: Text(guide.title, style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w800, color: GedeTrekColors.textPrimary)),
          children: [Padding(padding: const EdgeInsets.fromLTRB(16, 0, 16, 16), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: sections))],
        ),
      ),
    );
  }
}
