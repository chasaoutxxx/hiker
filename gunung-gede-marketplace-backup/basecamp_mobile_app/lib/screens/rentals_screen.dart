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
import 'add_edit_rental_screen.dart';

class RentalsScreen extends StatefulWidget {
  const RentalsScreen({super.key});

  @override
  State<RentalsScreen> createState() => _RentalsScreenState();
}

class _RentalsScreenState extends State<RentalsScreen> {
  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = "";
  String _selectedFilter = "Semua";

  @override
  void initState() {
    super.initState();
    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.toLowerCase().trim();
      });
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  IconData _getIcon(String name) {
    final n = name.toLowerCase();
    if (n.contains('tenda')) return Icons.holiday_village_rounded;
    if (n.contains('senter') || n.contains('lamp')) return Icons.flashlight_on_rounded;
    if (n.contains('tas') || n.contains('carrier')) return Icons.backpack_rounded;
    if (n.contains('sepatu')) return Icons.hiking_rounded;
    return Icons.inventory_2_rounded;
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final fmt = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

    final filtered = api.rentals.where((item) {
      final name = (item['name'] ?? '').toString().toLowerCase();
      final stock = item['stock'] as int? ?? 0;
      if (_searchQuery.isNotEmpty && !name.contains(_searchQuery)) return false;
      if (_selectedFilter == "Kritis") return stock > 0 && stock < 5;
      if (_selectedFilter == "Habis") return stock == 0;
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text('Inventaris Alat', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18)),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded, color: AppColors.forestGreen),
            onPressed: () => Provider.of<ApiService>(context, listen: false).fetchRentalItems(),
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
              _buildFilterScroll(),
            ],
          ),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: () => api.fetchRentalItems(),
        color: AppColors.forestGreen,
        child: filtered.isEmpty
            ? Stack(
                children: [
                  ListView(),
                  const Center(
                    child: EmptyStateWidget(icon: Icons.inventory_2_outlined, title: 'Barang Tidak Ada', subtitle: 'Stok alat sewa belum terdaftar atau tidak cocok.'),
                  ),
                ],
              )
            : ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: filtered.length,
                itemBuilder: (ctx, i) => _itemCard(filtered[i], fmt),
              ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          HapticFeedback.lightImpact();
          Navigator.push(context, MaterialPageRoute(builder: (_) => const AddEditRentalScreen()));
        },
        backgroundColor: AppColors.forestGreen,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add_rounded),
        label: Text('Tambah Alat', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800)),
      ),
    );
  }

  Widget _buildSearchHeader() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      color: Colors.white,
      child: TextField(
        controller: _searchController,
        decoration: InputDecoration(
          hintText: 'Cari nama alat...',
          prefixIcon: const Icon(Icons.search_rounded, color: AppColors.forestGreen, size: 20),
          filled: true,
          fillColor: const Color(0xFFF8FAFC),
          contentPadding: const EdgeInsets.symmetric(vertical: 10),
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: BorderSide.none),
        ),
      ),
    );
  }

  Widget _buildFilterScroll() {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      child: Row(
        children: ["Semua", "Kritis", "Habis"].map((f) => _filterChip(f)).toList(),
      ),
    );
  }

  Widget _filterChip(String label) {
    final isSelected = _selectedFilter == label;
    return GestureDetector(
      onTap: () {
        HapticFeedback.selectionClick();
        setState(() => _selectedFilter = label);
      },
      child: Container(
        margin: const EdgeInsets.only(right: 8),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.forestGreen : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: isSelected ? AppColors.forestGreen : const Color(0xFFE2E8F0)),
        ),
        child: Text(label, style: TextStyle(fontSize: 12, fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600, color: isSelected ? Colors.white : AppColors.stoneGray)),
      ),
    );
  }

  Widget _itemCard(Map<String, dynamic> r, NumberFormat fmt) {
    final stock = r['stock'] as int? ?? 0;
    Color stockColor = AppColors.success;
    if (stock == 0) { stockColor = AppColors.error; }
    else if (stock < 5) { stockColor = Colors.orange; }

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => AddEditRentalScreen(item: r))),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Icon(_getIcon(r['name'] ?? ''), color: AppColors.forestGreen, size: 28),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(r['name'] ?? 'Alat', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.charcoal)),
                    const SizedBox(height: 2),
                    Text('${fmt.format(r['price_per_day'] ?? 0)} / hari', style: const TextStyle(fontSize: 11, color: AppColors.mossGreen, fontWeight: FontWeight.bold)),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(color: stockColor, borderRadius: BorderRadius.circular(100)),
                child: Text('Stok: $stock', style: const TextStyle(color: Colors.white, fontSize: 10.5, fontWeight: FontWeight.w900)),
              ),
              const SizedBox(width: 8),
              const Icon(Icons.chevron_right_rounded, color: Color(0xFFCBD5E1), size: 20),
            ],
          ),
        ),
      ),
    );
  }
}
