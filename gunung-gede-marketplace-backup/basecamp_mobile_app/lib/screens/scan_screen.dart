import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:audioplayers/audioplayers.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import 'booking_detail_screen.dart';

class ScanScreen extends StatefulWidget {
  const ScanScreen({super.key});

  @override
  State<ScanScreen> createState() => _ScanScreenState();
}

class _ScanScreenState extends State<ScanScreen> with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  final MobileScannerController _scannerController = MobileScannerController(
    autoZoom: true,
    detectionSpeed: DetectionSpeed.noDuplicates,
    formats: [BarcodeFormat.qrCode],
  );

  bool _isSimulation = false;
  bool _isProcessing = false;
  String? _selectedSimCode;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(duration: const Duration(seconds: 2), vsync: this)..repeat(reverse: true);
  }

  @override
  void dispose() {
    _animationController.dispose();
    _scannerController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);

    return Scaffold(
      backgroundColor: Colors.black,
      body: Stack(
        children: [
          // 1. Scanner Layer
          if (!_isSimulation)
            MobileScanner(
              controller: _scannerController,
              onDetect: (capture) => _handleCapture(capture, api),
            )
          else
            const Center(child: Icon(Icons.qr_code_2_rounded, size: 120, color: Colors.white10)),

          // 2. Custom Viewfinder Overlay
          _buildOverlay(),

          // 3. UI Controls
          Positioned(
            top: 50, left: 20, right: 20,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                _circularBtn(Icons.close_rounded, () => Navigator.pop(context)),
                Text('SCAN TIKET SIMAKSI', style: GoogleFonts.hankenGrotesk(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 14, letterSpacing: 1.5)),
                _circularBtn(Icons.flash_on_rounded, () => _scannerController.toggleTorch()),
              ],
            ),
          ),

          // 4. Bottom Controls / Simulation
          Positioned(
            bottom: 40, left: 30, right: 40,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                _buildSimulationSwitch(),
                if (_isSimulation) _buildSimPicker(api),
                const SizedBox(height: 20),
                Text(
                  _isSimulation ? 'MODE SIMULASI AKTIF' : 'ARAHKAN KAMERA KE KODE QR',
                  style: GoogleFonts.hankenGrotesk(color: Colors.white54, fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 1),
                ),
              ],
            ),
          ),

          // 5. Scan Line Animation
          if (!_isSimulation)
            Center(
              child: AnimatedBuilder(
                animation: _animationController,
                builder: (ctx, child) => Transform.translate(
                  offset: Offset(0, (_animationController.value * 240) - 120),
                  child: Container(
                    width: 240, height: 2,
                    decoration: BoxDecoration(
                      color: AppColors.success,
                      boxShadow: AppStyles.defaultShadow
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildOverlay() {
    return ColorFiltered(
      colorFilter: ColorFilter.mode(Colors.black.withValues(alpha: 0.7), BlendMode.srcOut),
      child: Stack(
        children: [
          Container(decoration: const BoxDecoration(color: Colors.transparent, backgroundBlendMode: BlendMode.dstOut)),
          Center(
            child: Container(
              width: 260, height: 260,
              decoration: BoxDecoration(color: Colors.black, borderRadius: BorderRadius.circular(16)),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSimulationSwitch() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      decoration: BoxDecoration(color: Colors.white10, borderRadius: BorderRadius.circular(16)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Text('Simulasi', style: TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.bold)),
          const SizedBox(width: 8),
          Switch.adaptive(value: _isSimulation, activeTrackColor: AppColors.success, onChanged: (v) => setState(() => _isSimulation = v)),
        ],
      ),
    );
  }

  Widget _buildSimPicker(ApiService api) {
    if (api.bookings.isEmpty) return const Padding(padding: EdgeInsets.only(top: 10), child: Text('Tidak ada data booking', style: TextStyle(color: Colors.white54, fontSize: 12)));
    return Container(
      margin: const EdgeInsets.only(top: 16),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16)),
      child: DropdownButton<String>(
        value: _selectedSimCode,
        isExpanded: true,
        underline: const SizedBox(),
        hint: const Text('Pilih Rombongan'),
        items: api.bookings.map((b) {
          final code = b['booking_code'] ?? 'N/A';
          final name = b['customer_name'] ?? 'N/A';
          final uuid = b['uuid']?.toString();
          if (uuid == null || uuid.isEmpty) return const DropdownMenuItem<String>(value: null, child: SizedBox.shrink());
          return DropdownMenuItem(
            value: uuid,
            child: Text(
              '$code - $name',
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold)
            )
          );
        }).where((item) => item.value != null).toList(),
        onChanged: (v) {
          setState(() => _selectedSimCode = v);
          if (v != null) _processCheckIn(v, api, isGroup: true);
        },
      ),
    );
  }

  Widget _circularBtn(IconData icon, VoidCallback onTap) => GestureDetector(onTap: onTap, child: Container(padding: const EdgeInsets.all(10), decoration: BoxDecoration(color: Colors.white10, shape: BoxShape.circle), child: Icon(icon, color: Colors.white, size: 20)));

  void _handleCapture(BarcodeCapture capture, ApiService api) {
    if (_isProcessing) return;
    final barcodes = capture.barcodes;
    if (barcodes.isNotEmpty) {
      final code = barcodes.first.rawValue;
      if (code != null) _processCheckIn(code, api);
    }
  }

  void _processCheckIn(String code, ApiService api, {bool isGroup = false}) async {
    _isProcessing = true;
    HapticFeedback.mediumImpact();
    SystemSound.play(SystemSoundType.click);

    final res = isGroup ? await api.groupCheckIn(code) : await api.checkInTicket(code);
    if (mounted) {
      _showResult(res, code);
      if (res?['success'] == true) {
        HapticFeedback.vibrate();
        AudioPlayer().play(AssetSource('sounds/success.wav'));
      } else {
        HapticFeedback.heavyImpact();
      }
    }
    await Future.delayed(const Duration(seconds: 2));
    if (mounted) setState(() => _isProcessing = false);
  }

  void _showResult(Map<String, dynamic>? res, String code) {
    final success = res?['success'] == true;
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => AlertDialog(
        backgroundColor: AppColors.forestGreen,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(success ? Icons.check_circle_rounded : Icons.error_rounded, color: success ? AppColors.success : AppColors.error, size: 64),
            const SizedBox(height: 16),
            Text(success ? 'CHECK-IN BERHASIL' : 'CHECK-IN GAGAL', style: GoogleFonts.hankenGrotesk(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 16)),
            const SizedBox(height: 8),
            Text(res?['message'] ?? 'Terjadi kesalahan sistem.', textAlign: TextAlign.center, style: const TextStyle(color: Colors.white70, fontSize: 12)),
            const SizedBox(height: 24),
            SizedBox(width: double.infinity, height: 48, child: ElevatedButton(onPressed: () {
              Navigator.pop(ctx);
              if (success) Navigator.push(context, MaterialPageRoute(builder: (_) => BookingDetailScreen(booking: {'uuid': code})));
            }, style: ElevatedButton.styleFrom(backgroundColor: Colors.white, foregroundColor: AppColors.forestGreen, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16))), child: Text(success ? 'LIHAT DETAIL' : 'TUTUP', style: const TextStyle(fontWeight: FontWeight.bold)))),
          ],
        ),
      ),
    );
  }
}
