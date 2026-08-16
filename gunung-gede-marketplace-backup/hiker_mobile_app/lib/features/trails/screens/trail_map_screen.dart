import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart' as prov;
import '../providers/trail_map_provider.dart';
import '../widgets/trail_map_widget.dart';
import '../widgets/map_fabs.dart';
import '../widgets/location_bottom_sheet.dart';
import '../widgets/trail_info_card.dart';
import '../widgets/selected_point_card.dart';
import '../screens/trail_points_list_screen.dart';
import '../../../core/theme/gede_trek_colors.dart';
import '../../../core/widgets/mountain_snackbar.dart';
import '../../../services/api_service.dart';


class TrailMapScreen extends ConsumerStatefulWidget {
  final String trailSlug;
  final String? bookingUuid;
  final bool trackingActive;

  const TrailMapScreen({
    super.key,
    required this.trailSlug,
    this.bookingUuid,
    this.trackingActive = false,
  });

  @override
  ConsumerState<TrailMapScreen> createState() => _TrailMapScreenState();
}

class _TrailMapScreenState extends ConsumerState<TrailMapScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final notifier = ref.read(trailMapProvider.notifier);
      notifier.loadTrail(widget.trailSlug);

      final api = prov.Provider.of<ApiService>(context, listen: false);
      final profile = api.userProfile ?? {};
      final roleVal = profile['role'];
      final roleName = (roleVal is Map) ? roleVal['name'] : (roleVal is String ? roleVal : profile['role_name']);
      final isBasecampAdmin = roleName == 'admin_basecamp' ||
                              profile['email']?.toString().contains('owner') == true ||
                              profile['email']?.toString().contains('basecamp') == true;

      final trackingEnabled = api.liveTrackingEnabled;

      if (!trackingEnabled) {
        // Live tracking disabled by admin: map works but no GPS broadcast/monitor
        notifier.startLocationTracking();
        return;
      }

      if (isBasecampAdmin && widget.bookingUuid != null) {
        // Basecamp admin views the hiker's live tracking positions
        notifier.startHikerLocationTracking(
          bookingUuid: widget.bookingUuid!,
          api: api,
        );
      } else {
        // Regular hiker views their own position and broadcasts it
        notifier.startLocationTracking();

        if (widget.trackingActive && widget.bookingUuid != null) {
          notifier.startApiTracking(
            bookingUuid: widget.bookingUuid!,
            api: api,
          );
        }
      }
    });
  }

  @override
  void dispose() {
    ref.read(trailMapProvider.notifier).stopLocationTracking();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(trailMapProvider);
    final selectedPoint = state.selectedPoint;

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          'Jalur Pendakian',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 17,
            fontWeight: FontWeight.w900,
            color: Colors.black87,
          ),
        ),
        centerTitle: false,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(
            color: const Color(0xFFE5E7EB),
            height: 1,
          ),
        ),
        actions: [
          // Sleek Trail Selector Pill
          PopupMenuButton<String>(
            tooltip: 'Pilih Jalur',
            onSelected: (slug) {
              ref.read(trailMapProvider.notifier).loadTrail(slug);
            },
            itemBuilder: (ctx) => [
              PopupMenuItem(
                value: 'cibodas',
                child: Text('Jalur Cibodas', style: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w600)),
              ),
              PopupMenuItem(
                value: 'gunung-putri',
                child: Text('Jalur Gunung Putri', style: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w600)),
              ),
              PopupMenuItem(
                value: 'selabintana',
                child: Text('Jalur Selabintana', style: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w600)),
              ),
            ],
            child: Container(
              margin: const EdgeInsets.symmetric(vertical: 10, horizontal: 4),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
              decoration: BoxDecoration(
                color: const Color(0xFFE6F0EC),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.2)),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.alt_route_rounded, size: 16, color: GedeTrekColors.primary),
                  const SizedBox(width: 4),
                  Text(
                    'Jalur',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                  const Icon(Icons.arrow_drop_down_rounded, size: 18, color: GedeTrekColors.primary),
                ],
              ),
            ),
          ),

          // Options Menu Button (Unduh, List Titik, Info)
          PopupMenuButton<String>(
            icon: const Icon(Icons.more_vert_rounded, color: Color(0xFF374151), size: 22),
            tooltip: 'Opsi Peta',
            onSelected: (val) {
              if (val == 'download') {
                ref.read(trailMapProvider.notifier).downloadOfflineMap(widget.trailSlug);
                MountainSnackbar.info(context, 'Memulai pengunduhan peta offline...');
              } else if (val == 'points') {
                Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const TrailPointsListScreen()),
                );
              } else if (val == 'info') {
                _showTrailInfoDialog(context);
              }
            },
            itemBuilder: (ctx) => [
              PopupMenuItem(
                value: 'download',
                child: Row(
                  children: [
                    Icon(
                      state.isDownloaded ? Icons.check_circle_rounded : Icons.download_for_offline_rounded,
                      size: 18,
                      color: state.isDownloaded ? GedeTrekColors.success : GedeTrekColors.primary,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      state.isDownloaded ? 'Peta Offline Siap' : 'Unduh Peta Offline',
                      style: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
              ),
              PopupMenuItem(
                value: 'points',
                child: Row(
                  children: [
                    const Icon(Icons.format_list_bulleted_rounded, size: 18, color: GedeTrekColors.primary),
                    const SizedBox(width: 8),
                    Text('Daftar Pos & Titik', style: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w600)),
                  ],
                ),
              ),
              PopupMenuItem(
                value: 'info',
                child: Row(
                  children: [
                    const Icon(Icons.info_outline_rounded, size: 18, color: GedeTrekColors.primary),
                    const SizedBox(width: 8),
                    Text('Detail Informasi Pos', style: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w600)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(width: 4),
        ],
      ),

      body: Stack(
        children: [
          const TrailMapWidget(),
          const MapFABs(),
          Positioned(
            left: 0,
            right: 0,
            bottom: 0,
            child: selectedPoint != null
                ? SelectedPointCard(point: selectedPoint)
                : const TrailInfoCard(),
          ),
          // Floating Reset Compass / Arah Utara Button
          Positioned(
            right: 16,
            bottom: selectedPoint != null ? 165 : 125,
            child: FloatingActionButton(
              heroTag: 'reset_north_compass_fab',
              mini: true,
              backgroundColor: Colors.white,
              foregroundColor: GedeTrekColors.primary,
              tooltip: 'Atur Ulang Arah Utara',
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
              elevation: 4,
              onPressed: () {
                ref.read(trailMapProvider.notifier).resetNorth();
              },
              child: const Icon(
                Icons.explore_rounded,
                size: 22,
                color: GedeTrekColors.primary,
              ),
            ),
          ),
          if (state.isLoading)
            Positioned.fill(
              child: Container(
                color: Colors.white.withValues(alpha: 0.6),
                child: const Center(
                  child: CircularProgressIndicator(
                    color: GedeTrekColors.primary,
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  void _showTrailInfoDialog(BuildContext context) {
    final state = ref.read(trailMapProvider);
    final points = state.trailPoints.valueOrNull ?? [];

    if (points.isEmpty) return;

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (_) => LocationBottomSheet(point: points.first),
    );
  }
}
