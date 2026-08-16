import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/empty_state_widget.dart';
import 'booking_detail_screen.dart';

class RevenueReportScreen extends StatefulWidget {
  const RevenueReportScreen({super.key});

  @override
  State<RevenueReportScreen> createState() => _RevenueReportScreenState();
}

class _RevenueReportScreenState extends State<RevenueReportScreen> {
  bool _isLoading = false;
  String? _expandedDate;
  final ScrollController _scrollController = ScrollController();
  int _activeTab = 0; // 0 = Kedatangan, 1 = Riwayat

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _loadReport();
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    final api = Provider.of<ApiService>(context, listen: false);
    if (api.isLoadingMoreRevenue) return;
    final pagination = api.revenuePagination;
    final hasMore = pagination['has_more'] == true;
    if (!hasMore) return;
    if (!_scrollController.hasClients) return;
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 300) {
      api.fetchRevenueReportNextPage();
    }
  }

  Future<void> _loadReport() async {
    setState(() => _isLoading = true);
    final api = Provider.of<ApiService>(context, listen: false);
    await api.fetchRevenueReport();
    if (mounted) {
      setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final report = api.revenueReport;

    final currencyFormat = NumberFormat.currency(
      locale: 'id_ID',
      symbol: 'Rp ',
      decimalDigits: 0,
    );

    final total = double.tryParse(report['total_revenue']?.toString() ?? '0') ?? 0.0;
    final daily = double.tryParse(report['daily_revenue']?.toString() ?? '0') ?? 0.0;
    final monthly = double.tryParse(report['monthly_revenue']?.toString() ?? '0') ?? 0.0;
    final yearly = double.tryParse(report['yearly_revenue']?.toString() ?? '0') ?? 0.0;
    final totalPackage = double.tryParse(report['total_package_revenue']?.toString() ?? '0') ?? 0.0;
    final totalRental = double.tryParse(report['total_rental_revenue']?.toString() ?? '0') ?? 0.0;
    final records = api.revenueRecords;
    final arrivals = report['arrivals_by_date'] as List<dynamic>? ?? [];
    final pagination = api.revenuePagination;
    final hasMore = pagination['has_more'] == true;
    final isLoadingMore = api.isLoadingMoreRevenue;

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(
          'Laporan Pendapatan',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18),
        ),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: const Color(0xFFF1F5F9), height: 1.0),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded, color: AppColors.forestGreen),
            onPressed: () {
              HapticFeedback.lightImpact();
              _loadReport();
            },
          ),
        ],
      ),
      body: _isLoading && records.isEmpty && arrivals.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _loadReport,
              color: AppColors.forestGreen,
              child: ListView(
                controller: _scrollController,
                padding: const EdgeInsets.all(20),
                children: [
                  _buildSummaryCard(total, daily, monthly, yearly, currencyFormat),
                  const SizedBox(height: 16),
                  _buildBreakdownCard(totalPackage, totalRental, currencyFormat),
                  const SizedBox(height: 20),
                  _buildTabBar(),
                  const SizedBox(height: 16),
                  if (_activeTab == 0) ...[
                    if (arrivals.isEmpty)
                      EmptyStateWidget(
                        icon: Icons.event_busy_rounded,
                        title: 'Belum Ada Kedatangan',
                        subtitle: 'Booking lunas akan dikelompokkan berdasarkan tanggal kedatangan.',
                      )
                    else
                      ...arrivals.map((a) => _buildArrivalCard(a, currencyFormat)),
                  ] else ...[
                    if (records.isEmpty)
                      EmptyStateWidget(
                        icon: Icons.analytics_outlined,
                        title: 'Belum Ada Transaksi',
                        subtitle: 'Riwayat pendapatan dari booking lunas akan muncul di sini.',
                      )
                    else ...[
                      ...records.map((r) => _buildTransactionCard(r, currencyFormat)),
                      if (isLoadingMore)
                        const Padding(
                          padding: EdgeInsets.symmetric(vertical: 16),
                          child: Center(
                            child: SizedBox(
                              width: 22,
                              height: 22,
                              child: CircularProgressIndicator(strokeWidth: 2.5),
                            ),
                          ),
                        )
                      else if (!hasMore)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          child: Center(
                            child: Text(
                              'Semua transaksi telah dimuat',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                fontWeight: FontWeight.w600,
                                color: AppColors.stoneGray,
                              ),
                            ),
                          ),
                        ),
                    ],
                  ],
                  const SizedBox(height: 40),
                ],
              ),
            ),
    );
  }

  Widget _buildArrivalCard(Map<String, dynamic> a, NumberFormat fmt) {
    final dateStr = a['date']?.toString() ?? '';
    final bookingCount = int.tryParse(a['booking_count']?.toString() ?? '0') ?? 0;
    final hikerCount = int.tryParse(a['hiker_count']?.toString() ?? '0') ?? 0;
    final revenue = double.tryParse(a['revenue']?.toString() ?? '0') ?? 0.0;
    final bookings = a['bookings'] as List<dynamic>? ?? [];
    final isExpanded = _expandedDate == dateStr;

    String formattedDate = dateStr;
    String dayName = '';
    try {
      if (dateStr.isNotEmpty) {
        final parsed = DateTime.parse(dateStr);
        final dayStr = parsed.day.toString().padLeft(2, '0');
        final monthStr = parsed.month.toString().padLeft(2, '0');
        formattedDate = '$dayStr/$monthStr/${parsed.year}';
        dayName = DateFormatter.dayNameId(parsed);
      }
    } catch (_) {
      formattedDate = dateStr;
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFF1F5F9)),
      ),
      child: Column(
        children: [
          InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: () {
              HapticFeedback.lightImpact();
              setState(() {
                _expandedDate = isExpanded ? null : dateStr;
              });
            },
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
              child: Row(
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: AppColors.forestGreen.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Icon(Icons.calendar_month_rounded, color: AppColors.forestGreen, size: 20),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          dayName.isNotEmpty ? '$dayName, $formattedDate' : formattedDate,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 13,
                            fontWeight: FontWeight.w800,
                            color: AppColors.charcoal,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '$bookingCount transaksi • $hikerCount pendaki',
                          style: TextStyle(fontSize: 11, color: AppColors.stoneGray, fontWeight: FontWeight.w500),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text(
                        fmt.format(revenue),
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w900,
                          color: AppColors.forestGreen,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Icon(
                        isExpanded ? Icons.keyboard_arrow_up_rounded : Icons.keyboard_arrow_down_rounded,
                        size: 18,
                        color: AppColors.stoneGray,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          if (isExpanded) ...[
            Container(
              decoration: const BoxDecoration(
                color: Color(0xFFF0FDF9), // soft light mint green background
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(15)),
              ),
              child: Column(
                children: [
                  Container(height: 1, color: const Color(0xFFE2E8F0)),
                  ...bookings.map((b) => _buildArrivalBookingRow(b, fmt)),
                  const SizedBox(height: 6),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildArrivalBookingRow(Map<String, dynamic> b, NumberFormat fmt) {
    final hikerCount = int.tryParse(b['hiker_count']?.toString() ?? '1') ?? 1;
    final amount = double.tryParse(b['amount']?.toString() ?? '0') ?? 0.0;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () {
          HapticFeedback.lightImpact();
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => BookingDetailScreen(booking: b),
            ),
          );
        },
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            children: [
              const Icon(Icons.receipt_long_outlined, size: 16, color: AppColors.forestLight),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      b['booking_code'] ?? 'N/A',
                      style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.charcoal),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      b['customer_name'] ?? 'N/A',
                      style: TextStyle(fontSize: 10, color: AppColors.stoneGray, fontWeight: FontWeight.w500),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: AppColors.forestGreen,
                  borderRadius: BorderRadius.circular(100),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.groups_rounded, size: 13, color: Colors.white),
                    const SizedBox(width: 4),
                    Text(
                      '$hikerCount org',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              FittedBox(
                fit: BoxFit.scaleDown,
                child: Text(
                  fmt.format(amount),
                  style: GoogleFonts.hankenGrotesk(
                    fontWeight: FontWeight.w800,
                    fontSize: 12,
                    color: AppColors.stoneGray,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSummaryCard(double total, double daily, double monthly, double yearly, NumberFormat fmt) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppColors.forestGreen, AppColors.forestDark],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Stack(
        children: [
          Positioned(
            right: -20,
            top: -20,
            child: Icon(Icons.account_balance_wallet_rounded, size: 140, color: Colors.white.withValues(alpha: 0.05)),
          ),
          Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'TOTAL PENDAPATAN',
                  style: GoogleFonts.hankenGrotesk(
                    color: Colors.white70,
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 1.2,
                  ),
                ),
                const SizedBox(height: 8),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  child: Text(
                    fmt.format(total),
                    style: GoogleFonts.hankenGrotesk(
                      color: Colors.white,
                      fontSize: 32,
                      fontWeight: FontWeight.w900,
                    ),
                  ),
                ),
                const SizedBox(height: 24),
                Container(height: 1, color: Colors.white12),
                const SizedBox(height: 24),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    _miniStat('HARI INI', fmt.format(daily)),
                    _miniStat('BULAN INI', fmt.format(monthly)),
                    _miniStat('TAHUN INI', fmt.format(yearly)),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _miniStat(String label, String value) {
    return Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: GoogleFonts.hankenGrotesk(color: Colors.white54, fontSize: 9, fontWeight: FontWeight.w900, letterSpacing: 0.5),
          ),
          const SizedBox(height: 4),
          FittedBox(
            fit: BoxFit.scaleDown,
            child: Text(
              value,
              style: GoogleFonts.hankenGrotesk(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w800),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBreakdownCard(double totalPackage, double totalRental, NumberFormat fmt) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFF1F5F9)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              const Icon(Icons.donut_small_rounded, size: 18, color: AppColors.forestGreen),
              const SizedBox(width: 8),
              Text(
                'RINCIAN PENDAPATAN',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w900,
                  color: AppColors.charcoal,
                  letterSpacing: 1.0,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          _breakdownRow(
            label: 'Paket Pendakian',
            value: fmt.format(totalPackage),
            icon: Icons.hiking_rounded,
          ),
          const SizedBox(height: 8),
          _breakdownRow(
            label: 'Sewa Alat',
            value: fmt.format(totalRental),
            icon: Icons.backpack_rounded,
          ),
        ],
      ),
    );
  }

  Widget _breakdownRow({required String label, required String value, required IconData icon}) {
    return Row(
      children: [
        Icon(icon, size: 16, color: AppColors.stoneGray),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            label,
            style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.stoneGray),
          ),
        ),
        Text(
          value,
          style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w900, color: AppColors.forestDark),
        ),
      ],
    );
  }

  Widget _buildTransactionCard(Map<String, dynamic> r, NumberFormat fmt) {
    final amount = double.tryParse(r['amount']?.toString() ?? '0') ?? 0.0;
    final packageAmount = double.tryParse(r['package_amount']?.toString() ?? '0') ?? 0.0;
    final rentalAmount = double.tryParse(r['rental_amount']?.toString() ?? '0') ?? 0.0;
    final hasRental = rentalAmount > 0;
    final dateStr = r['recorded_at'] ?? '';
    String formattedDate = '';
    try {
      if (dateStr.isNotEmpty) {
        formattedDate = DateFormatter.formatDateTimeId(dateStr);
      }
    } catch (_) {
      formattedDate = dateStr;
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () {
            HapticFeedback.lightImpact();
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (_) => BookingDetailScreen(booking: r),
              ),
            );
          },
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Row(
              children: [
                const Icon(Icons.account_balance_wallet_outlined, color: AppColors.forestGreen, size: 22),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        r['booking_code'] ?? 'N/A',
                        style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.charcoal),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${r['customer_name']} • ${r['package_name']}',
                        style: TextStyle(fontSize: 11, color: AppColors.stoneGray, fontWeight: FontWeight.w500),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 2),
                      Text(
                        formattedDate,
                        style: TextStyle(fontSize: 10, color: Colors.grey[400]),
                      ),
                      if (hasRental) ...[
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 8,
                          runSpacing: 4,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            Text(
                              'Paket ${fmt.format(packageAmount)}',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 10,
                                fontWeight: FontWeight.w700,
                                color: AppColors.stoneGray,
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                              decoration: BoxDecoration(
                                color: AppColors.forestLight,
                                borderRadius: BorderRadius.circular(100),
                              ),
                              child: Text(
                                'Sewa ${fmt.format(rentalAmount)}',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w800,
                                  color: Colors.white,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  child: Text(
                    fmt.format(amount),
                    style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.forestGreen),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildTabBar() {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          Expanded(
            child: GestureDetector(
              onTap: () {
                HapticFeedback.lightImpact();
                setState(() => _activeTab = 0);
              },
              child: Container(
                padding: const EdgeInsets.symmetric(vertical: 8),
                decoration: BoxDecoration(
                  color: _activeTab == 0 ? Colors.white : Colors.transparent,
                  borderRadius: BorderRadius.circular(8),
                  boxShadow: _activeTab == 0
                      ? [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.05),
                            blurRadius: 4,
                            offset: const Offset(0, 2),
                          )
                        ]
                      : null,
                ),
                child: Center(
                  child: Text(
                    'Kedatangan',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      fontWeight: _activeTab == 0 ? FontWeight.w800 : FontWeight.w600,
                      color: _activeTab == 0 ? AppColors.forestGreen : AppColors.stoneGray,
                    ),
                  ),
                ),
              ),
            ),
          ),
          Expanded(
            child: GestureDetector(
              onTap: () {
                HapticFeedback.lightImpact();
                setState(() => _activeTab = 1);
              },
              child: Container(
                padding: const EdgeInsets.symmetric(vertical: 8),
                decoration: BoxDecoration(
                  color: _activeTab == 1 ? Colors.white : Colors.transparent,
                  borderRadius: BorderRadius.circular(8),
                  boxShadow: _activeTab == 1
                      ? [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.05),
                            blurRadius: 4,
                            offset: const Offset(0, 2),
                          )
                        ]
                      : null,
                ),
                child: Center(
                  child: Text(
                    'Riwayat Transaksi',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      fontWeight: _activeTab == 1 ? FontWeight.w800 : FontWeight.w600,
                      color: _activeTab == 1 ? AppColors.forestGreen : AppColors.stoneGray,
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
