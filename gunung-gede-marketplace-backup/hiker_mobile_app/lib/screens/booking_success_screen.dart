import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../services/api_service.dart';
import 'booking_detail_screen.dart';
import 'payment_screen.dart';

class BookingSuccessScreen extends StatelessWidget {
  final String bookingUuid;
  final String bookingCode;
  final String trailName;
  final String basecampName;
  final String checkInDate;
  final int groupSize;
  final String paymentStatus;
  final String createdAtText;
  final String? paymentUuid;
  final double? amount;
  final bool initialUseCashback;
  final bool isPaymentSuccess;

  const BookingSuccessScreen({
    super.key,
    required this.bookingUuid,
    required this.bookingCode,
    required this.trailName,
    this.basecampName = '',
    required this.checkInDate,
    required this.groupSize,
    required this.paymentStatus,
    required this.createdAtText,
    this.paymentUuid,
    this.amount,
    this.initialUseCashback = false,
    this.isPaymentSuccess = false,
  });

  @override
  Widget build(BuildContext context) {
    const cardBg1 = Color(0xFF0C3024);
    const cardBorder1 = Color(0xFF164A38);
    const cardBg2 = Color(0xFF07241B);
    const cardBorder2 = Color(0xFF103A2B);

    return Scaffold(
      backgroundColor: const Color(0xFF012D1D),
      body: Stack(
        children: [
          Positioned.fill(
            child: Image.asset(
              'assets/backgrounds/gede_bg.png',
              fit: BoxFit.cover,
            ),
          ),
          Positioned.fill(
            child: Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [
                    Colors.black.withValues(alpha: 0.35),
                    Colors.black.withValues(alpha: 0.85),
                  ],
                ),
              ),
            ),
          ),

          // Main Content
          SafeArea(
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
              child: Column(
                children: [
                  const SizedBox(height: 20),

                  // Header Celebration Text
                  Text(
                    isPaymentSuccess ? 'Pembayaran berhasil' : 'Pendakian berhasil',
                    textAlign: TextAlign.center,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 26,
                      fontWeight: FontWeight.w900,
                      color: Colors.white,
                      height: 1.1,
                    ),
                  ),
                  Text(
                    isPaymentSuccess ? 'dikonfirmasi!' : 'dipesan!',
                    textAlign: TextAlign.center,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 34,
                      fontWeight: FontWeight.w900,
                      color: const Color(0xFF34D399),
                      height: 1.1,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    'Sampai bertemu di\nGunung Gede!',
                    textAlign: TextAlign.center,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: Colors.white.withValues(alpha: 0.9),
                      height: 1.4,
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Success Checkmark Badge
                  Container(
                    width: 68,
                    height: 68,
                    decoration: BoxDecoration(
                      color: GedeTrekColors.success,
                      shape: BoxShape.circle,
                      boxShadow: [
                        BoxShadow(
                          color: GedeTrekColors.success.withValues(alpha: 0.45),
                          blurRadius: 24,
                          spreadRadius: 4,
                        ),
                      ],
                      border: Border.all(
                        color: Colors.white.withValues(alpha: 0.8),
                        width: 3,
                      ),
                    ),
                    child: const Icon(
                      Icons.check_rounded,
                      color: Colors.white,
                      size: 40,
                    ),
                  ),

                  const SizedBox(height: 50),

                  // Card 1: 3 Circular Info Pills (Tanggal, Jumlah Pendaki, Jalur)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 18),
                    decoration: BoxDecoration(
                      color: cardBg1,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: cardBorder1, width: 1.2),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.3),
                          blurRadius: 16,
                          offset: const Offset(0, 8),
                        ),
                      ],
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceAround,
                      children: [
                        _buildInfoPill(
                          icon: Icons.calendar_today_rounded,
                          label: 'Tanggal Pendakian',
                          value: checkInDate,
                        ),
                        Container(width: 1, height: 44, color: cardBorder1),
                        _buildInfoPill(
                          icon: Icons.group_rounded,
                          label: 'Jumlah Pendaki',
                          value: '$groupSize Orang',
                        ),
                        Container(width: 1, height: 44, color: cardBorder1),
                        _buildInfoPill(
                          icon: Icons.pin_drop_rounded,
                          label: 'Pintu Masuk',
                          value: basecampName.isNotEmpty ? basecampName : trailName,
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 16),

                  // Card 2: Detail Booking + QR Card
                  Container(
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      color: cardBg2,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: cardBorder2, width: 1.2),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.25),
                          blurRadius: 16,
                          offset: const Offset(0, 6),
                        ),
                      ],
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        // Left Column: Detail Info
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Detail Booking',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w800,
                                  color: const Color(0xFF34D399),
                                ),
                              ),
                              const SizedBox(height: 12),
                              _buildDetailRow('Kode Booking', bookingCode, isBold: true),
                              const SizedBox(height: 8),
                              _buildDetailRow(
                                'Status Pembayaran',
                                paymentStatus,
                                valueColor: paymentStatus.toLowerCase() == 'lunas'
                                    ? const Color(0xFF34D399)
                                    : const Color(0xFFFBBF24),
                                isBold: true,
                              ),
                              const SizedBox(height: 8),
                              _buildDetailRow('Pesanan Dibuat', createdAtText),
                            ],
                          ),
                        ),
                        const SizedBox(width: 16),

                        // Right Column: E-Tiket Status Info Card (Belum Terbit)
                        Container(
                          width: 115,
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 14),
                          decoration: BoxDecoration(
                            color: const Color(0xFF0F382B),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: const Color(0xFF1D5C47)),
                          ),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFFBBF24).withValues(alpha: 0.15),
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(
                                  Icons.confirmation_number_outlined,
                                  color: Color(0xFFFBBF24),
                                  size: 24,
                                ),
                              ),
                              const SizedBox(height: 8),
                              Text(
                                'E-Tiket\nBelum Terbit',
                                textAlign: TextAlign.center,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w800,
                                  color: const Color(0xFFFBBF24),
                                  height: 1.2,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'Terbit setelah\npembayaran lunas',
                                textAlign: TextAlign.center,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                  color: Colors.white.withValues(alpha: 0.75),
                                  height: 1.25,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 28),

                  // Primary Action Button
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: () async {
                        if (isPaymentSuccess) {
                          Navigator.pushReplacement(
                            context,
                            MaterialPageRoute(
                              builder: (_) => BookingDetailScreen(uuid: bookingUuid),
                            ),
                          );
                          return;
                        }

                        if (paymentUuid != null && amount != null) {
                          Navigator.pushReplacement(
                            context,
                            MaterialPageRoute(
                              builder: (_) => PaymentScreen(
                                paymentUuid: paymentUuid!,
                                bookingUuid: bookingUuid,
                                amount: amount!,
                              ),
                            ),
                          );
                        } else {
                          final api = Provider.of<ApiService>(context, listen: false);
                          final bData = await api.fetchBookingDetail(bookingUuid);
                          final payments = bData?['payments'] as List?;
                          String? pUuid;
                          double pAmount = 0;
                          if (payments != null && payments.isNotEmpty) {
                            final first = payments.first as Map<String, dynamic>;
                            pUuid = first['uuid']?.toString();
                            pAmount = SafeParser.parseDouble(first['amount'] ?? bData?['total_amount']);
                          }
                          if (context.mounted) {
                            if (pUuid != null && pUuid.isNotEmpty) {
                              Navigator.pushReplacement(
                                context,
                                MaterialPageRoute(
                                  builder: (_) => PaymentScreen(
                                    paymentUuid: pUuid!,
                                    bookingUuid: bookingUuid,
                                    amount: pAmount,
                                  ),
                                ),
                              );
                            } else {
                              Navigator.pushReplacement(
                                context,
                                MaterialPageRoute(
                                  builder: (_) => BookingDetailScreen(uuid: bookingUuid),
                                ),
                              );
                            }
                          }
                        }
                      },
                      style: ElevatedButton.styleFrom(
                        backgroundColor: GedeTrekColors.success,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        elevation: 4,
                        shadowColor: GedeTrekColors.success.withValues(alpha: 0.5),
                        shape: const StadiumBorder(),
                      ),
                      child: Text(
                        paymentUuid != null ? 'Selesaikan Pembayaran' : 'Lihat Detail Booking',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ),

                  const SizedBox(height: 10),

                  // Secondary Action Button
                  SizedBox(
                    width: double.infinity,
                    child: TextButton(
                      onPressed: () {
                        Navigator.of(context).popUntil((route) => route.isFirst);
                      },
                      style: TextButton.styleFrom(
                        foregroundColor: Colors.white.withValues(alpha: 0.8),
                        padding: const EdgeInsets.symmetric(vertical: 14),
                      ),
                      child: Text(
                        'Kembali ke Beranda',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoPill({
    required IconData icon,
    required String label,
    required String value,
  }) {
    return Expanded(
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: GedeTrekColors.success.withValues(alpha: 0.18),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, color: GedeTrekColors.success, size: 18),
          ),
          const SizedBox(height: 8),
          Text(
            label,
            textAlign: TextAlign.center,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: Colors.white.withValues(alpha: 0.7),
            ),
          ),
          const SizedBox(height: 3),
          Text(
            value,
            textAlign: TextAlign.center,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12.5,
              fontWeight: FontWeight.w800,
              color: Colors.white,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDetailRow(
    String label,
    String value, {
    Color valueColor = Colors.white,
    bool isBold = false,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.w600,
            color: Colors.white.withValues(alpha: 0.6),
          ),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12.5,
            fontWeight: isBold ? FontWeight.w800 : FontWeight.w600,
            color: valueColor,
          ),
        ),
      ],
    );
  }
}
