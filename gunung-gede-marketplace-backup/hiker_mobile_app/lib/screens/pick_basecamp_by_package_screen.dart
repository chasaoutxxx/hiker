import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/app_shimmer.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../services/api_service.dart';
import 'form_pendaftaran_screen.dart';
import '../core/widgets/basecamp_cover_image.dart';

/// Halaman perantara: menampilkan basecamp yang memiliki paket dengan
/// tipe/kategori yang sama dengan paket yang dipilih di dashboard.
/// Hanya basecamp di jalur (trail) yang sama dengan paket asal yang ditampilkan
/// (paritas dengan web checkoutForm). Setelah user memilih basecamp,
/// lanjut ke form booking dengan prefill.
class PickBasecampByPackageScreen extends StatefulWidget {
  final String packageType;
  final String packageName;
  final int? trailId; // jalur paket asal dari dashboard
  final Map<String, dynamic> package; // paket asal dari dashboard

  const PickBasecampByPackageScreen({
    super.key,
    required this.packageType,
    required this.packageName,
    this.trailId,
    required this.package,
  });

  @override
  State<PickBasecampByPackageScreen> createState() =>
      _PickBasecampByPackageScreenState();
}

class _PickBasecampByPackageScreenState
    extends State<PickBasecampByPackageScreen> {
  bool _isLoading = true;
  List<dynamic> _basecamps = [];
  int? _selectedTrailId;
  String? _currentPackageType;
  Map<String, dynamic>? _currentPackage;

  String get activePackageType => _currentPackageType ?? widget.packageType;
  Map<String, dynamic> get activePackage => _currentPackage ?? widget.package;

  final List<Map<String, dynamic>> allPackageTypes = [
    {
      'type': 'reguler',
      'name': 'Reguler',
      'description':
          'Paket pendakian standar dengan fasilitas dasar pendaftaran izin masuk.',
      'color': GedeTrekColors.primary,
      'icon': Icons.hiking_outlined,
    },
    {
      'type': 'lengkap',
      'name': 'Lengkap',
      'description':
          'Fasilitas komplit termasuk peralatan tenda, logistik makanan, porter, dan guide.',
      'color': GedeTrekColors.primary,
      'icon': Icons.campaign_outlined,
    },
    {
      'type': 'open_trip',
      'name': 'Open Trip',
      'description':
          'Gabung rombongan dengan pendaki lain. Lebih seru, hemat, dan dapat teman baru.',
      'color': GedeTrekColors.primary,
      'icon': Icons.terrain_outlined,
    },
    {
      'type': 'private_trip',
      'name': 'Private Trip',
      'description':
          'Pendakian eksklusif dan privat khusus untuk grup Anda dengan pelayanan maksimal.',
      'color': GedeTrekColors.primary,
      'icon': Icons.filter_hdr_outlined,
    },
  ];

  int get _startingPrice {
    int minPrice = -1;
    for (final bc in _basecamps) {
      final packages = bc['packages'];
      if (packages is List) {
        for (final p in packages) {
          final type = p['type']?.toString().toLowerCase() ?? '';
          final match = activePackageType == 'reguler'
              ? (type == 'reguler' || type == 'regular')
              : activePackageType == 'private_trip'
              ? (type == 'private_trip' || type == 'private')
              : type == activePackageType;
          if (match) {
            final price = SafeParser.parseInt(p['final_price'] ?? p['price']);
            if (price > 0) {
              if (minPrice == -1 || price < minPrice) {
                minPrice = price;
              }
            }
          }
        }
      }
    }
    return minPrice > 0 ? minPrice : 0;
  }

  int get _minParticipants {
    int minP = -1;
    for (final bc in _basecamps) {
      final packages = bc['packages'];
      if (packages is List) {
        for (final p in packages) {
          final type = p['type']?.toString().toLowerCase() ?? '';
          final match = activePackageType == 'reguler'
              ? (type == 'reguler' || type == 'regular')
              : activePackageType == 'private_trip'
              ? (type == 'private_trip' || type == 'private')
              : type == activePackageType;
          if (match) {
            final pCount = SafeParser.parseInt(p['min_participants']);
            if (pCount > 0) {
              if (minP == -1 || pCount < minP) {
                minP = pCount;
              }
            }
          }
        }
      }
    }
    return minP > 0 ? minP : 1;
  }

  @override
  void initState() {
    super.initState();
    _currentPackageType = widget.packageType;
    _currentPackage = widget.package;
    _load();
  }

  Future<void> _load() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchBasecampsByPackageType(
      activePackageType,
      trailId: widget.trailId,
    );
    if (mounted) {
      final trailsMap = <int, Map<String, dynamic>>{};
      for (final bc in data) {
        final trail = bc['trail'] as Map<String, dynamic>?;
        if (trail != null && trail['id'] != null) {
          final tid = SafeParser.parseInt(trail['id']);
          if (tid > 0) {
            trailsMap[tid] = trail;
          }
        }
      }
      final trailsList = trailsMap.values.toList();

      setState(() {
        _basecamps = data;
        _isLoading = false;
        final hasCurrentTrail = trailsList.any(
          (t) => SafeParser.parseInt(t['id']) == _selectedTrailId,
        );
        if (trailsList.isNotEmpty &&
            (!hasCurrentTrail || _selectedTrailId == null)) {
          _selectedTrailId = SafeParser.parseInt(trailsList.first['id']);
        } else if (trailsList.isEmpty) {
          _selectedTrailId = null;
        }
      });
    }
  }

  Map<String, dynamic>? _firstPackageOfType(Map<String, dynamic> bc) {
    final packages = bc['packages'];
    if (packages is List) {
      for (final p in packages) {
        if (p is Map<String, dynamic>) {
          return p;
        }
      }
    }
    return null;
  }

  Widget _buildPackageInfoCard() {
    final name = activePackage['name'] ?? widget.packageName;
    final description =
        activePackage['description'] ??
        'Paket pendakian resmi dengan layanan pendampingan dan kemudahan izin masuk SIMAKSI.';

    final startPrice = _startingPrice;
    final finalPrice = startPrice > 0
        ? startPrice
        : SafeParser.parseInt(
            activePackage['final_price'] ?? activePackage['price'] ?? 0,
          );

    final minParticipantsRaw = _minParticipants;
    final minParticipants = minParticipantsRaw > 0
        ? minParticipantsRaw
        : SafeParser.parseInt(activePackage['min_participants'] ?? 1);

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
        ),
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF012D1D).withValues(alpha: 0.25),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: Stack(
          children: [
            // Decorative Mountain Outline Graphic Background
            Positioned(
              right: -20,
              bottom: -20,
              child: Opacity(
                opacity: 0.12,
                child: const Icon(
                  Icons.terrain_rounded,
                  size: 155,
                  color: Colors.white,
                ),
              ),
            ),
            // Decorative Circle Blur Glow
            Positioned(
              top: -30,
              left: -30,
              child: Container(
                width: 110,
                height: 110,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: Colors.white.withValues(alpha: 0.06),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Title
                  Text(
                    name,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 17,
                      fontWeight: FontWeight.w900,
                      color: Colors.white,
                      letterSpacing: -0.02,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 6),

                  // Description
                  Text(
                    description,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w400,
                      color: Colors.white.withValues(alpha: 0.85),
                      height: 1.45,
                    ),
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 14),

                  // Glassmorphic Highlights Footer Bar
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 10,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.22),
                        width: 1,
                      ),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        // Left: Min participants
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(5),
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.18),
                                shape: BoxShape.circle,
                              ),
                              child: const Icon(
                                Icons.groups_rounded,
                                size: 14,
                                color: Colors.white,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'KAPASITAS MINIMAL',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 8.5,
                                    fontWeight: FontWeight.w800,
                                    color: Colors.teal.shade100,
                                    letterSpacing: 0.5,
                                  ),
                                ),
                                Text(
                                  '$minParticipants Orang / Kelompok',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w800,
                                    color: Colors.white,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),

                        // Right: Starting Price
                        if (finalPrice > 0)
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Text(
                                'HARGA HIKING',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 8.5,
                                  fontWeight: FontWeight.w800,
                                  color: Colors.teal.shade100,
                                  letterSpacing: 0.5,
                                ),
                              ),
                              Row(
                                children: [
                                  Text(
                                    'Mulai ',
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 10,
                                      fontWeight: FontWeight.w600,
                                      color: Colors.white.withValues(
                                        alpha: 0.8,
                                      ),
                                    ),
                                  ),
                                  Text(
                                    CurrencyFormatter.format(finalPrice),
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w900,
                                      color: const Color(
                                        0xFFFDE047,
                                      ), // Vibrant Gold
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                      ],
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

  Widget _buildTrailTabBar(List<Map<String, dynamic>> uniqueTrails) {
    return Container(
      decoration: BoxDecoration(
        border: Border(
          bottom: BorderSide(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
            width: 1,
          ),
        ),
      ),
      child: Row(
        children: uniqueTrails.map((trail) {
          final tid = SafeParser.parseInt(trail['id']);
          final tname = trail['name'] ?? 'Jalur';
          final isSelected = _selectedTrailId == tid;

          return Expanded(
            child: GestureDetector(
              onTap: () {
                setState(() {
                  _selectedTrailId = tid;
                });
              },
              child: Container(
                padding: const EdgeInsets.symmetric(vertical: 12),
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
                alignment: Alignment.center,
                child: Text(
                  'Jalur $tname',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: isSelected ? FontWeight.w900 : FontWeight.w700,
                    color: isSelected
                        ? GedeTrekColors.primary
                        : GedeTrekColors.outline,
                  ),
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildPackageTypeFilter() {
    final api = Provider.of<ApiService>(context, listen: false);
    final knownTypesMap = {for (var pt in allPackageTypes) pt['type']: pt};

    final Set<String> activeTypes = {};
    for (final p in api.featuredPackages) {
      final t = p['type']?.toString().toLowerCase() ?? '';
      if (t.isNotEmpty) {
        final mapped = t == 'private'
            ? 'private_trip'
            : (t == 'regular' ? 'reguler' : t);
        activeTypes.add(mapped);
      }
    }
    for (final bc in _basecamps) {
      final packages = bc['packages'];
      if (packages is List) {
        for (final p in packages) {
          final t = p['type']?.toString().toLowerCase() ?? '';
          if (t.isNotEmpty) {
            final mapped = t == 'private'
                ? 'private_trip'
                : (t == 'regular' ? 'reguler' : t);
            activeTypes.add(mapped);
          }
        }
      }
    }

    activeTypes.add(widget.packageType);
    if (_currentPackageType != null) {
      activeTypes.add(_currentPackageType!);
    }

    final List<Map<String, dynamic>> filteredTabs = [];
    for (final typeKey in activeTypes) {
      if (knownTypesMap.containsKey(typeKey)) {
        filteredTabs.add(knownTypesMap[typeKey]!);
      } else {
        final label = typeKey
            .replaceAll('_', ' ')
            .split(' ')
            .map(
              (w) => w.isEmpty ? '' : '${w[0].toUpperCase()}${w.substring(1)}',
            )
            .join(' ');
        filteredTabs.add({
          'type': typeKey,
          'name': label,
          'description': 'Paket pendakian $label.',
          'color': GedeTrekColors.primary,
          'icon': Icons.terrain_outlined,
        });
      }
    }

    return SizedBox(
      height: 38,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: filteredTabs.length,
        separatorBuilder: (_, __) => const SizedBox(width: 8),
        itemBuilder: (ctx, idx) {
          final pt = filteredTabs[idx];
          final type = pt['type'] as String;
          final label = pt['name'] as String;
          final isSelected = activePackageType == type;
          final color = pt['color'] as Color;
          final icon = pt['icon'] as IconData;

          return GestureDetector(
            onTap: () {
              if (isSelected) return;
              final realPkg = api.featuredPackages.firstWhere((p) {
                final t = p['type']?.toString().toLowerCase() ?? '';
                final mapped = t == 'private'
                    ? 'private_trip'
                    : (t == 'regular' ? 'reguler' : t);
                return mapped == type;
              }, orElse: () => null);
              setState(() {
                _currentPackageType = type;
                _currentPackage = realPkg ?? pt;
                _isLoading = true;
              });
              _load();
            },
            child: ClipPath(
              clipper: TicketClipper(),
              child: Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 8,
                ),
                decoration: BoxDecoration(
                  color: isSelected
                      ? color
                      : GedeTrekColors.surfaceContainerLow,
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      icon,
                      size: 14,
                      color: isSelected ? Colors.white : color,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      label,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 12,
                        fontWeight: isSelected
                            ? FontWeight.w800
                            : FontWeight.w600,
                        color: isSelected
                            ? Colors.white
                            : GedeTrekColors.primary,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Detail Paket & Basecamp',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1.0,
          ),
        ),
      ),
      body: RefreshIndicator(
        color: GedeTrekColors.primary,
        onRefresh: _load,
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Package Type Tab Filter Selector
                _buildPackageTypeFilter(),
                const SizedBox(height: 16),

                // Explanatory Package info card
                _buildPackageInfoCard(),
                const SizedBox(height: 24),

                // Basecamps List Section (Shows shimmer/loading if _isLoading is true)
                _isLoading
                    ? Padding(
                        padding: const EdgeInsets.only(top: 10),
                        child: Column(
                          children: List.generate(
                            3,
                            (_) => const Padding(
                              padding: EdgeInsets.only(bottom: 12),
                              child: AppShimmer.rectangular(
                                height: 96,
                                borderRadius: BorderRadius.all(
                                  Radius.circular(12),
                                ),
                              ),
                            ),
                          ),
                        ),
                      )
                    : Builder(
                        builder: (context) {
                          final trailsMap = <int, Map<String, dynamic>>{};
                          for (final bc in _basecamps) {
                            final trail = bc['trail'] as Map<String, dynamic>?;
                            if (trail != null && trail['id'] != null) {
                              final tid = SafeParser.parseInt(trail['id']);
                              if (tid > 0) {
                                trailsMap[tid] = trail;
                              }
                            }
                          }
                          final uniqueTrails = trailsMap.values.toList();

                          // Ensure selected trail ID is set if trails are available
                          if (uniqueTrails.isNotEmpty &&
                              _selectedTrailId == null) {
                            _selectedTrailId = SafeParser.parseInt(
                              uniqueTrails.first['id'],
                            );
                          }

                          final displayedBasecamps = _basecamps.where((bc) {
                            final tid = SafeParser.parseInt(bc['trail']?['id']);
                            return tid == _selectedTrailId;
                          }).toList();

                          return Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'PILIH BASECAMP KEDATANGAN',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w800,
                                  color: GedeTrekColors.primary,
                                  letterSpacing: 1.2,
                                ),
                              ),
                              if (uniqueTrails.length > 1) ...[
                                const SizedBox(height: 14),
                                _buildTrailTabBar(uniqueTrails),
                              ],
                              const SizedBox(height: 12),
                              if (displayedBasecamps.isEmpty)
                                const AppEmptyStateWidget(
                                  icon: GedeTrekIconGlyph.terrain,
                                  title: 'Basecamp belum tersedia',
                                  message:
                                      'Saat ini belum ada basecamp dengan paket kategori ini untuk jalur ini.',
                                )
                              else
                                ListView.builder(
                                  shrinkWrap: true,
                                  physics: const NeverScrollableScrollPhysics(),
                                  itemCount: displayedBasecamps.length,
                                  itemBuilder: (context, index) {
                                    return Padding(
                                      padding: const EdgeInsets.only(
                                        bottom: 12,
                                      ),
                                      child: _buildBasecampCard(
                                        displayedBasecamps[index]
                                            as Map<String, dynamic>,
                                      ),
                                    );
                                  },
                                ),
                            ],
                          );
                        },
                      ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildQuotaRow(String slug) {
    return const SizedBox.shrink();
  }

  Widget _buildBasecampCard(Map<String, dynamic> bc) {
    final name = bc['name'] ?? 'Basecamp';
    final slug = bc['slug'] ?? '';
    final trailName = (bc['trail'] as Map<String, dynamic>?)?['name'] ?? '-';
    final cover = bc['cover_image'] as String?;
    final rating = SafeParser.parseDouble(bc['rating_average'], 4.8);
    final pkg = _firstPackageOfType(bc);

    return GestureDetector(
      onTap: () => _onSelectBasecamp(bc, pkg),
      child: Container(
        height: 90,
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
                        borderRadius: BorderRadius.circular(8),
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
                              color: GedeTrekColors.textPrimary,
                            ),
                          ),
                        ),
                        const SizedBox(width: 4),
                        Row(
                          children: [
                            const Icon(
                              Icons.star_rounded,
                              color: Color(0xFFF59E0B),
                              size: 12,
                            ),
                            const SizedBox(width: 2),
                            Text(
                              rating.toStringAsFixed(1),
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                color: GedeTrekColors.textPrimary,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                    const SizedBox(height: 2),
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
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Expanded(child: _buildQuotaRow(slug)),
                        const SizedBox(width: 8),
                        Icon(
                          Icons.chevron_right_rounded,
                          size: 20,
                          color: GedeTrekColors.outline,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _onSelectBasecamp(Map<String, dynamic> bc, Map<String, dynamic>? pkg) {
    final basecampId = SafeParser.parseInt(bc['id']);
    final packageId = SafeParser.parseInt(pkg?['id']);
    final trailId = SafeParser.parseInt(
      (bc['trail'] as Map<String, dynamic>?)?['id'],
    );

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => FormPendaftaranScreen(
          initialBasecampId: basecampId > 0 ? basecampId : null,
          initialPackageId: packageId > 0 ? packageId : null,
          initialTrailId: trailId > 0 ? trailId : null,
          isBasecampLocked: true,
        ),
      ),
    );
  }
}

class TicketClipper extends CustomClipper<Path> {
  @override
  Path getClip(Size size) {
    final path = Path();
    path.lineTo(0, 0);
    // Left notch
    path.lineTo(0, size.height / 2 - 5);
    path.arcToPoint(
      Offset(0, size.height / 2 + 5),
      radius: const Radius.circular(5),
      clockwise: true,
    );
    path.lineTo(0, size.height);
    path.lineTo(size.width, size.height);
    // Right notch
    path.lineTo(size.width, size.height / 2 + 5);
    path.arcToPoint(
      Offset(size.width, size.height / 2 - 5),
      radius: const Radius.circular(5),
      clockwise: true,
    );
    path.lineTo(size.width, 0);
    path.close();
    return path;
  }

  @override
  bool shouldReclip(covariant CustomClipper<Path> oldClipper) => false;
}
