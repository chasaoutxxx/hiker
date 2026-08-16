import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../services/api_service.dart';

class InvoiceScreen extends StatefulWidget {
  final String bookingUuid;

  const InvoiceScreen({super.key, required this.bookingUuid});

  @override
  State<InvoiceScreen> createState() => _InvoiceScreenState();
}

class _InvoiceScreenState extends State<InvoiceScreen> {
  Map<String, dynamic>? _invoiceData;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadInvoice();
  }

  Future<void> _loadInvoice() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchInvoice(widget.bookingUuid);
    if (mounted) {
      setState(() {
        _invoiceData = data;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Invoice',
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _invoiceData == null
              ? AppEmptyStateWidget(
                  icon: GedeTrekIconGlyph.receipt,
                  title: 'Invoice Tidak Tersedia',
                  message: 'Invoice untuk booking ini belum dibuat atau tidak ditemukan.',
                  action: TextButton(
                    onPressed: _loadInvoice,
                    child: const Text('Muat ulang'),
                  ),
                )
              : _buildContent(),
    );
  }

  Widget _buildContent() {
    final booking = _invoiceData!['booking'] as Map<String, dynamic>?;
    final payment = _invoiceData!['payment'] as Map<String, dynamic>?;
    final invoiceNumber = _invoiceData!['invoice_number'] ?? '-';
    final generatedAt = _invoiceData!['generated_at'] ?? '';

    if (booking == null) return AppEmptyStateWidget(
      icon: GedeTrekIconGlyph.booking,
      title: 'Data Booking Tidak Ditemukan',
      message: 'Data booking untuk invoice ini tidak tersedia.',
    );

    final basecamp = booking['basecamp'] as Map<String, dynamic>?;
    final package = booking['package'] as Map<String, dynamic>?;
    final members = booking['members'] as List<dynamic>?;

    final String Function(dynamic) formatMoney = CurrencyFormatter.format;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          _buildInvoiceHeader(invoiceNumber, generatedAt),
          const SizedBox(height: 16),
          _buildBookingInfoCard(booking, basecamp, package, members),
          const SizedBox(height: 16),
          _buildItemizedTable(booking, basecamp, package, members, formatMoney),
          const SizedBox(height: 16),
          _buildPaymentDetailsCard(booking, payment, formatMoney),
          const SizedBox(height: 16),
          _buildPricingBreakdown(booking, formatMoney, payment),
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  Widget _buildInvoiceHeader(String invoiceNumber, String generatedAt) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.5)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              const Icon(Icons.receipt_long, size: 20, color: GedeTrekColors.primary),
              const SizedBox(width: 8),
              Text(
                'INVOICE',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.onSurface,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            invoiceNumber,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 22,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
            ),
          ),
          if (generatedAt.isNotEmpty) ...[
            const SizedBox(height: 4),
            Builder(builder: (context) {
              String formattedDate = generatedAt;
              try {
                formattedDate = DateFormat('dd MMM yyyy HH:mm').format(DateTime.parse(generatedAt));
              } catch (_) {}
              return Text(
                'Dicetak: $formattedDate',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  color: GedeTrekColors.onSurfaceVariant,
                ),
              );
            }),
          ],
        ],
      ),
    );
  }

  Widget _buildBookingInfoCard(
    Map<String, dynamic> booking,
    Map<String, dynamic>? basecamp,
    Map<String, dynamic>? package,
    List<dynamic>? members,
  ) {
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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryFixed,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(
                  Icons.assignment_rounded,
                  color: GedeTrekColors.primary,
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                'Informasi Booking',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          _invoiceRow('Kode Booking', booking['booking_code'] ?? '-'),
          _invoiceRow('Basecamp', basecamp?['name'] ?? '-'),
          _invoiceRow('Paket', package?['name'] ?? '-'),
          _invoiceRow('Jumlah Peserta', '${members?.length ?? 1} orang'),
          _invoiceRow('Tanggal Check-in', DateFormatter.formatDate(booking['check_in_date'])),
        ],
      ),
    );
  }

  Widget _buildItemizedTable(
    Map<String, dynamic> booking,
    Map<String, dynamic>? basecamp,
    Map<String, dynamic>? package,
    List<dynamic>? members,
    String Function(dynamic) formatMoney,
  ) {
    final memberCount = members?.length ?? 1;
    final unitPrice = booking['unit_cost'] ?? package?['final_price'] ?? 0;
    final totalTiket = double.tryParse(unitPrice.toString()) != null 
        ? (double.parse(unitPrice.toString()) * memberCount) 
        : 0;
    final rentals = booking['rentals'] as List<dynamic>? ?? [];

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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryFixed,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(
                  Icons.list_alt_rounded,
                  color: GedeTrekColors.primary,
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                'Rincian Layanan',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Container(
            decoration: BoxDecoration(
              border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Column(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    color: GedeTrekColors.primary,
                    borderRadius: const BorderRadius.only(topLeft: Radius.circular(8), topRight: Radius.circular(8)),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        flex: 3,
                        child: Text('Deskripsi', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.white)),
                      ),
                      Expanded(
                        flex: 1,
                        child: Text('Qty', textAlign: TextAlign.center, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.white)),
                      ),
                      Expanded(
                        flex: 2,
                        child: Text('Harga', textAlign: TextAlign.right, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.white)),
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        flex: 3,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              package?['name'] ?? 'Tiket Pendakian',
                              style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.bold, color: GedeTrekColors.textPrimary),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              'Basecamp: ${basecamp?['name'] ?? '-'}',
                              style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.outline),
                            ),
                          ],
                        ),
                      ),
                      Expanded(
                        flex: 1,
                        child: Text('$memberCount', textAlign: TextAlign.center, style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.bold, color: GedeTrekColors.textPrimary)),
                      ),
                      Expanded(
                        flex: 2,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text(
                              formatMoney(unitPrice),
                              style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.outline),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              formatMoney(totalTiket),
                              style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.bold, color: GedeTrekColors.primary),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                if (rentals.isNotEmpty)
                  ...rentals.map((r) {
                    final rentalItem = r['rental_item'] as Map<String, dynamic>?;
                    final name = rentalItem?['name'] ?? 'Alat Sewa';
                    final price = double.tryParse(r['price_per_unit']?.toString() ?? '0') ?? 0;
                    final qty = int.tryParse(r['quantity']?.toString() ?? '1') ?? 1;
                    final subtotal = double.tryParse(r['subtotal']?.toString() ?? '0') ?? (price * qty);

                    return Padding(
                      padding: const EdgeInsets.only(left: 12, right: 12, bottom: 12),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            flex: 3,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  name,
                                  style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.bold, color: GedeTrekColors.textPrimary),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  'Sewa Alat',
                                  style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.outline),
                                ),
                              ],
                            ),
                          ),
                          Expanded(
                            flex: 1,
                            child: Text('$qty', textAlign: TextAlign.center, style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.bold, color: GedeTrekColors.textPrimary)),
                          ),
                          Expanded(
                            flex: 2,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Text(
                                  formatMoney(price),
                                  style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.outline),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  formatMoney(subtotal),
                                  style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.bold, color: GedeTrekColors.primary),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPaymentDetailsCard(
    Map<String, dynamic> booking,
    Map<String, dynamic>? payment,
    String Function(dynamic) formatMoney,
  ) {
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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryFixed,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(
                  Icons.account_balance_wallet_rounded,
                  color: GedeTrekColors.primary,
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                'Detail Pembayaran',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          _invoiceRow('Subtotal', formatMoney(booking['subtotal'])),
          if ((double.tryParse(booking['admin_fee']?.toString() ?? '0') ?? 0) > 0)
            _invoiceRow('Biaya Admin / Layanan', formatMoney(booking['admin_fee'])),
          if ((double.tryParse(payment?['admin_fee']?.toString() ?? '0') ?? 0) > 0)
            _invoiceRow('Biaya Layanan Payment', formatMoney(payment!['admin_fee'])),
          if ((double.tryParse(booking['ppn_amount']?.toString() ?? '0') ?? 0) > 0)
            _invoiceRow('PPN (11%)', formatMoney(booking['ppn_amount'])),
          if ((double.tryParse(booking['discount']?.toString() ?? '0') ?? 0) > 0 || (double.tryParse(booking['total_discount']?.toString() ?? '0') ?? 0) > 0)
            _invoiceRow('Kupon Promo', '-${formatMoney(booking['discount'] ?? booking['total_discount'])}'),
          if ((double.tryParse(booking['cashback_used']?.toString() ?? '0') ?? 0) > 0)
            _invoiceRow('Cashback Digunakan', '-${formatMoney(booking['cashback_used'])}'),
          const Divider(height: 20),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: GedeTrekColors.primary.withValues(alpha: 0.06),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'TOTAL',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.primary,
                  ),
                ),
                Text(
                  formatMoney(booking['total_amount']),
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.primary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPricingBreakdown(
    Map<String, dynamic> booking,
    String Function(dynamic) formatMoney,
    Map<String, dynamic>? payment,
  ) {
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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryFixed,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(
                  Icons.payments_rounded,
                  color: GedeTrekColors.primary,
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                'Status Pembayaran',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          if (payment != null) ...[
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: (payment['status'] == 'confirmed' || payment['status'] == 'success' || payment['status'] == 'paid')
                    ? const Color(0xFFDCFCE7)
                    : (payment['status'] == 'expired' || payment['status'] == 'failed' || payment['status'] == 'cancelled' || payment['status'] == 'rejected')
                        ? const Color(0xFFFEE2E2)
                        : const Color(0xFFFEF3C7),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: (payment['status'] == 'confirmed' || payment['status'] == 'success' || payment['status'] == 'paid')
                      ? const Color(0xFFA7F3D0)
                      : (payment['status'] == 'expired' || payment['status'] == 'failed' || payment['status'] == 'cancelled' || payment['status'] == 'rejected')
                          ? const Color(0xFFFECACA)
                          : const Color(0xFFFDE68A),
                ),
              ),
              child: Row(
                children: [
                  Icon(
                    (payment['status'] == 'confirmed' || payment['status'] == 'success' || payment['status'] == 'paid')
                        ? Icons.check_circle
                        : (payment['status'] == 'expired' || payment['status'] == 'failed' || payment['status'] == 'cancelled' || payment['status'] == 'rejected')
                            ? Icons.cancel
                            : Icons.pending_actions_rounded,
                    color: (payment['status'] == 'confirmed' || payment['status'] == 'success' || payment['status'] == 'paid')
                        ? const Color(0xFF047857)
                        : (payment['status'] == 'expired' || payment['status'] == 'failed' || payment['status'] == 'cancelled' || payment['status'] == 'rejected')
                            ? const Color(0xFFB91C1C)
                            : const Color(0xFFB45309),
                    size: 20,
                  ),
                  const SizedBox(width: 8),
                  Text(
                    'Status Pembayaran: ${(payment['status'] == 'confirmed' || payment['status'] == 'success' || payment['status'] == 'paid') ? 'LUNAS' : (payment['status'] == 'expired' || payment['status'] == 'failed' || payment['status'] == 'cancelled' || payment['status'] == 'rejected') ? 'GAGAL / BATAL' : 'BELUM LUNAS'}',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      color: (payment['status'] == 'confirmed' || payment['status'] == 'success' || payment['status'] == 'paid')
                          ? const Color(0xFF047857)
                          : (payment['status'] == 'expired' || payment['status'] == 'failed' || payment['status'] == 'cancelled' || payment['status'] == 'rejected')
                              ? const Color(0xFFB91C1C)
                              : const Color(0xFFB45309),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _invoiceRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.outline,
              ),
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: GedeTrekColors.textPrimary,
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }
}
