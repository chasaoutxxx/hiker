import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../models/trail_point.dart';
import '../providers/trail_map_provider.dart';
import 'location_bottom_sheet.dart';
import '../../../core/theme/gede_trek_colors.dart';

class SelectedPointCard extends ConsumerWidget {
  final TrailPoint point;

  const SelectedPointCard({super.key, required this.point});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final color = Color(int.parse(point.type.iconColorHex.replaceFirst('#', '0xFF')));

    return Container(
      margin: const EdgeInsets.fromLTRB(16, 0, 16, 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            headerRow(context, ref, color),
            const SizedBox(height: 12),
            statsRow(color),
            if (point.description != null && point.description!.isNotEmpty) ...[
              const SizedBox(height: 12),
              descriptionSection(),
              const SizedBox(height: 12),
            ],
            actionButtons(context, ref),
          ],
        ),
      ),
    ).animate().fadeIn(duration: 350.ms).slideY(begin: 0.15, end: 0);
  }

  Widget headerRow(BuildContext context, WidgetRef ref, Color accentColor) {
    return Row(
      children: [
        Container(
          width: 40,
          height: 40,
          padding: const EdgeInsets.all(9),
          decoration: BoxDecoration(
            color: accentColor.withValues(alpha: 0.12),
            shape: BoxShape.circle,
          ),
          child: SvgPicture.asset(
            point.type.svgAsset,
            colorFilter: ColorFilter.mode(accentColor, BlendMode.srcIn),
            fit: BoxFit.contain,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                point.name,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.w900,
                  color: const Color(0xFF1F2937),
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 2),
              Text(
                point.type.label,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 10,
                  fontWeight: FontWeight.w700,
                  color: accentColor,
                ),
              ),
            ],
          ),
        ),
        IconButton(
          icon: SvgPicture.asset(
            'assets/icons/navigation/close.svg',
            colorFilter: const ColorFilter.mode(
              Color(0xFF9CA3AF),
              BlendMode.srcIn,
            ),
            width: 16,
            height: 16,
          ),
          onPressed: () {
            ref.read(trailMapProvider.notifier).selectPoint(null);
          },
          padding: EdgeInsets.zero,
          constraints: const BoxConstraints(),
        ),
      ],
    );
  }

  Widget statsRow(Color accentColor) {
    return Row(
      children: [
        statItem(
          icon: 'assets/icons/tracking/distance.svg',
          label: 'Jarak',
          value: point.distanceFromBasecamp != null
              ? '${point.distanceFromBasecamp!.toStringAsFixed(1)} km'
              : '-',
          accentColor: accentColor,
        ),
        const SizedBox(width: 8),
        statItem(
          icon: 'assets/icons/tracking/altitude.svg',
          label: 'Elevasi',
          value: point.elevation != null
              ? '${point.elevation!.toInt()} mdpl'
              : '-',
          accentColor: accentColor,
        ),
        const SizedBox(width: 8),
        statItem(
          icon: 'assets/icons/tracking/timer.svg',
          label: 'Estimasi',
          value: point.estimatedTime ?? '-',
          accentColor: accentColor,
        ),
      ],
    );
  }

  Widget statItem({
    required String icon,
    required String label,
    required String value,
    required Color accentColor,
  }) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
        decoration: BoxDecoration(
          color: GedeTrekColors.surfaceContainerLow,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Column(
          children: [
            SizedBox(
              width: 16,
              height: 16,
              child: SvgPicture.asset(
                icon,
                colorFilter: ColorFilter.mode(accentColor, BlendMode.srcIn),
                fit: BoxFit.contain,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              value,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                fontWeight: FontWeight.w800,
                color: const Color(0xFF1F2937),
              ),
            ),
            Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 8,
                fontWeight: FontWeight.w600,
                color: GedeTrekColors.onSurfaceVariant,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget descriptionSection() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'DESKRIPSI',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 10,
            fontWeight: FontWeight.w800,
            color: GedeTrekColors.primary,
            letterSpacing: 0.5,
          ),
        ),
        const SizedBox(height: 6),
        Text(
          point.description ?? '',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            fontWeight: FontWeight.w500,
            color: GedeTrekColors.onSurfaceVariant,
            height: 1.4,
          ),
          maxLines: 3,
          overflow: TextOverflow.ellipsis,
        ),
      ],
    );
  }

  Widget actionButtons(BuildContext context, WidgetRef ref) {
    return Row(
      children: [
        Expanded(
          child: SizedBox(
            height: 40,
            child: OutlinedButton(
              onPressed: () {
                ref.read(trailMapProvider.notifier).selectPoint(null);
              },
              style: OutlinedButton.styleFrom(
                side: const BorderSide(color: Color(0xFFE5E7EB)),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
              child: FittedBox(
                fit: BoxFit.scaleDown,
                child: Text(
                  'Tutup',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: const Color(0xFF4B5563),
                  ),
                ),
              ),
            ),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: SizedBox(
            height: 40,
            child: ElevatedButton(
              onPressed: () {
                showModalBottomSheet(
                  context: context,
                  backgroundColor: Colors.transparent,
                  isScrollControlled: true,
                  builder: (_) => LocationBottomSheet(point: point),
                );
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: GedeTrekColors.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
                elevation: 0,
              ),
              child: FittedBox(
                fit: BoxFit.scaleDown,
                child: Text(
                  'Detail Info',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}
