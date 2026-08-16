import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../services/api_service.dart';
import 'payment_screen.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/mountain_snackbar.dart';

class StatusBookingScreen extends StatefulWidget {
  final String uuid;

  const StatusBookingScreen({super.key, required this.uuid});

  @override
  State<StatusBookingScreen> createState() => _StatusBookingScreenState();
}

class _StatusBookingScreenState extends State<StatusBookingScreen> {
  Map<String, dynamic>? _booking;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadBookingDetail();
  }

  Future<void> _loadBookingDetail() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final detail = await api.fetchBookingDetail(widget.uuid);
    if (mounted) {
      setState(() {
        _booking = detail;
        _isLoading = false;
      });
    }
  }

  Future<void> _handleCancelBooking() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(
          'Batalkan Booking',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold),
        ),
        content: Text(
          'Apakah Anda yakin ingin membatalkan booking ini? Tindakan ini tidak dapat dibatalkan.',
          style: GoogleFonts.hankenGrotesk(),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text('Tidak', style: GoogleFonts.hankenGrotesk()),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(
              'Ya, Batalkan',
              style: GoogleFonts.hankenGrotesk(
                color: GedeTrekColors.error,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
        ],
      ),
    );

    if (confirm != true || !mounted) return;

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.cancelBooking(widget.uuid);

    if (!mounted) return;

    if (result['success'] == true) {
      MountainSnackbar.info(context, result['message'] ?? '');
    } else {
      MountainSnackbar.error(context, result['message'] ?? '');
    }

    if (result['success'] == true) {
      _loadBookingDetail();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: const GedeAppBar(title: 'Status Booking'),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: GedeTrekColors.primary),
            )
          : _booking == null
              ? _buildError()
              : _buildContent(),
    );
  }

  Widget _buildError() {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const GedeTrekIcon(GedeTrekIconGlyph.error, size: 48, color: GedeTrekColors.error),
          const SizedBox(height: 16),
          Text(
            'Booking tidak ditemukan',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: GedeTrekColors.onSurface,
            ),
          ),
          const SizedBox(height: 8),
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text(
              'Kembali',
              style: GoogleFonts.hankenGrotesk(
                color: GedeTrekColors.primary,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildContent() {
    final booking = _booking!;
    final status = booking['status'] ?? 'pending';
    final basecampName = booking['basecamp']?['name'] ?? 'Gunung Gede';
    final packageName = booking['package']?['name'] ?? 'Paket';
    final checkInDate = DateFormatter.formatDate(booking['check_in_date']);
    final totalAmount = booking['total_amount'];
    final uuid = booking['uuid'] ?? '';
    final payments = booking['payments'] as List<dynamic>? ?? [];
    final tickets = booking['tickets'] as List<dynamic>? ?? [];
    final members = booking['members'] as List<dynamic>? ?? [];

    return RefreshIndicator(
      color: GedeTrekColors.primary,
      onRefresh: _loadBookingDetail,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildStatusHero(status),
            const SizedBox(height: 20),

            Text(
              'INFORMASI BOOKING',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: GedeTrekColors.primary,
                letterSpacing: 0.5,
              ),
            ),
            const SizedBox(height: 8),
            _buildDetailCard([
              _buildDetailRow('Basecamp', basecampName),
              _buildDivider(),
              _buildDetailRow('Paket', packageName),
              _buildDivider(),
              _buildDetailRow('Tanggal', checkInDate),
              _buildDivider(),
              _buildDetailRow('Booking ID', '#${uuid.length > 8 ? uuid.substring(0, 8).toUpperCase() : uuid.toUpperCase()}'),
              if (totalAmount != null) ...[
                _buildDivider(),
                _buildDetailRow('Total Biaya', CurrencyFormatter.format(totalAmount)),
              ],
              _buildDivider(),
              _buildDetailRow('Status', StatusFormatter.getLabel(status)),
            ]),

            if (members.isNotEmpty) ...[
              const SizedBox(height: 20),
              Text(
                'ANGGOTA ROMBONGAN',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: GedeTrekColors.primary,
                  letterSpacing: 0.5,
                ),
              ),
              const SizedBox(height: 8),
              _buildDetailCard(
                members.asMap().entries.map((entry) {
                  return Padding(
                    padding: const EdgeInsets.symmetric(vertical: 2),
                    child: _buildDetailRow(
                      'Anggota ${entry.key + 1}',
                      entry.value['name'] ?? '-',
                    ),
                  );
                }).toList(),
              ),
            ],

            const SizedBox(height: 20),

            Text(
              'TIMELINE PROSES',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: GedeTrekColors.primary,
                letterSpacing: 0.5,
              ),
            ),
            const SizedBox(height: 8),
            _buildTimelineCard(status),

            if (status == 'pending' && payments.isNotEmpty) ...[
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 50,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: GedeTrekColors.secondary,
                    foregroundColor: GedeTrekColors.onSecondary,
                    shape: const StadiumBorder(),
                    elevation: 2,
                  ),
                  onPressed: () {
                    final puuid = payments.first['uuid'] ?? '';
                    if (puuid.isNotEmpty) {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => PaymentScreen(
                            paymentUuid: puuid,
                            amount: SafeParser.parseDouble(payments.first['amount']),
                            bookingUuid: _booking?['uuid'],
                          ),
                        ),
                      ).then((_) => _loadBookingDetail());
                    }
                  },
                  icon: const GedeTrekIcon(GedeTrekIconGlyph.payment, size: 18, color: Colors.white),
                  label: Text(
                    'Bayar Sekarang',
                    style: GoogleFonts.hankenGrotesk(
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                    ),
                  ),
                ),
              ),
            ],

            if (tickets.isNotEmpty) ...[
              const SizedBox(height: 20),
              Text(
                'E-TIKET',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: GedeTrekColors.primary,
                  letterSpacing: 0.5,
                ),
              ),
              const SizedBox(height: 8),
              ...tickets.map((t) {
                return Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.06),
                          blurRadius: 8,
                          offset: const Offset(0, 2),
                        ),
                      ],
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primaryFixed,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: const GedeTrekIcon(GedeTrekIconGlyph.ticket,
                              size: 20, color: GedeTrekColors.primary),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                t['ticket_code'] ?? t['uuid'] ?? '-',
                                style: GoogleFonts.hankenGrotesk(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13,
                                  color: GedeTrekColors.onSurface,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                t['member']?['name'] ?? '-',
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
                            color: GedeTrekColors.primaryFixed,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            (t['status'] ?? 'active').toUpperCase(),
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: GedeTrekColors.primary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              }),
            ],

            if (status == 'pending') ...[
              const SizedBox(height: 16),
              Center(
                child: TextButton.icon(
                  onPressed: _handleCancelBooking,
                  icon: const GedeTrekIcon(GedeTrekIconGlyph.cancel, size: 16,
                      color: GedeTrekColors.error),
                  label: Text(
                    'Batalkan Booking',
                    style: GoogleFonts.hankenGrotesk(
                      color: GedeTrekColors.error,
                      fontWeight: FontWeight.bold,
                      fontSize: 13,
                    ),
                  ),
                ),
              ),
            ],

            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  Widget _buildStatusHero(String status) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: StatusFormatter.getColor(status).withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(8),
            ),
            child: GedeTrekIcon(_statusIcon(status), size: 24, color: StatusFormatter.getColor(status)),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _statusTitle(status),
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.onSurface,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  _statusSubtitle(status),
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    color: GedeTrekColors.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTimelineCard(String status) {
    final steps = [
      {'label': 'Booking Dibuat', 'done': true},
      {'label': 'Menunggu Pembayaran', 'done': status != 'pending'},
      {'label': 'Pembayaran Terkonfirmasi', 'done': status == 'confirmed' || status == 'completed'},
      {'label': 'Selesai', 'done': status == 'completed'},
    ];

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: status == 'cancelled' ? GedeTrekColors.error.withValues(alpha: 0.08) : Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: status == 'cancelled'
            ? Border.all(color: GedeTrekColors.error.withValues(alpha: 0.25))
            : null,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: status == 'cancelled'
          ? Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: GedeTrekColors.errorContainer,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const GedeTrekIcon(GedeTrekIconGlyph.cancel, size: 24, color: GedeTrekColors.error),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Booking ini telah dibatalkan.',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: GedeTrekColors.onErrorContainer,
                    ),
                  ),
                ),
              ],
            )
          : Column(
              children: steps.asMap().entries.map((entry) {
                final i = entry.key;
                final step = entry.value;
                final isDone = step['done'] as bool;
                final isLast = i == steps.length - 1;

                return Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Column(
                      children: [
                        Container(
                          width: 28,
                          height: 28,
                          decoration: BoxDecoration(
                            color: isDone ? GedeTrekColors.primary : Colors.white,
                            shape: BoxShape.circle,
                            border: isDone
                                ? null
                                : Border.all(
                                    color: GedeTrekColors.outlineVariant, width: 2),
                          ),
                          child: isDone
                              ? const GedeTrekIcon(GedeTrekIconGlyph.check, size: 16, color: Colors.white)
                              : null,
                        ),
                        if (!isLast)
                          Container(
                            width: 2,
                            height: 28,
                            color: isDone
                                ? GedeTrekColors.primary
                                : GedeTrekColors.outlineVariant,
                          ),
                      ],
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Padding(
                        padding: EdgeInsets.only(top: 4.0, bottom: isLast ? 0 : 8),
                        child: Text(
                          step['label'] as String,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 13,
                            fontWeight: isDone ? FontWeight.bold : FontWeight.normal,
                            color: isDone
                                ? GedeTrekColors.onSurface
                                : GedeTrekColors.onSurfaceVariant,
                          ),
                        ),
                      ),
                    ),
                  ],
                );
              }).toList(),
            ),
    );
  }

  Widget _buildDetailCard(List<Widget> children) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(children: children),
    );
  }

  Widget _buildDetailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              color: GedeTrekColors.onSurfaceVariant,
            ),
          ),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: GedeTrekColors.onSurface,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDivider() {
    return Divider(
      height: 12,
      color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
    );
  }

  GedeTrekIconGlyph _statusIcon(String status) {
    switch (status) {
      case 'confirmed':
        return GedeTrekIconGlyph.check;
      case 'completed':
        return GedeTrekIconGlyph.star;
      case 'cancelled':
        return GedeTrekIconGlyph.cancel;
      default:
        return GedeTrekIconGlyph.clock;
    }
  }

  String _statusTitle(String status) {
    switch (status) {
      case 'pending':
        return 'Menunggu Pembayaran';
      case 'confirmed':
        return 'Booking Dikonfirmasi';
      case 'completed':
        return 'Pendakian Selesai';
      case 'cancelled':
        return 'Booking Dibatalkan';
      default:
        return status;
    }
  }

  String _statusSubtitle(String status) {
    switch (status) {
      case 'pending':
        return 'Segera selesaikan pembayaran agar booking Anda dikonfirmasi.';
      case 'confirmed':
        return 'Booking Anda telah dikonfirmasi. Tunjukkan e-tiket saat di basecamp.';
      case 'completed':
        return 'Terima kasih telah mendaki bersama Gede Booking!';
      case 'cancelled':
        return 'Booking ini telah dibatalkan.';
      default:
        return '';
    }
  }
}
