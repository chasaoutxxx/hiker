import 'dart:async';
import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:latlong2/latlong.dart' as latlong2;
import 'package:flutter_map/flutter_map.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import 'package:hiker_mobile_app/core/widgets/mountain_snackbar.dart';
import '../services/trip_recording_service.dart';
import '../../trails/widgets/cached_tile_provider.dart';
import '../../trails/services/tile_cache_service.dart';
import 'trip_history_screen.dart';

class LiveRecordingScreen extends StatefulWidget {
  const LiveRecordingScreen({super.key});

  @override
  State<LiveRecordingScreen> createState() => _LiveRecordingScreenState();
}

class _LiveRecordingScreenState extends State<LiveRecordingScreen>
    with WidgetsBindingObserver {
  late MapController _mapController;
  final TripRecordingService _service = TripRecordingService();
  String? _cacheDir;
  bool _isLocatingInitial = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _mapController = MapController();
    _service.addListener(_onServiceUpdate);
    _initCache();
    _loadInitialCurrentLocation();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _service.removeListener(_onServiceUpdate);
    super.dispose();
  }

  latlong2.LatLng _getVisualCenter(latlong2.LatLng location) {
    // Offset latitude halus (-0.0018 deg) agar marker selalu pas di tengah area terbuka peta di atas bottom panel ringkas
    return latlong2.LatLng(location.latitude - 0.0018, location.longitude);
  }

  void _onServiceUpdate() {
    if (mounted) {
      setState(() {});
      if (_service.currentLocation != null) {
        try {
          _mapController.move(_getVisualCenter(_service.currentLocation!), _mapController.camera.zoom);
        } catch (_) {}
      }
    }
  }

  Future<void> _initCache() async {
    try {
      final path = await TileCacheService().getCacheDir();
      if (mounted) setState(() => _cacheDir = path);
    } catch (_) {}
  }

  Future<void> _loadInitialCurrentLocation() async {
    setState(() => _isLocatingInitial = true);
    await _service.fetchCurrentLocation();
    if (mounted) {
      setState(() => _isLocatingInitial = false);
      if (_service.currentLocation != null) {
        try {
          _mapController.move(_getVisualCenter(_service.currentLocation!), 15.5);
        } catch (_) {}
      }
    }
  }

  void _startRecording() async {
    final hasGps = await _service.checkGps();
    if (!hasGps) {
      if (mounted) {
        MountainSnackbar.error(context, 'Aktifkan GPS & Izin Lokasi untuk merekam pendakian');
      }
      return;
    }
    await _service.startRecording();
  }

  void _pauseRecording() => _service.pauseRecording();
  void _resumeRecording() => _service.resumeRecording();

  void _stopRecording() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        title: Text(
          'Selesaikan Pendakian?',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 16),
        ),
        content: Text(
          'Perekaman pendakian akan dihentikan dan trek perjalanan Anda akan disimpan ke histori & lencana eksplorasi.',
          style: GoogleFonts.hankenGrotesk(fontSize: 13),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text('Lanjut Rekam', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, color: Colors.grey)),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: GedeTrekColors.primary,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            child: Text('Selesaikan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
    );

    if (confirm == true) {
      await _service.stopRecording(trailName: 'Pendakian Gunung Gede');
      if (mounted) {
        MountainSnackbar.success(context, 'Pendakian berhasil disimpan!');
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (_) => const TripHistoryScreen()),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: !_service.isRecording && !_service.isPaused,
      onPopInvokedWithResult: (didPop, result) async {
        if (didPop) return;
        if (_service.isRecording || _service.isPaused) {
          final confirmExit = await showDialog<bool>(
            context: context,
            builder: (ctx) => AlertDialog(
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              title: Row(
                children: [
                  const Icon(Icons.location_on, color: GedeTrekColors.primary),
                  const SizedBox(width: 8),
                  Text(
                    'Perekaman Berjalan',
                    style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 16),
                  ),
                ],
              ),
              content: Text(
                'Perekaman pendakian Anda sedang aktif.\n\nJika Anda keluar dari halaman ini, perekaman akan TETAP BERJALAN di latar belakang (background).',
                style: GoogleFonts.hankenGrotesk(fontSize: 13, height: 1.4),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(ctx, false),
                  child: Text('Tetap di Layar Ini', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, color: Colors.grey)),
                ),
                ElevatedButton(
                  onPressed: () => Navigator.pop(ctx, true),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: GedeTrekColors.primary,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                  child: Text('Lanjutkan di Background', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, color: Colors.white)),
                ),
              ],
            ),
          );
          if (confirmExit == true && context.mounted) {
            Navigator.of(context).pop();
          }
        }
      },
      child: Scaffold(
        body: Stack(
          children: [
            // 1. Full-Bleed Map Canvas
            _buildFullMap(),

            // 2. Glassmorphic Floating Top App Bar
            Positioned(
              top: MediaQuery.of(context).padding.top + 8,
              left: 16,
              right: 16,
              child: ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: BackdropFilter(
                  filter: ImageFilter.blur(sigmaX: 12, sigmaY: 12),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.85),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.white.withValues(alpha: 0.6), width: 1.2),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.06),
                          blurRadius: 12,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        IconButton(
                          icon: const Icon(Icons.arrow_back_rounded, color: Colors.black87, size: 22),
                          onPressed: () => Navigator.maybePop(context),
                        ),
                        Row(
                          children: [
                            const Icon(Icons.fiber_manual_record, color: Colors.redAccent, size: 12),
                            const SizedBox(width: 6),
                            Text(
                              'REKAM PENDAKIAN',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 13,
                                fontWeight: FontWeight.w900,
                                color: Colors.black87,
                                letterSpacing: 0.8,
                              ),
                            ),
                          ],
                        ),
                        IconButton(
                          icon: const Icon(Icons.history_rounded, color: Colors.black87, size: 22),
                          tooltip: 'Riwayat',
                          onPressed: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(builder: (_) => const TripHistoryScreen()),
                            );
                          },
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),

            // 3. Floating Re-Center GPS Button
            Positioned(
              right: 16,
              bottom: 215,
              child: FloatingActionButton.small(
                heroTag: 'recenter_gps_btn_floating',
                backgroundColor: Colors.white,
                foregroundColor: GedeTrekColors.primary,
                elevation: 4,
                onPressed: () => _loadInitialCurrentLocation(),
                child: _isLocatingInitial
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(strokeWidth: 2, color: GedeTrekColors.primary),
                      )
                    : const Icon(Icons.my_location, size: 20),
              ),
            ),

            // 4. Floating Dark-Emerald Dashboard Card at Bottom (Ringkas)
            Positioned(
              bottom: 0,
              left: 0,
              right: 0,
              child: Container(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [Color(0xFF012D1D), Color(0xFF064E3B), Color(0xFF0D9488)],
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                  ),
                  borderRadius: const BorderRadius.vertical(top: Radius.circular(22)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.25),
                      blurRadius: 16,
                      offset: const Offset(0, -4),
                    ),
                  ],
                  border: Border.all(color: Colors.white.withValues(alpha: 0.15), width: 1),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // Timer Readout (Ukuran Ringkas 32px)
                    Text(
                      _formatDuration(_service.elapsed),
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 32,
                        fontWeight: FontWeight.w900,
                        color: Colors.white,
                        letterSpacing: 2,
                      ),
                    ),

                    // Status Pill
                    if (_service.isRecording)
                      Container(
                        margin: const EdgeInsets.only(top: 2),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.redAccent.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(100),
                          border: Border.all(color: Colors.redAccent.withValues(alpha: 0.5), width: 1),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 8,
                              height: 8,
                              decoration: const BoxDecoration(
                                color: Colors.redAccent,
                                shape: BoxShape.circle,
                              ),
                            ),
                            const SizedBox(width: 6),
                            Text(
                              'MEREKAM • BACKGROUND GPS AKTIF',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 9.5,
                                fontWeight: FontWeight.w900,
                                color: Colors.redAccent,
                                letterSpacing: 0.5,
                              ),
                            ),
                          ],
                        ),
                      ),

                    if (_service.isPaused)
                      Container(
                        margin: const EdgeInsets.only(top: 2),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0EA5E9).withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(100),
                          border: Border.all(color: const Color(0xFF0EA5E9).withValues(alpha: 0.5), width: 1),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 8,
                              height: 8,
                              decoration: const BoxDecoration(
                                color: Color(0xFF0EA5E9),
                                shape: BoxShape.circle,
                              ),
                            ),
                            const SizedBox(width: 6),
                            Text(
                              'DIJEDA',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 9.5,
                                fontWeight: FontWeight.w900,
                                color: const Color(0xFF0EA5E9),
                                letterSpacing: 0.5,
                              ),
                            ),
                          ],
                        ),
                      ),

                    const SizedBox(height: 16),

                    // 4 Stat Cards (Clean Horizontal Rows with Themed Icons)
                    Row(
                      children: [
                        _statCard(Icons.straighten_rounded, '${_service.totalDistanceKm.toStringAsFixed(2)} km', 'Jarak'),
                        const SizedBox(width: 8),
                        _statCard(Icons.speed_rounded, '${_service.currentSpeedKmh.toStringAsFixed(1)} km/j', 'Kecepatan'),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        _statCard(Icons.trending_up_rounded, '${_service.elevationGain.toStringAsFixed(0)} m', 'Naik'),
                        const SizedBox(width: 8),
                        _statCard(Icons.trending_down_rounded, '${_service.elevationLoss.toStringAsFixed(0)} m', 'Turun'),
                        const SizedBox(width: 8),
                        _statCard(Icons.height_rounded, '${_service.currentAltitude.toStringAsFixed(0)} m', 'Altitud'),
                      ],
                    ),

                    const SizedBox(height: 18),

                    // Controls
                    _buildControls(),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFullMap() {
    final points = _service.pathLatLngs;
    final hasPath = points.isNotEmpty;
    final activeLocation = hasPath ? points.last : _service.currentLocation;

    return FlutterMap(
      mapController: _mapController,
      options: MapOptions(
        initialCenter: activeLocation != null
            ? _getVisualCenter(activeLocation)
            : const latlong2.LatLng(-6.7832, 106.99),
        initialZoom: 15.5,
        minZoom: 10.0,
        maxZoom: 18.0,
        interactionOptions: const InteractionOptions(flags: InteractiveFlag.all),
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
                points: points,
                color: const Color(0xFF0D9488),
                strokeWidth: 5.0,
              ),
            ],
          ),
        if (activeLocation != null)
          MarkerLayer(
            markers: [
              Marker(
                point: activeLocation,
                width: 26,
                height: 26,
                child: Container(
                  decoration: BoxDecoration(
                    color: const Color(0xFF0D9488),
                    shape: BoxShape.circle,
                    border: Border.all(color: Colors.white, width: 3),
                    boxShadow: [
                      BoxShadow(
                        color: const Color(0xFF0D9488).withValues(alpha: 0.5),
                        blurRadius: 10,
                        spreadRadius: 3,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
      ],
    );
  }

  Widget _statCard(IconData icon, String value, String label) {
    return Expanded(
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: () {},
          child: Ink(
            padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.white.withValues(alpha: 0.12), width: 1),
            ),
            child: Row(
              children: [
                Container(
                  width: 32,
                  height: 32,
                  decoration: BoxDecoration(
                    color: Colors.teal.withValues(alpha: 0.25),
                    borderRadius: BorderRadius.circular(8),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.teal.withValues(alpha: 0.3),
                        blurRadius: 8,
                        spreadRadius: 1,
                      ),
                    ],
                  ),
                  child: Icon(icon, size: 17, color: Colors.teal.shade300),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        label.toUpperCase(),
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 8.5,
                          fontWeight: FontWeight.w700,
                          color: Colors.teal.shade100.withValues(alpha: 0.9),
                          letterSpacing: 0.5,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 1),
                      Text(
                        value,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 14,
                          fontWeight: FontWeight.w900,
                          color: Colors.white,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildControls() {
    if (!_service.isRecording && !_service.isPaused) {
      return Container(
        width: double.infinity,
        height: 44,
        decoration: BoxDecoration(
          gradient: const LinearGradient(
            colors: [Color(0xFF10B981), Color(0xFF059669)],
            begin: Alignment.centerLeft,
            end: Alignment.centerRight,
          ),
          borderRadius: BorderRadius.circular(8),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF10B981).withValues(alpha: 0.4),
              blurRadius: 10,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Material(
          color: Colors.transparent,
          child: InkWell(
            borderRadius: BorderRadius.circular(8),
            onTap: _startRecording,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  width: 8,
                  height: 8,
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  'MULAI REKAM PENDAKIAN',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                    letterSpacing: 0.5,
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    }

    return Row(
      children: [
        // Stop button
        Expanded(
          child: SizedBox(
            height: 44,
            child: OutlinedButton.icon(
              onPressed: _stopRecording,
              icon: const Icon(Icons.stop_rounded, color: Color(0xFFF43F5E), size: 18),
              label: Text(
                'Selesai',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 14,
                  fontWeight: FontWeight.w900,
                  color: const Color(0xFFF43F5E),
                ),
              ),
              style: OutlinedButton.styleFrom(
                side: BorderSide(color: const Color(0xFFF43F5E).withValues(alpha: 0.6), width: 1.5),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              ),
            ),
          ),
        ),
        const SizedBox(width: 12),

        // Pause / Resume button
        Expanded(
          flex: 2,
          child: SizedBox(
            height: 44,
            child: ElevatedButton.icon(
              onPressed: _service.isRecording ? _pauseRecording : _resumeRecording,
              icon: Icon(
                _service.isRecording ? Icons.pause_rounded : Icons.play_arrow_rounded,
                color: Colors.white,
                size: 20,
              ),
              label: Text(
                _service.isRecording ? 'Jeda' : 'Lanjut',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 14,
                  fontWeight: FontWeight.w900,
                  color: Colors.white,
                ),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: _service.isRecording
                    ? const Color(0xFF0EA5E9)
                    : const Color(0xFF10B981),
                elevation: 3,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              ),
            ),
          ),
        ),
      ],
    );
  }

  String _formatDuration(Duration d) {
    final h = d.inHours.toString().padLeft(2, '0');
    final m = d.inMinutes.remainder(60).toString().padLeft(2, '0');
    final s = d.inSeconds.remainder(60).toString().padLeft(2, '0');
    return '$h:$m:$s';
  }
}
