import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:google_fonts/google_fonts.dart';
import '../providers/trail_map_provider.dart';
import '../../../core/theme/gede_trek_colors.dart';

class MapFABs extends ConsumerWidget {
  const MapFABs({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final isSatellite = ref.watch(trailMapProvider.select((s) => s.isSatelliteMode));

    return Positioned(
      right: 16,
      top: 16,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          _fabIcon(
            iconData: isSatellite ? Icons.map_rounded : Icons.satellite_alt_rounded,
            label: isSatellite ? 'Peta Jalan' : 'Satelit',
            onTap: () => ref.read(trailMapProvider.notifier).toggleSatelliteMode(),
            isActive: isSatellite,
          ),
          const SizedBox(height: 10),
          _fab(
            icon: 'assets/icons/navigation/location.svg',
            label: 'Lokasi Saya',
            onTap: () => ref.read(trailMapProvider.notifier).centerOnLocation(),
            delay: 0,
          ),
        ],
      ),
    );
  }

  Widget _fabIcon({
    required IconData iconData,
    required String label,
    required VoidCallback onTap,
    bool isActive = false,
  }) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: onTap,
            borderRadius: BorderRadius.circular(8),
            child: Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: isActive ? GedeTrekColors.primary : Colors.white,
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.1),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Icon(
                iconData,
                color: isActive ? Colors.white : GedeTrekColors.primary,
                size: 22,
              ),
            ),
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 8.5,
            fontWeight: FontWeight.bold,
            color: const Color(0xFF1F2937),
          ),
        ),
      ],
    );
  }

  Widget _fab({
    required String icon,
    required String label,
    required VoidCallback onTap,
    required int delay,
  }) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: onTap,
            borderRadius: BorderRadius.circular(8),
            child: Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.1),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Padding(
                padding: const EdgeInsets.all(11),
                child: SvgPicture.asset(
                  icon,
                  colorFilter: const ColorFilter.mode(
                    GedeTrekColors.primary,
                    BlendMode.srcIn,
                  ),
                  fit: BoxFit.contain,
                ),
              ),
            ),
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 8.5,
            fontWeight: FontWeight.bold,
            color: const Color(0xFF1F2937),
            shadows: const [
              Shadow(
                color: Colors.white,
                offset: Offset(0, 1),
                blurRadius: 4,
              ),
              Shadow(
                color: Colors.white,
                offset: Offset(0, -1),
                blurRadius: 4,
              ),
              Shadow(
                color: Colors.white,
                offset: Offset(1, 0),
                blurRadius: 4,
              ),
              Shadow(
                color: Colors.white,
                offset: Offset(-1, 0),
                blurRadius: 4,
              ),
            ],
          ),
        ),
      ],
    ).animate().slideX(
      begin: 0.5,
      end: 0,
      duration: 300.ms,
      delay: delay.ms,
      curve: Curves.easeOutCubic,
    ).fadeIn(
      duration: 300.ms,
      delay: delay.ms,
    );
  }
}
