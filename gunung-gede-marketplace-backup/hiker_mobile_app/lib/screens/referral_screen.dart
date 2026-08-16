import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';

class ReferralScreen extends StatefulWidget {
  const ReferralScreen({super.key});

  @override
  State<ReferralScreen> createState() => _ReferralScreenState();
}

class _ReferralScreenState extends State<ReferralScreen> {
  Map<String, dynamic>? _referralData;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadReferral();
  }

  Future<void> _loadReferral() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchMyReferral();
    if (mounted) {
      setState(() {
        _referralData = data;
        _isLoading = false;
      });
    }
  }

  void _copyCode(String code) {
    Clipboard.setData(ClipboardData(text: code));
    MountainSnackbar.success(context, 'Kode referral "$code" berhasil disalin!');
  }

  void _shareToWhatsApp(String code) {
    _showShareModal(context, code);
  }

  void _showShareModal(BuildContext context, String code) {
    // Bangun teks reward dinamis sesuai konfigurasi admin
    final config = (_referralData?['config'] as Map<String, dynamic>?) ?? {};
    final rewardType = config['reward_type']?.toString() ?? 'fixed';
    final rewardPercent = SafeParser.parseInt(config['reward_percent'], 5);
    final rewardFixed = SafeParser.parseInt(config['reward_per_person'], 25000);
    final rewardLabel = rewardType == 'percentage'
        ? 'bonus cashback $rewardPercent%'
        : 'cashback bonus Rp ${rewardFixed.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]}.')}';

    final text = 'Halo kawan pendaki! Pakai kode referral saya "$code" saat daftar di aplikasi Gede Booking '
        'dan dapatkan $rewardLabel untuk pendakian Gunung Gede! 🏔️✨\n'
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
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          'Program Referral & Cashback',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.black87,
          ),
        ),
        centerTitle: true,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: GedeTrekColors.primary))
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildBannerCard(),
                  const SizedBox(height: 16),
                  _buildCodeCard(),
                  const SizedBox(height: 16),
                  _buildStatsGrid(),
                  const SizedBox(height: 16),
                  _buildReferredFriendsSection(),
                  const SizedBox(height: 20),
                  _buildStepsGuide(),
                  const SizedBox(height: 30),
                ],
              ),
            ),
    );
  }

  Widget _buildBannerCard() {
    return Container(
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
                    'REWARD PENDAKI',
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
                  'Ajak Teman Mendaki, Dapatkan Rp 25.000!',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 17,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                    height: 1.2,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Setiap kawan yang mendaftar & mendaki dengan kode Anda, kalian berdua sama-sama dapat saldo bonus.',
                  style: GoogleFonts.hankenGrotesk(fontSize: 11.5, color: Colors.white70),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          const Icon(Icons.card_giftcard_rounded, size: 54, color: Color(0xFFCCFBF1)),
        ],
      ),
    );
  }

  Widget _buildCodeCard() {
    final code = _referralData?['referral_code'] ?? 'GEDE-REF';
    return Container(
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
              letterSpacing: 1,
            ),
          ),
          const SizedBox(height: 12),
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
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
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
              backgroundColor: const Color(0xFF25D366), // WA Green
              minimumSize: const Size(double.infinity, 44),
              shape: const StadiumBorder(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatsGrid() {
    final totalReferred = _referralData?['total_referred'] ?? 0;
    final totalEarned = _referralData?['total_earned'] ?? 0;

    return Row(
      children: [
        Expanded(
          child: _statBox(
            'Teman Diajak',
            '$totalReferred Orang',
            Icons.people_outline_rounded,
            GedeTrekColors.secondary,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _statBox(
            'Total Cashback',
            'Rp ${totalEarned.toString().replaceAllMapped(RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'), (m) => '${m[1]}.')}',
            Icons.account_balance_wallet_outlined,
            GedeTrekColors.primary,
          ),
        ),
      ],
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
              fontSize: 16,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildReferredFriendsSection() {
    final rawList = _referralData?['referred_friends'] as List? ?? [];

    return Container(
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
    );
  }

  Widget _buildStepsGuide() {
    return Container(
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
            'CARA KERJA REFERRAL',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.primary,
              letterSpacing: 1,
            ),
          ),
          const SizedBox(height: 14),
          _stepRow('1', 'Bagikan kode referral Anda ke kawan pendaki.'),
          _stepRow('2', 'Teman mendaftar akun di Gede Booking menggunakan kode Anda.'),
          _stepRow('3', 'Saat teman menyelesaikan pendakian pertama, saldo Rp 25.000 otomatis masuk ke dompet Anda!'),
        ],
      ),
    );
  }

  Widget _stepRow(String num, String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 24,
            height: 24,
            alignment: Alignment.center,
            decoration: const BoxDecoration(
              color: GedeTrekColors.primaryContainer,
              shape: BoxShape.circle,
            ),
            child: Text(
              num,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                fontWeight: FontWeight.w900,
                color: GedeTrekColors.primary,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              text,
              style: GoogleFonts.hankenGrotesk(fontSize: 12.5, color: Colors.black87, height: 1.3),
            ),
          ),
        ],
      ),
    );
  }
}
