import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_app_bar.dart';
import '../services/api_service.dart';

class TestimonialScreen extends StatefulWidget {
  final int? basecampId;
  final String? basecampName;

  const TestimonialScreen({super.key, this.basecampId, this.basecampName});

  @override
  State<TestimonialScreen> createState() => _TestimonialScreenState();
}

class _TestimonialScreenState extends State<TestimonialScreen> {
  List<Map<String, dynamic>> _testimonials = [];
  bool _isLoading = true;
  int _totalReviews = 0;
  double _avgRating = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadTestimonials());
  }

  Future<void> _loadTestimonials() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final allReviews = <Map<String, dynamic>>[];
    int totalRating = 0;

    if (widget.basecampId != null) {
      final reviews = await api.fetchBasecampReviews(widget.basecampId!);
      for (final r in reviews) {
        if (r is Map<String, dynamic>) {
          r['basecamp_name'] = widget.basecampName ?? '';
          allReviews.add(r);
          totalRating += SafeParser.parseInt(r['rating']);
        }
      }
    } else {
      final basecamps = api.basecamps;
      if (basecamps.isEmpty) {
        await api.fetchBasecamps();
      }

      final camps = api.basecamps.take(5).toList();
      for (final bc in camps) {
        final bcId = SafeParser.parseInt(bc['id']);
        if (bcId <= 0) continue;
        final reviews = await api.fetchBasecampReviews(bcId);
        for (final r in reviews) {
          if (r is Map<String, dynamic>) {
            r['basecamp_name'] = bc['name'] ?? '';
            r['basecamp_slug'] = bc['slug'] ?? '';
            allReviews.add(r);
            totalRating += SafeParser.parseInt(r['rating']);
          }
        }
      }
    }

    if (mounted) {
      setState(() {
        _testimonials = allReviews;
        _totalReviews = allReviews.length;
        _avgRating = _totalReviews > 0 ? totalRating / _totalReviews : 0;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: widget.basecampName != null ? 'Ulasan ${widget.basecampName}' : 'Testimonial',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1.0,
          ),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: GedeTrekColors.primary))
          : _testimonials.isEmpty
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(32),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(Icons.rate_review_outlined, size: 64, color: GedeTrekColors.outline),
                        const SizedBox(height: 16),
                        Text('Belum ada testimonial', style: GoogleFonts.hankenGrotesk(fontSize: 16, fontWeight: FontWeight.w600, color: GedeTrekColors.onSurfaceVariant)),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  onRefresh: _loadTestimonials,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      children: [
                        _buildStatsBanner(),
                        const SizedBox(height: 16),
                        ..._testimonials.map((t) => Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: _buildTestimonialCard(t),
                        )),
                      ],
                    ),
                  ),
                ),
    );
  }

  Widget _buildStatsBanner() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [GedeTrekColors.primary, Color(0xFF0D9488)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: [
          _statItem('$_totalReviews', 'Ulasan'),
          Container(width: 1, height: 40, color: Colors.white24),
          _statItem(_avgRating.toStringAsFixed(1), 'Rata-rata'),
          Container(width: 1, height: 40, color: Colors.white24),
          _statItem('${_testimonials.length}', 'Testimonial'),
        ],
      ),
    );
  }

  Widget _statItem(String value, String label) {
    return Column(
      children: [
        Text(value, style: GoogleFonts.hankenGrotesk(fontSize: 22, fontWeight: FontWeight.w800, color: Colors.white)),
        const SizedBox(height: 2),
        Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 11, color: Colors.white70)),
      ],
    );
  }

  Widget _buildTestimonialCard(Map<String, dynamic> review) {
    final user = review['user'] as Map<String, dynamic>?;
    final userName = user?['name'] ?? 'Pendaki';
    final rating = SafeParser.parseInt(review['rating']);
    final comment = review['comment'] as String? ?? '';
    final basecampName = review['basecamp_name'] as String? ?? '';

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                radius: 18,
                backgroundColor: GedeTrekColors.primaryFixed,
                child: Text(
                  userName.isNotEmpty ? userName[0].toUpperCase() : 'P',
                  style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700, color: GedeTrekColors.primary, fontSize: 14),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(userName, style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w700, color: GedeTrekColors.onSurface)),
                    if (basecampName.isNotEmpty)
                      Text(basecampName, style: GoogleFonts.hankenGrotesk(fontSize: 11, color: GedeTrekColors.onSurfaceVariant)),
                  ],
                ),
              ),
              _ratingStars(rating),
            ],
          ),
          if (comment.isNotEmpty) ...[
            const SizedBox(height: 12),
            Text(comment, style: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.textSecondary, height: 1.4)),
          ],
        ],
      ),
    );
  }

  Widget _ratingStars(int rating) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: List.generate(5, (i) => Icon(
        i < rating ? Icons.star : Icons.star_border,
        size: 16,
        color: const Color(0xFFF59E0B),
      )),
    );
  }
}