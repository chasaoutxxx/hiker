import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import 'poi_detail_screen.dart';
import '../../trails/services/trail_map_service.dart';
import '../../trails/models/trail_point.dart';

class PoiExplorerScreen extends StatefulWidget {
  const PoiExplorerScreen({super.key});
  @override
  State<PoiExplorerScreen> createState() => _PoiExplorerScreenState();
}

class _PoiExplorerScreenState extends State<PoiExplorerScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;
  final _service = TrailMapService();
  final Map<String, List<TrailPoint>> _points = {};
  String _activeFilter = 'all';

  static const _trails = [
    {'slug': 'jalur-cibodas', 'label': 'Cibodas'},
    {'slug': 'jalur-gunung-putri', 'label': 'Gunung Putri'},
    {'slug': 'jalur-selabintana', 'label': 'Selabintana'},
  ];

  static const _filters = [
    {'value': 'all', 'label': 'Semua'},
    {'value': 'basecamp', 'label': 'Basecamp'},
    {'value': 'shelter', 'label': 'Shelter'},
    {'value': 'summit', 'label': 'Puncak'},
    {'value': 'campingGround', 'label': 'Camp'},
    {'value': 'telaga', 'label': 'Telaga'},
  ];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: _trails.length, vsync: this);
    _tabController.addListener(() { if (!_tabController.indexIsChanging) setState(() {}); });
    _loadPoints();
  }

  @override
  void dispose() { _tabController.dispose(); super.dispose(); }

  void _loadPoints() {
    for (final t in _trails) {
      final slug = t['slug'] as String;
      _points[slug] = _service.getDefaultPoints(slug);
    }
  }

  List<TrailPoint> _filteredPoints() {
    final slug = _trails[_tabController.index]['slug'] as String;
    final pts = _points[slug] ?? [];
    if (_activeFilter == 'all') return pts;
    return pts.where((p) => p.type.name == _activeFilter).toList();
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _filteredPoints();
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(backgroundColor: Colors.white, foregroundColor: Colors.black87, elevation: 0, scrolledUnderElevation: 0,
        title: Text('Titik Sepanjang Jalur', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w800, color: Colors.black87)),
        centerTitle: true,
        bottom: PreferredSize(preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1))),
      body: Column(children: [
        Container(
          margin: const EdgeInsets.fromLTRB(16, 12, 16, 4),
          decoration: BoxDecoration(color: GedeTrekColors.primaryContainer, borderRadius: BorderRadius.circular(8)),
          child: TabBar(controller: _tabController, indicator: BoxDecoration(color: GedeTrekColors.primary, borderRadius: BorderRadius.circular(8)),
            indicatorSize: TabBarIndicatorSize.tab, labelColor: Colors.white, unselectedLabelColor: GedeTrekColors.textSecondary,
            labelStyle: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w800),
            unselectedLabelStyle: GoogleFonts.hankenGrotesk(fontSize: 11, fontWeight: FontWeight.w600),
            dividerColor: Colors.transparent,
            tabs: _trails.map((t) => Tab(text: t['label'] as String)).toList()),
        ),
        SizedBox(
          height: 38,
          child: ListView(scrollDirection: Axis.horizontal, padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            children: _filters.map((f) {
              final isSelected = _activeFilter == f['value'];
              return Padding(padding: const EdgeInsets.only(right: 6), child: ChoiceChip(
                label: Text(f['label'] as String, style: GoogleFonts.hankenGrotesk(fontSize: 10, fontWeight: FontWeight.w700,
                  color: isSelected ? Colors.white : GedeTrekColors.textSecondary)),
                selected: isSelected, selectedColor: GedeTrekColors.primary,
                backgroundColor: Colors.white, side: BorderSide(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2), showCheckmark: false,
                onSelected: (_) => setState(() => _activeFilter = f['value'] as String),
              ));
            }).toList()),
        ),
        Expanded(child: filtered.isEmpty
          ? Center(child: Text('Tidak ada titik', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.textSecondary)))
          : ListView.builder(padding: const EdgeInsets.fromLTRB(16, 4, 16, 80), itemCount: filtered.length,
              itemBuilder: (_, i) => _buildPointCard(context, filtered[i]))),
      ]),
    );
  }

  Widget _buildPointCard(BuildContext context, TrailPoint p) {
    return Container(margin: const EdgeInsets.only(bottom: 8),
      child: Material(color: Colors.white, borderRadius: BorderRadius.circular(8), elevation: 0,
        shadowColor: Colors.black.withValues(alpha: 0.04),
        child: InkWell(borderRadius: BorderRadius.circular(8),
          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => PoiDetailScreen(point: p))),
          child: Padding(padding: const EdgeInsets.all(14), child: Row(children: [
            const Icon(Icons.pin_drop_rounded, color: GedeTrekColors.primary, size: 24),
            const SizedBox(width: 16),
            Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(p.name, style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w800, color: GedeTrekColors.textPrimary)),
              const SizedBox(height: 2),
              Row(children: [
                Text(p.elevation != null ? '${p.elevation}m' : '', style: GoogleFonts.hankenGrotesk(fontSize: 10, color: GedeTrekColors.textSecondary)),
                if (p.distanceFromBasecamp != null) Text('  •  ${p.distanceFromBasecamp} km', style: GoogleFonts.hankenGrotesk(fontSize: 10, color: GedeTrekColors.textSecondary)),
                Text('  •  ${p.type.label}', style: GoogleFonts.hankenGrotesk(fontSize: 10, color: GedeTrekColors.textSecondary)),
              ]),
            ])),
            const Icon(Icons.chevron_right_rounded, color: GedeTrekColors.textSecondary, size: 18),
          ])),
        ),
      ),
    );
  }
}
