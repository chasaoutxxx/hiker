import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/models/article_model.dart';
import '../core/utils/formatters.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/optimized_image.dart';
import '../services/api_service.dart';
import 'app_webview_screen.dart';

class ArticleDetailScreen extends StatefulWidget {
  final String slug;
  final Map<String, dynamic>? initialData;

  const ArticleDetailScreen({super.key, required this.slug, this.initialData});

  @override
  State<ArticleDetailScreen> createState() => _ArticleDetailScreenState();
}

class _ArticleDetailScreenState extends State<ArticleDetailScreen> {
  ArticleModel? _article;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    if (widget.initialData != null) {
      _article = ArticleModel.fromJson(widget.initialData!);
      _isLoading = false;
    }
    _loadArticle();
  }

  Future<void> _loadArticle() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchArticleDetail(widget.slug);
    if (mounted && data != null) {
      setState(() {
        _article = ArticleModel.fromJson(data);
        _isLoading = false;
      });
    } else if (mounted) {
      if (_article == null) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: _article?.title ?? 'Artikel',
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _article == null
          ? AppEmptyStateWidget(
              icon: GedeTrekIconGlyph.gallery,
              title: 'Artikel Tidak Ditemukan',
              message: 'Artikel yang Anda cari mungkin telah dihapus atau tidak tersedia.',
              action: TextButton(
                onPressed: _loadArticle,
                child: const Text('Muat ulang'),
              ),
            )
          : _buildContent(),
    );
  }

  Widget _buildContent() {
    final a = _article!;
    return SingleChildScrollView(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildHeroImage(a),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: GedeTrekColors.surfaceContainerLowest),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        a.title,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 22,
                          fontWeight: FontWeight.w800,
                          color: GedeTrekColors.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 10),
                      Wrap(
                        crossAxisAlignment: WrapCrossAlignment.center,
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          if (a.categoryName != null)
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 5,
                              ),
                              decoration: BoxDecoration(
                                color: GedeTrekColors.primary.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                a.categoryName!,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: GedeTrekColors.primary,
                                ),
                              ),
                            ),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 5,
                            ),
                            decoration: BoxDecoration(
                              color: GedeTrekColors.surfaceContainerLow,
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.access_time,
                                  size: 13,
                                  color: GedeTrekColors.outline,
                                ),
                                const SizedBox(width: 4),
                                Text(
                                  DateFormatter.formatDate(
                                    a.publishedAt ?? a.createdAt,
                                  ),
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 12,
                                    color: GedeTrekColors.outline,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 20),
                      if (a.content != null)
                        Text(
                          a.content!,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 15,
                            height: 1.8,
                            color: GedeTrekColors.textSecondary,
                          ),
                        ),
                      if (a.externalUrl != null && a.externalUrl!.isNotEmpty) ...[
                        const SizedBox(height: 20),
                        SizedBox(
                          width: double.infinity,
                          child: OutlinedButton.icon(
                            onPressed: () {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (_) => AppWebviewScreen(
                                    url: a.externalUrl!,
                                    title: a.title,
                                  ),
                                ),
                              );
                            },
                            icon: const Icon(Icons.language_rounded, size: 18),
                            label: const Text('Buka Web Asli (In-App WebView)'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: GedeTrekColors.primary,
                              side: const BorderSide(color: GedeTrekColors.primary),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(8),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 24),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHeroImage(ArticleModel a) {
    final imgUrl = a.coverImage != null && a.coverImage!.isNotEmpty
        ? formatImageUrl(a.coverImage)
        : 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&auto=format&fit=crop&q=80';

    return ClipRRect(
      borderRadius: BorderRadius.circular(8),
      child: OptimizedImage(
        imageUrl: imgUrl,
        width: double.infinity,
        height: 190,
        fit: BoxFit.cover,
        errorWidget: Image.network(
          'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800&auto=format&fit=crop&q=80',
          width: double.infinity,
          height: 190,
          fit: BoxFit.cover,
        ),
      ),
    );
  }
}
