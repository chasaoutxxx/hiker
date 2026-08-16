import 'dart:io';
import 'package:flutter/material.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:image_picker/image_picker.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import 'package:latlong2/latlong.dart' as latlong;
import 'map_picker_screen.dart';

class EditProfileScreen extends StatefulWidget {
  const EditProfileScreen({super.key});

  @override
  State<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends State<EditProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  late TextEditingController _descController;
  late TextEditingController _addrController;
  late TextEditingController _phoneOwnerController;
  late TextEditingController _waController;
  late TextEditingController _emailController;
  late TextEditingController _webController;
  late TextEditingController _bankNameController;
  late TextEditingController _accNumberController;
  late TextEditingController _accHolderController;
  late TextEditingController _mapsController;
  late TextEditingController _latController;
  late TextEditingController _lngController;

  bool _isLoading = false;
  String? _localLogoPath;
  String? _localCoverPath;

  List<int> _selectedFacilityIds = [];
  final List<String> _newGalleryPhotoPaths = [];
  bool _isGalleryActive = false;
  bool _isResolvingCoords = false;
  String? _lastResolvedUrl;

  @override
  void initState() {
    super.initState();
    final api = Provider.of<ApiService>(context, listen: false);
    final bc = api.basecamp;
    _descController = TextEditingController(text: bc['description'] ?? '');
    _addrController = TextEditingController(text: bc['address'] ?? '');
    _phoneOwnerController = TextEditingController(text: bc['phone_owner'] ?? '');
    _waController = TextEditingController(text: bc['whatsapp'] ?? '');
    _emailController = TextEditingController(text: bc['email'] ?? '');
    _webController = TextEditingController(text: bc['website'] ?? '');
    _mapsController = TextEditingController(text: bc['google_maps_url'] ?? '');
    _latController = TextEditingController(text: bc['latitude']?.toString() ?? '');
    _lngController = TextEditingController(text: bc['longitude']?.toString() ?? '');
    _bankNameController = TextEditingController(text: bc['bank_name'] ?? '');
    _accNumberController = TextEditingController(text: bc['account_number'] ?? '');
    _accHolderController = TextEditingController(text: bc['account_holder'] ?? '');

    _selectedFacilityIds = List<int>.from(api.selectedFacilities);
    _isGalleryActive = bc['is_gallery_active'] == true;

    _mapsController.addListener(_parseCoordsFromMapsUrl);
  }

  @override
  void dispose() {
    _mapsController.removeListener(_parseCoordsFromMapsUrl);
    _descController.dispose();
    _addrController.dispose();
    _phoneOwnerController.dispose();
    _waController.dispose();
    _emailController.dispose();
    _webController.dispose();
    _mapsController.dispose();
    _latController.dispose();
    _lngController.dispose();
    _bankNameController.dispose();
    _accNumberController.dispose();
    _accHolderController.dispose();
    super.dispose();
  }

  // Logic Helpers
  void _parseCoordsFromMapsUrl() {
    final text = _mapsController.text.trim();
    if (text.isEmpty) return;
    if (text.contains('maps.app.goo.gl') || text.contains('goo.gl/maps')) {
      if (text != _lastResolvedUrl && !_isResolvingCoords) {
        _lastResolvedUrl = text;
        _resolveShortenedUrl(text);
      }
      return;
    }
    _extractCoordsFromUrlText(text);
  }

  void _extractCoordsFromUrlText(String urlText) {
    final regexAt = RegExp(r'@(-?\d+\.\d+),(-?\d+\.\d+)');
    final matchAt = regexAt.firstMatch(urlText);
    if (matchAt != null) {
      setState(() {
        _latController.text = matchAt.group(1)!;
        _lngController.text = matchAt.group(2)!;
      });
      return;
    }
    final regex3d = RegExp(r'!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)');
    final match3d = regex3d.firstMatch(urlText);
    if (match3d != null) {
      setState(() {
        _latController.text = match3d.group(1)!;
        _lngController.text = match3d.group(2)!;
      });
      return;
    }
    final regexQuery = RegExp(r'[?&](?:query|q)=(-?\d+\.\d+),(-?\d+\.\d+)');
    final matchQuery = regexQuery.firstMatch(urlText);
    if (matchQuery != null) {
      setState(() {
        _latController.text = matchQuery.group(1)!;
        _lngController.text = matchQuery.group(2)!;
      });
    }
  }

  Future<void> _resolveShortenedUrl(String url) async {
    setState(() => _isResolvingCoords = true);
    try {
      final res = await http.get(Uri.parse(url)).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final finalUrl = res.request?.url.toString();
        if (finalUrl != null) _extractCoordsFromUrlText(finalUrl);
      }
    } catch (_) {}
    finally { if (mounted) setState(() => _isResolvingCoords = false); }
  }

  Future<void> _pickImage(bool isLogo) async {
    final picker = ImagePicker();
    final picked = await picker.pickImage(source: ImageSource.gallery, imageQuality: 70);
    if (picked != null) {
      setState(() {
        if (isLogo) { _localLogoPath = picked.path; }
        else { _localCoverPath = picked.path; }
      });
    }
  }

  Future<void> _pickGalleryPhotos() async {
    final picker = ImagePicker();
    final pickedFiles = await picker.pickMultiImage(imageQuality: 60);
    if (pickedFiles.isNotEmpty) {
      setState(() {
        _newGalleryPhotoPaths.addAll(pickedFiles.map((f) => f.path));
      });
    }
  }

  Future<void> _saveProfile() async {
    if (!_formKey.currentState!.validate()) return;
    HapticFeedback.mediumImpact();
    setState(() => _isLoading = true);
    try {
      final api = Provider.of<ApiService>(context, listen: false);
      await api.updateProfile(
        description: _descController.text,
        address: _addrController.text,
        phoneOwner: _phoneOwnerController.text,
        whatsapp: _waController.text,
        email: _emailController.text,
        website: _webController.text,
        googleMapsUrl: _mapsController.text,
        latitude: double.tryParse(_latController.text),
        longitude: double.tryParse(_lngController.text),
        bankName: _bankNameController.text,
        accountNumber: _accNumberController.text,
        accountHolder: _accHolderController.text,
        logoPath: _localLogoPath,
        coverImagePath: _localCoverPath,
        isGalleryActive: _isGalleryActive,
        facilityIds: _selectedFacilityIds,
        newGalleryPaths: _newGalleryPhotoPaths,
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Profil berhasil diperbarui'), backgroundColor: AppColors.success),
        );
        Navigator.pop(context);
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
        title: Text('Edit Profil Basecamp', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18)),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        actions: [
          TextButton(
            onPressed: _isLoading ? null : _saveProfile,
            child: Text('Simpan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, color: AppColors.forestGreen)),
          ),
          const SizedBox(width: 8),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: const Color(0xFFF1F5F9), height: 1.0),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.only(bottom: 50),
              child: Form(
                key: _formKey,
                child: Column(
                  children: [
                    _buildIdentityHeader(),
                    const SizedBox(height: 24),

                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 20),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _sectionLabel('INFORMASI BASECAMP'),
                          _buildCard([
                            _buildField(controller: _descController, label: 'Deskripsi Singkat', icon: Icons.text_snippet_outlined, maxLines: 4),
                            const SizedBox(height: 16),
                            _buildField(controller: _addrController, label: 'Alamat Operasional', icon: Icons.location_on_outlined, maxLines: 2),
                          ]),

                          const SizedBox(height: 28),
                          _sectionLabel('FASILITAS TERSEDIA'),
                          _buildFacilitiesPicker(),

                          const SizedBox(height: 28),
                          _sectionLabel('KONTAK & NOTIFIKASI'),
                          _buildCard([
                            _buildField(controller: _phoneOwnerController, label: 'No. WA Owner (Notifikasi Booking)', icon: Icons.phone_android_rounded, keyboardType: TextInputType.phone),
                            const Divider(height: 32),
                            _buildField(controller: _waController, label: 'WhatsApp Bisnis (Publik)', icon: Icons.chat_bubble_outline_rounded, keyboardType: TextInputType.phone),
                            const Divider(height: 32),
                            _buildField(controller: _emailController, label: 'Email Basecamp', icon: Icons.alternate_email_rounded, keyboardType: TextInputType.emailAddress),
                          ]),

                          const SizedBox(height: 28),
                          _sectionLabel('SISTEM PEMBAYARAN'),
                          _buildCard([
                            _buildField(controller: _bankNameController, label: 'Nama Bank', icon: Icons.account_balance_rounded),
                            const SizedBox(height: 16),
                            _buildField(controller: _accNumberController, label: 'Nomor Rekening', icon: Icons.numbers_rounded, keyboardType: TextInputType.number),
                            const SizedBox(height: 16),
                            _buildField(controller: _accHolderController, label: 'Atas Nama Rekening', icon: Icons.person_outline_rounded),
                          ]),

                          const SizedBox(height: 28),
                          _sectionLabel('LOKASI PETA'),
                          _buildCard([
                            _buildField(
                              controller: _mapsController,
                              label: 'Link URL Google Maps',
                              icon: Icons.map_outlined,
                              suffix: _isResolvingCoords
                                ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                                : IconButton(icon: const Icon(Icons.open_in_new_rounded, size: 20, color: AppColors.forestGreen), onPressed: () => launchUrl(Uri.parse(_mapsController.text)))
                            ),
                            const SizedBox(height: 16),
                            SizedBox(
                              width: double.infinity,
                              child: OutlinedButton.icon(
                                onPressed: _openMapPicker,
                                icon: const Icon(Icons.location_searching_rounded, size: 16),
                                label: const Text('Pilih Titik Kordinat Presisi'),
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AppColors.forestGreen,
                                  side: const BorderSide(color: Color(0xFFE2E8F0)),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                ),
                              ),
                            ),
                          ]),

                          const SizedBox(height: 28),
                          _sectionLabel('DOKUMENTASI GALERI'),
                          _buildGalleryEditor(),

                          const SizedBox(height: 40),
                          SizedBox(
                            width: double.infinity,
                            height: 56,
                            child: ElevatedButton(
                              onPressed: _saveProfile,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.forestGreen,
                                foregroundColor: Colors.white,
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                                elevation: 0,
                              ),
                              child: Text('SIMPAN PERUBAHAN PROFIL', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 15, letterSpacing: 0.5)),
                            ),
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

  Widget _buildIdentityHeader() {
    final api = Provider.of<ApiService>(context);
    final bc = api.basecamp;

    // Cover Image Resolver
    ImageProvider? cover;
    if (_localCoverPath != null) { cover = FileImage(File(_localCoverPath!)); }
    else if (bc['cover_image'] != null) {
      final url = bc['cover_image'].toString().startsWith('http') ? bc['cover_image'] : '${ApiService.serverBaseUrl}/storage/${bc['cover_image']}';
      cover = CachedNetworkImageProvider(url);
    }

    return SizedBox(
      height: 180,
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          // Cover Image
          GestureDetector(
            onTap: () => _pickImage(false),
            child: Container(
              height: 130,
              width: double.infinity,
              decoration: BoxDecoration(
                color: const Color(0xFFE2E8F0),
                image: cover != null ? DecorationImage(image: cover, fit: BoxFit.cover) : null,
              ),
              child: Container(
                color: Colors.black.withValues(alpha: 0.2),
                child: const Center(child: Icon(Icons.add_a_photo_rounded, color: Colors.white, size: 24)),
              ),
            ),
          ),
          Positioned(
            bottom: 6,
            left: 20,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(bc['name'] ?? 'Nama Basecamp', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 18, color: AppColors.forestGreen)),
                Text('Operator & Identitas Basecamp', style: TextStyle(fontSize: 12, color: AppColors.charcoal, fontWeight: FontWeight.w600)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFacilitiesPicker() {
    final api = Provider.of<ApiService>(context);
    return Column(
        children: api.facilities.map((f) {
          final id = f['id'] as int;
          final name = f['name'] as String;
          final isSelected = _selectedFacilityIds.contains(id);
          
          // Pilih ikon yang sesuai dengan nama fasilitas (sederhana)
          IconData getIcon(String n) {
            final lower = n.toLowerCase();
            if (lower.contains('toilet') || lower.contains('wc')) return Icons.wc_rounded;
            if (lower.contains('parkir')) return Icons.local_parking_rounded;
            if (lower.contains('warung') || lower.contains('makan')) return Icons.restaurant_rounded;
            if (lower.contains('mushola') || lower.contains('ibadah')) return Icons.mosque_rounded;
            if (lower.contains('medis') || lower.contains('kesehatan')) return Icons.medical_services_rounded;
            if (lower.contains('listrik') || lower.contains('cas')) return Icons.electrical_services_rounded;
            return Icons.check_circle_outline_rounded;
          }

          return CheckboxListTile(
            value: isSelected,
            onChanged: (v) {
              if (v == null) return;
              HapticFeedback.selectionClick();
              setState(() {
                if (v) {
                  _selectedFacilityIds.add(id);
                } else {
                  _selectedFacilityIds.remove(id);
                }
              });
            },
            title: Text(
              name,
              style: TextStyle(
                fontSize: 13,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                color: isSelected ? AppColors.forestGreen : AppColors.charcoal,
              ),
            ),
            secondary: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: isSelected ? AppColors.forestGreen.withValues(alpha: 0.1) : const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(getIcon(name), size: 18, color: isSelected ? AppColors.forestGreen : AppColors.stoneGray),
            ),
            activeColor: AppColors.forestGreen,
            checkColor: Colors.white,
            contentPadding: EdgeInsets.zero,
            controlAffinity: ListTileControlAffinity.leading,
            visualDensity: VisualDensity.compact,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          );
        }).toList(),
    );
  }

  Widget _buildGalleryEditor() {
    final api = Provider.of<ApiService>(context);
    final existing = api.gallery;
    return _buildCard([
      _buildSwitch('Aktifkan penampilan galeri foto', _isGalleryActive, (v) => setState(() => _isGalleryActive = v)),
      const SizedBox(height: 12),
      if (existing.isNotEmpty || _newGalleryPhotoPaths.isNotEmpty)
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: existing.length + _newGalleryPhotoPaths.length,
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 3, crossAxisSpacing: 8, mainAxisSpacing: 8),
          itemBuilder: (ctx, i) {
            if (i < existing.length) {
              return _galleryItem(existing[i]['path'], () => _deleteExistingPhoto(existing[i]['id']));
            }
            final localPath = _newGalleryPhotoPaths[i - existing.length];
            return _galleryItem(localPath, () => setState(() => _newGalleryPhotoPaths.removeAt(i - existing.length)), isLocal: true);
          },
        ),
      const SizedBox(height: 16),
      SizedBox(
        width: double.infinity,
        child: TextButton.icon(
          onPressed: _pickGalleryPhotos,
          icon: const Icon(Icons.add_photo_alternate_rounded),
          label: const Text('TAMBAH FOTO DOKUMENTASI'),
          style: TextButton.styleFrom(foregroundColor: AppColors.forestGreen, textStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
        ),
      ),
    ]);
  }

  Widget _galleryItem(String path, VoidCallback onDelete, {bool isLocal = false}) {
    final api = Provider.of<ApiService>(context, listen: false);
    final url = isLocal ? path : api.formatImageUrl(path);
    return Stack(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(16),
          child: isLocal
              ? Image.file(File(path), fit: BoxFit.cover, width: double.infinity, height: double.infinity)
              : (url.isEmpty
                  ? const SizedBox(width: double.infinity, height: double.infinity)
                  : CachedNetworkImage(
                      imageUrl: url,
                      fit: BoxFit.cover,
                      width: double.infinity,
                      height: double.infinity,
                      placeholder: (_, __) => const SizedBox(width: double.infinity, height: double.infinity, child: Center(child: CircularProgressIndicator(strokeWidth: 2))),
                      errorWidget: (_, __, ___) => Container(
                        width: double.infinity,
                        height: double.infinity,
                        color: const Color(0xFFF1F5F9),
                        child: const Center(child: Icon(Icons.broken_image_rounded, color: Colors.black26)),
                      ),
                    )),
        ),
        Positioned(
          top: 4, right: 4,
          child: GestureDetector(
            onTap: onDelete,
            child: const CircleAvatar(radius: 10, backgroundColor: Colors.black54, child: Icon(Icons.close, size: 12, color: Colors.white)),
          ),
        ),
      ],
    );
  }

  // Common UI Components
  Widget _sectionLabel(String text) {
    return Padding(
      padding: const EdgeInsets.only(left: 4, bottom: 6),
      child: Text(text, style: GoogleFonts.hankenGrotesk(fontSize: 10, fontWeight: FontWeight.w900, color: AppColors.forestGreen, letterSpacing: 1.0)),
    );
  }

  Widget _buildCard(List<Widget> children) {
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: children);
  }

  Widget _buildField({required TextEditingController controller, required String label, required IconData icon, int maxLines = 1, TextInputType? keyboardType, Widget? suffix}) {
    return TextFormField(
      controller: controller,
      maxLines: maxLines,
      keyboardType: keyboardType,
      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.charcoal),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: const TextStyle(color: AppColors.charcoal, fontSize: 12, fontWeight: FontWeight.w600),
        prefixIcon: Padding(
          padding: EdgeInsets.only(bottom: maxLines > 1 ? (maxLines * 12.0) - 12 : 0),
          child: Icon(icon, size: 20, color: AppColors.charcoal),
        ),
        suffixIcon: suffix,
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(16), borderSide: BorderSide.none),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        alignLabelWithHint: true,
      ),
    );
  }

  Widget _buildSwitch(String label, bool value, ValueChanged<bool> onChanged) {
    return SwitchListTile.adaptive(
      title: Text(label, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.stoneGray)),
      value: value,
      onChanged: onChanged,
      activeTrackColor: AppColors.success,
      contentPadding: EdgeInsets.zero,
      dense: true,
    );
  }

  Future<void> _deleteExistingPhoto(int id) async {
    final api = Provider.of<ApiService>(context, listen: false);
    setState(() => _isLoading = true);
    await api.deleteGalleryPhoto(id);
    if (mounted) setState(() => _isLoading = false);
  }

  Future<void> _openMapPicker() async {
    final currentLat = double.tryParse(_latController.text);
    final currentLng = double.tryParse(_lngController.text);
    final initialLoc = (currentLat != null && currentLng != null) ? latlong.LatLng(currentLat, currentLng) : null;
    final latlong.LatLng? result = await Navigator.push(context, MaterialPageRoute(builder: (_) => MapPickerScreen(initialLocation: initialLoc)));
    if (result != null) {
      setState(() {
        _latController.text = result.latitude.toStringAsFixed(6);
        _lngController.text = result.longitude.toStringAsFixed(6);
        _mapsController.text = 'https://www.google.com/maps/search/?api=1&query=${result.latitude},${result.longitude}';
      });
    }
  }
}
