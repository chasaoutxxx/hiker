import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/models/basecamp_model.dart';
import '../core/models/package_model.dart';
import '../core/utils/formatters.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/optimized_image.dart';
import '../services/api_service.dart';
import '../core/widgets/mountain_snackbar.dart';
import 'form_pendaftaran_screen.dart';
import 'login_screen.dart';

class PackageDetailScreen extends StatefulWidget {
  final PackageModel package;
  final int? basecampId;
  final int? trailId;
  final String? basecampSlug;

  const PackageDetailScreen({
    super.key,
    required this.package,
    this.basecampId,
    this.trailId,
    this.basecampSlug,
  });

  @override
  State<PackageDetailScreen> createState() => _PackageDetailScreenState();
}

class _PackageDetailScreenState extends State<PackageDetailScreen> {
  BasecampModel? _basecamp;
  bool _isLoading = true;
  final Map<int, int> _rentalSelection = {};

  PackageModel get package => widget.package;
  int? get basecampId => widget.basecampId;
  int? get trailId => widget.trailId;

  @override
  void initState() {
    super.initState();
    if (widget.basecampSlug != null && widget.basecampSlug!.isNotEmpty) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _loadBasecamp();
      });
    } else {
      _isLoading = false;
    }
  }

  Future<void> _loadBasecamp() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final detail = await api.fetchBasecampDetail(widget.basecampSlug!);
    if (mounted) {
      setState(() {
        if (detail != null) {
          _basecamp = BasecampModel.fromJson(detail);
        }
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Detail Paket',
      ),
      bottomNavigationBar: _buildBottomBar(context),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildPackageInfoCard(),
                  const SizedBox(height: 16),
                  _buildPriceSection(),
                  if (package.description != null) ...[
                    const SizedBox(height: 16),
                    _buildSectionCard('Deskripsi', package.description!),
                  ],
                  if (package.includes != null && package.includes!.isNotEmpty) ...[
                    const SizedBox(height: 16),
                    _buildListSectionCard(
                      'Termasuk',
                      package.includes!,
                      Icons.check_circle,
                      GedeTrekColors.success,
                    ),
                  ],
                  if (package.excludes != null && package.excludes!.isNotEmpty) ...[
                    const SizedBox(height: 16),
                    _buildListSectionCard(
                      'Tidak Termasuk',
                      package.excludes!,
                      Icons.cancel,
                      GedeTrekColors.error,
                    ),
                  ],
                  if (package.itinerary != null && package.itinerary!.isNotEmpty) ...[
                    const SizedBox(height: 16),
                    _buildItinerarySection(),
                  ],
                  if (_basecamp != null) ...[
                    const SizedBox(height: 16),
                    _buildFacilitiesSection(),
                    const SizedBox(height: 16),
                    _buildRentalSelectionSection(),
                  ],
                  const SizedBox(height: 100),
                ],
              ),
            ),
    );
  }

  Widget _buildPackageInfoCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            package.typeLabel,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 20,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              _chip(
                Icons.people,
                '${package.minParticipants}-${package.maxParticipants} org',
              ),
              const SizedBox(width: 8),
              _chip(
                Icons.calendar_today,
                '${package.durationDays} hari${package.durationNights != null ? ' ${package.durationNights} malam' : ''}',
              ),
            ],
          ),
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
            decoration: BoxDecoration(
              color: GedeTrekColors.primaryContainer,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GedeTrekColors.secondary.withValues(alpha: 0.3)),
            ),
            child: Row(
              children: [
                const Icon(
                  Icons.storefront_rounded,
                  size: 16,
                  color: GedeTrekColors.primary,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    'Pilihan Basecamp kedatangan dikonfirmasi 1x saat booking dan terkunci permanen setelah lunas',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: GedeTrekColors.primary,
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

  Widget _chip(IconData icon, String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: GedeTrekColors.primary.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: GedeTrekColors.primary),
          const SizedBox(width: 4),
          Text(
            label,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              color: GedeTrekColors.primary,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPriceSection() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Harga',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    color: GedeTrekColors.outline,
                  ),
                ),
                const SizedBox(height: 4),
                if (package.hasDiscount) ...[
                  Text(
                    CurrencyFormatter.format(package.originalPrice),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 14,
                      color: GedeTrekColors.outline,
                      decoration: TextDecoration.lineThrough,
                    ),
                  ),
                  Text(
                    CurrencyFormatter.format(package.finalPrice),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 24,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                ] else
                  Text(
                    CurrencyFormatter.format(package.price),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 24,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                Text(
                  '/ orang',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    color: GedeTrekColors.outline,
                  ),
                ),
              ],
            ),
          ),
          if (package.hasDiscount)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: GedeTrekColors.error.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                'Diskon ${package.discountPercentage.toInt()}%',
                style: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.error,
                  fontSize: 14,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildSectionCard(String title, String content) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.primary,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            content,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 14,
              height: 1.6,
              color: GedeTrekColors.textSecondary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildListSectionCard(
    String title,
    List<String> items,
    IconData icon,
    Color color,
  ) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title.toUpperCase(),
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.bold,
              color: GedeTrekColors.primary,
            ),
          ),
          const SizedBox(height: 12),
          ...items.map(
            (item) => Padding(
              padding: const EdgeInsets.only(bottom: 6),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(icon, size: 18, color: color),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      item,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 14,
                        color: GedeTrekColors.textSecondary,
                      ),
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

  Widget _buildItinerarySection() {
    final items = package.itinerary!;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'ITINERARY',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.bold,
              color: GedeTrekColors.primary,
            ),
          ),
          const SizedBox(height: 12),
          ...items.asMap().entries.map((entry) {
            final i = entry.key + 1;
            final item = entry.value;
            final title = item is Map
                ? (item['title'] ?? 'Hari $i')
                : 'Hari $i';
            final desc = item is Map
                ? (item['description'] ?? '')
                : item.toString();
            final isLast = i == items.length;
            return IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(
                    width: 24,
                    child: Column(
                      children: [
                        Container(
                          width: 12,
                          height: 12,
                          margin: const EdgeInsets.only(top: 4),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primary,
                            shape: BoxShape.circle,
                          ),
                        ),
                        if (!isLast)
                          Expanded(
                            child: Container(
                              width: 1.5,
                              color: GedeTrekColors.primary
                                  .withValues(alpha: 0.25),
                            ),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Container(
                      margin: const EdgeInsets.only(bottom: 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            title.toString(),
                            style: GoogleFonts.hankenGrotesk(
                              fontWeight: FontWeight.w700,
                              fontSize: 14,
                              color: GedeTrekColors.textPrimary,
                            ),
                          ),
                          if (desc.isNotEmpty) ...[
                            const SizedBox(height: 2),
                            Text(
                              desc.toString(),
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 13,
                                color: GedeTrekColors.textSecondary,
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }

  Widget _buildFacilitiesSection() {
    final facilities = _basecamp?.facilities;
    if (facilities == null || facilities.isEmpty) {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
        ),
        child: Text(
          'Belum ada informasi fasilitas',
          style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.outline),
        ),
      );
    }

    IconData getFacilityIcon(String facilityName) {
      final lowerName = facilityName.toLowerCase();
      if (lowerName.contains('toilet') || lowerName.contains('wc')) {
        return Icons.wc;
      }
      if (lowerName.contains('parkir')) return Icons.local_parking;
      if (lowerName.contains('masjid') ||
          lowerName.contains('mushola') ||
          lowerName.contains('ibadah')) {
        return Icons.mosque;
      }
      if (lowerName.contains('warung') || lowerName.contains('makan')) {
        return Icons.restaurant;
      }
      if (lowerName.contains('listrik') || lowerName.contains('cas')) {
        return Icons.electrical_services;
      }
      if (lowerName.contains('kesehatan') || lowerName.contains('medis')) {
        return Icons.medical_services;
      }
      if (lowerName.contains('wifi') || lowerName.contains('internet')) {
        return Icons.wifi;
      }
      if (lowerName.contains('sampah')) return Icons.delete_outline;
      return Icons.check_circle_outline;
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Fasilitas Basecamp',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.primary,
            ),
          ),
          const SizedBox(height: 12),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 3,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
              childAspectRatio: 1.0,
            ),
            itemCount: facilities.length,
            itemBuilder: (context, index) {
              final facility = facilities[index];
              String name = '';
              bool isAvailable = true;

              if (facility is Map) {
                name = (facility['name'] ?? '').toString();
                isAvailable = facility['pivot'] != null
                    ? (facility['pivot']['is_available'] == 1 ||
                          facility['pivot']['is_available'] == true ||
                          facility['pivot']['is_available'] == '1')
                    : true;
              } else {
                name = facility.toString();
              }

              if (name.isEmpty) return const SizedBox.shrink();

              return Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: isAvailable
                      ? Colors.white
                      : GedeTrekColors.outlineVariant.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(
                    color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
                  ),
                ),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(
                        color: isAvailable
                            ? GedeTrekColors.primary.withValues(alpha: 0.08)
                            : GedeTrekColors.outlineVariant.withValues(
                                alpha: 0.1,
                              ),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        getFacilityIcon(name),
                        size: 20,
                        color: isAvailable
                            ? GedeTrekColors.primary
                            : GedeTrekColors.outline,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      name,
                      textAlign: TextAlign.center,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: isAvailable
                            ? GedeTrekColors.textPrimary
                            : GedeTrekColors.outline,
                        fontWeight: FontWeight.bold,
                        height: 1.1,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildRentalSelectionSection() {
    final rentalItems = _basecamp?.rentalItems;
    if (rentalItems == null || rentalItems.isEmpty) {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
        ),
        child: Text(
          'Belum ada alat yang disewakan',
          style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.outline),
        ),
      );
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Sewa Alat Pendakian',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.primary,
            ),
          ),
          const SizedBox(height: 12),
          ...rentalItems.map((item) {
            final id = SafeParser.parseInt(item['id']);
            final selectedQty = _rentalSelection[id] ?? 0;
            final stock = SafeParser.parseInt(
              item['stock'] ?? item['stock_available'] ?? 0,
            );
            final price =
                double.tryParse(
                  (item['price'] ?? item['price_per_day'] ?? 0).toString(),
                ) ??
                0.0;

            return Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: GedeTrekColors.surfaceContainerLowest,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: GedeTrekColors.outlineVariant),
              ),
              child: Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: item['cover_image'] != null
                        ? OptimizedImage(
                            imageUrl: formatImageUrl(item['cover_image']),
                            width: 60,
                            height: 60,
                            fit: BoxFit.cover,
                            errorWidget: Container(
                              width: 60,
                              height: 60,
                              color: GedeTrekColors.outlineVariant,
                            ),
                          )
                        : Container(
                            width: 60,
                            height: 60,
                            color: GedeTrekColors.outlineVariant,
                          ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          item['name'] ?? '',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '${CurrencyFormatter.format(price)} /hari',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: GedeTrekColors.primary,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          'Stok: $stock',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            color: GedeTrekColors.onSurfaceVariant,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Row(
                    children: [
                      GestureDetector(
                        onTap: selectedQty > 0
                            ? () => setState(
                                () => _rentalSelection[id] = selectedQty - 1,
                              )
                            : null,
                        child: Container(
                          width: 34,
                          height: 34,
                          decoration: BoxDecoration(
                            color: GedeTrekColors.surfaceContainerLow,
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(Icons.remove, size: 18),
                        ),
                      ),
                      const SizedBox(width: 8),
                      SizedBox(
                        width: 34,
                        child: Center(
                          child: Text(
                            '$selectedQty',
                            style: GoogleFonts.hankenGrotesk(
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      GestureDetector(
                        onTap: selectedQty < stock
                            ? () => setState(
                                () => _rentalSelection[id] = selectedQty + 1,
                              )
                            : null,
                        child: Container(
                          width: 34,
                          height: 34,
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primaryFixed,
                            shape: BoxShape.circle,
                          ),
                          child: const Icon(
                            Icons.add,
                            size: 18,
                            color: GedeTrekColors.primary,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            );
          }),
          if (_rentalSelection.values.any((qty) => qty > 0)) ...[
            const SizedBox(height: 12),
            Text(
              'Jumlah sewa akan diteruskan ke halaman berikutnya.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                color: GedeTrekColors.onSurfaceVariant,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildBottomBar(BuildContext context) {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 12,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: SafeArea(
        child: Consumer<ApiService>(
          builder: (context, api, _) {
            final isClosed = !api.isMountainOpen;
            return SizedBox(
              width: double.infinity,
              height: 50,
              child: ElevatedButton(
                onPressed: () {
                  final apiPkg = Provider.of<ApiService>(context, listen: false);
                  if (!apiPkg.isLoggedIn) {
                    Navigator.push(context, MaterialPageRoute(builder: (_) => const LoginScreen()));
                    return;
                  }
                  if (isClosed) {
                    MountainSnackbar.error(
                      context,
                      'Pendakian Gunung Gede sedang ditutup sementara.',
                    );
                    return;
                  }
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => FormPendaftaranScreen(
                        initialBasecampId: basecampId,
                        initialPackageId: package.id,
                        initialTrailId: trailId,
                        isBasecampLocked: false,
                        initialRentalSelection: _rentalSelection.isNotEmpty
                            ? Map.from(_rentalSelection)
                            : null,
                      ),
                    ),
                  );
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: isClosed ? const Color(0xFF881337) : GedeTrekColors.primary,
                  foregroundColor: Colors.white,
                  shape: const StadiumBorder(),
                  elevation: 0,
                ),
                child: Text(
                  isClosed ? 'Pendakian Ditutup' : 'Daftar Sekarang',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}
