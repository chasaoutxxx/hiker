import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';

class AddEditPackageScreen extends StatefulWidget {
  final Map<String, dynamic>? package;
  const AddEditPackageScreen({super.key, this.package});

  @override
  State<AddEditPackageScreen> createState() => _AddEditPackageScreenState();
}

class _AddEditPackageScreenState extends State<AddEditPackageScreen> {
  final _formKey = GlobalKey<FormState>();
  late TextEditingController _nameController;
  late TextEditingController _originalPriceController;
  late TextEditingController _markupPriceController;
  late TextEditingController _minPartsController;
  late TextEditingController _maxPartsController;
  late TextEditingController _descController;
  late String _selectedType;
  bool _isLoading = false;
  bool get _isEdit => widget.package != null;

  @override
  void initState() {
    super.initState();
    final p = widget.package;
    _nameController = TextEditingController(text: p?['name'] ?? '');
    _originalPriceController = TextEditingController(text: p != null ? num.tryParse('${p['original_price']}')?.toInt().toString() ?? '' : '');
    _markupPriceController = TextEditingController(text: p != null ? num.tryParse('${p['price']}')?.toInt().toString() ?? '' : '');
    _minParticipants = int.tryParse(p?['min_participants']?.toString() ?? '1') ?? 1;
    _maxParticipants = int.tryParse(p?['max_participants']?.toString() ?? '15') ?? 15;
    _minPartsController = TextEditingController(text: _minParticipants.toString());
    _maxPartsController = TextEditingController(text: _maxParticipants.toString());
    _descController = TextEditingController(text: p?['description'] ?? '');
    final type = p?['type'] ?? 'reguler';
    _selectedType = ['reguler', 'hemat', 'lengkap', 'open_trip', 'private_trip'].contains(type) ? type : 'reguler';
  }

  int _minParticipants = 1;
  int _maxParticipants = 15;

  @override
  void dispose() {
    _nameController.dispose();
    _originalPriceController.dispose();
    _markupPriceController.dispose();
    _minPartsController.dispose();
    _maxPartsController.dispose();
    _descController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    HapticFeedback.mediumImpact();
    setState(() => _isLoading = true);
    try {
      final api = Provider.of<ApiService>(context, listen: false);
      final name = _nameController.text.trim();
      final originalPrice = double.parse(_originalPriceController.text);
      final markupPrice = _markupPriceController.text.isNotEmpty ? double.parse(_markupPriceController.text) : null;
      final minParts = int.parse(_minPartsController.text);
      final maxParts = int.parse(_maxPartsController.text);
      final description = _descController.text.trim();

      bool ok;
      if (_isEdit) {
        ok = await api.updatePackage(
          id: widget.package!['id'],
          name: name,
          type: _selectedType,
          originalPrice: originalPrice,
          markupPrice: markupPrice,
          minParticipants: minParts,
          maxParticipants: maxParts,
          description: description,
        );
      } else {
        ok = await api.addPackage(
          name: name,
          type: _selectedType,
          originalPrice: originalPrice,
          markupPrice: markupPrice,
          minParticipants: minParts,
          maxParticipants: maxParts,
          description: description,
        );
      }
      if (!mounted) return;
      if (ok) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Paket berhasil disimpan'), backgroundColor: AppColors.success));
        Navigator.pop(context);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Gagal menyimpan paket. Periksa koneksi lalu coba lagi.'), backgroundColor: AppColors.error));
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Gagal: $e'), backgroundColor: AppColors.error));
    } finally { if (mounted) setState(() => _isLoading = false); }
  }

  @override
  Widget build(BuildContext context) {

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(_isEdit ? 'Sunting Paket' : 'Tambah Paket', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18)),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        actions: [TextButton(onPressed: _isLoading ? null : _submit, child: Text('Simpan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, color: AppColors.forestGreen)))],
      ),
      body: _isLoading ? const Center(child: CircularProgressIndicator()) : SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Form(key: _formKey, child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          _label('INFORMASI LAYANAN'),
          _card([
            _field(controller: _nameController, label: 'Nama Paket', icon: Icons.title_rounded, validator: (v) => v!.isEmpty ? 'Wajib isi' : null),
            const SizedBox(height: 16),
            _dropdown(),
            const SizedBox(height: 16),
            _field(controller: _originalPriceController, label: 'Harga (Rp)', icon: Icons.money_rounded, keyboardType: TextInputType.number),
          ]),
          const SizedBox(height: 24),
          _label('KUOTA PESERTA'),
          _card([
            Row(children: [
              Expanded(child: _field(controller: _minPartsController, label: 'Min Orang', icon: Icons.group_rounded, keyboardType: TextInputType.number)),
              const SizedBox(width: 12),
              Expanded(child: _field(controller: _maxPartsController, label: 'Max Orang', icon: Icons.group_add_rounded, keyboardType: TextInputType.number)),
            ]),
          ]),
          const SizedBox(height: 24),
          _label('DESKRIPSI'),
          _card([_field(controller: _descController, label: 'Keterangan Layanan', icon: Icons.notes_rounded, maxLines: 5)]),
          const SizedBox(height: 40),
          SizedBox(width: double.infinity, height: 54, child: ElevatedButton(onPressed: _submit, style: ElevatedButton.styleFrom(backgroundColor: AppColors.forestGreen, foregroundColor: Colors.white, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)), elevation: 0), child: Text('SIMPAN DATA PAKET', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 15)))),
        ])),
      ),
    );
  }

  Widget _label(String t) => Padding(padding: const EdgeInsets.only(left: 4, bottom: 8), child: Text(t, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w900, color: AppColors.forestGreen, letterSpacing: 1.0)));
  Widget _card(List<Widget> c) => Container(padding: const EdgeInsets.all(20), decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), boxShadow: AppStyles.defaultShadow), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: c));
  Widget _field({required TextEditingController controller, required String label, required IconData icon, int maxLines = 1, TextInputType? keyboardType, String? Function(String?)? validator}) => TextFormField(
    controller: controller, maxLines: maxLines, keyboardType: keyboardType, validator: validator,
    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600, color: AppColors.charcoal),
    decoration: InputDecoration(
      labelText: label,
      labelStyle: const TextStyle(color: AppColors.charcoal, fontSize: 12, fontWeight: FontWeight.w600),
      prefixIcon: Padding(
        padding: EdgeInsets.only(bottom: maxLines > 1 ? (maxLines * 12.0) - 12 : 0),
        child: Icon(icon, size: 20, color: AppColors.charcoal),
      ),
      filled: true, fillColor: const Color(0xFFF8FAFC),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: BorderSide.none),
      alignLabelWithHint: true,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    )
  );
  Widget _dropdown() => DropdownButtonFormField<String>(initialValue: _selectedType, decoration: InputDecoration(labelText: 'Jenis Paket', prefixIcon: Icon(Icons.local_offer_rounded, size: 20, color: Colors.grey[400]), filled: true, fillColor: const Color(0xFFF8FAFC), border: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: BorderSide.none)), items: const [DropdownMenuItem(value: 'reguler', child: Text('Reguler')), DropdownMenuItem(value: 'hemat', child: Text('Hemat')), DropdownMenuItem(value: 'lengkap', child: Text('Lengkap')), DropdownMenuItem(value: 'open_trip', child: Text('Open Trip')), DropdownMenuItem(value: 'private_trip', child: Text('Private Trip'))], onChanged: (v) => setState(() => _selectedType = v!));
}
