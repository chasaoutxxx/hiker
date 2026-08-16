import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import '../core/utils/formatters.dart';
import 'ticket_view_screen.dart';
import 'live_tracking_map_screen.dart';

class BookingDetailScreen extends StatefulWidget {
  final Map<String, dynamic> booking;
  const BookingDetailScreen({super.key, required this.booking});

  @override
  State<BookingDetailScreen> createState() => _BookingDetailScreenState();
}

class _BookingDetailScreenState extends State<BookingDetailScreen> {
  Map<String, dynamic>? _bookingData;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchDetail();
  }

  Future<void> _fetchDetail() async {
    final uuid = widget.booking['uuid']?.toString() ?? widget.booking['booking_code']?.toString();
    if (uuid == null) return;
    setState(() => _isLoading = true);
    try {
      final api = Provider.of<ApiService>(context, listen: false);
      final result = await api.fetchBookingDetail(uuid);
      if (mounted) {
        setState(() {
          _bookingData = result;
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _bookingData = widget.booking;
          _isLoading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final booking = _bookingData ?? widget.booking;
    final api = Provider.of<ApiService>(context);

    if (_isLoading && _bookingData == null) {
      return const Scaffold(body: Center(child: CircularProgressIndicator(color: AppColors.forestGreen)));
    }

    return DefaultTabController(
      length: 2,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldLight,
        appBar: AppBar(
          title: Text(booking['booking_code'] ?? 'Detail Booking', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 16, color: AppColors.charcoal)),
          centerTitle: true,
          backgroundColor: Colors.white,
          elevation: 0,
          scrolledUnderElevation: 0,
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(49),
            child: Column(
              children: [
                TabBar(
                  indicatorColor: AppColors.forestGreen,
                  labelColor: AppColors.forestGreen,
                  unselectedLabelColor: AppColors.stoneGray,
                  labelStyle: const TextStyle(fontWeight: FontWeight.w900, fontSize: 12),
                  indicatorSize: TabBarIndicatorSize.tab,
                  tabs: const [Tab(text: 'Informasi'), Tab(text: 'Anggota')],
                ),
                Container(
                  height: 1,
                  color: Colors.grey.shade100,
                ),
              ],
            ),
          ),
        ),
        body: TabBarView(
          children: [
            _buildInfoTab(booking, api),
            _buildMembersTab(booking),
          ],
        ),
        bottomNavigationBar: _buildBottomActions(booking, api),
      ),
    );
  }

  Widget _buildInfoTab(Map<String, dynamic> b, ApiService api) {
    final status = b['status']?.toString() ?? '';
    final canTrack = status == 'confirmed' || status == 'active' || status == 'checked_in' || status == 'lunas';
    final rentals = (b['rentals'] as List<dynamic>?) ?? [];

    return RefreshIndicator(
      onRefresh: _fetchDetail,
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          _statusBanner(b['status']),
          const SizedBox(height: 16),
          if (canTrack && api.liveTrackingEnabled) ...[
            _buildTrackingButton(b, api),
            const SizedBox(height: 16),
          ],
          _sectionLabel('DATA PEMESAN'),
          _buildCustomerCard(b),
          const SizedBox(height: 8),
          _sectionLabel('JADWAL PENDAKIAN'),
          _buildScheduleCard(b),
          const SizedBox(height: 8),
          if (rentals.isNotEmpty) ...[
            _buildRentalsCard(rentals),
          ],
          if (b['notes'] != null && b['notes'].toString().isNotEmpty) ...[
            _buildNotesCard(b['notes'].toString()),
          ],
          const SizedBox(height: 100),
        ],
      ),
    );
  }

  Widget _buildCustomerCard(Map<String, dynamic> b) {
    return Container(
      padding: const EdgeInsets.all(16),
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFF1F5F9)),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                backgroundColor: AppColors.forestGreen.withValues(alpha: 0.1),
                radius: 20,
                child: const Icon(Icons.person_rounded, color: AppColors.forestGreen, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      b['customer_name'] ?? 'N/A',
                      style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.charcoal),
                    ),
                    Text(
                      'Pemesan / Ketua Kelompok',
                      style: TextStyle(fontSize: 10, color: Colors.grey.shade500, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1, color: Color(0xFFF1F5F9)),
          const SizedBox(height: 12),
          _rowIcon(Icons.email_outlined, 'Email', b['customer_email'] ?? '-'),
          _rowIcon(Icons.phone_android_rounded, 'No. WhatsApp', b['customer_phone'] ?? '-'),
          _rowIcon(Icons.calendar_today_rounded, 'Waktu Booking', DateFormatter.formatDateTime(b['created_at'])),
        ],
      ),
    );
  }

  Widget _rowIcon(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Icon(icon, size: 14, color: Colors.grey.shade400),
          const SizedBox(width: 8),
          Text(
            label,
            style: const TextStyle(fontSize: 11, color: AppColors.stoneGray, fontWeight: FontWeight.w600),
          ),
          const Spacer(),
          Text(
            value,
            style: const TextStyle(fontSize: 12, color: AppColors.charcoal, fontWeight: FontWeight.w800),
          ),
        ],
      ),
    );
  }

  Widget _buildScheduleCard(Map<String, dynamic> b) {
    final checkInDateStr = b['check_in_date']?.toString();
    DateTime? dt;
    if (checkInDateStr != null) {
      dt = DateTime.tryParse(checkInDateStr);
    }

    String dayNum = '-';
    String monthYear = 'Tanggal Naik';
    String dayName = '';

    if (dt != null) {
      dayNum = dt.day.toString();
      final months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      final days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
      monthYear = '${months[dt.month - 1]} ${dt.year}';
      dayName = days[dt.weekday % 7];
    }

    return Container(
      padding: const EdgeInsets.all(16),
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFF1F5F9)),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Row(
        children: [
          Container(
            width: 64,
            height: 70,
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.grey.shade100),
            ),
            child: Column(
              children: [
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  decoration: const BoxDecoration(
                    color: AppColors.error,
                    borderRadius: BorderRadius.vertical(top: Radius.circular(11)),
                  ),
                  child: Text(
                    monthYear.split(' ')[0].toUpperCase(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w900, letterSpacing: 0.5),
                  ),
                ),
                Expanded(
                  child: Center(
                    child: Text(
                      dayNum,
                      style: GoogleFonts.hankenGrotesk(fontSize: 22, fontWeight: FontWeight.w900, color: AppColors.charcoal),
                    ),
                  ),
                ),
                if (dayName.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 4),
                    child: Text(
                      dayName,
                      style: TextStyle(fontSize: 9, color: Colors.grey.shade500, fontWeight: FontWeight.w800),
                    ),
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
                  b['package_name'] ?? 'Paket Layanan',
                  style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.charcoal),
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    const Icon(Icons.terrain_rounded, size: 13, color: AppColors.forestLight),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        b['basecamp_name'] ?? '-',
                        style: const TextStyle(fontSize: 12, color: AppColors.stoneGray, fontWeight: FontWeight.w700),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Row(
                  children: [
                    const Icon(Icons.people_alt_rounded, size: 13, color: AppColors.stoneGray),
                    const SizedBox(width: 6),
                    Text(
                      '${b['participants_count'] ?? 0} Orang Pendaki',
                      style: const TextStyle(fontSize: 11, color: AppColors.stoneGray, fontWeight: FontWeight.w700),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRentalsCard(List<dynamic> rentals) {
    return Container(
      padding: const EdgeInsets.all(16),
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFF1F5F9)),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                backgroundColor: AppColors.forestLight.withValues(alpha: 0.1),
                radius: 16,
                child: const Icon(Icons.handyman_rounded, color: AppColors.forestLight, size: 14),
              ),
              const SizedBox(width: 8),
              Text(
                'PERALATAN DISEWA',
                style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w900, color: AppColors.forestLight, letterSpacing: 1.0),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const Divider(height: 1, color: Color(0xFFF1F5F9)),
          const SizedBox(height: 12),
          ...rentals.map((r) {
            final item = r is Map<String, dynamic> ? r : Map<String, dynamic>.from(r as Map);
            final itemName = item['name'] ?? item['rental_item']?['name'] ?? 'Alat';
            final qty = item['quantity'] ?? item['qty'] ?? 1;
            final price = item['price_per_day'] ?? item['price'] ?? 0;
            final duration = item['duration_days'] ?? 1;
            final subtotal = item['subtotal'] ?? (price * qty * duration);
            
            return Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.forestLight,
                      borderRadius: BorderRadius.circular(100),
                    ),
                    child: Text(
                      '${qty}x',
                      style: const TextStyle(fontSize: 11, color: Colors.white, fontWeight: FontWeight.w900),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          itemName.toString(),
                          style: const TextStyle(fontSize: 12, color: AppColors.charcoal, fontWeight: FontWeight.w800),
                        ),
                        Text(
                          '${CurrencyFormatter.format(price)} / hari • $duration hari',
                          style: TextStyle(fontSize: 10, color: Colors.grey.shade500, fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
                  Text(
                    CurrencyFormatter.format(subtotal),
                    style: const TextStyle(fontSize: 12, color: AppColors.charcoal, fontWeight: FontWeight.w900),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }

  Widget _buildNotesCard(String notes) {
    return Container(
      padding: const EdgeInsets.all(16),
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: const Color(0xFFF0F9FF),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE0F2FE)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.sticky_note_2_rounded, color: AppColors.skyBlue, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'CATATAN KHUSUS',
                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.w900, color: AppColors.riverBlue, letterSpacing: 0.5),
                ),
                const SizedBox(height: 4),
                Text(
                  notes,
                  style: const TextStyle(fontSize: 12, color: AppColors.mountainGray, height: 1.5, fontWeight: FontWeight.w600),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _sectionLabel(String text) {
    return Padding(
      padding: const EdgeInsets.only(left: 4, bottom: 8, top: 4),
      child: Text(
        text,
        style: GoogleFonts.hankenGrotesk(
          fontSize: 11,
          fontWeight: FontWeight.w900,
          color: AppColors.forestGreen,
          letterSpacing: 1.0,
        ),
      ),
    );
  }

  Widget _buildMembersTab(Map<String, dynamic> b) {
    final members = (b['members'] as List<dynamic>?) ?? [];
    return ListView.builder(
      padding: const EdgeInsets.all(20),
      itemCount: members.length,
      itemBuilder: (ctx, i) => _memberCard(members[i], i + 1),
    );
  }

  Widget _memberCard(Map<String, dynamic> m, int index) {
    final isLeader = m['is_leader'] == true || m['is_leader'] == 1 || m['is_leader'] == '1';
    final hasHealth = m['health_certificate_path'] != null && m['health_certificate_path'].toString().isNotEmpty;
    final hasKtp = m['ktp_path'] != null && m['ktp_path'].toString().isNotEmpty;
    final hasDocs = hasKtp || hasHealth;

    final genderVal = m['gender']?.toString();
    String genderText = '';
    if (genderVal == 'L' || genderVal == 'male' || genderVal == 'laki-laki') {
      genderText = 'Laki-laki';
    } else if (genderVal == 'P' || genderVal == 'female' || genderVal == 'perempuan') {
      genderText = 'Perempuan';
    }

    final phone = m['phone']?.toString() ?? m['whatsapp']?.toString();
    final address = m['address']?.toString();

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
        border: Border.all(color: const Color(0xFFF1F5F9)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                CircleAvatar(
                  backgroundColor: AppColors.scaffoldLight,
                  radius: 18,
                  child: Text(
                    '$index',
                    style: const TextStyle(fontWeight: FontWeight.w900, color: AppColors.forestGreen, fontSize: 13),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              m['name'] ?? 'Pendaki',
                              style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.charcoal),
                            ),
                          ),
                          const SizedBox(width: 6),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: isLeader ? AppColors.forestGreen : Colors.grey.shade400,
                              borderRadius: BorderRadius.circular(100),
                            ),
                            child: Text(
                              isLeader ? 'KETUA' : 'ANGGOTA',
                              style: const TextStyle(
                                fontSize: 9,
                                color: Colors.white,
                                fontWeight: FontWeight.w900,
                                letterSpacing: 0.5,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      if (genderText.isNotEmpty || phone != null) ...[
                        Row(
                          children: [
                            if (genderText.isNotEmpty) ...[
                              Icon(Icons.wc_rounded, size: 12, color: Colors.grey.shade400),
                              const SizedBox(width: 4),
                              Text(genderText, style: TextStyle(fontSize: 11, color: Colors.grey.shade600, fontWeight: FontWeight.w600)),
                              if (phone != null) ...[
                                const SizedBox(width: 12),
                                Container(width: 3, height: 3, decoration: BoxDecoration(color: Colors.grey.shade400, shape: BoxShape.circle)),
                                const SizedBox(width: 12),
                              ],
                            ],
                            if (phone != null) ...[
                              Icon(Icons.phone_rounded, size: 12, color: Colors.grey.shade400),
                              const SizedBox(width: 4),
                              Text(phone, style: TextStyle(fontSize: 11, color: Colors.grey.shade600, fontWeight: FontWeight.w600)),
                            ],
                          ],
                        ),
                        const SizedBox(height: 4),
                      ],
                      if (address != null && address.isNotEmpty) ...[
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Icon(Icons.location_on_rounded, size: 12, color: Colors.grey.shade400),
                            const SizedBox(width: 4),
                            Expanded(
                              child: Text(
                                address,
                                style: TextStyle(fontSize: 11, color: Colors.grey.shade500, fontWeight: FontWeight.w600, height: 1.3),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
          if (hasDocs) ...[
            const Divider(height: 1, color: Color(0xFFF1F5F9)),
            Padding(
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  if (hasKtp)
                    Expanded(
                      child: _docBtn(
                        Icons.badge_rounded,
                        'Lihat KTP',
                        () => _showDoc(m['ktp_path'], 'KTP ${m['name']}'),
                      ),
                    ),
                  if (hasKtp && hasHealth) const SizedBox(width: 8),
                  if (hasHealth)
                    Expanded(
                      child: _docBtn(
                        Icons.medical_services_rounded,
                        'Surat Sehat',
                        () => _showDoc(m['health_certificate_path'], 'Surat Sehat ${m['name']}'),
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

  Widget _buildBottomActions(Map<String, dynamic> b, ApiService api) {
    final status = b['status']?.toString() ?? '';

    if (status == 'confirmed' || status == 'active' || status == 'lunas') {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.05),
              blurRadius: 10,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: Row(
          children: [
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TicketViewScreen(booking: b))), 
                icon: const Icon(Icons.qr_code_rounded, size: 18), 
                label: const Text('E-Tiket', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
                style: OutlinedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  side: const BorderSide(color: AppColors.forestGreen, width: 1.8),
                  foregroundColor: AppColors.forestGreen,
                  shape: const StadiumBorder(),
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: ElevatedButton.icon(
                onPressed: () => _groupCheckIn(b['uuid']), 
                icon: const Icon(Icons.check_circle_rounded, size: 18), 
                label: const Text('Check-In', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 13)), 
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.forestGreen, 
                  foregroundColor: Colors.white, 
                  padding: const EdgeInsets.symmetric(vertical: 14), 
                  shape: const StadiumBorder(),
                  elevation: 0
                ),
              ),
            ),
          ],
        ),
      );
    }
    if (status == 'checked_in' || status == 'completed') {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.05),
              blurRadius: 10,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: SizedBox(
          width: double.infinity,
          child: TextButton.icon(
            onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TicketViewScreen(booking: b))), 
            icon: const Icon(Icons.qr_code_rounded, size: 16), 
            label: const Text('LIHAT E-TIKET', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 12)),
            style: TextButton.styleFrom(
              foregroundColor: AppColors.forestGreen,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: const StadiumBorder(),
            ),
          ),
        ),
      );
    }
    return const SizedBox.shrink();
  }

  Widget _docBtn(IconData icon, String label, VoidCallback onTap) => OutlinedButton.icon(
    onPressed: onTap, 
    icon: Icon(icon, size: 14), 
    label: Text(label, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w900)), 
    style: OutlinedButton.styleFrom(
      foregroundColor: AppColors.forestGreen, 
      side: const BorderSide(color: Color(0xFFE2E8F0), width: 1.2), 
      shape: const StadiumBorder()
    )
  );

  void _showDoc(String? url, String title) {
    if (url == null) return;
    
    final isPrivate = !url.startsWith('http') && (url.contains('ktp/') || url.contains('health_certs/') || url.contains('payment-proofs/') || url.contains('proofs/'));
    
    final absolute = url.startsWith('http') 
        ? url 
        : (isPrivate ? '${ApiService.serverBaseUrl}/api/v1/private-file/$url' : '${ApiService.serverBaseUrl}/storage/$url');
        
    final api = Provider.of<ApiService>(context, listen: false);

    showDialog(
      context: context, 
      builder: (ctx) => Dialog(
        backgroundColor: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)), 
        clipBehavior: Clip.antiAlias,
        child: Column(
          mainAxisSize: MainAxisSize.min, 
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border(bottom: BorderSide(color: Colors.grey.shade100)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      title,
                      style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.charcoal),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, size: 20, color: AppColors.stoneGray),
                    onPressed: () => Navigator.pop(ctx),
                  ),
                ],
              ),
            ),
            Container(
              constraints: BoxConstraints(
                maxHeight: MediaQuery.of(context).size.height * 0.6,
              ),
              color: const Color(0xFFF8FAFC),
              child: CachedNetworkImage(
                imageUrl: absolute,
                httpHeaders: isPrivate && api.token != null ? {'Authorization': 'Bearer ${api.token}'} : null,
                fit: BoxFit.contain,
                errorWidget: (_, __, ___) => const Padding(
                  padding: EdgeInsets.all(40), 
                  child: Text('Gagal memuat gambar', style: TextStyle(fontWeight: FontWeight.bold, color: AppColors.error))
                ),
                placeholder: (_, __) => const Padding(
                  padding: EdgeInsets.all(40),
                  child: CircularProgressIndicator(color: AppColors.forestGreen),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _groupCheckIn(String? uuid) async {
    if (uuid == null) return;
    final api = Provider.of<ApiService>(context, listen: false);

    BuildContext? dialogContext;
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) {
        dialogContext = ctx;
        return const Center(child: CircularProgressIndicator(color: AppColors.forestGreen));
      },
    );

    Map<String, dynamic>? res;
    String? errorMsg;
    try {
      res = await api.groupCheckIn(uuid).timeout(const Duration(seconds: 20));
    } catch (e) {
      errorMsg = e.toString().replaceAll('Exception: ', '');
    }

    if (dialogContext != null && dialogContext!.mounted) {
      Navigator.pop(dialogContext!);
    }
    if (!mounted) return;

    final success = res?['success'] == true;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res?['message'] ?? (errorMsg ?? (success ? 'Check-in rombongan berhasil.' : 'Check-in gagal.'))),
        backgroundColor: success ? AppColors.success : AppColors.error,
      ),
    );

    _fetchDetail();
  }

  Widget _statusBanner(String? status) {
    Color c = Colors.orange;
    String l = 'MENUNGGU VERIFIKASI';
    String desc = 'Bukti pembayaran sedang diverifikasi oleh admin.';
    IconData icon = Icons.info_rounded;

    if (status == 'confirmed' || status == 'active' || status == 'lunas') {
      c = AppColors.success;
      l = 'TIKET AKTIF';
      desc = 'Pendaftaran telah dikonfirmasi dan tiket siap digunakan.';
      icon = Icons.check_circle_rounded;
    } else if (status == 'checked_in') {
      c = AppColors.forestGreen;
      l = 'SUDAH CHECK-IN';
      desc = 'Kelompok pendaki ini telah melakukan check-in di gerbang jalur.';
      icon = Icons.verified_user_rounded;
    } else if (status == 'completed') {
      c = AppColors.forestGreen;
      l = 'PENDAKIAN SELESAI';
      desc = 'Pendakian telah selesai dengan aman dan tertib.';
      icon = Icons.flag_rounded;
    } else if (status == 'pending') {
      c = Colors.grey.shade500;
      l = 'BELUM BAYAR';
      desc = 'Transaksi menunggu pembayaran dari pihak pendaki.';
      icon = Icons.hourglass_empty_rounded;
    } else if (status == 'ditolak' || status == 'cancelled') {
      c = AppColors.error;
      l = 'DIBATALKAN';
      desc = 'Pemesanan ini telah dibatalkan atau ditolak.';
      icon = Icons.cancel_rounded;
    }

    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: c.withValues(alpha: 0.15)),
        boxShadow: [
          BoxShadow(
            color: c.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Stack(
        children: [
          Positioned(
            right: -15,
            bottom: -15,
            child: Icon(
              icon,
              size: 80,
              color: c.withValues(alpha: 0.04),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                CircleAvatar(
                  backgroundColor: c.withValues(alpha: 0.1),
                  radius: 20,
                  child: Icon(icon, color: c, size: 20),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w900,
                          color: c == AppColors.forestGreen ? AppColors.forestGreen : c,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        desc,
                        style: TextStyle(
                          fontSize: 11,
                          color: Colors.grey.shade500,
                          fontWeight: FontWeight.w600,
                          height: 1.3,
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

  Widget _buildTrackingButton(Map<String, dynamic> b, ApiService api) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () async {
            final uuid = b['uuid'] ?? b['booking_code'];
            if (uuid == null) return;

            showDialog(
              context: context,
              barrierDismissible: false,
              builder: (ctx) => const Center(child: CircularProgressIndicator(color: Colors.white)),
            );

            final trackData = await api.fetchTracking(uuid);
            if (!mounted) return;
            Navigator.pop(context); // Close loading

            if (trackData == null ||
                (trackData['points'] as List?)?.isEmpty != false) {
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(
                  content: Text('Pendaki belum mengaktifkan GPS atau tidak ada sinyal.'),
                  backgroundColor: AppColors.error,
                ),
              );
              return;
            }

            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (_) => LiveTrackingMapScreen(
                  bookingUuid: uuid,
                  bookingCode: b['booking_code'] ?? '-',
                  hikerName: b['customer_name'] ?? 'Pendaki',
                  initialPoints: trackData['points'] ?? [],
                ),
              ),
            );
          },
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
            child: Row(
              children: [
                const Icon(Icons.my_location_rounded, color: Colors.white, size: 24),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: const [
                      Text(
                        'MONITOR LIVE TRACKING',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w900,
                          fontSize: 14,
                          letterSpacing: 0.5,
                        ),
                      ),
                      Text(
                        'Pantau posisi koordinat pendaki secara real-time',
                        style: TextStyle(color: Colors.white70, fontSize: 11),
                      ),
                    ],
                  ),
                ),
                const Icon(Icons.arrow_forward_ios_rounded, color: Colors.white54, size: 14),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
