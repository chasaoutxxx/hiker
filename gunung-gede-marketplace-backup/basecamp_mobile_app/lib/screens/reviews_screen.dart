import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';
import '../core/theme/app_colors.dart';
import '../core/widgets/empty_state_widget.dart';
import '../core/utils/formatters.dart';

class ReviewsScreen extends StatefulWidget {
  const ReviewsScreen({super.key});

  @override
  State<ReviewsScreen> createState() => _ReviewsScreenState();
}

class _ReviewsScreenState extends State<ReviewsScreen> {
  bool _isLoading = false;

  String _selectedFilter = 'Semua';
  String _searchQuery = '';
  final TextEditingController _searchCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _fetchData();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _fetchData() async {
    setState(() => _isLoading = true);
    try {
      final api = Provider.of<ApiService>(context, listen: false);
      await api.fetchReviews();
    } catch (e) {
      debugPrint("Error fetching reviews: $e");
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final allReviews = api.reviews;

    final filteredReviews = allReviews.where((r) {
      bool matchSearch = true;
      if (_searchQuery.isNotEmpty) {
        final q = _searchQuery.toLowerCase();
        final code = (r['booking_code'] ?? '').toString().toLowerCase();
        final name = (r['customer_name'] ?? '').toString().toLowerCase();
        matchSearch = code.contains(q) || name.contains(q);
      }
      if (!matchSearch) return false;

      final rating = r['rating'] ?? 5;
      final reply = r['reply'];
      final hasReply = reply != null && reply.toString().trim().isNotEmpty;

      if (_selectedFilter == 'Belum Dibalas') return !hasReply;
      if (_selectedFilter == 'Bintang 5') return rating == 5;
      if (_selectedFilter == 'Bintang 1-3') return rating <= 3;
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(
          'Ulasan Pendaki',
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
      body: _isLoading && allReviews.isEmpty
          ? const Center(child: CircularProgressIndicator())
          : Column(
              children: [
                _buildStickyHeader(allReviews),
                Expanded(
                  child: RefreshIndicator(
                    onRefresh: _fetchData,
                    color: AppColors.forestGreen,
                    child: filteredReviews.isEmpty
                        ? ListView(
                            physics: const AlwaysScrollableScrollPhysics(),
                            children: [
                              SizedBox(height: MediaQuery.of(context).size.height * 0.2),
                              EmptyStateWidget(
                                icon: Icons.search_off_rounded,
                                title: _searchQuery.isEmpty ? 'Tidak Ada Ulasan' : 'Tidak Ditemukan',
                                subtitle: _searchQuery.isEmpty
                                    ? 'Belum ada ulasan yang sesuai dengan filter.'
                                    : 'Tidak ada ulasan dengan kata kunci "$_searchQuery".',
                              ),
                            ],
                          )
                        : ListView.builder(
                            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                            itemCount: filteredReviews.length,
                            itemBuilder: (context, index) {
                              return _buildReviewCard(filteredReviews[index]);
                            },
                          ),
                  ),
                ),
              ],
            ),
    );
  }

  Widget _buildStickyHeader(List<dynamic> all) {
    int total = all.length;
    double avg = total > 0 ? all.map((r) => r['rating'] ?? 5).reduce((a, b) => a + b) / total : 0;
    int unreplied = all.where((r) => r['reply'] == null || r['reply'].toString().trim().isEmpty).length;

    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
      child: Column(
        children: [
          // Rating Summary
          if (total > 0)
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Total Ulasan', style: TextStyle(fontSize: 12, color: AppColors.stoneGray, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 4),
                    Text('$total Pendaki', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w900, color: AppColors.charcoal)),
                  ],
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFFFBEB),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: Colors.amber.shade200),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.star_rounded, color: Colors.amber, size: 24),
                      const SizedBox(width: 8),
                      Text(avg.toStringAsFixed(1), style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w900, color: Colors.amber.shade900)),
                    ],
                  ),
                ),
              ],
            ),
          
          if (total > 0) const SizedBox(height: 16),

          // Search Bar
          TextField(
            controller: _searchCtrl,
            onChanged: (v) => setState(() => _searchQuery = v),
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w500),
            decoration: InputDecoration(
              hintText: 'Cari nama atau kode booking...',
              hintStyle: TextStyle(color: Colors.grey.shade400, fontSize: 13),
              prefixIcon: Icon(Icons.search_rounded, color: Colors.grey.shade400, size: 20),
              suffixIcon: _searchQuery.isNotEmpty
                  ? IconButton(
                      icon: const Icon(Icons.clear_rounded, size: 18),
                      onPressed: () {
                        _searchCtrl.clear();
                        setState(() => _searchQuery = '');
                      },
                    )
                  : null,
              filled: true,
              fillColor: const Color(0xFFF8FAFC),
              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 0),
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
            ),
          ),
          const SizedBox(height: 12),

          // Filter Chips
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _buildChip('Semua'),
                _buildChip('Belum Dibalas', badgeCount: unreplied),
                _buildChip('Bintang 5'),
                _buildChip('Bintang 1-3'),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildChip(String label, {int? badgeCount}) {
    final isSelected = _selectedFilter == label;
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: FilterChip(
        selected: isSelected,
        label: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(label, style: TextStyle(fontSize: 12, fontWeight: isSelected ? FontWeight.bold : FontWeight.w600)),
            if (badgeCount != null && badgeCount > 0) ...[
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: isSelected ? Colors.white : AppColors.error,
                  borderRadius: BorderRadius.circular(100),
                ),
                child: Text(
                  badgeCount.toString(),
                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: isSelected ? AppColors.forestGreen : Colors.white),
                ),
              ),
            ]
          ],
        ),
        labelStyle: TextStyle(color: isSelected ? Colors.white : AppColors.charcoal),
        backgroundColor: Colors.white,
        selectedColor: AppColors.forestGreen,
        checkmarkColor: Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
          side: BorderSide(color: isSelected ? AppColors.forestGreen : const Color(0xFFE2E8F0)),
        ),
        onSelected: (v) {
          HapticFeedback.lightImpact();
          setState(() => _selectedFilter = label);
        },
      ),
    );
  }

  Widget _buildReviewCard(Map<String, dynamic> r) {
    final reply = r['reply'];
    final rating = r['rating'] ?? 5;
    final name = r['customer_name'] ?? 'Anonim';
    final date = DateFormatter.formatDate(r['created_at']);
    final code = r['booking_code'] ?? 'N/A';

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            name,
                            style: GoogleFonts.hankenGrotesk(
                              fontWeight: FontWeight.w900,
                              fontSize: 15,
                              color: AppColors.charcoal,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Booking #$code',
                            style: TextStyle(color: AppColors.stoneGray, fontSize: 11, fontWeight: FontWeight.bold),
                          ),
                        ],
                      ),
                    ),
                    Text(
                      date,
                      style: TextStyle(color: Colors.grey[400], fontSize: 11),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: List.generate(5, (i) {
                    return Icon(
                      i < rating ? Icons.star_rounded : Icons.star_border_rounded,
                      color: Colors.amber,
                      size: 20,
                    );
                  }),
                ),
                const SizedBox(height: 12),
                Text(
                  r['comment'] ?? 'Tidak ada komentar.',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    color: AppColors.charcoal,
                    height: 1.5,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),

          if (reply != null && reply.toString().trim().isNotEmpty)
            _buildReplyBox(r['id'], reply.toString())
          else
            _buildAddReplyButton(r['id']),
        ],
      ),
    );
  }

  Widget _buildReplyBox(int reviewId, String text) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: const BoxDecoration(
        color: Color(0xFFF8FAFC),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(20)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.reply_all_rounded, size: 14, color: AppColors.mossGreen),
                  const SizedBox(width: 6),
                  Text(
                    'BALASAN ANDA',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10,
                      fontWeight: FontWeight.w900,
                      color: AppColors.mossGreen,
                      letterSpacing: 0.5,
                    ),
                  ),
                ],
              ),
              GestureDetector(
                onTap: () => _showReplyDialog(reviewId, existingReply: text),
                child: const Icon(Icons.edit_note_rounded, size: 20, color: Colors.grey),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            text,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              color: AppColors.stoneGray,
              fontStyle: FontStyle.italic,
              height: 1.4,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAddReplyButton(int reviewId) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
      child: SizedBox(
        width: double.infinity,
        child: OutlinedButton.icon(
          onPressed: () => _showReplyDialog(reviewId),
          icon: const Icon(Icons.add_comment_rounded, size: 16),
          label: Text('Balas Ulasan', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800)),
          style: OutlinedButton.styleFrom(
            foregroundColor: AppColors.mossGreen,
            side: const BorderSide(color: Color(0xFF99F6E4)),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
            padding: const EdgeInsets.symmetric(vertical: 10),
          ),
        ),
      ),
    );
  }

  void _showReplyDialog(int reviewId, {String? existingReply}) {
    HapticFeedback.lightImpact();
    final controller = TextEditingController(text: existingReply);
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          title: Text(
            existingReply != null ? 'Edit Balasan' : 'Tulis Balasan',
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 18),
          ),
          content: TextField(
            controller: controller,
            maxLines: 4,
            autofocus: true,
            decoration: InputDecoration(
              hintText: 'Tulis pesan balasan untuk pendaki...',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(16)),
              filled: true,
              fillColor: const Color(0xFFF8FAFC),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Batal', style: TextStyle(color: AppColors.stoneGray, fontWeight: FontWeight.bold)),
            ),
            ElevatedButton(
              onPressed: () async {
                final replyText = controller.text.trim();
                if (replyText.isEmpty) return;

                final api = Provider.of<ApiService>(context, listen: false);
                final scaffold = ScaffoldMessenger.of(context);
                Navigator.pop(context);

                setState(() => _isLoading = true);
                final success = await api.replyReview(reviewId, replyText);
                if (mounted) {
                  setState(() => _isLoading = false);
                  scaffold.showSnackBar(
                    SnackBar(
                      content: Text(success ? 'Balasan dikirim' : 'Gagal mengirim balasan'),
                      backgroundColor: success ? AppColors.success : AppColors.error,
                    ),
                  );
                  _fetchData();
                }
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.forestGreen,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              ),
              child: const Text('Simpan Balasan', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
            ),
          ],
        );
      },
    );
  }
}
