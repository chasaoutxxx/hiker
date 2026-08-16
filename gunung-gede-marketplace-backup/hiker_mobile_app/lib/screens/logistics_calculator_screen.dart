import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';
import '../services/local_database.dart';
import '../services/api_service.dart';

class LogisticsCalculatorScreen extends StatefulWidget {
  final String? initialTrailSlug;
  const LogisticsCalculatorScreen({super.key, this.initialTrailSlug});

  @override
  State<LogisticsCalculatorScreen> createState() => _LogisticsCalculatorScreenState();
}

class _LogisticsCalculatorScreenState extends State<LogisticsCalculatorScreen> {
  int _days = 2;
  int _members = 4;
  String _selectedTrail = 'cibodas';
  Map<String, dynamic>? _logisticsData;
  bool _isLoading = false;
  final Set<String> _checkedItems = {};

  final Map<String, Map<String, dynamic>> _trailSpecs = {
    'cibodas': {
      'name': 'Jalur Cibodas',
      'distance': '9.8 km',
      'difficulty': 'Sedang (Landai & Bertangga)',
      'water_source': 'Melimpah (Kandang Batu & Kandang Badak)',
      'water_per_person_day': 2.5,
      'gas_extra': 0,
      'note': 'Jalur paling populer & aman. Sumber air jernih melimpah di Pos Kandang Badak.',
    },
    'gunung_putri': {
      'name': 'Jalur Gunung Putri',
      'distance': '7.2 km',
      'difficulty': 'Berat / Terjal (Trek Akar & Tanah)',
      'water_source': 'Terbatas (Wajib Bawa Cadangan dari Pos 1)',
      'water_per_person_day': 3.0,
      'gas_extra': 0,
      'note': 'Jalur tercepat mencapai Surya Kencana, namun elevasi terjal. Butuh hidrasi air +0.5L/orang.',
    },
    'selabintana': {
      'name': 'Jalur Selabintana',
      'distance': '12.5 km',
      'difficulty': 'Sangat Berat & Basah (Hutan Rimbun & Pacet)',
      'water_source': 'Cukup (Aliran Sungai & Pos 3)',
      'water_per_person_day': 3.0,
      'gas_extra': 1,
      'note': 'Jalur terpanjang dengan kelembapan tinggi. Wajib bawa Gaiter / Garam pencegah pacet.',
    },
  };

  @override
  void initState() {
    super.initState();
    if (widget.initialTrailSlug != null) {
      final slugLower = widget.initialTrailSlug!.toLowerCase();
      if (slugLower.contains('putri')) {
        _selectedTrail = 'gunung_putri';
      } else if (slugLower.contains('selabintana')) {
        _selectedTrail = 'selabintana';
      } else {
        _selectedTrail = 'cibodas';
      }
    }
    _recalculate();
  }

  Future<void> _recalculate() async {
    final localData = _computeLocalLogistics(_days, _members, _selectedTrail);
    setState(() {
      _logisticsData = localData;
      _isLoading = false;
    });

    // Load persisted checklist for this configuration
    final cacheKey = 'checklist_${_days}_${_members}_$_selectedTrail';
    try {
      final savedChecked = await LocalDatabaseService.instance.getChecklist(cacheKey);
      if (mounted) {
        setState(() {
          _checkedItems.clear();
          _checkedItems.addAll(savedChecked);
        });
      }
    } catch (e) {
      debugPrint('Error loading checklist: $e');
    }

    try {
      // Capture api before async gap (checklist await above)
      if (!mounted) return;
      final api = Provider.of<ApiService>(context, listen: false);
      final apiData = await api.calculateLogistics(
        days: _days,
        members: _members,
        trailSlug: _selectedTrail,
      );
      if (mounted && apiData != null) {
        // Merge trail spec into summary
        apiData['summary']['trail_name'] = _trailSpecs[_selectedTrail]!['name'];
        setState(() => _logisticsData = apiData);
      }
    } catch (_) {}
  }

  Map<String, dynamic> _computeLocalLogistics(int days, int members, String trailKey) {
    final spec = _trailSpecs[trailKey] ?? _trailSpecs['cibodas']!;
    final double waterPerPerson = spec['water_per_person_day'] as double;
    final int gasExtra = spec['gas_extra'] as int;

    final waterLiters = (days * members * waterPerPerson).toStringAsFixed(1);
    final gasCanisters = ((members / 2) * days).ceil() + gasExtra;
    final tentsCount = (members / 4).ceil();
    final trashBags = (members / 2).ceil();
    final totalMeals = days * 3 * members;
    final portableStoves = tentsCount;

    return {
      'days': days,
      'members': members,
      'trail_spec': spec,
      'summary': {
        'water_liters': waterLiters,
        'gas_canisters': gasCanisters,
        'tents_count': tentsCount,
        'trash_bags': trashBags,
        'total_meals': totalMeals,
      },
      'checklist': [
        {
          'category': 'LOGISTIK UTAMA (${spec['name'].toString().toUpperCase()})',
          'items': [
            {'name': 'Air Minum Bersih ($waterLiters Liter)', 'recommended': '$waterLiters L (${spec['water_source']})', 'is_mandatory': true},
            {'name': 'Tabung Gas Portable ($gasCanisters Kaleng)', 'recommended': '$gasCanisters Kaleng', 'is_mandatory': true},
            {'name': 'Kompor Lapangan / Portable ($portableStoves Unit)', 'recommended': '$portableStoves Unit', 'is_mandatory': true},
            {'name': 'Ransum Makanan ($totalMeals Porsi Makanan)', 'recommended': '$totalMeals Porsi', 'is_mandatory': true},
            {'name': 'Kantong Sampah / Trash Bag ($trashBags Pcs)', 'recommended': '$trashBags Pcs', 'is_mandatory': true},
          ],
        },
        {
          'category': 'PERLENGKAPAN PERLINDUNGAN & WAJIB PENDAKIAN',
          'items': [
            {'name': 'Tenda Camping Kapasitas 4 ($tentsCount Tenda)', 'recommended': '$tentsCount Unit', 'is_mandatory': true},
            {'name': 'Matras Cacing / Alumunium ($members Pcs)', 'recommended': '$members Pcs (1/orang)', 'is_mandatory': true},
            {'name': 'Sleeping Bag Warm Rating 5-10°C ($members Pcs)', 'recommended': '$members Pcs (1/orang)', 'is_mandatory': true},
            {'name': 'Jas Hujan / Ponco ($members Pcs)', 'recommended': '$members Pcs (1/orang)', 'is_mandatory': true},
            {'name': 'Senter Kepala / Headlamp + Baterai Cadangan', 'recommended': '$members Pcs', 'is_mandatory': true},
            {'name': 'Kotak P3K (Betadine, Perban, Obat Hipotermia)', 'recommended': '1 Set Rombongan', 'is_mandatory': true},
          ],
        },
        {
          'category': 'PERALATAN PENDUKUNG KHUSUS ${spec['name'].toString().toUpperCase()}',
          'items': [
            if (trailKey == 'selabintana')
              {'name': 'Gaiter / Pelindung Kaki (Pencegah Pacet)', 'recommended': '$members Pcs (Wajib Jalur Basah)', 'is_mandatory': true},
            if (trailKey == 'gunung_putri')
              {'name': 'Trekking Pole / Tongkat Pendaki Sangat Dianjurkan', 'recommended': '1-2 Pcs / orang (Jalur Terjal)', 'is_mandatory': true},
            {'name': 'Powerbank (Minimal 10.000 mAh)', 'recommended': '1 Pcs / 2 orang', 'is_mandatory': false},
            {'name': 'Pakaian Hangat Cadangan (Jaket Down/Fleece)', 'recommended': '1 Set / orang', 'is_mandatory': true},
            {'name': 'Sepatu Pendaki Sol Grip Bergerigi', 'recommended': 'Wajib dipakai', 'is_mandatory': true},
          ],
        },
      ],
    };
  }

  @override
  Widget build(BuildContext context) {
    final spec = _trailSpecs[_selectedTrail]!;

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: Colors.black87,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: Text(
          'Kalkulator Logistik Pendakian',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.black87,
          ),
        ),
        centerTitle: true,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3), height: 1),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildTrailSelector(),
            const SizedBox(height: 14),
            _buildControlSliders(),
            const SizedBox(height: 14),
            _buildTrailNoteBanner(spec),
            const SizedBox(height: 16),
            if (_isLoading)
              const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()))
            else if (_logisticsData != null) ...[
              _buildSummaryGrid(),
              const SizedBox(height: 20),
              _buildChecklistSection(),
            ],
            const SizedBox(height: 40),
          ],
        ),
      ),
    );
  }

  Widget _buildTrailSelector() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'PILIH JALUR PENDAKIAN AKTIF',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
              letterSpacing: 0.5,
            ),
          ),
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
            decoration: BoxDecoration(
              color: GedeTrekColors.primaryContainer,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GedeTrekColors.secondary.withValues(alpha: 0.3)),
            ),
            child: DropdownButtonHideUnderline(
              child: DropdownButton<String>(
                value: _selectedTrail,
                isExpanded: true,
                icon: const Icon(Icons.keyboard_arrow_down_rounded, color: GedeTrekColors.primary),
                items: _trailSpecs.entries.map((e) {
                  return DropdownMenuItem<String>(
                    value: e.key,
                    child: Text(
                      '${e.value['name']} (${e.value['distance']})',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.primary,
                      ),
                    ),
                  );
                }).toList(),
                onChanged: (val) {
                  if (val != null) {
                    setState(() => _selectedTrail = val);
                    _recalculate();
                  }
                },
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTrailNoteBanner(Map<String, dynamic> spec) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFCCFBF1),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.secondary.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.terrain_rounded, color: Color(0xFF0D9488), size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Karakter ${spec['name']}:',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w900,
                    color: const Color(0xFF012D1D),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  '${spec['note']} (Kondisi air: ${spec['water_source']})',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    color: const Color(0xFF012D1D),
                    height: 1.3,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildControlSliders() {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'LAMA PENDAKIAN',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryContainer,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  '$_days Hari',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w900,
                    color: GedeTrekColors.primary,
                  ),
                ),
              ),
            ],
          ),
          Slider(
            value: _days.toDouble(),
            min: 1,
            max: 5,
            divisions: 4,
            activeColor: GedeTrekColors.primary,
            onChanged: (v) {
              setState(() => _days = v.round());
              _recalculate();
            },
          ),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'JUMLAH ANGGOTA ROMBONGAN',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: GedeTrekColors.primary,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryContainer,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  '$_members Pendaki',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w900,
                    color: GedeTrekColors.primary,
                  ),
                ),
              ),
            ],
          ),
          Slider(
            value: _members.toDouble(),
            min: 1,
            max: 10,
            divisions: 9,
            activeColor: GedeTrekColors.primary,
            onChanged: (v) {
              setState(() => _members = v.round());
              _recalculate();
            },
          ),
        ],
      ),
    );
  }

  Widget _buildSummaryGrid() {
    final s = _logisticsData!['summary'] as Map<String, dynamic>;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'ESTIMASI KEBUTUHAN HASIL KALKULASI',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            fontWeight: FontWeight.w900,
            color: GedeTrekColors.textPrimary,
            letterSpacing: 0.5,
          ),
        ),
        const SizedBox(height: 10),
        GridView.count(
          crossAxisCount: 2,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          crossAxisSpacing: 10,
          mainAxisSpacing: 10,
          childAspectRatio: 2.2,
          children: [
            _summaryItem('Air Minum', '${s['water_liters']} Liter', Icons.water_drop_rounded),
            _summaryItem('Tabung Gas', '${s['gas_canisters']} Kaleng', Icons.local_fire_department_rounded),
            _summaryItem('Tenda Kap. 4', '${s['tents_count']} Unit', Icons.cabin_rounded),
            _summaryItem('Ransum Makan', '${s['total_meals']} Porsi', Icons.restaurant_rounded),
          ],
        ),
      ],
    );
  }

  Widget _summaryItem(String label, String val, IconData icon) {
    return Container(
      padding: const EdgeInsets.all(12),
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
        border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.2)),
      ),
      child: Row(
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 4),
            child: Icon(icon, color: GedeTrekColors.primary, size: 22),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(label, style: GoogleFonts.hankenGrotesk(fontSize: 10, color: GedeTrekColors.textSecondary, fontWeight: FontWeight.w600)),
                Text(
                  val,
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.w900,
                    color: GedeTrekColors.textPrimary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildChecklistSection() {
    final categories = _logisticsData!['checklist'] as List;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: categories.map((cat) {
        final catMap = cat as Map<String, dynamic>;
        final title = catMap['category'] as String;
        final items = catMap['items'] as List;

        return Container(
          margin: const EdgeInsets.only(bottom: 14),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
                blurRadius: 8,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 11,
                  fontWeight: FontWeight.w900,
                  color: GedeTrekColors.primary,
                  letterSpacing: 0.5,
                ),
              ),
              const SizedBox(height: 10),
              ...items.map((item) {
                final itemMap = item as Map<String, dynamic>;
                final name = itemMap['name'] as String;
                final rec = itemMap['recommended'] as String;
                final isChecked = _checkedItems.contains(name);

                return CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  dense: true,
                  activeColor: GedeTrekColors.primary,
                  value: isChecked,
                  title: Text(
                    name,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      decoration: isChecked ? TextDecoration.lineThrough : null,
                      color: isChecked ? Colors.grey : Colors.black87,
                    ),
                  ),
                  subtitle: Text(
                    'Rekomendasi: $rec',
                    style: GoogleFonts.hankenGrotesk(fontSize: 10.5, color: Colors.grey),
                  ),
                  onChanged: (v) {
                    setState(() {
                      if (v == true) {
                        _checkedItems.add(name);
                      } else {
                        _checkedItems.remove(name);
                      }
                    });
                    // Persist checklist
                    final cacheKey = 'checklist_${_days}_${_members}_$_selectedTrail';
                    LocalDatabaseService.instance.saveChecklist(cacheKey, _checkedItems.toList());
                  },
                );
              }),
            ],
          ),
        );
      }).toList(),
    );
  }
}
