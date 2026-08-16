import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../core/models/booking_model.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../services/api_service.dart';
import '../core/widgets/mountain_snackbar.dart';

class RescheduleScreen extends StatefulWidget {
  final BookingModel booking;

  const RescheduleScreen({super.key, required this.booking});

  @override
  State<RescheduleScreen> createState() => _RescheduleScreenState();
}

class _RescheduleScreenState extends State<RescheduleScreen> {
  DateTime? _selectedDate;
  bool _isSubmitting = false;

  @override
  Widget build(BuildContext context) {
    final b = widget.booking;
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: const GedeAppBar(title: 'Reschedule'),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildBookingInfoCard(b),
            const SizedBox(height: 16),
            if (b.rescheduleStatus == 'pending')
              _buildPendingBanner(b)
            else ...[
              _buildDatePickerCard(b),
              const SizedBox(height: 24),
              _buildSubmitButton(),
            ],
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  String _formatDateString(String? dateStr) {
    if (dateStr == null || dateStr.isEmpty) return '-';
    try {
      final parsed = DateTime.tryParse(dateStr);
      if (parsed != null) {
        return DateFormat('dd MMMM yyyy', 'id').format(parsed);
      }
    } catch (_) {}
    return dateStr;
  }

  Widget _buildBookingInfoCard(BookingModel b) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryFixed,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const GedeTrekIcon(
                  GedeTrekIconGlyph.booking,
                  size: 20,
                  color: GedeTrekColors.primary,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                'Informasi Booking',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          _infoRow('Kode Booking', b.bookingCode),
          _infoRow('Basecamp', b.basecamp?['name'] ?? '-'),
          _infoRow('Paket', b.package?['name'] ?? '-'),
          _infoRow('Tanggal Saat Ini', _formatDateString(b.checkInDate)),
        ],
      ),
    );
  }

  Widget _buildDatePickerCard(BookingModel b) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryFixed,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const GedeTrekIcon(
                  GedeTrekIconGlyph.calendar,
                  size: 20,
                  color: GedeTrekColors.primary,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                'Pilih Tanggal Baru',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: () => _pickDate(context),
              icon: const GedeTrekIcon(GedeTrekIconGlyph.calendar, size: 18, color: GedeTrekColors.primary),
              label: Flexible(
                child: Text(
                  _selectedDate != null
                      ? DateFormat('dd MMMM yyyy', 'id').format(_selectedDate!)
                      : 'Pilih Tanggal',
                  style: GoogleFonts.hankenGrotesk(fontSize: 14),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              style: OutlinedButton.styleFrom(
                padding: const EdgeInsets.symmetric(vertical: 16),
                shape: const StadiumBorder(),
                side: BorderSide(
                  color: _selectedDate != null
                      ? GedeTrekColors.primary
                      : GedeTrekColors.outlineVariant,
                ),
              ),
            ),
          ),
          if (_selectedDate != null) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: GedeTrekColors.primary.withValues(alpha: 0.06),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  const GedeTrekIcon(GedeTrekIconGlyph.info, size: 18, color: GedeTrekColors.primary),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Permintaan reschedule akan ditinjau oleh admin basecamp. Anda akan mendapat notifikasi setelah disetujui.',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 12,
                        color: GedeTrekColors.primary,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSubmitButton() {
    return SizedBox(
      width: double.infinity,
      height: 48,
      child: ElevatedButton(
        onPressed: _selectedDate != null && !_isSubmitting ? _submitReschedule : null,
        style: ElevatedButton.styleFrom(
          backgroundColor: GedeTrekColors.primary,
          foregroundColor: Colors.white,
          shape: const StadiumBorder(),
          disabledBackgroundColor: GedeTrekColors.outlineVariant,
        ),
        child: _isSubmitting
            ? const SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  color: Colors.white,
                ),
              )
            : Text(
                'Ajukan Reschedule',
                style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700),
              ),
      ),
    );
  }

  Widget _buildPendingBanner(BookingModel b) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF8E1),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFF59E0B).withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.schedule_send_rounded, size: 22, color: Color(0xFFD97706)),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Reschedule Sedang Diproses',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: const Color(0xFF92400E),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            'Permintaan reschedule Anda sedang ditinjau oleh admin basecamp. Anda dapat membatalkannya jika diperlukan.',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12.5,
              color: const Color(0xFF92400E),
              height: 1.4,
            ),
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            height: 44,
            child: OutlinedButton.icon(
              onPressed: _isSubmitting ? null : () => _cancelReschedule(),
              icon: _isSubmitting
                  ? const SizedBox(
                      width: 16, height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFFDC2626)),
                    )
                  : const Icon(Icons.close_rounded, size: 18, color: Color(0xFFDC2626)),
              label: Text(
                'Batalkan Reschedule',
                style: GoogleFonts.hankenGrotesk(
                  fontWeight: FontWeight.w700,
                  color: const Color(0xFFDC2626),
                ),
              ),
              style: OutlinedButton.styleFrom(
                side: const BorderSide(color: Color(0xFFDC2626)),
                shape: const StadiumBorder(),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 120,
            child: Text(
              label,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: GedeTrekColors.outline,
              ),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              value,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: GedeTrekColors.textPrimary,
              ),
              softWrap: true,
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _pickDate(BuildContext context) async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: now.add(const Duration(days: 1)),
      firstDate: now.add(const Duration(days: 1)),
      lastDate: now.add(const Duration(days: 30)),
      locale: const Locale('id', 'ID'),
    );
    if (picked != null) {
      setState(() => _selectedDate = picked);
    }
  }

  Future<void> _cancelReschedule() async {
    // Capture api before any async gap
    final api = Provider.of<ApiService>(context, listen: false);

    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        title: Text(
          'Batalkan Reschedule?',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 16),
        ),
        content: Text(
          'Permintaan reschedule yang sudah diajukan akan dibatalkan. Anda bisa mengajukan ulang nanti.',
          style: GoogleFonts.hankenGrotesk(fontSize: 13.5, height: 1.4),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text('Kembali', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.outline)),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text('Ya, Batalkan', style: GoogleFonts.hankenGrotesk(color: const Color(0xFFDC2626), fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
    if (confirm != true) return;

    setState(() => _isSubmitting = true);
    final result = await api.cancelReschedule(widget.booking.uuid);
    if (!mounted) return;
    setState(() => _isSubmitting = false);
    if (result['success'] == true) {
      MountainSnackbar.success(context, result['message'] ?? '');
    } else {
      MountainSnackbar.error(context, result['message'] ?? '');
    }
    if (result['success'] == true) {
      Navigator.pop(context, true);
    }
  }

  Future<void> _submitReschedule() async {
    if (_selectedDate == null) return;
    final api = Provider.of<ApiService>(context, listen: false);
    final formattedDate = DateFormat('yyyy-MM-dd').format(_selectedDate!);
    setState(() => _isSubmitting = true);
    final result = await api.requestReschedule(widget.booking.uuid, formattedDate);
    if (!mounted) return;
    setState(() => _isSubmitting = false);
    if (result['success'] == true) {
      MountainSnackbar.success(context, result['message'] ?? '');
    } else {
      MountainSnackbar.error(context, result['message'] ?? '');
    }
    if (result['success'] == true) {
      Navigator.pop(context, true);
    }
  }
}
