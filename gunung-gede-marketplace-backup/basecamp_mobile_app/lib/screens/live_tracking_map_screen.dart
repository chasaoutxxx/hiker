import 'dart:async';
import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter_map/flutter_map.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';
import '../services/api_service.dart';

class LiveTrackingMapScreen extends StatefulWidget {
  final String bookingUuid;
  final String bookingCode;
  final String hikerName;
  final List<dynamic> initialPoints;

  const LiveTrackingMapScreen({
    super.key,
    required this.bookingUuid,
    required this.bookingCode,
    required this.hikerName,
    required this.initialPoints,
  });

  @override
  State<LiveTrackingMapScreen> createState() => _LiveTrackingMapScreenState();
}

class _LiveTrackingMapScreenState extends State<LiveTrackingMapScreen> {
  late List<dynamic> _points;
  late MapController _mapController;
  bool _isSatelliteMode = false;
  bool _isRefreshing = false;
  Timer? _refreshTimer;

  @override
  void initState() {
    super.initState();
    _points = List.from(widget.initialPoints);
    _mapController = MapController();

    // Auto-refresh coordinates every 15 seconds
    _refreshTimer = Timer.periodic(const Duration(seconds: 15), (_) {
      _refreshPoints();
    });
  }

  @override
  void dispose() {
    _refreshTimer?.cancel();
    _mapController.dispose();
    super.dispose();
  }

  Future<void> _refreshPoints() async {
    if (_isRefreshing) return;
    setState(() => _isRefreshing = true);
    try {
      final api = Provider.of<ApiService>(context, listen: false);
      final data = await api.fetchTracking(widget.bookingUuid);
      if (data != null && mounted) {
        final pts = data['points'] as List? ?? [];
        if (pts.isNotEmpty) {
          setState(() {
            _points = pts;
          });
        }
      }
    } catch (_) {
    } finally {
      if (mounted) setState(() => _isRefreshing = false);
    }
  }

  void _centerOnLastLocation() {
    if (_points.isEmpty) return;
    final last = _points.last;
    final lat = double.tryParse(last['lat']?.toString() ?? '');
    final lng = double.tryParse(last['lng']?.toString() ?? '');
    if (lat != null && lng != null) {
      _mapController.move(LatLng(lat, lng), 16.0);
    }
  }

  void _fitBounds() {
    if (_points.isEmpty) return;
    final latLngs = _points
        .map<LatLng?>((p) {
          final lat = double.tryParse(p['lat']?.toString() ?? '');
          final lng = double.tryParse(p['lng']?.toString() ?? '');
          return (lat != null && lng != null) ? LatLng(lat, lng) : null;
        })
        .whereType<LatLng>()
        .toList();

    if (latLngs.isEmpty) return;
    if (latLngs.length == 1) {
      _mapController.move(latLngs.first, 15.0);
      return;
    }

    final bounds = LatLngBounds.fromPoints(latLngs);
    _mapController.fitCamera(CameraFit.bounds(bounds: bounds, padding: const EdgeInsets.all(50)));
  }

  @override
  Widget build(BuildContext context) {
    final firstPoint = _points.isNotEmpty ? _points.first : null;
    final lastPoint = _points.isNotEmpty ? _points.last : null;

    final firstLatLng = firstPoint != null
        ? LatLng(
            double.tryParse(firstPoint['lat']?.toString() ?? '0') ?? 0,
            double.tryParse(firstPoint['lng']?.toString() ?? '0') ?? 0,
          )
        : const LatLng(-6.757, 106.996);

    final lastLatLng = lastPoint != null
        ? LatLng(
            double.tryParse(lastPoint['lat']?.toString() ?? '0') ?? 0,
            double.tryParse(lastPoint['lng']?.toString() ?? '0') ?? 0,
          )
        : firstLatLng;

    final polylinePoints = _points
        .map<LatLng?>((p) {
          final lat = double.tryParse(p['lat']?.toString() ?? '');
          final lng = double.tryParse(p['lng']?.toString() ?? '');
          return (lat != null && lng != null) ? LatLng(lat, lng) : null;
        })
        .whereType<LatLng>()
        .toList();

    final alt = (lastPoint != null ? (double.tryParse(lastPoint['alt']?.toString() ?? '0') ?? 0) : 0).toInt();
    final speed = lastPoint != null ? (double.tryParse(lastPoint['speed']?.toString() ?? '0') ?? 0) : 0.0;
    final lastTimeStr = lastPoint != null ? (lastPoint['time']?.toString() ?? '') : '';
    final formattedTime = lastTimeStr.length >= 16 ? lastTimeStr.substring(11, 16) : '-';

    return Scaffold(
      backgroundColor: const Color(0xFF012D1D),
      body: Stack(
        children: [
          // 1. Full-screen Map
          FlutterMap(
            mapController: _mapController,
            options: MapOptions(
              initialCenter: lastLatLng,
              initialZoom: 15.5,
              minZoom: 10.0,
              maxZoom: 18.0,
            ),
            children: [
              TileLayer(
                urlTemplate: _isSatelliteMode
                    ? 'https://mt{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'
                    : 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                subdomains: const ['0', '1', '2', '3'],
                userAgentPackageName: 'com.gedetrek.basecamp_app',
              ),
              if (polylinePoints.length > 1)
                PolylineLayer(
                  polylines: [
                    Polyline(
                      points: polylinePoints,
                      color: const Color(0xFF0D9488),
                      strokeWidth: 5.0,
                      borderColor: const Color(0xFF012D1D),
                      borderStrokeWidth: 1.5,
                    ),
                  ],
                ),
              MarkerLayer(
                markers: [
                  // Start point marker
                  if (firstPoint != null)
                    Marker(
                      point: firstLatLng,
                      width: 40,
                      height: 40,
                      child: Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFF059669),
                          shape: BoxShape.circle,
                          border: Border.all(color: Colors.white, width: 2),
                          boxShadow: AppStyles.defaultShadow,
                        ),
                        child: const Icon(Icons.flag_rounded, color: Colors.white, size: 20),
                      ),
                    ),
                  // Last point / current position marker
                  if (lastPoint != null)
                    Marker(
                      point: lastLatLng,
                      width: 48,
                      height: 48,
                      child: Container(
                        decoration: BoxDecoration(
                          color: const Color(0xFF012D1D),
                          shape: BoxShape.circle,
                          border: Border.all(color: const Color(0xFF10B981), width: 2.5),
                          boxShadow: AppStyles.defaultShadow,
                        ),
                        child: const Center(
                          child: Icon(
                            Icons.directions_walk_rounded,
                            color: Color(0xFFCCFBF1),
                            size: 26,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),

          // 2. Top Header Bar
          Positioned(
            top: MediaQuery.of(context).padding.top + 10,
            left: 14,
            right: 14,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                boxShadow: AppStyles.defaultShadow,
              ),
              child: Row(
                children: [
                  IconButton(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.arrow_back_rounded, color: Color(0xFF012D1D)),
                    padding: EdgeInsets.zero,
                    constraints: const BoxConstraints(),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Row(
                          children: [
                            Flexible(
                              child: Text(
                                widget.hikerName,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 15,
                                  fontWeight: FontWeight.w900,
                                  color: const Color(0xFF012D1D),
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            const SizedBox(width: 6),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                              decoration: BoxDecoration(
                                color: const Color(0xFFCCFBF1),
                                borderRadius: BorderRadius.circular(16),
                              ),
                              child: Text(
                                widget.bookingCode,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 9.5,
                                  fontWeight: FontWeight.w900,
                                  color: const Color(0xFF012D1D),
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 2),
                        Row(
                          children: [
                            Container(
                              width: 6,
                              height: 6,
                              decoration: const BoxDecoration(
                                color: Color(0xFF10B981),
                                shape: BoxShape.circle,
                              ),
                            ),
                            const SizedBox(width: 4),
                            Text(
                              'LIVE MONITORING  •  ${_points.length} Titik Merekam',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 9.5,
                                fontWeight: FontWeight.bold,
                                color: const Color(0xFF0D9488),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _refreshPoints,
                    icon: _isRefreshing
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFF012D1D)),
                          )
                        : const Icon(Icons.refresh_rounded, color: Color(0xFF012D1D)),
                  ),
                ],
              ),
            ),
          ),

          // 3. Right Action FABs (Satellite & Fit Bounds)
          Positioned(
            right: 14,
            bottom: 150,
            child: Column(
              children: [
                FloatingActionButton.small(
                  heroTag: 'map_type_fab',
                  onPressed: () => setState(() => _isSatelliteMode = !_isSatelliteMode),
                  backgroundColor: Colors.white,
                  foregroundColor: const Color(0xFF012D1D),
                  child: Icon(_isSatelliteMode ? Icons.map_rounded : Icons.satellite_alt_rounded),
                ),
                const SizedBox(height: 8),
                FloatingActionButton.small(
                  heroTag: 'fit_bounds_fab',
                  onPressed: _fitBounds,
                  backgroundColor: Colors.white,
                  foregroundColor: const Color(0xFF012D1D),
                  child: const Icon(Icons.fit_screen_rounded),
                ),
                const SizedBox(height: 8),
                FloatingActionButton.small(
                  heroTag: 'center_hiker_fab',
                  onPressed: _centerOnLastLocation,
                  backgroundColor: const Color(0xFF012D1D),
                  foregroundColor: Colors.white,
                  child: const Icon(Icons.my_location_rounded),
                ),
              ],
            ),
          ),

          // 4. Bottom Real-time Stats Card
          Positioned(
            left: 14,
            right: 14,
            bottom: MediaQuery.of(context).padding.bottom + 14,
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                boxShadow: AppStyles.defaultShadow,
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceAround,
                    children: [
                      _buildStatItem('Ketinggian', '$alt mdpl', Icons.terrain_rounded),
                      Container(height: 30, width: 1, color: Colors.grey.shade200),
                      _buildStatItem('Kecepatan', '${speed.toStringAsFixed(1)} m/s', Icons.speed_rounded),
                      Container(height: 30, width: 1, color: Colors.grey.shade200),
                      _buildStatItem('Update Jam', formattedTime, Icons.access_time_filled_rounded),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: Colors.grey.shade200),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Koordinat Terakhir:',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: Colors.grey.shade600,
                          ),
                        ),
                        Text(
                          lastPoint != null
                              ? '${lastLatLng.latitude.toStringAsFixed(5)}, ${lastLatLng.longitude.toStringAsFixed(5)}'
                              : '-',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w900,
                            color: const Color(0xFF012D1D),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatItem(String label, String value, IconData icon) {
    return Column(
      children: [
        Row(
          children: [
            Icon(icon, size: 14, color: const Color(0xFF0D9488)),
            const SizedBox(width: 4),
            Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 10,
                fontWeight: FontWeight.bold,
                color: Colors.grey.shade600,
              ),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 13,
            fontWeight: FontWeight.w900,
            color: const Color(0xFF012D1D),
          ),
        ),
      ],
    );
  }
}
