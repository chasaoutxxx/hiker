import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../../trails/models/trail_point.dart';

class PoiDetailScreen extends StatelessWidget {
  final TrailPoint point;
  const PoiDetailScreen({super.key, required this.point});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(backgroundColor: Colors.white, foregroundColor: Colors.black87, elevation: 0, scrolledUnderElevation: 0,
        title: Text(point.name, style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.black87)),
        centerTitle: true,
        bottom: PreferredSize(preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1))),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(children: [
          // Hero card
          Container(width: double.infinity, padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(color: GedeTrekColors.primaryContainer, borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.2))),
            child: Column(children: [
              const Icon(Icons.pin_drop_rounded, color: GedeTrekColors.primary, size: 36),
              const SizedBox(height: 12),
              Text(point.name, style: GoogleFonts.hankenGrotesk(fontSize: 20, fontWeight: FontWeight.w900, color: GedeTrekColors.textPrimary)),
              const SizedBox(height: 4),
              Container(padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                decoration: BoxDecoration(color: GedeTrekColors.primary, borderRadius: BorderRadius.circular(8)),
                child: Text(point.type.label, style: GoogleFonts.hankenGrotesk(fontSize: 10, fontWeight: FontWeight.w800, color: Colors.white))),
            ]),
          ),
          const SizedBox(height: 16),

          // Stats grid
          Container(width: double.infinity, padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8, offset: const Offset(0, 4))]),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('INFORMASI', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: GedeTrekColors.primary, letterSpacing: 1)),
              const SizedBox(height: 12),
              if (point.elevation != null) _statRow(Icons.height_rounded, 'Elevasi', ' mdpl'),
              if (point.distanceFromBasecamp != null) _statRow(Icons.straighten_rounded, 'Jarak dari Basecamp', ' km'),
              if (point.estimatedTime != null) _statRow(Icons.timer_outlined, 'Estimasi Waktu', point.estimatedTime!),
            ]),
          ),
          const SizedBox(height: 16),

          // Description
          if (point.description != null && point.description!.isNotEmpty)
            Container(width: double.infinity, padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8),
                boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8, offset: const Offset(0, 4))]),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('DESKRIPSI', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: GedeTrekColors.primary, letterSpacing: 1)),
                const SizedBox(height: 8),
                Text(point.description!, style: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.textSecondary, height: 1.5)),
              ]),
            ),
          const SizedBox(height: 40),
        ]),
      ),
    );
  }

  Widget _statRow(IconData icon, String label, String value) {
    return Padding(padding: const EdgeInsets.only(bottom: 10), child: Row(children: [
      Icon(icon, size: 16, color: GedeTrekColors.textSecondary),
      const SizedBox(width: 8),
      Expanded(child: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.textSecondary))),
      Text(value, style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w800, color: GedeTrekColors.textPrimary)),
    ]));
  }
}
