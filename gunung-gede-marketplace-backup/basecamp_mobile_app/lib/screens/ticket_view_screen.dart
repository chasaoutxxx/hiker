import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:google_fonts/google_fonts.dart';
import '../core/theme/app_colors.dart';
import '../core/theme/app_styles.dart';
import '../core/utils/formatters.dart';

class TicketViewScreen extends StatelessWidget {
  final Map<String, dynamic> booking;
  const TicketViewScreen({super.key, required this.booking});

  @override
  Widget build(BuildContext context) {
    final tickets = (booking['tickets'] as List<dynamic>?) ?? [];
    final members = (booking['members'] as List<dynamic>?) ?? [];
    final groupTicket = tickets.isNotEmpty ? Map<String, dynamic>.from(tickets.first as Map) : null;

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text('E-Tiket Rombongan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 16)),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
      ),
      body: groupTicket == null && members.isEmpty
          ? const Center(child: Text('Belum ada tiket yang terbit'))
          : ListView(
              padding: const EdgeInsets.all(20),
              children: [
                _buildGroupTicketCard(booking, groupTicket),
                if (members.isNotEmpty) ...[
                  const SizedBox(height: 24),
                  _sectionLabel('ANGGOTA ROMBONGAN'),
                  ...members.asMap().entries.map((e) => _buildMemberRow(e.value, e.key + 1)),
                ],
              ],
            ),
    );
  }

  Widget _buildGroupTicketCard(Map<String, dynamic> b, Map<String, dynamic>? groupTicket) {
    final uuid = (b['uuid'] ?? b['booking_code'] ?? 'UNKNOWN').toString();
    final code = groupTicket?['ticket_code'] ?? b['booking_code'] ?? '-';
    final status = groupTicket?['status'] ?? b['status'] ?? 'active';
    final isCheckedIn = status == 'checked_in' || status == 'completed' || b['status'] == 'completed';

    Color statusColor = AppColors.success;
    String statusLabel = 'AKTIF';
    if (isCheckedIn) {
      statusColor = AppColors.forestGreen;
      statusLabel = 'SUDAH CHECK-IN';
    } else if (status == 'void' || status == 'cancelled') {
      statusColor = AppColors.error;
      statusLabel = 'VOID / BATAL';
    }

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Column(
        children: [
          // Header: etiket banner image
          ClipRRect(
            borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
            child: AspectRatio(
              aspectRatio: 1200 / 354,
              child: Image.asset(
                'assets/images/etiket_cover.jpg',
                fit: BoxFit.cover,
                gaplessPlayback: true,
                errorBuilder: (context, error, stackTrace) => Container(
                  color: AppColors.forestGreen,
                  alignment: Alignment.center,
                  child: const Text(
                    'E-TIKET ROMBONGAN',
                    style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 14, letterSpacing: 1.0),
                  ),
                ),
              ),
            ),
          ),
          // Booking code strip
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            color: AppColors.forestGreen,
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    b['booking_code'] ?? '-',
                    style: GoogleFonts.hankenGrotesk(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 12, letterSpacing: 0.5),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    statusLabel,
                    style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 10),
                  ),
                ),
              ],
            ),
          ),

          // QR Code (encode booking uuid -> triggers group check-in on scan)
          Padding(
            padding: const EdgeInsets.all(24),
            child: Center(
              child: QrImageView(
                data: uuid,
                version: QrVersions.auto,
                size: 200.0,
                backgroundColor: Colors.white,
              ),
            ),
          ),

          // Ticket Details
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
            child: Column(
              children: [
                Text(
                  code,
                  style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 20, letterSpacing: 2.0, color: AppColors.charcoal),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 8),
                Text(
                  'Scan QR ini untuk check-in seluruh rombongan di gerbang masuk.',
                  style: TextStyle(fontSize: 12, color: AppColors.stoneGray, fontWeight: FontWeight.w500),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 16),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Column(
                    children: [
                      _infoRow('Tanggal Naik', DateFormatter.formatDate(b['check_in_date'])),
                      _infoRow('Jalur / Basecamp', b['basecamp_name'] ?? '-'),
                      _infoRow('Paket', b['package_name'] ?? '-'),
                      _infoRow('Jumlah Pendaki', '${b['participants_count'] ?? ((b['members'] as List?)?.length ?? 0)} Orang'),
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

  Widget _infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 100,
            child: Text(label, style: const TextStyle(fontSize: 11, color: AppColors.stoneGray, fontWeight: FontWeight.w600)),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontSize: 12, color: AppColors.charcoal, fontWeight: FontWeight.w800),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMemberRow(dynamic m, int index) {
    final member = Map<String, dynamic>.from(m as Map);
    final isLeader = member['is_leader'] == true;

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Row(
        children: [
          CircleAvatar(backgroundColor: AppColors.scaffoldLight, radius: 16, child: Text('$index', style: const TextStyle(fontWeight: FontWeight.w900, color: AppColors.forestGreen, fontSize: 12))),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(member['name'] ?? 'Pendaki', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 13, color: AppColors.charcoal), maxLines: 1, overflow: TextOverflow.ellipsis),
                if (isLeader)
                  Text('Ketua Rombongan', style: const TextStyle(fontSize: 10, color: AppColors.forestGreen, fontWeight: FontWeight.bold)),
              ],
            ),
          ),
          if (isLeader)
            const Icon(Icons.star_rounded, color: Color(0xFFF59E0B), size: 18),
        ],
      ),
    );
  }

  Widget _sectionLabel(String t) => Padding(padding: const EdgeInsets.only(left: 4, bottom: 8), child: Text(t, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w900, color: AppColors.forestGreen, letterSpacing: 1.0)));
}
