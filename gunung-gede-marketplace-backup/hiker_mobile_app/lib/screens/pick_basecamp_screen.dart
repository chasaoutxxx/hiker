import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';

class PickBasecampScreen extends StatefulWidget {
  final String bookingUuid;

  const PickBasecampScreen({super.key, required this.bookingUuid});

  @override
  State<PickBasecampScreen> createState() => _PickBasecampScreenState();
}

class _PickBasecampScreenState extends State<PickBasecampScreen> {
  List<dynamic> _basecamps = [];
  bool _isLoading = true;
  int? _selectedId;
  int? _currentId;
  int _memberCount = 1;
  bool _isSubmitting = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchAvailableBasecamps(widget.bookingUuid);
    if (mounted && data != null) {
      setState(() {
        _basecamps = (data['basecamps'] as List?)?.cast<Map<String, dynamic>>() ?? [];
        _memberCount = data['member_count'] ?? 1;
        _currentId = data['current_basecamp_id'];
        _selectedId = _currentId;
        _isLoading = false;
      });
    } else if (mounted) {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _handleSubmit() async {
    if (_selectedId == null || _selectedId == _currentId) {
      Navigator.pop(context);
      return;
    }

    setState(() => _isSubmitting = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.pickBasecamp(widget.bookingUuid, _selectedId!);

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    if (result['success'] == true) {
      MountainSnackbar.success(context, 'Basecamp berhasil dipilih');
      Navigator.pop(context, true);
    } else {
      MountainSnackbar.error(context, result['message'] ?? 'Gagal memilih basecamp');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Pilih Basecamp',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1.0,
          ),
        ),
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: GedeTrekColors.primary),
            )
          : _basecamps.isEmpty
              ? _buildEmpty()
              : Column(
                  children: [
                    _buildInfoBanner(),
                    Expanded(
                      child: ListView.builder(
                        padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
                        itemCount: _basecamps.length,
                        itemBuilder: (context, index) {
                          final bc = _basecamps[index] as Map<String, dynamic>;
                          return _buildBasecampCard(bc);
                        },
                      ),
                    ),
                    _buildBottomBar(),
                  ],
                ),
    );
  }

  Widget _buildInfoBanner() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      color: GedeTrekColors.primary,
      child: Row(
        children: [
          const Icon(Icons.location_on, size: 18, color: Colors.white),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              'Pilih basecamp favoritmu yang masih memiliki kuota tersedia untuk $_memberCount pendaki.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: Colors.white,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBasecampCard(Map<String, dynamic> bc) {
    final id = bc['id'] as int?;
    final name = bc['name'] as String? ?? 'Basecamp';
    final location = bc['location'] as String? ?? '';
    final available = bc['available_quota'] as int? ?? 0;
    final isSufficient = bc['is_sufficient'] == true;
    final isCurrent = bc['is_current'] == true;
    final isSelected = _selectedId == id;
    final facilities = bc['facilities'] is List ? bc['facilities'] as List : [];

    Color statusColor;
    String statusText;
    if (isCurrent) {
      statusColor = GedeTrekColors.primary;
      statusText = 'Saat Ini';
    } else if (isSufficient) {
      statusColor = GedeTrekColors.success;
      statusText = 'Tersedia';
    } else {
      statusColor = GedeTrekColors.error;
      statusText = 'Kuota Habis';
    }

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: GestureDetector(
        onTap: isSufficient
            ? () => setState(() => _selectedId = id)
            : null,
        child: Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: isSelected
                  ? GedeTrekColors.primary
                  : isCurrent
                      ? GedeTrekColors.primary.withValues(alpha: 0.3)
                      : GedeTrekColors.outlineVariant.withValues(alpha: 0.5),
              width: isSelected ? 2 : 1,
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
                blurRadius: 8,
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: isSelected
                          ? GedeTrekColors.primaryFixed
                          : GedeTrekColors.surfaceContainerLow,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      isSelected ? Icons.check_circle : Icons.pin_drop,
                      color: isSelected
                          ? GedeTrekColors.primary
                          : GedeTrekColors.outline,
                      size: 22,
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
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: GedeTrekColors.onSurface,
                          ),
                        ),
                        if (location.isNotEmpty)
                          Text(
                            location,
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              color: GedeTrekColors.onSurfaceVariant,
                            ),
                          ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusColor,
                      borderRadius: BorderRadius.circular(100),
                    ),
                    child: Text(
                      statusText,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                  ),
                ],
              ),
              if (facilities.isNotEmpty) ...[
                const SizedBox(height: 10),
                const Divider(height: 1, color: Color(0xFFF1F5F9)),
                const SizedBox(height: 8),
                Text(
                  'FASILITAS BASECAMP:',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 9,
                    fontWeight: FontWeight.w900,
                    color: Colors.grey.shade400,
                    letterSpacing: 0.5,
                  ),
                ),
                const SizedBox(height: 4),
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  children: facilities.map<Widget>((fac) {
                    final facName = (fac as Map)['name']?.toString() ?? '';
                    return Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: Colors.grey.shade200),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.check_circle_outline, size: 10, color: GedeTrekColors.primary),
                          const SizedBox(width: 3),
                          Text(
                            facName,
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10,
                              fontWeight: FontWeight.w600,
                              color: GedeTrekColors.onSurface,
                            ),
                          ),
                        ],
                      ),
                    );
                  }).toList(),
                ),
              ],
              const SizedBox(height: 12),
              Row(
                children: [
                  Icon(Icons.people, size: 14, color: GedeTrekColors.outline),
                  const SizedBox(width: 4),
                  Text(
                    'Sisa kuota: $available pendaki',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: available > 0
                          ? GedeTrekColors.onSurface
                          : GedeTrekColors.error,
                    ),
                  ),
                  const Spacer(),
                  if (isCurrent)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: GedeTrekColors.primary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        'TERPILIH',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 9,
                          fontWeight: FontWeight.w900,
                          color: GedeTrekColors.primary,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmpty() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.location_off, size: 48, color: GedeTrekColors.outline),
            const SizedBox(height: 16),
            Text(
              'Tidak Ada Basecamp Tersedia',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: GedeTrekColors.onSurface,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              'Tidak ada basecamp yang tersedia untuk jalur ini. Silakan hubungi admin.',
              textAlign: TextAlign.center,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.textSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBottomBar() {
    final isChanged = _selectedId != null && _selectedId != _currentId;

    return Container(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 12,
        bottom: MediaQuery.of(context).padding.bottom + 12,
      ),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(
          top: BorderSide(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
          ),
        ),
      ),
      child: Row(
        children: [
          Expanded(
            child: OutlinedButton(
              onPressed: () => Navigator.pop(context),
              style: OutlinedButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: const StadiumBorder(),
                side: BorderSide(color: GedeTrekColors.outlineVariant),
              ),
              child: Text(
                'Batal',
                style: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.onSurface,
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            flex: 2,
            child: ElevatedButton(
              onPressed: _isSubmitting ? null : _handleSubmit,
              style: ElevatedButton.styleFrom(
                backgroundColor: GedeTrekColors.primary,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: const StadiumBorder(),
                elevation: 0,
              ),
              child: _isSubmitting
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : Text(
                      isChanged ? 'Pilih Basecamp Ini' : 'Tutup',
                      style: GoogleFonts.hankenGrotesk(
                        fontWeight: FontWeight.w800,
                        fontSize: 14,
                      ),
                    ),
            ),
          ),
        ],
      ),
    );
  }
}
