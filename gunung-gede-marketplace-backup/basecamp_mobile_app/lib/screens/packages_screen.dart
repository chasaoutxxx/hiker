import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import '../core/widgets/empty_state_widget.dart';
import '../core/widgets/notification_icon_widget.dart';
import 'add_edit_package_screen.dart';

class PackagesScreen extends StatefulWidget {
  const PackagesScreen({super.key});

  @override
  State<PackagesScreen> createState() => _PackagesScreenState();
}

class _PackagesScreenState extends State<PackagesScreen> {
  final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

  Future<void> _deletePackage(BuildContext context, ApiService api, int id, String name) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) {
        return AlertDialog(
          backgroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(
            'Hapus Paket?',
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 18, color: AppColors.charcoal),
          ),
          content: Text(
            'Apakah Anda yakin ingin menghapus paket "$name"? Tindakan ini tidak dapat dibatalkan.',
            style: GoogleFonts.hankenGrotesk(fontSize: 14, color: AppColors.stoneGray),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: Text('Batal', style: GoogleFonts.hankenGrotesk(color: AppColors.stoneGray, fontWeight: FontWeight.bold)),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(context, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.error,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              ),
              child: Text('Hapus Permanen', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold)),
            ),
          ],
        );
      },
    );

    if (confirm == true) {
      if (!context.mounted) return;
      try {
        await api.deletePackage(id);
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Paket berhasil dihapus'), backgroundColor: AppColors.success),
          );
        }
      } catch (e) {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Gagal: $e'), backgroundColor: AppColors.error),
          );
        }
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final packages = api.packages;

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(
          'Kelola Paket Layanan',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18),
        ),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded, color: AppColors.forestGreen),
            onPressed: () => Provider.of<ApiService>(context, listen: false).fetchPackages(),
          ),
          const NotificationIconWidget(),
          const SizedBox(width: 8),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: const Color(0xFFF1F5F9), height: 1.0),
        ),
      ),
      body: packages.isEmpty
          ? EmptyStateWidget(
              icon: Icons.inventory_2_outlined,
              title: 'Belum Ada Paket',
              subtitle: 'Buat paket layanan pendakian pertama Anda dengan menekan tombol + di bawah.',
            )
          : ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 20, 16, 100),
              itemCount: packages.length,
              itemBuilder: (context, index) {
                final p = packages[index];
                return _buildPackageCard(p, api);
              },
            ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          HapticFeedback.lightImpact();
          Navigator.push(
            context,
            MaterialPageRoute(builder: (_) => const AddEditPackageScreen()),
          );
        },
        backgroundColor: AppColors.forestGreen,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add_rounded),
        label: Text('Tambah Paket', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800)),
      ),
    );
  }

  Widget _buildPackageCard(Map<String, dynamic> p, ApiService api) {
    final id = p['id'] as int;
    final name = p['name'] ?? '';
    final type = (p['type'] ?? 'reguler').toString();
    final price = double.tryParse((p['original_price'] ?? 0).toString()) ?? 0.0;
    final minParts = p['min_participants'] ?? 1;
    final maxParts = p['max_participants'];
    final desc = p['description'] ?? 'Tidak ada deskripsi.';
    final isActive = p['is_active'] == true;

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isActive ? Colors.transparent : Colors.grey.shade300),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header Row
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 12, 12),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        name,
                        style: GoogleFonts.hankenGrotesk(
                          fontWeight: FontWeight.w900,
                          fontSize: 15,
                          color: isActive ? AppColors.charcoal : Colors.grey,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: isActive ? const Color(0xFFCCFBF1) : Colors.grey.shade100,
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: Text(
                          type.replaceAll('_', ' ').toUpperCase(),
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 9,
                            fontWeight: FontWeight.w900,
                            color: isActive ? AppColors.mossGreen : Colors.grey,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                Switch.adaptive(
                  value: isActive,
                  activeTrackColor: AppColors.success,
                  onChanged: (val) {
                    HapticFeedback.selectionClick();
                    api.togglePackage(id);
                  },
                ),
              ],
            ),
          ),

          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20),
            child: Text(
              desc,
              style: GoogleFonts.hankenGrotesk(fontSize: 12, color: AppColors.stoneGray, height: 1.4),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ),

          const SizedBox(height: 16),

          // Info Row
          Container(
            padding: const EdgeInsets.all(16),
            margin: const EdgeInsets.symmetric(horizontal: 16),
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(16),
            ),
            child: Row(
              children: [
                Expanded(
                  child: _infoCol('KUOTA', maxParts != null ? '$minParts - $maxParts Orang' : 'Min $minParts Orang'),
                ),
                Container(width: 1, height: 24, color: Colors.grey.shade200),
                Expanded(
                  child: _infoCol(
                    'HARGA',
                    currencyFormat.format(price),
                    isPrimary: true,
                  ),
                ),
              ],
            ),
          ),

          // Actions
          Padding(
            padding: const EdgeInsets.all(12),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                TextButton.icon(
                  onPressed: () {
                    HapticFeedback.lightImpact();
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => AddEditPackageScreen(package: p)),
                    );
                  },
                  icon: const Icon(Icons.edit_note_rounded, size: 20),
                  label: const Text('Edit Detail'),
                  style: TextButton.styleFrom(foregroundColor: AppColors.forestGreen),
                ),
                const SizedBox(width: 4),
                TextButton.icon(
                  onPressed: () => _deletePackage(context, api, id, name),
                  icon: const Icon(Icons.delete_outline_rounded, size: 20),
                  label: const Text('Hapus'),
                  style: TextButton.styleFrom(foregroundColor: AppColors.error),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoCol(String label, String value, {bool isPrimary = false}) {
    return Column(
      children: [
        Text(
          label,
          style: GoogleFonts.hankenGrotesk(fontSize: 9, fontWeight: FontWeight.w900, color: Colors.grey[400], letterSpacing: 0.5),
        ),
        const SizedBox(height: 2),
        FittedBox(
          fit: BoxFit.scaleDown,
          child: Text(
            value,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w900,
              color: isPrimary ? AppColors.forestGreen : AppColors.charcoal,
            ),
          ),
        ),
      ],
    );
  }
}
