import 'package:flutter/material.dart';
import '../../../core/theme/app_styles.dart';

import 'package:intl/intl.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../../services/api_service.dart';
import '../../../core/utils/formatters.dart';
import '../../booking_detail_screen.dart';

class PaymentDetailSheet extends StatelessWidget {
  final Map<String, dynamic> booking;
  final ApiService api;

  const PaymentDetailSheet({
    super.key,
    required this.booking,
    required this.api,
  });

  static void show(BuildContext context, ApiService api, Map<String, dynamic> booking) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => PaymentDetailSheet(booking: booking, api: api),
    );
  }

  String get _proofRawUrl {
    final payments = (booking['payments'] as List<dynamic>?) ?? [];
    final payment = payments.isNotEmpty ? payments.first : null;
    return payment?['proof_of_transfer']?.toString() ?? '';
  }

  bool get isPrivateProof {
    final raw = _proofRawUrl;
    return raw.isNotEmpty && api.isPrivateFileUrl(api.formatImageUrl(raw));
  }

  @override
  Widget build(BuildContext context) {
    final payments = (booking['payments'] as List<dynamic>?) ?? [];
    final payment = payments.isNotEmpty ? payments.first : null;
    var proofUrl = _proofRawUrl;

    if (proofUrl.isNotEmpty) {
      final formatted = api.formatImageUrl(proofUrl);
      if (formatted.isNotEmpty) {
        proofUrl = formatted;
      }
    }

    final amount = payment?['amount'] ?? booking['total_amount'] ?? 0;
    final paymentMethod = payment?['payment_method']?.toString() ?? '-';
    final customerName = booking['customer_name'] ?? 'N/A';
    final isActualSuperAdmin = api.canConfirmPayments;

    return Container(
      height: MediaQuery.of(context).size.height * 0.8,
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
      ),
      child: Column(
        children: [
          // Drag Handle
          Container(
            margin: const EdgeInsets.only(top: 12),
            width: 40,
            height: 4,
            decoration: BoxDecoration(
              color: const Color(0xFFE2E8F0),
              borderRadius: BorderRadius.circular(16),
            ),
          ),
          // Header
          Padding(
            padding: const EdgeInsets.fromLTRB(24, 16, 12, 8),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0EA5E9).withValues(alpha: 0.1),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(Icons.account_balance_wallet_rounded,
                      color: Color(0xFF0EA5E9), size: 20),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Verifikasi Pembayaran',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 16,
                          fontWeight: FontWeight.w900,
                          color: const Color(0xFF0F172A),
                        ),
                      ),
                      Text(
                        'Booking #${booking['booking_code'] ?? '-'}',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: const Color(0xFF64748B),
                        ),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.close_rounded, size: 22, color: Color(0xFF94A3B8)),
                  onPressed: () => Navigator.pop(context),
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: Color(0xFFF1F5F9)),

          Expanded(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Section: Info
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      _sectionHeader('INFORMASI PEMESANAN'),
                      TextButton(
                        onPressed: () {
                          Navigator.pop(context);
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => BookingDetailScreen(
                                booking: {
                                  ...Map<String, dynamic>.from(booking),
                                  'participants_count': booking['participants_count'] ?? 0,
                                },
                              ),
                            ),
                          );
                        },
                        style: TextButton.styleFrom(
                          padding: EdgeInsets.zero,
                          minimumSize: Size.zero,
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        ),
                        child: Text(
                          'Lihat Detail',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: const Color(0xFF0D9488),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  _infoCard([
                    _infoRow('Pendaki', customerName, isBold: true),
                    _infoRow('Tanggal Naik', DateFormatter.formatDate(booking['check_in_date'])),
                    _infoRow('Total Bayar', 'Rp ${_fmtAmount(amount)}', valueColor: const Color(0xFF012D1D)),
                    _infoRow('Metode', paymentMethod.toUpperCase()),
                  ]),

                  const SizedBox(height: 24),

                  // Section: Proof
                  _sectionHeader('BUKTI TRANSFER'),
                  const SizedBox(height: 12),

                  if (isActualSuperAdmin && proofUrl.isNotEmpty)
                    _proofPreview(context, proofUrl)
                  else if (!isActualSuperAdmin)
                    _adminOnlyNotice()
                  else
                    _emptyProof(),

                  const SizedBox(height: 24),
                ],
              ),
            ),
          ),

          // Footer Actions
          if (isActualSuperAdmin)
            _footerActions(context)
          else
            _nonAdminFooter(),
        ],
      ),
    );
  }

  Widget _sectionHeader(String title) {
    return Text(
      title,
      style: GoogleFonts.hankenGrotesk(
        fontSize: 10,
        fontWeight: FontWeight.w900,
        color: const Color(0xFF64748B),
        letterSpacing: 1.0,
      ),
    );
  }

  Widget _infoCard(List<Widget> children) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: children.asMap().entries.map((e) {
          return Padding(
            padding: EdgeInsets.only(bottom: e.key == children.length - 1 ? 0 : 8),
            child: e.value,
          );
        }).toList(),
      ),
    );
  }

  Widget _infoRow(String label, String value, {bool isBold = false, Color? valueColor}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: const Color(0xFF64748B),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Text(
            value,
            textAlign: TextAlign.right,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              fontWeight: isBold ? FontWeight.w900 : FontWeight.w700,
              color: valueColor ?? const Color(0xFF0F172A),
            ),
          ),
        ),
      ],
    );
  }

  Widget _proofPreview(BuildContext context, String url) {
    return GestureDetector(
      onTap: () => _showFullScreenImage(context, url),
      child: Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          boxShadow: AppStyles.defaultShadow,
        ),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(16),
          child: Stack(
            alignment: Alignment.center,
            children: [
              CachedNetworkImage(
                imageUrl: url,
                httpHeaders: isPrivateProof && api.token != null ? {'Authorization': 'Bearer ${api.token}'} : null,
                height: 250,
                width: double.infinity,
                fit: BoxFit.cover,
                placeholder: (_, __) => Container(
                  height: 250,
                  width: double.infinity,
                  color: const Color(0xFFF1F5F9),
                  child: const Center(child: CircularProgressIndicator(strokeWidth: 2)),
                ),
                errorWidget: (_, __, ___) => _emptyProof(),
              ),
              Positioned(
                bottom: 16,
                right: 16,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                  decoration: BoxDecoration(
                    color: Colors.black.withValues(alpha: 0.7),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.zoom_in_rounded, color: Colors.white, size: 14),
                      const SizedBox(width: 6),
                      Text(
                        'Perbesar Gambar',
                        style: GoogleFonts.hankenGrotesk(
                          color: Colors.white,
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showFullScreenImage(BuildContext context, String url) {
    showDialog(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: EdgeInsets.zero,
        child: Stack(
          alignment: Alignment.center,
          children: [
            InteractiveViewer(
              minScale: 0.5,
              maxScale: 5.0,
              child: CachedNetworkImage(
                imageUrl: url,
                httpHeaders: isPrivateProof && api.token != null ? {'Authorization': 'Bearer ${api.token}'} : null,
                fit: BoxFit.contain,
                width: double.infinity,
                height: double.infinity,
                placeholder: (_, __) => const Center(child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white54)),
                errorWidget: (_, __, ___) => const Center(child: Icon(Icons.broken_image_rounded, color: Colors.white54, size: 48)),
              ),
            ),
            Positioned(
              top: 40,
              right: 20,
              child: IconButton(
                icon: const Icon(Icons.close_rounded, color: Colors.white, size: 30),
                onPressed: () => Navigator.pop(ctx),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _emptyProof() {
    return Container(
      height: 200,
      width: double.infinity,
      decoration: BoxDecoration(
        color: const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.image_not_supported_outlined, color: const Color(0xFF94A3B8), size: 40),
          const SizedBox(height: 12),
          Text(
            'Bukti transfer tidak tersedia',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: const Color(0xFF94A3B8),
            ),
          ),
        ],
      ),
    );
  }

  Widget _adminOnlyNotice() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.lock_person_rounded, color: Color(0xFF64748B), size: 20),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              'Bukti transfer hanya dapat diverifikasi oleh Super Admin Platform.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                color: const Color(0xFF475569),
                fontWeight: FontWeight.w600,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _footerActions(BuildContext context) {
    return Container(
      padding: const EdgeInsets.fromLTRB(24, 16, 24, 32),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Row(
        children: [
          Expanded(
            child: OutlinedButton(
              onPressed: () => _rejectPayment(context),
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFFEF4444),
                side: const BorderSide(color: Color(0xFFFCA5A5)),
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              ),
              child: Text(
                'Tolak',
                style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            flex: 2,
            child: ElevatedButton(
              onPressed: () => _confirmPayment(context),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF012D1D),
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                elevation: 0,
              ),
              child: Text(
                'Konfirmasi & Terbitkan',
                style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _nonAdminFooter() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(24, 16, 24, 32),
      decoration: BoxDecoration(
        color: const Color(0xFFF0F9FF),
        border: const Border(top: BorderSide(color: Color(0xFFBAE6FD))),
      ),
      child: Text(
        'Akses konfirmasi terbatas untuk Super Admin.',
        textAlign: TextAlign.center,
        style: GoogleFonts.hankenGrotesk(
          fontSize: 12,
          color: const Color(0xFF0369A1),
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  String _fmtAmount(dynamic amount) {
    final n = double.tryParse((amount ?? 0).toString()) ?? 0.0;
    return NumberFormat('#,###', 'id_ID').format(n);
  }

  void _confirmPayment(BuildContext context) async {
    final uuid = booking['uuid']?.toString();
    if (uuid == null || uuid.isEmpty) return;

    final result = await api.confirmBooking(uuid);
    await api.fetchBookings();
    if (!context.mounted) return;
    Navigator.pop(context); // Close sheet

    if (context.mounted) {
      if (result != null && result['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Pembayaran dikonfirmasi!'), backgroundColor: Colors.green),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result?['message'] ?? 'Gagal konfirmasi'), backgroundColor: Colors.redAccent),
        );
      }
    }
  }

  void _rejectPayment(BuildContext context) async {
    final uuid = booking['uuid']?.toString();
    if (uuid == null || uuid.isEmpty) return;

    final reasonController = TextEditingController();
    final reason = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Tolak Pembayaran', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 16)),
        content: TextField(
          controller: reasonController,
          maxLines: 3,
          decoration: const InputDecoration(
            hintText: 'Alasan penolakan...',
            border: OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, reasonController.text),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.redAccent),
            child: const Text('Tolak', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );

    if (reason == null || reason.trim().isEmpty || !context.mounted) return;

    final result = await api.rejectBooking(uuid, reason);
    await api.fetchBookings();
    if (!context.mounted) return;
    Navigator.pop(context); // Close sheet

    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(result?['success'] == true ? 'Pembayaran ditolak' : 'Gagal menolak'),
          backgroundColor: result?['success'] == true ? Colors.green : Colors.redAccent,
        ),
      );
    }
  }
}
