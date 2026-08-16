import 'dart:async';
import 'dart:math' as math;
import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../core/widgets/app_background.dart';
import '../core/widgets/app_shimmer.dart';
import '../services/api_service.dart';
import 'booking_detail_screen.dart';
import 'trail_detail_screen.dart';

import 'notification_screen.dart';
import 'basecamp_list_screen.dart';
import '../core/widgets/app_avatar_widget.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart' hide Provider, Consumer;
import 'package:custom_refresh_indicator/custom_refresh_indicator.dart';
import '../features/trails/screens/trail_map_screen.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/performance_helpers.dart';
import '../core/widgets/basecamp_cover_image.dart';
import 'basecamp_detail_screen.dart';
import 'privacy_policy_screen.dart';
import '../widgets/quick_booking_sheet.dart';
import 'package:url_launcher/url_launcher.dart';

import '../features/hiking_guide/screens/guide_dashboard_screen.dart';
import '../widgets/activity_ticker.dart';
import '../core/models/article_model.dart';
import 'article_detail_screen.dart';
import 'app_webview_screen.dart';

class HikerDashboardScreen extends StatefulWidget {
  const HikerDashboardScreen({super.key});

  @override
  State<HikerDashboardScreen> createState() => _HikerDashboardScreenState();
}

class _HikerDashboardScreenState extends State<HikerDashboardScreen>
    with SingleTickerProviderStateMixin {
  String _filterStatus = 'active';
  Map<String, dynamic>? _weatherData;
  Map<String, dynamic>? _tickerData;
  final ScrollController _scrollController = ScrollController();
  final GlobalKey _trailsKey = GlobalKey();
  bool _isRefreshing = false;
  bool _weatherFailed = false;
  final Map<String, Map<String, dynamic>> _quotaCache = {};
  late AnimationController _weatherAnimCtrl;
  late Animation<double> _breathingAnim;
  static bool _popupShownThisSession = false;

  @override
  void initState() {
    super.initState();
    _weatherAnimCtrl = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 3),
    )..repeat(reverse: true);

    _breathingAnim = Tween<double>(begin: 1.0, end: 1.15).animate(
      CurvedAnimation(parent: _weatherAnimCtrl, curve: Curves.easeInOut),
    );

    WidgetsBinding.instance.addPostFrameCallback((_) {
      final api = Provider.of<ApiService>(context, listen: false);
      _fetchAll(api);
    });
  }

  Future<void> _fetchAll(ApiService api) async {
    await Future.wait([
      api.fetchBookings(),
      api.fetchTrails(),
      api.fetchBasecamps(),
      api.fetchPlatformSettings(),
      api.fetchCashback(),
      api.fetchFeaturedPackages(),
      api.fetchArticles(),
    ]);
    await Future.wait([_loadWeather(api), _loadTicker(api)]);
    _loadBasecampQuotas(api);
    _maybeShowPopup(api);
  }

  void _maybeShowPopup(ApiService api) {
    if (_popupShownThisSession || !mounted) return;
    final image = api.popupImage;
    if (!api.popupActive || image == null || image.isEmpty) return;
    _popupShownThisSession = true;

    // Precache popup image for 0ms instant display without lag
    precacheImage(CachedNetworkImageProvider(image), context).then((_) {
      if (!mounted) return;
      _showAnnouncementPopup(image);
    }).catchError((_) {
      if (!mounted) return;
      _showAnnouncementPopup(image);
    });
  }

  Future<void> _showAnnouncementPopup(String imageUrl) async {
    await showDialog<void>(
      context: context,
      barrierDismissible: true,
      barrierColor: Colors.black.withValues(alpha: 0.6),
      builder: (dialogContext) => Dialog(
        backgroundColor: Colors.transparent,
        elevation: 0,
        insetPadding: const EdgeInsets.symmetric(horizontal: 24),
        child: Stack(
          clipBehavior: Clip.none,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: CachedNetworkImage(
                imageUrl: imageUrl,
                fit: BoxFit.contain,
                placeholder: (context, url) => Container(
                  width: 260,
                  height: 260,
                  color: Colors.white,
                  child: const Center(
                    child: SizedBox(
                      width: 30,
                      height: 30,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.5,
                        color: GedeTrekColors.primary,
                      ),
                    ),
                  ),
                ),
                errorWidget: (_, __, ___) => const SizedBox.shrink(),
              ),
            ),
            Positioned(
              top: -12,
              right: -12,
              child: GestureDetector(
                onTap: () => Navigator.of(dialogContext).pop(),
                child: Container(
                  padding: const EdgeInsets.all(8),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    shape: BoxShape.circle,
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black26,
                        blurRadius: 10,
                      ),
                    ],
                  ),
                  child: const Icon(Icons.close, size: 18, color: Colors.black87),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _loadBasecampQuotas(ApiService api) async {
    final basecamps = api.basecamps.take(6).toList();
    if (basecamps.isEmpty) return;
    final futures = basecamps.map((bc) async {
      final slug = bc['slug']?.toString() ?? '';
      if (slug.isEmpty) return;
      final quota = await api.fetchBasecampQuota(slug, days: 1);
      if (quota != null && quota.isNotEmpty) {
        _quotaCache[slug] = quota.first;
      }
    });
    await Future.wait(futures);
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    _weatherAnimCtrl.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _loadWeather(ApiService api) async {
    try {
      _weatherFailed = false;
      final data = await api.fetchWeather();
      if (mounted) setState(() => _weatherData = data);
    } catch (_) {
      if (mounted) setState(() => _weatherFailed = true);
    }
  }

  Future<void> _loadTicker(ApiService api) async {
    final data = await api.fetchActivityTicker();
    if (mounted) setState(() => _tickerData = data);
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);

    return AppBackground(
      type: BackgroundType.mountain,
      showPattern: false,
      opacity: 0,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        extendBodyBehindAppBar: true,
        appBar: AppBar(
          backgroundColor: Colors.transparent,
          elevation: 0,
          scrolledUnderElevation: 0,
          title: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                'Gede Booking',
                style: GoogleFonts.hankenGrotesk(
                  color: Colors.white,
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(width: 8),
              Container(
                width: 7,
                height: 7,
                decoration: BoxDecoration(
                  color: api.isOffline
                      ? const Color(0xFFEF4444)
                      : GedeTrekColors.success,
                  shape: BoxShape.circle,
                  boxShadow: [
                    BoxShadow(
                      color:
                          (api.isOffline
                                  ? const Color(0xFFEF4444)
                                  : GedeTrekColors.success)
                              .withValues(alpha: 0.4),
                      blurRadius: 4,
                      spreadRadius: 1,
                    ),
                  ],
                ),
              ),
            ],
          ),
          centerTitle: false,
          actions: [
            // Notification Bell Icon with unread badge
            Consumer<ApiService>(
              builder: (context, api, _) {
                return Stack(
                  alignment: Alignment.center,
                  children: [
                    IconButton(
                      icon: const Icon(
                        Icons.notifications_none_rounded,
                        color: GedeTrekColors.primary,
                        size: 24,
                      ),
                      onPressed: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) => const NotificationScreen(),
                          ),
                        );
                      },
                    ),
                    if (api.unreadNotificationCount > 0)
                      Positioned(
                        right: 8,
                        top: 8,
                        child: Container(
                          padding: const EdgeInsets.all(2),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEF4444),
                            shape: BoxShape.circle,
                            border: Border.all(color: Colors.white, width: 1.5),
                          ),
                          constraints: const BoxConstraints(
                            minWidth: 14,
                            minHeight: 14,
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            '${api.unreadNotificationCount}',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ),
                  ],
                );
              },
            ),
            const SizedBox(width: 12),
          ],
        ),
        body: Consumer<ApiService>(
          builder: (context, api, _) {
            return CustomRefreshIndicator(
              offsetToArmed: 80,
              onRefresh: () async {
                setState(() => _isRefreshing = true);
                await Future.wait<dynamic>([
                  api.fetchBookings(force: true),
                  api.fetchTrails(force: true),
                  api.fetchBasecamps(force: true),
                ]);
                await Future.wait<dynamic>([
                  api.fetchPlatformSettings(),
                  api.fetchCashback(),
                  _loadWeather(api),
                  _loadTicker(api),
                ]);
                await _loadBasecampQuotas(api);
                if (mounted) setState(() => _isRefreshing = false);
              },
              builder:
                  (
                    BuildContext context,
                    Widget child,
                    IndicatorController controller,
                  ) {
                    return Stack(
                      children: [
                        child,
                        if (!controller.isIdle)
                          Positioned(
                            top: kToolbarHeight + (40 * controller.value) - 20,
                            left: 0,
                            right: 0,
                            child: AnimatedBuilder(
                              animation: controller,
                              builder: (context, _) {
                                final fillAmount = controller.value.clamp(
                                  0.0,
                                  1.0,
                                );
                                final opacity = (controller.value * 2).clamp(
                                  0.0,
                                  1.0,
                                );
                                return Opacity(
                                  opacity: opacity,
                                  child: Center(
                                    child: Container(
                                      height: 46,
                                      width: 46,
                                      decoration: BoxDecoration(
                                        color: Colors.white,
                                        shape: BoxShape.circle,
                                        boxShadow: [
                                          BoxShadow(
                                            color: Colors.black.withValues(
                                              alpha: 0.1,
                                            ),
                                            blurRadius: 8,
                                            offset: const Offset(0, 2),
                                          ),
                                        ],
                                      ),
                                      child: Stack(
                                        alignment: Alignment.center,
                                        children: [
                                          if (controller.isLoading)
                                            const AppLoadingWidget(
                                              size: 38,
                                              strokeWidth: 2,
                                            )
                                          else ...[
                                            // Base App Icon (low opacity)
                                            Opacity(
                                              opacity: 0.25,
                                              child: ClipRRect(
                                                borderRadius:
                                                    BorderRadius.circular(100),
                                                child: Image.asset(
                                                  'assets/app_icon.png',
                                                  width: 26,
                                                  height: 26,
                                                  fit: BoxFit.cover,
                                                ),
                                              ),
                                            ),
                                            // Fill App Icon masked by pull amount
                                            ClipRect(
                                              child: Align(
                                                alignment:
                                                    Alignment.bottomCenter,
                                                heightFactor: fillAmount,
                                                child: ClipRRect(
                                                  borderRadius:
                                                      BorderRadius.circular(
                                                        100,
                                                      ),
                                                  child: Image.asset(
                                                    'assets/app_icon.png',
                                                    width: 26,
                                                    height: 26,
                                                    fit: BoxFit.cover,
                                                  ),
                                                ),
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                        if (_tickerData != null)
                          Positioned(
                            bottom: 0,
                            left: 0,
                            right: 0,
                            child: ActivityTicker(data: _tickerData),
                          ),
                      ],
                    );
                  },
              child: SingleChildScrollView(
                controller: _scrollController,
                physics: const AlwaysScrollableScrollPhysics(),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Hero area: background + content di atasnya
                    Container(
                      width: double.infinity,
                      clipBehavior: Clip.antiAlias,
                      decoration: const BoxDecoration(
                        image: DecorationImage(
                          image: AssetImage('assets/backgrounds/gede_bg.png'),
                          fit: BoxFit.cover,
                        ),
                      ),
                      child: Container(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topCenter,
                            end: Alignment.bottomCenter,
                            colors: [
                              Colors.black.withValues(alpha: 0.3),
                              Colors.black.withValues(alpha: 0.4),
                              Colors.black.withValues(alpha: 0.65),
                              Colors.black.withValues(alpha: 0.85),
                            ],
                            stops: const [0.0, 0.3, 0.7, 1.0],
                          ),
                        ),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            SizedBox(
                              height: MediaQuery.of(context).padding.top + 8,
                            ),

                            // Welcome & Weather Row
                            Padding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 20,
                              ),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.center,
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            AppAvatarWidget(
                                              path: api.userAvatarAsset,
                                              size: 52,
                                              borderWidth: 2,
                                              borderColor: Colors.white,
                                            ),
                                            const SizedBox(width: 12),
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                        'Halo, ${api.userName}! 🧗',
                                                        style: GoogleFonts.hankenGrotesk(
                                                          fontSize: 18,
                                                          fontWeight:
                                                              FontWeight.w900,
                                                          color: Colors.white,
                                                          height: 1.1,
                                                          shadows: [
                                                            Shadow(
                                                              color: Colors
                                                                  .black
                                                                  .withValues(
                                                                    alpha: 0.4,
                                                                  ),
                                                              offset:
                                                                  const Offset(
                                                                    0,
                                                                    1,
                                                                  ),
                                                              blurRadius: 6,
                                                            ),
                                                          ],
                                                        ),
                                                        maxLines: 1,
                                                        overflow: TextOverflow
                                                            .ellipsis,
                                                      )
                                                      .animate()
                                                      .fadeIn(duration: 600.ms)
                                                      .slideX(
                                                        begin: -0.1,
                                                        end: 0,
                                                      ),
                                                  const SizedBox(height: 2),
                                                  Text(
                                                    'Siap ke puncak hari ini?',
                                                    style:
                                                        GoogleFonts.hankenGrotesk(
                                                          fontSize: 12,
                                                          color: Colors.white
                                                              .withValues(
                                                                alpha: 0.85,
                                                              ),
                                                          fontWeight:
                                                              FontWeight.w500,
                                                        ),
                                                  ).animate().fadeIn(
                                                    delay: 200.ms,
                                                    duration: 600.ms,
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  _buildWeatherCard(),
                                ],
                              ),
                            ),

                            const SizedBox(height: 20),

                            // Level Card floating in hero (Smaller & Glassy)
                            Padding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 20,
                              ),
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: BackdropFilter(
                                  filter: ImageFilter.blur(
                                    sigmaX: 12,
                                    sigmaY: 12,
                                  ),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 14,
                                      vertical: 10,
                                    ),
                                    decoration: BoxDecoration(
                                      color: Colors.white.withValues(
                                        alpha: 0.06,
                                      ),
                                      border: Border.all(
                                        color: Colors.white.withValues(
                                          alpha: 0.12,
                                        ),
                                        width: 1,
                                      ),
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: Row(
                                      children: [
                                        const Icon(
                                          Icons.terrain_rounded,
                                          color: Colors.white70,
                                          size: 16,
                                        ),
                                        const SizedBox(width: 10),
                                        Expanded(
                                          child: Text.rich(
                                            TextSpan(
                                              children: [
                                                TextSpan(
                                                  text: 'LEVEL: ',
                                                  style:
                                                      GoogleFonts.hankenGrotesk(
                                                        fontSize: 10,
                                                        fontWeight:
                                                            FontWeight.w700,
                                                        color: Colors.white60,
                                                        letterSpacing: 0.5,
                                                      ),
                                                ),
                                                TextSpan(
                                                  text: 'Menengah',
                                                  style:
                                                      GoogleFonts.hankenGrotesk(
                                                        fontSize: 12,
                                                        color: Colors.white,
                                                        fontWeight:
                                                            FontWeight.w900,
                                                      ),
                                                ),
                                              ],
                                            ),
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                        if (api.cashbackActive) ...[
                                          const SizedBox(width: 12),
                                          Container(
                                            width: 1,
                                            height: 16,
                                            color: Colors.white12,
                                          ),
                                          const SizedBox(width: 12),
                                          Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              const Icon(
                                                Icons
                                                    .account_balance_wallet_rounded,
                                                color: Color(0xFF34D399),
                                                size: 14,
                                              ),
                                              const SizedBox(width: 5),
                                              Text(
                                                CurrencyFormatter.format(
                                                  api.cashbackBalance,
                                                ),
                                                style:
                                                    GoogleFonts.hankenGrotesk(
                                                      fontSize: 11,
                                                      fontWeight:
                                                          FontWeight.w900,
                                                      color: Colors.white,
                                                    ),
                                              ),
                                            ],
                                          ),
                                        ],
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                            ),

                            const SizedBox(height: 24), // Tighter bottom space
                          ],
                        ),
                      ),
                    ),

                    // Konten putih: semua section dengan card terpisah
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Quick Action Menu
                          _buildQuickActionsRow(),

                          const SizedBox(height: 6),

                          // Mountain Status Banner
                          _buildMountainStatusBanner(api),

                          const SizedBox(height: 16),

                          // Riwayat Pemesanan
                          _buildRiwayatSection(context, api),

                          const SizedBox(height: 16),

                          // Mitra Basecamp
                          _buildBasecampsSection(context, api),

                          const SizedBox(height: 16),

                          // Berita & Info Terkini (4 Berita Terbaru)
                          _buildBeritaTerkiniSection(context, api),

                          const SizedBox(height: 16),

                          // Jalur Pendakian Populer
                          _buildPopularTrailsSection(context, api),

                          const SizedBox(height: 16),

                          // Disclaimer - Tanpa kontainer, teks lebih besar, warna abu-abu netral
                          Padding(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 8,
                            ),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text.rich(
                                  TextSpan(
                                    children: [
                                      const WidgetSpan(
                                        alignment: PlaceholderAlignment.middle,
                                        child: Icon(
                                          Icons.info_outline_rounded,
                                          size: 14,
                                          color: Color(0xFF6B7280),
                                        ),
                                      ),
                                      const WidgetSpan(
                                        child: SizedBox(width: 6),
                                      ),
                                      TextSpan(
                                        text:
                                            'GEDE BOOKING BUKAN APLIKASI RESMI PEMERINTAH',
                                        style: GoogleFonts.hankenGrotesk(
                                          fontSize: 10.5,
                                          fontWeight: FontWeight.w900,
                                          color: const Color(0xFF6B7280),
                                          letterSpacing: 0.1,
                                        ),
                                      ),
                                    ],
                                  ),
                                  textAlign: TextAlign.center,
                                ),
                                const SizedBox(height: 4),
                                Padding(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 8,
                                  ),
                                  child: Text(
                                    'Platform booking basecamp independen yang menawarkan jasa membantu pendaftaran, penyewaan alat, dan memberikan tempat istirahat pendaki.',
                                    textAlign: TextAlign.center,
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 11.0,
                                      fontWeight: FontWeight.w500,
                                      color: const Color(0xFF6B7280),
                                      height: 1.4,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),

                          const SizedBox(height: 60),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ),
    );
  }

  Widget _buildWeatherCard() {
    if (_weatherFailed || _weatherData == null) {
      return Container(
        width: 140,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            GestureDetector(
              onTap: () {
                final api = Provider.of<ApiService>(context, listen: false);
                _loadWeather(api);
              },
              child: Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  Icon(
                    Icons.refresh_rounded,
                    size: 14,
                    color: Colors.white.withValues(alpha: 0.8),
                  ),
                  const SizedBox(width: 4),
                  Text(
                    'Muat Ulang',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: Colors.white.withValues(alpha: 0.8),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    final current = _weatherData!['current'] as Map<String, dynamic>?;
    final temp = current?['temp'] ?? '18';
    final humidity = current?['humidity'] ?? '88';
    final wind = current?['wind'] ?? '9';
    final condition = current?['condition'] ?? 'Cerah Berawan';

    const textShadows = [
      Shadow(color: Colors.black45, offset: Offset(0, 1), blurRadius: 3),
    ];

    IconData weatherIcon = Icons.wb_sunny_rounded;
    Color iconColor = Colors.amberAccent;

    final condLower = condition.toLowerCase();
    if (condLower.contains('hujan')) {
      weatherIcon = Icons.umbrella_rounded;
      iconColor = const Color(0xFF38BDF8);
    } else if (condLower.contains('awan') ||
        condLower.contains('berawan') ||
        condLower.contains('mendung')) {
      weatherIcon = Icons.cloud_rounded;
      iconColor = Colors.white.withValues(alpha: 0.95);
    } else if (condLower.contains('petir') || condLower.contains('badai')) {
      weatherIcon = Icons.thunderstorm_rounded;
      iconColor = const Color(0xFFC084FC);
    }

    return Container(
      width: 140,
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.white.withValues(alpha: 0.25)),
      ),
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 10, sigmaY: 10),
        child: Container(
          padding: const EdgeInsets.all(12),
          color: Colors.white.withValues(alpha: 0.1),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                condition,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11.5,
                  color: Colors.white.withValues(alpha: 0.9),
                  fontWeight: FontWeight.w700,
                  shadows: textShadows,
                ),
              ),
              const SizedBox(height: 2),
              Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  Text(
                    '$temp°c',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 30,
                      fontWeight: FontWeight.w900,
                      color: Colors.white,
                      shadows: textShadows,
                    ),
                  ),
                  const SizedBox(width: 6),
                  ScaleTransition(
                    scale: _breathingAnim,
                    child: Icon(
                      weatherIcon,
                      color: iconColor,
                      size: 28,
                      shadows: const [
                        Shadow(
                          color: Colors.black38,
                          blurRadius: 4,
                          offset: Offset(0, 1),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              // Stats Row: Kelembapan, Angin, Peluang Hujan
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                physics: const NeverScrollableScrollPhysics(),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    _weatherStatItem(Icons.opacity, '$humidity%', textShadows),
                    const SizedBox(width: 8),
                    _weatherStatItem(Icons.air, '$wind km/h', textShadows),
                    const SizedBox(width: 8),
                    _weatherStatItem(Icons.beach_access, '20%', textShadows),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              // Status Pendakian Aman
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: GedeTrekColors.success,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const _PulsingDot(color: Colors.white, size: 6.0),
                    const SizedBox(width: 6),
                    Text(
                      'Jalur Aman',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10,
                        fontWeight: FontWeight.w900,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _weatherStatItem(IconData icon, String value, List<Shadow> shadows) {
    return Column(
      children: [
        Icon(icon, size: 13, color: Colors.white70, shadows: shadows),
        const SizedBox(height: 2),
        Text(
          value,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.w900,
            color: Colors.white,
            shadows: shadows,
          ),
        ),
      ],
    );
  }

  Widget _buildQuickActionsRow() {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _quickActionItem(
            svgPath: 'assets/icons/custom_menu/ic_booking.svg',
            label: 'Booking',
            onTap: () {
              QuickBookingSheet.show(context);
            },
          ),
          const SizedBox(width: 8),
          _quickActionItem(
            svgPath: 'assets/icons/custom_menu/ic_map.svg',
            label: 'Peta Jalur',
            onTap: () {
              final api2 = Provider.of<ApiService>(context, listen: false);
              final t = api2.trails;
              final slug = t.isNotEmpty
                  ? (t.first['slug']?.toString() ?? 'jalur-cibodas')
                  : 'jalur-cibodas';
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) =>
                      ProviderScope(child: TrailMapScreen(trailSlug: slug)),
                ),
              );
            },
          ),
          const SizedBox(width: 8),
          _quickActionItem(
            svgPath: 'assets/icons/custom_menu/ic_basecamp.svg',
            label: 'Basecamp',
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const BasecampListScreen()),
              );
            },
          ),
          const SizedBox(width: 8),
          _quickActionItem(
            svgPath: 'assets/icons/custom_menu/ic_guide.svg',
            label: 'Panduan',
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const GuideDashboardScreen()),
              );
            },
          ),
          const SizedBox(width: 8),
          _quickActionItem(
            svgPath: 'assets/icons/custom_menu/ic_privacy.svg',
            label: 'Privasi',
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const PrivacyPolicyScreen()),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _quickActionItem({
    required String svgPath,
    required String label,
    required VoidCallback onTap,
  }) {
    return _AnimatedQuickAction(svgPath: svgPath, label: label, onTap: onTap);
  }

  Widget _buildMountainStatusBanner(ApiService api) {
    final isOpen = api.isMountainOpen;

    return AnimatedContainer(
      duration: const Duration(milliseconds: 500),
      curve: Curves.easeInOut,
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 8),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: isOpen
              ? [const Color(0xFF012D1D), const Color(0xFF059669)]
              : [const Color(0xFF881337), const Color(0xFFBE123C)],
        ),
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: (isOpen ? const Color(0xFF059669) : const Color(0xFFBE123C))
                .withValues(alpha: 0.3),
            blurRadius: 14,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: Stack(
          children: [
            // App logo watermark background
            Positioned(
              right: -15,
              bottom: -15,
              child: Opacity(
                opacity: 0.12,
                child: SvgPicture.asset(
                  'assets/gede/mountain.svg',
                  width: 110,
                  height: 110,
                  colorFilter: const ColorFilter.mode(
                    Colors.white,
                    BlendMode.srcIn,
                  ),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              child: Row(
                children: [
                  // Icon
                  Container(
                    width: 40,
                    height: 40,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.18),
                      shape: BoxShape.circle,
                    ),
                    child: SvgPicture.asset(
                      'assets/gede/mountain.svg',
                      width: 20,
                      height: 20,
                      colorFilter: const ColorFilter.mode(
                        Colors.white,
                        BlendMode.srcIn,
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  // Status Text
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            _buildStatusPulseDot(isOpen),
                            const SizedBox(width: 6),
                            Text(
                              isOpen
                                  ? 'Jalur Pendakian Buka'
                                  : 'Jalur Pendakian Tutup',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 13,
                                fontWeight: FontWeight.w900,
                                color: Colors.white,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 2),
                        Text(
                          isOpen
                              ? 'Semua jalur tersedia untuk didaki'
                              : 'Ditutup sementara — info lebih lanjut di CS',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w500,
                            color: Colors.white.withValues(alpha: 0.85),
                          ),
                        ),
                      ],
                    ),
                  ),
                  // BUKA / TUTUP badge
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: isOpen
                          ? Colors.white.withValues(alpha: 0.2)
                          : Colors.black.withValues(alpha: 0.25),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.3),
                      ),
                    ),
                    child: Text(
                      isOpen ? 'BUKA' : 'TUTUP',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w900,
                        color: Colors.white,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ),
                  if (!isOpen && api.csWaNumber != null) ...[
                    const SizedBox(width: 8),
                    InkWell(
                      onTap: () async {
                        final wa = api.csWaNumber!;
                        final url = Uri.parse(
                          'https://wa.me/$wa?text=${Uri.encodeComponent("Halo CS Gede Booking, saya ingin menanyakan status penutupan jalur.")}',
                        );
                        try {
                          await launchUrl(
                            url,
                            mode: LaunchMode.externalApplication,
                          );
                        } catch (_) {}
                      },
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          'CS',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10,
                            fontWeight: FontWeight.w900,
                            color: const Color(0xFF881337),
                          ),
                        ),
                      ),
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

  Widget _buildStatusPulseDot(bool isOpen) {
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.6, end: 1.0),
      duration: const Duration(milliseconds: 900),
      curve: Curves.easeInOut,
      builder: (_, value, __) => Container(
        width: 10,
        height: 10,
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: value),
          shape: BoxShape.circle,
          boxShadow: [
            BoxShadow(
              color: Colors.white.withValues(alpha: value * 0.6),
              blurRadius: 6,
              spreadRadius: 2,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildPopularTrailsSection(BuildContext context, ApiService api) {
    final trailsToShow = api.trails.take(2).toList();
    return Column(
      key: _trailsKey,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Jalur Pendakian Populer',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 14,
            fontWeight: FontWeight.w800,
            color: GedeTrekColors.textPrimary,
          ),
        ),
        const SizedBox(height: 8),
        Row(
          children: [
            for (int i = 0; i < trailsToShow.length; i++) ...[
              if (i > 0) const SizedBox(width: 10),
              Expanded(child: _buildPopularTrailCard(context, trailsToShow[i])),
            ],
          ],
        ),
      ],
    );
  }

  Widget _buildPopularTrailCard(
    BuildContext context,
    Map<String, dynamic> trail,
  ) {
    final name = trail['name'] ?? '';
    final slug = trail['slug'] ?? '';
    final hours = trail['estimated_hours'] != null
        ? '${trail['estimated_hours']} Jam'
        : '';
    final rating = trail['rating_average'] ?? '5.0';

    final api = Provider.of<ApiService>(context, listen: false);
    final isTrailActive =
        (trail['is_active'] == true) || (trail['is_active'] == 1);
    final isOpen = api.isMountainOpen && isTrailActive;

    return GestureDetector(
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => TrailDetailScreen(slug: slug)),
      ),
      child: Container(
        decoration: BoxDecoration(
          gradient: const LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Color(0xFF012D1D), Color(0xFF0A4F3C)],
          ),
          borderRadius: BorderRadius.circular(8),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF012D1D).withValues(alpha: 0.20),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 3,
                  ),
                  decoration: BoxDecoration(
                    color: isOpen
                        ? GedeTrekColors.success
                        : GedeTrekColors.error,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const _PulsingDot(color: Colors.white, size: 5.0),
                      const SizedBox(width: 4),
                      Text(
                        isOpen ? 'BUKA' : 'TUTUP',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w900,
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.15),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.arrow_forward_rounded,
                    color: Colors.white,
                    size: 12,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              name,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 14,
                fontWeight: FontWeight.w800,
                color: Colors.white,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 4),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              physics: const NeverScrollableScrollPhysics(),
              child: Row(
                children: [
                  const Icon(
                    Icons.timer_outlined,
                    color: Colors.white70,
                    size: 12,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    hours,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      color: Colors.white70,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(width: 10),
                  const Icon(
                    Icons.star_rounded,
                    color: Color(0xFFFBBF24),
                    size: 12,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    rating.toString(),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      color: Colors.white,
                      fontWeight: FontWeight.w700,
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

  Widget _buildBeritaTerkiniSection(BuildContext context, ApiService api) {
    final rawArticles = api.articles;
    if (rawArticles.isEmpty) {
      return const SizedBox.shrink();
    }

    final onlineArticles = rawArticles.where((json) {
      final isExt = json['is_external'] == true || json['is_external'] == 1 || json['is_external'] == '1';
      final extUrl = json['external_url']?.toString();
      return isExt || (extUrl != null && extUrl.isNotEmpty);
    }).toList();

    final targetList = onlineArticles.isNotEmpty ? onlineArticles : rawArticles;

    final articles = targetList
        .map((json) => ArticleModel.fromJson(json))
        .take(4)
        .toList();

    if (articles.isEmpty) {
      return const SizedBox.shrink();
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Icon(Icons.newspaper_rounded, size: 18, color: GedeTrekColors.primary),
            const SizedBox(width: 6),
            Text(
              'Berita & Info Terkini',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 14,
                fontWeight: FontWeight.w800,
                color: GedeTrekColors.textPrimary,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Column(
          children: articles.map((article) {
            final category = article.categoryName ?? 'Berita';
            final dateStr = article.publishedAt ?? article.createdAt ?? '';

            return Container(
              margin: const EdgeInsets.only(bottom: 8),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
                ),
              ),
              child: InkWell(
                onTap: () {
                  if (article.externalUrl != null && article.externalUrl!.isNotEmpty) {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => AppWebviewScreen(
                          title: article.title,
                          url: article.externalUrl!,
                        ),
                      ),
                    );
                  } else {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => ArticleDetailScreen(slug: article.slug),
                      ),
                    );
                  }
                },
                borderRadius: BorderRadius.circular(10),
                child: Padding(
                  padding: const EdgeInsets.all(10),
                  child: Row(
                    children: [
                      // Clean RSS Icon (No Wrapper, Enlarged Size 32, Theme Color)
                      const Icon(
                        Icons.rss_feed_rounded,
                        size: 32,
                        color: GedeTrekColors.primary,
                      ),
                      const SizedBox(width: 12),

                      // Article Title & Category / Date
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                // Clean Badge (No Container Box, Theme Color)
                                Flexible(
                                  child: Text(
                                    category.toUpperCase(),
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 10,
                                      fontWeight: FontWeight.w900,
                                      color: GedeTrekColors.primary,
                                      letterSpacing: 0.5,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                if (dateStr.isNotEmpty) ...[
                                  const SizedBox(width: 6),
                                  Text(
                                    '•  ${dateStr.split('T')[0]}',
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 10,
                                      color: GedeTrekColors.textSecondary,
                                      fontWeight: FontWeight.w500,
                                    ),
                                    maxLines: 1,
                                  ),
                                ],
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(
                              article.title,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w800,
                                color: GedeTrekColors.textPrimary,
                              ),
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ],
                        ),
                      ),
                      const Icon(Icons.chevron_right_rounded, size: 20, color: GedeTrekColors.textSecondary),
                    ],
                  ),
                ),
              ),
            );
          }).toList(),
        ),
      ],
    );
  }

  Widget _buildBasecampsSection(BuildContext context, ApiService api) {
    final basecamps = api.basecamps.take(6).toList();
    final screenW = MediaQuery.sizeOf(context).width;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [GedeTrekColors.secondary, GedeTrekColors.primary],
                ),
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: GedeTrekColors.primary.withValues(alpha: 0.18),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: const Icon(
                Icons.holiday_village_rounded,
                color: Colors.white,
                size: 18,
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                'Rekomendasi Basecamp',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 14,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.textPrimary,
                ),
              ),
            ),
            GestureDetector(
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const BasecampListScreen()),
                );
              },
              child: Row(
                children: [
                  Text(
                    'Semua',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                  const SizedBox(width: 2),
                  Icon(
                    PhosphorIcons.caretRight(PhosphorIconsStyle.bold),
                    size: 10,
                    color: GedeTrekColors.primary,
                  ),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Padding(
          padding: const EdgeInsets.only(left: 40),
          child: Text(
            'Pilih basecamp paling cocok untuk tanggal dan jalurmu',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 10.5,
              color: GedeTrekColors.textSecondary,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        const SizedBox(height: 10),
        if (basecamps.isEmpty)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: const Color(0xFFE2E8F0)),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.02),
                  blurRadius: 8,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: Text(
              'Belum ada basecamp terdaftar.',
              textAlign: TextAlign.center,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11.5,
                color: GedeTrekColors.textSecondary,
              ),
            ),
          )
        else
          SizedBox(
            height: 116,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: basecamps.length,
              separatorBuilder: (_, _) => const SizedBox(width: 14),
              itemBuilder: (ctx, i) =>
                  _buildBasecampCard(ctx, basecamps[i], screenW),
            ),
          ),
      ],
    );
  }

  Widget _buildBasecampCard(
    BuildContext context,
    Map<String, dynamic> bc,
    double screenW,
  ) {
    final name = bc['name'] ?? 'Basecamp';
    final slug = bc['slug'] ?? '';
    final trailName =
        (bc['trail'] as Map<String, dynamic>?)?['name'] ?? 'Jalur';
    final trailShort = trailName.replaceAll(RegExp(r'^Jalur\s+'), '');
    final cover = bc['cover_image'] as String?;
    final rating = SafeParser.parseDouble(bc['rating_average'], 4.8);
    final description = (bc['description'] as String?)?.trim() ?? '';

    final quota = _quotaCache[slug];
    final limitQuota = SafeParser.parseInt(quota?['quota_limit'], 100);
    final usedQuota = SafeParser.parseInt(quota?['quota_used'], 0);
    final hasQuota = quota != null && limitQuota > 0;
    final availableQuota = hasQuota
        ? SafeParser.parseInt(
            quota['available'],
            math.max(0, limitQuota - usedQuota),
          )
        : 100;
    final quotaPercent = hasQuota && limitQuota > 0
        ? math.min(100, (usedQuota / limitQuota * 100).round())
        : 0;
    final Color barColor = quotaPercent >= 90
        ? const Color(0xFFF43F5E)
        : quotaPercent >= 70
        ? const Color(0xFFF59E0B)
        : GedeTrekColors.primary;

    final cardWidth = math.min(screenW * 0.72, 260.0);

    return GestureDetector(
      onTap: () {
        if (slug.isNotEmpty) {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => BasecampDetailScreen(slug: slug)),
          );
        }
      },
      child: Container(
        width: cardWidth,
        padding: const EdgeInsets.all(8),
        decoration: BoxDecoration(
          gradient: const LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Colors.white, Color(0xFFF8FAFC)],
          ),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: const Color(0xFFE2E8F0)),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.04),
              blurRadius: 8,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Row(
          children: [
            // Left Side: Small Image
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: SizedBox(
                width: 80,
                height: 80,
                child: Stack(
                  children: [
                    Positioned.fill(
                      child: BasecampCoverImage(coverUrl: cover),
                    ),
                    Positioned.fill(
                      child: DecoratedBox(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.bottomCenter,
                            end: Alignment.topCenter,
                            colors: [
                              Colors.black.withValues(alpha: 0.4),
                              Colors.transparent,
                            ],
                          ),
                        ),
                      ),
                    ),
                    if (quotaPercent >= 90)
                      Positioned(
                        top: 4,
                        left: 4,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 4,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEF4444).withValues(alpha: 0.95),
                            borderRadius: BorderRadius.circular(4),
                          ),
                          child: Text(
                            'Penuh',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 7,
                              fontWeight: FontWeight.w900,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 10),
            // Right Side: Info details
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Text(
                          name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w800,
                            color: GedeTrekColors.textPrimary,
                          ),
                        ),
                      ),
                      const SizedBox(width: 4),
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            PhosphorIcons.star(PhosphorIconsStyle.fill),
                            color: const Color(0xFFF59E0B),
                            size: 10,
                          ),
                          const SizedBox(width: 2),
                          Text(
                            rating.toStringAsFixed(1),
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 9,
                              fontWeight: FontWeight.w800,
                              color: GedeTrekColors.textPrimary,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Row(
                    children: [
                      Icon(
                        PhosphorIcons.mapPin(PhosphorIconsStyle.fill),
                        color: const Color(0xFFFBBF24),
                        size: 9,
                      ),
                      const SizedBox(width: 3),
                      Text(
                        trailShort,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 9,
                          fontWeight: FontWeight.w700,
                          color: GedeTrekColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    description,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 9.0,
                      fontWeight: FontWeight.w600,
                      height: 1.25,
                      color: const Color(0xFF64748B),
                    ),
                  ),
                  const SizedBox(height: 5),
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 6,
                            vertical: 3,
                          ),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primary.withValues(
                              alpha: 0.08,
                            ),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                PhosphorIcons.calendarCheck(
                                  PhosphorIconsStyle.bold,
                                ),
                                size: 10,
                                color: barColor,
                              ),
                              const SizedBox(width: 4),
                              Expanded(
                                child: Text(
                                  'Kuota ${availableQuota > 0 ? availableQuota : 0} tersedia',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 8.5,
                                    fontWeight: FontWeight.w800,
                                    color: barColor,
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                            ],
                          ),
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
  }

  Widget _buildBookingCard(
    BuildContext context,
    ApiService api,
    Map<String, dynamic> booking,
  ) {
    final basecampName = booking['basecamp']?['name'] ?? 'Pendakian';
    final checkInDate = DateFormatter.formatDate(booking['check_in_date']);
    final status = booking['status'] ?? 'pending';
    final uuid = booking['uuid'] ?? '';
    final bookingCode = booking['booking_code'] ?? '';

    return GestureDetector(
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => BookingDetailScreen(uuid: uuid)),
      ),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.02),
              blurRadius: 6,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    basecampName,
                    style: GoogleFonts.hankenGrotesk(
                      fontWeight: FontWeight.w800,
                      fontSize: 13,
                      color: GedeTrekColors.textPrimary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 3),
                  Text(
                    '$bookingCode  •  $checkInDate',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      color: GedeTrekColors.textSecondary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Builder(
              builder: (context) {
                final refundAmt = booking['refund_amount'] != null
                    ? double.tryParse(booking['refund_amount'].toString()) ??
                          0.0
                    : 0.0;
                final isRefunded = status == 'cancelled' && refundAmt > 0;
                return Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: isRefunded
                        ? GedeTrekColors.warning
                        : _statusBgColor(status),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    isRefunded ? 'REFUND' : _statusLabel(status),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      color: isRefunded
                          ? Colors.white
                          : _statusTextColor(status),
                    ),
                  ),
                );
              },
            ),
            const SizedBox(width: 4),
            Icon(
              Icons.chevron_right_rounded,
              size: 18,
              color: GedeTrekColors.outline,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildShimmerHistory() {
    return Column(
      children: const [ShimmerCard(), SizedBox(height: 12), ShimmerCard()],
    );
  }

  Widget _buildRiwayatSection(
    BuildContext context,
    ApiService api,
  ) {
    final pending = api.bookings.where((b) {
      final s = b['status'] ?? '';
      return s == 'pending' || s == 'menunggu_pembayaran';
    }).toList();

    final pendingUuids = pending
        .map((b) => b['uuid']?.toString() ?? '')
        .where((u) => u.isNotEmpty)
        .toSet();

    final filtered = _buildFilteredBookings(api);
    final visiblePage = filtered
        .where((b) => !pendingUuids.contains(b['uuid']?.toString()))
        .take(5)
        .toList();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Riwayat Pemesanan',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 14,
            fontWeight: FontWeight.w800,
            color: GedeTrekColors.textPrimary,
          ),
        ),
        const SizedBox(height: 8),
        if (pending.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: _AnimatedPendingCard(
              basecampName: pending.first['basecamp']?['name'] ?? 'Pendakian',
              uuid: pending.first['uuid']?.toString() ?? '',
              createdAt: pending.first['created_at']?.toString() ?? '',
            ),
          ),
        _buildFilterChips(),
        const SizedBox(height: 8),
        if (_isRefreshing || api.isLoading)
          _buildShimmerHistory()
        else if (visiblePage.isEmpty && api.bookings.isEmpty)
          _buildEmptyHistory(api)
        else if (visiblePage.isEmpty)
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: Colors.grey.shade200),
            ),
            child: Center(
              child: Text(
                'Tidak ada riwayat pemesanan untuk filter ini.',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12,
                  color: GedeTrekColors.textSecondary,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          )
        else ...[
          ...visiblePage.map(
            (b) => Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: _buildBookingCard(context, api, b),
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildFilterChips() {
    const statusOptions = [
      {'label': 'Aktif', 'value': 'active'},
      {'label': 'Selesai', 'value': 'completed'},
      {'label': 'Batal', 'value': 'cancelled'},
    ];
    return Container(
      decoration: BoxDecoration(
        border: Border(
          bottom: BorderSide(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.5),
            width: 1,
          ),
        ),
      ),
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        children: statusOptions.map((opt) {
          final isSelected = _filterStatus == opt['value'];
          return Expanded(
            child: GestureDetector(
              onTap: () => setState(() => _filterStatus = opt['value']!),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                padding: const EdgeInsets.symmetric(vertical: 10),
                decoration: BoxDecoration(
                  border: Border(
                    bottom: BorderSide(
                      color: isSelected
                          ? GedeTrekColors.primary
                          : Colors.transparent,
                      width: 2.5,
                    ),
                  ),
                ),
                child: Text(
                  opt['label']!,
                  textAlign: TextAlign.center,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600,
                    color: isSelected
                        ? GedeTrekColors.primary
                        : GedeTrekColors.textSecondary,
                  ),
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildEmptyHistory(ApiService api) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        children: [
          Text(
            'Belum Ada Riwayat Pemesanan',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 15,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            'Mulai petualangan serumu menaklukkan puncak Gunung Gede Pangrango sekarang!',
            textAlign: TextAlign.center,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11.5,
              color: GedeTrekColors.textSecondary,
              fontWeight: FontWeight.w500,
              height: 1.4,
            ),
          ),
          const SizedBox(height: 16),
          SizedBox(
            height: 40,
            child: ElevatedButton(
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF012D1D),
                foregroundColor: Colors.white,
                elevation: 0,
                shape: const StadiumBorder(),
                padding: const EdgeInsets.symmetric(
                  horizontal: 24,
                  vertical: 10,
                ),
              ),
              onPressed: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const BasecampListScreen()),
                );
              },
              child: Text(
                'Mulai Booking Sekarang',
                style: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.w800,
                  fontSize: 12,
                  color: Colors.white,
                  letterSpacing: 0.3,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  String _statusLabel(String s) => StatusFormatter.getLabel(s);

  Color _statusBgColor(String s) => StatusFormatter.getStatusBgColor(s);

  Color _statusTextColor(String s) => StatusFormatter.getStatusTextColor(s);

  List<dynamic> _buildFilteredBookings(ApiService api) {
    if (_filterStatus == 'all') return api.bookings;
    if (_filterStatus == 'active') {
      return api.bookings.where((b) {
        final s = b['status'] ?? '';
        return s == 'pending' ||
            s == 'menunggu_pembayaran' ||
            s == 'menunggu_konfirmasi' ||
            s == 'confirmed' ||
            s == 'lunas' ||
            s == 'checked_in';
      }).toList();
    }
    if (_filterStatus == 'cancelled') {
      return api.bookings.where((b) {
        final s = b['status'] ?? '';
        return s == 'cancelled' ||
            s == 'dibatalkan' ||
            s == 'ditolak' ||
            s == 'expired';
      }).toList();
    }
    return api.bookings.where((b) => b['status'] == _filterStatus).toList();
  }

}

class _AnimatedQuickAction extends StatefulWidget {
  final String label;
  final VoidCallback onTap;
  final String svgPath;

  const _AnimatedQuickAction({
    required this.label,
    required this.onTap,
    required this.svgPath,
  });

  @override
  State<_AnimatedQuickAction> createState() => _AnimatedQuickActionState();
}

class _AnimatedQuickActionState extends State<_AnimatedQuickAction>
    with SingleTickerProviderStateMixin {
  double _scale = 1.0;

  void _onTapDown(TapDownDetails details) {
    HapticFeedback.lightImpact();
    setState(() => _scale = 0.9);
  }

  void _onTapUp(TapUpDetails details) {
    setState(() => _scale = 1.0);
    widget.onTap();
  }

  void _onTapCancel() {
    setState(() => _scale = 1.0);
  }

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTapDown: _onTapDown,
      onTapUp: _onTapUp,
      onTapCancel: _onTapCancel,
      child: AnimatedScale(
        scale: _scale,
        duration: const Duration(milliseconds: 150),
        curve: Curves.easeOut,
        child: SizedBox(
          width: 62,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              SvgPicture.asset(widget.svgPath, width: 44, height: 44),
              const SizedBox(height: 6),
              Text(
                widget.label,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 10.5,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.textPrimary,
                  height: 1.2,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AnimatedPendingCard extends StatefulWidget {
  final String basecampName;
  final String uuid;
  final String createdAt;

  const _AnimatedPendingCard({
    required this.basecampName,
    required this.uuid,
    required this.createdAt,
  });

  @override
  State<_AnimatedPendingCard> createState() => _AnimatedPendingCardState();
}

class _AnimatedPendingCardState extends State<_AnimatedPendingCard> {
  Timer? _countdownTimer;
  Duration _remainingTime = const Duration(hours: 24);
  bool _deadlineLoaded = false;

  @override
  void initState() {
    super.initState();
    final createdAt = DateTime.tryParse(widget.createdAt);
    if (createdAt == null) return;

    final api = Provider.of<ApiService>(context, listen: false);
    api.fetchPaymentDeadlineHours().then((deadlineHours) {
      if (!mounted) return;
      final expiry = createdAt.add(Duration(hours: deadlineHours));
      final remaining = expiry.difference(DateTime.now());
      setState(() {
        _remainingTime = remaining.isNegative ? Duration.zero : remaining;
        _deadlineLoaded = true;
      });
      _countdownTimer = Timer.periodic(const Duration(seconds: 1), (_) {
        if (!mounted) return;
        final r = expiry.difference(DateTime.now());
        setState(() {
          _remainingTime = r.isNegative ? Duration.zero : r;
        });
      });
    });
  }

  @override
  void dispose() {
    _countdownTimer?.cancel();
    super.dispose();
  }

  String _two(int v) => v.toString().padLeft(2, '0');

  @override
  Widget build(BuildContext context) {
    final hh = _remainingTime.inHours;
    final mm = _remainingTime.inMinutes % 60;
    final ss = _remainingTime.inSeconds % 60;
    final expired = _deadlineLoaded && _remainingTime.inSeconds <= 0;

    return GestureDetector(
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(
          builder: (_) => BookingDetailScreen(uuid: widget.uuid),
        ),
      ),
      child: Container(
        margin: const EdgeInsets.only(bottom: 8),
        padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 8),
        child: Row(
          children: [
            const Icon(
              Icons.access_time_rounded,
              color: Color(0xFFD97706),
              size: 14,
            ),
            const SizedBox(width: 6),
            Expanded(
              child: Text.rich(
                TextSpan(
                  children: [
                    TextSpan(
                      text: 'Bayar ',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: const Color(0xFFD97706),
                      ),
                    ),
                    TextSpan(
                      text: widget.basecampName,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: const Color(0xFF1E293B),
                      ),
                    ),
                    TextSpan(
                      text: ' sebelum kedaluwarsa',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: const Color(0xFFD97706),
                      ),
                    ),
                  ],
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            const SizedBox(width: 8),
            Text(
              expired ? 'Expired' : '${_two(hh)}:${_two(mm)}:${_two(ss)}',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11.5,
                fontWeight: FontWeight.w900,
                color: expired
                    ? const Color(0xFFDC2626)
                    : const Color(0xFFD97706),
              ),
            ),
            const SizedBox(width: 4),
            const Icon(
              Icons.chevron_right_rounded,
              size: 14,
              color: Color(0xFF94A3B8),
            ),
          ],
        ),
      ),
    );
  }
}

class _PulsingDot extends StatefulWidget {
  final Color color;
  final double size;

  const _PulsingDot({required this.color, this.size = 6.0});

  @override
  State<_PulsingDot> createState() => _PulsingDotState();
}

class _PulsingDotState extends State<_PulsingDot>
    with SingleTickerProviderStateMixin {
  late AnimationController _ctrl;
  late Animation<double> _scaleAnim;
  late Animation<double> _opacityAnim;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1000),
    )..repeat(reverse: true);
    _scaleAnim = Tween<double>(
      begin: 0.7,
      end: 1.3,
    ).animate(CurvedAnimation(parent: _ctrl, curve: Curves.easeInOut));
    _opacityAnim = Tween<double>(
      begin: 0.3,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _ctrl, curve: Curves.easeInOut));
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _ctrl,
      builder: (context, _) {
        return Transform.scale(
          scale: _scaleAnim.value,
          child: Opacity(
            opacity: _opacityAnim.value,
            child: Container(
              width: widget.size,
              height: widget.size,
              decoration: BoxDecoration(
                color: widget.color,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: widget.color.withValues(alpha: 0.6),
                    blurRadius: 4,
                    spreadRadius: 1,
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}
