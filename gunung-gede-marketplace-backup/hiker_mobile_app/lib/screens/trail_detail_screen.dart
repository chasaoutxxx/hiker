import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'dart:convert';
import '../core/models/trail_model.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../services/api_service.dart';
import 'login_screen.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart' hide Provider, Consumer;
import '../features/trails/screens/trail_map_screen.dart';
import 'basecamp_detail_screen.dart';
import 'form_pendaftaran_screen.dart';
import '../core/models/package_model.dart';
import '../core/widgets/weather_card.dart';
import '../features/trails/models/trail_point.dart';
import 'logistics_calculator_screen.dart';
import '../features/trails/services/trail_map_service.dart';
import '../features/trails/services/tile_cache_service.dart';
import '../features/trails/widgets/cached_tile_provider.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/optimized_image.dart';
import '../core/widgets/basecamp_cover_image.dart';
import '../core/widgets/mountain_snackbar.dart';

class TrailDetailScreen extends StatefulWidget {
  final String slug;

  const TrailDetailScreen({super.key, required this.slug});

  @override
  State<TrailDetailScreen> createState() => _TrailDetailScreenState();
}

class _TrailDetailScreenState extends State<TrailDetailScreen>
    with SingleTickerProviderStateMixin {
  TrailModel? _trail;
  bool _isLoading = true;
  WeatherData? _weatherData;
  List<TrailPoint> _trailPoints = [];
  List<LatLng> _cachedRoutePoints = [];
  String? _cachedRouteHash;
  bool _isTimelineExpanded = false;
  bool _isDescriptionExpanded = false;
  bool _isSatelliteMode = false;
  String? _cacheDir;
  int? _selectedPackageId;

  late TabController _tabController;

  double _downloadProgress = 0;
  bool _isDownloading = false;
  bool _isMapOffline = false;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
    _loadTrail();
    _checkMapStatus();
  }

  Future<void> _checkMapStatus() async {
    final status = await TileCacheService().isTrailDownloaded(widget.slug);
    if (mounted) setState(() => _isMapOffline = status);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadTrail() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final results = await Future.wait([
      api.fetchTrailDetail(widget.slug),
      api.fetchWeather(),
      TileCacheService().getCacheDir(),
    ]);

    final trailData = results[0] as Map<String, dynamic>?;
    final Map<String, dynamic>? weatherRes =
        results[1] as Map<String, dynamic>?;
    final cacheDir = results[2] as String?;

    if (mounted && trailData != null) {
      final trailModel = TrailModel.fromJson(trailData);
      final mapService = TrailMapService();
      final points = mapService.getDefaultPoints(widget.slug);

      setState(() {
        _trail = trailModel;
        _weatherData = WeatherData.fromApi(weatherRes);
        _trailPoints = points;
        _cacheDir = cacheDir;
        _isLoading = false;
      });
    } else if (mounted) {
      setState(() {
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      bottomNavigationBar: _trail != null ? _buildBottomBar(_trail!) : null,
      body: _isLoading
          ? Center(
              child: CircularProgressIndicator(color: GedeTrekColors.primary),
            )
          : _trail == null
          ? AppEmptyStateWidget(
              icon: GedeTrekIconGlyph.mountain,
              title: 'Jalur Tidak Ditemukan',
              message:
                  'Jalur yang Anda cari mungkin telah dihapus atau tidak tersedia.',
              action: TextButton(
                onPressed: _loadTrail,
                child: const Text('Muat ulang'),
              ),
            )
          : _buildContent(context),
    );
  }

  Widget _buildContent(BuildContext context) {
    final t = _trail!;
    return NestedScrollView(
      headerSliverBuilder: (context, innerBoxIsScrolled) {
        return [
          _buildSliverAppBar(t),
          SliverPersistentHeader(
            pinned: true,
            delegate: _SliverAppBarDelegate(
              TabBar(
                controller: _tabController,
                indicatorColor: GedeTrekColors.primary,
                labelColor: GedeTrekColors.primary,
                unselectedLabelColor: GedeTrekColors.textSecondary,
                labelStyle: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.w800,
                  fontSize: 12,
                ),
                indicatorSize: TabBarIndicatorSize.label,
                tabs: [
                  const Tab(text: 'Informasi'),
                  const Tab(text: 'Rute & Peta'),
                  const Tab(text: 'Paket'),
                ],
              ),
            ),
          ),
        ];
      },
      body: TabBarView(
        controller: _tabController,
        children: [_buildInfoTab(t), _buildRouteTab(t), _buildPackageTab(t)],
      ),
    );
  }

  Widget _buildSliverAppBar(TrailModel t) {
    final coverUrl = t.coverImage != null && t.coverImage!.isNotEmpty
        ? formatImageUrl(t.coverImage!)
        : null;

    return SliverAppBar(
      expandedHeight: 280,
      pinned: true,
      backgroundColor: GedeTrekColors.primary,
      leading: Padding(
        padding: const EdgeInsets.all(8.0),
        child: CircleAvatar(
          backgroundColor: Colors.white.withValues(alpha: 0.9),
          child: IconButton(
            icon: Icon(
              PhosphorIcons.arrowLeft(),
              size: 18,
              color: GedeTrekColors.textPrimary,
            ),
            onPressed: () => Navigator.pop(context),
          ),
        ),
      ),
      flexibleSpace: FlexibleSpaceBar(
        background: Stack(
          children: [
            Positioned.fill(
              child: coverUrl != null
                  ? OptimizedImage(
                      imageUrl: coverUrl,
                      fit: BoxFit.cover,
                      errorWidget: _errorHeroImage(),
                    )
                  : _errorHeroImage(),
            ),
            Positioned.fill(
              child: Container(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      Colors.black.withValues(alpha: 0.3),
                      Colors.transparent,
                      Colors.black.withValues(alpha: 0.8),
                    ],
                  ),
                ),
              ),
            ),
            Positioned(
              bottom: 20,
              left: 16,
              right: 16,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 5,
                        ),
                        decoration: BoxDecoration(
                          color:
                              t.difficulty == 'easy' || t.difficulty == 'medium'
                              ? GedeTrekColors.success
                              : GedeTrekColors.error,
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(
                          t.difficultyLabel.toUpperCase(),
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10,
                            fontWeight: FontWeight.w900,
                            color: Colors.white,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Builder(
                        builder: (ctx) {
                          final api = Provider.of<ApiService>(
                            ctx,
                            listen: false,
                          );
                          final isOpen = api.isMountainOpen && t.isActive;
                          return Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 5,
                            ),
                            decoration: BoxDecoration(
                              color: isOpen
                                  ? GedeTrekColors.success
                                  : GedeTrekColors.error,
                              borderRadius: BorderRadius.circular(4),
                            ),
                            child: Text(
                              isOpen ? 'JALUR BUKA' : 'JALUR TUTUP',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 10,
                                fontWeight: FontWeight.w900,
                                color: Colors.white,
                              ),
                            ),
                          );
                        },
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    t.name,
                    style: GoogleFonts.hankenGrotesk(
                      fontWeight: FontWeight.w900,
                      fontSize: 20,
                      color: Colors.white,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildInfoTab(TrailModel t) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildSectionHeader('METRIK JALUR PENDAKIAN'),
          const SizedBox(height: 12),
          _buildStatsGrid(t),
          const SizedBox(height: 24),
          _buildSectionHeader('PRAKIRAAN CUACA JALUR'),
          const SizedBox(height: 12),
          PremiumWeatherCard(data: _weatherData),
          const SizedBox(height: 24),
          _buildSectionHeader('MUSIM TERBAIK PENDAKIAN'),
          const SizedBox(height: 12),
          _buildSeasonCard(),
          const SizedBox(height: 24),
          _buildSectionHeader('INFORMASI JALUR'),
          const SizedBox(height: 12),
          _buildDescriptionCard(t),
          const SizedBox(height: 24),
          _buildSectionHeader('PERLENGKAPAN WAJIB'),
          const SizedBox(height: 12),
          _buildPackingListCard(t.difficulty, t.difficultyLabel, t.slug),
          if (t.galleryImages != null && t.galleryImages!.isNotEmpty) ...[
            const SizedBox(height: 24),
            _buildSectionHeader('GALERI FOTO JALUR'),
            const SizedBox(height: 12),
            _buildGallerySection(t.galleryImages!),
          ],
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  Widget _buildRouteTab(TrailModel t) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildSectionHeader('POS PEMERIKSAAN & TITIK JALUR'),
          const SizedBox(height: 12),
          _buildRouteTimeline(t),
          const SizedBox(height: 24),
          _buildSectionHeader('LOKASI JALUR & KOORDINAT'),
          const SizedBox(height: 12),
          _buildLocationCard(t),
          const SizedBox(height: 24),
          _buildSectionHeader('VISUALISASI JALUR PENDAKIAN'),
          const SizedBox(height: 12),
          if (t.latitude != null && t.longitude != null) ...[
            _buildTrailMapCard(t),
            const SizedBox(height: 16),
            _buildOfflineDownloadCard(t),
          ] else
            _buildNoMapData(),
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  Widget _buildOfflineDownloadCard(TrailModel t) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _isMapOffline
            ? GedeTrekColors.success.withValues(alpha: 0.05)
            : Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: _isMapOffline
              ? GedeTrekColors.success.withValues(alpha: 0.3)
              : GedeTrekColors.outlineVariant.withValues(alpha: 0.5),
        ),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: _isMapOffline
                      ? GedeTrekColors.success
                      : GedeTrekColors.primaryContainer,
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  _isMapOffline
                      ? Icons.cloud_done_rounded
                      : Icons.cloud_download_rounded,
                  color: _isMapOffline ? Colors.white : GedeTrekColors.primary,
                  size: 20,
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _isMapOffline
                          ? 'Peta Offline Tersedia'
                          : 'Simpan Peta Jalur Offline',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.textPrimary,
                      ),
                    ),
                    Text(
                      _isMapOffline
                          ? 'Jalur ini dapat dipantau tanpa koneksi internet.'
                          : 'Download data peta agar GPS tetap aktif tanpa sinyal.',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: GedeTrekColors.textSecondary,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (_isDownloading) ...[
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: LinearProgressIndicator(
                value: _downloadProgress,
                backgroundColor: GedeTrekColors.primaryContainer,
                color: GedeTrekColors.primary,
                minHeight: 8,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              'Sedang mendownload... ${(_downloadProgress * 100).toInt()}%',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                fontWeight: FontWeight.bold,
                color: GedeTrekColors.primary,
              ),
            ),
          ] else if (!_isMapOffline) ...[
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () => _handleDownloadMap(t),
                style: ElevatedButton.styleFrom(
                  backgroundColor: GedeTrekColors.primary,
                  foregroundColor: Colors.white,
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.download_for_offline_rounded, size: 18),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'DOWNLOAD PETA JALUR SEKARANG',
                        style: GoogleFonts.hankenGrotesk(
                          fontWeight: FontWeight.w900,
                          fontSize: 11,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ] else ...[
            const SizedBox(height: 12),
            GestureDetector(
              onTap: () async {
                await TileCacheService().deleteTrailCache(t.slug);
                _checkMapStatus();
                if (!mounted) return;
                MountainSnackbar.info(context, 'Cache peta jalur dihapus');
              },
              child: Text(
                'Hapus Data Offline',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  color: GedeTrekColors.error,
                  fontWeight: FontWeight.w700,
                  decoration: TextDecoration.underline,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Future<void> _handleDownloadMap(TrailModel t) async {
    setState(() {
      _isDownloading = true;
      _downloadProgress = 0;
    });

    try {
      final cacheService = TileCacheService();
      // Generate some dummy points if points are empty for better coverage
      final points = _trailPoints.isNotEmpty
          ? _trailPoints.map((e) => LatLng(e.latitude, e.longitude)).toList()
          : [LatLng(t.latitude!, t.longitude!)];

      await cacheService.downloadTrailMap(
        trailSlug: t.slug,
        routePoints: points,
        onProgress: (p) {
          if (mounted) setState(() => _downloadProgress = p);
        },
      );

      if (mounted) {
        setState(() {
          _isDownloading = false;
          _isMapOffline = true;
        });
        MountainSnackbar.success(
          context,
          'Peta jalur berhasil disimpan untuk akses offline!',
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isDownloading = false);
        MountainSnackbar.error(
          context,
          'Gagal mendownload peta. Cek koneksi Anda.',
        );
      }
    }
  }

  Widget _buildNoMapData() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: GedeTrekColors.surfaceContainerLowest,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
      ),
      child: Center(
        child: Text(
          'Koordinat tidak tersedia',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            color: GedeTrekColors.textSecondary,
          ),
        ),
      ),
    );
  }

  Widget _buildPackageTab(TrailModel t) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildPackagesSection(t),
          if (t.basecamps != null && t.basecamps!.isNotEmpty) ...[
            const SizedBox(height: 24),
            _buildSectionHeader('BASECAMP RESMI JALUR INI'),
            const SizedBox(height: 12),
            _buildBasecampsHorizontalList(t.basecamps!),
          ],
          const SizedBox(height: 40),
        ],
      ),
    );
  }

  Widget _buildSectionHeader(String title) {
    return Text(
      title,
      style: GoogleFonts.hankenGrotesk(
        fontSize: 11,
        fontWeight: FontWeight.w900,
        color: GedeTrekColors.primary,
        letterSpacing: 1.2,
      ),
    );
  }

  Widget _errorHeroImage() {
    return Container(
      width: double.infinity,
      height: 280,
      color: GedeTrekColors.primary,
      child: Center(
        child: Icon(PhosphorIcons.mountains(), size: 72, color: Colors.white24),
      ),
    );
  }

  Widget _buildSeasonCard() {
    final now = DateTime.now();
    final month = now.month;
    final isDrySeason = month >= 4 && month <= 10;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _seasonCard(
            icon: Icons.wb_sunny_rounded,
            label: 'Musim Kemarau',
            badge: 'Rekomendasi',
            badgeColor: Colors.white,
            badgeBg: GedeTrekColors.success,
            titleColor: GedeTrekColors.primary,
            bgColor: GedeTrekColors.primaryContainer.withValues(alpha: 0.3),
            borderColor: GedeTrekColors.primaryContainer,
            highlight: isDrySeason,
            description:
                'Cuaca cerah, kondisi jalur cenderung kering, serta pemandangan di Puncak Gunung Gede dan Alun-alun Suryakencana sangat optimal.',
          ),
          const SizedBox(height: 12),
          _seasonCard(
            icon: Icons.cloudy_snowing,
            label: 'Musim Hujan',
            badge: 'Waspada',
            badgeColor: Colors.white,
            badgeBg: GedeTrekColors.warning,
            titleColor: GedeTrekColors.onSurfaceVariant,
            bgColor: GedeTrekColors.surfaceContainerLowest,
            borderColor: GedeTrekColors.outlineVariant,
            highlight: !isDrySeason,
            description:
                'Jalur licin dan sering berkabut tebal. Membutuhkan perlengkapan ekstra tahan air dan kehati-hatian ekstra.',
          ),
        ],
      ),
    );
  }

  Widget _seasonCard({
    required IconData icon,
    required String label,
    required String badge,
    required Color badgeColor,
    required Color badgeBg,
    required Color titleColor,
    required Color bgColor,
    required Color borderColor,
    required bool highlight,
    required String description,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: highlight ? GedeTrekColors.primary : borderColor,
          width: highlight ? 1.5 : 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 14, color: titleColor),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  label,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w900,
                    color: titleColor,
                    letterSpacing: 0.4,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: badgeBg,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  badge,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10,
                    fontWeight: FontWeight.w900,
                    color: badgeColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            description,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              color: titleColor.withValues(alpha: 0.85),
              height: 1.5,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatsGrid(TrailModel t) {
    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: _buildStatCard(
                icon: PhosphorIcons.flag(),
                title: 'Kesulitan',
                value: t.difficultyLabel,
                iconColor: GedeTrekColors.primary,
                bgColor: GedeTrekColors.primaryContainer,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _buildStatCard(
                icon: PhosphorIcons.path(),
                title: 'Panjang Rute',
                value: t.distanceKm != null ? '${t.distanceKm} Km' : '-',
                iconColor: GedeTrekColors.primary,
                bgColor: GedeTrekColors.primaryContainer,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _buildStatCard(
                icon: PhosphorIcons.clock(),
                title: 'Est. Durasi',
                value: (t.estimatedHours != null && t.estimatedHours! > 0)
                    ? '±${t.estimatedHours} Jam'
                    : '±6 Jam',
                iconColor: GedeTrekColors.primary,
                bgColor: GedeTrekColors.primaryContainer,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _buildStatCard(
                icon: PhosphorIcons.mountains(),
                title: 'Puncak Elevasi',
                value: (t.elevationM != null && t.elevationM! > 0)
                    ? '${t.elevationM} mdpl'
                    : '2.958 mdpl',
                iconColor: GedeTrekColors.primary,
                bgColor: GedeTrekColors.primaryContainer,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _buildStatCard(
                icon: PhosphorIcons.thermometer(),
                title: 'Suhu Udara',
                value: t.temperatureLabel,
                iconColor: GedeTrekColors.primary,
                bgColor: GedeTrekColors.primaryContainer,
              ),
            ),
            const SizedBox(width: 10),
            const Expanded(child: SizedBox.shrink()),
          ],
        ),
      ],
    );
  }

  Widget _buildStatCard({
    required IconData icon,
    required String title,
    required String value,
    required Color iconColor,
    required Color bgColor,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(color: bgColor, shape: BoxShape.circle),
            child: Icon(icon, size: 16, color: iconColor),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    color: GedeTrekColors.textSecondary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 1),
                Text(
                  value,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.textPrimary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  List<String> _parseBulletPoints(String? raw) {
    if (raw == null || raw.isEmpty) return [];
    try {
      final decoded = jsonDecode(raw);
      if (decoded is List) {
        return decoded.map((e) => e.toString()).toList();
      }
    } catch (_) {}
    return [raw];
  }

  Widget _buildBulletPointsSection(
    String title,
    String? raw,
    IconData icon,
    Color color,
  ) {
    final points = _parseBulletPoints(raw);
    if (points.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 13,
            fontWeight: FontWeight.w800,
            color: GedeTrekColors.textPrimary,
          ),
        ),
        const SizedBox(height: 8),
        ...points.map(
          (point) => Padding(
            padding: const EdgeInsets.only(bottom: 6),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(icon, size: 13, color: color),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    point,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11.5,
                      color: GedeTrekColors.onSurfaceVariant,
                      height: 1.45,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildDescriptionCard(TrailModel t) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (t.description != null && t.description!.isNotEmpty) ...[
            Text(
              'Deskripsi Jalur',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                fontWeight: FontWeight.w800,
                color: GedeTrekColors.textPrimary,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              t.description!,
              maxLines: _isDescriptionExpanded ? null : 3,
              overflow: _isDescriptionExpanded
                  ? TextOverflow.visible
                  : TextOverflow.ellipsis,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11.5,
                color: GedeTrekColors.onSurfaceVariant,
                height: 1.5,
                fontWeight: FontWeight.w500,
              ),
            ),
            const SizedBox(height: 6),
            GestureDetector(
              onTap: () {
                setState(() {
                  _isDescriptionExpanded = !_isDescriptionExpanded;
                });
              },
              child: Text(
                _isDescriptionExpanded ? 'Sembunyikan' : 'Baca Selengkapnya',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],
          if (t.highlights != null && t.highlights!.isNotEmpty) ...[
            _buildBulletPointsSection(
              'Keindahan & Daya Tarik',
              t.highlights,
              Icons.check_circle_outline_rounded,
              GedeTrekColors.primary,
            ),
            const SizedBox(height: 16),
          ],
          if (t.precautions != null && t.precautions!.isNotEmpty) ...[
            _buildBulletPointsSection(
              'Persiapan & Aturan Khusus',
              t.precautions,
              Icons.info_outline_rounded,
              GedeTrekColors.primary,
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildGallerySection(List<String> images) {
    return SizedBox(
      height: 100,
      child: ListView.builder(
        scrollDirection: Axis.horizontal,
        itemCount: images.length,
        itemBuilder: (context, index) {
          final imageUrl = formatImageUrl(images[index]);
          return Container(
            width: 140,
            margin: const EdgeInsets.only(right: 12),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(8),
              color: GedeTrekColors.surfaceContainerLow,
            ),
            clipBehavior: Clip.antiAlias,
            child: OptimizedImage(
              imageUrl: imageUrl,
              width: 140,
              fit: BoxFit.cover,
              errorWidget: Center(
                child: Icon(
                  PhosphorIcons.image(),
                  color: GedeTrekColors.outlineVariant,
                ),
              ),
              placeholder: Center(
                child: Icon(
                  PhosphorIcons.image(),
                  color: GedeTrekColors.outlineVariant,
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildPackingListCard(
    String? difficulty,
    String difficultyLabel, [
    String? trailSlug,
  ]) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              SvgPicture.asset(
                'assets/gede/equipment.svg',
                width: 36,
                height: 36,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Kalkulator Logistik & Packing Interaktif',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'Hitung estimasi air, gas, tenda, porsi makan & checklist packing rombongan',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: GedeTrekColors.textSecondary,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          ElevatedButton(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) =>
                      LogisticsCalculatorScreen(initialTrailSlug: trailSlug),
                ),
              );
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: GedeTrekColors.primary,
              minimumSize: const Size(double.infinity, 44),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const Icon(
                  Icons.calculate_rounded,
                  color: Colors.white,
                  size: 16,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Buka Kalkulator & Packing Checklist Rombongan',
                    style: GoogleFonts.hankenGrotesk(
                      fontWeight: FontWeight.w800,
                      fontSize: 12,
                      color: Colors.white,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRouteTimeline(TrailModel t) {
    final allPoints = _trailPoints.isNotEmpty
        ? _trailPoints
        : TrailMapService().getDefaultPoints(t.slug);

    final displayedPoints = _isTimelineExpanded
        ? allPoints
        : allPoints.take(4).toList();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ...List.generate(displayedPoints.length, (idx) {
            final isLast =
                idx == displayedPoints.length - 1 && !_isTimelineExpanded;
            final isReallyLast =
                idx == allPoints.length - 1 && _isTimelineExpanded;
            final point = displayedPoints[idx];

            final elevationText = point.elevation != null
                ? '${point.elevation!.toInt()} mdpl'
                : '-';
            final distanceText =
                (point.distanceFromBasecamp != null &&
                    point.distanceFromBasecamp! > 0)
                ? '${point.distanceFromBasecamp} km'
                : null;
            final timeText = point.estimatedTime ?? '-';

            return Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Column(
                  children: [
                    Container(
                      height: 14,
                      width: 14,
                      decoration: BoxDecoration(
                        color: (idx == 0)
                            ? GedeTrekColors.primary
                            : (isReallyLast ||
                                  (isLast && allPoints.length <= 4))
                            ? GedeTrekColors.error
                            : GedeTrekColors.success,
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white, width: 2),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.1),
                            blurRadius: 4,
                            offset: const Offset(0, 1),
                          ),
                        ],
                      ),
                    ),
                    if (!isLast && !isReallyLast)
                      Container(
                        height: 62,
                        width: 2,
                        color: GedeTrekColors.surfaceContainer,
                      ),
                  ],
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              point.name,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w800,
                                color: GedeTrekColors.textPrimary,
                              ),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 3,
                            ),
                            decoration: BoxDecoration(
                              color: (idx == 0)
                                  ? GedeTrekColors.primary
                                  : (isReallyLast ||
                                        (isLast && allPoints.length <= 4))
                                  ? GedeTrekColors.error
                                  : GedeTrekColors.success,
                              borderRadius: BorderRadius.circular(100),
                            ),
                            child: Text(
                              elevationText,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 10,
                                fontWeight: FontWeight.w800,
                                color: Colors.white,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 3),
                      Text(
                        point.description ?? '',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          color: GedeTrekColors.textSecondary,
                          height: 1.3,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Row(
                        children: [
                          if (distanceText != null) ...[
                            Icon(
                              Icons.directions_walk,
                              size: 10,
                              color: GedeTrekColors.outline,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              distanceText,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: GedeTrekColors.outline,
                              ),
                            ),
                            const SizedBox(width: 12),
                          ],
                          Icon(
                            Icons.access_time,
                            size: 10,
                            color: GedeTrekColors.outline,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            timeText,
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: GedeTrekColors.outline,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                    ],
                  ),
                ),
              ],
            );
          }),
          if (allPoints.length > 4) ...[
            const Divider(height: 16),
            Center(
              child: TextButton.icon(
                onPressed: () {
                  setState(() {
                    _isTimelineExpanded = !_isTimelineExpanded;
                  });
                },
                icon: Icon(
                  _isTimelineExpanded ? Icons.expand_less : Icons.expand_more,
                  color: GedeTrekColors.primary,
                  size: 16,
                ),
                label: Text(
                  _isTimelineExpanded
                      ? 'Sembunyikan Pos Jalur'
                      : 'Tampilkan Semua (${allPoints.length}) Pos Jalur',
                  style: GoogleFonts.hankenGrotesk(
                    color: GedeTrekColors.primary,
                    fontWeight: FontWeight.w800,
                    fontSize: 12,
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildLocationCard(TrailModel t) {
    final hasMapsUrl = t.googleMapsUrl != null && t.googleMapsUrl!.isNotEmpty;
    final hasCoords =
        t.latitude != null &&
        t.longitude != null &&
        t.latitude != 0.0 &&
        t.longitude != 0.0;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              SvgPicture.asset('assets/gede/map.svg', width: 36, height: 36),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Koordinat GPS',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: GedeTrekColors.textSecondary,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      t.latitude != null && t.longitude != null
                          ? '${t.latitude}, ${t.longitude}'
                          : 'Koordinat tidak tersedia',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.textPrimary,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            height: 40,
            child: ElevatedButton.icon(
              onPressed: () async {
                Uri url;
                if (hasCoords) {
                  url = Uri.parse(
                    'https://www.google.com/maps/search/?api=1&query=${t.latitude},${t.longitude}',
                  );
                } else if (hasMapsUrl) {
                  url = Uri.parse(t.googleMapsUrl!);
                } else {
                  url = Uri.parse(
                    'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${t.name} Gunung Gede")}',
                  );
                }

                try {
                  final launched = await launchUrl(
                    url,
                    mode: LaunchMode.externalApplication,
                  );
                  if (!launched && hasMapsUrl) {
                    final fallbackUrl = Uri.parse(
                      'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${t.name} Gunung Gede")}',
                    );
                    await launchUrl(
                      fallbackUrl,
                      mode: LaunchMode.externalApplication,
                    );
                  }
                } catch (e) {
                  debugPrint("launchUrl Error: $e");
                  try {
                    final fallbackUrl = Uri.parse(
                      'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${t.name} Gunung Gede")}',
                    );
                    await launchUrl(
                      fallbackUrl,
                      mode: LaunchMode.externalApplication,
                    );
                  } catch (_) {}
                }
              },
              icon: Icon(PhosphorIcons.navigationArrow(), size: 16),
              label: Text(
                'Petunjuk Arah Rute',
                style: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.w800,
                  fontSize: 12,
                ),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: GedeTrekColors.primary,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
                elevation: 0,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBasecampsHorizontalList(List<dynamic> basecamps) {
    return SizedBox(
      height: 145,
      child: ListView.builder(
        scrollDirection: Axis.horizontal,
        itemCount: basecamps.length,
        itemBuilder: (context, index) {
          final bc = basecamps[index];
          final name = bc['name'] ?? 'Basecamp';
          final rating = bc['rating_average'];
          final slug = bc['slug'] ?? '';
          final cover = bc['cover_image'] as String?;

          return GestureDetector(
            onTap: () {
              if (slug.isNotEmpty) {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => BasecampDetailScreen(slug: slug),
                  ),
                );
              }
            },
            child: Container(
              width: 140,
              margin: const EdgeInsets.only(right: 12, bottom: 8),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.03),
                    blurRadius: 8,
                    offset: const Offset(0, 3),
                  ),
                ],
                border: Border.all(
                  color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: ClipRRect(
                      borderRadius: BorderRadius.vertical(
                        top: Radius.circular(12),
                      ),
                      child: BasecampCoverImage(coverUrl: cover),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.all(8),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: GedeTrekColors.textPrimary,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Row(
                          children: [
                            Icon(
                              PhosphorIcons.star(PhosphorIconsStyle.fill),
                              size: 10,
                              color: GedeTrekColors.warning,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              rating != null ? rating.toString() : '4.8',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: GedeTrekColors.textSecondary,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildTrailMapCard(TrailModel t) {
    final lat = t.latitude ?? -6.8;
    final lng = t.longitude ?? 107.6;
    final center = LatLng(lat, lng);

    // Parse route coordinates for polyline (cached)
    final routeHash = t.routeCoordinates ?? '';
    if (_cachedRouteHash != routeHash) {
      _cachedRoutePoints = [];
      if (t.routeCoordinates != null && t.routeCoordinates!.isNotEmpty) {
        try {
          final decoded = jsonDecode(t.routeCoordinates!);
          if (decoded is List) {
            for (var point in decoded) {
              if (point is Map &&
                  point.containsKey('lat') &&
                  point.containsKey('lng')) {
                _cachedRoutePoints.add(
                  LatLng(
                    SafeParser.parseDouble(point['lat']),
                    SafeParser.parseDouble(point['lng']),
                  ),
                );
              } else if (point is List && point.length >= 2) {
                _cachedRoutePoints.add(
                  LatLng(
                    SafeParser.parseDouble(point[0]),
                    SafeParser.parseDouble(point[1]),
                  ),
                );
              }
            }
          }
        } catch (_) {}
      }
      _cachedRouteHash = routeHash;
    }
    final routePoints = _cachedRoutePoints;

    // Build markers for basecamps
    final basecampMarkers = <Marker>[];
    if (t.basecamps != null && t.basecamps!.isNotEmpty) {
      for (var i = 0; i < t.basecamps!.length; i++) {
        final bc = t.basecamps![i];
        final bcLat = SafeParser.parseDouble(bc['latitude']);
        final bcLng = SafeParser.parseDouble(bc['longitude']);

        if (bcLat != 0 && bcLng != 0) {
          basecampMarkers.add(
            Marker(
              point: LatLng(bcLat, bcLng),
              width: 80,
              height: 80,
              child: Column(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: GedeTrekColors.secondary,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.2),
                          blurRadius: 4,
                        ),
                      ],
                    ),
                    child: Text(
                      bc['name'] ?? 'Basecamp',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                      ),
                    ),
                  ),
                  const SizedBox(height: 2),
                  Icon(
                    PhosphorIcons.mapPin(PhosphorIconsStyle.fill),
                    size: 24,
                    color: GedeTrekColors.secondary,
                  ),
                ],
              ),
            ),
          );
        }
      }
    }

    // Trail center marker
    final trailMarker = Marker(
      point: center,
      width: 80,
      height: 80,
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            decoration: BoxDecoration(
              color: GedeTrekColors.primary,
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.2),
                  blurRadius: 4,
                ),
              ],
            ),
            child: Text(
              t.name,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: Colors.white,
              ),
            ),
          ),
          const SizedBox(height: 2),
          Icon(
            PhosphorIcons.mountains(PhosphorIconsStyle.fill),
            size: 24,
            color: GedeTrekColors.primary,
          ),
        ],
      ),
    );

    return Container(
      width: double.infinity,
      height: 300,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          FlutterMap(
            options: MapOptions(
              initialCenter: center,
              initialZoom: 12.0,
              interactionOptions: InteractionOptions(
                flags: InteractiveFlag.pinchZoom | InteractiveFlag.drag,
              ),
            ),
            children: [
              TileLayer(
                urlTemplate: _isSatelliteMode
                    ? 'https://mt{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'
                    : 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                subdomains: const ['0', '1', '2', '3'],
                maxNativeZoom: 18,
                userAgentPackageName: 'com.gedebooking.hiker',
                tileProvider: _cacheDir != null
                    ? CachedTileProvider(cacheDir: _cacheDir!)
                    : NetworkTileProvider(),
              ),
              // Polyline for trail route
              if (routePoints.isNotEmpty)
                PolylineLayer(
                  polylines: [
                    Polyline(
                      points: routePoints,
                      color: GedeTrekColors.primary,
                      strokeWidth: 4,
                      borderColor: Colors.white,
                      borderStrokeWidth: 2,
                    ),
                  ],
                ),
              MarkerLayer(markers: [trailMarker, ...basecampMarkers]),
            ],
          ),
          // Info card (bottom-left)
          Positioned(
            bottom: 12,
            left: 12,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.15),
                    blurRadius: 6,
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    '📍 ${t.name}',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                  if (t.distanceKm != null)
                    Text(
                      '${t.distanceKm} km',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: GedeTrekColors.textSecondary,
                      ),
                    ),
                ],
              ),
            ),
          ),
          // Satellite & Route Indicator (top-right)
          Positioned(
            top: 12,
            right: 12,
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (routePoints.isNotEmpty) ...[
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: GedeTrekColors.primary,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.15),
                          blurRadius: 4,
                        ),
                      ],
                    ),
                    child: Text(
                      '🛤️ Rute Aktif',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                ],
                InkWell(
                  onTap: () =>
                      setState(() => _isSatelliteMode = !_isSatelliteMode),
                  borderRadius: BorderRadius.circular(8),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: _isSatelliteMode
                          ? GedeTrekColors.primary
                          : Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.15),
                          blurRadius: 6,
                        ),
                      ],
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          _isSatelliteMode
                              ? Icons.map_rounded
                              : Icons.satellite_alt_rounded,
                          size: 14,
                          color: _isSatelliteMode
                              ? Colors.white
                              : GedeTrekColors.primary,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          _isSatelliteMode ? 'Peta Jalan' : 'Satelit',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w900,
                            color: _isSatelliteMode
                                ? Colors.white
                                : GedeTrekColors.primary,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          // "Lihat Peta Lengkap" button (top-left)
          Positioned(
            top: 12,
            left: 12,
            child: GestureDetector(
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => ProviderScope(
                      child: TrailMapScreen(trailSlug: widget.slug),
                    ),
                  ),
                );
              },
              child: Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(8),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.15),
                      blurRadius: 6,
                    ),
                  ],
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      PhosphorIcons.mapPin(),
                      size: 12,
                      color: GedeTrekColors.primary,
                    ),
                    const SizedBox(width: 4),
                    Text(
                      'Lihat Peta Lengkap',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: GedeTrekColors.primary,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPackagesSection(TrailModel t) {
    if (t.packages == null || t.packages!.isEmpty)
      return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(
                PhosphorIcons.mountains(PhosphorIconsStyle.fill),
                size: 18,
                color: Colors.white,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Paket Pendakian Jalur',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 16,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.textPrimary,
                    ),
                  ),
                  Text(
                    'Jalur ${t.name} • Pilih paket lalu booking basecamp',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                      color: GedeTrekColors.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(
                color: GedeTrekColors.primaryContainer,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                '${t.packages!.length} Paket',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),
        Column(
          children: t.packages!.map((pkgJson) {
            if (pkgJson is! Map<String, dynamic>)
              return const SizedBox.shrink();
            return _buildTrailPackageCard(pkgJson);
          }).toList(),
        ),
      ],
    );
  }

  Color _packageTypeColor(String? type) {
    switch ((type ?? 'reguler').toLowerCase()) {
      case 'hemat':
        return GedeTrekColors.warning; // #0EA5E9 Sky Blue
      case 'lengkap':
        return GedeTrekColors.primary; // #012D1D Dark Green
      case 'vip':
        return GedeTrekColors.secondary; // #0D9488 Teal
      default:
        return GedeTrekColors.secondary; // #0D9488 Teal
    }
  }

  IconData _packageTypeIcon(String? type) {
    switch ((type ?? 'reguler').toLowerCase()) {
      case 'hemat':
        return PhosphorIcons.backpack(PhosphorIconsStyle.fill);
      case 'lengkap':
        return PhosphorIcons.tent(PhosphorIconsStyle.fill);
      case 'vip':
        return PhosphorIcons.crown(PhosphorIconsStyle.fill);
      default:
        return PhosphorIcons.ticket(PhosphorIconsStyle.fill);
    }
  }

  String _packageTypeLabel(String? type) {
    switch ((type ?? 'reguler').toLowerCase()) {
      case 'hemat':
        return 'Hemat';
      case 'lengkap':
        return 'Lengkap';
      case 'vip':
        return 'VIP';
      case 'reguler':
      case 'regular':
        return 'Reguler';
      default:
        return type ?? 'Reguler';
    }
  }

  Widget _metaChip(IconData icon, String label, Color bgColor, Color fgColor) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 11, color: fgColor),
          const SizedBox(width: 3),
          Text(
            label,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              color: fgColor,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTrailPackageCard(Map<String, dynamic> pkgJson) {
    final pkg = PackageModel.fromJson(pkgJson);
    final isSelected = _selectedPackageId == pkg.id;
    final includes = pkg.includes is List ? (pkg.includes as List) : [];
    final excludes = pkg.excludes is List ? (pkg.excludes as List) : [];
    final desc = pkg.description;
    final typeColor = _packageTypeColor(pkg.type);

    return GestureDetector(
      onTap: () =>
          setState(() => _selectedPackageId = isSelected ? null : pkg.id),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        curve: Curves.easeOut,
        margin: const EdgeInsets.only(bottom: 12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: isSelected ? GedeTrekColors.primary : Colors.grey.shade200,
            width: isSelected ? 2.0 : 1.0,
          ),
          boxShadow: [
            BoxShadow(
              color: isSelected
                  ? GedeTrekColors.primary.withValues(alpha: 0.12)
                  : Colors.black.withValues(alpha: 0.03),
              blurRadius: isSelected ? 12 : 8,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // === TOP: Type Badge + Featured + Radio ===
            Container(
              padding: const EdgeInsets.fromLTRB(14, 12, 14, 10),
              decoration: BoxDecoration(
                color: isSelected
                    ? GedeTrekColors.primary.withValues(alpha: 0.06)
                    : const Color(0xFFFAFAFA),
                borderRadius: const BorderRadius.only(
                  topLeft: Radius.circular(11),
                  topRight: Radius.circular(11),
                ),
              ),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: typeColor,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          _packageTypeIcon(pkg.type),
                          size: 12,
                          color: Colors.white,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          _packageTypeLabel(pkg.type),
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                          ),
                        ),
                      ],
                    ),
                  ),
                  if (pkg.isFeatured) ...[
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [
                            GedeTrekColors.primary,
                            GedeTrekColors.secondary,
                          ],
                        ),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.star_rounded,
                            size: 10,
                            color: Colors.amber,
                          ),
                          const SizedBox(width: 3),
                          Text(
                            'Populer',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                  const Spacer(),
                  // Radio indicator
                  AnimatedContainer(
                    duration: const Duration(milliseconds: 200),
                    width: 22,
                    height: 22,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: isSelected
                            ? GedeTrekColors.primary
                            : GedeTrekColors.outline,
                        width: isSelected ? 2 : 1.5,
                      ),
                      color: isSelected
                          ? GedeTrekColors.primary
                          : Colors.transparent,
                    ),
                    child: isSelected
                        ? const Icon(
                            Icons.check_rounded,
                            size: 14,
                            color: Colors.white,
                          )
                        : null,
                  ),
                ],
              ),
            ),

            // === BODY: Name + Desc + Meta ===
            Padding(
              padding: const EdgeInsets.fromLTRB(14, 10, 14, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Package name
                  Text(
                    pkg.name,
                    style: GoogleFonts.hankenGrotesk(
                      fontWeight: FontWeight.w900,
                      fontSize: 15,
                      color: GedeTrekColors.textPrimary,
                    ),
                  ),
                  if (desc != null && desc.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      desc,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w500,
                        color: GedeTrekColors.textSecondary,
                        height: 1.4,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                  const SizedBox(height: 10),

                  // Duration + Participants chips (Strict Theme Colors)
                  Row(
                    children: [
                      _metaChip(
                        PhosphorIcons.users(PhosphorIconsStyle.fill),
                        '${pkg.minParticipants}–${pkg.maxParticipants} org',
                        GedeTrekColors.surfaceContainerLow,
                        GedeTrekColors.textPrimary,
                      ),
                      if (pkg.hasDiscount) ...[
                        const SizedBox(width: 6),
                        _metaChip(
                          PhosphorIcons.percent(PhosphorIconsStyle.fill),
                          '-${pkg.discountPercentage.toInt()}%',
                          GedeTrekColors.errorContainer,
                          GedeTrekColors.error,
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),

            // === INCLUDES (if any) ===
            if (includes.isNotEmpty) ...[
              Padding(
                padding: const EdgeInsets.fromLTRB(14, 10, 14, 0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'TERMASUK',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 9.5,
                        fontWeight: FontWeight.w900,
                        color: GedeTrekColors.textSecondary,
                        letterSpacing: 0.8,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      children: includes
                          .take(6)
                          .map(
                            (inc) => Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  PhosphorIcons.checkCircle(
                                    PhosphorIconsStyle.fill,
                                  ),
                                  size: 12,
                                  color: GedeTrekColors.primary,
                                ),
                                const SizedBox(width: 3),
                                Flexible(
                                  child: Text(
                                    inc.toString(),
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 10.5,
                                      fontWeight: FontWeight.w600,
                                      color: GedeTrekColors.textPrimary,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                              ],
                            ),
                          )
                          .toList(),
                    ),
                  ],
                ),
              ),
            ],

            // === EXCLUDES (if any, max 3) ===
            if (excludes.isNotEmpty) ...[
              Padding(
                padding: const EdgeInsets.fromLTRB(14, 6, 14, 0),
                child: Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  children: excludes
                      .take(3)
                      .map(
                        (exc) => Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              PhosphorIcons.xCircle(PhosphorIconsStyle.fill),
                              size: 12,
                              color: GedeTrekColors.error.withValues(
                                alpha: 0.6,
                              ),
                            ),
                            const SizedBox(width: 3),
                            Flexible(
                              child: Text(
                                exc.toString(),
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w500,
                                  color: GedeTrekColors.textSecondary,
                                  decoration: TextDecoration.lineThrough,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      )
                      .toList(),
                ),
              ),
            ],

            // === BOTTOM: Price area ===
            Container(
              margin: const EdgeInsets.fromLTRB(14, 12, 14, 14),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              decoration: BoxDecoration(
                color: isSelected
                    ? GedeTrekColors.primary.withValues(alpha: 0.08)
                    : const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: isSelected
                      ? GedeTrekColors.primary.withValues(alpha: 0.2)
                      : Colors.grey.shade200,
                ),
              ),
              child: Row(
                children: [
                  if (pkg.hasDiscount) ...[
                    Text(
                      CurrencyFormatter.format(pkg.originalPrice),
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: GedeTrekColors.outline,
                        decoration: TextDecoration.lineThrough,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(width: 6),
                  ],
                  Text(
                    CurrencyFormatter.format(
                      pkg.hasDiscount ? pkg.finalPrice : pkg.price,
                    ),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 16,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                  Text(
                    ' / orang',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      color: GedeTrekColors.textSecondary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const Spacer(),
                  if (isSelected)
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: GedeTrekColors.primary,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        'Dipilih ✓',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showBasecampPickerSheet(TrailModel t) {
    final basecamps = t.basecamps ?? [];
    if (basecamps.isEmpty) return;

    final selectedPkg = _selectedPackageId != null
        ? t.packages?.firstWhere(
            (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
            orElse: () => null,
          )
        : null;
    final selectedPkgType = selectedPkg?['type']?.toString();
    final selectedPkgName = selectedPkg != null
        ? PackageModel.fromJson(selectedPkg as Map<String, dynamic>).name
        : null;
    final api = Provider.of<ApiService>(context, listen: false);

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return _BasecampPickerSheetContent(
          trailName: t.name,
          trailId: t.id,
          basecamps: basecamps,
          selectedPackageType: selectedPkgType,
          selectedPackageId: _selectedPackageId,
          selectedPackageName: selectedPkgName,
          api: api,
        );
      },
    );
  }

  Widget _buildBottomBar(TrailModel t) {
    final selectedPackage = _selectedPackageId != null
        ? t.packages?.firstWhere(
            (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
            orElse: () => null,
          )
        : null;
    final pkg = selectedPackage != null
        ? PackageModel.fromJson(selectedPackage as Map<String, dynamic>)
        : null;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: Colors.grey.shade200)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 12,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        child: Row(
          children: [
            Expanded(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    pkg != null ? 'PAKET DIPILIH ✓' : 'PETUNJUK BOOKING',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10,
                      color: pkg != null
                          ? GedeTrekColors.secondary
                          : GedeTrekColors.textSecondary,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 0.5,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    pkg != null
                        ? '${pkg.name} (${CurrencyFormatter.format(pkg.finalPrice)})'
                        : 'Pilih salah satu paket di atas',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 13,
                      color: GedeTrekColors.primary,
                      fontWeight: FontWeight.w900,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 12),
            ElevatedButton(
              onPressed: _selectedPackageId != null
                  ? () => _showBasecampPickerSheet(t)
                  : null,
              style: ElevatedButton.styleFrom(
                backgroundColor: GedeTrekColors.primary,
                disabledBackgroundColor: Colors.grey.shade200,
                disabledForegroundColor: Colors.grey.shade500,
                padding: const EdgeInsets.symmetric(
                  horizontal: 22,
                  vertical: 13,
                ),
                shape: const StadiumBorder(),
                elevation: 0,
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    _selectedPackageId != null
                        ? 'Pilih Basecamp'
                        : 'Pilih Paket',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w900,
                      color: _selectedPackageId != null
                          ? Colors.white
                          : Colors.grey.shade500,
                    ),
                  ),
                  if (_selectedPackageId != null) ...[
                    const SizedBox(width: 6),
                    Icon(
                      PhosphorIcons.arrowRight(PhosphorIconsStyle.bold),
                      size: 14,
                      color: Colors.white,
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BasecampPickerSheetContent extends StatefulWidget {
  final String trailName;
  final int? trailId;
  final List<dynamic> basecamps;
  final String? selectedPackageType;
  final int? selectedPackageId;
  final String? selectedPackageName;
  final ApiService api;

  const _BasecampPickerSheetContent({
    required this.trailName,
    this.trailId,
    required this.basecamps,
    this.selectedPackageType,
    this.selectedPackageId,
    this.selectedPackageName,
    required this.api,
  });

  @override
  State<_BasecampPickerSheetContent> createState() =>
      _BasecampPickerSheetContentState();
}

class _BasecampPickerSheetContentState
    extends State<_BasecampPickerSheetContent> {
  bool _isLoading = true;
  List<Map<String, dynamic>> _matchingBasecamps = [];

  @override
  void initState() {
    super.initState();
    _loadMatchingBasecamps();
  }

  Future<void> _loadMatchingBasecamps() async {
    final results = <Map<String, dynamic>>[];

    final futures = <Future<Map<String, dynamic>?>>[];
    for (final bc in widget.basecamps) {
      final slug = bc['slug']?.toString() ?? '';
      if (slug.isNotEmpty) {
        futures.add(widget.api.fetchBasecampDetail(slug));
      }
    }

    final details = await Future.wait(futures);

    for (int i = 0; i < widget.basecamps.length && i < details.length; i++) {
      if (!mounted) return;
      final bc = widget.basecamps[i];
      final detail = details[i];
      if (detail == null) continue;

      final pkgs = detail['packages'] as List? ?? [];
      final hasPackage = pkgs.any((p) {
        if (p is! Map<String, dynamic>) return false;
        if (widget.selectedPackageType != null) {
          final pType = p['type']?.toString();
          if (pType == widget.selectedPackageType) return true;
        }
        if (widget.selectedPackageId != null) {
          if (SafeParser.parseInt(p['id']) == widget.selectedPackageId)
            return true;
        }
        return false;
      });

      if (hasPackage) {
        results.add(Map.from(bc));
      }
    }

    if (!mounted) return;
    setState(() {
      _matchingBasecamps = results;
      _isLoading = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(context).size.height * 0.7,
      ),
      padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Center(
            child: Container(
              width: 36,
              height: 4,
              decoration: BoxDecoration(
                color: GedeTrekColors.outlineVariant,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (widget.selectedPackageName != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Text(
                widget.selectedPackageName!,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.textPrimary,
                ),
              ),
            ),
          Text(
            'Pilih Basecamp Kedatangan',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 16,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            _isLoading
                ? 'Memeriksa ketersediaan paket di setiap basecamp...'
                : 'Basecamp mitra Jalur ${widget.trailName} dengan paket ini',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11.5,
              color: GedeTrekColors.textSecondary,
              fontWeight: FontWeight.w500,
            ),
          ),
          const SizedBox(height: 16),
          if (_isLoading)
            const Expanded(
              child: Center(
                child: CircularProgressIndicator(color: GedeTrekColors.primary),
              ),
            )
          else if (_matchingBasecamps.isEmpty)
            Expanded(
              child: Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      Icons.search_off_rounded,
                      size: 48,
                      color: GedeTrekColors.outlineVariant,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      'Tidak ada basecamp yang menawarkan paket ini',
                      textAlign: TextAlign.center,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 13,
                        color: GedeTrekColors.textSecondary,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
            )
          else
            Flexible(
              child: ListView.builder(
                shrinkWrap: true,
                itemCount: _matchingBasecamps.length,
                itemBuilder: (ctx, index) {
                  final bc = _matchingBasecamps[index];
                  final name = bc['name'] ?? 'Basecamp';
                  final cover = bc['cover_image'] as String?;
                  final rating = bc['rating_average'];
                  final bcId = SafeParser.parseInt(bc['id']);

                  return Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: GestureDetector(
                      onTap: () {
                        final api3 = Provider.of<ApiService>(
                          context,
                          listen: false,
                        );
                        if (!api3.isLoggedIn) {
                          Navigator.of(context).push(
                            MaterialPageRoute(
                              builder: (_) => const LoginScreen(),
                            ),
                          );
                          return;
                        }
                        final nav = Navigator.of(context);
                        Navigator.pop(ctx);
                        nav.push(
                          MaterialPageRoute(
                            builder: (_) => FormPendaftaranScreen(
                              initialTrailId: widget.trailId,
                              initialPackageId: widget.selectedPackageId,
                              initialBasecampId: bcId,
                            ),
                          ),
                        );
                      },
                      child: Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: GedeTrekColors.outlineVariant.withValues(
                              alpha: 0.3,
                            ),
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.03),
                              blurRadius: 8,
                              offset: const Offset(0, 2),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            ClipRRect(
                              borderRadius: BorderRadius.circular(8),
                              child: SizedBox(
                                width: 56,
                                height: 56,
                                child: BasecampCoverImage(coverUrl: cover),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    name,
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w800,
                                      color: GedeTrekColors.textPrimary,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Row(
                                    children: [
                                      Icon(
                                        PhosphorIcons.star(
                                          PhosphorIconsStyle.fill,
                                        ),
                                        size: 10,
                                        color: GedeTrekColors.warning,
                                      ),
                                      const SizedBox(width: 4),
                                      Text(
                                        rating != null
                                            ? rating.toString()
                                            : '4.8',
                                        style: GoogleFonts.hankenGrotesk(
                                          fontSize: 11,
                                          fontWeight: FontWeight.bold,
                                          color: GedeTrekColors.textSecondary,
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                            Icon(
                              Icons.chevron_right,
                              size: 20,
                              color: GedeTrekColors.outline,
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
        ],
      ),
    );
  }
}

class _SliverAppBarDelegate extends SliverPersistentHeaderDelegate {
  _SliverAppBarDelegate(this._tabBar);

  final TabBar _tabBar;

  @override
  double get minExtent => _tabBar.preferredSize.height;
  @override
  double get maxExtent => _tabBar.preferredSize.height;

  @override
  Widget build(
    BuildContext context,
    double shrinkOffset,
    bool overlapsContent,
  ) {
    return Container(color: Colors.white, child: _tabBar);
  }

  @override
  bool shouldRebuild(_SliverAppBarDelegate oldDelegate) {
    return false;
  }
}
