import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';

class PrivacyPolicyScreen extends StatelessWidget {
  const PrivacyPolicyScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Kebijakan Privasi',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.surfaceContainerLowest, height: 1),
        ),
      ),
      body: SingleChildScrollView(
        physics: const BouncingScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Header card
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    GedeTrekColors.primary,
                    const Color(0xFF0D9488),
                  ],
                ),
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: GedeTrekColors.primary.withValues(alpha: 0.25),
                    blurRadius: 16,
                    offset: const Offset(0, 6),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Kebijakan Privasi & Ketentuan Layanan',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                      color: Colors.white,
                      height: 1.3,
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    'Berlaku sejak: 1 Januari 2025\nTerakhir diperbarui: Juli 2025',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                      color: Colors.white.withValues(alpha: 0.8),
                      height: 1.5,
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            // Opening paragraph
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.03),
                    blurRadius: 8,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: Text(
                'Gede Booking menghormati privasi Anda dan berkomitmen untuk melindungi data pribadi yang Anda berikan kepada kami. '
                'Kebijakan ini menjelaskan bagaimana kami mengumpulkan, menggunakan, menyimpan, dan melindungi informasi Anda saat '
                'menggunakan aplikasi Gede Booking.',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w500,
                  color: const Color(0xFF374151),
                  height: 1.7,
                ),
              ),
            ),

            const SizedBox(height: 12),

            // Disclaimer
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: GedeTrekColors.primaryContainer,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: GedeTrekColors.outlineVariant, width: 1.2),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(PhosphorIcons.info(), size: 18, color: GedeTrekColors.primary),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'GEDE BOOKING BUKAN APLIKASI RESMI PEMERINTAH',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w900,
                            color: GedeTrekColors.primary,
                            letterSpacing: 0.1,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'Platform booking basecamp independen yang menawarkan jasa membantu pendaftaran, penyewaan alat, dan memberikan tempat istirahat pendaki.',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w500,
                            color: GedeTrekColors.onPrimaryContainer.withValues(alpha: 0.8),
                            height: 1.4,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            // Accordion sections
            ..._privacyData.map((item) => _buildAccordionCard(item)),

            const SizedBox(height: 16),

            // Contact section
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFFCCFBF1), width: 1.5),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.03),
                    blurRadius: 8,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Hubungi Kami',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    'Jika Anda memiliki pertanyaan tentang kebijakan privasi ini atau ingin mengajukan permintaan terkait data Anda, '
                    'silakan hubungi kami melalui:',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      fontWeight: FontWeight.w500,
                      color: const Color(0xFF374151),
                      height: 1.6,
                    ),
                  ),
                  const SizedBox(height: 10),
                  _buildContactRow('admin@gedebooking.com'),
                  const SizedBox(height: 6),
                  _buildContactRow('WhatsApp via menu Hubungi CS'),
                  const SizedBox(height: 6),
                  _buildContactRow('Jl. Cipanas, Cianjur, Jawa Barat'),
                ],
              ),
            ),

            const SizedBox(height: 24),

            // Footer note
            Center(
              child: Text(
                '© 2025 Gede Booking — Semua hak dilindungi',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                  color: GedeTrekColors.outline,
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],
        ),
      ),
    );
  }

  Widget _buildAccordionCard(Map<String, dynamic> item) {
    final title = item['title'] as String;
    final points = item['points'] as List<String>;

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: GedeTrekColors.surfaceContainerLowest,
          width: 1.0,
        ),
      ),
      child: Theme(
        data: ThemeData(
          dividerColor: Colors.transparent,
          colorScheme: ColorScheme.fromSeed(
            seedColor: GedeTrekColors.primary,
            primary: GedeTrekColors.primary,
          ),
        ),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          collapsedShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          title: Text(
            title,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.onSurface,
            ),
          ),
          children: [
            ...points.map((point) => _buildBullet(point)),
          ],
        ),
      ),
    );
  }

  Widget _buildBullet(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 5),
            child: Container(
              width: 5,
              height: 5,
              decoration: BoxDecoration(
                color: GedeTrekColors.secondary,
                shape: BoxShape.circle,
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              text,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: const Color(0xFF374151),
                height: 1.6,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildContactRow(String text) {
    return Text(
      text,
      style: GoogleFonts.hankenGrotesk(
        fontSize: 12,
        fontWeight: FontWeight.w600,
        color: const Color(0xFF374151),
      ),
    );
  }

  static final List<Map<String, dynamic>> _privacyData = [
    {
      'title': '1. Informasi yang Kami Kumpulkan',
      'points': [
        'Data identitas: nama lengkap, nomor KTP/NIK, tanggal lahir, jenis kelamin.',
        'Data kontak: nomor telepon, alamat email, alamat rumah.',
        'Data kontak darurat: nama, nomor telepon, dan hubungan.',
        'Data booking: jalur pendakian yang dipilih, tanggal, jumlah anggota kelompok.',
        'Foto bukti pembayaran yang Anda unggah secara sukarela.',
        'Data perangkat dan log akses untuk keperluan keamanan dan debug.',
      ],
    },
    {
      'title': '2. Penggunaan Data',
      'points': [
        'Memproses dan mengelola pemesanan tiket pendakian Anda.',
        'Mengirimkan konfirmasi, notifikasi status, dan informasi penting terkait perjalanan Anda.',
        'Verifikasi identitas pendaki sesuai ketentuan pengelola basecamp.',
        'Meningkatkan layanan, pengalaman pengguna, dan keamanan platform.',
        'Keperluan pelaporan dan koordinasi dengan pihak pengelola basecamp.',
      ],
    },
    {
      'title': '3. Berbagi Informasi',
      'points': [
        'Kami tidak menjual atau menyewakan data pribadi Anda kepada pihak ketiga manapun.',
        'Data Anda dapat dibagikan kepada pengelola basecamp hanya untuk keperluan verifikasi pendakian.',
        'Kami dapat mengungkapkan informasi Anda jika diwajibkan oleh hukum atau perintah pengadilan.',
        'Penyedia layanan teknis kami terikat kontrak kerahasiaan dan tidak boleh menggunakan data Anda untuk tujuan lain.',
      ],
    },
    {
      'title': '4. Keamanan Data',
      'points': [
        'Seluruh komunikasi data dilindungi dengan enkripsi HTTPS/TLS.',
        'Kata sandi disimpan dalam bentuk hash dan tidak pernah tersimpan sebagai teks biasa.',
        'Akses ke data pengguna dibatasi hanya untuk personel yang berwenang.',
        'Kami melakukan audit keamanan secara berkala untuk memastikan perlindungan data Anda.',
      ],
    },
    {
      'title': '5. Hak Pengguna',
      'points': [
        'Anda berhak mengakses, memperbarui, atau mengoreksi data pribadi Anda melalui menu Profil Saya.',
        'Anda dapat meminta penghapusan akun dan data Anda dengan menghubungi tim kami.',
        'Anda berhak membatalkan langganan notifikasi email kapan saja melalui pengaturan profil.',
        'Anda dapat mengajukan keberatan atas pemrosesan data Anda melalui saluran resmi kami.',
      ],
    },
    {
      'title': '6. Retensi Data',
      'points': [
        'Data akun aktif disimpan selama Anda masih memiliki akun di Gede Booking.',
        'Data riwayat booking disimpan selama minimal 2 tahun untuk keperluan pelaporan dan kepatuhan regulasi.',
        'Setelah penghapusan akun, data akan dihapus permanen dalam 30 hari kerja.',
      ],
    },
    {
      'title': '7. Pengguna di Bawah Umur',
      'points': [
        'Layanan Gede Booking ditujukan untuk pengguna berusia 17 tahun ke atas.',
        'Kami tidak secara sengaja mengumpulkan data anak-anak di bawah 17 tahun.',
        'Pendaki di bawah 17 tahun harus didampingi orang tua/wali dan terdaftar sebagai anggota kelompok.',
      ],
    },
    {
      'title': '8. Perubahan Kebijakan',
      'points': [
        'Kebijakan ini dapat diperbarui sewaktu-waktu. Perubahan signifikan akan diberitahukan melalui notifikasi aplikasi.',
        'Penggunaan aplikasi setelah perubahan diterbitkan dianggap sebagai persetujuan atas kebijakan terbaru.',
        'Versi sebelumnya dari kebijakan ini dapat diminta melalui tim customer service kami.',
      ],
    },
  ];
}
