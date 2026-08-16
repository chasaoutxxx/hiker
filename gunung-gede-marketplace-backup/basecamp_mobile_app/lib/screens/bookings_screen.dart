import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import '../core/widgets/empty_state_widget.dart';
import 'booking_detail_screen.dart';
import '../core/widgets/notification_icon_widget.dart';
import 'live_tracking_map_screen.dart';
import '../core/utils/formatters.dart';
import 'bookings/widgets/payment_detail_sheet.dart';

class BookingsScreen extends StatefulWidget {
  final int initialTab;
  const BookingsScreen({super.key, this.initialTab = 0});

  @override
  State<BookingsScreen> createState() => _BookingsScreenState();
}

class _BookingsScreenState extends State<BookingsScreen> with SingleTickerProviderStateMixin {
  final _searchController = TextEditingController();
  String _searchQuery = '';
  late int _selectedTab;
  DateTime? _selectedDateFilter;

  @override
  void initState() {
    super.initState();
    _selectedTab = widget.initialTab;
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _pickDateFilter() async {
    HapticFeedback.lightImpact();
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDateFilter ?? DateTime.now(),
      firstDate: DateTime(2023),
      lastDate: DateTime(2030),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.light(
              primary: AppColors.forestGreen,
              onPrimary: Colors.white,
              onSurface: AppColors.charcoal,
            ),
          ),
          child: child!,
        );
      },
    );
    if (picked != null) {
      if (!mounted) return;
      setState(() => _selectedDateFilter = picked);
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);


    final allBookings = api.bookings.where((b) {
      final code = (b['booking_code'] ?? '').toString().toLowerCase();
      final name = (b['customer_name'] ?? '').toString().toLowerCase();
      final matchesSearch = code.contains(_searchQuery) || name.contains(_searchQuery);
      if (!matchesSearch) return false;
      if (_selectedDateFilter != null) {
        final rawDate = b['check_in_date'];
        if (rawDate == null) return false;
        try {
          final bDate = DateTime.parse(rawDate.toString());
          return bDate.year == _selectedDateFilter!.year &&
                 bDate.month == _selectedDateFilter!.month &&
                 bDate.day == _selectedDateFilter!.day;
        } catch (_) { return false; }
      }
      return true;
    }).toList();

    final unpaid = allBookings.where((b) => b['status'] == 'pending' || b['status'] == 'menunggu_pembayaran').toList();
    final pending = allBookings.where((b) => b['status'] == 'menunggu_konfirmasi').toList();
    final active = allBookings.where((b) => b['status'] == 'confirmed' || b['status'] == 'active').toList();
    final completed = allBookings.where((b) => b['status'] == 'completed').toList();
    final cancelled = allBookings.where((b) => b['status'] == 'cancelled' || b['status'] == 'ditolak').toList();

    final List<dynamic> displayed;
    switch (_selectedTab) {
      case 1: displayed = unpaid; break;
      case 2: displayed = pending; break;
      case 3: displayed = active; break;
      case 4: displayed = completed; break;
      case 5: displayed = cancelled; break;
      default: displayed = allBookings; break;
    }

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text('Daftar Booking', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18)),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded, color: AppColors.forestGreen),
            onPressed: () => api.fetchBookings(),
          ),
          const NotificationIconWidget(),
          const SizedBox(width: 8),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(100.0),
          child: Column(
            children: [
              _buildSearchHeader(),
              Container(color: const Color(0xFFF1F5F9), height: 1.0),
              _buildTabScroll(allBookings.length, unpaid.length, pending.length, active.length, completed.length, cancelled.length),
            ],
          ),
        ),
      ),
      body: Column(
        children: [
          Expanded(child: _buildBookingList(displayed)),
        ],
      ),
    );
  }

  Widget _buildSearchHeader() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      color: Colors.white,
      child: Row(
        children: [
          Expanded(
            child: TextField(
              controller: _searchController,
              onChanged: (v) => setState(() => _searchQuery = v.trim().toLowerCase()),
              decoration: InputDecoration(
                hintText: 'Cari nama atau kode...',
                hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                prefixIcon: const Icon(Icons.search_rounded, color: AppColors.forestGreen, size: 20),
                filled: true,
                fillColor: const Color(0xFFF8FAFC),
                contentPadding: const EdgeInsets.symmetric(vertical: 10),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: BorderSide.none),
              ),
            ),
          ),
          const SizedBox(width: 8),
          GestureDetector(
            onTap: _pickDateFilter,
            child: Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: _selectedDateFilter != null ? AppColors.forestGreen : const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(16),
              ),
              child: Icon(Icons.calendar_month_rounded, size: 20, color: _selectedDateFilter != null ? Colors.white : AppColors.stoneGray),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTabScroll(int all, int unpaid, int pending, int active, int completed, int cancelled) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      child: Row(
        children: [
          _tabItem(0, 'Semua', all),
          _tabItem(1, 'Belum Bayar', unpaid, color: Colors.orange),
          _tabItem(2, 'Verifikasi', pending, color: AppColors.sunriseOrange),
          _tabItem(3, 'Aktif', active, color: AppColors.forestGreen),
          _tabItem(4, 'Selesai', completed, color: AppColors.success),
          _tabItem(5, 'Batal', cancelled, color: AppColors.error),
        ],
      ),
    );
  }

  Widget _tabItem(int index, String label, int count, {Color? color}) {
    final isSelected = _selectedTab == index;
    final activeColor = color ?? AppColors.forestGreen;
    return GestureDetector(
      onTap: () {
        HapticFeedback.selectionClick();
        setState(() => _selectedTab = index);
      },
      child: Container(
        margin: const EdgeInsets.only(right: 8),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? activeColor.withValues(alpha: 0.1) : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: isSelected ? activeColor : const Color(0xFFE2E8F0)),
        ),
        child: Row(
          children: [
            Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600, color: isSelected ? activeColor : AppColors.stoneGray)),
            const SizedBox(width: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
              decoration: BoxDecoration(color: isSelected ? activeColor : const Color(0xFFF1F5F9), borderRadius: BorderRadius.circular(16)),
              child: Text('$count', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w900, color: isSelected ? Colors.white : AppColors.stoneGray)),
            ),
          ],
        ),
      ),
    );
  }



  Widget _buildBookingList(List<dynamic> displayed) {
    if (displayed.isEmpty) {
      return EmptyStateWidget(icon: Icons.assignment_late_outlined, title: 'Data Kosong', subtitle: 'Tidak ada booking yang ditemukan.');
    }
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: displayed.length,
      itemBuilder: (ctx, i) => _buildBookingCard(displayed[i]),
    );
  }

  Widget _buildBookingCard(Map<String, dynamic> b) {
    final status = b['status']?.toString() ?? 'pending';
    final isVerify = status == 'menunggu_konfirmasi';
    final isActive = status == 'confirmed' || status == 'active' || status == 'checked_in' || status == 'lunas';
    final api = context.watch<ApiService>();

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () {
          if (isVerify) {
            PaymentDetailSheet.show(context, context.read<ApiService>(), b);
          } else {
            Navigator.push(context, MaterialPageRoute(builder: (_) => BookingDetailScreen(booking: b)));
          }
        },
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Icon(isVerify ? Icons.hourglass_top_rounded : Icons.hiking_rounded, color: isVerify ? Colors.orange : AppColors.forestGreen, size: 24),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Text(
                        b['customer_name'] ?? 'Pendaki',
                        style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.charcoal),
                      ),
                    ),
                    const SizedBox(height: 4),
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Row(
                        children: [
                          const Icon(Icons.calendar_today_rounded, size: 12, color: Colors.grey),
                          const SizedBox(width: 4),
                          Text(DateFormatter.formatDate(b['check_in_date']), style: const TextStyle(fontSize: 11, color: AppColors.stoneGray, fontWeight: FontWeight.w600)),
                          const SizedBox(width: 8),
                          Text('• ${b['participants_count'] ?? 0} Orang', style: const TextStyle(fontSize: 11, color: AppColors.stoneGray)),
                        ],
                      ),
                    ),
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Text(
                        '#${b['booking_code']}',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color: AppColors.forestGreen.withValues(alpha: 0.5),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              _statusBadge(status),
              if (isActive && api.liveTrackingEnabled)
                Padding(
                  padding: const EdgeInsets.only(left: 8),
                  child: IconButton(
                    icon: const Icon(Icons.my_location_rounded, color: AppColors.forestGreen, size: 20),
                    onPressed: () => _openTracking(context, api, b),
                    padding: EdgeInsets.zero,
                    constraints: const BoxConstraints(),
                  ),
                ),
              const SizedBox(width: 4),
              const Icon(Icons.chevron_right_rounded, color: Color(0xFFCBD5E1), size: 20),
            ],
          ),
        ),
      ),
    );
  }

  void _openTracking(BuildContext context, ApiService api, Map<String, dynamic> b) async {
    final uuid = b['uuid'] ?? b['booking_code'];
    if (uuid == null) return;

    BuildContext? dialogContext;
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) {
        dialogContext = ctx;
        return const Center(child: CircularProgressIndicator());
      },
    );

    Map<String, dynamic>? trackData;
    String? errorMsg;
    try {
      trackData = await api.fetchTracking(uuid);
    } catch (e) {
      errorMsg = e.toString().replaceAll('Exception: ', '');
    }

    if (dialogContext != null && dialogContext!.mounted) {
      Navigator.pop(dialogContext!);
    }

    if (!context.mounted) return;
    if (errorMsg != null || trackData == null || (trackData['points'] as List?)?.isEmpty != false) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(errorMsg ?? 'Pendaki belum mengaktifkan GPS / Sinyal lemah.'),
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
          initialPoints: trackData!['points'] ?? [],
        ),
      ),
    );
  }

  Widget _statusBadge(String status) {
    Color color = Colors.grey;
    String label = status.toUpperCase();
    if (status == 'confirmed' || status == 'active' || status == 'lunas') { color = AppColors.success; label = 'AKTIF'; }
    else if (status == 'checked_in') { color = AppColors.success; label = 'CHECK-IN'; }
    else if (status == 'completed') { color = AppColors.success; label = 'SELESAI'; }
    else if (status == 'menunggu_konfirmasi') { color = AppColors.warning; label = 'VERIFIKASI'; }
    else if (status == 'pending') { color = AppColors.warning; label = 'BELUM BAYAR'; }
    else if (status == 'cancelled' || status == 'ditolak') { color = AppColors.error; label = 'BATAL'; }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(100)),
      child: Text(label, style: const TextStyle(color: Colors.white, fontSize: 8.5, fontWeight: FontWeight.w900)),
    );
  }
}
