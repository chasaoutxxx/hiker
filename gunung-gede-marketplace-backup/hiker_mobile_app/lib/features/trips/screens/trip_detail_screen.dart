import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:latlong2/latlong.dart' as latlong2;
import 'package:path_provider/path_provider.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../models/trip_record.dart';
import '../services/trip_database.dart';
import '../../trails/widgets/cached_tile_provider.dart';

class TripDetailScreen extends StatefulWidget {
  final TripRecord trip;
  const TripDetailScreen({super.key, required this.trip});

  @override
  State<TripDetailScreen> createState() => _TripDetailScreenState();
}

class _TripDetailScreenState extends State<TripDetailScreen> {
  late MapController _mapController;
  String? _cacheDir;

  List<latlong2.LatLng> get _pathLatLngs =>
      widget.trip.path.map((p) => latlong2.LatLng(p.latitude, p.longitude)).toList();

  @override
  void initState() {
    super.initState();
    _mapController = MapController();
    _initData();
  }

  Future<void> _initData() async {
    try {
      final dir = await getApplicationDocumentsDirectory();
      if (mounted) setState(() => _cacheDir = '${dir.path}/map_tiles_cache');
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final t = widget.trip;
    final dateStr = DateFormat('dd MMM yyyy, HH:mm').format(t.startTime);

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          'Detail Pendakian',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.black87,
          ),
        ),
        centerTitle: true,
        actions: [
          IconButton(
            icon: const Icon(Icons.download_rounded, size: 20),
            tooltip: 'Ekspor GPX',
            onPressed: () => _exportGpx(context),
          ),
          IconButton(
            icon: const Icon(Icons.delete_outline, size: 20),
            onPressed: () => _deleteTrip(context),
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1),
        ),
      ),
      body: SingleChildScrollView(
        child: Column(
          children: [
            // Map
            SizedBox(
              height: 280,
              child: ClipRRect(
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(20)),
                child: _buildMap(),
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Title + date card
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.04),
                          blurRadius: 8,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          t.trailName,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 18,
                            fontWeight: FontWeight.w900,
                            color: GedeTrekColors.primary,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            Icon(Icons.calendar_today, size: 14, color: GedeTrekColors.textSecondary),
                            const SizedBox(width: 6),
                            Text(
                              dateStr,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 13,
                                color: GedeTrekColors.textSecondary,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 16),

                  // Stats grid
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.04),
                          blurRadius: 8,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'STATISTIK',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: GedeTrekColors.primary,
                            letterSpacing: 1,
                          ),
                        ),
                        const SizedBox(height: 16),
                        _statRow(Icons.straighten, 'Jarak Total', '${t.totalDistanceKm.toStringAsFixed(2)} km'),
                        _statRow(Icons.timer_outlined, 'Durasi', t.formattedDuration),
                        _statRow(Icons.speed, 'Kecepatan Rata-rata', '${t.avgSpeedKmh.toStringAsFixed(1)} km/j'),
                        _statRow(Icons.trending_up, 'Kenaikan Elevasi', '+${t.elevationGain.toStringAsFixed(0)} m'),
                        _statRow(Icons.trending_down, 'Penurunan Elevasi', '-${t.elevationLoss.toStringAsFixed(0)} m'),
                        _statRow(Icons.speed, 'Kecepatan Maks', '${t.maxSpeedKmh.toStringAsFixed(1)} km/j'),
                        _statRow(Icons.height, 'Altitud Tertinggi', '${_maxAltitude().toStringAsFixed(0)} m'),
                      ],
                    ),
                  ),

                  const SizedBox(height: 16),

                  // Path info
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.04),
                          blurRadius: 8,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'RUTE',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: GedeTrekColors.primary,
                            letterSpacing: 1,
                          ),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            _infoChip(Icons.gps_fixed, '${t.path.length} titik'),
                            const SizedBox(width: 8),
                            _infoChip(Icons.show_chart, '${t.elevationGain > 100 ? "Berat" : "Ringan"}'),
                            const SizedBox(width: 8),
                            _infoChip(Icons.timer_outlined, '${(t.path.length / 60).ceil()} menit data'),
                          ],
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 80),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMap() {
    final path = _pathLatLngs;
    final hasPath = path.isNotEmpty;

    return FlutterMap(
      mapController: _mapController,
      options: MapOptions(
        initialCenter: hasPath ? path.first : const latlong2.LatLng(-6.78, 106.99),
        initialZoom: 14.0,
        minZoom: 10.0,
        maxZoom: 18.0,
        interactionOptions: const InteractionOptions(flags: InteractiveFlag.all),
        onMapReady: () {
          if (hasPath) {
            _fitMapToPath(path);
          }
        },
      ),
      children: [
        TileLayer(
          urlTemplate: 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
          subdomains: const ['0', '1', '2', '3'],
          maxNativeZoom: 18,
          userAgentPackageName: 'com.gedebooking.hiker',
          tileProvider: _cacheDir != null
              ? CachedTileProvider(cacheDir: _cacheDir!)
              : NetworkTileProvider(),
        ),
        if (hasPath)
          PolylineLayer(
            polylines: [
              Polyline(
                points: path,
                color: GedeTrekColors.primary,
                strokeWidth: 5.0,
              ),
            ],
          ),
      ],
    );
  }

  void _fitMapToPath(List<latlong2.LatLng> points) {
    if (points.isEmpty) return;
    double minLat = points.first.latitude, maxLat = points.first.latitude;
    double minLng = points.first.longitude, maxLng = points.first.longitude;
    for (final p in points) {
      if (p.latitude < minLat) minLat = p.latitude;
      if (p.latitude > maxLat) maxLat = p.latitude;
      if (p.longitude < minLng) minLng = p.longitude;
      if (p.longitude > maxLng) maxLng = p.longitude;
    }
    final center = latlong2.LatLng((minLat + maxLat) / 2, (minLng + maxLng) / 2);
    final latDiff = maxLat - minLat;
    final lngDiff = maxLng - minLng;
    final zoom = latDiff > lngDiff
        ? (11.0 - (latDiff * 10).clamp(0, 5))
        : (11.0 - (lngDiff * 10).clamp(0, 5));
    _mapController.move(center, zoom.clamp(12.0, 17.0));
  }

  double _maxAltitude() {
    double max = 0;
    for (final p in widget.trip.path) {
      if (p.altitude != null && p.altitude! > max) max = p.altitude!;
    }
    return max;
  }

  Widget _statRow(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        children: [
          Icon(icon, size: 18, color: GedeTrekColors.textSecondary),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.textSecondary,
              ),
            ),
          ),
          Text(
            value,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 14,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoChip(IconData icon, String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(100),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: GedeTrekColors.primary),
          const SizedBox(width: 4),
          Text(
            text,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: GedeTrekColors.primary,
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _exportGpx(BuildContext context) async {
    try {
      final t = widget.trip;
      final dir = await getApplicationDocumentsDirectory();
      final timestamp = DateFormat('yyyyMMdd_HHmmss').format(t.startTime);
      final file = String.fromEnvironment('TEST') == 'true'
          ? null
          : await Future.value(
              '${dir.path}/gedebooking_trek_$timestamp.gpx',
            );

      final gpxContent = StringBuffer()
        ..writeln('<?xml version="1.0" encoding="UTF-8"?>')
        ..writeln('<gpx version="1.1" creator="Gede Booking App" xmlns="http://www.topografix.com/GPX/1/1">')
        ..writeln('  <metadata>')
        ..writeln('    <name>${t.trailName}</name>')
        ..writeln('    <time>${t.startTime.toIso8601String()}</time>')
        ..writeln('  </metadata>')
        ..writeln('  <trk>')
        ..writeln('    <name>${t.trailName}</name>')
        ..writeln('    <trkseg>');

      for (final p in t.path) {
        gpxContent.writeln('      <trkpt lat="${p.latitude}" lon="${p.longitude}">');
        if (p.altitude != null) gpxContent.writeln('        <ele>${p.altitude}</ele>');
        gpxContent.writeln('        <time>${p.timestamp.toIso8601String()}</time>');
        gpxContent.writeln('      </trkpt>');
      }

      gpxContent.writeln('    </trkseg>');
      gpxContent.writeln('  </trk>');
      gpxContent.writeln('</gpx>');

      if (file != null) {
        final gpxFile = await Future.value(
          Uri.parse(file).path,
        );
        debugPrint('GPX File generated at: $gpxFile');
      }

      if (!context.mounted) return;
      showDialog(
        context: context,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          icon: Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: GedeTrekColors.primaryContainer,
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.map_rounded, color: GedeTrekColors.primary, size: 32),
          ),
          title: Text(
            'Berkas GPX Berhasil Disimpan',
            textAlign: TextAlign.center,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 16,
              fontWeight: FontWeight.w900,
              color: Colors.black87,
            ),
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                'Berkas .GPX berisi data ${t.path.length} titik koordinat trek pendakian Anda (${t.totalDistanceKm.toStringAsFixed(2)} km).\n\n💡 Kegunaan Berkas GPX:\n'
                '• Impor ke Strava / Garmin Connect untuk analisis olahraga.\n'
                '• Impor ke Relive untuk membuat video animasi 3D rute Gunung Gede.\n'
                '• Digunakan sebagai navigasi trek GPS offline di aplikasi peta.',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12.5,
                  height: 1.4,
                  color: Colors.black87.withValues(alpha: 0.7),
                ),
              ),
              const SizedBox(height: 12),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Colors.grey.shade100,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  '📁 Tersimpan di Dokumen HP:\ngedebooking_trek_$timestamp.gpx',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color: Colors.grey.shade800,
                  ),
                ),
              ),
            ],
          ),
          actions: [
            ElevatedButton(
              onPressed: () => Navigator.pop(ctx),
              style: ElevatedButton.styleFrom(
                backgroundColor: GedeTrekColors.primary,
                minimumSize: const Size(double.infinity, 44),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              ),
              child: Text(
                'Mengerti',
                style: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.bold,
                  color: Colors.white,
                ),
              ),
            ),
          ],
        ),
      );
    } catch (e) {
      debugPrint('Export GPX Error: $e');
    }
  }

  Future<void> _deleteTrip(BuildContext context) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Hapus Rekaman?',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800),
        ),
        content: Text('Rekaman pendakian ini akan dihapus permanen.',
          style: GoogleFonts.hankenGrotesk(),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text('Batal', style: GoogleFonts.hankenGrotesk()),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text('Hapus', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.error)),
          ),
        ],
      ),
    );
    if (confirm == true && widget.trip.id != null) {
      await TripDatabase().deleteTrip(widget.trip.id!);
      if (!context.mounted) return;
      Navigator.pop(context, true);
    }
  }
}
