import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';

class TermsScreen extends StatelessWidget {
  const TermsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Syarat & Ketentuan',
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
                    'Syarat & Ketentuan Penggunaan Layanan',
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
                'Dengan mengakses dan menggunakan aplikasi Gede Booking, Anda setuju untuk terikat dengan syarat dan ketentuan berikut ini. Harap membaca dengan seksama sebelum melanjutkan pendaftaran atau pemesanan tiket pendakian.',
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
            ..._termsData.map((item) => _buildAccordionCard(item)),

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
                    'Jika Anda memiliki pertanyaan tentang syarat dan ketentuan ini, silakan hubungi kami melalui:',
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

  static final List<Map<String, dynamic>> _termsData = [
    {
      'title': '1. Definisi',
      'points': [
        '"Gede Booking" atau "Kami" merujuk pada platform booking pendakian yang dikelola oleh pihak swasta independen.',
        '"Pengguna" atau "Anda" adalah individu yang mengakses dan menggunakan layanan Gede Booking.',
        '"Basecamp" merujuk pada pengelola basecamp swasta mitra kami yang menyediakan fasilitas pendakian.',
        '"Tiket" adalah bukti pemesanan yang telah diverifikasi dan dibayarkan melalui sistem Gede Booking.',
      ],
    },
    {
      'title': '2. Pendaftaran Akun',
      'points': [
        'Anda harus berusia minimal 17 tahun atau memiliki izin dari orang tua/wali untuk mendaftar.',
        'Data yang Anda berikan harus akurat, lengkap, dan terkini.',
        'Anda bertanggung jawab untuk menjaga kerahasiaan kredensial akun Anda.',
        'Kami berhak menangguhkan atau menghapus akun yang melanggar ketentuan layanan.',
        'Satu akun hanya diperuntukkan bagi satu individu. Dilarang membagikan akun dengan orang lain.',
      ],
    },
    {
      'title': '3. Pemesanan Tiket',
      'points': [
        'Semua pemesanan bersifat mengikat setelah pembayaran diterima dan dikonfirmasi oleh sistem.',
        'Kuota pendakian terbatas dan berlaku first-come-first-served sesuai ketersediaan.',
        'Anda wajib memastikan data anggota kelompok yang Anda masukkan adalah akurat.',
        'Tiket yang telah dibeli tidak dapat dipindahtangankan kepada orang lain tanpa persetujuan basecamp.',
        'Anda wajib memenuhi persyaratan dokumen yang diminta oleh basecamp terkait (KTP, surat sehat, dll).',
      ],
    },
    {
      'title': '4. Pembayaran',
      'points': [
        'Pembayaran dapat dilakukan melalui metode yang tersedia di aplikasi (QRIS, Virtual Account, E-Wallet, Transfer Manual).',
        'Harga yang tertera sudah termasuk biaya administrasi sistem. Biaya tambahan mungkin berlaku untuk metode pembayaran tertentu.',
        'Pembayaran harus diselesaikan dalam batas waktu yang ditentukan (biasanya 1 jam setelah pemesanan).',
        'Jika pembayaran Anda tidak terverifikasi dalam batas waktu, pemesanan akan otomatis dibatalkan.',
        'Bukti pembayaran harus diunggah melalui aplikasi untuk metode transfer manual.',
      ],
    },
    {
      'title': '5. Pembatalan dan Reschedule',
      'points': [
        'Permintaan reschedule dapat diajukan paling lambat 3 hari sebelum tanggal pendakian awal.',
        'Reschedule hanya diizinkan satu kali per pemesanan dan tergantung ketersediaan kuota.',
        'Pembatalan dan refund tunduk pada kebijakan masing-masing basecamp.',
        'Biaya administrasi reschedule mungkin berlaku sesuai dengan kebijakan basecamp.',
        'Anda wajib menghubungi customer service kami untuk mengajukan reschedule atau pembatalan.',
      ],
    },
    {
      'title': '6. Check-In dan Verifikasi',
      'points': [
        'Anda wajib hadir di basecamp sesuai jadwal yang telah ditentukan dengan membawa dokumen lengkap.',
        'Dokumen yang wajib dibawa: KTP asli, Surat Keterangan Sehat, dan QR Code E-Tiket.',
        'Pihak basecamp berhak menolak pendaki yang tidak memenuhi syarat dokumen atau kondisi kesehatan.',
        'QR Code E-Tiket hanya berlaku untuk satu kali scan. Tidak dapat digunakan ulang.',
        'Jika Anda tidak hadir pada jadwal yang telah ditentukan, tiket dianggap hangus.',
      ],
    },
    {
      'title': '7. Tanggung Jawab dan Risiko',
      'points': [
        'Pendakian adalah aktivitas berisiko tinggi. Anda bertanggung jawab penuh atas keselamatan diri sendiri.',
        'Gede Booking tidak bertanggung jawab atas kecelakaan, cedera, atau kerugian yang terjadi selama pendakian.',
        'Anda wajib mematuhi semua peraturan yang ditetapkan oleh pengelola basecamp dan pihak berwenang.',
        'Gede Booking berhak menolak atau membatalkan pemesanan yang diduga melanggar hukum atau ketentuan.',
        'Kondisi cuaca dan penutupan jalur sewaktu-waktu dapat terjadi tanpa pemberitahuan sebelumnya.',
      ],
    },
    {
      'title': '8. Penutupan Jalur dan Force Majeure',
      'points': [
        'Pengelola basecamp atau pihak berwenang dapat menutup jalur pendakian sewaktu-waktu demi keselamatan.',
        'Dalam hal penutupan jalur, Anda dapat mengajukan reschedule atau refund sesuai kebijakan basecamp.',
        'Kami tidak bertanggung jawab atas kerugian akibat force majeure (bencana alam, pandemi, kerusuhan, dll).',
        'Notifikasi penutupan jalur akan dikirimkan melalui aplikasi dan email jika memungkinkan.',
      ],
    },
    {
      'title': '9. Hak Kekayaan Intelektual',
      'points': [
        'Seluruh konten, desain, logo, dan merek dagang Gede Booking adalah hak milik kami.',
        'Anda tidak diperbolehkan untuk menyalin, memodifikasi, atau mendistribusikan konten tanpa izin tertulis.',
        'Foto atau konten yang Anda unggah ke aplikasi tetap menjadi milik Anda, tetapi Anda memberikan lisensi kepada kami untuk menggunakannya dalam konteks layanan.',
      ],
    },
    {
      'title': '10. Penggunaan yang Dilarang',
      'points': [
        'Menyalahgunakan platform untuk aktivitas ilegal atau merugikan pihak lain.',
        'Menggunakan bot, script, atau otomasi untuk melakukan pemesanan.',
        'Memalsukan identitas atau dokumen untuk mendapatkan akses pendakian.',
        'Menjual kembali tiket (scalping) tanpa izin resmi dari basecamp.',
        'Mengganggu, merusak, atau mencoba mengakses sistem tanpa otorisasi.',
      ],
    },
    {
      'title': '11. Perubahan Ketentuan',
      'points': [
        'Kami berhak mengubah syarat dan ketentuan ini sewaktu-waktu tanpa pemberitahuan sebelumnya.',
        'Perubahan signifikan akan diberitahukan melalui notifikasi aplikasi atau email.',
        'Penggunaan aplikasi setelah perubahan berlaku dianggap sebagai persetujuan terhadap ketentuan baru.',
        'Versi terbaru dari ketentuan ini selalu tersedia di menu Pengaturan aplikasi.',
      ],
    },
    {
      'title': '12. Penyelesaian Sengketa',
      'points': [
        'Segala sengketa yang timbul akan diselesaikan terlebih dahulu melalui musyawarah.',
        'Jika musyawarah tidak tercapai, sengketa akan diselesaikan melalui jalur hukum yang berlaku di Indonesia.',
        'Syarat dan ketentuan ini tunduk pada hukum Republik Indonesia.',
      ],
    },
  ];
}
