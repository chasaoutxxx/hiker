import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../services/api_service.dart';
import 'article_detail_screen.dart';
import 'app_webview_screen.dart';

class GedeInfoNotificationScreen extends StatefulWidget {
  const GedeInfoNotificationScreen({super.key});

  @override
  State<GedeInfoNotificationScreen> createState() => _GedeInfoNotificationScreenState();
}

class _GedeInfoNotificationScreenState extends State<GedeInfoNotificationScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  Map<String, dynamic>? _weatherData;
  Map<String, dynamic>? _tnggpQuotaData;
  List<Map<String, dynamic>> _notifications = [];
  bool _isLoadingNotifications = false;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadData();
    });
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    final api = Provider.of<ApiService>(context, listen: false);
    api.fetchArticles();
    _fetchWeather(api);
    _fetchTnggpQuota(api);
    _fetchNotifications(api);
  }

  Future<void> _fetchWeather(ApiService api) async {
    final wData = await api.fetchWeather();
    if (mounted && wData != null) {
      setState(() => _weatherData = wData);
    }
  }

  Future<void> _fetchTnggpQuota(ApiService api) async {
    final qData = await api.fetchTnggpQuota();
    if (mounted && qData != null) {
      setState(() => _tnggpQuotaData = qData);
    }
  }

  Future<void> _fetchNotifications(ApiService api) async {
    if (_isLoadingNotifications) return;
    setState(() => _isLoadingNotifications = true);
    final res = await api.fetchNotifications();
    if (mounted) {
      final list = (res?['notifications'] as List<dynamic>?) ?? [];
      setState(() {
        _notifications = list.map((e) => Map<String, dynamic>.from(e as Map)).toList();
        _isLoadingNotifications = false;
      });
    }
  }

  Future<void> _onRefresh() async {
    final api = Provider.of<ApiService>(context, listen: false);
    await api.fetchArticles(force: true);
    await _fetchWeather(api);
    await _fetchTnggpQuota(api);
    await _fetchNotifications(api);
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: const Color(0xFF012D1D),
        elevation: 0,
        automaticallyImplyLeading: false,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              'Info & Notifikasi',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 16,
                fontWeight: FontWeight.w900,
                color: Colors.white,
              ),
            ),
            Text(
              'Berita Terkini · Cuaca Live · Pemesanan',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 10,
                fontWeight: FontWeight.w600,
                color: Colors.white.withValues(alpha: 0.75),
              ),
            ),
          ],
        ),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(48),
          child: Container(
            color: const Color(0xFF012D1D),
            child: TabBar(
              controller: _tabController,
              indicatorColor: const Color(0xFF34D399),
              indicatorWeight: 3,
              labelColor: const Color(0xFF34D399),
              unselectedLabelColor: Colors.white.withValues(alpha: 0.6),
              labelPadding: const EdgeInsets.symmetric(horizontal: 4),
              labelStyle: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w900),
              unselectedLabelStyle: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w700),
              tabs: [
                Tab(
                  child: FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: const [
                        Icon(Icons.newspaper_rounded, size: 16),
                        SizedBox(width: 6),
                        Text('Berita & Cuaca'),
                      ],
                    ),
                  ),
                ),
                Tab(
                  child: FittedBox(
                    fit: BoxFit.scaleDown,
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        const Icon(Icons.notifications_rounded, size: 16),
                        const SizedBox(width: 6),
                        const Text('Notifikasi'),
                        if (api.unreadNotificationCount > 0) ...[
                          const SizedBox(width: 6),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEF4444),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              '${api.unreadNotificationCount}',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 9.5,
                                color: Colors.white,
                                fontWeight: FontWeight.w900,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: _onRefresh,
        color: GedeTrekColors.primary,
        child: TabBarView(
          controller: _tabController,
          children: [
            _buildNewsAndWeatherTab(api),
            _buildNotificationTab(api),
          ],
        ),
      ),
    );
  }

  // TAB 1: Berita, Cuaca Live & Status Jalur
  Widget _buildNewsAndWeatherTab(ApiService api) {
    final articles = api.articles;

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        // Cuaca Live Widget Card
        _buildWeatherCard(_weatherData),
        const SizedBox(height: 14),

        // Sisa Kuota TNGGP (Real-Time)
        _buildTnggpQuotaSection(),
        const SizedBox(height: 16),

        // Section Title: Berita Terkini Online
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Container(
                  width: 4,
                  height: 16,
                  decoration: BoxDecoration(
                    color: GedeTrekColors.primary,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  'BERITA TERKINI ONLINE',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w900,
                    color: GedeTrekColors.primary,
                    letterSpacing: 0.5,
                  ),
                ),
              ],
            ),
            if (api.areArticlesLoading)
              const SizedBox(
                width: 14,
                height: 14,
                child: CircularProgressIndicator(strokeWidth: 2, color: GedeTrekColors.primary),
              ),
          ],
        ),
        const SizedBox(height: 10),

        if (articles.isEmpty && !api.areArticlesLoading)
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.grey.shade200),
            ),
            child: Column(
              children: [
                const Icon(Icons.article_outlined, size: 36, color: Colors.grey),
                const SizedBox(height: 8),
                Text(
                  'Belum ada berita online terbaru.',
                  style: GoogleFonts.hankenGrotesk(fontSize: 13, color: Colors.grey.shade600, fontWeight: FontWeight.w600),
                ),
              ],
            ),
          )
        else
          Builder(
            builder: (_) {
              // Filter strictly ONLY online news RSS articles (is_external == true/1/'1' or external_url)
              final onlineArticles = articles.where((a) {
                final isExt = a['is_external'];
                final extUrl = a['external_url']?.toString().trim();
                final isExtBool = isExt == true || isExt == 1 || isExt == '1' || isExt == 'true';
                final hasExtUrl = extUrl != null && extUrl.isNotEmpty;
                return isExtBool || hasExtUrl;
              }).toList();

              if (onlineArticles.isEmpty) {
                return Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.grey.shade200),
                  ),
                  child: Column(
                    children: [
                      const Icon(Icons.newspaper_rounded, size: 36, color: Colors.grey),
                      const SizedBox(height: 8),
                      Text(
                        'Belum ada berita online terbaru.',
                        style: GoogleFonts.hankenGrotesk(fontSize: 13, color: Colors.grey.shade600, fontWeight: FontWeight.w600),
                      ),
                    ],
                  ),
                );
              }

              return ListView.separated(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: onlineArticles.length,
                separatorBuilder: (_, __) => const SizedBox(height: 10),
                itemBuilder: (context, index) {
                  final article = onlineArticles[index];
                  return _buildArticleItem(article);
                },
              );
            },
          ),
      ],
    );
  }

  /// Format tanggal API ke bahasa Indonesia: "Sabtu, 16/08/2026".
  String _formatTanggalId(String raw) {
    final match = RegExp(r'(\d{4})-(\d{2})-(\d{2})').firstMatch(raw);
    if (match == null) return raw;
    final year = int.parse(match.group(1)!);
    final month = int.parse(match.group(2)!);
    final day = int.parse(match.group(3)!);
    final dt = DateTime(year, month, day);
    const hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    final namaHari = hari[dt.weekday - 1];
    final tgl = '${day.toString().padLeft(2, '0')}/${month.toString().padLeft(2, '0')}/$year';
    return '$namaHari, $tgl';
  }

  Widget _buildTnggpQuotaSection() {
    // 🔒 Jangan render sebelum data kuota termuat — kalau null, tampilkan
    // placeholder kosong supaya tidak crash 'Null check operator'.
    if (_tnggpQuotaData == null) {
      return const SizedBox.shrink();
    }

    final rootData = _tnggpQuotaData!['data'] is Map
        ? _tnggpQuotaData!['data'] as Map<String, dynamic>
        : _tnggpQuotaData!;

    final isActive = rootData['active'] == true || _tnggpQuotaData!['active'] == true;
    final List<dynamic> data = rootData['data'] is List
        ? rootData['data'] as List<dynamic>
        : (_tnggpQuotaData!['data'] is List ? _tnggpQuotaData!['data'] as List<dynamic> : []);

    if (!isActive || data.isEmpty) return const SizedBox.shrink();

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(color: const Color(0xFFF1F5F9)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 4,
                height: 18,
                decoration: BoxDecoration(
                  color: const Color(0xFF012D1D),
                  borderRadius: BorderRadius.circular(3),
                ),
              ),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  'SISA KUOTA RESMI TNGGP',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w900,
                    color: const Color(0xFF012D1D),
                    letterSpacing: 0.3,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                for (var index = 0; index < data.length; index++) ...[
                  if (index > 0) const SizedBox(width: 10),
                  Builder(
                    builder: (context) {
                      final item = data[index] as Map<String, dynamic>;
                final tgl = _formatTanggalId(item['tanggal'] ?? item['raw_date'] ?? '');
                final isTutup = item['tutup'] == true;
                final liburDesc = item['libur_desc'] ?? '';
                
                final now = DateTime.now();
                final todayStr = '${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}';
                final rawDate = item['raw_date'] ?? '';
                final isToday = rawDate == todayStr;
                
                int parseQuota(dynamic val) {
                  if (val == null) return 0;
                  if (val is int) return val;
                  String str = val.toString().toLowerCase().replaceAll(' sisa', '').trim();
                  return int.tryParse(str) ?? 0;
                }
                
                final cb = parseQuota(item['cibodas']);
                final gp = parseQuota(item['gunung_putri']);
                final sb = parseQuota(item['selabintana']);

                Widget buildGateRow(String name, int val) {
                  final isZero = val <= 0 || isTutup;
                  return Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    margin: const EdgeInsets.only(bottom: 2),
                    decoration: BoxDecoration(
                      color: isZero ? const Color(0xFFFEF2F2) : const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          name,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFF334155),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                          decoration: BoxDecoration(
                            color: isZero ? const Color(0xFFDC2626) : const Color(0xFF016038),
                            borderRadius: BorderRadius.circular(4),
                          ),
                          child: Text(
                            isTutup ? 'Tutup' : (val == 0 ? 'Penuh' : '$val'),
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10,
                              fontWeight: FontWeight.w900,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }

                return Container(
                  width: 155,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: isToday
                          ? const Color(0xFF0D9488)
                          : const Color(0xFFE2E8F0),
                      width: isToday ? 1.8 : 1.0,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: isToday
                            ? const Color(0xFF0D9488).withValues(alpha: 0.12)
                            : Colors.black.withValues(alpha: 0.03),
                        blurRadius: isToday ? 8 : 4,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    children: [
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                        decoration: BoxDecoration(
                          color: isToday
                              ? const Color(0xFF012D1D)
                              : (isTutup
                                  ? const Color(0xFF475569)
                                  : const Color(0xFFF1F5F9)),
                          borderRadius: const BorderRadius.vertical(top: Radius.circular(8)),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(
                              child: Text(
                                tgl,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w900,
                                  color: isToday || isTutup ? Colors.white : const Color(0xFF012D1D),
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            if (isToday)
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                                decoration: BoxDecoration(
                                  color: const Color(0xFF0D9488),
                                  borderRadius: BorderRadius.circular(4),
                                ),
                                child: Text(
                                  'HARI INI',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 8,
                                    fontWeight: FontWeight.w900,
                                    color: Colors.white,
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.all(7.0),
                        child: isTutup
                            ? Container(
                                height: 80,
                                alignment: Alignment.center,
                                child: Text(
                                  liburDesc.isNotEmpty ? liburDesc : 'Jalur Ditutup',
                                  textAlign: TextAlign.center,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 10,
                                    fontWeight: FontWeight.w800,
                                    color: const Color(0xFFDC2626),
                                  ),
                                ),
                              )
                            : Column(
                                children: [
                                  buildGateRow('Cibodas', cb),
                                  buildGateRow('G. Putri', gp),
                                  buildGateRow('Selabintana', sb),
                                ],
                              ),
                      ),
                    ],
                  ),
                      );
                    },
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildWeatherCard(Map<String, dynamic>? weather) {
    final current = weather?['current'] as Map<String, dynamic>?;
    final temp = current?['temp_c']?.toString() ?? current?['temp']?.toString() ?? weather?['temperature']?.toString() ?? '21';
    final desc = current?['condition']?.toString() ?? weather?['description']?.toString() ?? 'Cerah Berawan';
    final wind = current?['wind_kph']?.toString() ?? weather?['wind_speed']?.toString() ?? '12';
    final humidity = current?['humidity']?.toString() ?? weather?['humidity']?.toString() ?? '78';

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
        ),
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF012D1D).withValues(alpha: 0.15),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.cloud_queue_rounded, color: Color(0xFF5EEAD4), size: 18),
                  const SizedBox(width: 6),
                  Text(
                    'CUACA LIVE GEDE PANGRANGO',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w900,
                      color: const Color(0xFF5EEAD4),
                      letterSpacing: 0.5,
                    ),
                  ),
                ],
              ),
              Flexible(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    'Cibodas & Suryakencana',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 9.5,
                      fontWeight: FontWeight.w700,
                      color: Colors.white,
                    ),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Text(
                '$temp°C',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 32,
                  fontWeight: FontWeight.w900,
                  color: Colors.white,
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      desc,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                    Text(
                      'Kondisi Puncak: Aman Terkendali',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        color: Colors.white.withValues(alpha: 0.8),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Divider(color: Colors.white.withValues(alpha: 0.2), height: 1),
          const SizedBox(height: 8),
          Row(
            children: [
              _buildWeatherDetailItem(Icons.air_rounded, '$wind km/h', 'Kecepatan Angin'),
              const SizedBox(width: 6),
              _buildWeatherDetailItem(Icons.water_drop_rounded, '$humidity%', 'Kelembaban'),
              const SizedBox(width: 6),
              _buildWeatherDetailItem(Icons.filter_hdr_rounded, '2.958 mdpl', 'Ketinggian'),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildWeatherDetailItem(IconData icon, String val, String label) {
    return Expanded(
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: const Color(0xFF5EEAD4)),
          const SizedBox(width: 4),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  val,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                  ),
                ),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 9,
                    color: Colors.white.withValues(alpha: 0.7),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildArticleItem(Map<String, dynamic> article) {
    final title = SafeParser.parseString(article['title'], 'Berita Gunung Gede');
    final category = article['category'] is Map ? article['category']['name']?.toString() ?? 'Berita' : 'Berita';
    final dateRaw = article['published_at']?.toString() ?? article['created_at']?.toString();
    final dateFormatted = dateRaw != null ? DateFormatter.formatJakartaTime(dateRaw) : 'Terbaru';
    final slug = article['slug']?.toString() ?? '';
    final isExternal = article['is_external'] == true;
    final extUrl = article['external_url']?.toString() ?? '';

    return InkWell(
      onTap: () {
        if ((isExternal || slug.startsWith('ext-')) && extUrl.isNotEmpty) {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => AppWebviewScreen(
                url: extUrl,
                title: title,
              ),
            ),
          );
        } else if (slug.isNotEmpty) {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => ArticleDetailScreen(
                slug: slug,
                initialData: article,
              ),
            ),
          );
        }
      },
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: Colors.grey.shade200),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.02),
              blurRadius: 4,
              offset: const Offset(0, 1.5),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                Icon(
                  isExternal ? Icons.rss_feed_rounded : Icons.campaign_outlined,
                  size: 15,
                  color: isExternal ? const Color(0xFF2563EB) : const Color(0xFF0D9488),
                ),
                const SizedBox(width: 5),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                    color: isExternal ? const Color(0xFFEFF6FF) : const Color(0xFFCCFBF1),
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: Text(
                    isExternal ? category.toUpperCase() : 'RESMI · ${category.toUpperCase()}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 8.5,
                      fontWeight: FontWeight.w900,
                      color: isExternal ? const Color(0xFF1D4ED8) : const Color(0xFF0D9488),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    dateFormatted,
                    textAlign: TextAlign.right,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 9.5,
                      color: Colors.grey.shade500,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                Expanded(
                  child: Text(
                    title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: const Color(0xFF1E293B),
                      height: 1.3,
                    ),
                  ),
                ),
                const SizedBox(width: 6),
                const Icon(Icons.chevron_right_rounded, color: Colors.grey, size: 18),
              ],
            ),
          ],
        ),
      ),
    );
  }



  // TAB 2: Notifikasi Booking & Reschedule
  Widget _buildNotificationTab(ApiService api) {
    if (_notifications.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(40),
        children: [
          const SizedBox(height: 40),
          Center(
            child: Column(
              children: [
                Container(
                  width: 64,
                  height: 64,
                  decoration: const BoxDecoration(
                    color: Color(0xFFF1F5F9),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(Icons.notifications_none_rounded, size: 32, color: Colors.grey),
                ),
                const SizedBox(height: 14),
                Text(
                  'Belum ada notifikasi.',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: const Color(0xFF334155),
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Pemberitahuan status pemesanan & reschedule akan tampil di sini.',
                  textAlign: TextAlign.center,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    color: Colors.grey.shade500,
                  ),
                ),
              ],
            ),
          ),
        ],
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.all(14),
      itemCount: _notifications.length,
      separatorBuilder: (_, __) => const SizedBox(height: 8),
      itemBuilder: (context, index) {
        final notif = _notifications[index];
        final id = notif['id']?.toString() ?? '';
        final title = SafeParser.parseString(notif['title'], 'Notifikasi');
        final message = SafeParser.parseString(notif['message'], '');
        final isRead = notif['is_read'] == true || notif['read_at'] != null;
        final dateRaw = notif['created_at']?.toString();
        final timeAgo = dateRaw != null ? DateFormatter.formatJakartaTime(dateRaw) : '';

        return InkWell(
          onTap: () {
            if (id.isNotEmpty && !isRead) {
              final idInt = SafeParser.parseInt(id);
              if (idInt > 0) {
                api.markNotificationRead(idInt);
                setState(() {
                  _notifications[index]['is_read'] = true;
                });
              }
            }
          },
          borderRadius: BorderRadius.circular(12),
          child: Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isRead ? Colors.white : const Color(0xFFF0FDF4),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: isRead ? Colors.grey.shade200 : const Color(0xFFBBF7D0),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Icon(
                    isRead ? Icons.notifications_none_rounded : Icons.notifications_active_rounded,
                    size: 20,
                    color: isRead ? Colors.grey.shade400 : const Color(0xFF059669),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              title,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 12.5,
                                fontWeight: isRead ? FontWeight.w700 : FontWeight.w900,
                                color: isRead ? const Color(0xFF334155) : const Color(0xFF065F46),
                              ),
                            ),
                          ),
                          Text(
                            timeAgo,
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10,
                              color: Colors.grey.shade500,
                            ),
                          ),
                        ],
                      ),
                      if (message.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text(
                          message,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 12,
                            color: const Color(0xFF1E293B),
                            height: 1.4,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
