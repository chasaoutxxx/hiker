import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';


import 'login_screen.dart';
import 'reviews_screen.dart';
import 'reschedule_requests_screen.dart';
import 'edit_profile_screen.dart';
import 'packages_screen.dart';

import 'revenue_report_screen.dart';
import 'quota_screen.dart';


class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);


    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      body: SafeArea(
        child: SingleChildScrollView(
          child: Column(
            children: [
              const SizedBox(height: 24),

            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _sectionTitle('OPERASIONAL'),
                  _menuBtn(context, Icons.calendar_month_rounded, 'Kelola Kuota Harian', 'Atur limit & slot pendaki', () => Navigator.push(context, MaterialPageRoute(builder: (_) => const QuotaScreen()))),
                  _menuBtn(context, Icons.inventory_2_rounded, 'Paket & Tiket Layanan', 'Manajemen harga & fasilitas', () => Navigator.push(context, MaterialPageRoute(builder: (_) => const PackagesScreen()))),
                  _menuBtn(context, Icons.star_rounded, 'Ulasan & Rating', 'Tanggapan ulasan pendaki', () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ReviewsScreen()))),
                  _menuBtn(context, Icons.published_with_changes_rounded, 'Permintaan Reschedule', 'Ganti jadwal pendakian', () => Navigator.push(context, MaterialPageRoute(builder: (_) => const RescheduleRequestsScreen()))),

                  const SizedBox(height: 20),


                  _sectionTitle('AKUN & KEUANGAN'),
                  _menuBtn(context, Icons.analytics_rounded, 'Laporan Pendapatan', 'Statistik & riwayat transaksi', () => Navigator.push(context, MaterialPageRoute(builder: (_) => const RevenueReportScreen()))),
                  _menuBtn(context, Icons.edit_note_rounded, 'Edit Profil Basecamp', 'Ubah biodata & foto identitas', () => Navigator.push(context, MaterialPageRoute(builder: (_) => const EditProfileScreen()))),

                  const SizedBox(height: 24),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      onPressed: () => _showLogout(context, api),
                      style: OutlinedButton.styleFrom(
                        side: const BorderSide(color: Color(0xFFE2E8F0)),
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                        foregroundColor: AppColors.error,
                      ),
                      icon: const Icon(Icons.logout_rounded, size: 16),
                      label: Text('KELUAR DARI SISTEM', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 12)),
                    ),
                  ),
                  const SizedBox(height: 40),
                ],
              ),
            ),
          ],
        ),
        ),
      ),
    );
  }

  Widget _sectionTitle(String t) => Padding(padding: const EdgeInsets.only(left: 4, bottom: 8), child: Text(t, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w900, color: AppColors.forestGreen, letterSpacing: 1.0)));

  Widget _menuBtn(BuildContext ctx, IconData icon, String title, String subtitle, VoidCallback onTap) => Container(
    margin: const EdgeInsets.only(bottom: 8),
    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), boxShadow: AppStyles.defaultShadow),
    child: ListTile(
      onTap: () { HapticFeedback.lightImpact(); onTap(); },
      visualDensity: VisualDensity.compact,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 0),
      leading: Icon(icon, color: AppColors.forestGreen, size: 20),
      title: Text(title, style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 13, color: AppColors.charcoal)),
      subtitle: Text(subtitle, style: TextStyle(fontSize: 10, color: AppColors.stoneGray, fontWeight: FontWeight.w500)),
      trailing: const Icon(Icons.chevron_right_rounded, color: Color(0xFFCBD5E1), size: 18),
    ),
  );

  void _showLogout(BuildContext ctx, ApiService api) {
    showDialog(context: ctx, builder: (c) => AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      title: Text('Konfirmasi Keluar', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900)),
      content: const Text('Apakah Anda yakin ingin mengakhiri sesi operasional ini?'),
      actions: [
        TextButton(onPressed: () => Navigator.pop(c), child: const Text('Batal')),
        ElevatedButton(
          onPressed: () async { Navigator.pop(c); await api.logout(); if (!ctx.mounted) return; Navigator.pushReplacement(ctx, MaterialPageRoute(builder: (_) => const LoginScreen())); },
          style: ElevatedButton.styleFrom(backgroundColor: AppColors.error, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16))),
          child: const Text('Ya, Keluar', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
        ),
      ],
    ));
  }


}
