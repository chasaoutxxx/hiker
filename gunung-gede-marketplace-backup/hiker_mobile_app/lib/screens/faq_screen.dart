import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';

class FaqScreen extends StatefulWidget {
  const FaqScreen({super.key});

  @override
  State<FaqScreen> createState() => _FaqScreenState();
}

class _FaqScreenState extends State<FaqScreen> {
  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';

  final List<Map<String, String>> _staticFaqs = [ // FAQ hardcoded by design (low churn)
    {
      'question': 'Bagaimana cara memesan tiket pendakian Gunung Gede?',
      'answer': 'Pendaftaran dilakukan secara online melalui aplikasi Gede Booking dengan memilih jalur pendakian, basecamp, paket, tanggal pendakian, serta mengisi data anggota kelompok dan mengunggah foto KTP/kartu identitas.'
    },
    {
      'question': 'Apa saja jalur pendakian Gunung Gede yang tersedia?',
      'answer': 'Tersedia 3 jalur pendakian: Jalur Cibodas (Cianjur), Jalur Gunung Putri (Cianjur), dan Jalur Salabintana (Sukabumi).'
    },
    {
      'question': 'Berapa kuota harian pendakian Gunung Gede?',
      'answer': 'Kuota pendakian harian dibatasi demi menjaga kelestarian kawasan. Pastikan Anda memesan tiket jauh-jauh hari sebelum tanggal keberangkatan.'
    },
    {
      'question': 'Bagaimana sistem pembayaran tiket pendakian?',
      'answer': 'Kami mendukung pembayaran otomatis via Payment Gateway resmi yang didukung oleh iPaymu (QRIS, DANA, OVO, ShopeePay, Virtual Account BCA/Mandiri/BNI/BRI, Indomaret/Alfamart) serta Transfer Bank Manual dengan mengunggah foto bukti transfer di aplikasi.'
    },
    {
      'question': 'Apakah saya bisa menjadwalkan ulang (reschedule) pendakian saya?',
      'answer': 'Ya, pengajuan reschedule dapat dilakukan melalui menu detail booking paling lambat 3 hari sebelum tanggal pendakian awal, sesuai dengan ketentuan dan ketersediaan kuota pada tanggal yang baru.'
    },
    {
      'question': 'Bagaimana prosedur pengembalian dana (refund)?',
      'answer': 'Pengajuan refund dapat dilakukan dengan menghubungi admin basecamp atau CS resmi sesuai kebijakan basecamp terpilih. Apabila refund disetujui, admin akan memproses pengembalian dana dan rincian refund dapat dipantau di halaman Detail Booking pada aplikasi ini.'
    },
    {
      'question': 'Dokumen apa saja yang perlu dibawa saat check-in di basecamp?',
      'answer': 'Anda wajib membawa kartu identitas asli (KTP/SIM/Paspor) yang digunakan saat pendaftaran online, surat keterangan sehat asli dari dokter terbaru, serta bukti e-tiket (QR Code) dari aplikasi ini.'
    },
    {
      'question': 'Bagaimana jika cuaca buruk saat hari pendakian?',
      'answer': 'Demi keselamatan pendaki, pihak pengelola jalur berhak menutup jalur pendakian secara situasional jika kondisi cuaca atau jalur dianggap berbahaya.'
    },
    {
      'question': 'Apakah Gede Booking adalah aplikasi resmi dari pemerintah?',
      'answer': 'Tidak. Gede Booking adalah platform booking independen yang menyediakan layanan pemesanan fasilitas pendakian dari beberapa basecamp swasta mitra kami. Aplikasi ini tidak terafiliasi dengan atau mewakili instansi pemerintah manapun.'
    },
  ];

  List<Map<String, String>> get _filteredFaqs {
    if (_searchQuery.isEmpty) {
      return _staticFaqs;
    }
    return _staticFaqs.where((faq) {
      final q = faq['question']?.toLowerCase() ?? '';
      final a = faq['answer']?.toLowerCase() ?? '';
      final query = _searchQuery.toLowerCase();
      return q.contains(query) || a.contains(query);
    }).toList();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _filteredFaqs;

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'FAQ',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.surfaceContainerLowest, height: 1),
        ),
      ),
      body: Column(
        children: [
          _buildSearchBox(),
          Expanded(
            child: filtered.isEmpty
                ? _buildEmptyState()
                : ListView.builder(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                    itemCount: filtered.length,
                    itemBuilder: (context, index) {
                      return _buildFaqCard(filtered[index]);
                    },
                  ),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchBox() {
    return Container(
      padding: const EdgeInsets.all(16),
      color: Colors.white,
      margin: const EdgeInsets.only(bottom: 12),
      child: Container(
        decoration: BoxDecoration(
          color: const Color(0xFFF8FAFC),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: GedeTrekColors.surfaceContainerLow),
        ),
        child: TextField(
          controller: _searchController,
          onChanged: (val) {
            setState(() {
              _searchQuery = val;
            });
          },
          style: GoogleFonts.hankenGrotesk(
            fontSize: 13,
            color: GedeTrekColors.onSurface,
          ),
          decoration: InputDecoration(
            hintText: 'Cari pertanyaan...',
            hintStyle: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              color: GedeTrekColors.outline,
            ),
            prefixIcon: Icon(Icons.search, color: GedeTrekColors.outline, size: 20),
            suffixIcon: _searchQuery.isNotEmpty
                ? IconButton(
                    icon: Icon(Icons.clear, color: GedeTrekColors.outline, size: 18),
                    onPressed: () {
                      _searchController.clear();
                      setState(() {
                        _searchQuery = '';
                      });
                    },
                  )
                : null,
            border: InputBorder.none,
            contentPadding: const EdgeInsets.symmetric(vertical: 12),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return AppEmptyStateWidget(
      icon: GedeTrekIconGlyph.info,
      title: 'Pertanyaan tidak ditemukan',
      message: 'Coba gunakan kata kunci pencarian lainnya.',
    );
  }

  Widget _buildFaqCard(Map<String, String> faq) {
    final question = faq['question'] ?? 'Pertanyaan';
    final answer = faq['answer'] ?? '-';
    final isDisclaimer = question.toLowerCase().contains('resmi dari pemerintah');

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: isDisclaimer ? const Color(0xFFFFFBEB) : Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
        border: Border.all(
          color: isDisclaimer ? const Color(0xFFFCD34D) : GedeTrekColors.surfaceContainerLowest,
          width: isDisclaimer ? 1.5 : 1.0,
        ),
      ),
      child: Theme(
        data: Theme.of(context).copyWith(
          dividerColor: Colors.transparent,
          colorScheme: ColorScheme.fromSeed(
            seedColor: isDisclaimer ? const Color(0xFFB45309) : GedeTrekColors.primary,
            primary: isDisclaimer ? const Color(0xFFB45309) : GedeTrekColors.primary,
          ),
        ),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
          childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          collapsedShape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          leading: isDisclaimer
              ? const Icon(Icons.info_outline_rounded, color: Color(0xFFB45309), size: 20)
              : null,
          title: Text(
            question,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: isDisclaimer ? const Color(0xFF92400E) : GedeTrekColors.onSurface,
            ),
          ),
          children: [
            Text(
              answer,
              style: GoogleFonts.hankenGrotesk(
                fontSize: 13,
                color: isDisclaimer ? const Color(0xFF92400E) : GedeTrekColors.onSurfaceVariant,
                height: 1.5,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

