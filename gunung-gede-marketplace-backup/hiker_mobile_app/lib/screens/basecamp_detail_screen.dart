import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import '../core/models/basecamp_model.dart';
import '../core/models/package_model.dart';
import '../core/utils/formatters.dart';
import '../core/utils/api_config.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/app_background.dart';
import 'form_pendaftaran_screen.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../core/widgets/optimized_image.dart';
import '../services/api_service.dart';

import 'login_screen.dart';
import 'testimonial_screen.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';

class BasecampDetailScreen extends StatefulWidget {
  final String slug;

  const BasecampDetailScreen({super.key, required this.slug});

  @override
  State<BasecampDetailScreen> createState() => _BasecampDetailScreenState();
}

class _BasecampDetailScreenState extends State<BasecampDetailScreen>
    with SingleTickerProviderStateMixin {
  BasecampModel? _basecamp;
  List<dynamic>? _quotas;
  bool _isQuotasExpanded = false;
  bool _isLoading = true;
  int? _selectedPackageId;
  late PageController _heroPageController;
  int _currentHeroPage = 0;
  bool _isWishlisted = false;
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _heroPageController = PageController();
    _tabController = TabController(length: 4, vsync: this);
    _loadBasecamp();
  }

  @override
  void dispose() {
    _heroPageController.dispose();
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadBasecamp() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchBasecampDetail(widget.slug);
    List<dynamic>? quotasData;
    try {
      quotasData = await api.fetchBasecampQuota(widget.slug);
    } catch (e) {
      debugPrint('Error fetching basecamp quotas: $e');
    }

    if (mounted && data != null) {
      final basecamp = BasecampModel.fromJson(data);
      bool isWishlisted = false;
      if (api.isLoggedIn && basecamp.id != null) {
        try {
          final wishlists = await api.fetchWishlists();
          isWishlisted = wishlists.any((w) {
            final bc = w['basecamp'] ?? w;
            return bc['id'] == basecamp.id;
          });
        } catch (e) {
          debugPrint('Check Wishlist Status Error: $e');
        }
      }
      setState(() {
        _basecamp = basecamp;
        _quotas = quotasData;
        _isWishlisted = isWishlisted;
        _isLoading = false;
      });
    } else if (mounted) {
      setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return AppBackground(
      type: BackgroundType.clean,
      showPattern: false,
      opacity: 0,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(
          backgroundColor: Colors.white,
          elevation: 0,
          scrolledUnderElevation: 0,
          leading: Container(
            margin: const EdgeInsets.only(left: 12, top: 8, bottom: 8),
            decoration: BoxDecoration(
              color: Colors.white,
              shape: BoxShape.circle,
              border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.04),
                  blurRadius: 6,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: IconButton(
              padding: EdgeInsets.zero,
              icon: Icon(PhosphorIcons.arrowLeft(), color: GedeTrekColors.onSurface, size: 18),
              onPressed: () => Navigator.pop(context),
            ),
          ),
          title: Text(
            'Detail Basecamp',
            style: GoogleFonts.hankenGrotesk(
              fontWeight: FontWeight.w800,
              fontSize: 18,
              color: GedeTrekColors.onSurface,
            ),
          ),
          centerTitle: true,
          actions: [
            if (_basecamp != null) ...[
              // Wishlist Heart Icon
              Consumer<ApiService>(
                builder: (context, api, _) {
                  return Container(
                    margin: const EdgeInsets.only(right: 8),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      shape: BoxShape.circle,
                      border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.04),
                          blurRadius: 6,
                          offset: const Offset(0, 2),
                        ),
                      ],
                    ),
                    child: IconButton(
                      padding: EdgeInsets.zero,
                      icon: Icon(
                        _isWishlisted
                            ? PhosphorIcons.heart(PhosphorIconsStyle.fill)
                            : PhosphorIcons.heart(),
                        color: _isWishlisted ? GedeTrekColors.error : Colors.black54,
                        size: 18,
                      ),
                      onPressed: () async {
                        final id = _basecamp!.id;
                        if (id == null) return;
                        if (!api.isLoggedIn) {
                          MountainSnackbar.warning(context, 'Silakan login terlebih dahulu');
                          return;
                        }
                        final res = await api.toggleWishlist(id);
                        if (res['success'] == true) {
                          setState(() {
                            _isWishlisted = !_isWishlisted;
                          });
                        }
                        if (context.mounted) {
                          MountainSnackbar.info(
                            context,
                            res['message'] ?? 'Berhasil memperbarui wishlist',
                          );
                        }
                      },
                    ),
                  );
                },
              ),
              // Share Icon
              Container(
                margin: const EdgeInsets.only(right: 16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  shape: BoxShape.circle,
                  border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.04),
                      blurRadius: 6,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: IconButton(
                  padding: EdgeInsets.zero,
                  icon: Icon(PhosphorIcons.export(), color: Colors.black54, size: 18),
                  onPressed: () {
                    final url = '${ApiConfig.serverBaseUrl}/basecamp/${_basecamp!.slug}';
                    Clipboard.setData(ClipboardData(text: url));
                    MountainSnackbar.success(
                      context,
                      'Tautan basecamp berhasil disalin!',
                    );
                  },
                ),
              ),
            ],
          ],
        ),
        body: _isLoading
            ? const Center(child: CircularProgressIndicator())
            : _basecamp == null
                ? AppEmptyStateWidget(
                    icon: GedeTrekIconGlyph.cabin,
                    title: 'Basecamp Tidak Ditemukan',
                    message: 'Basecamp yang Anda cari mungkin telah dihapus atau tidak tersedia.',
                    action: TextButton(
                      onPressed: _loadBasecamp,
                      child: const Text('Muat ulang'),
                    ),
                  )
                : _buildBody(),
        bottomNavigationBar: _basecamp != null ? _buildBottomBar(_basecamp!) : null,
      ),
    );
  }

  List<String> _getAllBasecampImages(BasecampModel b) {
    final list = <String>[];
    if (b.coverImage != null && b.coverImage!.isNotEmpty) {
      list.add(b.coverImage!);
    }
    if (b.photos != null) {
      for (final photo in b.photos!) {
        final url = photo is Map
            ? (photo['photo_url'] ?? photo['path'] ?? '')
            : photo.toString();
        if (url.isNotEmpty && !list.contains(url)) {
          list.add(url);
        }
      }
    }
    return list;
  }

  void _openFullscreenGallery(List<String> images, int initialIndex) {
    showDialog(
      context: context,
      useSafeArea: false,
      builder: (context) {
        return _FullscreenGalleryViewer(
          images: images,
          initialIndex: initialIndex,
        );
      },
    );
  }

  Widget _buildHeaderSection(BasecampModel b) {
    return SizedBox(
      height: 270,
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            height: 220,
            child: _buildHeroCard(b),
          ),
          Positioned(
            left: 12,
            right: 12,
            bottom: 0,
            child: _buildContactCard(b),
          ),
        ],
      ),
    );
  }

  Widget _buildBody() {
    final b = _basecamp!;
    return NestedScrollView(
      headerSliverBuilder: (context, innerBoxIsScrolled) {
        return [
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildHeaderSection(b),
                  const SizedBox(height: 16),
                  _buildFacilitiesRow(b),
                ],
              ),
            ),
          ),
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
                tabs: const [
                  Tab(text: 'Informasi'),
                  Tab(text: 'Paket'),
                  Tab(text: 'Sewa Alat'),
                  Tab(text: 'Ulasan'),
                ],
              ),
            ),
          ),
        ];
      },
      body: TabBarView(
        controller: _tabController,
        children: [
          _buildInfoTab(b),
          _buildPackageTab(b),
          _buildRentalTab(b),
          _buildReviewTab(b),
        ],
      ),
    );
  }

  Widget _buildInfoTab(BasecampModel b) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildInfoCards(b),
          const SizedBox(height: 20),
          _buildGallerySection(b),
          const SizedBox(height: 20),
          _buildLocationSection(b),
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  String _getIndonesianDayName(String englishDay) {
    switch (englishDay.toLowerCase()) {
      case 'monday': return 'Senin';
      case 'tuesday': return 'Selasa';
      case 'wednesday': return 'Rabu';
      case 'thursday': return 'Kamis';
      case 'friday': return 'Jumat';
      case 'saturday': return 'Sabtu';
      case 'sunday': return 'Minggu';
      default: return englishDay;
    }
  }

  String _getIndonesianMonthName(int month) {
    const mList = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    if (month >= 1 && month <= 12) return mList[month - 1];
    return '';
  }

  Widget _buildQuotasSection(BasecampModel b) {
    if (_quotas == null) {
      if (_isLoading) {
        return Container(
          width: double.infinity,
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: Colors.grey.shade100),
          ),
          child: const Center(child: CircularProgressIndicator()),
        );
      }

      // Fallback: Populate 14 days dynamically if API load failed
      final list = <Map<String, dynamic>>[];
      for (int i = 0; i < 14; i++) {
        final dt = DateTime.now().add(Duration(days: i));
        final dateStr = '${dt.year}-${dt.month.toString().padLeft(2, '0')}-${dt.day.toString().padLeft(2, '0')}';
        list.add({
          'id': null,
          'date': dateStr,
          'quota_limit': 15,
          'quota_used': 0,
          'available': 15,
          'has_quota': true,
        });
      }
      _quotas = list;
    }

    if (_quotas!.isEmpty) {
      return const SizedBox.shrink();
    }

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.primary, width: 1.5),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          InkWell(
            onTap: () {
              setState(() {
                _isQuotasExpanded = !_isQuotasExpanded;
              });
            },
            child: Ink(
              decoration: BoxDecoration(
                color: GedeTrekColors.primary,
                borderRadius: _isQuotasExpanded
                    ? const BorderRadius.vertical(top: Radius.circular(11))
                    : BorderRadius.circular(8),
              ),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                child: Row(
                  children: [
                    Icon(PhosphorIcons.calendarCheck(PhosphorIconsStyle.fill), size: 20, color: Colors.white),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        'KUOTA HARIAN 14 HARI KEDEPAN',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w900,
                          color: Colors.white,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ),
                    Container(
                      width: 28,
                      height: 28,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.22),
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: Colors.white.withValues(alpha: 0.4),
                          width: 0.8,
                        ),
                      ),
                      child: Center(
                        child: Icon(
                          _isQuotasExpanded ? Icons.keyboard_arrow_up_rounded : Icons.keyboard_arrow_down_rounded,
                          color: Colors.white,
                          size: 20,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          if (_isQuotasExpanded) ...[
            Container(
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(14)),
              ),
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Ketersediaan sisa kuota untuk 14 hari ke depan di basecamp ini.',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w600,
                      color: GedeTrekColors.textSecondary,
                    ),
                  ),
                  const SizedBox(height: 16),
                  ListView.separated(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: _quotas!.length,
                    separatorBuilder: (context, index) => Divider(color: Colors.grey.shade100, height: 20),
                    itemBuilder: (context, index) {
                      final q = _quotas![index];
                      final dateString = q['date'] ?? '';
                      final parsed = DateTime.tryParse(dateString);
                      final limit = SafeParser.parseInt(q['quota_limit']);
                      final used = SafeParser.parseInt(q['quota_used']);
                      final remaining = limit - used;
                      final isFull = remaining <= 0;

                      final progress = limit > 0 ? (used / limit).clamp(0.0, 1.0) : 0.0;

                      final dayNum = parsed != null ? parsed.day.toString() : '';
                      final monthName = parsed != null ? _getIndonesianMonthName(parsed.month) : '';
                      final dayName = parsed != null ? _getIndonesianDayName(DateFormat('EEEE').format(parsed)) : '';

                      Color badgeBgColor;
                      String badgeText;

                      if (isFull) {
                        badgeBgColor = const Color(0xFFDC2626); // Solid Red
                        badgeText = 'Penuh';
                      } else if (remaining <= 5) {
                        badgeBgColor = const Color(0xFFD97706); // Solid Amber/Orange
                        badgeText = '$remaining Sisa';
                      } else {
                        badgeBgColor = const Color(0xFF059669); // Solid Emerald Green
                        badgeText = '$remaining Sisa';
                      }

                      return Row(
                        crossAxisAlignment: CrossAxisAlignment.center,
                        children: [
                          // Date Block
                          Container(
                            width: 58,
                            padding: const EdgeInsets.symmetric(vertical: 6),
                            decoration: BoxDecoration(
                              color: GedeTrekColors.primary.withValues(alpha: 0.03),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.08)),
                            ),
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  dayNum,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w900,
                                    color: GedeTrekColors.textPrimary,
                                    height: 1.1,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  '$monthName\n($dayName)',
                                  textAlign: TextAlign.center,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 7.5,
                                    fontWeight: FontWeight.w800,
                                    color: GedeTrekColors.textSecondary,
                                    height: 1.1,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 12),
                          // Details
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      'Sisa Kuota Harian',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontSize: 10,
                                        fontWeight: FontWeight.w800,
                                        color: GedeTrekColors.textPrimary,
                                      ),
                                    ),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                                      decoration: BoxDecoration(
                                        color: badgeBgColor,
                                        borderRadius: BorderRadius.circular(5),
                                      ),
                                      child: Text(
                                        badgeText,
                                        style: GoogleFonts.hankenGrotesk(
                                          fontSize: 9,
                                          fontWeight: FontWeight.w900,
                                          color: Colors.white,
                                          letterSpacing: 0.3,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(3),
                                  child: LinearProgressIndicator(
                                    value: progress,
                                    minHeight: 6,
                                    backgroundColor: Colors.grey.shade100,
                                    valueColor: AlwaysStoppedAnimation<Color>(
                                      progress >= 0.9 ? GedeTrekColors.error : GedeTrekColors.primary,
                                    ),
                                  ),
                                ),
                                const SizedBox(height: 6),
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      'Terpakai: $used Slot',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontSize: 9,
                                        fontWeight: FontWeight.w600,
                                        color: GedeTrekColors.textSecondary,
                                      ),
                                    ),
                                    Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Text(
                                          'Kapasitas: $limit',
                                          style: GoogleFonts.hankenGrotesk(
                                            fontSize: 9,
                                            fontWeight: FontWeight.w700,
                                            color: GedeTrekColors.textSecondary,
                                          ),
                                        ),
                                        const SizedBox(width: 4),
                                        const Icon(
                                          Icons.hiking_rounded,
                                          size: 14,
                                          color: Color(0xFF64748B),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ],
                      );
                    },
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildPackageTab(BasecampModel b) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildQuotasSection(b),
          const SizedBox(height: 16),
          _buildPackagesSection(b),
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  Widget _buildRentalTab(BasecampModel b) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildRentalSection(b),
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  Widget _buildReviewTab(BasecampModel b) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildReviewSection(b),
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  Widget _buildRentalSection(BasecampModel b) {
    final rentals = (b.rentalItems ?? [])
        .where((r) {
          final active = r is Map ? (r['is_active'] ?? true) : true;
          return active == true || active == 1 || active == '1';
        })
        .toList();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Sewa Alat Basecamp',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 15,
            fontWeight: FontWeight.w900,
            color: GedeTrekColors.textPrimary,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          'Lengkapi perlengkapan pendakian Anda dengan menyewa alat di basecamp ini.',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            fontWeight: FontWeight.w500,
            color: GedeTrekColors.textSecondary,
          ),
        ),
        const SizedBox(height: 12),
        if (rentals.isEmpty)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.grey.shade200),
            ),
            child: Column(
              children: [
                Icon(PhosphorIcons.toolbox(), size: 36, color: Colors.grey.shade300),
                const SizedBox(height: 8),
                Text(
                  'Belum ada alat sewa yang tersedia di basecamp ini.',
                  textAlign: TextAlign.center,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    color: GedeTrekColors.textSecondary,
                  ),
                ),
              ],
            ),
          )
        else
          Column(
            children: rentals.map((r) => _rentalCard(r)).toList(),
          ),
      ],
    );
  }

  Widget _rentalCard(dynamic r) {
    final isMap = r is Map;
    final name = SafeParser.parseString(isMap ? r['name'] : null, 'Alat');
    final desc = SafeParser.parseString(isMap ? r['description'] : null, '');
    final price = SafeParser.parseDouble(isMap ? r['price_per_day'] : null);
    final stock = SafeParser.parseInt(isMap ? r['stock'] : null);
    final cover = SafeParser.parseString(isMap ? r['cover_image'] : null, '');
    final available = stock > 0;

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (cover.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: Container(
                  width: 64,
                  height: 64,
                  color: GedeTrekColors.surfaceContainerLow,
                  child: OptimizedImage(
                    imageUrl: formatImageUrl(cover),
                    width: 64,
                    height: 64,
                    fit: BoxFit.cover,
                    errorWidget: Icon(PhosphorIcons.toolbox(), color: Colors.grey.shade300),
                  ),
                ),
              ),
            ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        name,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: GedeTrekColors.textPrimary,
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                      decoration: BoxDecoration(
                        color: available
                            ? GedeTrekColors.success.withValues(alpha: 0.1)
                            : GedeTrekColors.error.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        available ? 'Tersedia' : 'Habis',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          color: available ? GedeTrekColors.success : GedeTrekColors.error,
                        ),
                      ),
                    ),
                  ],
                ),
                if (desc.isNotEmpty && desc != '-') ...[
                  const SizedBox(height: 4),
                  Text(
                    desc,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                      color: GedeTrekColors.textSecondary,
                      height: 1.4,
                    ),
                  ),
                ],
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        '${CurrencyFormatter.format(price)}/hari',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 14,
                          fontWeight: FontWeight.w900,
                          color: GedeTrekColors.primary,
                        ),
                      ),
                    ),
                    Text(
                      'Stok $stock',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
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
    );
  }

  /// Parses operating_hours JSON into a Map<String, Map<String, String>>
  /// Expected format: {"monday":{"open":"07:00","close":"17:00","is_closed":false}, ...}
  /// OR legacy string format: "07:00 - 17:00"
  Widget _buildHeroCard(BasecampModel b) {
    final rating = b.ratingAverage ?? 4.8;
    final count = b.ratingCount ?? 128;
    final images = _getAllBasecampImages(b);

    return Container(
      width: double.infinity,
      height: 220,
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          Positioned.fill(
            child: images.isNotEmpty
                ? PageView.builder(
                    controller: _heroPageController,
                    itemCount: images.length,
                    onPageChanged: (index) {
                      setState(() {
                        _currentHeroPage = index;
                      });
                    },
                    itemBuilder: (context, index) {
                      final coverImage = images[index];
                      return GestureDetector(
                        onTap: () => _openFullscreenGallery(images, index),
                        child: OptimizedImage(
                          imageUrl: formatImageUrl(coverImage),
                          fit: BoxFit.cover,
                          errorWidget: Container(
                            color: GedeTrekColors.primaryContainer,
                            child: Center(
                              child: Icon(PhosphorIcons.house(), color: GedeTrekColors.primary, size: 48),
                            ),
                          ),
                        ),
                      );
                    },
                  )
                : Container(
                    color: GedeTrekColors.primaryContainer,
                    child: Center(
                      child: Icon(PhosphorIcons.house(), color: GedeTrekColors.primary, size: 48),
                    ),
                  ),
          ),
          Positioned.fill(
            child: IgnorePointer(
              child: Container(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      Colors.black.withValues(alpha: 0.45),
                      Colors.transparent,
                      Colors.black.withValues(alpha: 0.85),
                    ],
                    stops: const [0.0, 0.4, 1.0],
                  ),
                ),
              ),
            ),
          ),
          Positioned(
            top: 12,
            left: 12,
            child: Consumer<ApiService>(
              builder: (context, api, _) {
                final isBasecampOpen = b.isActive && api.isMountainOpen;
                return Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: isBasecampOpen
                        ? GedeTrekColors.primary
                        : GedeTrekColors.error,
                    borderRadius: BorderRadius.circular(8),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.2),
                        blurRadius: 4,
                      ),
                    ],
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 6,
                        height: 6,
                        decoration: const BoxDecoration(
                          color: Colors.white,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        isBasecampOpen ? 'BUKA' : 'TUTUP',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w900,
                          color: Colors.white,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
          if (images.length > 1)
            Positioned(
              top: 12,
              right: 12,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: Colors.black.withValues(alpha: 0.6),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(PhosphorIcons.image(), color: Colors.white70, size: 10),
                    const SizedBox(width: 4),
                    Text(
                      '${_currentHeroPage + 1}/${images.length}',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          Positioned(
            bottom: 36,
            left: 16,
            right: 16,
            child: IgnorePointer(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    b.name,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 19,
                      fontWeight: FontWeight.w900,
                      color: Colors.white,
                      height: 1.1,
                      shadows: [
                        Shadow(
                          color: Colors.black.withValues(alpha: 0.5),
                          offset: const Offset(0, 1),
                          blurRadius: 4,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Icon(PhosphorIcons.star(PhosphorIconsStyle.fill), size: 13, color: Colors.amber),
                      const SizedBox(width: 4),
                      Expanded(
                        child: Text(
                          '${rating.toStringAsFixed(1)} ($count ulasan)',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                            shadows: [
                              Shadow(
                                color: Colors.black.withValues(alpha: 0.5),
                                offset: const Offset(0, 1),
                                blurRadius: 4,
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
          ),
        ],
      ),
    );
  }

  Widget _buildContactCard(BasecampModel b) {
    final address = b.address;

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(8),
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: () async {
            final hasCoords = b.latitude != null && b.longitude != null && b.latitude != 0.0 && b.longitude != 0.0;
            final hasMapsUrl = b.googleMapsUrl != null && b.googleMapsUrl!.isNotEmpty;
            Uri url;
            if (hasCoords) {
              url = Uri.parse('https://www.google.com/maps/search/?api=1&query=${b.latitude},${b.longitude}');
            } else if (hasMapsUrl) {
              url = Uri.parse(b.googleMapsUrl!);
            } else {
              url = Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${b.name} Gunung Gede")}');
            }

            try {
              final launched = await launchUrl(url, mode: LaunchMode.externalApplication);
              if (!launched && hasMapsUrl) {
                final fallbackUrl = Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${b.name} Gunung Gede")}');
                await launchUrl(fallbackUrl, mode: LaunchMode.externalApplication);
              }
            } catch (e) {
              debugPrint("launchUrl Error: $e");
              try {
                final fallbackUrl = Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${b.name} Gunung Gede")}');
                await launchUrl(fallbackUrl, mode: LaunchMode.externalApplication);
              } catch (_) {}
            }
          },
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Icon(
                  PhosphorIcons.mapPin(PhosphorIconsStyle.fill),
                  color: GedeTrekColors.primary,
                  size: 20,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                  FittedBox(
                    fit: BoxFit.scaleDown,
                    alignment: Alignment.centerLeft,
                    child: Text(
                      'ALAMAT BASECAMP',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.secondary,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ),
                      const SizedBox(height: 2),
                      Text(
                        address ?? 'Tidak ada alamat',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: GedeTrekColors.textPrimary,
                          height: 1.3,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Icon(
                  PhosphorIcons.caretRight(),
                  color: GedeTrekColors.outline,
                  size: 16,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Map<String, Color> _getFacilityColors(String code) {
    return {
      'bg': GedeTrekColors.primary.withValues(alpha: 0.08),
      'icon': GedeTrekColors.primary,
    };
  }

  Widget _buildFacilitiesRow(BasecampModel b) {
    final list = b.facilities ?? [];
    if (list.isEmpty) return const SizedBox.shrink();

    final List<List<dynamic>> rows = [];
    for (var i = 0; i < list.length; i += 4) {
      rows.add(list.sublist(i, i + 4 > list.length ? list.length : i + 4));
    }

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.symmetric(vertical: 6),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'FASILITAS BASECAMP',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
              letterSpacing: 0.5,
            ),
          ),
          const SizedBox(height: 14),
          Column(
            children: rows.map((rowItems) {
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Row(
                  children: List.generate(4, (colIndex) {
                    if (colIndex < rowItems.length) {
                      final f = rowItems[colIndex];
                      final name = f['name'] ?? '';
                      final iconData = _getFacilityIcon(f['code'] ?? '');
                      final colors = _getFacilityColors(f['code'] ?? '');

                      return Expanded(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              iconData,
                              color: colors['icon'],
                              size: 24,
                            ),
                            const SizedBox(height: 6),
                            FittedBox(
                              fit: BoxFit.scaleDown,
                              child: Text(
                                name,
                                textAlign: TextAlign.center,
                                maxLines: 1,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  color: GedeTrekColors.onSurfaceVariant,
                                ),
                              ),
                            ),
                          ],
                        ),
                      );
                    } else {
                      return const Expanded(child: SizedBox());
                    }
                  }),
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoCards(BasecampModel b) {
    final hasCheckIn = b.checkInInstructions != null && b.checkInInstructions!.isNotEmpty;
    final hasRules = b.rules != null && b.rules!.isNotEmpty;
    if (!hasCheckIn && !hasRules) return const SizedBox.shrink();

    return Column(
      children: [
        if (hasCheckIn)
          Container(
            width: double.infinity,
            margin: const EdgeInsets.only(bottom: 12),
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border(
                left: const BorderSide(color: GedeTrekColors.secondary, width: 4),
                top: BorderSide(color: GedeTrekColors.surfaceContainerLowest),
                right: BorderSide(color: GedeTrekColors.surfaceContainerLowest),
                bottom: BorderSide(color: GedeTrekColors.surfaceContainerLowest),
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.02),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(Icons.login_rounded, size: 16, color: GedeTrekColors.primary),
                    const SizedBox(width: 10),
                    Text(
                      'PETUNJUK CHECK-IN',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.primary,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  b.checkInInstructions!,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                    color: GedeTrekColors.textPrimary,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
        if (hasRules)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border(
                left: const BorderSide(color: GedeTrekColors.error, width: 4),
                top: BorderSide(color: GedeTrekColors.surfaceContainerLowest),
                right: BorderSide(color: GedeTrekColors.surfaceContainerLowest),
                bottom: BorderSide(color: GedeTrekColors.surfaceContainerLowest),
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.02),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(PhosphorIcons.gavel(), size: 16, color: GedeTrekColors.error),
                    const SizedBox(width: 10),
                    Text(
                      'PERATURAN BASECAMP',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.primary,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  b.rules!,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                    color: GedeTrekColors.textPrimary,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }

  IconData _getFacilityIcon(String code) {
    switch (code.toUpperCase()) {
      case 'MUSHOLA':
        return PhosphorIcons.mapPin();
      case 'TOILET':
        return PhosphorIcons.drop();
      case 'ISTIRAHAT':
        return PhosphorIcons.bed();
      case 'CHARGING':
        return PhosphorIcons.lightning();
      case 'SEWA_ALAT':
        return PhosphorIcons.megaphone();
      case 'PORTER':
        return PhosphorIcons.boot();
      case 'WARUNG':
        return PhosphorIcons.storefront();
      case 'PARKIR_MTR':
        return PhosphorIcons.motorcycle();
      case 'PARKIR_MBL':
        return PhosphorIcons.car();
      default:
        return PhosphorIcons.wrench();
    }
  }

  Widget _buildPackagesSection(BasecampModel b) {
    final trailName = b.trailName ?? 'Jalur Pendakian';
    final packagesList = b.packages ?? [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                'Paket Pendakian ${b.name}',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.w900,
                  color: GedeTrekColors.textPrimary,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: GedeTrekColors.primaryContainer,
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                '${packagesList.length} Paket',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Text(
          'Pilihan paket pendakian resmi yang dikelola langsung oleh ${b.name} via $trailName.',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            fontWeight: FontWeight.w500,
            color: GedeTrekColors.textSecondary,
          ),
        ),
        const SizedBox(height: 12),
        if (packagesList.isEmpty)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.grey.shade200),
            ),
            child: Text(
              'Belum ada paket pendakian tersedia untuk basecamp ini.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                color: GedeTrekColors.textSecondary,
              ),
            ),
          )
        else
          Column(
            children: packagesList.map((pkgJson) {
              return _packageCard(pkgJson, b);
            }).toList(),
          ),
      ],
    );
  }

  Color _packageTypeColor(String? type) {
    switch ((type ?? 'reguler').toLowerCase()) {
      case 'hemat': return GedeTrekColors.warning;
      case 'lengkap': return GedeTrekColors.primary;
      case 'vip': return GedeTrekColors.secondary;
      default: return GedeTrekColors.secondary;
    }
  }

  IconData _packageTypeIcon(String? type) {
    switch ((type ?? 'reguler').toLowerCase()) {
      case 'hemat': return PhosphorIcons.backpack(PhosphorIconsStyle.fill);
      case 'lengkap': return PhosphorIcons.tent(PhosphorIconsStyle.fill);
      case 'vip': return PhosphorIcons.crown(PhosphorIconsStyle.fill);
      default: return PhosphorIcons.ticket(PhosphorIconsStyle.fill);
    }
  }

  String _packageTypeLabel(String? type) {
    switch ((type ?? 'reguler').toLowerCase()) {
      case 'hemat': return 'Hemat';
      case 'lengkap': return 'Lengkap';
      case 'vip': return 'VIP';
      case 'reguler': case 'regular': return 'Reguler';
      default: return type ?? 'Reguler';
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

  Widget _packageCard(dynamic p, BasecampModel b) {
    final pkg = PackageModel.fromJson(p as Map<String, dynamic>);
    final isSelected = _selectedPackageId == pkg.id;
    final includes = pkg.includes is List ? (pkg.includes as List) : [];
    final excludes = pkg.excludes is List ? (pkg.excludes as List) : [];
    final desc = pkg.description;
    final typeColor = _packageTypeColor(pkg.type);

    return GestureDetector(
      onTap: () => setState(() => _selectedPackageId = isSelected ? null : pkg.id),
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
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: typeColor,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(_packageTypeIcon(pkg.type), size: 12, color: Colors.white),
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
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [GedeTrekColors.primary, GedeTrekColors.secondary],
                        ),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.star_rounded, size: 10, color: Colors.amber),
                          const SizedBox(width: 3),
                          Text(
                            'Populer',
                            style: GoogleFonts.hankenGrotesk(fontSize: 10, fontWeight: FontWeight.w800, color: Colors.white),
                          ),
                        ],
                      ),
                    ),
                  ],
                  const Spacer(),
                  AnimatedContainer(
                    duration: const Duration(milliseconds: 200),
                    width: 22,
                    height: 22,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: isSelected ? GedeTrekColors.primary : GedeTrekColors.outline,
                        width: isSelected ? 2 : 1.5,
                      ),
                      color: isSelected ? GedeTrekColors.primary : Colors.transparent,
                    ),
                    child: isSelected
                        ? const Icon(Icons.check_rounded, size: 14, color: Colors.white)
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
                      children: includes.take(6).map((inc) => Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(PhosphorIcons.checkCircle(PhosphorIconsStyle.fill), size: 12, color: GedeTrekColors.primary),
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
                      )).toList(),
                    ),
                  ],
                ),
              ),
            ],

            // === EXCLUDES (if any) ===
            if (excludes.isNotEmpty) ...[
              Padding(
                padding: const EdgeInsets.fromLTRB(14, 6, 14, 0),
                child: Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  children: excludes.take(3).map((exc) => Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(PhosphorIcons.xCircle(PhosphorIconsStyle.fill), size: 12, color: GedeTrekColors.error.withValues(alpha: 0.6)),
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
                  )).toList(),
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
                    CurrencyFormatter.format(pkg.hasDiscount ? pkg.finalPrice : pkg.price),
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
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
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

  Widget _buildGallerySection(BasecampModel b) {
    if (b.photos == null || b.photos!.isEmpty) return const SizedBox.shrink();
    final images = _getAllBasecampImages(b);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                'Galeri Foto',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.textPrimary,
                ),
              ),
            ),
            const SizedBox(width: 8),
            GestureDetector(
              onTap: () => _openFullscreenGallery(images, 0),
              child: Text(
                'Lihat semua (${b.photos!.length}) →',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12,
                  color: GedeTrekColors.secondary,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        SizedBox(
          height: 80,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: b.photos!.length,
            separatorBuilder: (context, index) => const SizedBox(width: 8),
            itemBuilder: (context, index) {
              final photo = b.photos![index];
              final url = photo is Map
                  ? (photo['photo_url'] ?? photo['path'] ?? '')
                  : photo.toString();
              return GestureDetector(
                onTap: () {
                  final viewerIndex = images.indexOf(url);
                  _openFullscreenGallery(images, viewerIndex != -1 ? viewerIndex : 0);
                },
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: Container(
                    width: 120,
                    height: 80,
                    color: GedeTrekColors.surfaceContainerLow,
                    child: url.isNotEmpty
                        ? OptimizedImage(
                            imageUrl: formatImageUrl(url),
                            width: 120,
                            height: 80,
                            fit: BoxFit.cover,
                            errorWidget: Icon(PhosphorIcons.image()),
                          )
                        : Icon(PhosphorIcons.image()),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _buildLocationSection(BasecampModel b) {
    final hasCoords = b.latitude != null && b.longitude != null &&
        b.latitude != 0.0 && b.longitude != 0.0;
    final basecampLatLng = hasCoords
        ? LatLng(b.latitude!, b.longitude!)
        : const LatLng(-6.7875, 106.9858); // Default: Gunung Gede area

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Lokasi & Peta',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 15,
            fontWeight: FontWeight.w800,
            color: GedeTrekColors.textPrimary,
          ),
        ),
        const SizedBox(height: 12),
        // Interactive Map
        Container(
          height: 200,
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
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
                  initialCenter: basecampLatLng,
                  initialZoom: 14.0,
                  interactionOptions: const InteractionOptions(
                    flags: InteractiveFlag.all & ~InteractiveFlag.rotate,
                  ),
                ),
                children: [
                  TileLayer(
                    urlTemplate: 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                    subdomains: const ['0', '1', '2', '3'],
                    userAgentPackageName: 'com.gedebooking.hiker',
                  ),
                  MarkerLayer(
                    markers: [
                      Marker(
                        point: basecampLatLng,
                        width: 50,
                        height: 50,
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              padding: const EdgeInsets.all(6),
                              decoration: BoxDecoration(
                                color: GedeTrekColors.primary,
                                shape: BoxShape.circle,
                                boxShadow: [
                                  BoxShadow(
                                    color: GedeTrekColors.primary.withValues(alpha: 0.4),
                                    blurRadius: 8,
                                    spreadRadius: 2,
                                  ),
                                ],
                              ),
                              child: const Icon(
                                Icons.terrain,
                                color: Colors.white,
                                size: 16,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ],
              ),
              // Floating basecamp name badge
              Positioned(
                top: 8,
                left: 8,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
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
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(PhosphorIcons.mapPin(PhosphorIconsStyle.fill),
                          color: Colors.white, size: 12),
                      const SizedBox(width: 4),
                      Flexible(
                        child: Text(
                          b.name,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                          ),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              // Floating Google Maps badge
              Positioned(
                top: 8,
                right: 8,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(6),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.15),
                        blurRadius: 4,
                      ),
                    ],
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.map_rounded, color: Color(0xFF4285F4), size: 12),
                      const SizedBox(width: 4),
                      Text(
                        'Google Maps',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          color: const Color(0xFF1F2937),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        // Address & Action Buttons Row
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Address card
            Expanded(
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.02),
                      blurRadius: 6,
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Alamat',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: GedeTrekColors.textSecondary,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      b.address ?? 'Kawasan Gunung Gede Pangrango',
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: GedeTrekColors.textPrimary,
                        height: 1.3,
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 10),
            // Google Maps button
            GestureDetector(
              onTap: () async {
                final hasMapsUrl = b.googleMapsUrl != null && b.googleMapsUrl!.isNotEmpty;
                Uri url;
                if (hasCoords) {
                  url = Uri.parse('https://www.google.com/maps/search/?api=1&query=${b.latitude},${b.longitude}');
                } else if (hasMapsUrl) {
                  url = Uri.parse(b.googleMapsUrl!);
                } else {
                  url = Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${b.name} Gunung Gede")}');
                }

                try {
                  final launched = await launchUrl(url, mode: LaunchMode.externalApplication);
                  if (!launched && hasMapsUrl) {
                    final fallbackUrl = Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${b.name} Gunung Gede")}');
                    await launchUrl(fallbackUrl, mode: LaunchMode.externalApplication);
                  }
                } catch (e) {
                  debugPrint("launchUrl Error: $e");
                  try {
                    final fallbackUrl = Uri.parse('https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent("${b.name} Gunung Gede")}');
                    await launchUrl(fallbackUrl, mode: LaunchMode.externalApplication);
                  } catch (_) {}
                }
              },
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primary,
                  borderRadius: BorderRadius.circular(8),
                  boxShadow: [
                    BoxShadow(
                      color: GedeTrekColors.primary.withValues(alpha: 0.3),
                      blurRadius: 8,
                      offset: const Offset(0, 3),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(PhosphorIcons.navigationArrow(PhosphorIconsStyle.fill),
                        color: Colors.white, size: 20),
                    const SizedBox(height: 4),
                    Text(
                      'Navigasi',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
        // Coordinates info
        if (hasCoords) ...[
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: GedeTrekColors.primaryContainer,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.15)),
            ),
            child: Row(
              children: [
                Icon(PhosphorIcons.compass(), size: 14, color: GedeTrekColors.primary),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Koordinat: ${b.latitude!.toStringAsFixed(5)}, ${b.longitude!.toStringAsFixed(5)}',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: GedeTrekColors.textSecondary,
                    ),
                  ),
                ),
                GestureDetector(
                  onTap: () {
                    Clipboard.setData(ClipboardData(
                        text: '${b.latitude}, ${b.longitude}'));
                    MountainSnackbar.show(
                      context: context,
                      message: 'Koordinat disalin',
                      type: MountainSnackbarType.success,
                    );
                  },
                  child: Icon(PhosphorIcons.copy(), size: 14, color: GedeTrekColors.primary),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildReviewSection(BasecampModel b) {
    final averageRating = b.ratingAverage ?? 4.8;
    final reviewCount = b.ratingCount ?? 128;
    final reviewsList = b.reviews ?? [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                'Ulasan Pengunjung',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.textPrimary,
                ),
              ),
            ),
            const SizedBox(width: 8),
            if (reviewsList.isNotEmpty)
              GestureDetector(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => TestimonialScreen(
                        basecampId: b.id,
                        basecampName: b.name,
                      ),
                    ),
                  );
                },
                child: Row(
                  children: [
                    Text(
                      'Lihat semua ulasan',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: GedeTrekColors.secondary,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Icon(PhosphorIcons.arrowRight(), size: 12, color: GedeTrekColors.secondary),
                  ],
                ),
              ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 95,
              padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 8),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.02),
                    blurRadius: 6,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(
                    averageRating.toStringAsFixed(1),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 32,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: List.generate(5, (index) {
                      return Icon(
                        PhosphorIcons.star(PhosphorIconsStyle.fill),
                        color: Colors.amber,
                        size: 11,
                      );
                    }),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    '($reviewCount ulasan)',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: GedeTrekColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: reviewsList.isEmpty
                  ? Container(
                      height: 105,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
                      ),
                      child: Text(
                        'Belum ada ulasan.',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: GedeTrekColors.outline,
                        ),
                      ),
                    )
                  : SizedBox(
                      height: 105,
                      child: ListView.separated(
                        scrollDirection: Axis.horizontal,
                        itemCount: reviewsList.length,
                        separatorBuilder: (_, __) => const SizedBox(width: 10),
                        itemBuilder: (context, index) {
                          final rev = reviewsList[index];
                          final name = SafeParser.parseString(
                              rev['user']?['name'] ?? rev['name'], 'Pendaki');
                          final rating = SafeParser.parseInt(rev['rating'], 5);
                          final comment = SafeParser.parseString(
                              rev['comment'] ?? rev['comment_text'], '');
                          final time = DateFormatter.formatDate(rev['created_at']);
                          final initial = name.isNotEmpty
                              ? name.substring(0, 1).toUpperCase()
                              : 'P';

                          return Container(
                            width: 185,
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.02),
                                  blurRadius: 6,
                                  offset: const Offset(0, 3),
                                ),
                              ],
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    CircleAvatar(
                                      radius: 12,
                                      backgroundColor: GedeTrekColors.primaryContainer,
                                      child: Text(
                                        initial,
                                        style: GoogleFonts.hankenGrotesk(
                                          fontSize: 11,
                                          fontWeight: FontWeight.bold,
                                          color: GedeTrekColors.primary,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            name,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: GoogleFonts.hankenGrotesk(
                                              fontSize: 11,
                                              fontWeight: FontWeight.bold,
                                              color: GedeTrekColors.textPrimary,
                                            ),
                                          ),
                                          FittedBox(
                                            fit: BoxFit.scaleDown,
                                            alignment: Alignment.centerLeft,
                                            child: Row(
                                              children: [
                                                Row(
                                                  children: List.generate(
                                                    5,
                                                    (starIdx) => Icon(
                                                      PhosphorIcons.star(starIdx < rating ? PhosphorIconsStyle.fill : PhosphorIconsStyle.regular),
                                                      color: starIdx < rating
                                                          ? Colors.amber
                                                          : GedeTrekColors.surfaceContainer,
                                                      size: 7.5,
                                                    ),
                                                  ),
                                                ),
                                                const SizedBox(width: 4),
                                                Text(
                                                  time,
                                                  style: GoogleFonts.hankenGrotesk(
                                                    fontSize: 11,
                                                    color: GedeTrekColors.outline,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Expanded(
                                  child: Text(
                                    comment,
                                    maxLines: 3,
                                    overflow: TextOverflow.ellipsis,
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 11,
                                      color: GedeTrekColors.onSurfaceVariant,
                                      height: 1.25,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          );
                        },
                      ),
                    ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildBottomBar(BasecampModel b) {
    final api = Provider.of<ApiService>(context);
    final isClosed = !api.isMountainOpen || !b.isActive;
    final trailId = b.trailId;

    final selectedPkgJson = _selectedPackageId != null
        ? b.packages?.firstWhere(
            (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
            orElse: () => null,
          )
        : null;
    final pkg = selectedPkgJson != null
        ? PackageModel.fromJson(selectedPkgJson as Map<String, dynamic>)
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
                      color: pkg != null ? GedeTrekColors.secondary : GedeTrekColors.textSecondary,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 0.5,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    pkg != null ? '${pkg.name} (${CurrencyFormatter.format(pkg.finalPrice)})' : 'Pilih salah satu paket di atas',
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
              onPressed: _selectedPackageId == null
                  ? null
                  : () {
                      final api2 = Provider.of<ApiService>(context, listen: false);
                      if (!api2.isLoggedIn) {
                        Navigator.push(context, MaterialPageRoute(builder: (_) => const LoginScreen()));
                        return;
                      }
                      if (!api2.isMountainOpen) {
                        MountainSnackbar.error(context, 'Pendakian Gunung Gede sedang ditutup sementara.');
                        return;
                      }
                      if (!b.isActive) {
                        MountainSnackbar.error(context, 'Basecamp ini sedang tutup/nonaktif.');
                        return;
                      }
                      Navigator.push(context, MaterialPageRoute(builder: (_) => FormPendaftaranScreen(
                        initialTrailId: trailId,
                        initialPackageId: _selectedPackageId,
                        initialBasecampId: b.id,
                        isBasecampLocked: true,
                      )));
                    },
              style: ElevatedButton.styleFrom(
                backgroundColor: isClosed ? GedeTrekColors.error : GedeTrekColors.primary,
                disabledBackgroundColor: Colors.grey.shade200,
                disabledForegroundColor: Colors.grey.shade500,
                padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 13),
                shape: const StadiumBorder(),
                elevation: 0,
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    _selectedPackageId != null ? 'Booking Sekarang' : 'Pilih Paket',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w900,
                      color: _selectedPackageId != null ? Colors.white : Colors.grey.shade500,
                    ),
                  ),
                  if (_selectedPackageId != null) ...[
                    const SizedBox(width: 6),
                    Icon(PhosphorIcons.arrowRight(PhosphorIconsStyle.bold), size: 14, color: Colors.white),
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

class _SliverAppBarDelegate extends SliverPersistentHeaderDelegate {
  _SliverAppBarDelegate(this._tabBar);

  final TabBar _tabBar;

  @override
  double get minExtent => _tabBar.preferredSize.height;
  @override
  double get maxExtent => _tabBar.preferredSize.height;

  @override
  Widget build(BuildContext context, double shrinkOffset, bool overlapsContent) {
    return Container(
      color: Colors.white,
      child: _tabBar,
    );
  }

  @override
  bool shouldRebuild(_SliverAppBarDelegate oldDelegate) {
    return false;
  }
}

class _FullscreenGalleryViewer extends StatefulWidget {
  final List<String> images;
  final int initialIndex;

  const _FullscreenGalleryViewer({
    required this.images,
    required this.initialIndex,
  });

  @override
  State<_FullscreenGalleryViewer> createState() => _FullscreenGalleryViewerState();
}

class _FullscreenGalleryViewerState extends State<_FullscreenGalleryViewer> {
  late PageController _pageController;
  late int _currentIndex;

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
    _pageController = PageController(initialPage: widget.initialIndex);
  }

  @override
  void dispose() {
    _pageController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      body: Stack(
        children: [
          PageView.builder(
            controller: _pageController,
            itemCount: widget.images.length,
            onPageChanged: (index) {
              setState(() {
                _currentIndex = index;
              });
            },
            itemBuilder: (context, index) {
              return InteractiveViewer(
                minScale: 0.5,
                maxScale: 4.0,
                child: Center(
                  child: OptimizedImage(
                    imageUrl: formatImageUrl(widget.images[index]),
                    fit: BoxFit.contain,
                    width: double.infinity,
                    height: double.infinity,
                    placeholder: const Center(child: CircularProgressIndicator(color: Colors.white)),
                    errorWidget: const Center(
                      child: Icon(Icons.broken_image, color: Colors.white60, size: 64),
                    ),
                  ),
                ),
              );
            },
          ),
          Positioned(
            top: MediaQuery.of(context).padding.top + 10,
            left: 16,
            right: 16,
            child: Row(
              children: [
                GestureDetector(
                  onTap: () => Navigator.pop(context),
                  child: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.5),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.close, color: Colors.white, size: 24),
                  ),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                  decoration: BoxDecoration(
                    color: Colors.black.withValues(alpha: 0.5),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    '${_currentIndex + 1} / ${widget.images.length}',
                    style: GoogleFonts.hankenGrotesk(
                      color: Colors.white,
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                const Spacer(),
                const SizedBox(width: 40),
              ],
            ),
          ),
          Positioned(
            bottom: MediaQuery.of(context).padding.bottom + 20,
            left: 0,
            right: 0,
            child: Center(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                decoration: BoxDecoration(
                  color: Colors.black.withValues(alpha: 0.6),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(PhosphorIcons.magnifyingGlassPlus(), color: Colors.white70, size: 14),
                    const SizedBox(width: 6),
                    Text(
                      'Cubit untuk memperbesar',
                      style: GoogleFonts.hankenGrotesk(
                        color: Colors.white70,
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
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
}

/// Animated pulsing dot for real-time status display
class _PulsingStatusDot extends StatefulWidget {
  final bool isOpen;
  const _PulsingStatusDot({required this.isOpen});

  @override
  State<_PulsingStatusDot> createState() => _PulsingStatusDotState();
}

class _PulsingStatusDotState extends State<_PulsingStatusDot>
    with SingleTickerProviderStateMixin {
  late AnimationController _ctrl;
  late Animation<double> _anim;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(vsync: this, duration: const Duration(seconds: 1))
      ..repeat(reverse: true);
    _anim = Tween<double>(begin: 0.5, end: 1.0).animate(
      CurvedAnimation(parent: _ctrl, curve: Curves.easeInOut),
    );
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    const color = Colors.white;
    return AnimatedBuilder(
      animation: _anim,
      builder: (_, __) => Container(
        width: 7,
        height: 7,
        decoration: BoxDecoration(
          color: color.withValues(alpha: _anim.value),
          shape: BoxShape.circle,
          boxShadow: [
            BoxShadow(
              color: color.withValues(alpha: _anim.value * 0.5),
              blurRadius: 4,
              spreadRadius: 1,
            ),
          ],
        ),
      ),
    );
  }
}
