import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../models/hiking_data.dart';

class FloraFaunaScreen extends StatelessWidget {
  const FloraFaunaScreen({super.key});

  IconData _getFloraFaunaIcon(String iconType) {
    switch (iconType) {
      case 'pine_tree': return Icons.local_florist_rounded; // Edelweiss
      case 'forest': return Icons.park_rounded; // Lutung Jawa (living in forest)
      case 'mountain_peak': return Icons.flutter_dash_rounded; // Elang Jawa (bird)
      case 'tree': return Icons.park_rounded; // Hutan Hujan
      case 'volcano': return Icons.local_fire_department_rounded; // Kawah Gede (active fire/sulfur)
      case 'trail': return Icons.terrain_rounded; // Savana
      default: return Icons.eco_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final items = FloraFauna.all();

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(backgroundColor: Colors.white, foregroundColor: Colors.black87, elevation: 0, scrolledUnderElevation: 0,
        title: Text('Flora & Fauna', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.black87)),
        centerTitle: true,
        bottom: PreferredSize(preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1))),
      body: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: items.length,
        itemBuilder: (_, i) => Container(
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
                blurRadius: 8,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: ExpansionTile(
            tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            collapsedShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            leading: ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: SizedBox(
                width: 50,
                height: 50,
                child: Image.asset(
                  items[i].imageAsset,
                  fit: BoxFit.cover,
                  errorBuilder: (context, error, stackTrace) => Container(
                    color: GedeTrekColors.primaryContainer,
                    child: Icon(_getFloraFaunaIcon(items[i].icon), color: GedeTrekColors.primary, size: 22),
                  ),
                ),
              ),
            ),
            title: Text(
              items[i].name,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 14,
                fontWeight: FontWeight.w800,
                color: GedeTrekColors.textPrimary,
              ),
            ),
            subtitle: Text(
              items[i].subtitle,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: GedeTrekColors.primary,
              ),
            ),
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                child: Text(
                  items[i].description,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    color: GedeTrekColors.textSecondary,
                    height: 1.5,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
