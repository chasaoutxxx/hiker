import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:share_plus/share_plus.dart';
import 'package:path_provider/path_provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/app_background.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';

import '../services/api_service.dart';
import 'dart:ui';
import '../core/widgets/ticket_clipper.dart';
import '../core/widgets/default_basecamp_cover.dart';
import 'booking_detail_screen.dart';
import 'payment_screen.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../core/widgets/performance_helpers.dart';
import 'notification_screen.dart';
import 'login_screen.dart';

class MyTicketsScreen extends StatefulWidget {
  const MyTicketsScreen({super.key});

  @override
  State<MyTicketsScreen> createState() => _MyTicketsScreenState();
}

class _MyTicketsScreenState extends State<MyTicketsScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<ApiService>(context, listen: false).fetchBookings();
    });
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AppBackground(
      type: BackgroundType.sunrise,
      showPattern: true,
      opacity: 0.03,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: GedeAppBar(
          title: 'Tiket Saya',
          backgroundColor: const Color(0xFF012D1D),
          actions: [
            Consumer<ApiService>(
              builder: (context, api, _) => Stack(
                clipBehavior: Clip.none,
                children: [
                  IconButton(
                    icon: const Icon(Icons.notifications_outlined, color: Colors.white, size: 24),
                    onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const NotificationScreen())),
                  ),
                if (api.unreadNotificationCount > 0)
                  Positioned(
                    right: 6,
                    top: 8,
                    child: Container(
                      padding: const EdgeInsets.all(4),
                      decoration: const BoxDecoration(
                        color: GedeTrekColors.error,
                        shape: BoxShape.circle,
                      ),
                      constraints: const BoxConstraints(minWidth: 18, minHeight: 18),
                      child: Text(
                        '${api.unreadNotificationCount}',
                        style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: Colors.white),
                        textAlign: TextAlign.center,
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(48),
          child: Container(
            color: const Color(0xFF012D1D),
            child: TabBar(
              controller: _tabController,
              labelColor: const Color(0xFF34D399),
              unselectedLabelColor: Colors.white.withValues(alpha: 0.65),
              indicatorColor: const Color(0xFF34D399),
              indicatorWeight: 3,
              labelPadding: const EdgeInsets.symmetric(horizontal: 4),
              labelStyle: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w900),
              unselectedLabelStyle: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w600),
              tabs: const [
                Tab(
                  child: FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.confirmation_number_rounded, size: 15),
                        SizedBox(width: 4),
                        Text('Aktif'),
                      ],
                    ),
                  ),
                ),
                Tab(
                  child: FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.pending_actions_rounded, size: 15),
                        SizedBox(width: 4),
                        Text('Belum Bayar'),
                      ],
                    ),
                  ),
                ),
                Tab(
                  child: FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(Icons.history_rounded, size: 15),
                        SizedBox(width: 4),
                        Text('Riwayat'),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        showBackButton: false,
      ),
      body: Consumer<ApiService>(
        builder: (context, api, _) {
          if (!api.isLoggedIn) {
            return _buildGuestPlaceholder(context);
          }
          if (api.isLoading && api.bookings.isEmpty) {
            return const Center(
              child: AppLoadingWidget(),
            );
          }

          final pendingTickets = api.bookings
              .where((b) =>
                  b['status'] == 'pending' ||
                  b['status'] == 'menunggu_pembayaran' ||
                  b['payment_status'] == 'unpaid')
              .toList();

          final activeTickets = api.bookings
              .where((b) =>
                  b['status'] == 'menunggu_konfirmasi' ||
                  b['status'] == 'confirmed' ||
                  b['status'] == 'lunas' ||
                  b['status'] == 'checked_in')
              .toList();

          final historyTickets = api.bookings
              .where((b) =>
                  b['status'] == 'completed' ||
                  b['status'] == 'cancelled' ||
                  b['status'] == 'ditolak')
              .toList();

          return TabBarView(
            controller: _tabController,
            children: [
              // Aktif Tab
              _buildTicketList(activeTickets, api, tabType: 'active'),
              // Belum Bayar Tab
              _buildTicketList(pendingTickets, api, tabType: 'pending'),
              // Riwayat Tab
              _buildTicketList(historyTickets, api, tabType: 'history'),
            ],
          );
        },
      ),
      ),
    );
  }

  Widget _buildTicketList(
    List<dynamic> tickets,
    ApiService api, {
    required String tabType,
  }) {
    if (tickets.isEmpty) {
      return _buildEmptyState(tabType);
    }

    return RefreshIndicator(
      color: GedeTrekColors.primary,
      onRefresh: () => api.fetchBookings(force: true),
      child: ListView.builder(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
        itemCount: tickets.length,
        itemBuilder: (context, index) {
          return Padding(
            padding: const EdgeInsets.only(bottom: 16),
            child: _buildTicketCard(tickets[index], tabType: tabType),
          );
        },
      ),
    );
  }

  Widget _buildEmptyState(String tabType) {
    final String title;
    final String subtitle;
    if (tabType == 'pending') {
      title = 'Belum Ada Pembayaran Tertunda';
      subtitle = 'Booking yang menunggu pembayaran akan muncul di sini.';
    } else if (tabType == 'active') {
      title = 'Belum Ada Tiket Aktif';
      subtitle = 'Tiket pendakian yang sudah dikonfirmasi akan muncul di sini.';
    } else {
      title = 'Belum Ada Riwayat';
      subtitle = 'Riwayat tiket lama akan tampil di sini.';
    }
    return AppEmptyStateWidget(
      icon: GedeTrekIconGlyph.ticket,
      title: title,
      message: subtitle,
      iconColor: GedeTrekColors.primary,
      iconBgColor: GedeTrekColors.primary.withValues(alpha: 0.08),
    );
  }

  Widget _buildTicketCard(Map<String, dynamic> booking, {required String tabType}) {
    final basecampName = booking['basecamp']?['name'] ?? 'Basecamp';
    final trailName = booking['basecamp']?['trail']?['name'] ?? '';
    final packageName = booking['package']?['name'] ?? 'Paket Pendakian';
    final checkInDate = DateFormatter.formatDate(booking['check_in_date']);
    final status = booking['status'] ?? 'pending';
    final uuid = booking['uuid'] ?? '';
    final bookingCode = booking['booking_code'] ?? (uuid.length >= 7 ? uuid.substring(0, 7).toUpperCase() : uuid.toUpperCase());


    final refundAmt = booking['refund_amount'] != null ? double.tryParse(booking['refund_amount'].toString()) ?? 0.0 : 0.0;

    final statusLabel = status == 'confirmed' || status == 'lunas'
        ? 'LUNAS'
        : status == 'completed'
            ? 'SELESAI'
            : (status == 'pending' || status == 'menunggu_pembayaran')
                ? 'MENUNGGU PEMBAYARAN'
                : status == 'menunggu_konfirmasi'
                    ? 'MENUNGGU VERIFIKASI'
                    : status == 'ditolak'
                        ? 'DITOLAK'
                        : status == 'cancelled'
                            ? (refundAmt > 0 ? 'REFUND' : 'BATAL')
                            : 'SELESAI';

    final Color statusBadgeBg = (status == 'pending' || status == 'menunggu_pembayaran')
        ? const Color(0xFF0EA5E9)
        : status == 'menunggu_konfirmasi'
            ? const Color(0xFF0284C7)
            : (status == 'confirmed' || status == 'lunas' || status == 'checked_in')
                ? GedeTrekColors.success
                : (status == 'ditolak' || (status == 'cancelled' && refundAmt == 0))
                    ? GedeTrekColors.error
                    : (status == 'cancelled' && refundAmt > 0)
                        ? GedeTrekColors.warning // Sky Blue
                        : const Color(0xFF475569);

    return GestureDetector(
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => BookingDetailScreen(uuid: uuid)),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: ClipPath(
          clipper: TicketClipper(yOffset: -240),
          child: Container(
            color: Colors.white,
            child: Stack(
              children: [
                // LUNAS Watermark
                if (status == 'confirmed' || status == 'completed' || status == 'lunas')
                  Positioned(
                    right: -40,
                    bottom: 120,
                    child: Transform.rotate(
                      angle: -0.5,
                      child: Text(
                        'LUNAS',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 100,
                          fontWeight: FontWeight.w900,
                          color: GedeTrekColors.success.withValues(alpha: 0.05),
                          letterSpacing: 8,
                        ),
                      ),
                    ),
                  ),
                Column(
                  children: [
                    // ── Hero Image with badges ──
                    Stack(
                      children: [
                        ClipRRect(
                          borderRadius: const BorderRadius.vertical(
                            top: Radius.circular(12),
                          ),
                          child: _heroBg(),
                        ),
                        // Gradient overlay
                        Positioned.fill(
                          child: Container(
                            decoration: BoxDecoration(
                              borderRadius: const BorderRadius.vertical(
                                top: Radius.circular(12),
                              ),
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [
                                Colors.black.withValues(alpha: 0.2),
                                Colors.black.withValues(alpha: 0.55),
                              ],
                            ),
                          ),
                        ),
                      ),
                      // Status badge (top-left)
                      Positioned(
                        top: 10,
                        left: 12,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(
                            color: statusBadgeBg,
                            borderRadius: BorderRadius.circular(100),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              GedeTrekIcon(
                                (status == 'pending' || status == 'menunggu_pembayaran')
                                    ? GedeTrekIconGlyph.mountain
                                    : (status == 'confirmed' || status == 'lunas' || status == 'checked_in')
                                        ? GedeTrekIconGlyph.check
                                        : GedeTrekIconGlyph.mountain,
                                color: Colors.white,
                                size: 12,
                                strokeWidth: 2.8,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                statusLabel,
                                style: GoogleFonts.hankenGrotesk(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 11,
                                  color: Colors.white,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      // E-Tiket badge (top-right)
                      Positioned(
                        top: 10,
                        right: 12,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.2),
                            border: Border.all(color: Colors.white.withValues(alpha: 0.5)),
                            borderRadius: BorderRadius.circular(100),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const GedeTrekIcon(
                                GedeTrekIconGlyph.ticket,
                                color: Colors.white,
                                size: 12,
                                strokeWidth: 2.6,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                'E-TIKET',
                                style: GoogleFonts.hankenGrotesk(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 11,
                                  color: Colors.white,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),

                  // ── Ticket Body ──
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          packageName,
                          style: GoogleFonts.hankenGrotesk(
                            fontWeight: FontWeight.w800,
                            fontSize: 18,
                            color: GedeTrekColors.onSurface,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 12),
                        // 2-Column Info Grid
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Column(
                                children: [
                                  _infoRow(GedeTrekIconGlyph.calendar, 'TANGGAL', checkInDate),
                                  const SizedBox(height: 8),
                                  _infoRow(GedeTrekIconGlyph.pin, 'BASECAMP', basecampName),
                                ],
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                children: [
                                  _infoRow(GedeTrekIconGlyph.package, 'PAKET', packageName),
                                  const SizedBox(height: 8),
                                  _infoRow(GedeTrekIconGlyph.people, 'PENDAKI', '${booking['group_size'] ?? 1} Orang'),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(6),
                              decoration: BoxDecoration(
                                color: GedeTrekColors.primary.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: const GedeTrekIcon(
                                GedeTrekIconGlyph.ticket,
                                size: 16,
                                color: GedeTrekColors.primary,
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'KODE BOOKING',
                                    style: GoogleFonts.hankenGrotesk(
                                      fontSize: 11,
                                      fontWeight: FontWeight.bold,
                                      color: GedeTrekColors.onSurfaceVariant,
                                    ),
                                  ),
                                  FittedBox(
                                    fit: BoxFit.scaleDown,
                                    alignment: Alignment.centerLeft,
                                    child: Text(
                                      '#$bookingCode',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w800,
                                        color: GedeTrekColors.onSurface,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            GestureDetector(
                              onTap: () {
                                Clipboard.setData(ClipboardData(text: bookingCode));
                                MountainSnackbar.success(context, 'Kode disalin!');
                              },
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                decoration: BoxDecoration(
                                  color: GedeTrekColors.primary.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(8),
                                  border: Border.all(
                                    color: GedeTrekColors.primary.withValues(alpha: 0.3),
                                  ),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const GedeTrekIcon(
                                      GedeTrekIconGlyph.copy,
                                      size: 13,
                                      color: GedeTrekColors.primary,
                                    ),
                                    const SizedBox(width: 4),
                                    Text(
                                      'Salin',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold,
                                        color: GedeTrekColors.primary,
                                      ),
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

                  // ── Dashed Separator ──
                  const SizedBox(height: 16),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: _buildDashedDivider(),
                  ),

                  // ── QR Code Area ──
                  Builder(builder: (context) {
                    final isPaid = status == 'confirmed' || status == 'lunas' || status == 'completed' || status == 'checked_in';
                    return Padding(
                      padding: const EdgeInsets.symmetric(vertical: 16),
                      child: Column(
                        children: [
                          Text(
                            isPaid ? 'TUNJUKKAN QR INI SAAT CHECK-IN DI BASECAMP' : 'SELESAIKAN PEMBAYARAN UNTUK MELIHAT QR',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: isPaid ? GedeTrekColors.onSurfaceVariant : GedeTrekColors.error,
                              letterSpacing: 0.8,
                            ),
                          ),
                          const SizedBox(height: 12),
                          if (isPaid)
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                border: Border.all(color: GedeTrekColors.surfaceContainerLow),
                                borderRadius: BorderRadius.circular(8),
                              ),
                              child: QrImageView(
                                data: uuid,
                                size: 140,
                                eyeStyle: const QrEyeStyle(color: GedeTrekColors.primary, eyeShape: QrEyeShape.square),
                                dataModuleStyle: const QrDataModuleStyle(color: GedeTrekColors.primary, dataModuleShape: QrDataModuleShape.square),
                              ),
                            )
                          else
                            Stack(
                              alignment: Alignment.center,
                              children: [
                                // Blurred dummy QR
                                ImageFiltered(
                                  imageFilter: ImageFilter.blur(sigmaX: 6, sigmaY: 6),
                                  child: Container(
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      border: Border.all(color: GedeTrekColors.surfaceContainerLow),
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: QrImageView(
                                      data: 'dummy_pending_qr_code_for_visual',
                                      size: 140,
                                      eyeStyle: const QrEyeStyle(color: GedeTrekColors.outline, eyeShape: QrEyeShape.square),
                                      dataModuleStyle: const QrDataModuleStyle(color: GedeTrekColors.outline, dataModuleShape: QrDataModuleShape.square),
                                    ),
                                  ),
                                ),
                                // Lock Icon Overlay
                                Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: Colors.white.withValues(alpha: 0.9),
                                    shape: BoxShape.circle,
                                    boxShadow: [
                                      BoxShadow(color: Colors.black.withValues(alpha: 0.1), blurRadius: 12)
                                    ],
                                  ),
                                  child: const Icon(Icons.lock_outline, color: GedeTrekColors.error, size: 36),
                                ),
                              ],
                            ),
                        ],
                      ),
                    );
                  }),

                  // ── Bottom Actions ──
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                    child: (status == 'pending' || status == 'menunggu_pembayaran')
                        ? SizedBox(
                            width: double.infinity,
                            child: ElevatedButton.icon(
                              onPressed: () {
                                final payments = booking['payments'] as List?;
                                final firstPayment = (payments != null && payments.isNotEmpty)
                                    ? (payments.first as Map<String, dynamic>)
                                    : null;
                                // Payment endpoints require the PAYMENT uuid (not the booking uuid).
                                final paymentUuid = firstPayment?['uuid']?.toString() ?? '';
                                final price = SafeParser.parseDouble(
                                    firstPayment?['amount'] ?? booking['total_price'] ?? booking['total_amount'] ?? 0);
                                // Capture ApiService before the async gap (avoid
                                // using BuildContext across async gaps).
                                final api =
                                    Provider.of<ApiService>(context, listen: false);
                                Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                    builder: (_) => PaymentScreen(
                                      paymentUuid: paymentUuid,
                                      amount: price,
                                      bookingUuid: uuid,
                                    ),
                                  ),
                                ).then((_) => api.fetchBookings(force: true));
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF012D1D),
                                foregroundColor: Colors.white,
                                padding: const EdgeInsets.symmetric(vertical: 12),
                                shape: const StadiumBorder(),
                                elevation: 2,
                              ),
                              icon: const Icon(Icons.payment_rounded, size: 18, color: Colors.white),
                              label: Text(
                                'Bayar Sekarang',
                                style: GoogleFonts.hankenGrotesk(
                                  fontWeight: FontWeight.w900,
                                  fontSize: 13.5,
                                  color: Colors.white,
                                ),
                              ),
                            ),
                          )
                        : Row(
                            children: [
                              Expanded(
                                child: OutlinedButton.icon(
                                  onPressed: () async {
                                    final currentContext = context;
                                    final api = Provider.of<ApiService>(currentContext, listen: false);
                                    showDialog(
                                      context: currentContext,
                                      barrierDismissible: false,
                                      builder: (context) => const Center(
                                        child: CircularProgressIndicator(color: GedeTrekColors.primary),
                                      ),
                                    );
                                    // Robust in-app download: fetch the PDF bytes directly
                                    // (no external browser dependency), then save & share.
                                    final bytes = await api.downloadTicketPdf(uuid);
                                    if (!currentContext.mounted) return;
                                    Navigator.pop(currentContext);

                                    if (bytes != null && bytes.isNotEmpty) {
                                      try {
                                        final dir = await getTemporaryDirectory();
                                        final file = File(
                                          '${dir.path}/e-tiket-${bookingCode.replaceAll('-', '')}.pdf',
                                        );
                                        await file.writeAsBytes(bytes, flush: true);
                                        if (!currentContext.mounted) return;
                                        await Share.shareXFiles(
                                          [XFile(file.path, mimeType: 'application/pdf')],
                                          text: 'E-Tiket Gede Booking: $bookingCode',
                                        );
                                        return;
                                      } catch (e) {
                                        debugPrint('Save ticket PDF error: $e');
                                      }
                                    }

                                    // Fallback: open the signed URL in the external browser.
                                    final pdfUrl = await api.getTicketPdfUrl(uuid);
                                    if (!currentContext.mounted) return;
                                    if (pdfUrl != null) {
                                      final uri = Uri.parse(pdfUrl);
                                      final canLaunch = await canLaunchUrl(uri);
                                      if (!currentContext.mounted) return;
                                      if (canLaunch) {
                                        await launchUrl(uri, mode: LaunchMode.externalApplication);
                                      } else {
                                        MountainSnackbar.error(currentContext, 'Tidak dapat membuka browser.');
                                      }
                                    } else {
                                      MountainSnackbar.error(currentContext, 'Gagal mengambil link download.');
                                    }
                                  },
                                  style: OutlinedButton.styleFrom(
                                    side: BorderSide(color: GedeTrekColors.primary.withValues(alpha: 0.4)),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                    padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
                                  ),
                                  icon: const GedeTrekIcon(
                                    GedeTrekIconGlyph.download,
                                    size: 16,
                                    color: GedeTrekColors.primary,
                                  ),
                                  label: FittedBox(
                                    fit: BoxFit.scaleDown,
                                    child: Text(
                                      'Download PDF',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontWeight: FontWeight.bold,
                                        fontSize: 11,
                                        color: GedeTrekColors.primary,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: OutlinedButton.icon(
                                  onPressed: () async {
                                    final text = 'E-Tiket Anda untuk Basecamp $basecampName (Jalur $trailName) dengan Kode Booking: $bookingCode.\n\nDetail lengkap dapat dilihat di aplikasi Gede Booking.';
                                    await Share.share(text);
                                  },
                                  style: OutlinedButton.styleFrom(
                                    side: BorderSide(color: GedeTrekColors.primary.withValues(alpha: 0.4)),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                    padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
                                  ),
                                  icon: const GedeTrekIcon(
                                    GedeTrekIconGlyph.share,
                                    size: 16,
                                    color: GedeTrekColors.primary,
                                  ),
                                  label: FittedBox(
                                    fit: BoxFit.scaleDown,
                                    child: Text(
                                      'Bagikan',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontWeight: FontWeight.bold,
                                        fontSize: 11,
                                        color: GedeTrekColors.primary,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    ),
    );
  }

  Widget _heroBg() {
    return AspectRatio(
      aspectRatio: 1200 / 354,
      child: const DefaultBasecampCover(),
    );
  }

  Widget _infoRow(GedeTrekIconGlyph icon, String label, String value) {
    return Row(
      children: [
        Container(
          padding: const EdgeInsets.all(6),
          decoration: BoxDecoration(
            color: GedeTrekColors.primary.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(8),
          ),
          child: GedeTrekIcon(icon, size: 16, color: GedeTrekColors.primary),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: GedeTrekColors.onSurfaceVariant,
                ),
              ),
              Text(
                value,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.onSurface,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildDashedDivider() {
    return CustomPaint(
      size: const Size(double.infinity, 1),
      painter: _DashedLinePainter(),
    );
  }

  Widget _buildGuestPlaceholder(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            GedeTrekIcon(GedeTrekIconGlyph.ticket, size: 64, color: GedeTrekColors.outlineVariant),
            const SizedBox(height: 16),
            Text(
              'Lihat Tiket Pendakianmu',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: GedeTrekColors.onSurface,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            Text(
              'Masuk atau daftar untuk melihat tiket dan riwayat pemesanan.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 14,
                color: GedeTrekColors.onSurfaceVariant,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton(
                onPressed: () => Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const LoginScreen()),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: GedeTrekColors.primary,
                  foregroundColor: Colors.white,
                  shape: const StadiumBorder(),
                ),
                child: const Text('Masuk / Daftar'),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DashedLinePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = GedeTrekColors.outlineVariant
      ..strokeWidth = 1.5;

    const dashWidth = 6.0;
    const dashSpace = 4.0;
    double x = 0;

    while (x < size.width) {
      canvas.drawLine(Offset(x, 0), Offset(x + dashWidth, 0), paint);
      x += dashWidth + dashSpace;
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
