import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/api_config.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';

class RewardCenterScreen extends StatefulWidget {
  final int initialTabIndex;
  const RewardCenterScreen({super.key, this.initialTabIndex = 0});

  @override
  State<RewardCenterScreen> createState() => _RewardCenterScreenState();
}

class _RewardCenterScreenState extends State<RewardCenterScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;
  bool _isLoading = true;
  Map<String, dynamic>? _referralData;
  List<dynamic> _cashbackHistory = [];
  List<dynamic> _withdrawalHistory = [];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this, initialIndex: widget.initialTabIndex);
    _loadAllData();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadAllData() async {
    setState(() => _isLoading = true);
    final api = Provider.of<ApiService>(context, listen: false);

    final results = await Future.wait([
      api.fetchMyReferral(),
      api.fetchCashbackHistory(),
      api.fetchCashbackWithdrawals(),
      api.fetchProfile(),
    ]);

    if (mounted) {
      setState(() {
        _referralData = results[0] as Map<String, dynamic>?;
        _cashbackHistory = (results[1] as List<dynamic>?) ?? [];
        _withdrawalHistory = (results[2] as List<dynamic>?) ?? [];
        _isLoading = false;
      });
    }
  }

  String _formatRupiah(num value) {
    return value.toInt().toString().replaceAllMapped(
        RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.');
  }

  String _rewardLabel() {
    final type = _referralData?['reward_type'] ?? 'fixed';
    if (type == 'percentage') {
      final percent = SafeParser.parseDouble(_referralData?['reward_percent'], 5.0);
      final p = percent % 1 == 0
          ? percent.toInt().toString()
          : percent.toStringAsFixed(1);
      return '$p%';
    }
    final reward = SafeParser.parseDouble(_referralData?['reward_per_person'], 25000.0);
    return 'Rp ${_formatRupiah(reward)}';
  }

  String _rewardExpiryNote() {
    final months = SafeParser.parseInt(_referralData?['balance_expiry_months'], 0);
    if (months <= 0) return '';
    return 'Saldo reward berlaku $months bulan sejak cair';
  }

  void _copyCode(String code) {
    Clipboard.setData(ClipboardData(text: code));
    MountainSnackbar.success(context, 'Kode referral $code berhasil disalin!');
  }

  void _shareToWhatsApp(String code) {
    _showShareModal(context, code);
  }

  void _showShareModal(BuildContext context, String code) {
    final reward = _rewardLabel();
    final expiryNote = _rewardExpiryNote().isEmpty ? '' : ' (${_rewardExpiryNote()})';
    final text = 'Halo kawan pendaki! Pakai kode referral saya "$code" saat daftar di aplikasi Gede Booking '
        'dan dapatkan bonus reward $reward untuk pendakian Gunung Gede!$expiryNote 🏔️✨\n'
        'Download aplikasi di https://gedebooking.com';
    final shareUrl = 'https://gedebooking.com/ref/$code';

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return SingleChildScrollView(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 36,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                'Bagikan Kode Referral ke Media Sosial',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w900,
                  color: Colors.black87,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                'Pilih platform untuk mengajak kawan pendaki Anda:',
                style: GoogleFonts.hankenGrotesk(fontSize: 11.5, color: Colors.grey.shade600),
              ),
              const SizedBox(height: 20),
              GridView.count(
                crossAxisCount: 3,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisSpacing: 12,
                mainAxisSpacing: 12,
                childAspectRatio: 1.1,
                children: [
                  _shareTile('WhatsApp', Icons.chat_rounded, const Color(0xFF25D366), () async {
                    Navigator.pop(ctx);
                    final url = Uri.parse('https://wa.me/?text=${Uri.encodeComponent(text)}');
                    if (await canLaunchUrl(url)) await launchUrl(url, mode: LaunchMode.externalApplication);
                  }),
                  _shareTile('Telegram', Icons.send_rounded, const Color(0xFF0088CC), () async {
                    Navigator.pop(ctx);
                    final url = Uri.parse('https://t.me/share/url?url=${Uri.encodeComponent(shareUrl)}&text=${Uri.encodeComponent(text)}');
                    if (await canLaunchUrl(url)) await launchUrl(url, mode: LaunchMode.externalApplication);
                  }),
                  _shareTile('Facebook', Icons.facebook_rounded, const Color(0xFF1877F2), () async {
                    Navigator.pop(ctx);
                    final url = Uri.parse('https://www.facebook.com/sharer/sharer.php?u=${Uri.encodeComponent(shareUrl)}');
                    if (await canLaunchUrl(url)) await launchUrl(url, mode: LaunchMode.externalApplication);
                  }),
                  _shareTile('Twitter / X', Icons.tag_rounded, const Color(0xFF000000), () async {
                    Navigator.pop(ctx);
                    final url = Uri.parse('https://twitter.com/intent/tweet?text=${Uri.encodeComponent(text)}');
                    if (await canLaunchUrl(url)) await launchUrl(url, mode: LaunchMode.externalApplication);
                  }),
                  _shareTile('Instagram', Icons.camera_alt_rounded, const Color(0xFFE4405F), () async {
                    Navigator.pop(ctx);
                    Clipboard.setData(ClipboardData(text: text));
                    MountainSnackbar.success(context, 'Teks referral disalin! Buka Instagram & tempel di Story/DM');
                    final url = Uri.parse('instagram://app');
                    if (await canLaunchUrl(url)) await launchUrl(url, mode: LaunchMode.externalApplication);
                  }),
                  _shareTile('Salin Kode', Icons.copy_rounded, GedeTrekColors.primary, () {
                    Navigator.pop(ctx);
                    _copyCode(code);
                  }),
                ],
              ),
              const SizedBox(height: 10),
            ],
          ),
        ),
      );
    },
    );
  }

  Widget _shareTile(String label, IconData icon, Color color, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: color.withValues(alpha: 0.2)),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: color, size: 26),
            const SizedBox(height: 6),
            Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                fontWeight: FontWeight.bold,
                color: Colors.black87,
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: const Color(0xFF012D1D),
        foregroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        iconTheme: const IconThemeData(color: Colors.white),
        title: Text(
          'Pusat Reward & Saldo',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w900,
            color: Colors.white,
          ),
        ),
        centerTitle: true,
        bottom: TabBar(
          controller: _tabController,
          labelColor: const Color(0xFF34D399),
          unselectedLabelColor: Colors.white.withValues(alpha: 0.65),
          indicatorColor: const Color(0xFF34D399),
          indicatorWeight: 3,
          labelStyle: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w900),
          unselectedLabelStyle: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w600),
          tabs: const [
            Tab(
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.account_balance_wallet_rounded, size: 16),
                  SizedBox(width: 6),
                  Text('Cashback'),
                ],
              ),
            ),
            Tab(
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.card_giftcard_rounded, size: 16),
                  SizedBox(width: 6),
                  Text('Referral'),
                ],
              ),
            ),
            Tab(
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.account_balance_rounded, size: 16),
                  SizedBox(width: 6),
                  Text('Penarikan'),
                ],
              ),
            ),
          ],
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: GedeTrekColors.primary))
          : RefreshIndicator(
              onRefresh: _loadAllData,
              child: TabBarView(
                controller: _tabController,
                children: [
                  _buildCashbackTab(api),
                  _buildReferralTab(),
                  _buildWithdrawalTab(api),
                ],
              ),
            ),
    );
  }

  // ============================================================
  // TAB 1: CASHBACK BOOKING
  // ============================================================
  Widget _buildCashbackTab(ApiService api) {
    final balance = api.cashbackBalance;
    final percent = api.cashbackPercent;
    final formattedBalance = 'Rp ${balance.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}';

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Banner Card
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: GedeTrekColors.primary.withValues(alpha: 0.2),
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
                    Text(
                      'TOTAL SALDO CASHBACK BOOKING',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w900,
                        color: Colors.white.withValues(alpha: 0.8),
                        letterSpacing: 1,
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: Colors.amberAccent,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        '${percent > 0 ? percent.toStringAsFixed(0) : 2}% Active',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 10,
                          fontWeight: FontWeight.w900,
                          color: const Color(0xFF012D1D),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  formattedBalance,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 26,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Saldo ini otomatis memotong harga tiket saat pemesanan e-tiket berikutnya.',
                  style: GoogleFonts.hankenGrotesk(fontSize: 11.5, color: Colors.white.withValues(alpha: 0.8)),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          Text(
            'RIWAYAT MUTASI CASHBACK',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
              letterSpacing: 0.8,
            ),
          ),
          const SizedBox(height: 10),

          if (_cashbackHistory.isEmpty)
            _buildEmptyState('Belum Ada Mutasi Cashback', 'Dapatkan cashback otomatis setiap kali pembayaran e-tiket pendakian lunas!')
          else
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: _cashbackHistory.length,
              separatorBuilder: (_, __) => const Divider(height: 16),
              itemBuilder: (context, index) {
                final item = _cashbackHistory[index];
                final isEarn = item['type'] == 'earn';
                final amount = SafeParser.parseInt(item['amount']);
                final amountText = '${isEarn ? '+' : '-'} Rp ${amount.abs().toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}';

                return Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.03),
                        blurRadius: 8,
                        offset: const Offset(0, 3),
                      ),
                    ],
                    border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
                  ),
                  child: Row(
                    children: [
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 4),
                        child: Icon(
                          isEarn ? PhosphorIcons.arrowDownLeft() : PhosphorIcons.arrowUpRight(),
                          color: isEarn ? GedeTrekColors.success : GedeTrekColors.error,
                          size: 20,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item['description'] ?? 'Mutasi Saldo',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w800,
                                color: GedeTrekColors.textPrimary,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              item['created_at']?.toString() ?? '-',
                              style: GoogleFonts.hankenGrotesk(fontSize: 10.5, color: GedeTrekColors.outline),
                            ),
                            if (item['expires_at'] != null)
                              Text(
                                'Berlaku s/d ${(item['expires_at'] as String).replaceAll('T', ' ').split('.').first}',
                                style: GoogleFonts.hankenGrotesk(fontSize: 10, color: const Color(0xFF0EA5E9)),
                              ),
                          ],
                        ),
                      ),
                      Text(
                        amountText,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w900,
                          color: isEarn ? GedeTrekColors.success : GedeTrekColors.error,
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
        ],
      ),
    );
  }

  // ============================================================
  // TAB 2: PROGRAM REFERRAL (AJAK TEMAN)
  // ============================================================
  Widget _buildReferralTab() {
    final code = _referralData?['referral_code'] ?? 'GEDE-REF';
    final totalReferred = _referralData?['total_referred'] ?? 0;
    final totalEarned = _referralData?['total_earned'] ?? 0;
    final rawList = _referralData?['referred_friends'] as List? ?? [];

    final rewardLabel = _rewardLabel();
    final rewardFormatted = rewardLabel;
    final rewardBannerTitle = _referralData?['reward_type'] == 'percentage'
        ? 'Ajak Teman, Dapatkan $rewardFormatted Dari Bookingnya!'
        : 'Ajak Teman Mendaki, Dapatkan $rewardFormatted!';
    final rewardBannerSub = _referralData?['reward_type'] == 'percentage'
        ? 'Setiap teman yang mendaftar & melunasi booking pertamanya, Anda mendapat $rewardFormatted dari total pembayarannya!'
        : 'Setiap teman yang mendaftar & melunasi booking pertamanya, Anda mendapat saldo $rewardFormatted!';

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Banner Card
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: GedeTrekColors.primary.withValues(alpha: 0.2),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(100),
                        ),
                        child: Text(
                          'PROGRAM REFERRAL PENDAKI',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10,
                            fontWeight: FontWeight.w900,
                            color: Colors.white,
                            letterSpacing: 1,
                          ),
                        ),
                      ),
                      const SizedBox(height: 10),
                      Text(
                        rewardBannerTitle,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 17,
                          fontWeight: FontWeight.w900,
                          color: Colors.white,
                          height: 1.2,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        rewardBannerSub,
                        style: GoogleFonts.hankenGrotesk(fontSize: 11.5, color: Colors.white70),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                const Icon(Icons.card_giftcard_rounded, size: 52, color: Color(0xFFCCFBF1)),
              ],
            ),
          ),
          const SizedBox(height: 16),

          // Code Card
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.04),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'KODE REFERRAL UNIK ANDA',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.primary,
                  ),
                ),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  decoration: BoxDecoration(
                    color: GedeTrekColors.primaryContainer,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: GedeTrekColors.secondary.withValues(alpha: 0.3)),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          code,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 20,
                            fontWeight: FontWeight.w900,
                            color: GedeTrekColors.primary,
                            letterSpacing: 2,
                          ),
                        ),
                      ),
                      InkWell(
                        onTap: () => _copyCode(code),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primary,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            'Salin',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 12,
                              fontWeight: FontWeight.bold,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                ElevatedButton.icon(
                  onPressed: () => _shareToWhatsApp(code),
                  icon: const Icon(Icons.share_rounded, size: 18, color: Colors.white),
                  label: Text(
                    'Bagikan ke WhatsApp',
                    style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, color: Colors.white),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF25D366),
                    minimumSize: const Size(double.infinity, 44),
                    shape: const StadiumBorder(),
                  ),
                ),
                if (_rewardExpiryNote().isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      const Icon(Icons.timer_outlined, size: 14, color: Color(0xFF0EA5E9)),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          _rewardExpiryNote(),
                          style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: const Color(0xFF0EA5E9)),
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),

          // Stats Grid
          Row(
            children: [
              Expanded(
                child: _statBox('Teman Diajak', '$totalReferred Orang', Icons.people_outline_rounded, GedeTrekColors.secondary),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _statBox(
                  'Bonus Referral',
                  'Rp ${totalEarned.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.')}',
                  Icons.account_balance_wallet_outlined,
                  GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Downline list
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.04),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'DAFTAR TEMAN DIAJAK (${rawList.length})',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w900,
                        color: GedeTrekColors.primary,
                        letterSpacing: 0.8,
                      ),
                    ),
                    Icon(Icons.people_alt_rounded, size: 16, color: GedeTrekColors.primary),
                  ],
                ),
                const SizedBox(height: 12),
                if (rawList.isEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    child: Center(
                      child: Column(
                        children: [
                          Icon(Icons.person_add_disabled_rounded, size: 36, color: Colors.grey.shade300),
                          const SizedBox(height: 8),
                          Text(
                            'Belum ada teman bergabung',
                            style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.grey),
                          ),
                          Text(
                            'Bagikan kode referral Anda ke WhatsApp sekarang!',
                            style: GoogleFonts.hankenGrotesk(fontSize: 10.5, color: Colors.grey.shade500),
                          ),
                        ],
                      ),
                    ),
                  )
                else
                  ...rawList.map((f) {
                    final friend = f as Map<String, dynamic>;
                    final name = friend['name'] ?? 'Pendaki';
                    final joinedAt = friend['joined_at'] ?? '-';
                    final status = friend['status'] ?? 'PENDING';
                    final isUnlocked = friend['is_unlocked'] == true;
                    final rewardAmount = friend['reward_amount'] ?? 0;

                    return Container(
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: isUnlocked ? GedeTrekColors.primaryContainer.withValues(alpha: 0.5) : Colors.grey.shade50,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: isUnlocked ? GedeTrekColors.secondary.withValues(alpha: 0.3) : Colors.grey.shade200,
                        ),
                      ),
                      child: Row(
                        children: [
                          CircleAvatar(
                            radius: 18,
                            backgroundColor: isUnlocked ? GedeTrekColors.primary : Colors.grey.shade300,
                            child: Text(
                              name.isNotEmpty ? name[0].toUpperCase() : 'P',
                              style: GoogleFonts.hankenGrotesk(
                                fontWeight: FontWeight.bold,
                                color: isUnlocked ? Colors.white : Colors.grey.shade700,
                                fontSize: 13,
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  name,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w800,
                                    color: Colors.black87,
                                  ),
                                ),
                                Text(
                                  'Bergabung: $joinedAt',
                                  style: GoogleFonts.hankenGrotesk(fontSize: 10.5, color: Colors.grey.shade600),
                                ),
                                if (friend['expires_at'] != null)
                                  Text(
                                    'Bonus berlaku s/d ${(friend['expires_at'] as String).replaceAll('T', ' ').split('.').first}',
                                    style: GoogleFonts.hankenGrotesk(fontSize: 10, color: const Color(0xFF0EA5E9)),
                                  ),
                              ],
                            ),
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                decoration: BoxDecoration(
                                  color: isUnlocked ? GedeTrekColors.success : GedeTrekColors.warning,
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  status,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 9.5,
                                    fontWeight: FontWeight.w900,
                                    color: Colors.white,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                isUnlocked ? '+Rp ${rewardAmount.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.')}' : 'Menunggu',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w900,
                                  color: isUnlocked ? GedeTrekColors.success : Colors.grey,
                                ),
                              ),
                            ],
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

  // ============================================================
  // TAB 3: PENARIKAN & MUTASI BANK
  // ============================================================
  Widget _buildWithdrawalTab(ApiService api) {
    final balance = api.cashbackBalance;
    final minFormatted = 'Rp ${api.cashbackMinWithdrawal.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}';
    final formattedBalance = 'Rp ${balance.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}';

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Balance & Withdrawal action banner
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: GedeTrekColors.primary.withValues(alpha: 0.2),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'SALDO TERKUMPUL SIAP DICAIRKAN',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w900,
                    color: Colors.white.withValues(alpha: 0.8),
                    letterSpacing: 1,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  formattedBalance,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 26,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Min. pencairan dana ke bank: $minFormatted',
                  style: GoogleFonts.hankenGrotesk(fontSize: 11, color: Colors.white.withValues(alpha: 0.8)),
                ),
                const SizedBox(height: 16),
                ElevatedButton.icon(
                  onPressed: () {
                    if (balance < api.cashbackMinWithdrawal) {
                      MountainSnackbar.warning(context, 'Saldo belum mencapai minimal pencairan $minFormatted');
                      return;
                    }
                    _showWithdrawalBottomSheet(context, api);
                  },
                  icon: Icon(PhosphorIcons.bank(), size: 16),
                  label: Text(
                    'Cairkan Saldo ke Rekening Bank',
                    style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w800),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.amberAccent,
                    foregroundColor: const Color(0xFF012D1D),
                    elevation: 0,
                    minimumSize: const Size(double.infinity, 44),
                    shape: const StadiumBorder(),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          Text(
            'RIWAYAT PENARIKAN DANA DARI ADMIN',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
              letterSpacing: 0.8,
            ),
          ),
          const SizedBox(height: 10),

          if (_withdrawalHistory.isEmpty)
            _buildEmptyState('Belum Ada Pengajuan Pencairan', 'Saldo Anda dapat dicairkan langsung ke rekening bank kapan saja!')
          else
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: _withdrawalHistory.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final w = _withdrawalHistory[index];
                final status = w['status'] ?? 'pending';
                final amount = SafeParser.parseInt(w['amount']);
                final amountFormatted = 'Rp ${amount.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (Match m) => '${m[1]}.')}';

                Color statusColor = Colors.white;
                Color statusBg = GedeTrekColors.warning;
                String statusText = 'PENDING';

                if (status == 'approved') {
                  statusBg = GedeTrekColors.success;
                  statusText = 'DISETUJUI';
                } else if (status == 'rejected') {
                  statusBg = GedeTrekColors.error;
                  statusText = 'DITOLAK';
                }

                return Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.grey.shade200),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.02),
                        blurRadius: 6,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            amountFormatted,
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 15,
                              fontWeight: FontWeight.w900,
                              color: GedeTrekColors.textPrimary,
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: statusBg,
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              statusText,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 10,
                                fontWeight: FontWeight.w900,
                                color: statusColor,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Text(
                        '${w['bank_name']} - ${w['account_number']} (a.n. ${w['account_name']})',
                        style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w600, color: GedeTrekColors.textSecondary),
                      ),
                      const SizedBox(height: 4),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            w['created_at']?.toString() ?? '-',
                            style: GoogleFonts.hankenGrotesk(fontSize: 10.5, color: GedeTrekColors.outline),
                          ),
                          if (status == 'approved' && w['proof_of_transfer'] != null)
                            GestureDetector(
                              onTap: () {
                                final url = '${ApiConfig.baseUrl.replaceAll('/api/v1', '')}/storage/${w['proof_of_transfer']}';
                                launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
                              },
                              child: Text(
                                'Lihat Bukti Transfer',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w800,
                                  color: GedeTrekColors.primary,
                                  decoration: TextDecoration.underline,
                                ),
                              ),
                            ),
                        ],
                      ),
                    ],
                  ),
                );
              },
            ),
        ],
      ),
    );
  }

  void _showWithdrawalBottomSheet(BuildContext context, ApiService api) {
    final profile = api.userProfile ?? {};
    final savedBank = profile['bank_name']?.toString() ?? profile['bank']?.toString() ?? '';
    final savedAccountNum = profile['bank_account']?.toString() ?? profile['account_number']?.toString() ?? '';
    final savedAccountName = profile['bank_account_name']?.toString() ?? profile['account_name']?.toString() ?? api.userName;

    final bankController = TextEditingController(text: savedBank);
    final accountNumberController = TextEditingController(text: savedAccountNum);
    final accountNameController = TextEditingController(text: savedAccountName);
    final amountController = TextEditingController(
      text: (api.cashbackBalance >= api.cashbackMinWithdrawal ? api.cashbackBalance : 50000).toString(),
    );
    final otpController = TextEditingController();

    int currentStep = 1;
    bool isSubmitting = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            return SingleChildScrollView(
              child: Padding(
                padding: EdgeInsets.only(
                  bottom: MediaQuery.of(ctx).viewInsets.bottom + 20,
                  top: 20,
                  left: 20,
                  right: 20,
                ),
                child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(
                    child: Container(
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: Colors.grey.shade300,
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Icon(PhosphorIcons.bank(), color: GedeTrekColors.primary, size: 22),
                      const SizedBox(width: 8),
                      Text(
                        currentStep == 1 ? 'Pencairan Saldo ke Bank' : 'Verifikasi OTP Pencairan',
                        style: GoogleFonts.hankenGrotesk(fontSize: 16, fontWeight: FontWeight.w900),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  if (currentStep == 1) ...[
                    TextField(
                      controller: bankController,
                      decoration: InputDecoration(
                        labelText: 'Nama Bank / E-Wallet (BCA, Mandiri, DANA, OVO)',
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: accountNumberController,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: 'Nomor Rekening / No. HP E-Wallet',
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: accountNameController,
                      decoration: InputDecoration(
                        labelText: 'Nama Pemilik Rekening',
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: amountController,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: 'Nominal Pencairan (Rp)',
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                      ),
                    ),
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: isSubmitting
                            ? null
                            : () async {
                                final bank = bankController.text.trim();
                                final accNum = accountNumberController.text.trim();
                                final accName = accountNameController.text.trim();
                                final amountStr = amountController.text.trim();
                                final amt = int.tryParse(amountStr) ?? 0;

                                if (bank.isEmpty || accNum.isEmpty || accName.isEmpty) {
                                  MountainSnackbar.error(context, 'Harap lengkapi semua data rekening');
                                  return;
                                }
                                if (amt < api.cashbackMinWithdrawal) {
                                  MountainSnackbar.error(context, 'Minimal pencairan Rp ${api.cashbackMinWithdrawal}');
                                  return;
                                }
                                if (amt > api.cashbackBalance) {
                                  MountainSnackbar.error(context, 'Nominal melebihi saldo cashback Anda');
                                  return;
                                }

                                setModalState(() => isSubmitting = true);
                                final res = await api.requestCashbackOtp(amount: amt);
                                setModalState(() => isSubmitting = false);

                                if (!context.mounted) return;
                                if (res['success'] == true) {
                                  setModalState(() => currentStep = 2);
                                  MountainSnackbar.success(context, res['message'] ?? 'Kode OTP dikirim!');
                                } else {
                                  MountainSnackbar.error(context, res['message'] ?? 'Gagal mengirim OTP');
                                }
                              },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: GedeTrekColors.primary,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: const StadiumBorder(),
                        ),
                        child: isSubmitting
                            ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
                            : Text('Lanjut & Kirim Kode OTP', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, fontSize: 14)),
                      ),
                    ),
                  ] else ...[
                    Text('Kode OTP 6 Digit dikirim ke WhatsApp', style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 6),
                    TextField(
                      controller: otpController,
                      keyboardType: TextInputType.number,
                      maxLength: 6,
                      style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.bold, letterSpacing: 6),
                      textAlign: TextAlign.center,
                      decoration: InputDecoration(
                        hintText: '000000',
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                        counterText: '',
                      ),
                    ),
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: isSubmitting
                            ? null
                            : () async {
                                final otp = otpController.text.trim();
                                if (otp.length != 6) {
                                  MountainSnackbar.error(context, 'Masukkan 6 digit kode OTP');
                                  return;
                                }

                                setModalState(() => isSubmitting = true);
                                final res = await api.requestCashbackWithdrawal(
                                  bankName: bankController.text.trim(),
                                  accountNumber: accountNumberController.text.trim(),
                                  accountName: accountNameController.text.trim(),
                                  amount: int.tryParse(amountController.text.trim()) ?? 0,
                                  otp: otp,
                                );
                                setModalState(() => isSubmitting = false);

                                if (!context.mounted) return;
                                if (res['success'] == true) {
                                  if (context.mounted) Navigator.pop(ctx);
                                  _loadAllData();
                                  MountainSnackbar.success(context, res['message'] ?? 'Pengajuan pencairan berhasil dikirim!');
                                } else {
                                  MountainSnackbar.error(context, res['message'] ?? 'Pencairan gagal');
                                }
                              },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: GedeTrekColors.primary,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: const StadiumBorder(),
                        ),
                        child: isSubmitting
                            ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
                            : Text('Konfirmasi & Kirim Pengajuan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, fontSize: 14)),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          );
        },
      );
      },
    );
  }

  Widget _statBox(String label, String val, IconData icon, Color color) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: GedeTrekColors.primary, size: 24),
          const SizedBox(height: 10),
          Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary, fontWeight: FontWeight.w600)),
          const SizedBox(height: 2),
          Text(
            val,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 15,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyState(String title, String subtitle) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey.shade200),
      ),
      child: Column(
        children: [
          Icon(PhosphorIcons.coins(), size: 44, color: Colors.grey.shade300),
          const SizedBox(height: 10),
          Text(title, style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.bold, color: GedeTrekColors.textPrimary)),
          const SizedBox(height: 4),
          Text(subtitle, textAlign: TextAlign.center, style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.outline)),
        ],
      ),
    );
  }
}
