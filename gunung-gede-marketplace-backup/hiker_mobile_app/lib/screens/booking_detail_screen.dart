import 'dart:async';
import 'dart:io';
import 'dart:ui';
import 'package:geolocator/geolocator.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:intl/intl.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:flutter_background_service/flutter_background_service.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import '../core/models/booking_model.dart';
import '../core/utils/formatters.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/app_background.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../core/widgets/optimized_image.dart';
import '../core/widgets/performance_helpers.dart';
import '../services/api_service.dart';
import '../features/trails/screens/trail_map_screen.dart';
import 'payment_screen.dart';
import 'invoice_screen.dart';
import 'reschedule_screen.dart';
import 'certificate_screen.dart';
import '../services/local_database.dart';

class BookingDetailScreen extends StatefulWidget {
  final String uuid;

  const BookingDetailScreen({super.key, required this.uuid});

  @override
  State<BookingDetailScreen> createState() => _BookingDetailScreenState();
}

class _BookingDetailScreenState extends State<BookingDetailScreen> with WidgetsBindingObserver {
  BookingModel? _booking;
  bool _isLoading = true;
  Timer? _countdownTimer;
  Timer? _statusPollingTimer;
  DateTime? _expiryTime;

  // Live GPS Tracking state
  bool _trackingActive = false;
  Timer? _trackingTimer;
  Position? _lastPosition;
  int _pendingPointsCount = 0;
  Timer? _pendingPointsTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _loadBooking();
    _startStatusPolling();
    _checkTrackingStatus();
    _startPendingPointsPolling();
  }

  Future<void> _checkTrackingStatus() async {
    final isRunning = await FlutterBackgroundService().isRunning();
    if (mounted) {
      setState(() {
        _trackingActive = isRunning;
      });
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _loadBooking();
    }
  }

  void _startStatusPolling() {
    _statusPollingTimer?.cancel();
    _statusPollingTimer = Timer.periodic(const Duration(seconds: 45), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      // Only poll if booking status is not a final/completed one
      if (_booking != null &&
          (_booking!.status == 'pending' ||
              _booking!.status == 'menunggu_konfirmasi' ||
              _booking!.status == 'lunas' ||
              _booking!.status == 'confirmed')) {
        _loadBooking();
      } else if (_booking != null) {
        timer.cancel();
      }
    });
  }

  void _startCountdownTimer() {
    _countdownTimer?.cancel();
    final b = _booking;
    if (b == null || b.status != 'pending') return;

    final createdAt = DateTime.tryParse(b.createdAt ?? '');
    if (createdAt == null) return;

    // Fetch deadline hours from backend, then start ticking
    final api = Provider.of<ApiService>(context, listen: false);
    api.fetchPaymentDeadlineHours().then((deadlineHours) {
      if (!mounted) return;
      _expiryTime = createdAt.add(Duration(hours: deadlineHours));

      // If already expired, cancel immediately
      if (_expiryTime!.isBefore(DateTime.now())) {
        _handleExpiredBooking();
        return;
      }

      setState(() {});

      _countdownTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
        if (!mounted) {
          timer.cancel();
          return;
        }
        final remaining = _expiryTime!.difference(DateTime.now());
        if (remaining.isNegative) {
          timer.cancel();
          // Auto-cancel booking on expiry
          _handleExpiredBooking();
        } else {
          setState(() {});
        }
      });
    });
  }

  Future<void> _handleExpiredBooking() async {
    if (!mounted) return;
    final api = Provider.of<ApiService>(context, listen: false);
    await api.cancelBooking(widget.uuid, reason: 'Waktu pembayaran habis (expired)');
    if (mounted) {
      setState(() {});
      _loadBooking();
      api.fetchBookings();
      MountainSnackbar.error(context, 'Waktu pembayaran habis. Booking otomatis dibatalkan.');
    }
  }

  Future<void> _loadBooking() async {
    final api = Provider.of<ApiService>(context, listen: false);

    // 1. Try to load from local cache first for instant feedback (Offline support)
    try {
      final cachedTickets = await LocalDatabaseService.instance.getMyTickets();
      if (cachedTickets.isNotEmpty) {
        final cachedData = cachedTickets.firstWhere(
          (b) => b['uuid'] == widget.uuid || b['booking_code'] == widget.uuid,
          orElse: () => null,
        );
        if (cachedData != null && _booking == null) {
          setState(() {
            _booking = BookingModel.fromJson(cachedData);
            _isLoading = false;
          });
        }
      }
    } catch (_) {}

    // 2. Fetch fresh data from API
    final data = await api.fetchBookingDetail(widget.uuid);
    if (mounted && data != null) {
      setState(() {
        _booking = BookingModel.fromJson(data);
        _isLoading = false;
      });
      _startCountdownTimer();

      // If basecamp admin, fetch the hiker's last location
      final profile = api.userProfile ?? {};
      final roleVal = profile['role'];
      final roleName = (roleVal is Map) ? roleVal['name'] : (roleVal is String ? roleVal : profile['role_name']);
      final isBasecampAdmin = roleName == 'admin_basecamp' ||
                              profile['email']?.toString().contains('owner') == true ||
                              profile['email']?.toString().contains('basecamp') == true;

      if (isBasecampAdmin) {
        try {
          final trackData = await api.fetchTracking(widget.uuid);
          if (trackData != null) {
            final points = trackData['points'] as List?;
            if (points != null && points.isNotEmpty) {
              final lastPt = points.last;
              final lat = double.tryParse(lastPt['lat']?.toString() ?? '');
              final lng = double.tryParse(lastPt['lng']?.toString() ?? '');
              if (lat != null && lng != null) {
                setState(() {
                  _lastPosition = Position(
                    latitude: lat,
                    longitude: lng,
                    timestamp: DateTime.tryParse(lastPt['time']?.toString() ?? '') ?? DateTime.now(),
                    accuracy: 0,
                    altitude: double.tryParse(lastPt['alt']?.toString() ?? '') ?? 0,
                    altitudeAccuracy: 0,
                    heading: 0,
                    headingAccuracy: 0,
                    speed: double.tryParse(lastPt['speed']?.toString() ?? '') ?? 0,
                    speedAccuracy: 0,
                  );
                  _trackingActive = true;
                });
              }
            }
          }
        } catch (_) {}
      }
    } else if (mounted) {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _handleCancel() async {
    final reason = await showDialog<String>(
      context: context,
      builder: (ctx) => _CancelDialog(),
    );
    if (reason == null || !mounted) return;
    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.cancelBooking(widget.uuid, reason: reason);
    if (mounted) {
      if (result['success'] == true) {
        MountainSnackbar.success(context, result['message'] ?? '');
      } else {
        MountainSnackbar.error(context, result['message'] ?? '');
      }
      if (result['success'] == true) {
        _countdownTimer?.cancel();
        _loadBooking();
        api.fetchBookings();
      }
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _countdownTimer?.cancel();
    _statusPollingTimer?.cancel();
    _trackingTimer?.cancel();
    _pendingPointsTimer?.cancel();
    super.dispose();
  }

  void _startPendingPointsPolling() {
    _pendingPointsTimer?.cancel();
    _pendingPointsTimer = Timer.periodic(const Duration(seconds: 10), (_) async {
      if (!mounted) return;
      try {
        final pending = await LocalDatabaseService.instance.getUnsyncedLocations();
        if (mounted && _pendingPointsCount != pending.length) {
          setState(() {
            _pendingPointsCount = pending.length;
          });
        }
      } catch (e) {
        debugPrint('Error polling pending points: $e');
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return AppBackground(
      type: BackgroundType.clean,
      showPattern: false,
      opacity: 0,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: GedeAppBar(title: 'Detail Booking'),
        body: _isLoading
            ? const Center(child: AppLoadingWidget())
            : _booking == null
                ? AppEmptyStateWidget(
                    icon: GedeTrekIconGlyph.booking,
                    title: 'Booking Tidak Ditemukan',
                    message: 'Booking yang Anda cari mungkin telah dibatalkan atau tidak tersedia.',
                    action: TextButton(
                      onPressed: _loadBooking,
                      child: const Text('Muat ulang'),
                    ),
                  )
                : RefreshIndicator(
                    color: Colors.green.shade800,
                    onRefresh: _loadBooking,
                    child: _buildContent(),
                  ),
        bottomNavigationBar: _booking != null && _booking!.status == 'pending'
            ? _buildBottomBar(_booking!)
            : null,
      ), // Closing parenthesis for Scaffold
    ); // Closing parenthesis for AppBackground
  }

  Widget _buildBottomBar(BookingModel b) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 10,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        child: SizedBox(
          width: double.infinity,
          height: 48,
          child: ElevatedButton(
            onPressed: () {
              HapticFeedback.selectionClick();
              final payments = b.payments;
              String? paymentUuid;
              if (payments != null && payments.isNotEmpty) {
                final pendingList = payments.where((p) {
                  final statusStr = p['status']?.toString().toLowerCase() ?? '';
                  return statusStr == 'pending' || statusStr == 'unpaid';
                }).toList();
                if (pendingList.isNotEmpty) {
                  pendingList.sort((x, y) {
                    final idX = int.tryParse(x['id']?.toString() ?? '') ?? 0;
                    final idY = int.tryParse(y['id']?.toString() ?? '') ?? 0;
                    return idY.compareTo(idX);
                  });
                  paymentUuid = pendingList.first['uuid']?.toString();
                } else {
                  paymentUuid = payments.first['uuid']?.toString();
                }
              }
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => PaymentScreen(
                    paymentUuid: paymentUuid ?? '',
                    bookingUuid: b.uuid,
                    amount: b.totalAmount,
                  ),
                ),
              ).then((_) => _loadBooking());
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: GedeTrekColors.primary,
              foregroundColor: Colors.white,
              elevation: 0,
              shape: const StadiumBorder(),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  'Bayar Sekarang',
                  style: GoogleFonts.hankenGrotesk(
                    fontWeight: FontWeight.w800,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(width: 4),
                Icon(PhosphorIcons.caretRight(), size: 18),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildContent() {
    final b = _booking!;
    return ListView(
      padding: const EdgeInsets.all(16),
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        // Countdown banner for pending payment
        if (b.status == 'pending' && _expiryTime != null) ...[
          _buildCountdownBanner(),
          const SizedBox(height: 12),
        ],
        _buildStatusCard(b),
        if (b.rescheduleStatus == 'pending') ...[
          const SizedBox(height: 12),
          _buildAlertBanner(
            icon: PhosphorIcons.calendarBlank(),
            title: 'Pengajuan Reschedule',
            subtitle: 'Permintaan perubahan jadwal sedang diproses oleh admin.',
            color: GedeTrekColors.warning, // Sky Blue
          ),
        ],
        if (b.refundRequestStatus != null && b.refundRequestStatus != 'approved') ...[
          const SizedBox(height: 12),
          _buildAlertBanner(
            icon: b.refundRequestStatus == 'pending'
                ? PhosphorIcons.clock()
                : PhosphorIcons.xCircle(),
            title: b.refundRequestStatus == 'pending'
                ? 'Pengajuan Refund'
                : 'Pengajuan Refund Ditolak',
            subtitle: b.refundRequestStatus == 'pending'
                ? 'Permintaan pengembalian dana sedang diproses oleh admin/CS.'
                : 'Pengajuan refund ditolak oleh admin. Silakan hubungi CS.',
            color: b.refundRequestStatus == 'pending'
                ? GedeTrekColors.warning // Sky Blue
                : GedeTrekColors.error, // Red
          ),
        ],
        const SizedBox(height: 16),
        _buildProgressStepper(b),
        const SizedBox(height: 16),
        _buildInfoSection(b),
        const SizedBox(height: 16),
        if (b.members != null && b.members!.isNotEmpty) ...[
          _buildMembersSection(b),
          const SizedBox(height: 16),
        ],
        if (b.rentals != null && b.rentals!.isNotEmpty) ...[
          _buildRentalsSection(b),
          const SizedBox(height: 16),
        ],
        if (b.payments != null && b.payments!.isNotEmpty) ...[
          _buildPaymentsSection(b),
          const SizedBox(height: 16),
        ],
        if (b.tickets != null && b.tickets!.isNotEmpty) ...[
          _buildTicketsSection(b),
          const SizedBox(height: 16),
        ],
        _buildActions(b),
        const SizedBox(height: 8),
        _buildSecondaryActions(b),
        const SizedBox(height: 32),
      ],
    );
  }

  Widget _buildCountdownBanner() {
    if (_expiryTime == null) return const SizedBox.shrink();

    final remaining = _expiryTime!.difference(DateTime.now());
    if (remaining.isNegative) return const SizedBox.shrink();

    final hours = remaining.inHours;
    final minutes = remaining.inMinutes.remainder(60);
    final seconds = remaining.inSeconds.remainder(60);

    final hh = hours.toString().padLeft(2, '0');
    final mm = minutes.toString().padLeft(2, '0');
    final ss = seconds.toString().padLeft(2, '0');

    // Color gets more urgent as time runs out
    final isUrgent = remaining.inHours < 2;
    final isCritical = remaining.inMinutes < 30;

    final bgColor = isCritical
        ? const Color(0xFFFEF2F2) // red tint
        : isUrgent
            ? const Color(0xFFFFFBEB) // yellow tint
            : const Color(0xFFECFDF5); // green tint

    final borderColor = isCritical
        ? GedeTrekColors.error.withValues(alpha: 0.4)
        : isUrgent
            ? const Color(0xFFFBBF24).withValues(alpha: 0.5)
            : GedeTrekColors.success.withValues(alpha: 0.4);

    final textColor = isCritical
        ? GedeTrekColors.error
        : isUrgent
            ? const Color(0xFFD97706)
            : GedeTrekColors.primary;

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: borderColor),
      ),
      child: Column(
        children: [
          // Top label row
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: isCritical
                  ? GedeTrekColors.error
                  : isUrgent
                      ? const Color(0xFFD97706)
                      : GedeTrekColors.primary,
            ),
            child: Row(
              children: [
                Icon(
                  isCritical ? Icons.warning_rounded : Icons.access_time_filled_rounded,
                  color: Colors.white,
                  size: 16,
                ),
                const SizedBox(width: 8),
                Text(
                  isCritical
                      ? '⚠ SEGERA BAYAR — HAMPIR KEDALUWARSA!'
                      : 'BATAS WAKTU PEMBAYARAN',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                    letterSpacing: 0.5,
                  ),
                ),
              ],
            ),
          ),
          // Countdown display
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 16),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    'Booking akan otomatis dibatalkan jika tidak dibayar dalam:',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      color: textColor.withValues(alpha: 0.85),
                      fontWeight: FontWeight.w600,
                      height: 1.4,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                // Clock display
                Row(
                  children: [
                    _countdownUnit(hh, 'JAM', textColor),
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: Text(':', style: GoogleFonts.hankenGrotesk(
                        fontSize: 22, fontWeight: FontWeight.w900, color: textColor,
                      )),
                    ),
                    _countdownUnit(mm, 'MIN', textColor),
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: Text(':', style: GoogleFonts.hankenGrotesk(
                        fontSize: 22, fontWeight: FontWeight.w900, color: textColor,
                      )),
                    ),
                    _countdownUnit(ss, 'DET', textColor),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _countdownUnit(String value, String label, Color color) {
    return Column(
      children: [
        Container(
          width: 42,
          padding: const EdgeInsets.symmetric(vertical: 4),
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: color.withValues(alpha: 0.3)),
          ),
          alignment: Alignment.center,
          child: Text(
            value,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 22,
              fontWeight: FontWeight.w900,
              color: color,
            ),
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.w800,
            color: color.withValues(alpha: 0.7),
            letterSpacing: 0.5,
          ),
        ),
      ],
    );
  }

  Widget _buildAlertBanner({
    required IconData icon,
    required String title,
    required String subtitle,
    required Color color,
  }) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.15)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.08),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, size: 20, color: color),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w900,
                    color: GedeTrekColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                    color: GedeTrekColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusCard(BookingModel b) {
    final statusColor = b.status == 'cancelled' && b.refundAmount != null && b.refundAmount! > 0
        ? GedeTrekColors.warning // Sky Blue for refund
        : StatusFormatter.getColor(b.status);

    final statusIcon = b.status == 'cancelled' && b.refundAmount != null && b.refundAmount! > 0
        ? PhosphorIcons.currencyCircleDollar()
        : _getStatusIcon(b.status);

    final isFailedStatus = b.status == 'cancelled' || b.status == 'ditolak';
    final isRefundStatus = b.status == 'cancelled' && b.refundAmount != null && b.refundAmount! > 0;

    Color statusBg;
    if (isRefundStatus) {
      statusBg = GedeTrekColors.warning.withValues(alpha: 0.10);
    } else if (isFailedStatus) {
      statusBg = GedeTrekColors.error.withValues(alpha: 0.09);
    } else if (b.status == 'pending') {
      statusBg = GedeTrekColors.warning.withValues(alpha: 0.09);
    } else if (b.status == 'menunggu_konfirmasi') {
      statusBg = GedeTrekColors.secondary.withValues(alpha: 0.08);
    } else if (b.status == 'checked_in') {
      statusBg = GedeTrekColors.info.withValues(alpha: 0.10);
    } else if (b.status == 'completed' || b.status == 'confirmed' || b.status == 'lunas') {
      statusBg = GedeTrekColors.success.withValues(alpha: 0.08);
    } else {
      statusBg = Colors.white;
    }

    String title = b.statusLabel;
    String description = _getStatusDescription(b.status);

    if (b.status == 'pending') {
      title = 'Menunggu Pembayaran';
      description = 'Segera selesaikan pembayaran agar booking Anda dikonfirmasi.';
    } else if (b.status == 'menunggu_konfirmasi') {
      title = 'Menunggu Konfirmasi';
      description = 'Bukti pembayaran sedang diverifikasi oleh admin.';
    } else if (b.status == 'confirmed') {
      title = 'Booking Dikonfirmasi';
      description = 'Booking Anda telah dikonfirmasi. Tunjukkan e-tiket saat di basecamp.';
    } else if (b.status == 'completed') {
      title = 'Pendakian Selesai';
      description = 'Terima kasih telah mendaki bersama Gede Booking!';
    } else if (b.status == 'cancelled') {
      if (b.refundAmount != null && b.refundAmount! > 0) {
        title = 'Refund Selesai';
        final dateStr = b.refundedAt != null ? _formatRefundDate(b.refundedAt!) : '';
        description = 'Dana sebesar Rp ${_formatRupiah(b.refundAmount!.round())} telah dikembalikan${dateStr.isNotEmpty ? ' pada $dateStr.' : '.'}';
      } else if (b.refundRequestStatus == 'approved') {
        title = 'Refund Disetujui';
        description = 'Pengajuan refund disetujui oleh admin. Dana refund sedang diproses.';
      } else {
        title = 'Booking Dibatalkan';
        description = b.cancellationReason != null && b.cancellationReason!.isNotEmpty
            ? 'Booking dibatalkan. Alasan: ${b.cancellationReason}'
            : 'Booking ini telah dibatalkan.';
      }
    }

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: statusBg,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: statusColor.withValues(alpha: 0.25)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Stack(
        children: [
          Positioned(
            right: -15,
            bottom: -15,
            child: Icon(
              statusIcon,
              size: 90,
              color: statusColor.withValues(alpha: 0.04),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Icon(
                    statusIcon,
                    size: 28,
                    color: statusColor,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              title,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 14,
                                fontWeight: FontWeight.w900,
                                color: GedeTrekColors.textPrimary,
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          GestureDetector(
                            onTap: () {
                              Clipboard.setData(ClipboardData(text: b.bookingCode));
                              MountainSnackbar.success(
                                context,
                                'Kode Booking disalin!',
                              );
                            },
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                              decoration: BoxDecoration(
                              color: (b.status == 'cancelled' && (b.refundAmount == null || b.refundAmount! == 0) || b.status == 'ditolak')
                                  ? GedeTrekColors.error
                                  : statusColor,
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    b.bookingCode,
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 9.5,
                                      fontWeight: FontWeight.w900,
                                      color: Colors.white,
                                    ),
                                  ),
                                  const SizedBox(width: 4),
                                  Icon(PhosphorIcons.copy(), size: 10, color: Colors.white),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(
                        description,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          color: GedeTrekColors.textSecondary,
                          fontWeight: FontWeight.w500,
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
    );
  }

  String _getStatusDescription(String status) {
    switch (status) {
      case 'pending':
        return 'Menunggu pembayaran';
      case 'menunggu_konfirmasi':
        return 'Bukti pembayaran sedang diverifikasi';
      case 'confirmed':
        return 'Booking telah dikonfirmasi';
      case 'completed':
        return 'Pendakian telah selesai';
      case 'ditolak':
        return 'Booking ditolak';
      case 'cancelled':
        return 'Booking dibatalkan';
      default:
        return status;
    }
  }

  IconData _getStatusIcon(String status) {
    switch (status) {
      case 'pending':
        return PhosphorIcons.clock();
      case 'menunggu_konfirmasi':
        return PhosphorIcons.clockClockwise();
      case 'confirmed':
      case 'lunas':
        return PhosphorIcons.checkCircle();
      case 'completed':
      case 'selesai':
        return PhosphorIcons.sealCheck();
      case 'ditolak':
        return PhosphorIcons.xCircle();
      case 'cancelled':
        return PhosphorIcons.prohibit();
      default:
        return PhosphorIcons.info();
    }
  }

  Widget _buildProgressStepper(BookingModel b) {
    int activeIndex = 0;
    if (b.status == 'pending') {
      activeIndex = 1;
    } else if (b.status == 'menunggu_konfirmasi') {
      activeIndex = 2;
    } else if (b.status == 'confirmed' || b.status == 'lunas') {
      activeIndex = 2;
    } else if (b.status == 'checked_in' || b.status == 'completed' || b.status == 'selesai') {
      activeIndex = 3;
    }

    final steps = [
      {'label': 'Booking', 'icon': PhosphorIcons.checkCircle()},
      {'label': 'Pembayaran', 'icon': PhosphorIcons.wallet()},
      {'label': 'Verifikasi', 'icon': PhosphorIcons.shieldCheck()},
      {'label': 'Check-in', 'icon': PhosphorIcons.mountains()},
    ];

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)),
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
          Center(
            child: Text(
              'PROGRESS BOOKING',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                fontWeight: FontWeight.w900,
                color: GedeTrekColors.primary,
                letterSpacing: 1.2,
              ),
            ),
          ),
          const SizedBox(height: 20),
          Stack(
            alignment: Alignment.center,
            children: [
              // 1. Background Connector Lines
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 32),
                child: Row(
                  children: List.generate(steps.length - 1, (index) {
                    final isCompleted = index < activeIndex;
                    return Expanded(
                      child: Container(
                        height: 2,
                        color: isCompleted
                            ? GedeTrekColors.success
                            : GedeTrekColors.outlineVariant.withValues(alpha: 0.4),
                      ),
                    );
                  }),
                ),
              ),
              // 2. Circle Icons Row
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: List.generate(steps.length, (index) {
                  final step = steps[index];
                  final isCompleted = index < activeIndex;
                  final isActive = index == activeIndex;

                  Color iconBgColor;
                  Color iconColor;
                  if (isCompleted) {
                    iconBgColor = GedeTrekColors.success;
                    iconColor = Colors.white;
                  } else if (isActive) {
                    iconBgColor = GedeTrekColors.primary;
                    iconColor = Colors.white;
                  } else {
                    iconBgColor = Colors.white;
                    iconColor = GedeTrekColors.outline;
                  }

                  return Container(
                    width: 32,
                    height: 32,
                    decoration: BoxDecoration(
                      color: iconBgColor,
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: isActive
                            ? GedeTrekColors.primary
                            : (isCompleted ? GedeTrekColors.success : GedeTrekColors.outlineVariant),
                        width: 2,
                      ),
                    ),
                    child: Icon(
                      step['icon'] as IconData,
                      size: 14,
                      color: iconColor,
                    ),
                  );
                }),
              ),
            ],
          ),
          const SizedBox(height: 10),
          // 3. Step Labels Row
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: List.generate(steps.length, (index) {
              final step = steps[index];
              final isCompleted = index < activeIndex;
              final isActive = index == activeIndex;

              return Expanded(
                child: Text(
                  step['label'] as String,
                  textAlign: TextAlign.center,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    fontWeight: isActive || isCompleted ? FontWeight.w800 : FontWeight.w600,
                    color: isActive
                        ? GedeTrekColors.primary
                        : (isCompleted ? GedeTrekColors.success : GedeTrekColors.outline),
                  ),
                ),
              );
            }),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoSection(BookingModel b) {
    final coverImage = b.basecamp?['cover_image']?.toString();
    String formattedCheckIn = '-';
    try {
      if (b.checkInDate != null) {
        final str = b.checkInDate!.trim();
        if (str.isNotEmpty && !str.startsWith('0000') && str != '-') {
          final date = DateTime.parse(str);
          if (date.year > 1900) {
            formattedCheckIn = '${DateFormat("EEEE, d MMM yyyy '•' HH:mm", 'id_ID').format(date)} WIB';
          }
        }
      }
    } catch (_) {
      formattedCheckIn = DateFormatter.formatDate(b.checkInDate);
    }

    return Container(
      clipBehavior: Clip.antiAlias,
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (coverImage != null)
            Stack(
              children: [
                OptimizedImage(
                  imageUrl: formatImageUrl(coverImage),
                  height: 100,
                  width: double.infinity,
                  fit: BoxFit.cover,
                ),
                Container(
                  height: 100,
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      colors: [
                        Colors.black.withValues(alpha: 0.1),
                        Colors.black.withValues(alpha: 0.6),
                      ],
                    ),
                  ),
                ),
                Positioned(
                  bottom: 12,
                  left: 16,
                  child: Text(
                    'Informasi Booking',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 16,
                      fontWeight: FontWeight.w900,
                      color: Colors.white,
                      letterSpacing: 0.5,
                    ),
                  ),
                ),
              ],
            )
          else
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
              child: Text(
                'Informasi Booking',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 14.5,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.textPrimary,
                ),
              ),
            ),

          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _infoRow(
                  label: 'Tanggal Check-in',
                  value: formattedCheckIn,
                ),
                _infoRow(
                  label: 'Total Peserta',
                  value: '${b.totalParticipants} orang · ${b.totalParticipants == 1 ? "Solo trip" : "Rombongan"}',
                ),
                if (b.basecamp != null)
                  _buildBasecampRow(b),
                if (b.package != null)
                  _infoRow(
                    label: 'Paket',
                    value: b.package!['name'] ?? '-',
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBasecampRow(BookingModel b) {
    final basecampName = b.basecamp?['name'] ?? '-';

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'BASECAMP',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              color: GedeTrekColors.primary,
              fontWeight: FontWeight.bold,
              letterSpacing: 0.5,
            ),
          ),
          const SizedBox(height: 2),
          Row(
            children: [
              Expanded(
                child: Text(
                  basecampName,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: GedeTrekColors.textPrimary,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _infoRow({
    required String label,
    required String value,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label.toUpperCase(),
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              color: GedeTrekColors.primary,
              fontWeight: FontWeight.bold,
              letterSpacing: 0.5,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: GedeTrekColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMembersSection(BookingModel b) {
    final api = Provider.of<ApiService>(context, listen: false);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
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
            'Anggota Rombongan',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 14.5,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          const Divider(height: 20),
          ...b.members!.map((m) {
            final isLeader =
                m['is_leader'] == true ||
                m['is_leader'] == 1 ||
                m['is_leader'] == '1';
            final ktpUrl = m['ktp_path']?.toString();
            final name = m['name'] ?? '';
            return Container(
              margin: const EdgeInsets.only(bottom: 10),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: GedeTrekColors.surfaceContainerLow,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      if (isLeader) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primary,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            'Ketua',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.w900,
                              color: Colors.white,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                      ],
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              name,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 13,
                                fontWeight: FontWeight.w800,
                                color: GedeTrekColors.textPrimary,
                              ),
                            ),
                            if ((m['phone'] != null && m['phone'].toString().isNotEmpty && m['phone'] != '-') ||
                                (m['nik'] != null && m['nik'].toString().isNotEmpty && m['nik'] != '-')) ...[
                              const SizedBox(height: 2),
                              Text(
                                '${m['phone'] ?? ''}${m['phone'] != null && m['nik'] != null ? "  •  " : ""}${m['nik'] ?? ""}',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                  color: GedeTrekColors.textSecondary,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ],
                  ),
                  if (isLeader && ktpUrl != null && ktpUrl.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    const Divider(height: 1),
                    const SizedBox(height: 8),
                    GestureDetector(
                      onTap: () {
                        showDialog(
                          context: context,
                          builder: (ctx) => Dialog(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Padding(
                                  padding: const EdgeInsets.fromLTRB(8, 8, 8, 0),
                                  child: Row(
                                    children: [
                                      const Spacer(),
                                      Text('KTP Ketua Rombongan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 16)),
                                      const Spacer(),
                                      IconButton(
                                        icon: Icon(PhosphorIcons.x(), size: 20),
                                        onPressed: () => Navigator.pop(ctx),
                                      ),
                                    ],
                                  ),
                                ),
                                OptimizedImage(
                                  imageUrl: formatImageUrl(ktpUrl),
                                  httpHeaders: api.authHeaders,
                                  fit: BoxFit.contain,
                                  errorWidget: const Padding(
                                    padding: EdgeInsets.all(16),
                                    child: Text('Gagal memuat KTP'),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                      child: Row(
                        children: [
                          Icon(PhosphorIcons.creditCard(), size: 14, color: GedeTrekColors.secondary),
                          const SizedBox(width: 6),
                          Text(
                            'Lihat KTP Ketua',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: GedeTrekColors.secondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            );
          }),
        ],
      ),
    );
  }

  Future<void> _startTracking(String bookingUuid, ApiService api) async {
    // 🚀 NEW: Check & Request Notification permission (Crucial for Android 13+)
    if (Platform.isAndroid) {
      final FlutterLocalNotificationsPlugin localNotif = FlutterLocalNotificationsPlugin();
      final bool? granted = await localNotif
          .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
          ?.requestNotificationsPermission();

      if (granted == false) {
        if (mounted) MountainSnackbar.error(context, 'Izin notifikasi diperlukan untuk menjalankan tracking latar belakang.');
        return;
      }
    }

    // Check & request GPS permission
    bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      if (mounted) MountainSnackbar.error(context, 'GPS tidak aktif. Aktifkan lokasi di pengaturan.');
      return;
    }

    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }

    if (permission == LocationPermission.deniedForever) {
      if (mounted) MountainSnackbar.error(context, 'Izin GPS ditolak permanen. Berikan izin lokasi di Pengaturan.');
      return;
    }

    // For background tracking, we ideally need 'always' permission on Android 10+
    if (permission == LocationPermission.whileInUse) {
      final currentContext = context;
      if (!currentContext.mounted) return;
      // Prompt user that background tracking works better with 'Always'
      final bool? proceed = await showDialog<bool>(
        context: currentContext,
        builder: (ctx) => AlertDialog(
          title: Text('Izin Lokasi Latar Belakang', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800)),
          content: Text(
            'Untuk tracking yang akurat saat mendaki (layar mati/kantong), ubah izin lokasi menjadi "Izinkan Sepanjang Waktu" di Pengaturan.',
            style: GoogleFonts.hankenGrotesk(fontSize: 13),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Tetap Aktifkan')),
            TextButton(
              onPressed: () {
                Geolocator.openAppSettings();
                Navigator.pop(ctx, false);
              },
              child: const Text('Buka Pengaturan'),
            ),
          ],
        ),
      );
      if (proceed != true) return;
    }

    final service = FlutterBackgroundService();

    // 🚀 PERFORMANCE: Use non-blocking start and invoke
    unawaited(() async {
      try {
        final isRunning = await service.isRunning();
        if (!isRunning) {
          await service.startService();
        }

        service.invoke("updateConfig", {
          "bookingUuid": bookingUuid,
          "token": api.token,
        });
      } catch (e) {
        debugPrint('Error starting background service: $e');
      }
    }());

    setState(() {
      _trackingActive = true;
    });

    if (mounted) MountainSnackbar.success(context, 'Live tracking aktif di latar belakang!');
  }

  void _stopTracking() {
    final service = FlutterBackgroundService();
    service.invoke("stopService");

    setState(() {
      _trackingActive = false;
      _lastPosition = null;
    });
    if (mounted) MountainSnackbar.info(context, 'Live tracking dihentikan.');
  }

  Widget _buildTrackingToggle(BookingModel b) {
    final api = context.read<ApiService>();
    final slug = b.basecamp?['slug']?.toString() ?? 'jalur-cibodas';
    final profile = api.userProfile ?? {};
    final roleVal = profile['role'];
    final roleName = (roleVal is Map) ? roleVal['name'] : (roleVal is String ? roleVal : profile['role_name']);
    final isBasecampAdmin = roleName == 'admin_basecamp' ||
                            profile['email']?.toString().contains('owner') == true ||
                            profile['email']?.toString().contains('basecamp') == true;

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: _trackingActive
              ? GedeTrekColors.secondary
              : GedeTrekColors.outlineVariant.withValues(alpha: 0.5),
          width: _trackingActive ? 1.5 : 1.0,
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
              Icon(
                _trackingActive ? Icons.gps_fixed : Icons.gps_not_fixed,
                color: _trackingActive ? GedeTrekColors.secondary : GedeTrekColors.primary,
                size: 20,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      isBasecampAdmin
                          ? 'Live GPS Tracking Pendaki'
                          : (_trackingActive ? 'GPS Aktif – Mengirim Lokasi' : 'Live GPS Tracking Pendakian'),
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        color: _trackingActive ? GedeTrekColors.secondary : GedeTrekColors.textPrimary,
                      ),
                    ),
                    Text(
                      _trackingActive
                          ? (_lastPosition != null
                              ? 'Koordinat: ${_lastPosition!.latitude.toStringAsFixed(5)}, ${_lastPosition!.longitude.toStringAsFixed(5)}'
                              : (isBasecampAdmin ? 'Menerima koordinat gps pendaki...' : 'Mengirim setiap 30 detik ke basecamp...'))
                          : (isBasecampAdmin ? 'Pendaki belum mengaktifkan GPS / offline' : 'Kirim koordinat real-time ke pos ranger & basecamp'),
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10,
                        color: _trackingActive ? GedeTrekColors.secondary : GedeTrekColors.textSecondary,
                      ),
                    ),
                    if (_pendingPointsCount > 0 && !isBasecampAdmin) ...[
                      const SizedBox(height: 4),
                      Row(
                        children: [
                          Container(
                            width: 6,
                            height: 6,
                            decoration: const BoxDecoration(
                              color: GedeTrekColors.error,
                              shape: BoxShape.circle,
                            ),
                          ),
                          const SizedBox(width: 6),
                          Text(
                            '$_pendingPointsCount data menunggu sinyal untuk dikirim',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              color: GedeTrekColors.error,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
              if (isBasecampAdmin)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: _trackingActive
                        ? GedeTrekColors.success.withValues(alpha: 0.1)
                        : Colors.grey.shade100,
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: Text(
                    _trackingActive ? 'AKTIF' : 'OFFLINE',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 9,
                      fontWeight: FontWeight.w900,
                      color: _trackingActive ? GedeTrekColors.success : Colors.grey,
                    ),
                  ),
                )
              else
                Switch(
                  value: _trackingActive,
                  activeColor: GedeTrekColors.secondary,
                  onChanged: (val) {
                    if (val) {
                      _startTracking(b.uuid, api);
                    } else {
                      _stopTracking();
                    }
                  },
                ),
            ],
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => TrailMapScreen(
                      trailSlug: slug,
                      bookingUuid: b.uuid,
                      trackingActive: _trackingActive,
                    ),
                  ),
                );
              },
              icon: const Icon(Icons.map_rounded, size: 14),
              label: Text(isBasecampAdmin
                  ? 'LIHAT POSISI PENDAKI DI PETA'
                  : (_trackingActive ? 'LIHAT POSISI SAYA DI PETA' : 'BUKA PETA INTERAKTIF & TRACKING GPS')),
              style: ElevatedButton.styleFrom(
                backgroundColor: _trackingActive ? GedeTrekColors.secondary : GedeTrekColors.primary,
                foregroundColor: Colors.white,
                elevation: 0,
                padding: const EdgeInsets.symmetric(vertical: 8),
                textStyle: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w900, letterSpacing: 0.5),
                shape: const StadiumBorder(),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRentalsSection(BookingModel b) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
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
            'Sewa Alat',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 14.5,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          const Divider(height: 20),
          ...b.rentals!.map((r) {
            final name =
                (r is Map && (r['rental_item'] is Map || r['rentalItem'] is Map || r['equipment'] is Map))
                ? (r['rental_item']?['name'] ?? r['rentalItem']?['name'] ?? r['equipment']?['name'])
                : (r is Map ? (r['equipment_name'] ?? r['name'] ?? '') : '');

            final qty = r is Map ? (r['quantity']?.toString() ?? '0') : '0';
            final price = r is Map
                ? (r['price_per_day'] ?? r['unit_price'] ?? r['price'] ?? 0)
                : 0;
            final duration = r is Map
                ? (r['duration_days']?.toString() ?? '1')
                : '1';
            final subtotal = r is Map ? (r['subtotal'] ?? 0) : 0;

            final imgUrl =
                (r is Map && (r['rental_item'] is Map || r['rentalItem'] is Map || r['equipment'] is Map))
                ? (r['rental_item']?['cover_image'] ??
                      r['rentalItem']?['cover_image'] ??
                      r['equipment']?['cover_image'])
                : (r is Map ? (r['cover_image'] ?? r['cover']) : null);

            return Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Container(
                      width: 70,
                      height: 52,
                      color: GedeTrekColors.surfaceContainerLow,
                      child: imgUrl != null && imgUrl.toString().isNotEmpty
                          ? OptimizedImage(
                              imageUrl: formatImageUrl(imgUrl.toString()),
                              width: 70,
                              height: 52,
                              fit: BoxFit.cover,
                              errorWidget: Icon(
                                PhosphorIcons.archive(),
                                size: 20,
                                color: GedeTrekColors.outlineVariant,
                              ),
                            )
                          : Icon(
                              PhosphorIcons.archive(),
                              size: 20,
                              color: GedeTrekColors.outlineVariant,
                            ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name.toString(),
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w800,
                            color: GedeTrekColors.textPrimary,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'x$qty · $duration hari',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            color: GedeTrekColors.textSecondary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${CurrencyFormatter.format(price)} x $qty = ${CurrencyFormatter.format(subtotal)}',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            color: Colors.green.shade800,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Text(
                    CurrencyFormatter.format(subtotal),
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.textPrimary,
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

  Widget _buildPaymentsSection(BookingModel b) {
    final api = Provider.of<ApiService>(context, listen: false);
    final allPayments = b.payments ?? [];
    
    // 1. Identify successful (paid) payments
    final paidPayments = allPayments.where((p) {
      final statusStr = p['status']?.toString().toLowerCase() ?? '';
      return statusStr == 'confirmed' ||
          statusStr == 'settlement' ||
          statusStr == 'success' ||
          statusStr == 'paid' ||
          statusStr == 'lunas';
    }).toList();

    // 2. Select payments to display: if there are paid payments, show only them to avoid confusing double unpaid items.
    // Otherwise, show only the latest payment attempt.
    final List<dynamic> paymentsToDisplay;
    if (paidPayments.isNotEmpty) {
      paymentsToDisplay = paidPayments;
    } else if (allPayments.isNotEmpty) {
      final sorted = List<dynamic>.from(allPayments);
      sorted.sort((x, y) {
        final idX = int.tryParse(x['id']?.toString() ?? '') ?? 0;
        final idY = int.tryParse(y['id']?.toString() ?? '') ?? 0;
        return idY.compareTo(idX); // Sort descending (latest first)
      });
      paymentsToDisplay = [sorted.first];
    } else {
      paymentsToDisplay = [];
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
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
            'Pembayaran',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 14.5,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.textPrimary,
            ),
          ),
          const Divider(height: 20),
          ...paymentsToDisplay.map((p) {
            final statusStr = p['status']?.toString().toLowerCase() ?? '';
            final isPaid = statusStr == 'confirmed' ||
                statusStr == 'settlement' ||
                statusStr == 'success' ||
                statusStr == 'paid' ||
                statusStr == 'lunas';
            final isFailedOrExpired = statusStr == 'failed' ||
                statusStr == 'expired' ||
                statusStr == 'cancelled' ||
                statusStr == 'rejected' ||
                statusStr == 'ditolak';
            final isPendingVerify = !isPaid &&
                !isFailedOrExpired &&
                p['proof_of_transfer'] != null &&
                (p['proof_of_transfer'] as String).isNotEmpty;
            final proofUrl = p['proof_of_transfer']?.toString();

            return Container(
              padding: const EdgeInsets.symmetric(vertical: 10),
              decoration: BoxDecoration(
                border: Border(
                  bottom: BorderSide(
                    color: GedeTrekColors.surfaceContainerLow,
                  ),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(
                        isPaid
                            ? PhosphorIcons.checkCircle()
                            : (isPendingVerify
                                ? PhosphorIcons.clock()
                                : PhosphorIcons.clockClockwise()),
                        color: isPaid
                            ? GedeTrekColors.success
                            : (isPendingVerify
                                ? const Color(0xFF2563EB)
                                : GedeTrekColors.error),
                        size: 20,
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${p['payment_code'] ?? 'PAYMENT'}',
                              style: GoogleFonts.hankenGrotesk(
                                fontWeight: FontWeight.w700,
                                fontSize: 12.5,
                                color: GedeTrekColors.textPrimary,
                              ),
                            ),
                            Text(
                              CurrencyFormatter.format(p['amount'] ?? 0),
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                color: GedeTrekColors.textSecondary,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                      if (isPaid)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.success.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: GedeTrekColors.success.withValues(alpha: 0.15)),
                          ),
                          child: Text(
                            'Lunas',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: GedeTrekColors.success,
                            ),
                          ),
                        ),
                      if (!isPaid &&
                          !isPendingVerify &&
                          (b.status == 'pending' || b.status == 'unpaid'))
                        TextButton(
                          onPressed: () {
                            final uuid = p['uuid'] ?? '';
                            if (uuid.isNotEmpty) {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (_) => PaymentScreen(
                                    paymentUuid: uuid,
                                    amount: SafeParser.parseDouble(p['amount']),
                                    bookingUuid: b.uuid,
                                  ),
                                ),
                              ).then((_) => _loadBooking());
                            }
                          },
                          child: Text(
                            'Bayar',
                            style: GoogleFonts.hankenGrotesk(
                              fontWeight: FontWeight.w800,
                              color: GedeTrekColors.secondary,
                            ),
                          ),
                        ),
                      if (isPendingVerify)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primaryContainer,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            'Menunggu Verifikasi',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: GedeTrekColors.primary,
                            ),
                          ),
                        ),
                    ],
                  ),
                  if (proofUrl != null && proofUrl.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    GestureDetector(
                      onTap: () {
                        showDialog(
                          context: context,
                          builder: (ctx) => Dialog(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                AppBar(
                                  title: const Text('Bukti Transfer'),
                                  leading: IconButton(
                                    icon: Icon(PhosphorIcons.x()),
                                    onPressed: () => Navigator.pop(ctx),
                                  ),
                                ),
                                OptimizedImage(
                                  imageUrl: formatImageUrl(proofUrl),
                                  httpHeaders: api.authHeaders,
                                  fit: BoxFit.contain,
                                  errorWidget: const Padding(
                                    padding: EdgeInsets.all(16),
                                    child: Text('Gagal memuat bukti transfer'),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                      child: Row(
                        children: [
                          ClipRRect(
                            borderRadius: BorderRadius.circular(8),
                            child: OptimizedImage(
                              imageUrl: formatImageUrl(proofUrl),
                              httpHeaders: api.authHeaders,
                              width: 44,
                              height: 44,
                              fit: BoxFit.cover,
                              errorWidget: Container(
                                width: 44,
                                height: 44,
                                color: GedeTrekColors.surfaceContainerLow,
                                child: Icon(PhosphorIcons.receipt(), size: 20),
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Text(
                            'Lihat Bukti Transfer',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w800,
                              color: GedeTrekColors.secondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            );
          }),
        ],
      ),
    );
  }

  Widget _buildTicketsSection(BookingModel b) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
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
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.qr_code_2_rounded, color: Color(0xFF012D1D), size: 20),
                  const SizedBox(width: 8),
                  Text(
                    'E-Tiket Pendakian',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 15,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.textPrimary,
                    ),
                  ),
                ],
              ),
               Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(
                  color: GedeTrekColors.secondary,
                  borderRadius: BorderRadius.circular(100),
                ),
                child: Text(
                  '${b.tickets?.length ?? 1} Tiket',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if ((b.status == 'checked_in' || b.status == 'completed') && context.read<ApiService>().certificatesEnabled)
          ElevatedButton.icon(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => CertificateScreen(bookingUuid: b.uuid),
                ),
              );
            },
            icon: const Icon(Icons.military_tech_rounded, color: Color(0xFFD4AF37), size: 20),
            label: Text(
              'Lihat Sertifikat Digital Summit',
              style: GoogleFonts.hankenGrotesk(
                fontWeight: FontWeight.w800,
                color: GedeTrekColors.primary,
              ),
            ),
            style: ElevatedButton.styleFrom(
              backgroundColor: GedeTrekColors.primaryContainer,
              minimumSize: const Size(double.infinity, 44),
              elevation: 0,
              shape: const StadiumBorder(),
            ),
          ),
          const SizedBox(height: 12),
          // Live Tracking Toggle - Only if tracking enabled by admin
          if ((b.status == 'lunas' || b.status == 'confirmed' || b.status == 'checked_in') && context.read<ApiService>().liveTrackingEnabled)
          _buildTrackingToggle(b),
          const SizedBox(height: 16),
          Builder(
            builder: (context) {
              final isPaid = b.status == 'confirmed' || b.status == 'lunas' || b.status == 'checked_in' || b.status == 'completed';
              return Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  children: [
                    Text(
                      isPaid ? 'SCAN QR INI SAAT TIBA DI BASECAMP' : 'SELESAIKAN PEMBAYARAN UNTUK MENGAKTIFKAN TIKET',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w900,
                        color: isPaid ? GedeTrekColors.primary : GedeTrekColors.error,
                        letterSpacing: 0.8,
                      ),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 16),
                    if (isPaid)
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          border: Border.all(color: const Color(0xFFE2E8F0)),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: QrImageView(
                          data: b.uuid,
                          size: 145,
                          eyeStyle: const QrEyeStyle(color: GedeTrekColors.primary, eyeShape: QrEyeShape.square),
                          dataModuleStyle: const QrDataModuleStyle(color: GedeTrekColors.primary, dataModuleShape: QrDataModuleShape.square),
                        ),
                      )
                    else
                      Stack(
                        alignment: Alignment.center,
                        children: [
                          ImageFiltered(
                            imageFilter: ImageFilter.blur(sigmaX: 6, sigmaY: 6),
                            child: Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: QrImageView(
                                data: 'dummy_pending_qr',
                                size: 145,
                                eyeStyle: const QrEyeStyle(color: GedeTrekColors.outline, eyeShape: QrEyeShape.square),
                                dataModuleStyle: const QrDataModuleStyle(color: GedeTrekColors.outline, dataModuleShape: QrDataModuleShape.square),
                              ),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.9),
                              shape: BoxShape.circle,
                              boxShadow: [
                                BoxShadow(color: Colors.black.withValues(alpha: 0.08), blurRadius: 12)
                              ],
                            ),
                            child: const Icon(Icons.lock_outline, color: GedeTrekColors.error, size: 30),
                          ),
                        ],
                      ),
                    const SizedBox(height: 16),
                    Text(
                      'KODE BOOKING: ${b.bookingCode.toUpperCase()}',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 13,
                        fontWeight: FontWeight.w900,
                        color: GedeTrekColors.textPrimary,
                        letterSpacing: 1.2,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Nama Pemimpin: ${b.members?.isNotEmpty == true ? (b.members!.first['full_name'] ?? b.members!.first['name'] ?? '-') : '-'}',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: GedeTrekColors.textSecondary,
                      ),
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

  Widget _buildActions(BookingModel b) {
    if (b.status == 'pending') {
      return SizedBox(
        width: double.infinity,
        height: 48,
        child: OutlinedButton(
          onPressed: _handleCancel,
          style: OutlinedButton.styleFrom(
            foregroundColor: GedeTrekColors.error,
            side: const BorderSide(color: Color(0xFFFCA5A5)),
            shape: const StadiumBorder(),
          ),
          child: Text(
            'Batalkan Booking',
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 13.5),
          ),
        ),
      );
    }
    return const SizedBox.shrink();
  }

  Widget _buildSecondaryActions(BookingModel b) {
    final actions = <Widget>[];

    if ((b.status == 'confirmed' || b.status == 'lunas') && b.rescheduleStatus != 'pending') {
      actions.add(
        _actionButton(
          icon: PhosphorIcons.calendarBlank(),
          label: 'Ajukan Reschedule',
          color: GedeTrekColors.secondary,
          onTap: () async {
            final result = await Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => RescheduleScreen(booking: b)),
            );
            if (result == true) _loadBooking();
          },
        ),
      );
    }

    if (b.status == 'confirmed' || b.status == 'completed') {
      actions.add(
        _actionButton(
          icon: PhosphorIcons.receipt(),
          label: 'Lihat Invoice',
          color: GedeTrekColors.primary,
          onTap: () => Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => InvoiceScreen(bookingUuid: widget.uuid),
            ),
          ),
        ),
      );
    }

    if (b.refundRequestAllowed &&
        (b.status == 'confirmed' || b.status == 'lunas') &&
        b.refundRequestStatus != 'pending' &&
        b.refundRequestStatus != 'approved') {
      actions.add(
        _actionButton(
          icon: PhosphorIcons.currencyCircleDollar(),
          label: b.refundRequestStatus == 'rejected' ? 'Ajukan Ulang Refund' : 'Ajukan Refund',
          color: GedeTrekColors.warning,
          onTap: () => _showRefundRequestSheet(b),
        ),
      );
    }

    if (b.status == 'completed' && !b.hasReview) {
      actions.add(
        _actionButton(
          icon: PhosphorIcons.star(),
          label: 'Beri Review',
          color: GedeTrekColors.primary,
          onTap: () => _showReviewSheet(b),
        ),
      );
    }

    final api = Provider.of<ApiService>(context, listen: false);
    if (api.formDocumentUrl != null && api.formDocumentUrl!.isNotEmpty) {
      actions.add(
        _actionButton(
          icon: PhosphorIcons.downloadSimple(),
          label: 'Download Formulir',
          color: GedeTrekColors.primary,
          onTap: () => launchUrl(
            Uri.parse(api.formDocumentUrl!),
            mode: LaunchMode.externalApplication,
          ),
        ),
      );
    }



    return Column(
      children: [
        for (var i = 0; i < actions.length; i++) ...[
          if (i > 0) const SizedBox(height: 8),
          actions[i],
        ],
      ],
    );
  }

  Widget _actionButton({
    required IconData icon,
    required String label,
    required Color color,
    required VoidCallback onTap,
  }) {
    return SizedBox(
      width: double.infinity,
      height: 44,
      child: OutlinedButton.icon(
        onPressed: onTap,
        icon: Icon(icon, size: 18),
        label: Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontWeight: FontWeight.w800,
            fontSize: 13,
          ),
        ),
        style: OutlinedButton.styleFrom(
          foregroundColor: color,
          side: BorderSide(color: color.withValues(alpha: 0.3)),
          shape: const StadiumBorder(),
        ),
      ),
    );
  }

  Future<void> _showReviewSheet(BookingModel b) async {
    final result = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => _ReviewDialog(b: b),
      ),
    );
    if (result == true) _loadBooking();
  }

  Future<void> _showRefundRequestSheet(BookingModel b) async {
    final result = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => _RefundRequestDialog(b: b),
      ),
    );
    if (result == true) _loadBooking();
  }

  String _formatRupiah(int value) {
    return value.toString().replaceAllMapped(
        RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.');
  }

  String _formatRefundDate(String iso) {
    final parsed = DateTime.tryParse(iso);
    if (parsed == null) return '';
    return DateFormat('dd MMM yyyy', 'id').format(parsed.toLocal());
  }
}

class _ReviewDialog extends StatefulWidget {
  final BookingModel b;
  const _ReviewDialog({required this.b});
  @override
  State<_ReviewDialog> createState() => _ReviewDialogState();
}

class _ReviewDialogState extends State<_ReviewDialog> {
  int rating = 5;
  final commentController = TextEditingController();
  bool isSubmitting = false;

  @override
  void dispose() {
    commentController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final b = widget.b;
    return AppBackground(
      type: BackgroundType.clean,
      showPattern: false,
      opacity: 0,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: GedeAppBar(
          title: 'Beri Review',
          showBackButton: false,
          leading: Container(
            margin: const EdgeInsets.only(left: 12, top: 8, bottom: 8),
            decoration: BoxDecoration(
              color: GedeTrekColors.surfaceContainerLow,
              shape: BoxShape.circle,
              border: Border.all(color: GedeTrekColors.surfaceContainer),
            ),
            child: IconButton(
              padding: EdgeInsets.zero,
              icon: Icon(PhosphorIcons.x(), color: GedeTrekColors.onSurface, size: 20),
              onPressed: () => Navigator.pop(context),
            ),
          ),
        ),
        body: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Text(
                b.basecamp?['name'] ?? '',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.primary,
                ),
              ),
              const SizedBox(height: 24),
              Text(
                'Nilai pengalaman Anda',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 14,
                  color: GedeTrekColors.textSecondary,
                ),
              ),
              const SizedBox(height: 12),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (i) {
                  return GestureDetector(
                    onTap: () => setState(() => rating = i + 1),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      child: Icon(
                        i < rating ? Icons.star : Icons.star_border,
                        color: Colors.amber,
                        size: 40,
                      ),
                    ),
                  );
                }),
              ),
              const SizedBox(height: 24),
              TextField(
                controller: commentController,
                maxLines: 4,
                decoration: InputDecoration(
                  hintText: 'Tulis komentar Anda (opsional)',
                  hintStyle: GoogleFonts.hankenGrotesk(fontSize: 14),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                  contentPadding: const EdgeInsets.all(14),
                ),
              ),
              const SizedBox(height: 32),
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton(
                  onPressed: isSubmitting
                      ? null
                      : () async {
                          final basecampId = b.basecamp?['id'];
                          final bookingId = b.id;
                          if (basecampId == null || bookingId == null) return;
                          final navigator = Navigator.of(context);
                          final api = Provider.of<ApiService>(
                            context,
                            listen: false,
                          );
                          setState(() => isSubmitting = true);
                          final result = await api.createReview(
                            bookingId: bookingId,
                            basecampId: basecampId,
                            rating: rating,
                            comment: commentController.text.isNotEmpty
                                ? commentController.text
                                : null,
                          );
                          if (!context.mounted) return;
                          if (result['success'] == true) {
                            MountainSnackbar.success(context, result['message'] ?? '');
                          } else {
                            MountainSnackbar.error(context, result['message'] ?? '');
                          }
                          navigator.pop(result['success'] == true);
                        },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: GedeTrekColors.primary,
                    foregroundColor: Colors.white,
                    shape: const StadiumBorder(),
                  ),
                  child: isSubmitting
                      ? const SizedBox(
                          width: 22,
                          height: 22,
                          child: CircularProgressIndicator(
                            strokeWidth: 2.5,
                            color: Colors.white,
                          ),
                        )
                      : Text(
                          'Kirim Review',
                          style: GoogleFonts.hankenGrotesk(
                            fontWeight: FontWeight.w800,
                            fontSize: 16,
                          ),
                        ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RefundRequestDialog extends StatefulWidget {
  final BookingModel b;
  const _RefundRequestDialog({required this.b});
  @override
  State<_RefundRequestDialog> createState() => _RefundRequestDialogState();
}

class _RefundRequestDialogState extends State<_RefundRequestDialog> {
  final reasonController = TextEditingController();
  bool isSubmitting = false;

  @override
  void dispose() {
    reasonController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final b = widget.b;
    return AppBackground(
      type: BackgroundType.clean,
      showPattern: false,
      opacity: 0,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: GedeAppBar(
          title: 'Ajukan Refund',
          showBackButton: false,
          leading: Container(
            margin: const EdgeInsets.only(left: 12, top: 8, bottom: 8),
            decoration: BoxDecoration(
              color: GedeTrekColors.surfaceContainerLow,
              shape: BoxShape.circle,
              border: Border.all(color: GedeTrekColors.surfaceContainer),
            ),
            child: IconButton(
              padding: EdgeInsets.zero,
              icon: Icon(PhosphorIcons.x(), color: GedeTrekColors.onSurface, size: 20),
              onPressed: () => Navigator.pop(context),
            ),
          ),
        ),
        body: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Container(
                width: 64,
                height: 64,
                decoration: BoxDecoration(
                  color: GedeTrekColors.warning.withValues(alpha: 0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  PhosphorIcons.currencyCircleDollar(),
                  color: GedeTrekColors.warning,
                  size: 30,
                ),
              ),
              const SizedBox(height: 16),
              Text(
                b.basecamp?['name'] ?? '',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.primary,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'Booking ${b.bookingCode}',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12,
                  color: GedeTrekColors.textSecondary,
                ),
              ),
              const SizedBox(height: 24),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: GedeTrekColors.warning.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(
                    color: GedeTrekColors.warning.withValues(alpha: 0.3),
                  ),
                ),
                child: Text(
                  'Pengajuan refund akan diteruskan ke admin untuk diproses. '
                  'Pastikan Anda sudah menghubungi CS terlebih dahulu.',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    color: GedeTrekColors.textSecondary,
                  ),
                ),
              ),
              const SizedBox(height: 20),
              TextField(
                controller: reasonController,
                maxLines: 4,
                maxLength: 500,
                decoration: InputDecoration(
                  hintText: 'Tuliskan alasan pengajuan refund Anda',
                  hintStyle: GoogleFonts.hankenGrotesk(fontSize: 14),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                  contentPadding: const EdgeInsets.all(14),
                ),
              ),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton(
                  onPressed: isSubmitting
                      ? null
                      : () async {
                          final reason = reasonController.text.trim();
                          if (reason.isEmpty) {
                            MountainSnackbar.error(context, 'Alasan refund wajib diisi');
                            return;
                          }
                          final navigator = Navigator.of(context);
                          final api = Provider.of<ApiService>(
                            context,
                            listen: false,
                          );
                          setState(() => isSubmitting = true);
                          final result = await api.submitRefundRequest(
                            b.uuid,
                            reason,
                          );
                          if (!context.mounted) return;
                          if (result['success'] == true) {
                            MountainSnackbar.success(context, result['message'] ?? '');
                          } else {
                            MountainSnackbar.error(context, result['message'] ?? '');
                          }
                          navigator.pop(result['success'] == true);
                        },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: GedeTrekColors.primary,
                    foregroundColor: Colors.white,
                    shape: const StadiumBorder(),
                  ),
                  child: isSubmitting
                      ? const SizedBox(
                          width: 22,
                          height: 22,
                          child: CircularProgressIndicator(
                            strokeWidth: 2.5,
                            color: Colors.white,
                          ),
                        )
                      : Text(
                          'Kirim Pengajuan Refund',
                          style: GoogleFonts.hankenGrotesk(
                            fontWeight: FontWeight.w800,
                            fontSize: 16,
                          ),
                        ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CancelDialog extends StatefulWidget {
  @override
  State<_CancelDialog> createState() => _CancelDialogState();
}

class _CancelDialogState extends State<_CancelDialog> {
  final _controller = TextEditingController();

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(
        'Batalkan Booking?',
        style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800),
      ),
      content: TextField(
        controller: _controller,
        decoration: const InputDecoration(
          labelText: 'Alasan pembatalan (opsional)',
          border: OutlineInputBorder(),
        ),
        maxLines: 3,
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Tutup'),
        ),
        TextButton(
          onPressed: () => Navigator.pop(context, _controller.text),
          style: TextButton.styleFrom(foregroundColor: GedeTrekColors.error),
          child: const Text('Ya, Batalkan'),
        ),
      ],
    );
  }
}
