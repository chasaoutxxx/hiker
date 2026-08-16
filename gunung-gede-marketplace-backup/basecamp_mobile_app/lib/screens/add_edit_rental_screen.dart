import 'dart:io';
import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:image_picker/image_picker.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';

class AddEditRentalScreen extends StatefulWidget {
  final Map<String, dynamic>? item;
  const AddEditRentalScreen({super.key, this.item});

  @override
  State<AddEditRentalScreen> createState() => _AddEditRentalScreenState();
}

class _AddEditRentalScreenState extends State<AddEditRentalScreen> {
  final _formKey = GlobalKey<FormState>();
  late TextEditingController _nameController;
  late TextEditingController _descController;
  late TextEditingController _priceController;
  late TextEditingController _stockController;
  bool _isLoading = false;
  bool _isActive = true;
  File? _imageFile;
  String? _existingImageUrl;
  bool get _isEdit => widget.item != null;

  @override
  void initState() {
    super.initState();
    _nameController = TextEditingController(text: widget.item?['name'] ?? '');
    _descController = TextEditingController(text: widget.item?['description'] ?? '');
    _priceController = TextEditingController(text: widget.item != null ? num.tryParse('${widget.item!['price_per_day']}')?.toInt().toString() ?? '' : '');
    _stockController = TextEditingController(text: widget.item != null ? widget.item!['stock'].toString() : '');
    _isActive = widget.item?['is_active'] ?? true;
    _existingImageUrl = widget.item?['cover_image'];
  }

  @override
  void dispose() {
    _nameController.dispose();
    _descController.dispose();
    _priceController.dispose();
    _stockController.dispose();
    super.dispose();
  }

  Future<void> _pickImage() async {
    final picker = ImagePicker();
    final picked = await picker.pickImage(source: ImageSource.gallery, imageQuality: 70);
    if (picked != null) setState(() => _imageFile = File(picked.path));
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    HapticFeedback.mediumImpact();
    setState(() => _isLoading = true);
    final api = Provider.of<ApiService>(context, listen: false);
    final name = _nameController.text.trim();
    final desc = _descController.text.trim();
    final price = double.parse(_priceController.text);
    final stock = int.parse(_stockController.text);

    bool ok = _isEdit
      ? await api.updateRentalItem(widget.item!['id'], name, desc, price, stock, imagePath: _imageFile?.path, isActive: _isActive)
      : await api.createRentalItem(name, desc, price, stock, imagePath: _imageFile?.path, isActive: _isActive);

    if (mounted) {
      setState(() => _isLoading = false);
      if (ok) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Alat sewa berhasil disimpan'), backgroundColor: AppColors.success));
        Navigator.pop(context);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Gagal menyimpan data'), backgroundColor: AppColors.error));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(_isEdit ? 'Edit Alat Sewa' : 'Tambah Alat', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18)),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        actions: [if (_isEdit) IconButton(icon: const Icon(Icons.delete_outline_rounded, color: AppColors.error), onPressed: _showDeleteConfirm)],
      ),
      body: _isLoading ? const Center(child: CircularProgressIndicator()) : SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Form(key: _formKey, child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          _imageHeader(),
          const SizedBox(height: 24),
          _label('INFORMASI ALAT'),
          _card([
            _field(controller: _nameController, label: 'Nama Alat', icon: Icons.shopping_bag_outlined, validator: (v) => v!.isEmpty ? 'Wajib isi' : null),
            const SizedBox(height: 16),
            _field(controller: _priceController, label: 'Harga Sewa / Hari (Rp)', icon: Icons.payments_outlined, keyboardType: TextInputType.number),
            const SizedBox(height: 16),
            _field(controller: _stockController, label: 'Jumlah Stok', icon: Icons.inventory_2_outlined, keyboardType: TextInputType.number),
            const SizedBox(height: 16),
            _buildSwitch('Aktif & Tampilkan', _isActive, (v) => setState(() => _isActive = v)),
          ]),
          const SizedBox(height: 24),
          _label('DESKRIPSI'),
          _card([_field(controller: _descController, label: 'Kondisi & Kelengkapan', icon: Icons.notes_rounded, maxLines: 4)]),
          const SizedBox(height: 40),
          SizedBox(width: double.infinity, height: 54, child: ElevatedButton(onPressed: _save, style: ElevatedButton.styleFrom(backgroundColor: AppColors.forestGreen, foregroundColor: Colors.white, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)), elevation: 0), child: Text('SIMPAN DATA ALAT', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 15)))),
        ])),
      ),
    );
  }

  Widget _imageHeader() {
    ImageProvider? img;
    if (_imageFile != null) { img = FileImage(_imageFile!); }
    else if (_existingImageUrl != null) {
      final url = context.read<ApiService>().formatImageUrl(_existingImageUrl);
      if (url.isNotEmpty) { img = NetworkImage(url); }
    }

    return GestureDetector(
      onTap: _pickImage,
      child: Container(
        height: 180, width: double.infinity,
        decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(16), image: img != null ? DecorationImage(image: img, fit: BoxFit.cover) : null),
        child: Container(
          decoration: BoxDecoration(borderRadius: BorderRadius.circular(16), color: Colors.black26),
          child: const Center(child: Column(mainAxisSize: MainAxisSize.min, children: [Icon(Icons.add_a_photo_rounded, color: Colors.white, size: 32), SizedBox(height: 8), Text('Tambah Foto Alat', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12))])),
        ),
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
  Widget _buildSwitch(String l, bool v, ValueChanged<bool> o) => SwitchListTile.adaptive(title: Text(l, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.stoneGray)), value: v, onChanged: o, activeTrackColor: AppColors.success, contentPadding: EdgeInsets.zero, dense: true);

  void _showDeleteConfirm() {
    showDialog(context: context, builder: (ctx) => AlertDialog(title: const Text('Hapus Alat?'), content: const Text('Tindakan ini tidak dapat dibatalkan.'), actions: [TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Batal')), ElevatedButton(onPressed: () async {
      Navigator.pop(ctx);
      setState(() => _isLoading = true);
      final ok = await Provider.of<ApiService>(context, listen: false).deleteRentalItem(widget.item!['id']);
      if (mounted) {
        setState(() => _isLoading = false);
        if (ok) Navigator.pop(context);
      }
    }, style: ElevatedButton.styleFrom(backgroundColor: AppColors.error), child: const Text('Hapus', style: TextStyle(color: Colors.white)))]));
  }
}
