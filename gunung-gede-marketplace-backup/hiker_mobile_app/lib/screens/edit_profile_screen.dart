import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../services/api_service.dart';
import 'package:intl/intl.dart';
import '../core/widgets/mountain_snackbar.dart';

class EditProfileScreen extends StatefulWidget {
  final ApiService api;
  final Map<String, dynamic> profile;
  const EditProfileScreen({super.key, required this.api, required this.profile});

  @override
  State<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends State<EditProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  late TextEditingController _nameC;
  late TextEditingController _phoneC;
  late TextEditingController _emailC;
  late TextEditingController _addressC;
  late TextEditingController _dobC;
  late TextEditingController _emergencyNameC;
  late TextEditingController _emergencyPhoneC;
  late TextEditingController _emergencyRelationC;
late TextEditingController _currentPasswordC;
late TextEditingController _passwordC;
late TextEditingController _passwordConfirmationC;

  String _selectedGender = '';
  bool _notifInApp = true;
  bool _notifEmail = false;
  bool _notifWhatsapp = false;
  bool _isLoading = false;
  bool _showPassword = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    final p = widget.profile;
    _nameC = TextEditingController(text: p['name'] ?? '');
    _phoneC = TextEditingController(text: p['phone'] ?? '');
    _emailC = TextEditingController(text: p['email'] ?? '');
    _addressC = TextEditingController(text: p['address'] ?? '');
    _dobC = TextEditingController(text: p['date_of_birth'] ?? '');
    _emergencyNameC = TextEditingController(text: p['emergency_contact_name'] ?? '');
    _emergencyPhoneC = TextEditingController(text: p['emergency_contact_phone'] ?? '');
    _emergencyRelationC = TextEditingController(text: p['emergency_contact_relation'] ?? '');
_currentPasswordC = TextEditingController();
_passwordC = TextEditingController();
_passwordConfirmationC = TextEditingController();
    _selectedGender = p['gender'] ?? '';
    _notifInApp = p['notif_in_app'] ?? true;
    _notifEmail = p['notif_email'] ?? false;
    _notifWhatsapp = p['notif_whatsapp'] ?? false;
  }

  @override
  void dispose() {
    _nameC.dispose();
    _phoneC.dispose();
    _emailC.dispose();
    _addressC.dispose();
    _dobC.dispose();
    _emergencyNameC.dispose();
    _emergencyPhoneC.dispose();
    _emergencyRelationC.dispose();
_currentPasswordC.dispose();
_passwordC.dispose();
_passwordConfirmationC.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final d = await showDatePicker(
      context: context,
      initialDate: _dobC.text.isNotEmpty ? DateFormat('yyyy-MM-dd').tryParse(_dobC.text) ?? DateTime(2000) : DateTime(2000),
      firstDate: DateTime(1950),
      lastDate: DateTime(2012),
      builder: (ctx, child) => Theme(
        data: Theme.of(context).copyWith(
          colorScheme: ColorScheme.fromSeed(seedColor: GedeTrekColors.primary),
        ),
        child: child!,
      ),
    );
    if (d != null) {
      _dobC.text = DateFormat('yyyy-MM-dd').format(d);
    }
  }

  Widget _sectionHeader(String label) {
    return Padding(
      padding: const EdgeInsets.only(top: 20, bottom: 10),
      child: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: GedeTrekColors.primary, letterSpacing: 1)),
    );
  }

  Widget _inputField(TextEditingController ctrl, String label, {bool enabled = true, TextInputType? keyboardType, bool obscureText = false, Widget? suffix, String? Function(String?)? validator}) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8)],
      ),
      child: TextFormField(
        controller: ctrl,
        enabled: enabled,
        obscureText: obscureText,
        keyboardType: keyboardType,
        validator: validator,
        style: GoogleFonts.hankenGrotesk(fontSize: 14, color: GedeTrekColors.onSurface),
        decoration: InputDecoration(
          labelText: label,
          labelStyle: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.onSurfaceVariant),
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(8), borderSide: BorderSide.none),
          filled: true,
          fillColor: GedeTrekColors.surfaceContainerLowest,
          suffixIcon: suffix,
          contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        ),
      ),
    );
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _isLoading = true);

    // Update profile (non-password fields)
    final result = await widget.api.updateProfileExtended(
      name: _nameC.text.isNotEmpty ? _nameC.text : null,
      phone: _phoneC.text.isNotEmpty ? _phoneC.text : null,
      address: _addressC.text.isNotEmpty ? _addressC.text : null,
      dateOfBirth: _dobC.text.isNotEmpty ? _dobC.text : null,
      gender: _selectedGender.isNotEmpty ? _selectedGender : null,
      emergencyContactName: _emergencyNameC.text.isNotEmpty ? _emergencyNameC.text : null,
      emergencyContactPhone: _emergencyPhoneC.text.isNotEmpty ? _emergencyPhoneC.text : null,
      emergencyContactRelation: _emergencyRelationC.text.isNotEmpty ? _emergencyRelationC.text : null,
      notifInApp: _notifInApp,
      notifEmail: _notifEmail,
      notifWhatsapp: _notifWhatsapp,
    );

    // Update password if requested (separate API call)
    if (result['success'] == true && _passwordC.text.isNotEmpty) {
      final pwResult = await widget.api.updatePassword(
        currentPassword: _currentPasswordC.text,
        newPassword: _passwordC.text,
        newPasswordConfirmation: _passwordConfirmationC.text,
      );
      if (!mounted) return;
      if (pwResult['success'] != true) {
        setState(() => _isLoading = false);
        setState(() => _errorMessage = pwResult['message'] ?? 'Gagal mengubah password');
        return;
      }
    }

    if (!mounted) return;
    setState(() => _isLoading = false);
    if (result['success'] == true) {
      MountainSnackbar.success(context, 'Profil berhasil diperbarui');
      Navigator.pop(context, true);
    } else {
      setState(() => _errorMessage = result['message'] ?? 'Gagal memperbarui profil');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Edit Profil',
      ),
      body: SingleChildScrollView(
        padding: EdgeInsets.only(left: 16, right: 16, top: 16, bottom: MediaQuery.of(context).viewInsets.bottom + 16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
            if (_errorMessage != null)
              Container(
                width: double.infinity, margin: const EdgeInsets.only(bottom: 12),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(color: GedeTrekColors.error.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(8)),
                child: Text(_errorMessage!, style: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.error)),
              ),

            _sectionHeader('BIODATA DIRI'),

            _inputField(_nameC, 'Nama Lengkap', validator: (v) => v == null || v.trim().isEmpty ? 'Nama harus diisi' : null),
            _inputField(_phoneC, 'No. Telepon', keyboardType: TextInputType.phone, validator: (v) => v != null && v.length < 9 ? 'Minimal 9 digit' : null),
            _inputField(_emailC, 'Email', enabled: false),
            GestureDetector(
              onTap: _pickDate,
              child: AbsorbPointer(
                child: _inputField(_dobC, 'Tanggal Lahir', keyboardType: TextInputType.datetime, suffix: Icon(Icons.calendar_today, size: 18, color: GedeTrekColors.outline)),
              ),
            ),

            Container(
              margin: const EdgeInsets.only(bottom: 10),
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
              decoration: BoxDecoration(
                color: GedeTrekColors.surfaceContainerLowest,
                borderRadius: BorderRadius.circular(8),
                boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8)],
              ),
              child: Row(
                children: [
                  Text('Jenis Kelamin', style: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.onSurfaceVariant)),
                  const Spacer(),
                  _genderChip('L', 'Laki-laki'),
                  const SizedBox(width: 8),
                  _genderChip('P', 'Perempuan'),
                ],
              ),
            ),

            _inputField(_addressC, 'Alamat'),

            _sectionHeader('KONTAK DARURAT'),

            _inputField(_emergencyNameC, 'Nama Kontak'),
            _inputField(_emergencyPhoneC, 'No. Telepon Kontak', keyboardType: TextInputType.phone),
            _inputField(_emergencyRelationC, 'Hubungan'),

            _sectionHeader('PREFERENSI NOTIFIKASI'),

            Container(
              width: double.infinity,
              margin: const EdgeInsets.only(bottom: 10),
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8)],
              ),
              child: Column(
                children: [
                  _notifCheck('In-App', _notifInApp, (v) => setState(() => _notifInApp = v!)),
                  _notifCheck('Email', _notifEmail, (v) => setState(() => _notifEmail = v!)),
                  _notifCheck('WhatsApp', _notifWhatsapp, (v) => setState(() => _notifWhatsapp = v!)),
                ],
              ),
            ),

            _sectionHeader('UBAH PASSWORD'),

            _inputField(_currentPasswordC, 'Password Saat Ini', obscureText: true, validator: (v) {
              if (_passwordC.text.isEmpty) return null;
              if (v == null || v.isEmpty) return 'Password saat ini harus diisi';
              return null;
            }),
            _inputField(_passwordC, 'Password Baru', obscureText: !_showPassword, validator: (v) => v != null && v.isNotEmpty && v.length < 6 ? 'Minimal 6 karakter' : null, suffix: IconButton(
              icon: Icon(_showPassword ? Icons.visibility_off : Icons.visibility, size: 18, color: GedeTrekColors.outline),
              onPressed: () => setState(() => _showPassword = !_showPassword),
            )),
            _inputField(_passwordConfirmationC, 'Konfirmasi Password Baru', obscureText: true, validator: (v) {
              if (_passwordC.text.isEmpty) return null;
              if (v == null || v.isEmpty) return 'Konfirmasi password harus diisi';
              if (v != _passwordC.text) return 'Password tidak cocok';
              return null;
            }),

            const SizedBox(height: 20),
            SizedBox(
              width: double.infinity, height: 50,
              child: FilledButton(
                onPressed: _isLoading ? null : _save,
                style: FilledButton.styleFrom(backgroundColor: GedeTrekColors.primary, shape: const StadiumBorder()),
                child: _isLoading
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : Text('Simpan Perubahan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700, fontSize: 14)),
              ),
            ),
            const SizedBox(height: 32),
          ],
        ),
      ),
    ),
    );
  }

  Widget _genderChip(String value, String label) {
    final selected = _selectedGender == value;
    return GestureDetector(
      onTap: () => setState(() => _selectedGender = value),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        decoration: BoxDecoration(
          color: selected ? GedeTrekColors.primary : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: selected ? GedeTrekColors.primary : GedeTrekColors.outline),
        ),
        child: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w600, color: selected ? Colors.white : GedeTrekColors.onSurfaceVariant)),
      ),
    );
  }

  Widget _notifCheck(String label, bool value, ValueChanged<bool?> onChanged) {
    return CheckboxListTile(
      title: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 14, color: GedeTrekColors.onSurface)),
      value: value,
      onChanged: onChanged,
      activeColor: GedeTrekColors.primary,
      contentPadding: EdgeInsets.zero,
      dense: true,
      controlAffinity: ListTileControlAffinity.leading,
    );
  }
}
