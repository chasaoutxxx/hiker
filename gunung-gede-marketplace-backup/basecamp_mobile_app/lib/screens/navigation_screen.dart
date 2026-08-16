import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../services/app_notification_service.dart';
import '../core/theme/app_colors.dart';
import '../core/widgets/app_avatar_widget.dart';
import 'dashboard_screen.dart';
import 'bookings_screen.dart';
import 'scan_screen.dart';
import 'rentals_screen.dart';
import 'profile_screen.dart';
import 'login_screen.dart';

class NavigationScreen extends StatefulWidget {
  const NavigationScreen({super.key});

  @override
  State<NavigationScreen> createState() => _NavigationScreenState();
}

class _NavigationScreenState extends State<NavigationScreen> {
  int _selectedIndex = 0;
  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();

  final List<GlobalKey<NavigatorState>> _navigatorKeys = [
    GlobalKey<NavigatorState>(),
    GlobalKey<NavigatorState>(),
    GlobalKey<NavigatorState>(),
    GlobalKey<NavigatorState>(),
    GlobalKey<NavigatorState>(),
  ];

  final List<Widget> _pages = const [
    DashboardScreen(),
    BookingsScreen(),
    ScanScreen(),
    RentalsScreen(),
    ProfileScreen(),
  ];

  Widget _buildTabNavigator(int index) {
    return Navigator(
      key: _navigatorKeys[index],
      onGenerateRoute: (settings) {
        return MaterialPageRoute(
          settings: settings,
          builder: (context) => _pages[index],
        );
      },
    );
  }

  @override
  void initState() {
    super.initState();
    // 🚀 NATIVE: Show persistent tray notification when app starts
    _showTrayStatus();
  }

  void _showTrayStatus() {
    AppNotificationService.showPersistentStatus(
      title: 'GGM Gede: Sesi Aktif',
      body: 'Sistem operasional sedang berjalan di latar belakang.',
    );
  }

  void _onItemTapped(int index) {
    if (index == _selectedIndex) {
      final navigator = _navigatorKeys[index].currentState;
      if (navigator != null && navigator.canPop()) {
        navigator.popUntil((route) => route.isFirst);
      }
      return;
    }
    
    HapticFeedback.selectionClick();
    setState(() {
      _selectedIndex = index;
    });

    final api = Provider.of<ApiService>(context, listen: false);
    if (index == 0) {
      api.fetchDashboardStats();
    } else if (index == 1) {
      api.fetchBookings();
    } else if (index == 3) {
      api.fetchRentalItems();
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        final navigator = _navigatorKeys[_selectedIndex].currentState!;
        if (navigator.canPop()) {
          navigator.pop();
        } else {
          if (_selectedIndex != 0) {
            _onItemTapped(0);
          } else {
            SystemNavigator.pop();
          }
        }
      },
      child: Scaffold(
        key: _scaffoldKey,
        drawer: _buildProfessionalDrawer(context, api),
        body: Column(
        children: [
          if (api.isOffline)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 16),
              color: const Color(0xFFFEF2F2),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(Icons.wifi_off_rounded, size: 14, color: Color(0xFFDC2626)),
                  const SizedBox(width: 6),
                  Text('Tidak ada koneksi internet — data mungkin tidak terbaru', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: const Color(0xFFDC2626))),
                ],
              ),
            ),
          Expanded(
            child: IndexedStack(
              index: _selectedIndex,
              children: [
                _buildTabNavigator(0),
                _buildTabNavigator(1),
                _buildTabNavigator(2),
                _buildTabNavigator(3),
                _buildTabNavigator(4),
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: AppStyles.defaultShadow,
        ),
        child: SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                _navItem(0, Icons.dashboard_rounded, 'Beranda'),
                _navItem(1, Icons.receipt_long_rounded, 'Booking'),
                _scanButton(),
                _navItem(3, Icons.inventory_2_rounded, 'Alat/Aset'),
                _navItem(4, Icons.person_rounded, 'Profil'),
              ],
            ),
          ),
        ),
        ),
      ),
    );
  }

  Widget _navItem(int index, IconData icon, String label) {
    final isSelected = _selectedIndex == index;
    final color = isSelected ? AppColors.forestGreen : AppColors.stoneGray;

    return Expanded(
      child: GestureDetector(
        onTap: () => _onItemTapped(index),
        behavior: HitTestBehavior.opaque,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: color, size: 24),
            const SizedBox(height: 4),
            Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 10,
                fontWeight: isSelected ? FontWeight.w900 : FontWeight.w600,
                color: color,
                letterSpacing: 0.2,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _scanButton() {
    final isSelected = _selectedIndex == 2;
    return GestureDetector(
      onTap: () => _onItemTapped(2),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: isSelected
              ? [const Color(0xFFFBBF24), const Color(0xFFF59E0B)] // Amber gradient when selected
              : [AppColors.success, AppColors.mossGreen],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          shape: BoxShape.circle,
          boxShadow: AppStyles.defaultShadow,
        ),
        child: const Icon(Icons.qr_code_scanner_rounded, color: Colors.white, size: 26),
      ),
    );
  }

  Widget _buildProfessionalDrawer(BuildContext context, ApiService api) {
    return Drawer(
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.only(topRight: Radius.circular(32), bottomRight: Radius.circular(32)),
      ),
      child: Column(
        children: [
          // Drawer Header
          Container(
            padding: const EdgeInsets.fromLTRB(24, 60, 24, 24),
            width: double.infinity,
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [AppColors.forestGreen, AppColors.forestDark],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const AppAvatarWidget(path: '', size: 64, borderColor: Colors.white24),
                const SizedBox(height: 16),
                Text(
                  api.userName ?? 'Admin Basecamp',
                  style: GoogleFonts.hankenGrotesk(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 18),
                ),
                const Text(
                  'Operator Basecamp',
                  style: TextStyle(color: Colors.white70, fontSize: 12, fontWeight: FontWeight.w500),
                ),
              ],
            ),
          ),

          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
              children: [
                _drawerItem(Icons.info_outline_rounded, 'Status Sistem', 'Semua layanan normal', () {
                  Navigator.pop(context);
                  ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Status: Semua layanan berjalan normal'), duration: Duration(seconds: 2)));
                }),
              ],
            ),
          ),

          // Drawer Footer
          Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              children: [
                const Text('GGM Basecamp v2.1.0', style: TextStyle(fontSize: 10, color: Colors.grey, fontWeight: FontWeight.bold)),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: () => _handleLogout(context, api),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFFFEF2F2),
                      foregroundColor: AppColors.error,
                      elevation: 0,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                    ),
                    child: const Text('KELUAR SESI', style: TextStyle(fontWeight: FontWeight.w900, fontSize: 12)),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _drawerItem(IconData icon, String title, String subtitle, VoidCallback onTap) {
    return ListTile(
      onTap: onTap,
      leading: Icon(icon, color: AppColors.forestGreen, size: 22),
      title: Text(title, style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 13.5, color: AppColors.charcoal)),
      subtitle: Text(subtitle, style: const TextStyle(fontSize: 10.5, color: AppColors.stoneGray)),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
    );
  }

  void _handleLogout(BuildContext context, ApiService api) {
    showDialog(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Konfirmasi Keluar'),
        content: const Text('Hapus sesi operasional dan notifikasi tray?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c), child: const Text('Batal')),
          ElevatedButton(
            onPressed: () async {
              Navigator.pop(c);
              await AppNotificationService.hidePersistentStatus();
              await api.logout();
              if (context.mounted) Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const LoginScreen()));
            },
            child: const Text('Ya, Keluar'),
          ),
        ],
      ),
    );
  }
}
