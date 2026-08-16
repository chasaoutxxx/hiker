import 'dart:io';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:share_plus/share_plus.dart';
import 'package:path_provider/path_provider.dart';
import '../core/models/ticket_model.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../core/widgets/performance_helpers.dart';
import '../services/api_service.dart';
import 'dart:ui';
import '../core/widgets/ticket_clipper.dart';
import '../core/widgets/default_basecamp_cover.dart';
class TicketDetailScreen extends StatefulWidget {
  final String uuid;

  const TicketDetailScreen({super.key, required this.uuid});

  @override
  State<TicketDetailScreen> createState() => _TicketDetailScreenState();
}

class _TicketDetailScreenState extends State<TicketDetailScreen> {
  TicketModel? _ticket;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadTicket();
  }

  Future<void> _loadTicket() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchTicket(widget.uuid);
    if (mounted && data != null) {
      setState(() {
        _ticket = TicketModel.fromJson(data);
        _isLoading = false;
      });
    } else if (mounted) {
      setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'E-Tiket',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1.0),
        ),
      ),
      body: _isLoading
          ? const Center(child: AppLoadingWidget())
          : _ticket == null
              ? AppEmptyStateWidget(
                  icon: GedeTrekIconGlyph.ticket,
                  title: 'Tiket Tidak Ditemukan',
                  message: 'Tiket yang Anda cari mungkin telah dibatalkan atau tidak tersedia.',
                  action: TextButton(
                    onPressed: _loadTicket,
                    child: const Text('Muat ulang'),
                  ),
                )
              : _buildContent(),
    );
  }

  Widget _buildContent() {
    final t = _ticket!;
    final member = t.member;
    final booking = t.booking;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          _buildTicketCard(t),
          const SizedBox(height: 16),
          if (member != null) _buildMemberInfo(member),
          const SizedBox(height: 16),
          if (booking != null) _buildBookingInfo(booking),
          const SizedBox(height: 16),
          _buildStatusInfo(t),
          const SizedBox(height: 16),
          _buildPdfActions(),
          const SizedBox(height: 16),
        ],
      ),
    );
  }

  Widget _buildTicketCard(TicketModel t) {
    final bookingStatus = t.booking?['status']?.toString().toLowerCase();
    final isPaid = bookingStatus == 'confirmed' || bookingStatus == 'lunas' || bookingStatus == 'completed';

    return ClipPath(
      clipper: TicketClipper(yOffset: -80), // Potongan ~80px dari bawah (area dashed separator)
      child: Container(
        width: double.infinity,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: GedeTrekColors.primary.withValues(alpha: 0.15),
          ),
          // We keep shadow if needed, but clipPath cuts it, so it's a flat premium look
        ),
        child: Stack(
          children: [
            // LUNAS Watermark
            if (isPaid)
              Positioned(
                right: -40,
                top: 80,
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
          // Cover etiket
          ClipRRect(
            borderRadius: const BorderRadius.vertical(
              top: Radius.circular(8),
            ),
            child: AspectRatio(
              aspectRatio: 1200 / 354,
              child: const DefaultBasecampCover(),
            ),
          ),
          // Top section
          Container(
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 16),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'E-TIKET',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.primary,
                        letterSpacing: 2,
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: t.isCheckedIn
                            ? GedeTrekColors.success
                            : GedeTrekColors.primary,
                        borderRadius: BorderRadius.circular(100),
                      ),
                      child: Text(
                        t.isCheckedIn ? 'CHECK-IN' : 'AKTIF',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 20),
                Builder(builder: (context) {
                  if (!isPaid) {
                    return Column(
                      children: [
                        Stack(
                          alignment: Alignment.center,
                          children: [
                            // Blurred Dummy QR
                            ImageFiltered(
                              imageFilter: ImageFilter.blur(sigmaX: 6, sigmaY: 6),
                              child: Container(
                                width: 140,
                                height: 140,
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(8),
                                  border: Border.all(
                                    color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
                                  ),
                                ),
                                child: QrImageView(
                                  data: 'dummy_pending_qr_code',
                                  size: 140,
                                  eyeStyle: QrEyeStyle(color: GedeTrekColors.outline),
                                  dataModuleStyle: QrDataModuleStyle(color: GedeTrekColors.outline),
                                ),
                              ),
                            ),
                            // Padlock Overlay
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.9),
                                shape: BoxShape.circle,
                                boxShadow: [
                                  BoxShadow(color: Colors.black.withValues(alpha: 0.1), blurRadius: 12)
                                ],
                              ),
                              child: Icon(Icons.lock_outline, color: GedeTrekColors.error, size: 36),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        Text(
                          'BELUM LUNAS',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 16,
                            fontWeight: FontWeight.w900,
                            color: GedeTrekColors.error,
                          ),
                        ),
                      ],
                    );
                  }

                  return Column(
                    children: [
                      Container(
                        width: 140,
                        height: 140,
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
                          ),
                        ),
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: QrImageView(
                            data: t.ticketCode,
                            size: 140,
                            eyeStyle: QrEyeStyle(color: GedeTrekColors.primary),
                            dataModuleStyle: QrDataModuleStyle(color: GedeTrekColors.primary),
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      Text(
                        t.ticketCode,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 20,
                          fontWeight: FontWeight.w800,
                          color: GedeTrekColors.onSurface,
                          letterSpacing: 3,
                        ),
                      ),
                    ],
                  );
                }),
                const SizedBox(height: 4),
                Text(
                  'Kode Tiket',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    color: GedeTrekColors.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ),

          // Dashed separator
          _dashedSeparator(),

          // Bottom info
          Container(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'PAKET',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: GedeTrekColors.onSurfaceVariant,
                          letterSpacing: 0.5,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        (t.booking?['package'] as Map<String, dynamic>?)?['name'] ?? (t.booking?['basecamp'] as Map<String, dynamic>?)?['name'] ?? '-',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: GedeTrekColors.onSurface,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'TANGGAL',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: GedeTrekColors.onSurfaceVariant,
                          letterSpacing: 0.5,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        DateFormatter.formatDate(t.booking?['check_in_date']),
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: GedeTrekColors.onSurface,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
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
    );
  }

  Widget _dashedSeparator() {
    return Container(
      height: 1,
      margin: const EdgeInsets.symmetric(horizontal: 20),
      child: Row(
        children: List.generate(50, (i) => Expanded(
          child: Container(
            height: 1,
            color: i.isEven ? GedeTrekColors.outlineVariant.withValues(alpha: 0.5) : Colors.transparent,
          ),
        )),
      ),
    );
  }

  Widget _buildMemberInfo(Map<String, dynamic> member) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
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
          Text(
            'Data Pendaki',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.primary,
              letterSpacing: 0.5,
            ),
          ),
          const SizedBox(height: 12),
          _infoRow('Nama', member['name'] ?? '-'),
          _infoRow('NIK', member['nik'] ?? '-'),
          _infoRow('No. Telepon', member['phone'] ?? '-'),
          if (member['is_leader'] == true)
            Container(
              margin: const EdgeInsets.only(top: 8),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
              decoration: BoxDecoration(
                color: GedeTrekColors.primaryFixed,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                'Ketua Rombongan',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.primary,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildBookingInfo(Map<String, dynamic> booking) {
    final basecamp = booking['basecamp'] as Map<String, dynamic>?;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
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
          Text(
            'Informasi Booking',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.primary,
              letterSpacing: 0.5,
            ),
          ),
          const SizedBox(height: 12),
          _infoRow('Kode Booking', booking['booking_code'] ?? '-'),
          if (basecamp != null) _infoRow('Basecamp', basecamp['name'] ?? '-'),
        ],
      ),
    );
  }

  Widget _buildStatusInfo(TicketModel t) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Row(
        children: [
          Icon(
            t.isCheckedIn ? Icons.verified : Icons.info_outline,
            color: t.isCheckedIn ? GedeTrekColors.success : GedeTrekColors.primary,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              t.isCheckedIn ? 'Pendaki sudah melakukan check-in.' : 'Tunjukkan e-tiket ini ke petugas basecamp.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.textSecondary,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPdfActions() {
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
          ),
        ],
      ),
      child: Column(
        children: [
          SizedBox(
            width: double.infinity,
            height: 46,
            child: FilledButton.icon(
              onPressed: _handleDownloadPdf,
              icon: const Icon(Icons.download, size: 18),
              label: Text('Download PDF Tiket',
                style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700, fontSize: 14)),
              style: FilledButton.styleFrom(
                backgroundColor: GedeTrekColors.primary,
                shape: const StadiumBorder(),
              ),
            ),
          ),
          const SizedBox(height: 10),
          SizedBox(
            width: double.infinity,
            height: 46,
            child: OutlinedButton.icon(
              onPressed: _handleShare,
              icon: const Icon(Icons.share, size: 18),
              label: Text('Bagikan Tiket',
                style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700, fontSize: 14)),
              style: OutlinedButton.styleFrom(
                side: BorderSide(color: GedeTrekColors.primary.withValues(alpha: 0.3)),
                shape: const StadiumBorder(),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _handleDownloadPdf() async {
    final api = Provider.of<ApiService>(context, listen: false);
    if (!mounted) return;
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => const Center(
        child: CircularProgressIndicator(color: GedeTrekColors.primary),
      ),
    );
    final bytes = await api.downloadTicketPdf(widget.uuid);
    if (!mounted) return;
    Navigator.pop(context);

    if (bytes != null && bytes.isNotEmpty) {
      try {
        final dir = await getTemporaryDirectory();
        final file = File('${dir.path}/e-tiket-${widget.uuid}.pdf');
        await file.writeAsBytes(bytes, flush: true);
        if (!mounted) return;
        await Share.shareXFiles(
          [XFile(file.path, mimeType: 'application/pdf')],
          text: 'E-Tiket Gede Booking',
        );
        return;
      } catch (e) {
        debugPrint('Save ticket PDF error: $e');
      }
    }

    final url = await api.getTicketPdfUrl(widget.uuid);
    if (!mounted) return;
    if (url != null) {
      final uri = Uri.tryParse(url);
      if (uri != null) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
        return;
      }
    }
    MountainSnackbar.error(context, 'Gagal mengunduh PDF');
  }

  Future<void> _handleShare() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final bytes = await api.downloadTicketPdf(widget.uuid);
    if (!mounted) return;
    if (bytes != null && bytes.isNotEmpty) {
      try {
        final dir = await getTemporaryDirectory();
        final file = File('${dir.path}/e-tiket-${widget.uuid}.pdf');
        await file.writeAsBytes(bytes, flush: true);
        if (!mounted) return;
        await Share.shareXFiles(
          [XFile(file.path, mimeType: 'application/pdf')],
          text: 'E-Tiket Gede Booking',
        );
        return;
      } catch (e) {
        debugPrint('Share ticket PDF error: $e');
      }
    }
    final url = await api.getTicketPdfUrl(widget.uuid);
    if (!mounted) return;
    if (url != null) {
      await Share.share('E-Tiket Gede Booking: $url');
      return;
    }
    MountainSnackbar.error(context, 'Gagal membagikan tiket');
  }

  Widget _infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 120,
            child: Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.outline,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: GedeTrekColors.textPrimary,
              ),
            ),
          ),
        ],
      ),
    );
  }
}


