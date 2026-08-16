import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/basecamp_cover_image.dart';
import '../services/api_service.dart';
import 'basecamp_detail_screen.dart';

class WishlistScreen extends StatefulWidget {
  const WishlistScreen({super.key});

  @override
  State<WishlistScreen> createState() => _WishlistScreenState();
}

class _WishlistScreenState extends State<WishlistScreen> {
  List<dynamic> _wishlists = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _isLoading = true);
    final api = context.read<ApiService>();
    final data = await api.fetchWishlists();
    if (mounted)
      setState(() {
        _wishlists = data;
        _isLoading = false;
      });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: const GedeAppBar(title: 'Wishlist'),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _wishlists.isEmpty
          ? AppEmptyStateWidget(
              icon: GedeTrekIconGlyph.favoriteOutline,
              title: 'Belum ada basecamp favorit',
              message: 'Jelajahi jalur dan tambahkan basecamp ke wishlist Anda',
              action: TextButton(
                onPressed: _load,
                child: const Text('Muat ulang'),
              ),
            )
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: _wishlists.length,
                separatorBuilder: (_, _) => const SizedBox(height: 10),
                itemBuilder: (context, index) {
                  final item = _wishlists[index];
                  final bc = item['basecamp'] ?? item;
                  final name = bc['name'] ?? '-';
                  final location = bc['address'] ?? '';
                  final rawImage = bc['cover_image'];
                  final image = formatImageUrl(
                    rawImage is String ? rawImage : null,
                  );
                  final slug = bc['slug'] ?? '';
                  return Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.04),
                          blurRadius: 8,
                        ),
                      ],
                    ),
                    child: Material(
                      color: Colors.transparent,
                      borderRadius: BorderRadius.circular(8),
                      child: InkWell(
                        onTap: slug.isNotEmpty
                            ? () => Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (_) =>
                                      BasecampDetailScreen(slug: slug),
                                ),
                              )
                            : null,
                        borderRadius: BorderRadius.circular(8),
                        child: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Row(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: SizedBox(
                                  width: 64,
                                  height: 64,
                                  child: _buildImage(image, name),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      name,
                                      style: GoogleFonts.hankenGrotesk(
                                        fontWeight: FontWeight.w700,
                                        fontSize: 14,
                                        color: GedeTrekColors.onSurface,
                                      ),
                                    ),
                                    if (location.isNotEmpty) ...[
                                      const SizedBox(height: 2),
                                      Text(
                                        location,
                                        style: GoogleFonts.hankenGrotesk(
                                          fontSize: 12,
                                          color:
                                              GedeTrekColors.onSurfaceVariant,
                                        ),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                              const GedeTrekIcon(
                                GedeTrekIconGlyph.chevronRight,
                                size: 20,
                                color: GedeTrekColors.outline,
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
    );
  }

  /// Renders the basecamp cover image with a graceful fallback when the URL
  /// is empty or fails to load (H1 — relative URL fix).
  Widget _buildImage(String url, String name) {
    return BasecampCoverImage(coverUrl: url, width: 64, height: 64);
  }
}
