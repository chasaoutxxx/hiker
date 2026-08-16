import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:flutter/services.dart';
import '../core/icons/icons.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/app_background.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';
import 'edit_profile_screen.dart';
import 'notification_screen.dart';
import 'basecamp_tracking_screen.dart';
import 'wishlist_screen.dart';
import 'my_tickets_screen.dart';
import 'onboarding_screen.dart';
import 'reward_center_screen.dart';
import 'login_screen.dart';
import '../features/achievements/screens/achievement_screen.dart';

class HikerProfileScreen extends StatelessWidget {
  const HikerProfileScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final api = context.read<ApiService>();
    // Prime the contacts cache in the background for instant Hubungi CS click
    api.fetchContacts();

    return AppBackground(
      type: BackgroundType.sky,
      showPattern: false,
      opacity: 0,
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(
          title: Text(
            'Pengaturan',
            style: GoogleFonts.hankenGrotesk(
              fontWeight: FontWeight.w800,
              fontSize: 18,
              color: GedeTrekColors.onSurface,
            ),
          ),
          centerTitle: true,
          backgroundColor: Colors.white,
          elevation: 0,
          scrolledUnderElevation: 0,
        ),
        body: const _SettingsMenu(),
      ),
    );
  }
}

class _SettingsMenu extends StatefulWidget {
  const _SettingsMenu();

  @override
  State<_SettingsMenu> createState() => _SettingsMenuState();
}

class _SettingsMenuState extends State<_SettingsMenu> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final api = Provider.of<ApiService>(context, listen: false);
      api.fetchCashback();
      api.fetchProfile();
    });
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final profile = api.userProfile ?? {};

    if (!api.isLoggedIn) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              PhosphorIcon(PhosphorIconsRegular.userCircle, size: 64, color: GedeTrekColors.outlineVariant),
              const SizedBox(height: 16),
              Text(
                'Masuk untuk Pengaturan',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.onSurface,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 8),
              Text(
                'Akses profil, wishlist, notifikasi, dan fitur lainnya.',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 14,
                  color: GedeTrekColors.onSurfaceVariant,
                ),
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: ElevatedButton(
                  onPressed: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const LoginScreen()),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: GedeTrekColors.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                  child: const Text('Masuk / Daftar'),
                ),
              ),
            ],
          ),
        ),
      );
    }

    final roleVal = profile['role'];
    final roleName = (roleVal is Map) ? roleVal['name'] : (roleVal is String ? roleVal : profile['role_name']);
    final isBasecamp = roleName == 'admin_basecamp' ||
                       profile['email']?.toString().contains('basecamp') == true ||
                       profile['email']?.toString().contains('owner') == true ||
                       profile['email']?.toString().contains('admin') == true;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          _buildProfileHeaderCard(api, context),
          const SizedBox(height: 12),
          _buildStatsCard(api),
          const SizedBox(height: 12),

          if (isBasecamp && api.liveTrackingEnabled) ...[
            _buildMenuSectionHeader('Basecamp & Ranger'),
            _buildMenuSectionCard([
              _menuItem(
                icon: Icons.track_changes_rounded,
                label: 'Monitor Live Tracking',
                subtitle: 'Pantau koordinat GPS pendaki aktif secara real-time',
                onTap: () {
                  Navigator.push(context, MaterialPageRoute(builder: (_) => const BasecampTrackingScreen()));
                },
                showDivider: false,
              ),
            ]),
            const SizedBox(height: 12),
          ],

          _buildMenuSectionHeader('Akun & Aktivitas'),
          _buildMenuSectionCard([
            _menuItem(
              icon: Icons.person_rounded,
              label: 'Profil Saya',
              subtitle: 'Kelola data diri dan kontak darurat',
              onTap: () async {
                final res = await Navigator.push(context, MaterialPageRoute(builder: (_) => EditProfileScreen(api: api, profile: profile)));
                if (res == true) {
                  api.fetchProfile();
                }
              },
            ),
            _menuItem(
              icon: Icons.receipt_long_rounded,
              label: 'Riwayat Booking',
              subtitle: 'Lihat histori pemesanan Anda',
              onTap: () {
                Navigator.push(context, MaterialPageRoute(builder: (_) => const MyTicketsScreen()));
              },
            ),
            _menuItem(
              icon: Icons.favorite_rounded,
              label: 'Wishlist',
              subtitle: 'Basecamp favorit Anda',
              onTap: () {
                Navigator.push(context, MaterialPageRoute(builder: (_) => const WishlistScreen()));
              },
            ),
            _menuItem(
              icon: Icons.notifications_rounded,
              label: 'Notifikasi',
              subtitle: 'Pemberitahuan dan pengumuman',
              onTap: () {
                Navigator.push(context, MaterialPageRoute(builder: (_) => const NotificationScreen()));
              },
              showDivider: false,
            ),
          ]),

          _buildMenuSectionHeader('Eksplorasi & Bantuan'),
          _buildMenuSectionCard([
            _menuItem(
              icon: Icons.card_giftcard_rounded,
              label: 'Pusat Reward & Saldo',
              subtitle: 'Kelola saldo cashback, komisi referral & pencairan',
              onTap: () {
                Navigator.push(context, MaterialPageRoute(builder: (_) => RewardCenterScreen()));
              },
            ),
            _menuItem(
              icon: Icons.emoji_events_rounded,
              label: 'Pencapaian',
              subtitle: 'Lencana badge & statistik pendakianmu',
              onTap: () {
                Navigator.push(context, MaterialPageRoute(builder: (_) => const AchievementScreen()));
              },
            ),
            _menuItem(
              icon: Icons.chat_rounded,
              label: 'Hubungi CS',
              subtitle: 'Chat WhatsApp dengan customer service',
              onTap: () async {
                HapticFeedback.mediumImpact();
                if (api.cachedContacts.isNotEmpty) {
                  _showCsDialog(context, api.cachedContacts);
                  api.fetchContacts(); // Silent refresh in background
                  return;
                }

                showDialog(
                  context: context,
                  barrierDismissible: false,
                  builder: (ctx) => const Center(
                    child: CircularProgressIndicator(
                      valueColor: AlwaysStoppedAnimation<Color>(GedeTrekColors.primary),
                    ),
                  ),
                );

                try {
                  final contacts = await api.fetchContacts();
                  if (!context.mounted) return;
                  Navigator.pop(context); // Dismiss loading

                  if (contacts.isEmpty) {
                    MountainSnackbar.info(context, 'Nomor CS tidak tersedia');
                    return;
                  }
                  _showCsDialog(context, contacts);
                } catch (_) {
                  if (context.mounted) {
                    Navigator.pop(context); // Dismiss loading
                    MountainSnackbar.error(context, 'Gagal memuat kontak CS');
                  }
                }
              },
              showDivider: false,
            ),
          ]),

          const SizedBox(height: 20),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: OutlinedButton.icon(
              onPressed: () => _showLogoutConfirmation(context, api),
              icon: const Icon(Icons.logout_rounded, size: 18, color: GedeTrekColors.error),
              label: Text(
                'Keluar',
                style: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                  color: GedeTrekColors.error,
                ),
              ),
              style: OutlinedButton.styleFrom(
                side: BorderSide(color: GedeTrekColors.error.withValues(alpha: 0.3)),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              ),
            ),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  Widget _buildProfileHeaderCard(ApiService api, BuildContext context) {
    final profile = api.userProfile ?? {};
    final name = profile['name'] ?? 'Pendaki';
    final email = profile['email'] ?? '-';
    final gender = (profile['gender'] ?? 'L').toString().toUpperCase();
    final avatarAsset = (gender == 'P') ? AppAvatars.pendakiWanita : AppAvatars.pendakiPria;

    final balance = api.cashbackBalance;
    final formattedBalance = 'Rp ${balance.toString().replaceAllMapped(RegExp(r"(\d{1,3})(?=(\d{3})+(?!\d))"), (m) => "${m[1]}.")}';

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
        border: Border.all(color: Colors.grey.shade200),
      ),
      clipBehavior: Clip.antiAlias,
      child: Container(
        width: double.infinity,
        height: 160,
        decoration: const BoxDecoration(
          image: DecorationImage(
            image: AssetImage('assets/backgrounds/gede_bg.png'),
            fit: BoxFit.cover,
          ),
        ),
        child: Container(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [Colors.black.withValues(alpha: 0.1), Colors.black.withValues(alpha: 0.75)],
            ),
          ),
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(color: Colors.white, width: 2),
                      color: GedeTrekColors.surfaceContainerLow,
                    ),
                    child: ClipOval(
                      child: avatarAsset.endsWith('.svg')
                          ? SvgPicture.asset(
                              avatarAsset,
                              fit: BoxFit.cover,
                              placeholderBuilder: (context) => const Icon(Icons.person_rounded, color: Colors.white70),
                            )
                          : Image.asset(
                              avatarAsset,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) => const Icon(Icons.person_rounded, color: Colors.white70),
                            ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          name,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 18,
                            fontWeight: FontWeight.w900,
                            color: Colors.white,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        Text(
                          email,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 13,
                            color: Colors.white70,
                            fontWeight: FontWeight.w500,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const Spacer(),
              // Cashback row integrated into header
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.account_balance_wallet_rounded, color: Colors.amberAccent, size: 20),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text('SALDO CASHBACK', style: GoogleFonts.hankenGrotesk(fontSize: 9, fontWeight: FontWeight.w800, color: Colors.white70, letterSpacing: 0.8)),
                          Text(formattedBalance, style: GoogleFonts.hankenGrotesk(fontSize: 16, fontWeight: FontWeight.w900, color: Colors.white)),
                        ],
                      ),
                    ),
                    ElevatedButton(
                      onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => RewardCenterScreen(initialTabIndex: 0))),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.amberAccent,
                        foregroundColor: const Color(0xFF012D1D),
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        minimumSize: const Size(0, 32),
                        shape: const StadiumBorder(),
                        elevation: 0,
                      ),
                      child: Text('Detail', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800)),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _statsItem(IconData icon, String count, String label, {Color color = Colors.white}) {
    return Expanded(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, color: color.withValues(alpha: 0.85), size: 16),
              const SizedBox(width: 4),
              Text(
                count,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 18,
                  fontWeight: FontWeight.w900,
                  color: color,
                ),
              ),
            ],
          ),
          const SizedBox(height: 1),
          Text(
            label,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: color.withValues(alpha: 0.7),
            ),
          ),
        ],
      ),
    );
  }



  Widget _buildStatsCard(ApiService api) {
    final total = api.bookings.length;
    final pending = api.pendingBookings.length;
    final confirmed = api.activeBookings.length;
    final completed = api.completedBookings.length;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(vertical: 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Row(
        children: [
          _statsItem(Icons.explore_rounded, '$total', 'Total', color: GedeTrekColors.textPrimary),
          _statsItem(Icons.backpack_rounded, '$pending', 'Pending', color: GedeTrekColors.textPrimary),
          _statsItem(Icons.directions_walk_rounded, '$confirmed', 'Aktif', color: GedeTrekColors.textPrimary),
          _statsItem(Icons.terrain_rounded, '$completed', 'Selesai', color: GedeTrekColors.textPrimary),
        ],
      ),
    );
  }

  Widget _buildMenuSectionHeader(String title) {
    return Padding(
      padding: const EdgeInsets.only(left: 4, top: 12, bottom: 6),
      child: Align(alignment: Alignment.centerLeft, child: Text(title.toUpperCase(), style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: GedeTrekColors.primary, letterSpacing: 0.8))),
    );
  }

  Widget _buildMenuSectionCard(List<Widget> children) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white, 
        borderRadius: BorderRadius.circular(8), 
        border: Border.all(color: Colors.grey.shade100),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(children: children),
    );
  }

  Widget _menuItem({required IconData icon, required String label, required String subtitle, required VoidCallback onTap, bool showDivider = true}) {
    return Column(
      children: [
        ListTile(
          dense: true,
          leading: Icon(icon, color: GedeTrekColors.primary, size: 24),
          title: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w800, color: GedeTrekColors.textPrimary)),
          subtitle: Text(subtitle, style: GoogleFonts.hankenGrotesk(fontSize: 10.5, fontWeight: FontWeight.w500, color: GedeTrekColors.textSecondary)),
           trailing: Icon(Icons.chevron_right_rounded, color: GedeTrekColors.outline, size: 16),
          onTap: onTap,
        ),
        if (showDivider) Divider(height: 1, indent: 16, endIndent: 16, color: GedeTrekColors.surfaceContainerLow),
      ],
    );
  }

  void _showLogoutConfirmation(BuildContext context, ApiService api) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Keluar Akun', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold)),
        content: Text('Apakah Anda yakin ingin keluar?', style: GoogleFonts.hankenGrotesk()),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')),
          TextButton(
            onPressed: () async {
              Navigator.pop(ctx);
              await api.logout();
              if (context.mounted) Navigator.pushAndRemoveUntil(context, MaterialPageRoute(builder: (_) => const OnboardingScreen()), (route) => false);
            },
            child: const Text('Keluar', style: TextStyle(color: GedeTrekColors.error, fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }

  void _showCsDialog(BuildContext context, List<dynamic> initialContacts) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      backgroundColor: Colors.white,
      builder: (modalCtx) => Consumer<ApiService>(
        builder: (context, api, _) {
          final contacts = api.cachedContacts.isNotEmpty ? api.cachedContacts : initialContacts;
          return Padding(
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 30),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  'Hubungi Customer Service',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 16,
                    fontWeight: FontWeight.w900,
                    color: GedeTrekColors.onSurface,
                  ),
                ),
                const SizedBox(height: 18),
                ...contacts.map((c) {
                  final rawName = (c['label'] ?? c['name'])?.toString() ?? '';
                  final name = (rawName == 'Admin' || rawName.isEmpty) ? 'CS yang Aktif' : rawName;
                  final phone = (c['wa_number'] ?? c['value'] ?? c['phone'])?.toString() ?? '';
                  return Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    decoration: BoxDecoration(
                      color: Colors.grey.shade50,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.grey.shade100),
                    ),
                    child: ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                      leading: CircleAvatar(
                        backgroundImage: const AssetImage('assets/images/cs-avatar.png'),
                        radius: 20,
                        backgroundColor: Colors.grey.shade100,
                      ),
                      title: Text(
                        name,
                        style: GoogleFonts.hankenGrotesk(
                          fontWeight: FontWeight.w900,
                          fontSize: 14,
                          color: GedeTrekColors.onSurface,
                        ),
                      ),
                      subtitle: Text(
                        phone.isNotEmpty ? phone : '-',
                        style: GoogleFonts.hankenGrotesk(
                          color: const Color(0xFF475569),
                          fontWeight: FontWeight.w500,
                          fontSize: 12,
                        ),
                      ),
                      trailing: const Icon(
                        Icons.arrow_forward_ios_rounded,
                        size: 14,
                        color: Colors.grey,
                      ),
                      onTap: () => launchUrl(
                        Uri.parse('https://wa.me/${phone.replaceAll(RegExp(r'[^0-9]'), '')}'),
                        mode: LaunchMode.externalApplication,
                      ),
                    ),
                  );
                }),
              ],
            ),
          );
        }
      ),
    );
  }
}
