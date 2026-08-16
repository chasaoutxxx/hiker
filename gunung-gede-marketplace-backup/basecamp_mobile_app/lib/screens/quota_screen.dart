import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/widgets/notification_icon_widget.dart';
import '../core/theme/app_colors.dart';

class QuotaScreen extends StatefulWidget {
  const QuotaScreen({super.key});

  @override
  State<QuotaScreen> createState() => _QuotaScreenState();
}

class _QuotaScreenState extends State<QuotaScreen> {
  bool _isLoading = false;
  String? _errorMsg;
  Map<String, dynamic>? _tnggpQuotaData;
  bool _isLoadingTnggp = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadQuotas();
      _loadTnggpQuota();
    });
  }

  Future<void> _loadTnggpQuota() async {
    if (!mounted) return;
    setState(() => _isLoadingTnggp = true);
    final api = Provider.of<ApiService>(context, listen: false);
    final res = await api.fetchTnggpQuota();
    if (mounted) {
      setState(() {
        _tnggpQuotaData = res;
        _isLoadingTnggp = false;
      });
    }
  }

  Future<void> _loadQuotas() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMsg = null;
    });
    final api = Provider.of<ApiService>(context, listen: false);
    try {
      await api.fetchQuotas();
    } catch (e) {
      if (mounted) {
        setState(() => _errorMsg = e.toString().replaceAll('Exception: ', ''));
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _showSuccess(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(children: [
          const Icon(Icons.check_circle_rounded, color: Colors.white, size: 18),
          const SizedBox(width: 8),
          Expanded(child: Text(msg, style: const TextStyle(fontWeight: FontWeight.w600))),
        ]),
        backgroundColor: AppColors.success,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        margin: const EdgeInsets.all(16),
      ),
    );
  }

  void _showError(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(children: [
          const Icon(Icons.error_outline_rounded, color: Colors.white, size: 18),
          const SizedBox(width: 8),
          Expanded(child: Text(msg)),
        ]),
        backgroundColor: AppColors.error,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        margin: const EdgeInsets.all(16),
      ),
    );
  }

  Future<void> _showEditDialog(ApiService api, String date, int currentLimit) async {
    HapticFeedback.mediumImpact();
    await showDialog(
      context: context,
      barrierDismissible: false,
      builder: (dialogCtx) {
        return _EditQuotaDialog(
          api: api,
          date: date,
          currentLimit: currentLimit,
          onSuccess: (msg) {
            if (mounted) _showSuccess(msg);
          },
          onError: (msg) {
            if (mounted) _showError(msg);
          },
        );
      },
    );
  }

  String _formatDateDisplay(String dateStr) {
    try {
      final dt = DateTime.parse(dateStr);
      final days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
      final months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
      ];
      return '${days[dt.weekday - 1]}, ${dt.day} ${months[dt.month - 1]}';
    } catch (_) {
      return dateStr;
    }
  }

  bool _isToday(String dateStr) {
    try {
      final dt = DateTime.parse(dateStr);
      final now = DateTime.now();
      return dt.year == now.year && dt.month == now.month && dt.day == now.day;
    } catch (_) {
      return false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(
          'Kelola Kuota Harian',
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
        actions: [
          IconButton(
            icon: _isLoading
                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                : const Icon(Icons.refresh_rounded, color: AppColors.forestGreen),
            onPressed: _isLoading ? null : _loadQuotas,
          ),
          const NotificationIconWidget(),
          const SizedBox(width: 8),
        ],
      ),
      body: _buildBody(api),
    );
  }

  Widget _buildBody(ApiService api) {
    if (_isLoading && api.quotas.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_errorMsg != null && api.quotas.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(32),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.cloud_off_rounded, size: 64, color: Color(0xFFCBD5E1)),
              const SizedBox(height: 16),
              Text('Gagal Memuat Data', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 16)),
              const SizedBox(height: 8),
              Text(_errorMsg!, textAlign: TextAlign.center, style: TextStyle(color: Colors.grey[600], fontSize: 13)),
              const SizedBox(height: 24),
              ElevatedButton(
                onPressed: _loadQuotas,
                style: ElevatedButton.styleFrom(backgroundColor: AppColors.forestGreen),
                child: const Text('Coba Lagi', style: TextStyle(color: Colors.white)),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: () async {
        await _loadQuotas();
        await _loadTnggpQuota();
      },
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          _buildSummaryCard(api),
          const SizedBox(height: 16),
          _buildTnggpQuotaSection(api),
          const SizedBox(height: 24),
          Row(
            children: [
              const Icon(Icons.calendar_month_rounded, size: 18, color: AppColors.forestGreen),
              const SizedBox(width: 8),
              Text(
                'JADWAL KUOTA MENDATANG',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12,
                  fontWeight: FontWeight.w900,
                  color: AppColors.forestGreen,
                  letterSpacing: 1.0,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          ...api.quotas.map((q) => _buildQuotaItem(api, q)),
          const SizedBox(height: 40),
        ],
      ),
    );
  }

  /// Format tanggal API ke bahasa Indonesia: "Sabtu, 16/08/2026".
  String _formatTanggalId(String raw) {
    final match = RegExp(r'(\d{4})-(\d{2})-(\d{2})').firstMatch(raw);
    if (match == null) return raw;
    final year = int.parse(match.group(1)!);
    final month = int.parse(match.group(2)!);
    final day = int.parse(match.group(3)!);
    final dt = DateTime(year, month, day);
    const hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    final namaHari = hari[dt.weekday - 1];
    final tgl = '${day.toString().padLeft(2, '0')}/${month.toString().padLeft(2, '0')}/$year';
    return '$namaHari, $tgl';
  }

  Widget _buildTnggpQuotaSection(ApiService api) {
    if (_isLoadingTnggp) {
      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFF1F5F9)),
        ),
        child: const Row(
          children: [
            SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.forestGreen)),
            SizedBox(width: 10),
            Text('Memuat sisa kuota resmi TNGGP...', style: TextStyle(fontSize: 12, color: Colors.grey)),
          ],
        ),
      );
    }

    if (_tnggpQuotaData == null) return const SizedBox.shrink();

    final rootData = _tnggpQuotaData!['data'] is Map
        ? _tnggpQuotaData!['data'] as Map<String, dynamic>
        : _tnggpQuotaData!;

    final active = rootData['active'] == true || _tnggpQuotaData!['active'] == true;
    final List<dynamic> days = rootData['data'] is List
        ? rootData['data'] as List<dynamic>
        : (_tnggpQuotaData!['data'] is List ? _tnggpQuotaData!['data'] as List<dynamic> : []);

    if (!active || days.isEmpty) return const SizedBox.shrink();

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(color: const Color(0xFFF1F5F9)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 4,
                height: 18,
                decoration: BoxDecoration(
                  color: const Color(0xFF012D1D),
                  borderRadius: BorderRadius.circular(3),
                ),
              ),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  'KUOTA RESMI TNGGP (30 HARI)',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w900,
                    color: const Color(0xFF012D1D),
                    letterSpacing: 0.3,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                for (var index = 0; index < days.length; index++) ...[
                  if (index > 0) const SizedBox(width: 10),
                  Builder(
                    builder: (context) {
                      final item = days[index] as Map<String, dynamic>;
                final tgl = _formatTanggalId(item['tanggal'] ?? item['raw_date'] ?? '');
                final isTutup = item['tutup'] == true;
                final liburDesc = item['libur_desc'] ?? '';
                
                int parseQuota(dynamic val) {
                  if (val == null) return 0;
                  if (val is int) return val;
                  String str = val.toString().toLowerCase().replaceAll(' sisa', '').trim();
                  return int.tryParse(str) ?? 0;
                }

                final cb = parseQuota(item['cibodas']);
                final gp = parseQuota(item['gunung_putri']);
                final sb = parseQuota(item['selabintana']);

                final now = DateTime.now();
                final todayStr = '${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}';
                final rawDate = item['raw_date'] ?? '';
                final isToday = rawDate == todayStr;

                Widget buildGateRow(String name, int val) {
                  final isZero = val <= 0 || isTutup;
                  return Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    margin: const EdgeInsets.only(bottom: 2),
                    decoration: BoxDecoration(
                      color: isZero ? const Color(0xFFFEF2F2) : const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          name,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFF334155),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                          decoration: BoxDecoration(
                            color: isZero ? const Color(0xFFDC2626) : const Color(0xFF016038),
                            borderRadius: BorderRadius.circular(4),
                          ),
                          child: Text(
                            isTutup ? 'Tutup' : (val == 0 ? 'Penuh' : '$val'),
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10,
                              fontWeight: FontWeight.w900,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }

                return Container(
                  width: 155,
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: isToday
                          ? const Color(0xFF0D9488)
                          : const Color(0xFFE2E8F0),
                      width: isToday ? 1.8 : 1.0,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: isToday
                            ? const Color(0xFF0D9488).withValues(alpha: 0.12)
                            : Colors.black.withValues(alpha: 0.03),
                        blurRadius: isToday ? 8 : 4,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    children: [
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                        decoration: BoxDecoration(
                          color: isToday
                              ? const Color(0xFF012D1D)
                              : (isTutup
                                  ? const Color(0xFF475569)
                                  : const Color(0xFFF1F5F9)),
                          borderRadius: const BorderRadius.vertical(top: Radius.circular(8)),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(
                              child: Text(
                                tgl,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w900,
                                  color: isToday || isTutup ? Colors.white : const Color(0xFF012D1D),
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            if (isToday)
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                                decoration: BoxDecoration(
                                  color: const Color(0xFF0D9488),
                                  borderRadius: BorderRadius.circular(4),
                                ),
                                child: Text(
                                  'HARI INI',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 8,
                                    fontWeight: FontWeight.w900,
                                    color: Colors.white,
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.all(7.0),
                        child: isTutup
                            ? Container(
                                height: 80,
                                alignment: Alignment.center,
                                child: Text(
                                  liburDesc.isNotEmpty ? liburDesc : 'Jalur Ditutup',
                                  textAlign: TextAlign.center,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 10,
                                    fontWeight: FontWeight.w800,
                                    color: const Color(0xFFDC2626),
                                  ),
                                ),
                              )
                            : Column(
                                children: [
                                  buildGateRow('Cibodas', cb),
                                  buildGateRow('G. Putri', gp),
                                  buildGateRow('Selabintana', sb),
                                ],
                              ),
                      ),
                    ],
                  ),
                      );
                    },
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSummaryCard(ApiService api) {
    final now = DateTime.now();
    final todayStr = '${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}';
    final today = api.quotas.firstWhere(
      (q) => q['date'].toString() == todayStr,
      orElse: () => {'quota_limit': 0, 'quota_used': 0, 'date': todayStr},
    );

    final limit = int.tryParse(today['quota_limit'].toString()) ?? 0;
    final used = int.tryParse(today['quota_used'].toString()) ?? 0;
    final percent = limit > 0 ? (used / limit) : 0.0;

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppColors.forestGreen, AppColors.mossGreen],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'KONDISI KUOTA HARI INI',
                style: TextStyle(color: Colors.white70, fontWeight: FontWeight.bold, fontSize: 10, letterSpacing: 1.0),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Text(
                  DateFormat('dd MMM yyyy').format(now),
                  style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '$used / $limit',
                      style: const TextStyle(color: Colors.white, fontSize: 32, fontWeight: FontWeight.w900),
                    ),
                    const Text(
                      'Kuota Terpakai (Orang)',
                      style: TextStyle(color: Colors.white70, fontSize: 12),
                    ),
                  ],
                ),
              ),
              Stack(
                alignment: Alignment.center,
                children: [
                  SizedBox(
                    width: 60,
                    height: 60,
                    child: CircularProgressIndicator(
                      value: percent,
                      strokeWidth: 8,
                      backgroundColor: Colors.white.withValues(alpha: 0.1),
                      valueColor: const AlwaysStoppedAnimation<Color>(Colors.white),
                    ),
                  ),
                  Text(
                    '${(percent * 100).toInt()}%',
                    style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 12),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 20),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: () => _showEditDialog(api, todayStr, limit),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.white,
                foregroundColor: AppColors.forestGreen,
                elevation: 0,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                padding: const EdgeInsets.symmetric(vertical: 12),
              ),
              child: const Text('Ubah Batas Kuota Hari Ini', style: TextStyle(fontWeight: FontWeight.w900)),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuotaItem(ApiService api, Map<String, dynamic> q) {
    final dateStr = q['date'].toString();
    final isToday = _isToday(dateStr);
    if (isToday) return const SizedBox.shrink();

    final limit = int.tryParse(q['quota_limit'].toString()) ?? 0;
    final used = int.tryParse(q['quota_used'].toString()) ?? 0;
    final available = limit - used;
    final ratio = limit > 0 ? (used / limit) : 0.0;

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: Color(0xFFF1F5F9)),
      ),
      child: InkWell(
        onTap: () => _showEditDialog(api, dateStr, limit),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          child: Column(
            children: [
              Row(
                children: [
                  const Icon(Icons.event_available_rounded, color: AppColors.forestGreen, size: 22),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _formatDateDisplay(dateStr),
                          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 14, color: AppColors.charcoal),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '$limit kuota harian tersedia',
                          style: TextStyle(color: Colors.grey[400], fontSize: 11),
                        ),
                      ],
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text(
                        '$available',
                        style: GoogleFonts.hankenGrotesk(
                          fontWeight: FontWeight.w900,
                          fontSize: 16,
                          color: available < 10 ? AppColors.error : AppColors.forestGreen,
                        ),
                      ),
                      Text('SISA', style: TextStyle(fontSize: 8, fontWeight: FontWeight.bold, color: Colors.grey[400])),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 12),
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: LinearProgressIndicator(
                  value: ratio.clamp(0.0, 1.0),
                  minHeight: 5,
                  backgroundColor: const Color(0xFFF1F5F9),
                  color: ratio > 0.9 ? AppColors.error : (ratio > 0.7 ? Colors.orange : AppColors.forestGreen),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _EditQuotaDialog extends StatefulWidget {
  final ApiService api;
  final String date;
  final int currentLimit;
  final Function(String) onSuccess;
  final Function(String) onError;

  const _EditQuotaDialog({
    required this.api,
    required this.date,
    required this.currentLimit,
    required this.onSuccess,
    required this.onError,
  });

  @override
  State<_EditQuotaDialog> createState() => _EditQuotaDialogState();
}

class _EditQuotaDialogState extends State<_EditQuotaDialog> {
  late TextEditingController _ctrl;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _ctrl = TextEditingController(text: widget.currentLimit.toString());
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      title: Text('Atur Batas Kuota', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 18)),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Tanggal: ${widget.date}', style: TextStyle(color: Colors.grey[600], fontSize: 12, fontWeight: FontWeight.bold)),
          const SizedBox(height: 16),
          TextField(
            controller: _ctrl,
            keyboardType: TextInputType.number,
            autofocus: true,
            decoration: InputDecoration(
              labelText: 'Jumlah Kuota Maksimal',
              hintText: 'Misal: 100',
              prefixIcon: const Icon(Icons.people_alt_rounded),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(16)),
            ),
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: _saving ? null : () => Navigator.pop(context),
          child: Text('Batal', style: TextStyle(color: Colors.grey[600], fontWeight: FontWeight.bold)),
        ),
        ElevatedButton(
          onPressed: _saving ? null : _handleSave,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.forestGreen,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          ),
          child: _saving
              ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
              : const Text('Simpan Perubahan', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
        ),
      ],
    );
  }

  Future<void> _handleSave() async {
    final limit = int.tryParse(_ctrl.text);
    if (limit == null || limit < 0) return;
    setState(() => _saving = true);
    try {
      await widget.api.updateQuota(widget.date, limit);
      if (mounted) {
        Navigator.pop(context);
        widget.onSuccess('Batas kuota berhasil diperbarui.');
      }
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        widget.onError(e.toString().replaceAll('Exception: ', ''));
      }
    }
  }
}
