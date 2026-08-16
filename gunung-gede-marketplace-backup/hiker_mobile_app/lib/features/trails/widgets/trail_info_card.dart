import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../models/trail_detail.dart';
import '../providers/trail_map_provider.dart';
import '../../../core/theme/gede_trek_colors.dart';

class TrailInfoCard extends ConsumerWidget {
  const TrailInfoCard({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(trailMapProvider);
    final detail = state.trailDetail.valueOrNull;
    final isLoading = state.isLoading;

    if (isLoading && detail == null) {
      return const SizedBox.shrink();
    }

    if (detail == null) {
      return const SizedBox.shrink();
    }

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
            headerRow(detail),
            const SizedBox(height: 12),
            statsRow(detail),
          ],
        ),
      ),
    ).animate().fadeIn(duration: 400.ms).slideY(begin: 0.2, end: 0);
  }

  Widget headerRow(TrailDetail detail) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                detail.name,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w900,
                  color: const Color(0xFF1F2937),
                ),
              ),
              const SizedBox(height: 2),
              Row(
                children: [
                  difficultyBadge(detail.difficultyLabel),
                  const SizedBox(width: 8),
                  Text(
                    detail.totalDistanceKm != null
                        ? '${detail.totalDistanceKm!.toStringAsFixed(1)} km'
                        : '-',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: GedeTrekColors.onSurfaceVariant,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget difficultyBadge(String label) {
    Color bg;
    Color fg;
    switch (label) {
      case 'Mudah':
        bg = const Color(0xFFD1FAE5);
        fg = const Color(0xFF065F46);
        break;
      case 'Sedang':
        bg = const Color(0xFFFEF3C7);
        fg = const Color(0xFF92400E);
        break;
      case 'Sulit':
        bg = const Color(0xFFFEE2E2);
        fg = const Color(0xFF991B1B);
        break;
      case 'Ekstrem':
        bg = const Color(0xFFF3E8FF);
        fg = const Color(0xFF6D28D9);
        break;
      default:
        bg = GedeTrekColors.surfaceContainerLow;
        fg = GedeTrekColors.onSurfaceVariant;
    }
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label,
        style: GoogleFonts.hankenGrotesk(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: fg,
        ),
      ),
    );
  }

  Widget statsRow(TrailDetail detail) {
    return Row(
      children: [
        statItem(
          icon: 'assets/icons/tracking/distance.svg',
          label: 'Total Jarak',
          value: detail.totalDistanceKm != null
              ? '${detail.totalDistanceKm!.toStringAsFixed(1)} km'
              : '-',
        ),
        const SizedBox(width: 8),
        statItem(
          icon: 'assets/icons/tracking/altitude.svg',
          label: 'Elevasi Naik',
          value: detail.elevationAscent != null
              ? '${detail.elevationAscent} m'
              : (detail.elevationM != null ? '${detail.elevationM} m' : '-'),
        ),
        const SizedBox(width: 8),
        statItem(
          icon: 'assets/icons/hiking/mountain_range.svg',
          label: 'Estimasi',
          value: detail.estimatedHours != null
              ? '${detail.estimatedHours} jam'
              : '-',
        ),
        const SizedBox(width: 8),
        statItem(
          icon: 'assets/icons/weather/temperature.svg',
          label: 'Cuaca',
          value: detail.temperatureMin != null && detail.temperatureMax != null
              ? '${detail.temperatureMin}°/${detail.temperatureMax}°'
              : '-',
        ),
      ],
    );
  }

  Widget statItem({
    required String icon,
    required String label,
    required String value,
  }) {
    return Expanded(
      child: Column(
        children: [
          SizedBox(
            width: 22,
            height: 22,
            child: SvgPicture.asset(
              icon,
              colorFilter: const ColorFilter.mode(
                GedeTrekColors.primary,
                BlendMode.srcIn,
              ),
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
    );
  }
}
