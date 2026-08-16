import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/models/basecamp_model.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../core/widgets/optimized_image.dart';
import '../services/api_service.dart';
import 'payment_screen.dart';

class RentalCheckoutScreen extends StatefulWidget {
  final BasecampModel basecamp;

  const RentalCheckoutScreen({super.key, required this.basecamp});

  @override
  State<RentalCheckoutScreen> createState() => _RentalCheckoutScreenState();
}

class _RentalCheckoutScreenState extends State<RentalCheckoutScreen> {
  DateTime? _startDate;
  DateTime? _endDate;
  final Map<int, int> _cart = {}; // asset_id -> quantity

  int get _durationDays {
    if (_startDate == null || _endDate == null) return 0;
    return _endDate!.difference(_startDate!).inDays + 1;
  }

  double get _subtotal {
    if (widget.basecamp.rentalItems == null) return 0;
    double total = 0;
    for (var item in widget.basecamp.rentalItems!) {
      final assetId = item['id'];
      if (_cart.containsKey(assetId) && _cart[assetId]! > 0) {
        final price = double.tryParse(item['price'].toString()) ?? 0;
        total += price * _cart[assetId]! * _durationDays;
      }
    }
    return total;
  }

  double get _ppn => _subtotal * 0.11;
  double get _grandTotal => _subtotal + _ppn;

  Future<void> _selectDate(BuildContext context, bool isStart) async {
    final initial = isStart
        ? (DateTime.now().add(const Duration(days: 1)))
        : (_startDate ?? DateTime.now().add(const Duration(days: 1)));
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime.now().add(const Duration(days: 1)),
      lastDate: DateTime.now().add(const Duration(days: 30)),
    );
    if (picked != null) {
      setState(() {
        if (isStart) {
          _startDate = picked;
          if (_endDate != null && _endDate!.isBefore(_startDate!)) {
            _endDate = _startDate;
          }
        } else {
          _endDate = picked;
        }
      });
    }
  }

  Future<void> _checkout() async {
    if (_startDate == null || _endDate == null) {
      MountainSnackbar.warning(context, 'Pilih tanggal mulai dan selesai');
      return;
    }
    if (_cart.isEmpty || _cart.values.every((q) => q == 0)) {
      MountainSnackbar.warning(context, 'Keranjang masih kosong');
      return;
    }

    final api = Provider.of<ApiService>(context, listen: false);
    final items = _cart.entries
        .where((e) => e.value > 0)
        .map((e) => {'asset_id': e.key, 'quantity': e.value})
        .toList();

    final res = await api.checkoutRental(
      startDate: _startDate!.toIso8601String().split('T')[0],
      endDate: _endDate!.toIso8601String().split('T')[0],
      items: items,
    );

    if (mounted) {
      if (res['success']) {
        MountainSnackbar.success(context, 'Pesanan berhasil dibuat');
        final uuid = res['data']['uuid'];
        final amount =
            double.tryParse(res['data']['grand_total'].toString()) ?? 0;
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (_) => PaymentScreen(
              paymentUuid: uuid, // Using uuid for rental proof upload
              amount: amount,
              isRental: true,
            ),
          ),
        );
      } else {
        MountainSnackbar.info(context, res['message'] as String? ?? '');
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final items = widget.basecamp.rentalItems ?? [];
    return Scaffold(
      appBar: GedeAppBar(
        title: 'Sewa Alat',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1.0,
          ),
        ),
      ),
      body: Column(
        children: [
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _buildDateSelection(),
                const SizedBox(height: 24),
                Text(
                  'Pilih Peralatan',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: GedeTrekColors.primary,
                  ),
                ),
                const SizedBox(height: 12),
                ...items.map((item) => _buildRentalItem(item)),
              ],
            ),
          ),
          _buildBottomBar(),
        ],
      ),
    );
  }

  Widget _buildDateSelection() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Durasi Sewa',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 14,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(child: _dateButton('Tanggal Mulai', _startDate, true)),
              const SizedBox(width: 12),
              Expanded(child: _dateButton('Tanggal Selesai', _endDate, false)),
            ],
          ),
          if (_durationDays > 0) ...[
            const SizedBox(height: 12),
            Text(
              'Total Durasi: $_durationDays Hari',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.primary,
                fontWeight: FontWeight.bold,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _dateButton(String label, DateTime? date, bool isStart) {
    return InkWell(
      onTap: () => _selectDate(context, isStart),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
        decoration: BoxDecoration(
          border: Border.all(color: GedeTrekColors.outline),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Column(
          children: [
            Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11,
                color: GedeTrekColors.outline,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              date != null ? '${date.day}/${date.month}/${date.year}' : 'Pilih',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 14,
                fontWeight: FontWeight.bold,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRentalItem(Map<String, dynamic> item) {
    final id = (item['id'] is int) ? item['id'] as int : int.tryParse(item['id']?.toString() ?? '') ?? 0;
    final stock = int.tryParse(item['stock_available']?.toString() ?? '0') ?? 0;
    final price = double.tryParse(item['price'].toString()) ?? 0;
    final qty = _cart[id] ?? 0;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ClipRRect(
            borderRadius: const BorderRadius.horizontal(
              left: Radius.circular(8),
            ),
            child: item['cover_image'] != null
                ? OptimizedImage(
                    imageUrl: formatImageUrl(item['cover_image']),
                    height: 100,
                    width: 100,
                    fit: BoxFit.cover,
                    errorWidget: Container(
                      height: 100,
                      width: 100,
                      color: GedeTrekColors.outlineVariant,
                      child: const Icon(Icons.inventory, color: GedeTrekColors.outlineVariant),
                    ),
                  )
                : Container(
                    height: 100,
                    width: 100,
                    color: GedeTrekColors.outlineVariant,
                    child: const Icon(Icons.inventory, color: GedeTrekColors.outlineVariant),
                  ),
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.all(12.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item['name'] ?? '',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    '${CurrencyFormatter.format(price)}/hari',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Stok: $stock',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 12,
                          color: stock > 0
                              ? GedeTrekColors.success
                              : GedeTrekColors.error,
                        ),
                      ),
                      if (stock > 0)
                        Row(
                          children: [
                            IconButton(
                              icon: const Icon(
                                Icons.remove_circle_outline,
                                size: 20,
                              ),
                              onPressed: qty > 0
                                  ? () => setState(() => _cart[id] = qty - 1)
                                  : null,
                            ),
                            Text(
                              '$qty',
                              style: GoogleFonts.hankenGrotesk(
                                fontWeight: FontWeight.bold,
                                fontSize: 14,
                              ),
                            ),
                            IconButton(
                              icon: const Icon(
                                Icons.add_circle_outline,
                                size: 20,
                              ),
                              onPressed: () {
                                if (qty < stock) {
                                  setState(() => _cart[id] = qty + 1);
                                } else {
                                  MountainSnackbar.error(context, 'Stok tidak mencukupi');
                                }
                              },
                            ),
                          ],
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBottomBar() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, -5),
          ),
        ],
      ),
      child: SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Total Belanja',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 14,
                    color: GedeTrekColors.outline,
                  ),
                ),
                Text(
                  '${CurrencyFormatter.format(_grandTotal)}',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                    color: GedeTrekColors.primary,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: GedeTrekColors.primary,
                  foregroundColor: Colors.white,
                  shape: const StadiumBorder(),
                ),
                onPressed: _checkout,
                child: Consumer<ApiService>(
                  builder: (context, api, child) => api.isLoading
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            color: Colors.white,
                            strokeWidth: 2,
                          ),
                        )
                      : Text(
                          'Sewa Sekarang',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 14,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
