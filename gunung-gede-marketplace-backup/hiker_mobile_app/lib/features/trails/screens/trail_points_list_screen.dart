import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:latlong2/latlong.dart';
import '../models/trail_point.dart';
import '../providers/trail_map_provider.dart';
import '../widgets/cached_tile_provider.dart';
import '../widgets/location_bottom_sheet.dart';
import '../../../core/theme/gede_trek_colors.dart';

class TrailPointsListScreen extends ConsumerStatefulWidget {
  final String initialSlug;

  const TrailPointsListScreen({
    super.key,
    this.initialSlug = 'cibodas',
  });

  @override
  ConsumerState<TrailPointsListScreen> createState() =>
      _TrailPointsListScreenState();
}

class _TrailPointsListScreenState
    extends ConsumerState<TrailPointsListScreen> {
  late String _activeSlug;

  @override
  void initState() {
    super.initState();
    _activeSlug = widget.initialSlug;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      ref.read(trailMapProvider.notifier).loadTrail(_activeSlug);
    });
  }

  void _switchTrail(String slug) {
    setState(() => _activeSlug = slug);
    ref.read(trailMapProvider.notifier).loadTrail(slug);
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(trailMapProvider);
    final points = state.trailPoints.valueOrNull ?? [];
    final detail = state.trailDetail.valueOrNull;
    final route = state.trailRoute.valueOrNull;

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          detail?.name ?? 'Titik Sepanjang Jalur',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.black87,
          ),
        ),
        centerTitle: true,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: const Color(0xFFE5E7EB), height: 1),
        ),
        actions: [
          PopupMenuButton<String>(
            icon: const Icon(
              Icons.alt_route_rounded,
              color: Color(0xFF374151),
              size: 22,
            ),
            tooltip: 'Pilih Jalur',
            onSelected: _switchTrail,
            itemBuilder: (ctx) => [
              PopupMenuItem(
                value: 'cibodas',
                child: Row(
                  children: [
                    if (_activeSlug == 'cibodas')
                      const Icon(Icons.check_rounded, size: 16,
                          color: GedeTrekColors.primary),
                    if (_activeSlug == 'cibodas') const SizedBox(width: 8),
                    Text('Jalur Cibodas',
                        style: GoogleFonts.hankenGrotesk(
                            fontSize: 12.5, fontWeight: FontWeight.w600)),
                  ],
                ),
              ),
              PopupMenuItem(
                value: 'gunung-putri',
                child: Row(
                  children: [
                    if (_activeSlug == 'gunung-putri')
                      const Icon(Icons.check_rounded, size: 16,
                          color: GedeTrekColors.primary),
                    if (_activeSlug == 'gunung-putri')
                      const SizedBox(width: 8),
                    Text('Jalur Gunung Putri',
                        style: GoogleFonts.hankenGrotesk(
                            fontSize: 12.5, fontWeight: FontWeight.w600)),
                  ],
                ),
              ),
              PopupMenuItem(
                value: 'selabintana',
                child: Row(
                  children: [
                    if (_activeSlug == 'selabintana')
                      const Icon(Icons.check_rounded, size: 16,
                          color: GedeTrekColors.primary),
                    if (_activeSlug == 'selabintana')
                      const SizedBox(width: 8),
                    Text('Jalur Selabintana',
                        style: GoogleFonts.hankenGrotesk(
                            fontSize: 12.5, fontWeight: FontWeight.w600)),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
      body: state.isLoading
          ? const Center(
              child: CircularProgressIndicator(
                color: GedeTrekColors.primary,
              ),
            )
          : points.isEmpty
              ? _buildEmpty()
              : CustomScrollView(
                  slivers: [
                    SliverToBoxAdapter(
                      child: _MiniMapCard(
                        points: points,
                        route: route,
                        cacheDir: state.cacheDir,
                      ),
                    ),
                    SliverToBoxAdapter(
                      child: _ElevationProfileCard(points: points),
                    ),
                    const SliverToBoxAdapter(
                      child: _LegendCard(),
                    ),
                    SliverToBoxAdapter(
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
                        child: Text(
                          'TITIK SEPANJANG JALUR  •  ${points.length} lokasi',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: GedeTrekColors.primary,
                            letterSpacing: 0.8,
                          ),
                        ),
                      ),
                    ),
                    SliverList(
                      delegate: SliverChildBuilderDelegate(
                        (ctx, i) => _TrailPointTile(
                          point: points[i],
                          isFirst: i == 0,
                          isLast: i == points.length - 1,
                          index: i,
                          onTap: () => showModalBottomSheet(
                            context: ctx,
                            backgroundColor: Colors.transparent,
                            isScrollControlled: true,
                            builder: (_) =>
                                LocationBottomSheet(point: points[i]),
                          ),
                        ),
                        childCount: points.length,
                      ),
                    ),
                    const SliverToBoxAdapter(child: SizedBox(height: 32)),
                  ],
                ),
    );
  }

  Widget _buildEmpty() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.map_outlined, size: 64, color: Colors.grey.shade300),
          const SizedBox(height: 16),
          Text(
            'Data jalur belum tersedia',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: Colors.grey.shade500,
            ),
          ),
        ],
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Mini Map
// ─────────────────────────────────────────────────────────────────────────────

class _MiniMapCard extends StatelessWidget {
  final List<TrailPoint> points;
  final dynamic route;
  final String? cacheDir;

  const _MiniMapCard({required this.points, required this.route, this.cacheDir});

  @override
  Widget build(BuildContext context) {
    if (points.isEmpty) return const SizedBox.shrink();

    final centerLat =
        points.map((p) => p.latitude).reduce((a, b) => a + b) / points.length;
    final centerLng =
        points.map((p) => p.longitude).reduce((a, b) => a + b) / points.length;

    return Container(
      height: 210,
      margin: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.12),
            blurRadius: 14,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      clipBehavior: Clip.hardEdge,
      child: Stack(
        children: [
          FlutterMap(
            options: MapOptions(
              initialCenter: LatLng(centerLat, centerLng),
              initialZoom: 12.5,
              interactionOptions: const InteractionOptions(
                flags: InteractiveFlag.none,
              ),
            ),
            children: [
              TileLayer(
                urlTemplate: 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                subdomains: const ['0', '1', '2', '3'],
                maxNativeZoom: 18,
                userAgentPackageName: 'com.gedebooking.hiker',
                tileProvider: cacheDir != null
                    ? CachedTileProvider(cacheDir: cacheDir!)
                    : NetworkTileProvider(),
              ),
              if (route != null)
                PolylineLayer(
                  polylines: [
                    Polyline(
                      points: (route.points as List<LatLng>),
                      color: const Color(0xFF16A34A),
                      strokeWidth: 3.5,
                      borderColor: const Color(0xFF012D1D),
                      borderStrokeWidth: 1.0,
                    ),
                  ],
                ),
              MarkerLayer(
                markers: points.asMap().entries.map((entry) {
                  final i = entry.key;
                  final p = entry.value;
                  final isKey = p.type == TrailPointType.summit ||
                      p.type == TrailPointType.basecamp ||
                      p.type == TrailPointType.campingGround;
                  final mColor = Color(
                    int.parse(p.type.iconColorHex.replaceFirst('#', '0xFF')),
                  );
                  return Marker(
                    point: LatLng(p.latitude, p.longitude),
                    width: isKey ? 28 : 20,
                    height: isKey ? 28 : 20,
                    child: Tooltip(
                      message: p.name,
                      child: Container(
                        decoration: BoxDecoration(
                          color: isKey ? mColor : Colors.white,
                          shape: BoxShape.circle,
                          border: Border.all(color: mColor, width: isKey ? 2 : 1.5),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.2),
                              blurRadius: 4,
                            ),
                          ],
                        ),
                        child: isKey
                            ? Icon(_markerIcon(p.type), size: 12, color: Colors.white)
                            : Center(
                                child: Text(
                                  '${i + 1}',
                                  style: TextStyle(
                                    fontSize: 7.5,
                                    fontWeight: FontWeight.w900,
                                    color: mColor,
                                  ),
                                ),
                              ),
                      ),
                    ),
                  );
                }).toList(),
              ),
            ],
          ),
          // Bottom banner
          Positioned(
            left: 0,
            right: 0,
            bottom: 0,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              color: GedeTrekColors.primary.withValues(alpha: 0.90),
              child: Row(
                children: [
                  const Icon(Icons.place_rounded, color: Colors.white, size: 13),
                  const SizedBox(width: 6),
                  Text(
                    '${points.length} titik jalur  •  Ketuk titik untuk navigasi',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                      color: Colors.white,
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

  IconData _markerIcon(TrailPointType type) {
    switch (type) {
      case TrailPointType.basecamp:
        return Icons.home_rounded;
      case TrailPointType.summit:
        return Icons.terrain_rounded;
      case TrailPointType.campingGround:
        return Icons.nightlight_rounded;
      default:
        return Icons.location_on_rounded;
    }
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Elevation Profile
// ─────────────────────────────────────────────────────────────────────────────

class _ElevationProfileCard extends StatelessWidget {
  final List<TrailPoint> points;

  const _ElevationProfileCard({required this.points});

  @override
  Widget build(BuildContext context) {
    final withElev = points.where((p) => p.elevation != null).toList();
    if (withElev.length < 2) return const SizedBox.shrink();

    final minElev =
        withElev.map((p) => p.elevation!).reduce((a, b) => a < b ? a : b);
    final maxElev =
        withElev.map((p) => p.elevation!).reduce((a, b) => a > b ? a : b);

    return Container(
      margin: const EdgeInsets.fromLTRB(16, 0, 16, 12),
      padding: const EdgeInsets.fromLTRB(14, 14, 14, 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.show_chart_rounded, size: 15, color: GedeTrekColors.primary),
              const SizedBox(width: 6),
              Text(
                'PROFIL ELEVASI',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                  letterSpacing: 0.8,
                ),
              ),
              const Spacer(),
              Text(
                '${minElev.toInt()} – ${maxElev.toInt()} mdpl',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 10,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.onSurfaceVariant,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          SizedBox(
            height: 96,
            child: CustomPaint(
              painter: _ElevationPainter(points: withElev),
              size: Size.infinite,
            ),
          ),
          const SizedBox(height: 6),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                withElev.first.name,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 8.5,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.onSurfaceVariant,
                ),
              ),
              Text(
                withElev.last.name,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 8.5,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.onSurfaceVariant,
                ),
                textAlign: TextAlign.right,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _ElevationPainter extends CustomPainter {
  final List<TrailPoint> points;
  const _ElevationPainter({required this.points});

  @override
  void paint(Canvas canvas, Size size) {
    if (points.length < 2) return;

    final minE = points.map((p) => p.elevation!).reduce((a, b) => a < b ? a : b);
    final maxE = points.map((p) => p.elevation!).reduce((a, b) => a > b ? a : b);
    final range = (maxE - minE).clamp(1.0, double.infinity);

    final w = size.width;
    final h = size.height;
    final step = w / (points.length - 1);

    double calcX(int i) => i * step;
    double calcY(double elev) => h - ((elev - minE) / range * (h - 10) + 5);

    // Guide lines
    final guidePaint = Paint()
      ..color = const Color(0xFFF3F4F6)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.0;
    for (int g = 1; g <= 3; g++) {
      final gy = h / 4 * g;
      canvas.drawLine(Offset(0, gy), Offset(w, gy), guidePaint);
    }

    // Build smooth path
    final path = ui.Path();
    final fill = ui.Path();

    for (int i = 0; i < points.length; i++) {
      final x = calcX(i);
      final y = calcY(points[i].elevation!);
      if (i == 0) {
        path.moveTo(x, y);
        fill.moveTo(x, h);
        fill.lineTo(x, y);
      } else {
        final prevX = calcX(i - 1);
        final prevY = calcY(points[i - 1].elevation!);
        final cpX = (prevX + x) / 2;
        path.cubicTo(cpX, prevY, cpX, y, x, y);
        fill.cubicTo(cpX, prevY, cpX, y, x, y);
      }
    }
    fill.lineTo(w, h);
    fill.close();

    // Draw fill
    canvas.drawPath(
      fill,
      Paint()
        ..shader = LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [
            const Color(0xFF012D1D).withValues(alpha: 0.15),
            const Color(0xFF012D1D).withValues(alpha: 0.02),
          ],
        ).createShader(Rect.fromLTWH(0, 0, w, h))
        ..style = PaintingStyle.fill,
    );

    // Draw stroke
    canvas.drawPath(
      path,
      Paint()
        ..color = const Color(0xFF016B3F)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2.0
        ..strokeCap = StrokeCap.round
        ..strokeJoin = StrokeJoin.round,
    );

    // Key point dots
    for (int i = 0; i < points.length; i++) {
      final isKey = points[i].type == TrailPointType.basecamp ||
          points[i].type == TrailPointType.summit ||
          points[i].type == TrailPointType.campingGround;
      final isEndpoint = i == 0 || i == points.length - 1;
      if (!isKey && !isEndpoint) continue;

      final x = calcX(i);
      final y = calcY(points[i].elevation!);
      final dotColor = Color(
        int.parse(points[i].type.iconColorHex.replaceFirst('#', '0xFF')),
      );

      canvas.drawCircle(Offset(x, y), 5.5,
          Paint()..color = dotColor..style = PaintingStyle.fill);
      canvas.drawCircle(Offset(x, y), 5.5,
          Paint()
            ..color = Colors.white
            ..style = PaintingStyle.stroke
            ..strokeWidth = 1.5);
    }
  }

  @override
  bool shouldRepaint(covariant _ElevationPainter old) => old.points != points;
}

// ─────────────────────────────────────────────────────────────────────────────
// Legend
// ─────────────────────────────────────────────────────────────────────────────

class _LegendCard extends StatelessWidget {
  const _LegendCard();

  @override
  Widget build(BuildContext context) {
    final items = [
      (TrailPointType.basecamp, 'Basecamp'),
      (TrailPointType.pos1, 'Pos Pemeriksaan'),
      (TrailPointType.telaga, 'Sumber Air'),
      (TrailPointType.shelter, 'Shelter'),
      (TrailPointType.campingGround, 'Camp Ground'),
      (TrailPointType.summit, 'Puncak'),
    ];

    return Container(
      margin: const EdgeInsets.fromLTRB(16, 0, 16, 12),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 6,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'LEGENDA PETA',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 10,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.primary,
              letterSpacing: 0.8,
            ),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 14,
            runSpacing: 6,
            children: items.map((item) {
              final color = Color(
                int.parse(item.$1.iconColorHex.replaceFirst('#', '0xFF')),
              );
              return Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: 10,
                    height: 10,
                    decoration: BoxDecoration(
                      color: color,
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 5),
                  Text(
                    item.$2,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF374151),
                    ),
                  ),
                ],
              );
            }).toList(),
          ),
        ],
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Trail Point Tile (Timeline)
// ─────────────────────────────────────────────────────────────────────────────

class _TrailPointTile extends StatelessWidget {
  final TrailPoint point;
  final bool isFirst;
  final bool isLast;
  final int index;
  final VoidCallback onTap;

  const _TrailPointTile({
    required this.point,
    required this.isFirst,
    required this.isLast,
    required this.index,
    required this.onTap,
  });

  bool get _isKey =>
      point.type == TrailPointType.summit ||
      point.type == TrailPointType.basecamp ||
      point.type == TrailPointType.campingGround;

  @override
  Widget build(BuildContext context) {
    final color = Color(
      int.parse(point.type.iconColorHex.replaceFirst('#', '0xFF')),
    );

    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16),
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Timeline column
              SizedBox(
                width: 32,
                child: Column(
                  children: [
                    if (!isFirst)
                      Expanded(
                        flex: 1,
                        child: Center(
                          child: Container(width: 2, color: const Color(0xFFD1D5DB)),
                        ),
                      )
                    else
                      const SizedBox(height: 16),
                    // Dot
                    Container(
                      width: _isKey ? 22 : 14,
                      height: _isKey ? 22 : 14,
                      decoration: BoxDecoration(
                        color: _isKey ? color : Colors.white,
                        shape: BoxShape.circle,
                        border: Border.all(color: color, width: 2),
                        boxShadow: _isKey
                            ? [BoxShadow(color: color.withValues(alpha: 0.3), blurRadius: 6)]
                            : null,
                      ),
                      child: _isKey
                          ? Icon(_dotIcon(point.type), size: 11, color: Colors.white)
                          : null,
                    ),
                    if (!isLast)
                      Expanded(
                        flex: 2,
                        child: Center(
                          child: Container(width: 2, color: const Color(0xFFD1D5DB)),
                        ),
                      )
                    else
                      const SizedBox(height: 16),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              // Content card
              Expanded(
                child: Container(
                  margin: EdgeInsets.only(
                    top: isFirst ? 16 : 3,
                    bottom: isLast ? 16 : 3,
                  ),
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: _isKey
                        ? Border.all(color: color.withValues(alpha: 0.25), width: 1.5)
                        : Border.all(color: const Color(0xFFF3F4F6)),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.03),
                        blurRadius: 4,
                      ),
                    ],
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            // Type badge
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 6, vertical: 2),
                              color: _isKey
                                  ? color.withValues(alpha: 0.10)
                                  : const Color(0xFFF3F4F6),
                              child: Text(
                                _isKey
                                    ? point.type.label.toUpperCase()
                                    : 'POS ${index + 1}',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 7.5,
                                  fontWeight: FontWeight.w800,
                                  color: _isKey
                                      ? color
                                      : GedeTrekColors.onSurfaceVariant,
                                  letterSpacing: 0.5,
                                ),
                              ),
                            ),
                            const SizedBox(height: 5),
                            Text(
                              point.name,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: _isKey ? 14 : 12.5,
                                fontWeight: _isKey ? FontWeight.w800 : FontWeight.w700,
                                color: const Color(0xFF1F2937),
                              ),
                            ),
                            if (point.description != null &&
                                point.description!.isNotEmpty) ...[
                              const SizedBox(height: 3),
                              Text(
                                point.description!,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w500,
                                  color: GedeTrekColors.onSurfaceVariant,
                                  height: 1.4,
                                ),
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      // Stats
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        mainAxisAlignment: MainAxisAlignment.start,
                        children: [
                          if (point.elevation != null)
                            _statRow(
                                '${point.elevation!.toInt()} m',
                                Icons.terrain_rounded,
                                color),
                          if (point.distanceFromBasecamp != null) ...[
                            const SizedBox(height: 4),
                            _statRow(
                                '${point.distanceFromBasecamp!.toStringAsFixed(1)} km',
                                Icons.straighten_rounded,
                                GedeTrekColors.onSurfaceVariant),
                          ],
                          if (point.estimatedTime != null) ...[
                            const SizedBox(height: 4),
                            _statRow(
                                point.estimatedTime!,
                                Icons.timer_outlined,
                                GedeTrekColors.onSurfaceVariant),
                          ],
                        ],
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _statRow(String val, IconData icon, Color c) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 10, color: c),
        const SizedBox(width: 3),
        Text(
          val,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 10,
            fontWeight: FontWeight.w700,
            color: c,
          ),
        ),
      ],
    );
  }

  IconData _dotIcon(TrailPointType type) {
    switch (type) {
      case TrailPointType.basecamp:
        return Icons.home_rounded;
      case TrailPointType.summit:
        return Icons.terrain_rounded;
      case TrailPointType.campingGround:
        return Icons.nightlight_rounded;
      default:
        return Icons.circle;
    }
  }
}
