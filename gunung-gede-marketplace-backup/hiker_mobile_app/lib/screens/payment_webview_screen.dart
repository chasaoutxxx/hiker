import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';

class PaymentWebviewScreen extends StatefulWidget {
  final String url;
  final String bookingUuid;
  final String title;

  const PaymentWebviewScreen({
    super.key,
    required this.url,
    required this.bookingUuid,
    this.title = 'Pembayaran Online',
  });

  @override
  State<PaymentWebviewScreen> createState() => _PaymentWebviewScreenState();
}

class _PaymentWebviewScreenState extends State<PaymentWebviewScreen> {
  late final WebViewController _controller;
  bool _isLoading = true;
  String? _errorMessage;

  /// Hanya izinkan koneksi HTTPS (dan localhost untuk development).
  /// Pembayaran lewat HTTP = bisa disadap (MITM), jadi wajib ditolak.
  static bool _isAllowedUrl(String url) {
    final uri = Uri.tryParse(url);
    if (uri == null || !uri.hasScheme) return false;
    if (uri.isScheme('http')) {
      return uri.host == 'localhost' ||
          uri.host == '127.0.0.1' ||
          uri.host == '10.0.2.2';
    }
    return uri.isScheme('https');
  }

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (progress) {
            if (mounted) setState(() => _isLoading = progress < 100);
          },
          onPageFinished: (_) {
            if (mounted) setState(() => _isLoading = false);
          },
          onWebResourceError: (error) {
            // 🔒 Jangan biarkan error SSL/network tertelan diam-diam —
            // tanpa ini, halaman gagal terlihat seperti halaman sukses
            // (risiko phishing/MITM tanpa disadari pengguna).
            if (mounted) {
              setState(() {
                _errorMessage =
                    'Gagal memuat halaman pembayaran dengan aman.\n'
                    'Periksa koneksi Anda lalu coba lagi. '
                    '(${error.errorCode} ${error.description})';
                _isLoading = false;
              });
            }
          },
          onNavigationRequest: (request) {
            final url = request.url.toLowerCase();
            // Jika halaman pembayaran redirect kembali ke halaman sukses
            // atau login, tutup webview dan kembali ke alur aplikasi.
            if (url.contains('/booking/success') || url.contains('/login')) {
              Navigator.of(context).pop(true);
              return NavigationDecision.prevent;
            }
            // 🔒 Tolak navigasi ke URL non-HTTPS (kecuali localhost dev).
            if (!_isAllowedUrl(request.url)) {
              return NavigationDecision.prevent;
            }
            return NavigationDecision.navigate;
          },
        ),
      );

    // Hanya muat jika URL awal valid (HTTPS / localhost).
    if (_isAllowedUrl(widget.url)) {
      _controller.loadRequest(Uri.parse(widget.url));
    } else {
      _errorMessage =
          'URL pembayaran tidak valid (harus HTTPS). Silakan hubungi admin.';
      _isLoading = false;
    }
  }

  void _close() {
    Navigator.of(context).pop(true);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: widget.title,
        actions: [
          TextButton(
            onPressed: _close,
            child: const Text(
              'Selesai',
              style: TextStyle(color: GedeTrekColors.primary, fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
      body: Stack(
        children: [
          if (_errorMessage != null)
            Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.error_outline,
                      color: GedeTrekColors.error,
                      size: 48,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      _errorMessage!,
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: GedeTrekColors.textSecondary,
                        fontSize: 14,
                      ),
                    ),
                    const SizedBox(height: 16),
                    FilledButton.icon(
                      onPressed: () {
                        setState(() => _errorMessage = null);
                        _isLoading = true;
                        _controller.loadRequest(Uri.parse(widget.url));
                      },
                      icon: const Icon(Icons.refresh),
                      label: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            )
          else
            WebViewWidget(controller: _controller),
          if (_isLoading && _errorMessage == null)
            const Positioned.fill(
              child: ColoredBox(
                color: GedeTrekColors.background,
                child: Center(
                  child: CircularProgressIndicator(color: GedeTrekColors.primary),
                ),
              ),
            ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Container(
          color: Colors.white,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Row(
            children: [
              const Expanded(
                child: Text(
                  'Selesaikan pembayaran di halaman ini, lalu tekan Selesai.',
                  style: TextStyle(
                    fontSize: 12,
                    color: GedeTrekColors.textSecondary,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              FilledButton(
                onPressed: _close,
                style: FilledButton.styleFrom(
                  backgroundColor: GedeTrekColors.primary,
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
                ),
                child: const Text(
                  'Selesai',
                  style: TextStyle(fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
