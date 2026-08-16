import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/trail_point.dart';
import '../../../core/theme/gede_trek_colors.dart';

class LocationBottomSheet extends StatelessWidget {
  final TrailPoint point;

  const LocationBottomSheet({super.key, required this.point});

  @override
  Widget build(BuildContext context) {
    final color = Color(int.parse(point.type.iconColorHex.replaceFirst('#', '0xFF')));

    return DraggableScrollableSheet(
      initialChildSize: 0.52,
      minChildSize: 0.35,
      maxChildSize: 0.85,
      expand: false,
      builder: (context, scrollController) {
        return Container(
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(8)),
          ),
          child: ListView(
            controller: scrollController,
            padding: EdgeInsets.zero,
            children: [
              handleBar(),
              content(context, color),
            ],
          ),
        ).animate().fadeIn(duration: 300.ms).slideY(begin: 0.1, end: 0);
      },
    );
  }

  Widget handleBar() {
    return const Center(
      child: Padding(
        padding: EdgeInsets.only(top: 12, bottom: 4),
        child: SizedBox(
          width: 40,
          height: 4,
          child: DecoratedBox(
            decoration: BoxDecoration(
              color: Color(0xFFD1D5DB),
              borderRadius: BorderRadius.all(Radius.circular(2)),
            ),
          ),
        ),
      ),
    );
  }

  Widget content(BuildContext context, Color accentColor) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          headerRow(accentColor),
          const SizedBox(height: 16),
          infoGrid(accentColor),
          const SizedBox(height: 14),
          coordinatesCard(accentColor),
          if (point.description != null && point.description!.isNotEmpty) ...[
            const SizedBox(height: 16),
            descriptionSection(),
          ],
          const SizedBox(height: 16),
          hikingAdvisoryCard(accentColor),
          const SizedBox(height: 20),
          navigateButton(context),
        ],
      ),
    );
  }

  Widget coordinatesCard(Color accentColor) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: GedeTrekColors.surfaceContainerLow,
        border: Border.all(color: GedeTrekColors.outline.withValues(alpha: 0.2)),
      ),
      child: Row(
        children: [
          Icon(Icons.satellite_alt_outlined, size: 20, color: accentColor),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'KOORDINAT GPS POS',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 9,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.primary,
                    letterSpacing: 0.5,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  'Lat: ${point.latitude.toStringAsFixed(5)}, Long: ${point.longitude.toStringAsFixed(5)}',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: const Color(0xFF1F2937),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget hikingAdvisoryCard(Color accentColor) {
    String advisoryTitle = 'TIPS & INFORMASI POS';
    String advisoryText = 'Periksa kondisi fisik, persediaan air minum, dan logistik sebelum melanjutkan perjalanan ke pos berikutnya.';
    IconData icon = Icons.info_outline;

    switch (point.type) {
      case TrailPointType.basecamp:
        advisoryTitle = 'INFORMASI BASECAMP';
        advisoryText = 'Pastikan seluruh anggota kelompok sudah melapor di pos pendaftaran, memeriksa kelengkapan sampah bermaterai, dan briefing jalur.';
        icon = Icons.verified_user_outlined;
        break;
      case TrailPointType.spring:
      case TrailPointType.telaga:
      case TrailPointType.airPanas:
        advisoryTitle = 'KETERSEDIAAN SUMBER AIR';
        advisoryText = 'Titik perairan alami. Gunakan air secukupnya untuk mengisi ulang botol minum. Dilarang mencemari air dengan sabun atau bahan kimia.';
        icon = Icons.water_drop_outlined;
        break;
      case TrailPointType.campingGround:
      case TrailPointType.shelter:
      case TrailPointType.rawa:
        advisoryTitle = 'AREA CAMPING & SHELTER';
        advisoryText = 'Area terbuka yang cocok untuk istirahat atau mendirikan tenda. Jaga kebersihan lingkungan dan waspadai hipotermia saat malam hari.';
        icon = Icons.holiday_village_outlined;
        break;
      case TrailPointType.summit:
      case TrailPointType.viewPoint:
        advisoryTitle = 'AREA PUNCAK & VIEW POINT';
        advisoryText = 'Waspadai angin kencang dan perubahan cuaca mendadak di ketinggian puncak. Hindari berada di puncak saat terjadi badai petir.';
        icon = Icons.flag_outlined;
        break;
      default:
        advisoryTitle = 'POS PENGECEKAN & ISTIRAHAT';
        advisoryText = 'Disarankan beristirahat sejenak 5-10 menit. Jangan meninggalkan sampah sekecil apa pun di area pos.';
        icon = Icons.hiking;
        break;
    }

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: accentColor.withValues(alpha: 0.08),
        border: Border(
          left: BorderSide(color: accentColor, width: 4),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 22, color: accentColor),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  advisoryTitle,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    color: accentColor,
                    letterSpacing: 0.3,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  advisoryText,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w500,
                    color: const Color(0xFF374151),
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget headerRow(Color accentColor) {
    return Row(
      children: [
        Container(
          width: 44,
          height: 44,
          padding: const EdgeInsets.all(10),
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
        const SizedBox(width: 14),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                point.name,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: const Color(0xFF1F2937),
                ),
              ),
              const SizedBox(height: 2),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: accentColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  point.type.label,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                    color: accentColor,
                  ),
                ),
              ),
            ],
          ),
        ),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(
            color: accentColor.withValues(alpha: 0.08),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Column(
            children: [
              Text(
                point.elevation != null ? '${point.elevation!.toInt()}' : '-',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w900,
                  color: accentColor,
                ),
              ),
              Text(
                'mdpl',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 8,
                  fontWeight: FontWeight.w600,
                  color: accentColor.withValues(alpha: 0.7),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget infoGrid(Color accentColor) {
    return Row(
      children: [
        infoChip(
          icon: 'assets/icons/tracking/distance.svg',
          label: 'Jarak',
          value: point.distanceFromBasecamp != null
              ? '${point.distanceFromBasecamp!.toStringAsFixed(1)} km'
              : '-',
          accentColor: accentColor,
        ),
        const SizedBox(width: 8),
        infoChip(
          icon: 'assets/icons/tracking/altitude.svg',
          label: 'Elevasi',
          value: point.elevation != null
              ? '${point.elevation!.toInt()} mdpl'
              : '-',
          accentColor: accentColor,
        ),
        const SizedBox(width: 8),
        infoChip(
          icon: 'assets/icons/tracking/timer.svg',
          label: 'Estimasi',
          value: point.estimatedTime ?? '-',
          accentColor: accentColor,
        ),
      ],
    );
  }

  Widget infoChip({
    required String icon,
    required String label,
    required String value,
    required Color accentColor,
  }) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
        decoration: BoxDecoration(
          color: GedeTrekColors.surfaceContainerLow,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Column(
          children: [
            SizedBox(
              width: 20,
              height: 20,
              child: SvgPicture.asset(
                icon,
                colorFilter: ColorFilter.mode(accentColor, BlendMode.srcIn),
                fit: BoxFit.contain,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              value,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                fontWeight: FontWeight.w800,
                color: const Color(0xFF1F2937),
              ),
            ),
            Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 8.5,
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
            fontSize: 13,
            fontWeight: FontWeight.w500,
            color: GedeTrekColors.onSurfaceVariant,
            height: 1.5,
          ),
        ),
      ],
    );
  }

  Widget navigateButton(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: 48,
      child: ElevatedButton(
        onPressed: () {
          final uri = Uri.parse(
            'https://www.google.com/maps/dir/?api=1&destination=${point.latitude},${point.longitude}',
          );
          launchUrl(uri, mode: LaunchMode.externalApplication);
        },
        style: ElevatedButton.styleFrom(
          backgroundColor: GedeTrekColors.primary,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
          ),
          elevation: 0,
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            SvgPicture.asset(
              'assets/icons/navigation/route.svg',
              colorFilter: const ColorFilter.mode(Colors.white, BlendMode.srcIn),
              width: 18,
              height: 18,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                'Navigasi ke Lokasi',
                textAlign: TextAlign.center,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
