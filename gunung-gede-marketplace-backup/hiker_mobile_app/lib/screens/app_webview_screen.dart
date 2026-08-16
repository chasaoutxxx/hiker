import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:webview_flutter/webview_flutter.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';

class AppWebviewScreen extends StatefulWidget {
  final String url;
  final String title;

  const AppWebviewScreen({
    super.key,
    required this.url,
    this.title = 'Berita Terkini',
  });

  @override
  State<AppWebviewScreen> createState() => _AppWebviewScreenState();
}

class _AppWebviewScreenState extends State<AppWebviewScreen> {
  late final WebViewController _controller;
  bool _isLoading = true;
  int _progress = 0;
  bool _hasError = false;

  @override
  void initState() {
    super.initState();
    final initialUrl = widget.url.trim();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(
        NavigationDelegate(
          // Hanya izinkan navigasi HTTPS (atau localhost untuk dev).
          // Blokir skema berbahaya (file:, intent:, javascript: di URL, dll).
          onNavigationRequest: (request) {
            final uri = Uri.tryParse(request.url);
            if (uri != null && uri.isScheme('https')) {
              return NavigationDecision.navigate;
            }
            final host = uri?.host ?? '';
            if (uri != null &&
                uri.isScheme('http') &&
                (host == 'localhost' || host == '10.0.2.2' || host == '127.0.0.1')) {
              return NavigationDecision.navigate;
            }
            return NavigationDecision.prevent;
          },
          onProgress: (progress) {
            if (mounted) {
              setState(() {
                _progress = progress;
                _isLoading = progress < 100;
              });
            }
          },
          onPageStarted: (_) {
            // Reset error state saat navigasi baru dimulai.
            if (mounted && _hasError) setState(() => _hasError = false);
          },
          onPageFinished: (_) {
            if (mounted) {
              setState(() {
                _isLoading = false;
                // Halaman utama berhasil dimuat — bersihkan error sub-resource.
                _hasError = false;
              });
            }
          },
          onWebResourceError: (error) {
            // Hanya tampilkan layar error untuk error FATAL pada halaman utama
            // (network/SSL/timeout). Sub-resource seperti gambar iklan, tracker,
            // atau font CDN sering gagal — jangan sampai meng-override halaman.
            final isMainFrame = error.isForMainFrame ?? false;
            final fatalTypes = {
              WebResourceErrorType.connect,
              WebResourceErrorType.hostLookup,
              WebResourceErrorType.failedSslHandshake,
              WebResourceErrorType.timeout,
              WebResourceErrorType.unsupportedScheme,
              WebResourceErrorType.unsafeResource,
              WebResourceErrorType.unknown,
            };
            final isFatal = error.errorType == null || fatalTypes.contains(error.errorType);
            if (isMainFrame && isFatal && mounted) {
              setState(() => _hasError = true);
            }
          },
        ),
      )
      ..loadRequest(Uri.parse(initialUrl));
  }

  void _reload() {
    setState(() {
      _hasError = false;
      _isLoading = true;
    });
    _controller.reload();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: widget.title,
      ),
      body: Stack(
        children: [
          if (_hasError)
            Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.cloud_off_rounded, size: 56, color: Color(0xFFCBD5E1)),
                  const SizedBox(height: 12),
                  Text(
                    'Halaman gagal dimuat',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                      color: const Color(0xFF334155),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Periksa koneksi internet lalu coba lagi.',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      color: const Color(0xFF64748B),
                    ),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton.icon(
                    onPressed: _reload,
                    icon: const Icon(Icons.refresh_rounded, size: 18),
                    label: const Text('Coba Lagi'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: GedeTrekColors.primary,
                      foregroundColor: Colors.white,
                    ),
                  ),
                ],
              ),
            )
          else
            WebViewWidget(controller: _controller),
          if (_isLoading && !_hasError)
            Positioned(
              top: 0,
              left: 0,
              right: 0,
              child: LinearProgressIndicator(
                value: _progress / 100.0,
                backgroundColor: Colors.transparent,
                color: GedeTrekColors.primary,
                minHeight: 3,
              ),
            ),
        ],
      ),
    );
  }
}
