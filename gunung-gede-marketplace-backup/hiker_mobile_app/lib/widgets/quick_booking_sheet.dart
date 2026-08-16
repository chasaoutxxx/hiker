import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../services/api_service.dart';
import '../screens/form_pendaftaran_screen.dart';
import '../screens/login_screen.dart';
import '../core/widgets/mountain_snackbar.dart';

class QuickBookingSheet extends StatefulWidget {
  const QuickBookingSheet({super.key});

  static Future<void> show(BuildContext context) async {
    final api = Provider.of<ApiService>(context, listen: false);
    if (!api.isLoggedIn) {
      Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const LoginScreen()),
      );
      return;
    }
    if (!api.isMountainOpen) {
      MountainSnackbar.error(
        context,
        'Pendakian Gunung Gede sedang ditutup sementara.',
      );
      return;
    }

    await Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const QuickBookingSheet()),
    );
  }

  @override
  State<QuickBookingSheet> createState() => _QuickBookingSheetState();
}

class _QuickBookingSheetState extends State<QuickBookingSheet> {
  int? _selectedTrailId;
  int? _selectedBasecampId;
  int? _selectedPackageId;
  DateTime _selectedDate = DateTime.now().add(const Duration(days: 1));
  int _groupSize = 1;

  List<dynamic> _basecamps = [];
  List<dynamic> _packages = [];
  bool _isLoadingBasecamps = false;
  bool _isLoadingPackages = false;
  
  Map<String, dynamic>? _quotaInfo;
  bool _isCheckingQuota = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initData();
    });
  }

  void _initData() async {
    final api = Provider.of<ApiService>(context, listen: false);
    if (api.trails.isEmpty) {
      await api.fetchTrails();
    }
    if (api.basecamps.isEmpty) {
      await api.fetchBasecamps(force: true);
    }
    if (!mounted) return;

    if (api.trails.isNotEmpty) {
      final firstTrail = api.trails.firstWhere(
        (t) => (t['is_active'] == true || t['is_active'] == 1 || t['is_active'] == '1'),
        orElse: () => api.trails.first,
      );
      final trailId = SafeParser.parseInt(firstTrail['id']);
      if (trailId > 0) {
        _onTrailSelected(trailId);
      }
    }
  }

  void _onTrailSelected(int trailId) async {
    setState(() {
      _selectedTrailId = trailId;
      _selectedBasecampId = null;
      _selectedPackageId = null;
      _basecamps = [];
      _packages = [];
      _quotaInfo = null;
      _isLoadingBasecamps = true;
    });

    final api = Provider.of<ApiService>(context, listen: false);

    // 🚀 0ms INSTANT: Check memory cache first for instant UI response
    List<dynamic> localBcs = api.basecamps.where((bc) {
      final tId = SafeParser.parseInt(bc['trail_id'] ?? bc['trail']?['id']);
      final isActive = bc['is_active'] == true || bc['is_active'] == 1 || bc['is_active'] == '1';
      return tId == trailId && isActive;
    }).toList();

    if (localBcs.isNotEmpty) {
      setState(() {
        _basecamps = localBcs;
        _isLoadingBasecamps = false;
      });
      final firstBc = localBcs.first;
      final bcId = SafeParser.parseInt(firstBc['id']);
      if (bcId > 0) {
        _onBasecampSelected(bcId, firstBc['slug']?.toString() ?? '', bcData: firstBc);
      }
    } else {
      setState(() => _isLoadingBasecamps = true);
    }

    // Background sync to ensure fresh data
    api.fetchBasecampsByTrail(trailId).then((bcs) {
      if (!mounted || bcs.isEmpty) return;
      setState(() {
        _basecamps = bcs;
        _isLoadingBasecamps = false;
      });
    });
  }

  void _onBasecampSelected(int bcId, String slug, {Map<String, dynamic>? bcData}) async {
    setState(() {
      _selectedBasecampId = bcId;
      _selectedPackageId = null;
      _packages = [];
      _quotaInfo = null;
    });

    final api = Provider.of<ApiService>(context, listen: false);

    // 🚀 0ms INSTANT: Look up packages from memory data first
    final targetBc = bcData ?? _basecamps.firstWhere(
      (b) => SafeParser.parseInt(b['id']) == bcId,
      orElse: () => null,
    );

    if (targetBc != null && targetBc['packages'] is List && (targetBc['packages'] as List).isNotEmpty) {
      final pkgList = targetBc['packages'] as List;
      setState(() {
        _packages = pkgList;
        _isLoadingPackages = false;
        _selectedPackageId = SafeParser.parseInt(pkgList.first['id']);
      });
    } else {
      setState(() => _isLoadingPackages = true);
    }

    // Non-blocking background detail & quota sync
    api.fetchBasecampDetail(slug).then((detail) {
      if (!mounted || detail == null || detail['packages'] is! List) return;
      final pkgList = detail['packages'] as List;
      setState(() {
        _packages = pkgList;
        _isLoadingPackages = false;
        if (_selectedPackageId == null && pkgList.isNotEmpty) {
          _selectedPackageId = SafeParser.parseInt(pkgList.first['id']);
        }
      });
    });

    _checkQuota(slug: slug);
  }

  Future<void> _checkQuota({String? slug}) async {
    if (_selectedBasecampId == null) return;
    
    String bcSlug = slug ?? '';
    if (bcSlug.isEmpty) {
      final bc = _basecamps.firstWhere(
        (b) => SafeParser.parseInt(b['id']) == _selectedBasecampId,
        orElse: () => null,
      );
      if (bc != null) bcSlug = bc['slug']?.toString() ?? '';
    }

    if (bcSlug.isEmpty) return;

    setState(() => _isCheckingQuota = true);
    final api = Provider.of<ApiService>(context, listen: false);
    final quotaList = await api.fetchBasecampQuota(bcSlug, days: 14);

    if (!mounted) return;

    if (quotaList != null) {
      final dateStr = DateFormat('yyyy-MM-dd').format(_selectedDate);
      final match = quotaList.cast<Map<String, dynamic>?>().firstWhere(
        (q) => q != null && (q['date'].toString() == dateStr || q['date'].toString().startsWith(dateStr)),
        orElse: () => null,
      );
      setState(() {
        _quotaInfo = match ?? {
          'date': dateStr,
          'quota_limit': 15,
          'quota_used': 0,
          'available': 15,
          'has_quota': true,
        };
        _isCheckingQuota = false;
      });
    } else {
      setState(() => _isCheckingQuota = false);
    }
  }



  Future<void> _pickDateFromCalendar() async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime.now().add(const Duration(days: 1)),
      lastDate: DateTime.now().add(const Duration(days: 90)),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.light(
              primary: GedeTrekColors.primary,
              onPrimary: Colors.white,
              onSurface: Color(0xFF0F172A),
            ),
          ),
          child: child!,
        );
      },
    );

    if (picked != null && picked != _selectedDate) {
      setState(() {
        _selectedDate = picked;
      });
      _checkQuota();
    }
  }

  void _proceedToForm() {
    if (_selectedTrailId == null) {
      MountainSnackbar.error(context, 'Silakan pilih jalur pendakian.');
      return;
    }
    if (_selectedBasecampId == null) {
      MountainSnackbar.error(context, 'Silakan pilih basecamp mitra.');
      return;
    }

    final available = _quotaInfo != null ? SafeParser.parseInt(_quotaInfo!['available'], 15) : 15;
    if (available < _groupSize) {
      MountainSnackbar.error(context, 'Kuota tidak cukup untuk $_groupSize pendaki pada tanggal ini.');
      return;
    }

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => FormPendaftaranScreen(
          initialTrailId: _selectedTrailId,
          initialBasecampId: _selectedBasecampId,
          initialPackageId: _selectedPackageId,
          initialDate: _selectedDate,
          initialGroupSize: _groupSize,
          initialPackages: _packages,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final activeTrails = api.trails.where((t) => t['is_active'] == true || t['is_active'] == 1 || t['is_active'] == '1').toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: GedeTrekColors.primary,
        foregroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_rounded, color: Colors.white),
          onPressed: () => Navigator.pop(context),
        ),
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Booking Cepat',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 17,
                fontWeight: FontWeight.w900,
                color: Colors.white,
              ),
            ),
            Text(
              'Pilihan singkat jalur, basecamp, tanggal & rombongan',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                fontWeight: FontWeight.w500,
                color: Colors.white.withValues(alpha: 0.85),
              ),
            ),
          ],
        ),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(1),
          child: Divider(height: 1, color: GedeTrekColors.primary),
        ),
      ),
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // 1. Pilih Jalur Pendakian (Sleek TabBar Style)
                    _buildSectionTitle('1. PILIH JALUR PENDAKIAN', Icons.terrain_rounded),
                    const SizedBox(height: 8),
                    Container(
                      decoration: const BoxDecoration(
                        color: Colors.white,
                        border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0), width: 1.5)),
                      ),
                      child: Row(
                        children: activeTrails.map((t) {
                          final tId = SafeParser.parseInt(t['id']);
                          final isSelected = tId == _selectedTrailId;
                          final name = (t['name'] ?? 'Jalur').toString().replaceAll('Jalur ', '');

                          return Expanded(
                            child: InkWell(
                              onTap: () => _onTrailSelected(tId),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Padding(
                                    padding: const EdgeInsets.symmetric(vertical: 10),
                                    child: Text(
                                      name,
                                      style: GoogleFonts.hankenGrotesk(
                                        fontSize: 13,
                                        fontWeight: isSelected ? FontWeight.w900 : FontWeight.w600,
                                        color: isSelected ? GedeTrekColors.primary : GedeTrekColors.textSecondary,
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      textAlign: TextAlign.center,
                                    ),
                                  ),
                                  // Active Indicator Bar Underneath
                                  AnimatedContainer(
                                    duration: const Duration(milliseconds: 250),
                                    height: 3,
                                    width: double.infinity,
                                    decoration: BoxDecoration(
                                      color: isSelected ? GedeTrekColors.primary : Colors.transparent,
                                      borderRadius: const BorderRadius.vertical(top: Radius.circular(2)),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          );
                        }).toList(),
                      ),
                    ),

                    const SizedBox(height: 16),

                    // 2. Pilih Basecamp & Paket
                    _buildSectionTitle('2. PILIH BASECAMP MITRA & PAKET', Icons.holiday_village_rounded),
                    const SizedBox(height: 8),
                    if (_isLoadingBasecamps)
                      const Padding(
                        padding: EdgeInsets.all(12),
                        child: Center(child: SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: GedeTrekColors.primary))),
                      )
                    else if (_basecamps.isEmpty)
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: GedeTrekColors.error),
                        ),
                        child: Text(
                          'Tidak ada basecamp aktif di jalur ini.',
                          style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w700, color: GedeTrekColors.error),
                        ),
                      )
                    else
                      Column(
                        children: _basecamps.map((bc) {
                          final bcId = SafeParser.parseInt(bc['id']);
                          final isBcSelected = bcId == _selectedBasecampId;
                          final bcName = bc['name']?.toString() ?? 'Basecamp';
                          final bcAddress = bc['address']?.toString() ?? bc['city']?.toString() ?? 'Kawasan Gede Pangrango';
                          final rawCover = bc['cover_image'] ?? bc['image'] ?? bc['banner_image'];
                          final coverUrl = formatImageUrl(rawCover?.toString() ?? '');

                          return Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            decoration: BoxDecoration(
                              color: isBcSelected ? null : Colors.white,
                              gradient: isBcSelected
                                  ? const LinearGradient(
                                      begin: Alignment.topLeft,
                                      end: Alignment.bottomRight,
                                      colors: [Color(0xFF012D1D), Color(0xFF065F46)],
                                    )
                                  : null,
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(
                                color: isBcSelected ? const Color(0xFF012D1D) : const Color(0xFFE2E8F0),
                                width: isBcSelected ? 1.6 : 1.0,
                              ),
                              boxShadow: isBcSelected
                                  ? [
                                      BoxShadow(
                                        color: const Color(0xFF012D1D).withValues(alpha: 0.18),
                                        blurRadius: 10,
                                        offset: const Offset(0, 4),
                                      ),
                                    ]
                                  : null,
                            ),
                            child: Column(
                              children: [
                                // Basecamp Header Card
                                InkWell(
                                  onTap: () => _onBasecampSelected(bcId, bc['slug']?.toString() ?? ''),
                                  borderRadius: BorderRadius.circular(10),
                                  child: Padding(
                                    padding: const EdgeInsets.all(11),
                                    child: Row(
                                      children: [
                                        // 1. Cover Image Thumbnail
                                        ClipRRect(
                                          borderRadius: BorderRadius.circular(8),
                                          child: coverUrl.isNotEmpty
                                              ? Image.network(
                                                  coverUrl,
                                                  width: 48,
                                                  height: 48,
                                                  fit: BoxFit.cover,
                                                  errorBuilder: (_, __, ___) => Container(
                                                    width: 48,
                                                    height: 48,
                                                    color: isBcSelected ? Colors.white.withValues(alpha: 0.15) : const Color(0xFFF1F5F9),
                                                    child: Icon(Icons.holiday_village_rounded, size: 24, color: isBcSelected ? Colors.white : GedeTrekColors.primary),
                                                  ),
                                                )
                                              : Container(
                                                  width: 48,
                                                  height: 48,
                                                  color: isBcSelected ? Colors.white.withValues(alpha: 0.15) : const Color(0xFFF1F5F9),
                                                  child: Icon(Icons.holiday_village_rounded, size: 24, color: isBcSelected ? Colors.white : GedeTrekColors.primary),
                                                ),
                                        ),
                                        const SizedBox(width: 12),

                                        // 2. Basecamp Name & Location Badge Pill
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Row(
                                                children: [
                                                  Expanded(
                                                    child: Text(
                                                      bcName,
                                                      style: GoogleFonts.hankenGrotesk(
                                                        fontSize: 14.5,
                                                        fontWeight: FontWeight.w900,
                                                        color: isBcSelected ? Colors.white : GedeTrekColors.textPrimary,
                                                        height: 1.25,
                                                      ),
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                    ),
                                                  ),
                                                  if ((bc['city']?.toString() ?? '').isNotEmpty) ...[
                                                    const SizedBox(width: 6),
                                                    Container(
                                                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                                      decoration: BoxDecoration(
                                                        color: isBcSelected ? Colors.white.withValues(alpha: 0.18) : const Color(0xFFF1F5F9),
                                                        borderRadius: BorderRadius.circular(4),
                                                        border: Border.all(
                                                          color: isBcSelected ? Colors.white.withValues(alpha: 0.3) : const Color(0xFFE2E8F0),
                                                          width: 0.8,
                                                        ),
                                                      ),
                                                      child: Row(
                                                        mainAxisSize: MainAxisSize.min,
                                                        children: [
                                                          Icon(Icons.location_on_rounded, size: 10, color: isBcSelected ? Colors.white : GedeTrekColors.primary),
                                                          const SizedBox(width: 2),
                                                          Text(
                                                            bc['city'].toString().toUpperCase(),
                                                            style: GoogleFonts.hankenGrotesk(
                                                              fontSize: 9,
                                                              fontWeight: FontWeight.w900,
                                                              color: isBcSelected ? Colors.white : GedeTrekColors.primary,
                                                              letterSpacing: 0.3,
                                                            ),
                                                          ),
                                                        ],
                                                      ),
                                                    ),
                                                  ],
                                                ],
                                              ),
                                              const SizedBox(height: 3),
                                              Row(
                                                children: [
                                                  Icon(Icons.location_on_outlined, size: 12, color: isBcSelected ? Colors.white.withValues(alpha: 0.8) : GedeTrekColors.textSecondary),
                                                  const SizedBox(width: 3),
                                                  Expanded(
                                                    child: Text(
                                                      bcAddress,
                                                      style: GoogleFonts.hankenGrotesk(
                                                        fontSize: 11,
                                                        fontWeight: FontWeight.w500,
                                                        color: isBcSelected ? Colors.white.withValues(alpha: 0.85) : GedeTrekColors.textSecondary,
                                                      ),
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ],
                                          ),
                                        ),

                                         // 3. Dropdown Accordion Arrow Circular Button
                                         Container(
                                           width: 28,
                                           height: 28,
                                           margin: const EdgeInsets.only(left: 6),
                                           decoration: BoxDecoration(
                                             color: isBcSelected
                                                 ? Colors.white.withValues(alpha: 0.22)
                                                 : const Color(0xFFF1F5F9),
                                             shape: BoxShape.circle,
                                             border: Border.all(
                                               color: isBcSelected
                                                   ? Colors.white.withValues(alpha: 0.4)
                                                   : const Color(0xFFE2E8F0),
                                               width: 0.8,
                                             ),
                                           ),
                                           child: Center(
                                             child: Icon(
                                               isBcSelected ? Icons.keyboard_arrow_up_rounded : Icons.keyboard_arrow_down_rounded,
                                               color: isBcSelected ? Colors.white : GedeTrekColors.primary,
                                               size: 20,
                                             ),
                                           ),
                                         ),
                                      ],
                                    ),
                                  ),
                                ),

                                // 4. Expandable Dropdown Package List Section
                                if (isBcSelected) ...[
                                  // Section Separator Header Bar
                                  Container(
                                    width: double.infinity,
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                                    decoration: const BoxDecoration(
                                      color: GedeTrekColors.primary,
                                    ),
                                    child: Row(
                                      children: [
                                        Text(
                                          'DAFTAR PAKET PENDAKIAN',
                                          style: GoogleFonts.hankenGrotesk(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w900,
                                            color: Colors.white,
                                            letterSpacing: 0.5,
                                          ),
                                        ),
                                        const Spacer(),
                                        if (_packages.isNotEmpty)
                                          Text(
                                            '${_packages.length} Opsi Paket',
                                            style: GoogleFonts.hankenGrotesk(
                                              fontSize: 10,
                                              fontWeight: FontWeight.w800,
                                              color: Colors.white.withValues(alpha: 0.9),
                                            ),
                                          ),
                                      ],
                                    ),
                                  ),
                                  Container(
                                    decoration: const BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.vertical(bottom: Radius.circular(10)),
                                    ),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        if (_isLoadingPackages)
                                          const Center(
                                            child: Padding(
                                              padding: EdgeInsets.all(12),
                                              child: SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: GedeTrekColors.primary)),
                                            ),
                                          )
                                        else if (_packages.isEmpty)
                                          Padding(
                                            padding: const EdgeInsets.all(12),
                                            child: Text('Belum ada paket untuk basecamp ini.', style: GoogleFonts.hankenGrotesk(fontSize: 11.5, color: GedeTrekColors.textSecondary)),
                                          )
                                        else
                                          Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: List.generate(_packages.length, (index) {
                                              final pkg = _packages[index];
                                              final pkgId = SafeParser.parseInt(pkg['id']);
                                              final isPkgSelected = pkgId == _selectedPackageId;
                                              final pkgName = pkg['name']?.toString() ?? 'Paket';
                                              final price = SafeParser.parseDouble(pkg['discount_price'] ?? pkg['price']);

                                              return Column(
                                                children: [
                                                  if (index > 0)
                                                    const Divider(height: 1, thickness: 1, color: Color(0xFFE2E8F0)),
                                                  InkWell(
                                                    onTap: () => setState(() => _selectedPackageId = pkgId),
                                                    child: Padding(
                                                      padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 12),
                                                      child: Row(
                                                        children: [
                                                          // Clean Radio Button Icon
                                                          Icon(
                                                            isPkgSelected ? Icons.radio_button_checked_rounded : Icons.radio_button_unchecked_rounded,
                                                            size: 20,
                                                            color: isPkgSelected ? GedeTrekColors.primary : const Color(0xFF94A3B8),
                                                          ),
                                                          const SizedBox(width: 10),

                                                          // Package Name
                                                          Expanded(
                                                            child: Text(
                                                              pkgName,
                                                              style: GoogleFonts.hankenGrotesk(
                                                                fontSize: 12.5,
                                                                fontWeight: isPkgSelected ? FontWeight.w900 : FontWeight.w600,
                                                                color: isPkgSelected ? GedeTrekColors.primary : GedeTrekColors.textPrimary,
                                                              ),
                                                              maxLines: 2,
                                                              overflow: TextOverflow.ellipsis,
                                                            ),
                                                          ),

                                                          const SizedBox(width: 8),

                                                          // Clean Price Text
                                                          Text(
                                                            'Rp ${CurrencyFormatter.format(price)}',
                                                            style: GoogleFonts.hankenGrotesk(
                                                              fontSize: 12.5,
                                                              fontWeight: FontWeight.w900,
                                                              color: isPkgSelected ? GedeTrekColors.primary : GedeTrekColors.textPrimary,
                                                            ),
                                                          ),
                                                        ],
                                                      ),
                                                    ),
                                                  ),
                                                ],
                                              );
                                            }),
                                          ),
                                      ],
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          );
                        }).toList(),
                      ),

                    const SizedBox(height: 16),

                    // 3. Tanggal & Rombongan
                    _buildSectionTitle('3. TANGGAL & PESERTA ROMBONGAN', Icons.calendar_month_rounded),
                    const SizedBox(height: 8),

                    // Date Picker Button & Group Stepper Container
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: const Color(0xFFCBD5E1)),
                      ),
                      child: Column(
                        children: [
                          InkWell(
                            onTap: _pickDateFromCalendar,
                            borderRadius: BorderRadius.circular(6),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF8FAFC),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                              ),
                              child: Row(
                                children: [
                                  const Icon(Icons.calendar_month_rounded, color: GedeTrekColors.primary, size: 20),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          'TANGGAL PENDAKIAN',
                                          style: GoogleFonts.hankenGrotesk(fontSize: 9.5, fontWeight: FontWeight.w800, color: GedeTrekColors.textSecondary, letterSpacing: 0.5),
                                        ),
                                        Text(
                                          DateFormat('EEEE, d MMMM yyyy', 'id_ID').format(_selectedDate),
                                          style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w900, color: GedeTrekColors.textPrimary),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const Icon(Icons.edit_calendar_rounded, color: GedeTrekColors.primary, size: 18),
                                ],
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Jumlah Rombongan:',
                                style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w700, color: GedeTrekColors.textPrimary),
                              ),
                              Row(
                                children: [
                                  Material(
                                    color: _groupSize > 1 ? GedeTrekColors.primary : const Color(0xFFE2E8F0),
                                    shape: const CircleBorder(),
                                    clipBehavior: Clip.antiAlias,
                                    child: InkWell(
                                      onTap: _groupSize > 1 ? () => setState(() { _groupSize--; _checkQuota(); }) : null,
                                      child: SizedBox(
                                        width: 32,
                                        height: 32,
                                        child: Icon(
                                          Icons.remove,
                                          size: 16,
                                          color: _groupSize > 1 ? Colors.white : GedeTrekColors.textSecondary,
                                        ),
                                      ),
                                    ),
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.symmetric(horizontal: 14),
                                    child: Text(
                                      '$_groupSize Orang',
                                      style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w900, color: GedeTrekColors.textPrimary),
                                    ),
                                  ),
                                  Material(
                                    color: GedeTrekColors.primary,
                                    shape: const CircleBorder(),
                                    clipBehavior: Clip.antiAlias,
                                    child: InkWell(
                                      onTap: () => setState(() { _groupSize++; _checkQuota(); }),
                                      child: const SizedBox(
                                        width: 32,
                                        height: 32,
                                        child: Icon(
                                          Icons.add,
                                          size: 16,
                                          color: Colors.white,
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),

                    // Quota Status Live Pill
                    const SizedBox(height: 8),
                    _buildQuotaStatusWidget(),
                  ],
                ),
              ),
            ),

            const Divider(height: 1),

            // Submit Button
            Padding(
              padding: const EdgeInsets.all(16),
              child: SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: _proceedToForm,
                  icon: const Icon(Icons.arrow_forward_rounded, size: 18),
                  label: Text(
                    'Lanjut ke Form Pendaftaran',
                    style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w800),
                  ),
                  style: FilledButton.styleFrom(
                    backgroundColor: GedeTrekColors.primary,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: const StadiumBorder(),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSectionTitle(String title, IconData icon) {
    return Row(
      children: [
        Icon(icon, size: 15, color: GedeTrekColors.primary),
        const SizedBox(width: 6),
        Text(
          title,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.w900,
            color: GedeTrekColors.primary,
            letterSpacing: 0.5,
          ),
        ),
      ],
    );
  }

  Widget _buildQuotaStatusWidget() {
    if (_isCheckingQuota) {
      return Row(
        children: [
          const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2, color: GedeTrekColors.primary)),
          const SizedBox(width: 8),
          Text('Memeriksa ketersediaan kuota real-time...', style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary)),
        ],
      );
    }

    if (_quotaInfo == null) return const SizedBox.shrink();

    final available = SafeParser.parseInt(_quotaInfo!['available'], 15);
    final limit = SafeParser.parseInt(_quotaInfo!['quota_limit'], 15);
    final isAvailable = available >= _groupSize;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: isAvailable ? GedeTrekColors.success : GedeTrekColors.error,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        children: [
          Icon(
            isAvailable ? Icons.check_circle_rounded : Icons.warning_amber_rounded,
            size: 16,
            color: Colors.white,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              isAvailable
                  ? 'Kuota Tersedia: Sisa $available dari $limit pendaki'
                  : 'Kuota Tidak Cukup: Sisa $available dari $limit (Butuh $_groupSize)',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11.5,
                fontWeight: FontWeight.w900,
                color: Colors.white,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
