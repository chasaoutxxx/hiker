import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import 'package:hiker_mobile_app/core/widgets/mountain_snackbar.dart';
import 'package:hiker_mobile_app/services/api_service.dart';
import '../models/trip_record.dart';
import '../services/trip_database.dart';
import 'trip_detail_screen.dart';

class TripHistoryScreen extends StatefulWidget {
  const TripHistoryScreen({super.key});

  @override
  State<TripHistoryScreen> createState() => _TripHistoryScreenState();
}

class _TripHistoryScreenState extends State<TripHistoryScreen> {
  List<TripRecord> _trips = [];
  bool _isLoading = true;
  bool _isSyncing = false;

  @override
  void initState() {
    super.initState();
    _loadTrips();
  }

  Future<void> _syncOfflineTrips() async {
    if (_isSyncing) return;
    
    if (_trips.isEmpty) {
      MountainSnackbar.info(context, 'Tidak ada rekaman pendakian untuk disinkronisasi.');
      return;
    }

    setState(() => _isSyncing = true);
    
    showModalBottomSheet(
      context: context,
      isDismissible: false,
      enableDrag: false,
      builder: (ctx) {
        return Container(
          padding: const EdgeInsets.all(24),
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.only(
              topLeft: Radius.circular(20),
              topRight: Radius.circular(20),
            ),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(height: 10),
              const CircularProgressIndicator(color: GedeTrekColors.primary),
              const SizedBox(height: 24),
              Text(
                'Menyinkronkan data perjalanan...',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'Mengunggah ${_trips.length} rekaman pendakian ke server cloud.',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12,
                  color: Colors.grey,
                ),
              ),
              const SizedBox(height: 16),
            ],
          ),
        );
      },
    );

    // Perform real API sync call
    final api = Provider.of<ApiService>(context, listen: false);
    final payload = _trips.map((t) => t.toMap()).toList();
    final res = await api.syncTrips(payload);

    if (mounted) {
      Navigator.pop(context); // Close sheet
      setState(() => _isSyncing = false);

      if (res['success'] == true) {
        MountainSnackbar.success(
          context,
          res['message'] ?? 'Sinkronisasi berhasil! Data pendakian telah disimpan di cloud.',
        );
      } else {
        MountainSnackbar.error(
          context,
          res['message'] ?? 'Gagal menyinkronkan data pendakian.',
        );
      }
    }
  }

  Future<void> _loadTrips() async {
    setState(() => _isLoading = true);
    final trips = await TripDatabase().getAllTrips();
    if (mounted) setState(() { _trips = trips; _isLoading = false; });
  }

  Future<void> _deleteTrip(TripRecord trip) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Hapus Rekaman?',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800),
        ),
        content: Text('Hapus rekaman pendakian ${trip.trailName}?',
          style: GoogleFonts.hankenGrotesk(),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text('Batal', style: GoogleFonts.hankenGrotesk()),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text('Hapus', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.error)),
          ),
        ],
      ),
    );
    if (confirm == true && trip.id != null) {
      await TripDatabase().deleteTrip(trip.id!);
      _loadTrips();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          'Riwayat Pendakian',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.black87,
          ),
        ),
        centerTitle: true,
        actions: [
          IconButton(
            icon: const Icon(Icons.sync, color: GedeTrekColors.primary),
            tooltip: 'Sinkronisasi Cloud',
            onPressed: _syncOfflineTrips,
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _trips.isEmpty
              ? _buildEmptyState()
              : RefreshIndicator(
                  onRefresh: _loadTrips,
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: _trips.length,
                    itemBuilder: (_, i) => _buildTripCard(_trips[i]),
                  ),
                ),
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(40),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.hiking, size: 80, color: GedeTrekColors.textSecondary.withValues(alpha: 0.3)),
            const SizedBox(height: 16),
            Text(
              'Belum ada rekaman pendakian',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: GedeTrekColors.textPrimary,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              'Mulai rekam pendakianmu dari halaman utama',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.textSecondary,
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTripCard(TripRecord trip) {
    final dateStr = DateFormat('dd MMM yyyy, HH:mm').format(trip.startTime);

    return Dismissible(
      key: ValueKey(trip.id),
      direction: DismissDirection.endToStart,
      background: Container(
        alignment: Alignment.centerRight,
        padding: const EdgeInsets.only(right: 20),
        margin: const EdgeInsets.only(bottom: 12),
        decoration: BoxDecoration(
          color: GedeTrekColors.error,
          borderRadius: BorderRadius.circular(8),
        ),
        child: const Icon(Icons.delete_outline, color: Colors.white, size: 28),
      ),
      confirmDismiss: (_) async {
        await _deleteTrip(trip);
        return false;
      },
      child: GestureDetector(
        onTap: () async {
          await Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => TripDetailScreen(trip: trip)),
          );
          _loadTrips();
        },
        child: Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
                blurRadius: 8,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Row(
            children: [
              Icon(
                Icons.directions_walk_rounded,
                color: GedeTrekColors.primary,
                size: 26,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      trip.trailName,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      dateStr,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: GedeTrekColors.textSecondary,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        _chip('${trip.totalDistanceKm.toStringAsFixed(2)} km', Icons.straighten),
                        const SizedBox(width: 8),
                        _chip(trip.formattedDuration, Icons.timer_outlined),
                        const SizedBox(width: 8),
                        _chip('+${trip.elevationGain.toStringAsFixed(0)}m', Icons.trending_up),
                      ],
                    ),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, color: GedeTrekColors.textSecondary, size: 20),
            ],
          ),
        ),
      ),
    );
  }

  Widget _chip(String text, IconData icon) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(100),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 10, color: GedeTrekColors.textSecondary),
          const SizedBox(width: 4),
          Text(
            text,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              color: GedeTrekColors.textSecondary,
            ),
          ),
        ],
      ),
    );
  }
}
