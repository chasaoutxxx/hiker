import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../services/api_service.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import 'booking_detail_screen.dart';

class BasecampTrackingScreen extends StatefulWidget {
  const BasecampTrackingScreen({super.key});

  @override
  State<BasecampTrackingScreen> createState() => _BasecampTrackingScreenState();
}

class _BasecampTrackingScreenState extends State<BasecampTrackingScreen> {
  List<dynamic> _hikers = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadHikers();
  }

  Future<void> _loadHikers() async {
    setState(() => _isLoading = true);
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchBasecampTracking();
    if (mounted) {
      setState(() {
        _hikers = data;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Monitor Live Tracking',
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded, color: GedeTrekColors.primary),
            onPressed: _loadHikers,
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1.0,
          ),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: GedeTrekColors.primary))
          : _hikers.isEmpty
              ? const AppEmptyStateWidget(
                  icon: GedeTrekIconGlyph.terrain,
                  title: 'Tidak Ada Pendaki Aktif',
                  message: 'Saat ini belum ada pendaki yang mengaktifkan fitur live tracking di jalur basecamp Anda.',
                )
              : RefreshIndicator(
                  onRefresh: _loadHikers,
                  color: GedeTrekColors.primary,
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: _hikers.length,
                    itemBuilder: (context, index) {
                      final h = _hikers[index];
                      final lastLoc = h['last_location'];
                      final isTracking = lastLoc != null;

                      return Card(
                        margin: const EdgeInsets.only(bottom: 12),
                        color: Colors.white,
                        elevation: 0,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                          side: BorderSide(
                            color: isTracking
                                ? GedeTrekColors.success.withValues(alpha: 0.3)
                                : GedeTrekColors.outlineVariant.withValues(alpha: 0.5),
                          ),
                        ),
                        child: InkWell(
                          borderRadius: BorderRadius.circular(8),
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (_) => BookingDetailScreen(uuid: h['booking_uuid']),
                              ),
                            );
                          },
                          child: Padding(
                            padding: const EdgeInsets.all(14),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                      decoration: BoxDecoration(
                                        color: GedeTrekColors.primaryContainer,
                                        borderRadius: BorderRadius.circular(4),
                                      ),
                                      child: Text(
                                        h['booking_code'] ?? '-',
                                        style: GoogleFonts.hankenGrotesk(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w800,
                                          color: GedeTrekColors.primary,
                                        ),
                                      ),
                                    ),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                      decoration: BoxDecoration(
                                        color: isTracking
                                            ? GedeTrekColors.success.withValues(alpha: 0.1)
                                            : Colors.grey.shade100,
                                        borderRadius: BorderRadius.circular(4),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Icon(
                                            isTracking ? Icons.gps_fixed_rounded : Icons.gps_off_rounded,
                                            size: 11,
                                            color: isTracking ? GedeTrekColors.success : Colors.grey,
                                          ),
                                          const SizedBox(width: 4),
                                          Text(
                                            isTracking ? 'AKTIF' : 'OFFLINE',
                                            style: GoogleFonts.hankenGrotesk(
                                              fontSize: 9,
                                              fontWeight: FontWeight.w900,
                                              color: isTracking ? GedeTrekColors.success : Colors.grey,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 12),
                                Text(
                                  h['hiker_name'] ?? '-',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w800,
                                    color: GedeTrekColors.textPrimary,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Row(
                                  children: [
                                    Icon(Icons.phone_rounded, size: 12, color: GedeTrekColors.textSecondary),
                                    const SizedBox(width: 6),
                                    Text(
                                      h['hiker_phone'] ?? '-',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontSize: 11.5,
                                        color: GedeTrekColors.textSecondary,
                                      ),
                                    ),
                                  ],
                                ),
                                if (isTracking) ...[
                                  const Divider(height: 20),
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            'Ketinggian & Kecepatan',
                                            style: GoogleFonts.hankenGrotesk(
                                              fontSize: 9.5,
                                              fontWeight: FontWeight.bold,
                                              color: GedeTrekColors.textSecondary,
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                          Text(
                                            '${(lastLoc['alt'] ?? 0).toInt()} mdpl  •  ${(lastLoc['speed'] ?? 0).toStringAsFixed(1)} m/s',
                                            style: GoogleFonts.hankenGrotesk(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w800,
                                              color: GedeTrekColors.textPrimary,
                                            ),
                                          ),
                                        ],
                                      ),
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.end,
                                        children: [
                                          Text(
                                            'Update Terakhir',
                                            style: GoogleFonts.hankenGrotesk(
                                              fontSize: 9.5,
                                              fontWeight: FontWeight.bold,
                                              color: GedeTrekColors.textSecondary,
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                          Text(
                                            lastLoc['updated_at'] != null
                                                ? lastLoc['updated_at'].toString().substring(11, 16)
                                                : '-',
                                            style: GoogleFonts.hankenGrotesk(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w800,
                                              color: GedeTrekColors.textPrimary,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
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
    );
  }
}
