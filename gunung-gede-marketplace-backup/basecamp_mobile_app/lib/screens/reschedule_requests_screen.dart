import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/empty_state_widget.dart';

class RescheduleRequestsScreen extends StatefulWidget {
  const RescheduleRequestsScreen({super.key});

  @override
  State<RescheduleRequestsScreen> createState() => _RescheduleRequestsScreenState();
}

class _RescheduleRequestsScreenState extends State<RescheduleRequestsScreen> {
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _fetchData();
  }

  Future<void> _fetchData() async {
    setState(() => _isLoading = true);
    try {
      await Provider.of<ApiService>(context, listen: false).fetchRescheduleRequests();
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final requests = api.rescheduleRequests;

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(
          'Permintaan Reschedule',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18),
        ),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: const Color(0xFFF1F5F9), height: 1.0),
        ),
      ),
      body: _isLoading && requests.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _fetchData,
              color: AppColors.forestGreen,
              child: requests.isEmpty
                  ? EmptyStateWidget(
                      icon: Icons.published_with_changes_rounded,
                      title: 'Tidak Ada Permintaan',
                      subtitle: 'Belum ada pengajuan perubahan jadwal pendakian dari pendaki.',
                      onRetry: _fetchData,
                    )
                  : ListView.builder(
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 20),
                      itemCount: requests.length,
                      itemBuilder: (context, index) {
                        final r = requests[index];
                        return _buildRequestCard(r, api);
                      },
                    ),
            ),
    );
  }

  Widget _buildRequestCard(Map<String, dynamic> r, ApiService api) {

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.published_with_changes_rounded, color: AppColors.forestGreen, size: 22),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            r['booking_code'] ?? '',
                            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14, color: AppColors.charcoal),
                          ),
                          Text(
                            r['customer_name'] ?? 'N/A',
                            style: TextStyle(color: AppColors.stoneGray, fontSize: 11, fontWeight: FontWeight.w600),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                      decoration: BoxDecoration(
                        color: AppColors.warning,
                        borderRadius: BorderRadius.circular(100),
                      ),
                      child: Text(
                        'PENDING',
                        style: GoogleFonts.hankenGrotesk(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w900),
                      ),
                    ),
                  ],
                ),
                const Divider(height: 20, color: Color(0xFFF1F5F9)),

                // Date Change Visual
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: _dateCol('JADWAL LAMA', r['check_in_date'], AppColors.error),
                      ),
                      const Icon(Icons.arrow_forward_rounded, color: Colors.grey, size: 16),
                      Expanded(
                        child: _dateCol('JADWAL BARU', r['reschedule_requested_to'], AppColors.forestGreen),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          _buildActionButtons(r),
        ],
      ),
    );
  }

  Widget _dateCol(String label, dynamic date, Color color) {
    return Column(
      children: [
        Text(
          label,
          style: GoogleFonts.hankenGrotesk(fontSize: 8, fontWeight: FontWeight.w900, color: Colors.grey[400], letterSpacing: 0.5),
        ),
        const SizedBox(height: 4),
        FittedBox(
          fit: BoxFit.scaleDown,
          child: Text(
            DateFormatter.formatDate(date),
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 13, color: color),
          ),
        ),
      ],
    );
  }

  Widget _buildActionButtons(Map<String, dynamic> r) {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
      child: Row(
        children: [
          Expanded(
            child: OutlinedButton(
              onPressed: () => _handleAction(r, approve: false),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.error,
                side: const BorderSide(color: Color(0xFFFCA5A5)),
                shape: const StadiumBorder(),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              child: Text('Tolak', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800)),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            flex: 2,
            child: ElevatedButton(
              onPressed: () => _handleAction(r, approve: true),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.forestGreen,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: const StadiumBorder(),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              child: Text('Setujui Perubahan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800)),
            ),
          ),
        ],
      ),
    );
  }



  void _handleAction(Map<String, dynamic> r, {required bool approve}) async {
    HapticFeedback.mediumImpact();

    final oldDate = DateFormatter.formatDate(r['check_in_date']);
    final newDate = DateFormatter.formatDate(r['reschedule_requested_to']);
    final uuid = r['uuid'] ?? '';

    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          approve ? 'Setujui Reschedule?' : 'Tolak Reschedule?',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, color: AppColors.charcoal),
        ),
        content: RichText(
          text: TextSpan(
            style: GoogleFonts.hankenGrotesk(color: AppColors.stoneGray, fontSize: 14, height: 1.5),
            children: [
              TextSpan(text: approve ? 'Anda akan menyetujui perubahan jadwal dari:\n\n' : 'Anda akan menolak perubahan jadwal dari:\n\n'),
              TextSpan(text: 'Tanggal Lama: ', style: const TextStyle(fontWeight: FontWeight.bold)),
              TextSpan(text: '$oldDate\n', style: const TextStyle(color: AppColors.error, decoration: TextDecoration.lineThrough)),
              TextSpan(text: 'Tanggal Baru: ', style: const TextStyle(fontWeight: FontWeight.bold)),
              TextSpan(text: newDate, style: const TextStyle(color: AppColors.forestGreen, fontWeight: FontWeight.bold)),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text('Batal', style: GoogleFonts.hankenGrotesk(color: Colors.grey[600], fontWeight: FontWeight.w700)),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: approve ? AppColors.forestGreen : AppColors.error,
              elevation: 0,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            child: Text(approve ? 'Ya, Setujui' : 'Ya, Tolak', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, color: Colors.white)),
          ),
        ],
      ),
    );

    if (confirm != true) return;

    if (!mounted) return;
    setState(() => _isLoading = true);
    final api = Provider.of<ApiService>(context, listen: false);
    final success = approve
        ? await api.approveReschedule(uuid)
        : await api.rejectReschedule(uuid);

    if (mounted) {
      setState(() => _isLoading = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(success
              ? (approve ? 'Jadwal baru telah disetujui.' : 'Permintaan reschedule ditolak.')
              : 'Gagal memproses permintaan.'),
          backgroundColor: success ? AppColors.success : AppColors.error,
          behavior: SnackBarBehavior.floating,
        ),
      );
      if (success) _fetchData();
    }
  }
}
