import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../models/hiking_data.dart';

class TrailComparisonScreen extends StatelessWidget {
  const TrailComparisonScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final trails = TrailInfo.all();

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white, foregroundColor: Colors.black87, elevation: 0, scrolledUnderElevation: 0,
        title: Text('Bandingkan Jalur', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.black87)),
        centerTitle: true,
        bottom: PreferredSize(preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1)),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            _buildOverviewCard(trails),
            const SizedBox(height: 16),
            _buildComparisonTable(trails),
            const SizedBox(height: 16),
            ...trails.map((t) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _buildTrailDetailCard(t),
            )),
            const SizedBox(height: 40),
          ],
        ),
      ),
    );
  }

  Widget _buildOverviewCard(List<TrailInfo> trails) {
    return Container(
      width: double.infinity, padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(colors: [GedeTrekColors.primary, GedeTrekColors.secondary]),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Gunung Gede Pangrango', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w900, color: Colors.white)),
          const SizedBox(height: 4),
          Text('3.019 mdpl  |  3 Jalur Pendakian', style: GoogleFonts.hankenGrotesk(fontSize: 12, color: Colors.white70)),
          const SizedBox(height: 12),
          Row(
            children: [
              _overviewStat('${trails.map((t) => t.distanceKm).reduce((a, b) => a > b ? a : b)} km', 'Jalur Terpanjang'),
              const SizedBox(width: 16),
              _overviewStat('${trails.map((t) => t.elevationM).reduce((a, b) => a > b ? a : b)} m', 'Puncak Tertinggi'),
              const SizedBox(width: 16),
              _overviewStat('${trails.length} Jalur', 'Tersedia'),
            ],
          ),
        ],
      ),
    );
  }

  Widget _overviewStat(String value, String label) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(value, style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w900, color: Colors.white)),
        Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 9, color: Colors.white70)),
      ],
    );
  }

  Widget _buildComparisonTable(List<TrailInfo> trails) {
    return Container(
      width: double.infinity, padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8, offset: const Offset(0, 4))]),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('PERBANDINGAN CEPAT', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: GedeTrekColors.primary, letterSpacing: 1)),
          const SizedBox(height: 12),
          Table(
            columnWidths: const {0: FlexColumnWidth(3), 1: FlexColumnWidth(2.3), 2: FlexColumnWidth(2.3), 3: FlexColumnWidth(2.3)},
            children: [
              TableRow(
                decoration: BoxDecoration(border: Border(bottom: BorderSide(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)))),
                children: [const Text(''), ...trails.map((t) => _tableHeader(t.name)).toList()],
              ),
              _dataRow('Jarak', trails.map((t) => '${t.distanceKm} km').toList()),
              _dataRow('Elevasi', trails.map((t) => '${t.elevationM} m').toList()),
              _dataRow('Durasi', trails.map((t) => t.estimatedTime).toList()),
              _dataRow('Suhu', trails.map((t) => '${t.tempMin}-${t.tempMax}°C').toList()),
              _dataRow('Level', trails.map((t) => t.difficultyLabel).toList()),
            ],
          ),
        ],
      ),
    );
  }

  Widget _tableHeader(String label) => Padding(
    padding: const EdgeInsets.only(bottom: 8),
    child: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: GedeTrekColors.textPrimary)),
  );

  TableRow _dataRow(String label, List<String> values) {
    return TableRow(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(vertical: 8),
          child: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary)),
        ),
        ...values.map((v) => Padding(
          padding: const EdgeInsets.symmetric(vertical: 8),
          child: Text(v, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: GedeTrekColors.textPrimary)),
        )).toList(),
      ],
    );
  }

  Widget _buildTrailDetailCard(TrailInfo t) {
    final diffColors = {'medium': GedeTrekColors.secondary, 'hard': GedeTrekColors.primary, 'extreme': GedeTrekColors.error};
    final diffColor = diffColors[t.difficulty] ?? GedeTrekColors.textSecondary;

    return Container(
      width: double.infinity, padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8, offset: const Offset(0, 4))]),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(t.name, style: GoogleFonts.hankenGrotesk(fontSize: 16, fontWeight: FontWeight.w900, color: GedeTrekColors.primary)),
              const SizedBox(width: 8),
              Container(padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: diffColor.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(8)),
                child: Text(t.difficultyLabel, style: GoogleFonts.hankenGrotesk(fontSize: 9, fontWeight: FontWeight.w800, color: diffColor))),
            ],
          ),
          const SizedBox(height: 8),
          Text(t.description, style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.textSecondary, height: 1.4)),
          const SizedBox(height: 12),
          Row(children: [
            _infoChip(Icons.straighten_rounded, '${t.distanceKm} km'),
            const SizedBox(width: 8),
            _infoChip(Icons.height_rounded, '${t.elevationM} m'),
            const SizedBox(width: 8),
            _infoChip(Icons.timer_outlined, t.estimatedTime),
          ]),
          const SizedBox(height: 6),
          Row(children: [
            _infoChip(Icons.thermostat_rounded, '${t.tempMin}-${t.tempMax}°C'),
            const SizedBox(width: 8),
            _infoChip(Icons.pin_drop_rounded, t.basecampName),
          ]),
        ],
      ),
    );
  }

  Widget _infoChip(IconData icon, String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(color: GedeTrekColors.primaryContainer, borderRadius: BorderRadius.circular(8)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(icon, size: 10, color: GedeTrekColors.primary),
        const SizedBox(width: 4),
        Text(text, style: GoogleFonts.hankenGrotesk(fontSize: 10, fontWeight: FontWeight.w700, color: GedeTrekColors.primary)),
      ]),
    );
  }
}
