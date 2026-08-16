import 'dart:io';
import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:image_picker/image_picker.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:path_provider/path_provider.dart';
import 'package:path/path.dart' as p;
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/utils/api_config.dart';
import '../services/api_service.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../core/widgets/optimized_image.dart';
import 'payment_webview_screen.dart';
import 'booking_success_screen.dart';
import 'main_navigation_screen.dart';

class PaymentScreen extends StatefulWidget {
  final String paymentUuid;
  final double amount;
  final String? bookingUuid;
  final bool isRental;

  const PaymentScreen({
    super.key,
    required this.paymentUuid,
    required this.amount,
    this.bookingUuid,
    this.isRental = false,
  });

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  File? _proofImage;
  bool _isUploading = false;
  bool _isLoadingData = true;
  final _picker = ImagePicker();
  Map<String, dynamic>? _booking;
  List<dynamic> _paymentMethods = [];
  String? _selectedMethod;
  int _deadlineHours = 24;
  bool _showManualTab = true;
  bool _hasManual = false;
  bool _hasOnline = false;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    final api = Provider.of<ApiService>(context, listen: false);

    if (widget.bookingUuid != null) {
      final data = await api.fetchBookingDetail(widget.bookingUuid!);
      if (mounted && data != null) {
        setState(() => _booking = data);
      }
    }

    final methods = await api.fetchPaymentSettings();
    if (mounted) {
      setState(() {
        _paymentMethods = methods;
        if (methods.isNotEmpty) {
          final online = methods.whereType<Map<String, dynamic>>().where((m) => _isOnlineType(m['type']?.toString() ?? '')).toList();
          final manual = methods.whereType<Map<String, dynamic>>().where((m) => !_isOnlineType(m['type']?.toString() ?? '')).toList();
          _hasManual = manual.isNotEmpty;
          _hasOnline = online.isNotEmpty;
          _showManualTab = manual.isNotEmpty;
          final preferred = online.isNotEmpty && manual.isEmpty ? online.first : methods.first;
          if (preferred is Map) {
            _selectedMethod = preferred['type']?.toString();
          }
        }
        _isLoadingData = false;
      });
    }

    final deadlineHours = await api.fetchPaymentDeadlineHours();
    if (mounted && deadlineHours > 0) {
      setState(() => _deadlineHours = deadlineHours);
    }
  }

  bool _isOnlineType(String type) {
    final t = type.toLowerCase();
    return t.contains('ipaymu');
  }

  List<Map<String, dynamic>> get _manualMethods => _paymentMethods
      .whereType<Map<String, dynamic>>()
      .where((m) => !_isOnlineType(m['type']?.toString() ?? ''))
      .toList();

  List<Map<String, dynamic>> get _onlineMethods => _paymentMethods
      .whereType<Map<String, dynamic>>()
      .where((m) => _isOnlineType(m['type']?.toString() ?? ''))
      .toList();

  @override
  void dispose() {
    super.dispose();
  }

  Future<void> _refreshBooking() async {
    if (widget.bookingUuid == null) return;
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchBookingDetail(widget.bookingUuid!);
    if (mounted && data != null) {
      setState(() => _booking = data);
    }
  }

  

  Future<void> _pickImage(ImageSource source) async {
    final picked = await _picker.pickImage(
      source: source,
      maxWidth: 1200,
      maxHeight: 1200,
      imageQuality: 85,
    );
    if (picked != null) {
      final file = File(picked.path);
      File? resultFile = file;
      try {
        final dir = await getTemporaryDirectory();
        final targetPath = p.join(dir.path, 'compressed_proof_${DateTime.now().millisecondsSinceEpoch}.jpg');
        final compressed = await FlutterImageCompress.compressAndGetFile(
          file.absolute.path,
          targetPath,
          quality: 70,
          format: CompressFormat.jpeg,
        );
        if (compressed != null) {
          resultFile = File(compressed.path);
        }
      } catch (e) {
        debugPrint('Compression error: $e');
      }
      setState(() => _proofImage = resultFile);
    }
  }

  void _showImageSourceDialog() {
    showModalBottomSheet(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.camera_alt),
              title: const Text('Ambil Foto'),
              onTap: () {
                Navigator.pop(ctx);
                _pickImage(ImageSource.camera);
              },
            ),
            ListTile(
              leading: const Icon(Icons.photo_library),
              title: const Text('Pilih dari Galeri'),
              onTap: () {
                Navigator.pop(ctx);
                _pickImage(ImageSource.gallery);
              },
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _handleUpload() async {
    if (_isUploading) return;
    if (_proofImage == null) {
      MountainSnackbar.info(context, 'Silakan pilih bukti transfer terlebih dahulu');
      return;
    }

    setState(() => _isUploading = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = widget.isRental
        ? await api.uploadRentalProof(widget.paymentUuid, _proofImage!.path)
        : await api.uploadPaymentProof(widget.paymentUuid, _proofImage!.path);

    if (!mounted) return;
    setState(() => _isUploading = false);

    if (result['success'] == true) {
      MountainSnackbar.success(context, result['message'] ?? '');
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const MainNavigationScreen()),
        (route) => false,
      );
    } else {
      MountainSnackbar.error(context, result['message'] ?? '');
    }
  }

  void _copyToClipboard(String text) {
    Clipboard.setData(ClipboardData(text: text));
    MountainSnackbar.success(context, 'Tersalin!');
  }

  String? _getBookingStatus() {
    if (_booking == null) return null;
    final bookingStatus = _booking!['status'] as String?;
    if (bookingStatus != null && bookingStatus != 'pending') {
      return bookingStatus;
    }
    final payments = _booking!['payments'] as List?;
    if (payments != null && payments.isNotEmpty) {
      final p = payments.whereType<Map<String, dynamic>>().firstWhere(
        (p) => p['uuid'] == widget.paymentUuid,
        orElse: () => <String, dynamic>{},
      );
      return p['status'] as String?;
    }
    return bookingStatus;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Pembayaran',
        actions: [
          IconButton(
            icon: const Icon(Icons.help_outline_rounded, color: GedeTrekColors.primary),
            onPressed: () {
              final onlineLabel = _onlineMethods.isNotEmpty
                  ? _onlineMethods.first['label']?.toString()
                  : null;
              showDialog(
                context: context,
                builder: (ctx) => AlertDialog(
                  title: Text('Butuh Bantuan?', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold)),
                  content: Text(
                    onlineLabel != null
                        ? 'Anda dapat membayar secara instan melalui $onlineLabel yang terverifikasi otomatis, atau transfer ke salah satu rekening resmi lalu unggah bukti transfer untuk diverifikasi admin.'
                        : 'Silakan lakukan transfer ke salah satu rekening bank resmi di bawah ini, kemudian unggah foto bukti transfer yang sah agar pesanan dapat segera diverifikasi oleh tim admin.',
                    style: GoogleFonts.hankenGrotesk(height: 1.4),
                  ),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.pop(ctx),
                      child: Text('Tutup', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.primary, fontWeight: FontWeight.bold)),
                    ),
                  ],
                ),
              );
            },
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(
            color: GedeTrekColors.surfaceContainerLow,
            height: 1.0,
          ),
        ),
      ),
      body: _isLoadingData
          ? const Center(child: CircularProgressIndicator(color: GedeTrekColors.primary))
          : _buildBody(),
    );
  }

  Widget _buildBody() {
    final status = _getBookingStatus();

    if (status == 'menunggu_konfirmasi') {
      return _buildWaitingForConfirmation();
    }
    if (status == 'ditolak' || status == 'rejected') {
      return _buildRejected();
    }
    return _buildPaymentForm();
  }

  Widget _buildWaitingForConfirmation() {
    final bookingCode = _booking?['booking_code'] ?? '-';
    final total = SafeParser.parseDouble(_booking?['total_amount'] ?? widget.amount);

    return SingleChildScrollView(
      padding: const EdgeInsets.all(24),
      child: Column(
        children: [
          const SizedBox(height: 40),
          Container(
            width: 80, height: 80,
            decoration: BoxDecoration(color: GedeTrekColors.surfaceContainerLow, shape: BoxShape.circle),
            child: Icon(Icons.hourglass_bottom, size: 36, color: GedeTrekColors.primary),
          ),
          const SizedBox(height: 24),
          Text('Menunggu Konfirmasi Pembayaran',
            style: GoogleFonts.hankenGrotesk(fontSize: 20, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 12),
          Text('Bukti pembayaran Anda sudah kami terima. Saat ini sedang diverifikasi oleh admin/basecamp.',
            style: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.textSecondary),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 24),
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.04),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              children: [
                _infoRow('Kode Booking', bookingCode.toString(), color: GedeTrekColors.primary),
                const Divider(height: 20),
                _infoRow('Status', 'Menunggu Konfirmasi', color: Colors.purple.shade700),
                const Divider(height: 20),
                _infoRow('Total Bayar', CurrencyFormatter.format(total), color: GedeTrekColors.onSurface),
              ],
            ),
          ),
          const SizedBox(height: 32),
          OutlinedButton.icon(
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back, size: 16),
            label: Text('Kembali ke Dashboard', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700, fontSize: 12)),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
              shape: const StadiumBorder(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRejected() {
    final reason = _booking?['cancellation_reason'] as String?;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(24),
      child: Column(
        children: [
          const SizedBox(height: 40),
          Container(
            width: 80, height: 80,
            decoration: BoxDecoration(color: GedeTrekColors.errorContainer, shape: BoxShape.circle),
            child: Icon(Icons.cancel, size: 36, color: GedeTrekColors.error),
          ),
          const SizedBox(height: 24),
          Text('Pembayaran Ditolak',
            style: GoogleFonts.hankenGrotesk(fontSize: 20, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 12),
          Text('Maaf, pembayaran Anda tidak dapat diterima. Silakan hubungi admin/basecamp untuk informasi lebih lanjut.',
            style: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.textSecondary),
            textAlign: TextAlign.center,
          ),
          if (reason != null && reason.isNotEmpty) ...[
            const SizedBox(height: 20),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: GedeTrekColors.errorContainer,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.red.shade200),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Alasan Penolakan:',
                    style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.red.shade800, letterSpacing: 1),
                  ),
                  const SizedBox(height: 4),
                  Text(reason, style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.error)),
                ],
              ),
            ),
          ],
          const SizedBox(height: 32),
          OutlinedButton.icon(
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back, size: 16),
            label: Text('Kembali ke Dashboard', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700, fontSize: 12)),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
              shape: const StadiumBorder(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPaymentForm() {
    return SingleChildScrollView(
      padding: EdgeInsets.only(left: 16, right: 16, top: 16, bottom: MediaQuery.of(context).viewInsets.bottom + 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildAmountCard(),
          const SizedBox(height: 16),
          _buildExpiryWarning(),
          const SizedBox(height: 16),
          _buildInstructionBanner(),
          const SizedBox(height: 16),
          if (_hasManual && _hasOnline) ...[
            _buildTabSelector(),
            const SizedBox(height: 16),
          ],
          _buildPaymentMethodsCard(),
          if (_booking != null) ...[
            const SizedBox(height: 16),
            _buildBookingSummary(),
          ],
          const SizedBox(height: 16),
          _buildUploadSection(),
          const SizedBox(height: 24),
          _buildUploadButton(),
          const SizedBox(height: 40),
        ],
      ),
    );
  }

  Widget _buildAmountCard() {
    final rawTotal = SafeParser.parseDouble(_booking?['total_amount'] ?? widget.amount);
    final total = rawTotal;

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.5)),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Text(
              _selectedMethod != null && _isOnlineType(_selectedMethod!)
                  ? 'Total Pembayaran'
                  : 'Total Pembayaran Transfer',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: GedeTrekColors.onSurface,
              ),
            ),
          ),
          const SizedBox(width: 8),
          Text(
            CurrencyFormatter.format(total),
            style: GoogleFonts.hankenGrotesk(
              fontSize: 20,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildExpiryWarning() {
    final createdAt = _booking?['created_at'] as String?;
    if (createdAt == null) return const SizedBox.shrink();

    final created = DateTime.tryParse(createdAt);
    if (created == null) return const SizedBox.shrink();

    final expiresAt = created.add(Duration(hours: _deadlineHours));
    if (expiresAt.difference(DateTime.now()).isNegative) {
      return const SizedBox.shrink();
    }

    return _PaymentCountdown(expiresAt: expiresAt);
  }

  Widget _buildInstructionBanner() {
    final bool onlyOnline = _manualMethods.isEmpty && _onlineMethods.isNotEmpty;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Petunjuk Pembayaran',
            style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
          ),
          const SizedBox(height: 6),
          Text(
            onlyOnline 
                ? 'Selesaikan pembayaran menggunakan metode online instan. Pembayaran Anda akan diverifikasi secara otomatis oleh sistem dalam hitungan detik.'
                : 'Transfer sesuai total tagihan ke salah satu rekening resmi di bawah, lalu upload bukti transfer untuk verifikasi admin.',
            style: GoogleFonts.hankenGrotesk(fontSize: 11.5, color: GedeTrekColors.onSurfaceVariant, height: 1.4),
          ),
        ],
      ),
    );
  }

  Widget _buildTabSelector() {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: GedeTrekColors.surfaceContainerLow,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)),
      ),
      child: Row(
        children: [
          _buildTabButton(
            label: 'Bayar Instan',
            isIpaymuLogo: true,
            active: !_showManualTab,
            onTap: () => setState(() {
              _showManualTab = false;
              final online = _onlineMethods;
              if (online.isNotEmpty) _selectedMethod = online.first['type']?.toString();
            }),
          ),
          const SizedBox(width: 4),
          _buildTabButton(
            label: 'Transfer / QRIS',
            icon: Icons.qr_code_2_rounded,
            active: _showManualTab,
            onTap: () => setState(() {
              _showManualTab = true;
              final manual = _manualMethods;
              if (manual.isNotEmpty) _selectedMethod = manual.first['type']?.toString();
            }),
          ),
        ],
      ),
    );
  }

  Widget _buildTabButton({
    required String label,
    IconData? icon,
    bool isIpaymuLogo = false,
    required bool active,
    required VoidCallback onTap,
  }) {
    final activeBg = isIpaymuLogo ? const Color(0xFF0062CC) : GedeTrekColors.primary;
    return Expanded(
      child: GestureDetector(
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
          decoration: BoxDecoration(
            color: active ? activeBg : Colors.transparent,
            borderRadius: BorderRadius.circular(8),
            boxShadow: active
                ? [
                    BoxShadow(
                      color: activeBg.withValues(alpha: 0.25),
                      blurRadius: 6,
                      offset: const Offset(0, 2),
                    ),
                  ]
                : null,
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              if (isIpaymuLogo) ...[
                ColorFiltered(
                  colorFilter: ColorFilter.matrix(active
                      ? const [0, 0, 0, 0, 255, 0, 0, 0, 0, 255, 0, 0, 0, 0, 255, 0, 0, 0, 1, 0]
                      : const [0, 0, 0, 0, 0, 0, 0, 0, 0, 98, 0, 0, 0, 0, 204, 0, 0, 0, 1, 0]),
                  child: Image.asset(
                    'assets/images/ipaymu.png',
                    height: 13,
                    fit: BoxFit.contain,
                    errorBuilder: (context, error, stackTrace) => Icon(Icons.bolt, size: 14, color: active ? Colors.white : const Color(0xFF0062CC)),
                  ),
                ),
                const SizedBox(width: 5),
              ] else if (icon != null) ...[
                Icon(icon, size: 15, color: active ? Colors.white : GedeTrekColors.textSecondary),
                const SizedBox(width: 5),
              ],
              Flexible(
                child: Text(
                  label,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                    color: active ? Colors.white : GedeTrekColors.textSecondary,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPaymentMethodsCard() {
    if (_paymentMethods.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(20),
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
          children: [
            Icon(Icons.account_balance, size: 40, color: GedeTrekColors.outline),
            const SizedBox(height: 8),
            Text('Tidak Ada Metode Pembayaran Aktif',
              style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w700, color: GedeTrekColors.onSurface),
            ),
            const SizedBox(height: 4),
            Text('Hubungi admin pengelola platform.',
              style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.textSecondary),
            ),
          ],
        ),
      );
    }

    final allManual = _manualMethods;
    final allOnline = _onlineMethods;
    final manual = _showManualTab ? allManual : <Map<String, dynamic>>[];
    final online = _showManualTab ? <Map<String, dynamic>>[] : allOnline;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (manual.isNotEmpty) ...[
            Row(
              children: [
                Icon(Icons.account_balance, size: 18, color: GedeTrekColors.primary),
                const SizedBox(width: 8),
                Expanded(
                  child: Text('1. Transfer ke Rekening Tujuan',
                    style: GoogleFonts.hankenGrotesk(fontSize: 15, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            ...manual.map((method) => _buildPaymentMethodCard(
              method,
              selected: _selectedMethod == method['type'],
              onTap: () => setState(() => _selectedMethod = method['type']),
            )),
          ],
          if (online.isNotEmpty) ...[
            if (manual.isNotEmpty) const SizedBox(height: 16),
            Row(
              children: [
                const Icon(Icons.bolt, size: 18, color: GedeTrekColors.primary),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    manual.isNotEmpty ? '2. Bayar Online (Instan)' : '1. Bayar Online (Instan)',
                    style: GoogleFonts.hankenGrotesk(fontSize: 15, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              'Pembayaran akan diverifikasi otomatis oleh sistem dalam hitungan detik.',
              style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary, height: 1.4),
            ),
            const SizedBox(height: 16),
            ...online.map((method) => _buildPaymentMethodCard(
              method,
              selected: _selectedMethod == method['type'],
              onTap: () => setState(() => _selectedMethod = method['type']),
            )),
          ],
        ],
      ),
    );
  }

  Widget _getPaymentLogo(String type, {bool mini = false}) {
    String? logoFilename;
    final lowerType = type.toLowerCase();

    if (lowerType.contains('ipaymu')) {
      return Image.asset(
        'assets/images/ipaymu.png',
        width: mini ? 45.0 : 64.0,
        height: mini ? 26.0 : 36.0,
        fit: BoxFit.contain,
        errorBuilder: (context, error, stackTrace) => Icon(Icons.bolt, color: const Color(0xFF0062CC), size: mini ? 18 : 24),
      );
    }

    if (lowerType.contains('bca')) {
      logoFilename = 'bca.png';
    } else if (lowerType.contains('mandiri')) {
      logoFilename = 'mandiri.png';
    } else if (lowerType.contains('bni')) {
      logoFilename = 'bni.png';
    } else if (lowerType.contains('bri')) {
      logoFilename = 'bri.png';
    } else if (lowerType.contains('cimb')) {
      logoFilename = 'cimb.png';
    } else if (lowerType.contains('bsi')) {
      logoFilename = 'bsi.png';
    } else if (lowerType.contains('dana')) {
      logoFilename = 'dana.png';
    } else if (lowerType.contains('gopay')) {
      logoFilename = 'gopay.png';
    } else if (lowerType.contains('ovo')) {
      logoFilename = 'ovo.png';
    } else if (lowerType.contains('linkaja')) {
      logoFilename = 'linkaja.png';
    } else if (lowerType.contains('qris')) {
      logoFilename = 'qris.png';
    }

    if (lowerType.contains('qris')) {
      return Container(
        width: mini ? 45.0 : 64.0,
        height: mini ? 26.0 : 36.0,
        decoration: BoxDecoration(
          color: GedeTrekColors.surfaceContainerLow,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Icon(Icons.qr_code_2_rounded, color: GedeTrekColors.primary, size: mini ? 18 : 26),
      );
    }

    final double width = mini ? 45.0 : 64.0;
    final double height = mini ? 26.0 : 36.0;

    if (logoFilename != null) {
      final logoUrl = '${ApiConfig.serverBaseUrl}/images/banks/$logoFilename';
      return Container(
        width: width,
        height: height,
        padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
        decoration: BoxDecoration(
          color: Colors.white,
          border: Border.all(color: GedeTrekColors.surfaceContainerLow, width: 1),
          borderRadius: BorderRadius.circular(8),
        ),
        child: OptimizedImage(
          imageUrl: logoUrl,
          fit: BoxFit.contain,
          errorWidget: Icon(Icons.payment, color: GedeTrekColors.primary, size: mini ? 14 : 18),
        ),
      );
    }

    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: GedeTrekColors.surfaceContainerLow,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Icon(Icons.payment, color: GedeTrekColors.primary, size: mini ? 14 : 18),
    );
  }

  Widget _buildPaymentMethodCard(Map<String, dynamic> method, {bool selected = false, VoidCallback? onTap}) {
    final type = method['type'] as String? ?? '';
    final label = method['label'] as String? ?? '';
    final network = method['network'] as String? ?? '';
    final number = method['number'] as String? ?? '';
    final name = method['name'] as String? ?? '';

    Color accentColor;
    Color accentTextColor;
    final lowerType = type.toLowerCase();
    
    if (lowerType.contains('ipaymu')) {
      accentColor = const Color(0xFF0062CC);
      accentTextColor = const Color(0xFF0062CC);
    } else if (lowerType.contains('bca')) {
      accentColor = Colors.blue;
      accentTextColor = Colors.blue.shade800;
    } else if (lowerType.contains('dana')) {
      accentColor = Colors.cyan;
      accentTextColor = Colors.cyan.shade800;
    } else if (lowerType.contains('gopay')) {
      accentColor = Colors.purple;
      accentTextColor = Colors.purple.shade800;
    } else {
      accentColor = GedeTrekColors.primary;
      accentTextColor = GedeTrekColors.onSurface;
    }

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: selected
              ? accentColor.withValues(alpha: 0.06)
              : accentColor.withValues(alpha: 0.03),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: selected ? accentColor : accentColor.withValues(alpha: 0.15),
            width: selected ? 1.5 : 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                _getPaymentLogo(type),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 12.5, fontWeight: FontWeight.w800, color: accentTextColor)),
                      Text(network, style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary)),
                    ],
                  ),
                ),
                Icon(
                  selected ? Icons.check_circle_rounded : Icons.radio_button_unchecked,
                  size: 20,
                  color: selected ? accentColor : GedeTrekColors.outlineVariant,
                ),
              ],
            ),
            if (number.isNotEmpty) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: GedeTrekColors.surfaceContainerLow,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: GedeTrekColors.surfaceContainer),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(number,
                            style: GoogleFonts.hankenGrotesk(fontSize: 16, fontWeight: FontWeight.w900, color: GedeTrekColors.onSurface, letterSpacing: 1),
                          ),
                          Text('a/n $name',
                            style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ],
                      ),
                    ),
                    GestureDetector(
                      onTap: () => _copyToClipboard(number),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        decoration: BoxDecoration(
                          color: accentColor.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: accentColor.withValues(alpha: 0.3)),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(Icons.copy, size: 14, color: accentColor),
                            const SizedBox(width: 4),
                            Text('Salin', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: accentColor)),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            if (lowerType == 'qris') ...[
              const SizedBox(height: 12),
              Center(
                child: Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: accentColor.withValues(alpha: 0.2)),
                  ),
                  child: Column(
                    children: [
                      _buildQrisImage(method),
                      const SizedBox(height: 8),
                      Text('Scan QRIS untuk membayar, lalu upload bukti pembayaran.',
                        textAlign: TextAlign.center,
                        style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary, height: 1.3),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildQrisImage(Map<String, dynamic> method) {
    final qrisImageUrl = method['qris_image_url'] as String? ?? '';
    if (qrisImageUrl.isNotEmpty) {
      return ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: Image.network(
          qrisImageUrl,
          width: 160,
          height: 160,
          fit: BoxFit.contain,
          errorBuilder: (context, error, stackTrace) => _qrisPlaceholder(),
        ),
      );
    }
    return _qrisPlaceholder();
  }

  Widget _qrisPlaceholder() {
    return Container(
      width: 160,
      height: 160,
      decoration: BoxDecoration(
        color: GedeTrekColors.surfaceContainerLow,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainer),
      ),
      child: const Icon(Icons.qr_code_2_rounded, size: 64, color: GedeTrekColors.outline),
    );
  }

  Widget _buildBookingSummary() {
    final b = _booking!;
    final basecamp = b['basecamp'] as Map<String, dynamic>?;
    final package = b['package'] as Map<String, dynamic>?;
    final members = b['members'] as List?;
    final rentals = b['rentals'] as List?;
    final memberCount = members?.length ?? 1;
    final unitCost = SafeParser.parseDouble(b['package_price'] ?? b['unit_cost']);
    final totalDiscount = SafeParser.parseDouble(b['discount']);
    final tax = SafeParser.parseDouble(b['tax']);
    final ppnAmount = SafeParser.parseDouble(b['ppn_amount']);
    final ppnPercent = SafeParser.parseDouble(b['ppn_percent'] ?? b['ppn'] ?? 11);
    final totalAmount = SafeParser.parseDouble(b['total_amount'] ?? widget.amount);
    final bookingCode = b['booking_code'] as String? ?? '-';
    final checkInDate = DateFormatter.formatDate(b['check_in_date']);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.receipt, size: 18, color: GedeTrekColors.primary),
              const SizedBox(width: 8),
              Text('Rincian Pembayaran',
                style: GoogleFonts.hankenGrotesk(fontSize: 15, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
              ),
            ],
          ),
          const SizedBox(height: 16),
          _summaryField('KODE BOOKING', bookingCode, bold: true, color: GedeTrekColors.primary),
          if (basecamp != null) _summaryField('BASECAMP', basecamp['name'] as String? ?? '-'),
          if (package != null) _summaryField('PAKET', package['name'] as String? ?? '-'),
          _summaryField('TANGGAL MENDAKI', checkInDate),
          _summaryField('WAKTU BOOKING', b['created_at'] != null ? '${DateFormatter.formatJakartaTime(b['created_at'])} WIB' : '-'),
          _summaryField('JUMLAH ORANG', '$memberCount orang'),
          const Divider(height: 24),
          _summaryField('Harga Paket ($memberCount × ${CurrencyFormatter.format(unitCost)})', CurrencyFormatter.format(unitCost * memberCount)),
          if (rentals != null && rentals.isNotEmpty) ...[
            ...rentals.map((r) {
              final rental = r as Map<String, dynamic>;
              final equipment = rental['equipment'] as Map<String, dynamic>?;
              final equipmentName = equipment?['name'] as String? ?? rental['equipment_name'] as String? ?? 'Sewa Alat';
              final qty = SafeParser.parseDouble(rental['quantity'] ?? 1).toInt();
              final unitPrice = SafeParser.parseDouble(rental['unit_price'] ?? rental['price']);
              final subtotal = SafeParser.parseDouble(rental['subtotal']);
              final label = qty > 1 ? '$equipmentName ($qty×${CurrencyFormatter.format(unitPrice)})' : equipmentName;
              return _summaryField(label, CurrencyFormatter.format(subtotal > 0 ? subtotal : unitPrice * qty));
            }),
          ],
          if (totalDiscount > 0)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(
                children: [
                  Text('Diskon Kupon Promo', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w600, color: GedeTrekColors.error)),
                  const Spacer(),
                  Text('-${CurrencyFormatter.format(totalDiscount)}',
                    style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w800, color: GedeTrekColors.error),
                  ),
                ],
              ),
            ),
          _summaryField('Biaya Administrasi', CurrencyFormatter.format(tax)),
          if (ppnAmount > 0) _summaryField('PPN ${ppnPercent.toStringAsFixed(0).replaceAll('.0', '')}%', CurrencyFormatter.format(ppnAmount)),
          const Divider(height: 20),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text('Total Pembayaran',
                    style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
                  ),
                ),
                const SizedBox(width: 8),
                Text(CurrencyFormatter.format(totalAmount),
                  style: GoogleFonts.hankenGrotesk(fontSize: 20, fontWeight: FontWeight.w900, color: GedeTrekColors.primary),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _summaryField(String label, String value, {bool bold = false, Color? color}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(label,
              style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: GedeTrekColors.textSecondary, letterSpacing: 0.5),
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            child: Text(value,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                fontWeight: bold ? FontWeight.w900 : FontWeight.w700,
                color: color ?? GedeTrekColors.onSurface,
              ),
              textAlign: TextAlign.right,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  Widget _infoRow(String label, String value, {Color? color}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Flexible(
          child: Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w600, color: GedeTrekColors.textSecondary), overflow: TextOverflow.ellipsis),
        ),
        const SizedBox(width: 8),
        Flexible(
          child: Text(value, style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w800, color: color ?? GedeTrekColors.onSurface), textAlign: TextAlign.right, overflow: TextOverflow.ellipsis),
        ),
      ],
    );
  }

  Widget _buildUploadSection() {
    final isIpaymu = _selectedMethod == 'ipaymu';
    final isOnline = isIpaymu;

    if (isOnline) {
      return const SizedBox.shrink();
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.cloud_upload, size: 18, color: GedeTrekColors.primary),
              const SizedBox(width: 8),
              Text('Upload Bukti Transfer',
                style: GoogleFonts.hankenGrotesk(fontSize: 15, fontWeight: FontWeight.w800, color: GedeTrekColors.onSurface),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Text('Upload Foto Bukti Transfer',
            style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w700, color: GedeTrekColors.textSecondary, letterSpacing: 0.5),
          ),
          const SizedBox(height: 8),
          GestureDetector(
            onTap: _showImageSourceDialog,
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 32),
              decoration: BoxDecoration(
                color: GedeTrekColors.primary.withValues(alpha: 0.04),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.25), width: 2),
              ),
              child: _proofImage != null
                  ? ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: Image.file(_proofImage!, fit: BoxFit.contain, height: 180),
                    )
                  : Column(
                      children: [
                        Container(
                          width: 48, height: 48,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.25)),
                          ),
                          child: const Icon(Icons.cloud_upload, size: 24, color: GedeTrekColors.primary),
                        ),
                        const SizedBox(height: 8),
                        Text('Klik di sini untuk memilih foto', style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w700, color: GedeTrekColors.onSurface)),
                        Text('Format: JPG, PNG, WebP (Maks 5MB)', style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary)),
                      ],
                    ),
            ),
          ),
          if (_proofImage != null) ...[
            const SizedBox(height: 8),
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                GestureDetector(
                  onTap: () => setState(() => _proofImage = null),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(color: GedeTrekColors.errorContainer, borderRadius: BorderRadius.circular(8)),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.close, size: 14, color: GedeTrekColors.error),
                        const SizedBox(width: 4),
                        Text('Hapus', style: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w600, color: GedeTrekColors.error)),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: GedeTrekColors.surfaceContainerLow,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GedeTrekColors.surfaceContainer),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(Icons.info, size: 16, color: GedeTrekColors.primary),
                const SizedBox(width: 8),
                Expanded(
                  child: Text('Pastikan bukti transfer memperlihatkan nominal, tanggal, dan nama pengirim dengan jelas.',
                    style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.textSecondary, height: 1.3),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildUploadButton() {
    final isIpaymu = _selectedMethod == 'ipaymu';
    final isOnline = isIpaymu;

    return SizedBox(
      width: double.infinity,
      height: 52,
      child: ElevatedButton(
        onPressed: _isUploading
            ? null
            : (isIpaymu ? _handleIpaymuPayment : _handleUpload),
        style: ElevatedButton.styleFrom(
          backgroundColor: isIpaymu ? const Color(0xFF0062CC) : GedeTrekColors.primary,
          foregroundColor: Colors.white,
          shape: const StadiumBorder(),
          elevation: 0,
        ),
        child: _isUploading
            ? const SizedBox(width: 24, height: 24, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
            : Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  isIpaymu
                      ? ColorFiltered(
                          colorFilter: const ColorFilter.matrix([
                            0, 0, 0, 0, 255,
                            0, 0, 0, 0, 255,
                            0, 0, 0, 0, 255,
                            0, 0, 0, 1, 0,
                          ]),
                          child: Image.asset('assets/images/ipaymu.png', height: 16, fit: BoxFit.contain),
                        )
                      : Icon(isOnline ? Icons.bolt : Icons.send, size: 16),
                  const SizedBox(width: 8),
                  Text(
                    isIpaymu
                        ? 'Bayar Instan via iPaymu'
                        : (isOnline ? 'Bayar Online Sekarang' : 'Kirim Bukti Pembayaran'),
                    style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w800),
                  ),
                ],
              ),
      ),
    );
  }

  void _checkStatusAndRedirect() {
    final status = _booking?['status']?.toString();
    if (status == 'lunas' || status == 'completed' || status == 'checked_in') {
      final b = _booking!;
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(
          builder: (_) => BookingSuccessScreen(
            bookingUuid: b['uuid'],
            bookingCode: b['booking_code'] ?? '-',
            trailName: b['trail']?['name'] ?? '',
            basecampName: b['basecamp']?['name'] ?? '',
            checkInDate: DateFormatter.formatDate(b['check_in_date']),
            groupSize: (b['members'] as List?)?.length ?? 1,
            paymentStatus: status == 'lunas' ? 'LUNAS' : status!.toUpperCase(),
            createdAtText: DateFormatter.formatDateTime(b['created_at']),
            isPaymentSuccess: true,
          ),
        ),
      );
    } else {
      Navigator.pop(context, true);
    }
  }

  Future<void> _handleIpaymuPayment() async {
    if (_isUploading) return;
    final bookingUuid = widget.bookingUuid ?? _booking?['uuid']?.toString();
    if (bookingUuid == null || bookingUuid.isEmpty) {
      MountainSnackbar.error(context, 'Data booking tidak ditemukan');
      return;
    }

    setState(() => _isUploading = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.ipaymuCheckout(bookingUuid);

    if (!mounted) return;
    setState(() => _isUploading = false);

    if (result['success'] == true) {
      final redirectUrl = result['payment_url'] as String?;
      if (redirectUrl != null && redirectUrl.isNotEmpty) {
        try {
          await Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) => PaymentWebviewScreen(url: redirectUrl, bookingUuid: bookingUuid),
            ),
          );

          if (!mounted) return;
          showDialog(
            context: context,
            barrierDismissible: false,
            builder: (ctx) => AlertDialog(
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              content: Row(
                children: [
                  const CircularProgressIndicator(color: GedeTrekColors.primary),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Text('Mengecek status pembayaran...', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w600)),
                  ),
                ],
              ),
            ),
          );

          // Polling singkat: cek status beberapa kali dengan jeda —
          // memberi waktu webhook iPaymu memproses pembayaran.
          String? status;
          for (var attempt = 0; attempt < 3; attempt++) {
            await _refreshBooking();
            if (!mounted) return;
            status = _getBookingStatus();
            if (status == 'lunas' || status == 'completed' || status == 'checked_in') {
              break;
            }
            if (attempt < 2) {
              await Future.delayed(const Duration(seconds: 2));
              if (!mounted) return;
            }
          }

          if (!mounted) return;
          Navigator.pop(context);

          if (status == 'lunas' || status == 'completed' || status == 'checked_in') {
            _checkStatusAndRedirect();
            return;
          }
          // Netral: tidak mengasumsikan user sudah atau belum bayar —
          // booking tetap menunggu pembayaran dan bisa dibayar lagi.
          showDialog(
            context: context,
            barrierDismissible: false,
            builder: (ctx) => AlertDialog(
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              title: Text('Pembayaran Belum Selesai', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold)),
              content: Text(
                'Pembayaran Anda belum tercatat. Booking tetap menunggu pembayaran — Anda bisa membayar lagi sebelum batas waktu. Jika sudah membayar tetapi status belum berubah, tunggu sebentar lalu muat ulang.',
                style: GoogleFonts.hankenGrotesk(height: 1.4),
              ),
              actions: [
                TextButton(
                  onPressed: () {
                    Navigator.pop(ctx);
                    _checkStatusAndRedirect();
                  },
                  child: Text('Tutup', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, color: GedeTrekColors.primary)),
                ),
              ],
            ),
          );
        } catch (e) {
          if (!mounted) return;
          MountainSnackbar.error(context, 'Tidak dapat membuka halaman pembayaran: $e');
        }
      } else {
        if (!mounted) return;
        MountainSnackbar.error(context, 'Tautan pembayaran iPaymu kosong');
      }
    } else {
      if (!mounted) return;
      MountainSnackbar.error(context, result['message'] ?? 'Gagal memproses pembayaran iPaymu');
    }
  }
}

class _PaymentCountdown extends StatefulWidget {
  final DateTime expiresAt;

  const _PaymentCountdown({required this.expiresAt});

  @override
  State<_PaymentCountdown> createState() => _PaymentCountdownState();
}

class _PaymentCountdownState extends State<_PaymentCountdown> {
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final remaining = widget.expiresAt.difference(DateTime.now());
    if (remaining.isNegative) return const SizedBox.shrink();

    final hours = remaining.inHours;
    final minutes = remaining.inMinutes.remainder(60);
    final seconds = remaining.inSeconds.remainder(60);
    final hoursStr = hours.toString().padLeft(2, '0');
    final minutesStr = minutes.toString().padLeft(2, '0');
    final secondsStr = seconds.toString().padLeft(2, '0');

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.surfaceContainerLow, width: 1),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(
            Icons.access_time_filled_rounded,
            color: GedeTrekColors.primary,
            size: 20,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Selesaikan Pembayaran Anda',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.primary,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Selesaikan pembayaran sebelum ${DateFormat('dd MMM yyyy HH:mm').format(widget.expiresAt)} WIB.\nSisa waktu Anda: $hoursStr jam $minutesStr menit $secondsStr detik sebelum pesanan dibatalkan.',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    color: GedeTrekColors.primary.withValues(alpha: 0.85),
                    fontWeight: FontWeight.w600,
                    height: 1.4,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
