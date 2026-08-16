import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import '../services/api_service.dart';
import '../services/app_notification_service.dart';
import '../core/theme/app_colors.dart';
import '../core/icons/icons.dart';
import 'booking_detail_screen.dart';
import '../core/widgets/notification_icon_widget.dart';
import 'quota_screen.dart';
import 'scan_screen.dart';
import 'live_tracking_map_screen.dart';
import 'dashboard/widgets/dashboard_stats.dart';
import 'bookings/widgets/payment_detail_sheet.dart';
import 'bookings_screen.dart';
import 'packages_screen.dart';
import '../core/icons/custom_svgs.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  bool _isLoadingWeather = true;
  String _weatherTitle = 'Memuat Cuaca...';
  String _weatherSubtitle = 'Menghubungkan ke stasiun cuaca...';
  String _weatherTemp = '--°C';
  String _weatherSvg = AppWeather.overcast;
  List<Color> _weatherGradients = [const Color(0xFF2C3E50), const Color(0xFF3498DB)];
  IconData _weatherIconData = Icons.cloud_outlined;
  Color _weatherIconColor = Colors.white70;

  bool _showAllRecentBookings = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      AppNotificationService.requestPermission();
    });
    _fetchWeather();
  }

  Future<void> _fetchWeather() async {
    try {
      final api = context.read<ApiService>();
      final lat = api.basecamp['latitude']?.toString();
      final lng = api.basecamp['longitude']?.toString();
      final latSafe = (lat != null && lat.isNotEmpty) ? lat : '-6.7897';
      final lngSafe = (lng != null && lng.isNotEmpty) ? lng : '106.9792';

      final res = await http.get(Uri.parse(
        'https://api.open-meteo.com/v1/forecast?latitude=$latSafe&longitude=$lngSafe&current=temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m&timezone=Asia/Jakarta'
      )).timeout(const Duration(seconds: 5));

      if (res.statusCode == 200) {
        final data = jsonDecode(res.body);
        final currentRaw = data['current'] ?? {};
        final int code = currentRaw['weather_code'] ?? 3;
        final double temp = double.tryParse((currentRaw['temperature_2m'] ?? 18).toString()) ?? 18;
        final int humidity = currentRaw['relative_humidity_2m'] ?? 88;
        final double wind = double.tryParse((currentRaw['wind_speed_10m'] ?? 9).toString()) ?? 9;

        final mapping = _mapWeatherCode(code);

        if (mounted) {
          setState(() {
            _isLoadingWeather = false;
            _weatherTitle = mapping['title']!;
            _weatherSubtitle = 'Suhu: ${temp.toStringAsFixed(0)}°C • Kelembaban: $humidity% • Angin: ${wind.toStringAsFixed(0)} km/j';
            _weatherTemp = '${temp.toStringAsFixed(0)}°C';
            _weatherSvg = mapping['svg']!;
            _weatherGradients = mapping['gradients']!;
            _weatherIconData = mapping['icon']!;
            _weatherIconColor = mapping['iconColor']!;
          });
        }
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _isLoadingWeather = false;
          _weatherTitle = 'Berawan';
          _weatherSubtitle = 'Suhu puncak sekitar 19°C • Gunung Gede Pangrango';
          _weatherTemp = '19°C';
          _weatherSvg = AppWeather.partlyCloudy;
          _weatherGradients = [const Color(0xFF2C3E50), const Color(0xFF3498DB)];
          _weatherIconData = Icons.cloud_outlined;
          _weatherIconColor = Colors.white70;
        });
      }
    }
  }

  Map<String, dynamic> _mapWeatherCode(int code) {
    switch (code) {
      case 0:
        return {
          'title': 'Cerah',
          'svg': AppWeather.clearSky,
          'gradients': [const Color(0xFF2980B9), const Color(0xFF6DD5FA)],
          'icon': Icons.wb_sunny_outlined,
          'iconColor': Colors.amberAccent,
        };
      case 1:
      case 2:
        return {
          'title': 'Cerah Berawan',
          'svg': AppWeather.partlyCloudy,
          'gradients': [const Color(0xFF3A6073), const Color(0xFF3A6073)],
          'icon': Icons.cloud_queue_outlined,
          'iconColor': Colors.lightBlueAccent,
        };
      case 3:
        return {
          'title': 'Mendung',
          'svg': AppWeather.overcast,
          'gradients': [const Color(0xFF4B79A1), const Color(0xFF283E51)],
          'icon': Icons.cloud_outlined,
          'iconColor': Colors.grey[300],
        };
      case 45:
      case 48:
        return {
          'title': 'Berkabut',
          'svg': AppWeather.foggy,
          'gradients': [const Color(0xFF757F9A), const Color(0xFFD7DDE8)],
          'icon': Icons.filter_drama_outlined,
          'iconColor': Colors.white70,
        };
      case 51:
      case 53:
      case 55:
      case 80:
      case 81:
      case 82:
        return {
          'title': 'Gerimis / Hujan Lokal',
          'svg': AppWeather.lightRain,
          'gradients': [const Color(0xFF1F1C2C), const Color(0xFF928DAB)],
          'icon': Icons.cloud_queue_outlined,
          'iconColor': Colors.blueAccent,
        };
      case 61:
      case 63:
      case 65:
        return {
          'title': 'Hujan Lebat',
          'svg': AppWeather.heavyRain,
          'gradients': [const Color(0xFF0F2027), const Color(0xFF2C5364)],
          'icon': Icons.umbrella_outlined,
          'iconColor': Colors.blueAccent,
        };
      case 71:
      case 73:
      case 75:
        return {
          'title': 'Sangat Dingin / Salju',
          'svg': AppWeather.snowfall,
          'gradients': [const Color(0xFF83a4d4), const Color(0xFFb6fbff)],
          'icon': Icons.ac_unit_outlined,
          'iconColor': Colors.cyanAccent,
        };
      case 95:
      case 96:
      case 99:
        return {
          'title': 'Hujan Petir & Angin',
          'svg': AppWeather.thunderstorm,
          'gradients': [const Color(0xFF141E30), const Color(0xFF243B55)],
          'icon': Icons.thunderstorm_outlined,
          'iconColor': Colors.amberAccent,
        };
      default:
        return {
          'title': 'Berawan',
          'svg': AppWeather.partlyCloudy,
          'gradients': [const Color(0xFF2C3E50), const Color(0xFF3498DB)],
          'icon': Icons.cloud_outlined,
          'iconColor': Colors.white70,
        };
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final basecamp = api.basecamp;
    final stats = api.stats;
    final todayArrivals = api.todayArrivals;
    final recentBookings = api.recentBookings;

    final currencyFormat = NumberFormat.currency(
      locale: 'id_ID',
      symbol: 'Rp ',
      decimalDigits: 0,
    );

    double quotaUsed = double.tryParse((stats['quota']?['used'] ?? 0).toString()) ?? 0;
    double quotaLimit = double.tryParse((stats['quota']?['limit'] ?? 100).toString()) ?? 100;
    double percent = quotaLimit > 0 ? (quotaUsed / quotaLimit) : 0.0;



    return Scaffold(
      backgroundColor: AppColors.snowWhite,
      appBar: AppBar(
        title: Row(
          children: [
            GestureDetector(
              onTap: () {
                Scaffold.of(context).openDrawer();
              },
              child: SvgPicture.string(
                CustomSvgs.mountainPeak,
                width: 22,
                height: 22,
                colorFilter: const ColorFilter.mode(
                  AppColors.forestGreen, BlendMode.srcIn),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                basecamp['name'] ?? 'Loading...',
                style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 16, color: AppColors.charcoal),
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        actions: [
          const NotificationIconWidget(),
          const SizedBox(width: 8),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: const Color(0xFFF1F5F9), height: 1.0),
        ),
      ),
      body: RefreshIndicator(
              onRefresh: () async {
                await api.fetchDashboardStats();
                await api.fetchBookings();
              },
              child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(12.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (api.isOffline)
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  margin: const EdgeInsets.only(bottom: 12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEF2F2),
                    border: Border.all(color: const Color(0xFFFCA5A5)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.cloud_off, color: Color(0xFFEF4444), size: 20),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          'Anda sedang offline. Beberapa fitur mungkin terbatas dan data akan disinkronisasi nanti.',
                          style: TextStyle(
                            fontSize: 12,
                            color: const Color(0xFF991B1B),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              Padding(
                padding: const EdgeInsets.only(bottom: 4),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        'Halo, ${api.userName ?? 'Admin'}',
                        style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 18, color: AppColors.charcoal),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(
                          '${DateTime.now().day} ${['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][DateTime.now().month - 1]} ${DateTime.now().year}',
                          style: const TextStyle(color: Color(0xFF334155), fontSize: 11.5, fontWeight: FontWeight.w600),
                        ),
                        Row(
                          children: [
                            const Icon(Icons.sync_rounded, size: 10, color: Color(0xFF94A3B8)),
                            const SizedBox(width: 4),
                            Text(
                              'Data Lokal Terenkripsi',
                              style: TextStyle(color: const Color(0xFF94A3B8), fontSize: 9, fontWeight: FontWeight.w700),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              _buildWeatherWidget(),
              const SizedBox(height: 10),

              // ── HERO ACTION CARD: SCAN QR E-TIKET ──
              Container(
                width: double.infinity,
                margin: const EdgeInsets.symmetric(vertical: 4),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(16),
                  boxShadow: [
                    BoxShadow(
                      color: const Color(0xFF012D1D).withValues(alpha: 0.25),
                      blurRadius: 10,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Material(
                  color: Colors.transparent,
                  child: InkWell(
                    borderRadius: BorderRadius.circular(16),
                    onTap: () {
                      HapticFeedback.mediumImpact();
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const ScanScreen()),
                      );
                    },
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                      child: Row(
                        children: [
                          SvgPicture.string(
                            CustomSvgs.scannerFrame,
                            colorFilter: const ColorFilter.mode(Colors.white, BlendMode.srcIn),
                            width: 32,
                            height: 32,
                          ),
              const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: const [
                                Text(
                                  'SCAN QR CHECK-IN',
                                  style: TextStyle(
                                    fontWeight: FontWeight.w900,
                                    fontSize: 14,
                                    color: Colors.white,
                                    letterSpacing: 0.5,
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                                SizedBox(height: 2),
                                Text(
                                  'Pindai e-tiket pendaki langsung untuk validasi Simaksi',
                                  style: TextStyle(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w500,
                                    color: Colors.white70,
                                    height: 1.2,
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: const BoxDecoration(
                              color: Colors.white,
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(
                              Icons.arrow_forward_rounded,
                              color: Color(0xFF012D1D),
                              size: 16,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 12),

              // Stats Grid
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 2,
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
                childAspectRatio: 2.4,
                children: [
                  StatCardWidget(
                    svgString: CustomSvgs.packageBox,
                    label: 'PAKET PENDAKIAN AKTIF',
                    value: '${stats['active_packages'] ?? 0} Paket',
                    iconColor: AppColors.forestGreen,
                    onTap: () {
                      Navigator.push(context, MaterialPageRoute(builder: (_) => const PackagesScreen()));
                    },
                  ),
                  StatCardWidget(
                    svgString: CustomSvgs.groupUsers,
                    label: 'ROMBONGAN NAIK HARI INI',
                    value: '${stats['bookings_today'] ?? 0} Rombongan',
                    iconColor: AppColors.forestGreen,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const BookingsScreen(initialTab: 3)),
                      );
                    },
                  ),
                  StatCardWidget(
                    svgString: CustomSvgs.pendingCheck,
                    label: 'BUTUH VERIFIKASI BAYAR',
                    value: '${stats['pending_confirmations'] ?? 0} Rombongan',
                    iconColor: AppColors.forestGreen,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const BookingsScreen(initialTab: 2)),
                      );
                    },
                  ),
                  StatCardWidget(
                    svgString: CustomSvgs.bookingList,
                    label: 'TOTAL TRANSAKSI TIKET',
                    value: '${stats['total_bookings'] ?? 0} Booking',
                    iconColor: AppColors.forestGreen,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const BookingsScreen(initialTab: 0)),
                      );
                    },
                  ),
                ],
              ),
              const SizedBox(height: 4),

              // Revenue Card
              WideStatCardWidget(
                svgString: CustomSvgs.statsRevenue,
                label: 'ESTIMASI PENDAPATAN BULAN INI',
                value: currencyFormat.format(stats['monthly_revenue'] ?? 0),
                iconColor: AppColors.forestGreen,
              ),
              const SizedBox(height: 14),



              // Quota Tracker
              _buildSectionHeader('SISA KUOTA PENDAKIAN HARI INI',
                  Icons.people_outline),
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFF1F5F9)),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text(
                                'Slot Terisi Pendaki',
                                style: TextStyle(
                                    fontWeight: FontWeight.bold,
                                    fontSize: 13,
                                    color: Color(0xFF0F172A)),
                              ),

                                GestureDetector(
                                  onTap: () {
                                    HapticFeedback.lightImpact();
                                    Navigator.push(
                                      context,
                                      MaterialPageRoute(
                                        builder: (_) => const QuotaScreen(),
                                      ),
                                    );
                                  },
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: AppColors.forestGreen,
                                      borderRadius: BorderRadius.circular(100),
                                    ),
                                    child: const Text(
                                      'Ubah Limit',
                                      style: TextStyle(
                                          fontSize: 9,
                                          fontWeight: FontWeight.bold,
                                          color: Colors.white),
                                    ),
                                  ),
                                ),
                            ],
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Batas limit harian: ${quotaLimit.toInt()} kuota',
                            style: const TextStyle(
                                color: Color(0xFF64748B), fontSize: 10),
                          ),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              Flexible(
                                child: Text(
                                  '${quotaUsed.toInt()} / ${quotaLimit.toInt()} Orang',
                                  style: const TextStyle(
                                      fontWeight: FontWeight.w900,
                                      fontSize: 18,
                                      color: Color(0xFF012D1D)),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              const SizedBox(width: 8),
                              Flexible(
                               child: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                  decoration: BoxDecoration(
                                    color: percent > 0.9
                                        ? AppColors.error
                                        : (percent > 0.7 ? const Color(0xFFD97706) : AppColors.success),
                                    borderRadius: BorderRadius.circular(100),
                                  ),
                                  child: Text(
                                    percent > 0.9
                                        ? 'Kuota Habis (Tutup)'
                                        : (percent > 0.7 ? 'Waspada (Sisa < 30%)' : 'Sisa Kuota Banyak'),
                                    style: const TextStyle(
                                      fontSize: 9,
                                      fontWeight: FontWeight.w900,
                                      color: Colors.white,
                                    ),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    Stack(
                      alignment: Alignment.center,
                      children: [
                        SizedBox(
                          width: 60,
                          height: 60,
                          child: CircularProgressIndicator(
                            value: percent,
                            backgroundColor: const Color(0xFFF1F5F9),
                            color: percent > 0.9
                                ? const Color(0xFFEF4444)
                                : (percent > 0.7 ? const Color(0xFFF59E0B) : const Color(0xFF10B981)),
                            strokeWidth: 6,
                            strokeCap: StrokeCap.round,
                          ),
                        ),
                        Text(
                          '${(percent * 100).toInt()}%',
                          style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 12,
                              color: percent > 0.9
                                  ? const Color(0xFFDC2626)
                                  : (percent > 0.7 ? const Color(0xFFD97706) : const Color(0xFF012D1D))),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              _buildLiveCheckInCard(context, api),
              if (api.lowStockRentals.isNotEmpty) ...[
                const SizedBox(height: 8),
                _buildLowStockAlertCard(context, api),
              ],
              const SizedBox(height: 18),

              // Today's Arrivals
              _buildSectionHeader('KEDATANGAN HARI INI',
                  Icons.today_outlined),
              const SizedBox(height: 10),
              if (todayArrivals.isEmpty)
                Container(
                  width: double.infinity,
                  padding:
                      const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFF1F5F9)),
                  ),
                  child: const Center(
                    child: Text(
                      'Tidak ada rombongan naik hari ini.',
                      style: TextStyle(color: Color(0xFF64748B), fontSize: 11),
                    ),
                  ),
                )
              else
                ListView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  itemCount: todayArrivals.length,
                  itemBuilder: (context, index) {
                    final b = todayArrivals[index];
                    return _buildBookingRowCard(
                      context,
                      b,
                      customIcon: Icons.directions_walk_rounded,
                      customIconColor: AppColors.forestGreen,
                      isHighlighted: true,
                    );
                  },
                ),
               const SizedBox(height: 18),

              // Recent Bookings
              _buildSectionHeader('PEMESANAN TERBARU',
                  Icons.receipt_long_outlined),
              const SizedBox(height: 10),
              if (recentBookings.isEmpty)
                Container(
                  width: double.infinity,
                  padding:
                      const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFF1F5F9)),
                  ),
                  child: const Center(
                    child: Text(
                      'Belum ada pemesanan masuk.',
                      style: TextStyle(color: Color(0xFF64748B), fontSize: 11),
                    ),
                  ),
                )
              else ...[
                ListView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  itemCount: (!_showAllRecentBookings && recentBookings.length > 3) ? 3 : recentBookings.length,
                  itemBuilder: (context, index) {
                    final b = recentBookings[index];
                    return _buildBookingRowCard(
                      context,
                      b,
                      customIcon: Icons.confirmation_number,
                      customIconColor: AppColors.riverBlue,
                    );
                  },
                ),
                if (recentBookings.length > 3)
                  Padding(
                    padding: const EdgeInsets.only(top: 4.0),
                    child: SizedBox(
                      width: double.infinity,
                      child: OutlinedButton(
                        onPressed: () {
                          setState(() {
                            _showAllRecentBookings = !_showAllRecentBookings;
                          });
                        },
                        style: OutlinedButton.styleFrom(
                          foregroundColor: AppColors.forestGreen,
                          side: const BorderSide(color: Color(0xFFE2E8F0)),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                        ),
                        child: Text(
                          _showAllRecentBookings ? 'Tampilkan Lebih Sedikit' : 'Tampilkan Lebih Banyak (${recentBookings.length - 3} lainnya)',
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                        ),
                      ),
                    ),
                  ),
              ],
              const SizedBox(height: 18),

              // Recent Reviews
              _buildSectionHeader('ULASAN TERBARU PENDAKI',
                  Icons.star_outline),
              const SizedBox(height: 10),
              if (api.recentReviews.isEmpty)
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFF1F5F9)),
                  ),
                  child: const Center(
                    child: Text(
                      'Belum ada ulasan masuk.',
                      style: TextStyle(color: Color(0xFF64748B), fontSize: 11),
                    ),
                  ),
                )
              else
                ...api.recentReviews.map((r) {
                  return Card(
                    margin: const EdgeInsets.only(bottom: 12),
                    color: Colors.white,
                    elevation: 0,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                      side: const BorderSide(color: Color(0xFFF1F5F9)),
                    ),
                    child: Padding(
                      padding: const EdgeInsets.all(10.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                r['customer_name'] ?? 'Anonim',
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 12,
                                  color: Color(0xFF0F172A),
                                ),
                              ),
                              Row(
                                children: List.generate(5, (starIdx) {
                                  return Icon(
                                    starIdx < (r['rating'] ?? 5)
                                        ? Icons.star
                                        : Icons.star_border,
                                    color: Colors.amber,
                                    size: 14,
                                  );
                                }),
                              ),
                            ],
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Kode Booking: ${r['booking_code']} • Basecamp: ${r['basecamp_name']}',
                            style: const TextStyle(fontSize: 10, color: Color(0xFF94A3B8)),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            r['comment'] ?? '-',
                            style: const TextStyle(fontSize: 11, color: Color(0xFF475569)),
                          ),
                          if (r['reply'] != null && r['reply'].toString().isNotEmpty) ...[
                            const SizedBox(height: 8),
                            Container(
                              padding: const EdgeInsets.all(10),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF8FAFC),
                                borderRadius: BorderRadius.circular(16),
                              ),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Icon(Icons.reply, size: 14, color: Color(0xFF64748B)),
                                  const SizedBox(width: 6),
                                  Expanded(
                                    child: Text(
                                      'Balasan: ${r['reply']}',
                                      style: const TextStyle(
                                        fontSize: 10,
                                        color: Color(0xFF64748B),
                                        fontStyle: FontStyle.italic,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  );
                }),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBookingRowCard(
    BuildContext context,
    Map<String, dynamic> b, {
    IconData? customIcon,
    Color? customIconColor,
    bool isHighlighted = false,
  }) {
    final api = Provider.of<ApiService>(context);

    final status = b['status'] ?? 'pending';
    final isActive = status == 'confirmed' || status == 'active' || status == 'checked_in' || status == 'lunas';
    Color statusBgColor = AppColors.warning;
    Color statusTextColor = Colors.white;
    String statusLabel = status.toString().toUpperCase();

    if (status == 'confirmed' || status == 'active' || status == 'lunas') {
      statusBgColor = AppColors.success;
      statusLabel = 'AKTIF';
    } else if (status == 'checked_in') {
      statusBgColor = AppColors.success;
      statusLabel = 'CHECK-IN';
    } else if (status == 'completed') {
      statusBgColor = AppColors.success;
      statusLabel = 'SELESAI';
    } else if (status == 'cancelled' || status == 'ditolak') {
      statusBgColor = AppColors.error;
      statusLabel = 'BATAL';
    } else if (status == 'pending' || status == 'menunggu_konfirmasi') {
      statusBgColor = AppColors.warning;
      statusLabel = 'VERIFIKASI';
    }

    final rawDate = b['check_in_date'];
    String formattedDate = '';
    if (rawDate != null) {
      try {
        final parsed = DateTime.parse(rawDate.toString());
        formattedDate = DateFormat('dd MMM yyyy').format(parsed);
      } catch (_) {
        formattedDate = rawDate.toString();
      }
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      color: Colors.transparent,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isHighlighted ? AppColors.forestGreen.withValues(alpha: 0.5) : const Color(0xFFF1F5F9), 
          width: isHighlighted ? 1.5 : 1.0
        ),
      ),
      child: Container(
        decoration: BoxDecoration(
          color: isHighlighted ? const Color(0xFFF0FDF4) : Colors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [
            if (!isHighlighted)
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.03),
                blurRadius: 10,
                offset: const Offset(0, 4),
              ),
          ],
        ),
        child: ListTile(
          onTap: () {
            if (status == 'pending' || status == 'menunggu_konfirmasi') {
              PaymentDetailSheet.show(context, api, b);
            } else {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => BookingDetailScreen(
                    booking: {
                      ...Map<String, dynamic>.from(b),
                      'participants_count': b['participants_count'] ?? 0,
                    },
                  ),
                ),
              );
            }
          },
          leading: customIcon != null
              ? Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4.0),
                  child: Icon(customIcon, color: customIconColor ?? AppColors.forestGreen, size: 24),
                )
              : Container(
                  width: 38,
                  height: 38,
                  decoration: BoxDecoration(
                    color: const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.confirmation_number,
                      color: Color(0xFF64748B), size: 16),
                ),
          title: Text(
            b['booking_code'] ?? '',
            style: const TextStyle(
                fontWeight: FontWeight.bold,
                fontSize: 13,
                color: Color(0xFF0F172A)),
          ),
          subtitle: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(height: 2),
              Text(
                '${b['customer_name']} • ${b['participants_count'] ?? 0} Org',
                style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              if (formattedDate.isNotEmpty) ...[
                const SizedBox(height: 3),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  child: Row(
                    children: [
                      const Icon(Icons.calendar_month, size: 12, color: Color(0xFFEF4444)),
                      const SizedBox(width: 4),
                      Text(
                        'Tgl Naik: $formattedDate',
                        style: const TextStyle(
                          fontSize: 10,
                          color: Color(0xFFEF4444),
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
          trailing: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Flexible(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusBgColor,
                    borderRadius: BorderRadius.circular(100),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      color: statusTextColor,
                      fontSize: 9,
                      fontWeight: FontWeight.bold,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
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

  Widget _buildSectionHeader(String title, IconData icon) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        Icon(icon, size: 16, color: const Color(0xFF012D1D)),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            title,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w900,
              color: const Color(0xFF012D1D),
              letterSpacing: 1.0,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }

  Widget _buildLiveCheckInCard(BuildContext context, ApiService api) {
    final stats = api.stats;
    double quotaUsed = double.tryParse((stats['quota']?['used'] ?? 0).toString()) ?? 0;
    int checkedIn = (stats['checked_in_tickets_today'] as num?)?.toInt() ?? 0;
    int rawTotal = (stats['total_tickets_today'] as num?)?.toInt() ?? 0;
    int bookingsToday = (stats['bookings_today'] as num?)?.toInt() ?? 0;
    int total = rawTotal > 0
        ? rawTotal
        : (quotaUsed.toInt() > 0
            ? quotaUsed.toInt()
            : (bookingsToday > 0 ? bookingsToday : 0));
    double progress = total > 0 ? (checkedIn / total) : 0.0;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.verified_user_rounded, color: Color(0xFF059669), size: 20),
              const SizedBox(width: 8),
              const Expanded(
                child: Text(
                  'LIVE CHECK-IN TIKET HARI INI',
                  style: TextStyle(
                    fontWeight: FontWeight.w900,
                    fontSize: 12,
                    color: Color(0xFF0F172A),
                    letterSpacing: 0.5,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: const Color(0xFFDCFCE7),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Text(
                  '${(progress * 100).toInt()}%',
                  style: const TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w900,
                    color: Color(0xFF047857),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          LinearProgressIndicator(
            value: progress,
            backgroundColor: const Color(0xFFF1F5F9),
            color: const Color(0xFF059669),
            minHeight: 8,
            borderRadius: BorderRadius.circular(16),
          ),
          const SizedBox(height: 10),
          Text(
            '$checkedIn dari $total pendaki terdaftar telah masuk pintu rimba.',
            style: const TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w600,
              color: Color(0xFF334155),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildLowStockAlertCard(BuildContext context, ApiService api) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF5F5),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFFEB2B2)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.warning_amber_rounded, color: Color(0xFFC53030), size: 20),
              SizedBox(width: 8),
              Text(
                'PERINGATAN STOK ALAT MENIPIS',
                style: TextStyle(
                  fontWeight: FontWeight.w900,
                  fontSize: 11,
                  color: Color(0xFF9B2C2C),
                  letterSpacing: 0.5,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ...api.lowStockRentals.map((item) {
            return Padding(
              padding: const EdgeInsets.only(bottom: 6),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      item['name'] ?? '',
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF742A2A),
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    'Stok: ${item['stock']}',
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w900,
                      color: Color(0xFFC53030),
                    ),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }


  Widget _buildWeatherWidget() {
    return GestureDetector(
      onTap: () {
        if (!_isLoadingWeather) {
          setState(() {
            _isLoadingWeather = true;
          });
          _fetchWeather();
        }
      },
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 400),
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: _weatherGradients,
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          borderRadius: BorderRadius.circular(16),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.12),
              blurRadius: 15,
              offset: const Offset(0, 8),
            ),
          ],
        ),
        child: Stack(
          children: [
            // Weather SVG illustration background layer
            Positioned(
              right: -10,
              bottom: -15,
              width: 130,
              height: 130,
              child: Opacity(
                opacity: 0.35,
                child: SvgPicture.asset(
                  _weatherSvg,
                  fit: BoxFit.contain,
                ),
              ),
            ),
            // Black gradient shadow overlay
            Positioned.fill(
              child: Container(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [
                      Colors.black.withValues(alpha: 0.4),
                      Colors.black.withValues(alpha: 0.0),
                    ],
                    begin: Alignment.bottomLeft,
                    end: Alignment.topRight,
                  ),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            if (_isLoadingWeather)
                              const SizedBox(
                                width: 12,
                                height: 12,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white70),
                                ),
                              )
                            else
                              Icon(_weatherIconData, color: _weatherIconColor, size: 14),
                            const SizedBox(width: 6),
                            const Expanded(
                              child: Text(
                                'CUACA PUNCAK GEDE PANGRANGO',
                                style: TextStyle(
                                  fontWeight: FontWeight.w900,
                                  fontSize: 9,
                                  color: Colors.white70,
                                  letterSpacing: 0.8,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Text(
                          _weatherTitle,
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 18,
                            color: Colors.white,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                _weatherSubtitle,
                                style: const TextStyle(
                                  fontSize: 10,
                                  color: Colors.white70,
                                  height: 1.3,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      if (!_isLoadingWeather) ...[
                        Icon(
                          _weatherIconData,
                          color: _weatherIconColor,
                          size: 32,
                        ),
                        const SizedBox(height: 4),
                        Text(
                          _weatherTemp,
                          style: const TextStyle(
                            fontWeight: FontWeight.w900,
                            fontSize: 16,
                            color: Colors.white,
                          ),
                        ),
                      ] else
                        const SizedBox(
                          width: 24,
                          height: 24,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                          ),
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
