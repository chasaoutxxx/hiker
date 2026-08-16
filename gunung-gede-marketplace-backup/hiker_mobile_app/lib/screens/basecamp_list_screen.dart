import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/app_background.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/basecamp_cover_image.dart';
import '../core/widgets/app_shimmer.dart';
import '../services/api_service.dart';
import 'basecamp_detail_screen.dart';
import 'notification_screen.dart';
import '../widgets/activity_ticker.dart';

class BasecampListScreen extends StatefulWidget {
  const BasecampListScreen({super.key});

  @override
  State<BasecampListScreen> createState() => _BasecampListScreenState();
}

class _BasecampListScreenState extends State<BasecampListScreen> {
  bool _isLoading = true;
  int? _selectedTrailId;
  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = "";
  Map<String, dynamic>? _tickerData;
  final Map<String, Map<String, dynamic>> _quotaCache = {};

  @override
  void initState() {
    super.initState();
    _loadData();
    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.toLowerCase();
      });
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadData({bool force = false}) async {
    final api = Provider.of<ApiService>(context, listen: false);
    // Show cached data instantly
    if (api.trails.isNotEmpty || api.basecamps.isNotEmpty) {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
    // Always fetch fresh data from API (cache shows instantly, API refreshes)
    await Future.wait([api.fetchTrails(), api.fetchBasecamps()]);
    await _loadTicker(api);
    await _loadQuotas(api);
    if (mounted) {
      setState(() {
        _isLoading = false;
      });
    }
  }

  Future<void> _loadTicker(ApiService api) async {
    final data = await api.fetchActivityTicker();
    if (mounted) setState(() => _tickerData = data);
  }

  Future<void> _loadQuotas(ApiService api) async {
    final basecamps = api.basecamps;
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
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final basecamps = _filteredBasecamps(api);

    return AppBackground(
      type: BackgroundType.forest,
      showPattern: true,
      opacity: 0.03,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: GedeAppBar(
          title: 'Jelajahi Basecamp',
          backgroundColor: const Color(0xFF012D1D),
          actions: [
            Consumer<ApiService>(
              builder: (context, api, _) => Stack(
                clipBehavior: Clip.none,
                children: [
                  IconButton(
                    icon: const Icon(
                      Icons.notifications_outlined,
                      color: Colors.white,
                      size: 24,
                    ),
                    onPressed: () => Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => const NotificationScreen(),
                      ),
                    ),
                  ),
                  if (api.unreadNotificationCount > 0)
                    Positioned(
                      right: 6,
                      top: 8,
                      child: Container(
                        padding: const EdgeInsets.all(4),
                        decoration: const BoxDecoration(
                          color: Colors.red,
                          shape: BoxShape.circle,
                        ),
                        constraints: const BoxConstraints(
                          minWidth: 18,
                          minHeight: 18,
                        ),
                        child: Text(
                          '${api.unreadNotificationCount}',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(1.0),
            child: Container(
              color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
              height: 1.0,
            ),
          ),
        ),
        body: _isLoading
            ? Padding(
                padding: const EdgeInsets.all(16),
                child: ListView.builder(
                  itemCount: 6,
                  itemBuilder: (_, __) => const Padding(
                    padding: EdgeInsets.only(bottom: 12),
                    child: AppShimmer.rectangular(
                      height: 120,
                      borderRadius: BorderRadius.all(Radius.circular(12)),
                    ),
                  ),
                ),
              )
            : Column(
                children: [
                  // Live activity ticker
                  if (_tickerData != null) ActivityTicker(data: _tickerData),

                  // Search Row
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 12),
                    child: Container(
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.04),
                            blurRadius: 10,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: TextField(
                        controller: _searchController,
                        decoration: InputDecoration(
                          hintText: 'Cari basecamp...',
                          hintStyle: GoogleFonts.hankenGrotesk(
                            color: GedeTrekColors.outline,
                            fontSize: 14,
                          ),
                          prefixIcon: const Icon(
                            Icons.search_rounded,
                            color: GedeTrekColors.outlineVariant,
                          ),
                          suffixIcon: _searchQuery.isNotEmpty
                              ? IconButton(
                                  icon: const Icon(
                                    Icons.clear_rounded,
                                    color: GedeTrekColors.outlineVariant,
                                    size: 18,
                                  ),
                                  onPressed: () => _searchController.clear(),
                                )
                              : null,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(8),
                            borderSide: BorderSide.none,
                          ),
                          contentPadding: const EdgeInsets.symmetric(
                            vertical: 14,
                          ),
                        ),
                      ),
                    ),
                  ),

                  // Filter chips section
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: _buildTrailChips(api),
                  ),

                  // Basecamp list counter and Grid
                  Expanded(
                    child: RefreshIndicator(
                      color: GedeTrekColors.primary,
                      onRefresh: () => _loadData(force: true),
                      child: CustomScrollView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        slivers: [
                          // Basecamp list counter
                          SliverToBoxAdapter(
                            child: Padding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 16,
                                vertical: 4,
                              ),
                              child: Text(
                                'Menampilkan ${basecamps.length} basecamp',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: GedeTrekColors.onSurfaceVariant,
                                ),
                              ),
                            ),
                          ),

                          // Basecamp Grid (2 columns)
                          if (basecamps.isEmpty)
                            SliverFillRemaining(
                              hasScrollBody: false,
                              child: Center(child: _buildEmptyState()),
                            )
                          else
                            SliverPadding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 16,
                                vertical: 8,
                              ),
                              sliver: SliverList(
                                delegate: SliverChildBuilderDelegate((
                                  context,
                                  index,
                                ) {
                                  return Padding(
                                    padding: const EdgeInsets.only(bottom: 12),
                                    child: _buildBasecampListCard(
                                      basecamps[index],
                                    ),
                                  );
                                }, childCount: basecamps.length),
                              ),
                            ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
      ), // Closing parenthesis for Scaffold
    ); // Closing parenthesis for AppBackground
  }

  Widget _buildTrailChips(ApiService api) {
    final trails = api.trails;
    return SizedBox(
      height: 42,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16),
        children: [
          _trailChip('Semua Jalur', null),
          ...trails.map((trail) {
            final id = trail['id'] as int?;
            final name = trail['name'] ?? 'Jalur';
            return id == null ? const SizedBox.shrink() : _trailChip(name, id);
          }),
        ],
      ),
    );
  }

  Widget _trailChip(String label, int? id) {
    final selected = _selectedTrailId == id;
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: GestureDetector(
        onTap: () => setState(() {
          _selectedTrailId = id;
        }),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          decoration: BoxDecoration(
            color: selected ? GedeTrekColors.primary : Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: selected
                  ? GedeTrekColors.primary
                  : GedeTrekColors.surfaceContainerLow,
              width: 1,
            ),
            boxShadow: selected
                ? [
                    BoxShadow(
                      color: GedeTrekColors.primary.withValues(alpha: 0.2),
                      blurRadius: 8,
                      offset: const Offset(0, 3),
                    ),
                  ]
                : [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.02),
                      blurRadius: 4,
                      offset: const Offset(0, 1),
                    ),
                  ],
          ),
          child: Text(
            label,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: selected ? Colors.white : GedeTrekColors.onSurfaceVariant,
            ),
          ),
        ),
      ),
    );
  }

  List<dynamic> _filteredBasecamps(ApiService api) {
    var list = api.basecamps;
    if (_selectedTrailId != null) {
      list = list.where((bc) {
        final trail = bc['trail'] as Map<String, dynamic>?;
        return trail != null && trail['id'] == _selectedTrailId;
      }).toList();
    }
    if (_searchQuery.isNotEmpty) {
      list = list.where((bc) {
        final name = (bc['name'] ?? '').toString().toLowerCase();
        final trailName =
            ((bc['trail'] as Map<String, dynamic>?)?['name'] ?? '')
                .toString()
                .toLowerCase();
        return name.contains(_searchQuery) || trailName.contains(_searchQuery);
      }).toList();
    }
    return list;
  }

  Widget _buildEmptyState() {
    return AppEmptyStateWidget(
      icon: GedeTrekIconGlyph.cabin,
      title: 'Tidak ada basecamp ditemukan',
      message:
          'Cobalah mengubah kata kunci pencarian atau memilih filter jalur yang berbeda.',
    );
  }

  Widget _buildBasecampListCard(Map<String, dynamic> bc) {
    final name = bc['name'] ?? 'Basecamp';
    final slug = bc['slug'] ?? '';
    final trailName = (bc['trail'] as Map<String, dynamic>?)?['name'] ?? '-';
    final cover = bc['cover_image'] as String?;
    final rating = bc['rating_average'];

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
        height: 90, // extremely compact height
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.04),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
          border: Border.all(
            color: GedeTrekColors.surfaceContainerLowest,
            width: 1,
          ),
        ),
        child: Row(
          children: [
            // Image on left
            SizedBox(
              width: 110,
              height: double.infinity,
              child: Stack(
                children: [
                  Positioned.fill(
                    child: ClipRRect(
                      borderRadius: const BorderRadius.horizontal(
                        left: Radius.circular(11),
                      ),
                      child: BasecampCoverImage(coverUrl: cover),
                    ),
                  ),
                  Positioned(
                    top: 8,
                    left: 8,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: GedeTrekColors.primary.withValues(alpha: 0.9),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        trailName,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            // Text on right
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Text(
                            name,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 13,
                              fontWeight: FontWeight.w900,
                              color: GedeTrekColors.onSurface,
                            ),
                          ),
                        ),
                        Row(
                          children: [
                            const Icon(
                              Icons.star_rounded,
                              size: 12,
                              color: GedeTrekColors.warning,
                            ),
                            const SizedBox(width: 2),
                            Text(
                              rating != null ? rating.toString() : '4.8',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                color: GedeTrekColors.onSurface,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                    Row(
                      children: [
                        Text(
                          'Jalur $trailName',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            color: GedeTrekColors.secondary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                    const Spacer(),
                    _buildQuotaRow(slug),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuotaRow(String slug) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.end,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(
            color: GedeTrekColors.primary,
            borderRadius: BorderRadius.circular(8),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                'Detail & Booking',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: Colors.white,
                ),
              ),
              const SizedBox(width: 4),
              const Icon(
                Icons.arrow_forward_rounded,
                size: 10,
                color: Colors.white,
              ),
            ],
          ),
        ),
      ],
    );
  }
}
