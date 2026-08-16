import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../models/checklist_item.dart';
import '../services/checklist_database.dart';

class PackingChecklistScreen extends StatefulWidget {
  const PackingChecklistScreen({super.key});

  @override
  State<PackingChecklistScreen> createState() => _PackingChecklistScreenState();
}

class _PackingChecklistScreenState extends State<PackingChecklistScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  final _db = ChecklistDatabase();
  Map<String, List<ChecklistItem>> _items = {};
  Map<String, int> _progress = {};
  bool _isLoading = true;

  static const _tabs = ['Mudah', 'Sedang', 'Ekstrem'];
  static const _tabKeys = ['mudah', 'sedang', 'ekstrem'];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
    _tabController.addListener(() {
      if (!_tabController.indexIsChanging) setState(() {});
    });
    _loadData();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    final items = <String, List<ChecklistItem>>{};
    for (final key in _tabKeys) {
      items[key] = await _db.getByLevel(key);
    }
    final progress = await _db.getProgress();
    if (mounted) setState(() { _items = items; _progress = progress; _isLoading = false; });
  }

  Future<void> _toggleItem(ChecklistItem item) async {
    if (item.id == null) return;
    final newChecked = !item.isChecked;
    await _db.updateCheck(item.id!, newChecked);
    await _loadData();
  }

  Future<void> _resetLevel(String level) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Reset Checklist?', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800)),
        content: Text('Semua centangan di level ini akan dihapus.', style: GoogleFonts.hankenGrotesk()),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false),
            child: Text('Batal', style: GoogleFonts.hankenGrotesk())),
          TextButton(onPressed: () => Navigator.pop(ctx, true),
            child: Text('Reset', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.error))),
        ],
      ),
    );
    if (confirm == true) {
      await _db.resetLevel(level);
      await _loadData();
    }
  }

  @override
  Widget build(BuildContext context) {
    final currentLevel = _tabKeys[_tabController.index];
    final currentItems = _items[currentLevel] ?? [];
    final total = _progress['${currentLevel}_total'] ?? 0;
    final checked = _progress['${currentLevel}_checked'] ?? 0;

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text('Checklist Perlengkapan', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.black87)),
        centerTitle: true,
        actions: [
          IconButton(
            icon: Icon(Icons.refresh, size: 20, color: GedeTrekColors.textSecondary),
            tooltip: 'Reset level ini',
            onPressed: () => _resetLevel(currentLevel),
          ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1),
        ),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : Column(
              children: [
                const SizedBox(height: 16),
                _buildProgressCard(currentLevel, total, checked),
                _buildTabBar(),
                Expanded(child: _buildTabContent(currentItems)),
              ],
            ),
    );
  }

  Widget _buildProgressCard(String level, int total, int checked) {
    final ratio = total > 0 ? checked / total : 0.0;
    // ignore: unused_local_variable
    final label = _tabs[_tabKeys.indexOf(level)];

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 8, offset: const Offset(0, 4))],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text('Progres $label', style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w800, color: GedeTrekColors.textPrimary)),
                Text('$checked/$total', style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w700, color: GedeTrekColors.primary)),
              ],
            ),
            const SizedBox(height: 8),
            LinearProgressIndicator(
              value: ratio,
              backgroundColor: GedeTrekColors.primaryContainer,
              valueColor: const AlwaysStoppedAnimation<Color>(GedeTrekColors.primary),
              minHeight: 8,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTabBar() {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 12, 16, 4),
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(8),
      ),
      child: TabBar(
        controller: _tabController,
        indicator: BoxDecoration(
          color: GedeTrekColors.primary,
          borderRadius: BorderRadius.circular(8),
        ),
        indicatorSize: TabBarIndicatorSize.tab,
        labelColor: Colors.white,
        unselectedLabelColor: GedeTrekColors.textSecondary,
        labelStyle: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w800),
        unselectedLabelStyle: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.w600),
        dividerColor: Colors.transparent,
        tabs: _tabs.map((t) => Tab(text: t)).toList(),
      ),
    );
  }

  Widget _buildTabContent(List<ChecklistItem> items) {
    if (items.isEmpty) {
      return Center(child: Text('Tidak ada item', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.textSecondary)));
    }

    return ListView.separated(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 80),
      itemCount: items.length,
      separatorBuilder: (_, __) => const SizedBox(height: 6),
      itemBuilder: (_, i) {
        final item = items[i];
        final isChecked = item.isChecked;

        return Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: isChecked ? GedeTrekColors.primary.withValues(alpha: 0.3) : GedeTrekColors.outlineVariant.withValues(alpha: 0.2),
            ),
          ),
          child: CheckboxListTile(
            value: isChecked,
            onChanged: (_) => _toggleItem(item),
            title: Text(item.name, style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: isChecked ? GedeTrekColors.textSecondary : GedeTrekColors.textPrimary,
              decoration: isChecked ? TextDecoration.lineThrough : null,
            )),
            activeColor: GedeTrekColors.primary,
            checkColor: Colors.white,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            contentPadding: const EdgeInsets.symmetric(horizontal: 8),
            dense: true,
          ),
        );
      },
    );
  }
}
