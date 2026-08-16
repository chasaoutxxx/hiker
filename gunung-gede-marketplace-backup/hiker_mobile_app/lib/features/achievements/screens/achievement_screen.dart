import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../models/achievement.dart';
import '../services/achievement_service.dart';

class AchievementScreen extends StatefulWidget {
  const AchievementScreen({super.key});

  @override
  State<AchievementScreen> createState() => _AchievementScreenState();
}

class _AchievementScreenState extends State<AchievementScreen> {
  List<Achievement> _achievements = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _isLoading = true);
    final list = await AchievementService().checkAll();
    if (mounted) {
      setState(() {
        _achievements = list;
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final unlocked = _achievements.where((a) => a.isUnlocked).length;
    final total = _achievements.length;
    final percentage = total > 0 ? (unlocked / total * 100).toInt() : 0;

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          'Pencapaian Pendaki',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.black87,
          ),
        ),
        centerTitle: true,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1,
          ),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _load,
              color: GedeTrekColors.primary,
              child: CustomScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                slivers: [
                  // Progress Header Card
                  SliverToBoxAdapter(
                    child: Container(
                      margin: const EdgeInsets.fromLTRB(16, 16, 16, 12),
                      padding: const EdgeInsets.all(18),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                          colors: [
                            Color(0xFF012D1D),
                            Color(0xFF0D9488),
                          ],
                        ),
                        borderRadius: BorderRadius.circular(8),
                        boxShadow: [
                          BoxShadow(
                            color: const Color(0xFF012D1D).withValues(alpha: 0.25),
                            blurRadius: 10,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.emoji_events_rounded, color: Color(0xFFFACC15), size: 20),
                                    const SizedBox(width: 6),
                                    Text(
                                      'Lencana Eksplorasi',
                                      style: GoogleFonts.hankenGrotesk(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w900,
                                        color: Colors.white,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  '$unlocked dari $total lencana berhasil diraih',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w500,
                                    color: Colors.white.withValues(alpha: 0.85),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 16),
                          Stack(
                            alignment: Alignment.center,
                            children: [
                              SizedBox(
                                width: 58,
                                height: 58,
                                child: CircularProgressIndicator(
                                  value: total > 0 ? unlocked / total : 0,
                                  backgroundColor: Colors.white.withValues(alpha: 0.2),
                                  valueColor: const AlwaysStoppedAnimation<Color>(Colors.white),
                                  strokeWidth: 5.5,
                                ),
                              ),
                              Text(
                                '$percentage%',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w900,
                                  color: Colors.white,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),

                  // Section Title
                  SliverToBoxAdapter(
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(18, 8, 18, 10),
                      child: Text(
                        'DAFTAR LENCANA PENCAPAIAN',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          color: GedeTrekColors.primary,
                          letterSpacing: 0.8,
                        ),
                      ),
                    ),
                  ),

                  // Achievement Grid (Compact 3 Columns)
                  SliverPadding(
                    padding: const EdgeInsets.fromLTRB(14, 0, 14, 30),
                    sliver: SliverGrid(
                      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: 3,
                        childAspectRatio: 0.68,
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                      ),
                      delegate: SliverChildBuilderDelegate(
                        (context, index) => _buildBadgeCard(_achievements[index]),
                        childCount: _achievements.length,
                      ),
                    ),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _buildBadgeCard(Achievement a) {
    final isUnlocked = a.isUnlocked;

    return Container(
      padding: const EdgeInsets.fromLTRB(8, 10, 8, 8),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: isUnlocked
              ? GedeTrekColors.primary.withValues(alpha: 0.35)
              : GedeTrekColors.outlineVariant.withValues(alpha: 0.25),
          width: isUnlocked ? 1.5 : 1.0,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isUnlocked ? 0.04 : 0.015),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          // Circular Medal Background
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: isUnlocked
                  ? const Color(0xFFFEF3C7) // Pale Trophy Gold
                  : GedeTrekColors.surfaceContainerHigh,
            ),
            alignment: Alignment.center,
            child: SizedBox(
              width: 26,
              height: 26,
              child: SvgPicture.asset(
                a.iconAsset,
                colorFilter: isUnlocked
                    ? null
                    : ColorFilter.mode(
                        GedeTrekColors.textSecondary.withValues(alpha: 0.4),
                        BlendMode.srcIn,
                      ),
                placeholderBuilder: (_) => Icon(
                  PhosphorIcons.medal(),
                  color: isUnlocked ? Colors.amber.shade700 : Colors.grey,
                  size: 20,
                ),
              ),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            a.name,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w800,
              color: isUnlocked ? GedeTrekColors.textPrimary : GedeTrekColors.textSecondary,
            ),
            textAlign: TextAlign.center,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 2),
          Text(
            a.description,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 9.2,
              color: isUnlocked ? GedeTrekColors.textSecondary : GedeTrekColors.textSecondary.withValues(alpha: 0.6),
              height: 1.2,
            ),
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
          const Spacer(),
          if (!isUnlocked)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
              decoration: BoxDecoration(
                color: GedeTrekColors.surfaceContainerHigh,
                borderRadius: BorderRadius.circular(100),
              ),
              child: Text(
                'TERKUNCI',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 7.5,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.textSecondary,
                ),
              ),
            )
          else
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
              decoration: BoxDecoration(
                color: GedeTrekColors.success.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(100),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.check_circle_rounded, size: 9, color: GedeTrekColors.success),
                  const SizedBox(width: 2),
                  Text(
                    'DIRAIH',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 7.5,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.success,
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}
