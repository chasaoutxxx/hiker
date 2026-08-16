import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';

class CertificateScreen extends StatefulWidget {
  final String bookingUuid;
  const CertificateScreen({super.key, required this.bookingUuid});

  @override
  State<CertificateScreen> createState() => _CertificateScreenState();
}

class _CertificateScreenState extends State<CertificateScreen> {
  Map<String, dynamic>? _certData;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadCertificate();
  }

  Future<void> _loadCertificate() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchCertificate(widget.bookingUuid);
    if (mounted) {
      setState(() {
        _certData = data;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF012D1D),
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        foregroundColor: Colors.white,
        elevation: 0,
        title: Text(
          'Sertifikat Digital',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.white,
          ),
        ),
        centerTitle: true,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: GedeTrekColors.secondary))
          : _certData == null
              ? _buildErrorState()
              : SingleChildScrollView(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                    children: [
                      _buildCertificateCard(),
                      const SizedBox(height: 24),
                      _buildActionButtons(),
                      const SizedBox(height: 30),
                    ],
                  ),
                ),
    );
  }

  Widget _buildErrorState() {
    final enabled = Provider.of<ApiService>(context, listen: false).certificatesEnabled;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              enabled ? Icons.verified_outlined : Icons.block_outlined,
              size: 64,
              color: Colors.white54,
            ),
            const SizedBox(height: 16),
            Text(
              enabled ? 'Sertifikat Belum Tersedia' : 'Fitur Sertifikat Dinonaktifkan',
              style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.white),
            ),
            const SizedBox(height: 8),
            Text(
              enabled
                  ? 'Sertifikat digital terbit otomatis setelah status pendakian Anda diselesaikan oleh pihak basecamp.'
                  : 'Fitur sertifikat digital sedang dinonaktifkan oleh administrator.',
              textAlign: TextAlign.center,
              style: GoogleFonts.hankenGrotesk(fontSize: 13, color: Colors.white70),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCertificateCard() {
    final c = _certData!;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFD4AF37), width: 3), // Gold border
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.3),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        children: [
          // Header Logo & Badge
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Icon(Icons.military_tech_rounded, color: Color(0xFFD4AF37), size: 36),
              const SizedBox(width: 8),
              Column(
                children: [
                  Text(
                    'GEDE BOOKING',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.primary,
                      letterSpacing: 1.2,
                    ),
                  ),
                  Text(
                    'SERTIFIKAT RESMI PENDAKIAN',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.secondary,
                    ),
                  ),
                ],
              ),
              const SizedBox(width: 8),
              const Icon(Icons.military_tech_rounded, color: Color(0xFFD4AF37), size: 36),
            ],
          ),

          const SizedBox(height: 20),
          const Divider(color: Color(0xFFD4AF37), thickness: 1.2),
          const SizedBox(height: 16),

          Text(
            'DIBERIKAN KEPADA',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 10,
              fontWeight: FontWeight.w800,
              color: Colors.grey.shade600,
              letterSpacing: 2,
            ),
          ),
          const SizedBox(height: 8),

          Text(
            c['hiker_name'] ?? 'PENDAKI',
            textAlign: TextAlign.center,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 22,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
              letterSpacing: 1,
            ),
          ),

          const SizedBox(height: 16),
          Text(
            'Atas keberhasilan menaklukan dan mencapai puncak',
            style: GoogleFonts.hankenGrotesk(fontSize: 12, color: Colors.black87),
          ),
          const SizedBox(height: 6),

          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: GedeTrekColors.primaryContainer,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(
              '${c['mountain_name']} (${c['altitude']})',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 14,
                fontWeight: FontWeight.w900,
                color: GedeTrekColors.primary,
              ),
            ),
          ),

          const SizedBox(height: 16),
          Text(
            'Jalur: ${c['trail_name']} • Tanggal: ${c['summit_date']}',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: const Color(0xFF334155),
            ),
          ),

          const SizedBox(height: 24),
          const Divider(color: Colors.black12),
          const SizedBox(height: 16),

          // Footer QR Code Verification area
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'No. Sertifikat:',
                    style: GoogleFonts.hankenGrotesk(fontSize: 9.5, color: Colors.grey),
                  ),
                  Text(
                    c['certificate_number'] ?? '-',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w900,
                      color: Colors.black87,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: Colors.green.shade50,
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: Text(
                      '✓ TERVERIFIKASI RESMI',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 9,
                        fontWeight: FontWeight.w900,
                        color: Colors.green.shade800,
                      ),
                    ),
                  ),
                ],
              ),
              Container(
                width: 64,
                height: 64,
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  border: Border.all(color: Colors.black12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: const Icon(Icons.qr_code_2_rounded, size: 54, color: GedeTrekColors.primary),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildActionButtons() {
    return Column(
      children: [
        ElevatedButton.icon(
          onPressed: () async {
            final currentContext = context;
            final api = currentContext.read<ApiService>();
            final url = await api.getCertificatePdfUrl(widget.bookingUuid);
            if (!currentContext.mounted) return;
            if (url != null) {
              final ok = await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
              if (!ok) {
                if (!currentContext.mounted) return;
                MountainSnackbar.error(currentContext, 'Gagal membuka PDF sertifikat');
              }
            } else {
              MountainSnackbar.error(currentContext, 'Sertifikat PDF belum tersedia');
            }
          },
          icon: const Icon(Icons.file_download_outlined, color: Colors.black87),
          label: Text(
            'Unduh Sertifikat (PDF/Gambar)',
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, color: Colors.black87),
          ),
          style: ElevatedButton.styleFrom(
            backgroundColor: Colors.white,
            minimumSize: const Size(double.infinity, 48),
            shape: const StadiumBorder(),
          ),
        ),
        const SizedBox(height: 12),
        ElevatedButton.icon(
          onPressed: () async {
            final currentContext = context;
            final api = currentContext.read<ApiService>();
            final url = await api.getCertificatePdfUrl(widget.bookingUuid);
            if (!currentContext.mounted) return;
            if (url != null) {
              await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
            } else {
              MountainSnackbar.error(currentContext, 'Gagal mengunduh sertifikat');
            }
          },
          icon: const Icon(Icons.share_rounded, color: Colors.white),
          label: Text(
            'Bagikan ke Instagram Story',
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, color: Colors.white),
          ),
          style: ElevatedButton.styleFrom(
            backgroundColor: GedeTrekColors.secondary,
            minimumSize: const Size(double.infinity, 48),
            shape: const StadiumBorder(),
          ),
        ),
      ],
    );
  }
}
