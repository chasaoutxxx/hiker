// ignore_for_file: deprecated_member_use
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../services/api_service.dart';
import 'login_screen.dart';
import 'booking_success_screen.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../core/models/package_model.dart';

class FormPendaftaranScreen extends StatefulWidget {
  final int? initialBasecampId;
  final int? initialPackageId;
  final int? initialTrailId;
  final DateTime? initialDate;
  final int? initialGroupSize;
  final Map<int, int>? initialRentalSelection;
  final bool isBasecampLocked;
  final List<dynamic>? initialPackages;

  const FormPendaftaranScreen({
    super.key,
    this.initialBasecampId,
    this.initialPackageId,
    this.initialTrailId,
    this.initialDate,
    this.initialGroupSize,
    this.initialRentalSelection,
    this.isBasecampLocked = false,
    this.initialPackages,
  });

  @override
  State<FormPendaftaranScreen> createState() => _FormPendaftaranScreenState();
}

class _FormPendaftaranScreenState extends State<FormPendaftaranScreen> {
  final _formKey = GlobalKey<FormState>();

  // Trail selection
  List<dynamic> _trailsList = [];
  Map<int, List<dynamic>> _basecampsByTrail = {};
  int? _selectedTrailId;

  // Basecamp & package
  int? _selectedBasecampId;
  int? _selectedPackageId;
  List<dynamic> _packagesList = [];
  // Rental items for selected basecamp
  List<dynamic> _rentalItems = [];
  Map<int, int> _rentalSelection = {}; // rentalItemId -> quantity

  // Date & group
  DateTime? _selectedDate;
  int _groupSize = 1;
  Map<String, dynamic>? _quotaForSelectedDate;
  bool _isFetchingQuota = false;
  List<Map<String, dynamic>> _altBasecamps = [];
  bool _loadingAlternatives = false;
  bool _alternativesFetched = false;

  // Leader data (matches web)
  final _nameCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _nikCtrl = TextEditingController();
  String _gender = 'L';
  final _addressCtrl = TextEditingController();
  final _emergencyNameCtrl = TextEditingController();
  final _emergencyPhoneCtrl = TextEditingController();
  final _emergencyRelationCtrl = TextEditingController();

  // KTP
  File? _ktpImage;
  String? _ktpFileName;
  final _picker = ImagePicker();

  // Coupon
  final _couponCtrl = TextEditingController();
  double _couponDiscount = 0;
  bool _isApplyingCoupon = false;
  String? _couponError;
  String? _appliedCouponCode;

  // Cashback
  bool _useCashback = false;
  double _cashbackUsed = 0;

  // Stepper
  int _currentStep = 0;
  final PageController _stepController = PageController();

  // Other
  String _notes = '';
  bool _termsAccepted = false;
  bool _isSubmitting = false;
  bool _isLoadingData = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      await _loadData();
      _prefillFromProfile();
    });
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _phoneCtrl.dispose();
    _nikCtrl.dispose();
    _addressCtrl.dispose();
    _emergencyNameCtrl.dispose();
    _emergencyPhoneCtrl.dispose();
    _emergencyRelationCtrl.dispose();
    _couponCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    final api = Provider.of<ApiService>(context, listen: false);
    if (!api.isLoggedIn) {
      if (mounted) {
        Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const LoginScreen()));
      }
      return;
    }

    // Use cached in-memory basecamps and trails if available for instant loading
    if (api.basecamps.isEmpty || api.trails.isEmpty) {
      await Future.wait([
        if (api.basecamps.isEmpty) api.fetchBasecamps(),
        if (api.trails.isEmpty) api.fetchTrails(),
      ]);
    }

    // Non-blocking background fetches for profile and cashback
    if (api.userProfile == null) {
      api.fetchProfile().then((_) {
        if (mounted) _prefillFromProfile();
      });
    } else {
      _prefillFromProfile();
    }
    api.fetchCashback();

    if (mounted) {
      _groupBasecampsByTrail(api.basecamps);
      setState(() {
        _trailsList = api.trails;
        _rentalSelection = widget.initialRentalSelection != null
            ? Map.from(widget.initialRentalSelection!)
            : {};

        if (widget.initialDate != null) {
          _selectedDate = widget.initialDate;
        }
        if (widget.initialGroupSize != null && widget.initialGroupSize! > 0) {
          _groupSize = widget.initialGroupSize!;
        }

        if (widget.initialTrailId != null) {
          _selectedTrailId = widget.initialTrailId;
        } else if (widget.initialBasecampId != null) {
          for (final entry in _basecampsByTrail.entries) {
            final bcList = entry.value;
            if (bcList.any(
              (bc) => SafeParser.parseInt(bc['id']) == widget.initialBasecampId,
            )) {
              _selectedTrailId = entry.key;
              break;
            }
          }
        }
      });

      if (_selectedTrailId != null) {
        if (widget.initialBasecampId != null) {
          final bcs = _basecampsByTrail[_selectedTrailId] ?? [];
          final bc = bcs.firstWhere(
            (element) =>
                SafeParser.parseInt(element['id']) == widget.initialBasecampId,
            orElse: () => null,
          );
          if (bc != null) {
            await _onBasecampSelected(
              bc,
              preselectedPackageId: widget.initialPackageId,
              preserveRentalSelection: true,
            );
          } else {
            await _loadTrailPackages(_selectedTrailId!, preselectedPackageId: widget.initialPackageId);
          }
        } else {
          await _loadTrailPackages(_selectedTrailId!, preselectedPackageId: widget.initialPackageId);
        }
      }

      if (mounted) {
        setState(() {
          _isLoadingData = false;
        });
      }
    }
  }

  Future<void> _loadTrailPackages(int trailId, {int? preselectedPackageId}) async {
    final basecamps = _basecampsByTrail[trailId] ?? [];
    if (basecamps.isEmpty) return;

    final api = Provider.of<ApiService>(context, listen: false);
    final allPackages = <Map<String, dynamic>>[];
    final allRentals = <Map<String, dynamic>>[];

    final detailFutures = basecamps.map<Future<Map<String, dynamic>?>>((bc) async {
      final slug = bc['slug']?.toString() ?? '';
      if (slug.isEmpty) return null;
      return api.fetchBasecampDetail(slug);
    }).toList();

    final details = await Future.wait(detailFutures);
    for (final detail in details) {
      if (detail == null) continue;
      final pkgs = detail['packages'] as List? ?? [];
      for (final p in pkgs) {
        if (p is Map<String, dynamic>) {
          allPackages.add(p);
        }
      }
      final rentals = detail['rental_items'] ?? detail['rentalItems'];
      if (rentals is List) {
        for (final r in rentals) {
          if (r is Map<String, dynamic>) {
            allRentals.add(r);
          }
        }
      }
    }

    final uniquePackages = <String, Map<String, dynamic>>{};
    for (final p in allPackages) {
      final type = (p['type'] ?? 'reguler').toString();
      uniquePackages.putIfAbsent(type, () => p);
    }
    final deduplicatedPackages = uniquePackages.values.toList();

    final uniqueRentals = <int, Map<String, dynamic>>{};
    for (final r in allRentals) {
      final id = SafeParser.parseInt(r['id']);
      if (id > 0) uniqueRentals.putIfAbsent(id, () => r);
    }

    if (!mounted) return;
    setState(() {
      _packagesList = deduplicatedPackages;
      _rentalItems = uniqueRentals.values.toList();
      _selectedBasecampId = SafeParser.parseInt(basecamps.first['id']);
      if (preselectedPackageId != null) {
        _selectedPackageId = preselectedPackageId;
      } else if (deduplicatedPackages.isNotEmpty) {
        _selectedPackageId = SafeParser.parseInt(deduplicatedPackages.first['id']);
      }
    });
  }

  void _groupBasecampsByTrail(List<dynamic> basecamps) {
    _basecampsByTrail = {};
    for (final bc in basecamps) {
      final trail = bc['trail'] as Map<String, dynamic>?;
      int trailId = SafeParser.parseInt(trail?['id']);
      if (trailId <= 0) {
        trailId = SafeParser.parseInt(bc['trail_id']);
      }

      if (trailId > 0) {
        _basecampsByTrail.putIfAbsent(trailId, () => []);
        _basecampsByTrail[trailId]!.add(bc);
      }
    }
  }

  void _prefillFromProfile() {
    final api = Provider.of<ApiService>(context, listen: false);
    if (api.userProfile != null) {
      final p = api.userProfile!;
      setState(() {
        _nameCtrl.text = p['name'] ?? '';
        _phoneCtrl.text = p['phone'] ?? '';
        _nikCtrl.text = p['nik'] ?? '';
        if (p['gender'] != null) {
          _gender =
              (p['gender'] == 'male' ||
                  p['gender'] == 'L' ||
                  p['gender'] == 'Laki-laki')
              ? 'L'
              : 'P';
        }
        _addressCtrl.text = p['address'] ?? '';
        _emergencyNameCtrl.text = p['emergency_contact_name'] ?? '';
        _emergencyPhoneCtrl.text = p['emergency_contact_phone'] ?? '';
        _emergencyRelationCtrl.text = p['emergency_contact_relation'] ?? '';
      });
    }
  }

  void _onTrailSelected(int trailId) {
    setState(() {
      _selectedTrailId = trailId;
      _selectedBasecampId = null;
      _selectedPackageId = null;
      _packagesList = [];
      _quotaForSelectedDate = null;
      _alternativesFetched = false;
      _altBasecamps = [];
      _rentalSelection = {};
    });
    _loadTrailPackages(trailId);
  }

  Future<void> _onBasecampSelected(
    Map<String, dynamic> bc, {
    int? preselectedPackageId,
    bool preserveRentalSelection = false,
  }) async {
    final bcId = SafeParser.parseInt(bc['id']);
    final keepRentalSelection =
        preserveRentalSelection || _selectedBasecampId == bcId;

    setState(() {
      _selectedBasecampId = bcId;
      _selectedPackageId = preselectedPackageId;
      _packagesList = [];
      _quotaForSelectedDate = null;
      _alternativesFetched = false;
      _altBasecamps = [];
      if (!keepRentalSelection) {
        _rentalSelection = {};
      }
    });
    
    final slug = bc['slug']?.toString() ?? '';
    await Future.wait([
      _loadPackages(slug, preselectedPackageId: preselectedPackageId),
      if (_selectedDate != null && slug.isNotEmpty)
        _fetchQuotaForDate(_selectedDate!, overrideSlug: slug),
    ]);
  }

  Future<void> _loadPackages(String slug, {int? preselectedPackageId}) async {
    final api = Provider.of<ApiService>(context, listen: false);
    final detail = await api.fetchBasecampDetail(slug);
    if (mounted && detail != null) {
      final pkgList = detail['packages'] ?? [];
      setState(() {
        _packagesList = pkgList;
        _rentalItems = detail['rental_items'] ?? detail['rentalItems'] ?? [];
        if (preselectedPackageId != null &&
            pkgList.any((p) => SafeParser.parseInt(p['id']) == preselectedPackageId)) {
          _selectedPackageId = preselectedPackageId;
        } else if (_packagesList.length == 1) {
          _selectedPackageId = SafeParser.parseInt(_packagesList[0]['id']);
        }
      });
    }
  }

  Future<void> _selectDate(BuildContext context) async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate ?? DateTime.now().add(const Duration(days: 1)),
      firstDate: DateTime.now().add(const Duration(days: 1)),
      lastDate: DateTime.now().add(const Duration(days: 90)),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.light(
              primary: GedeTrekColors.primary,
              onPrimary: Colors.white,
              onSurface: GedeTrekColors.primary,
            ),
          ),
          child: child!,
        );
      },
    );
    if (picked != null && picked != _selectedDate) {
      setState(() {
        _selectedDate = picked;
        _quotaForSelectedDate = null;
        _alternativesFetched = false;
        _altBasecamps = [];
      });
      _fetchQuotaForDate(picked);
    }
  }

  Future<void> _pickKtpImage(ImageSource source) async {
    final picked = await _picker.pickImage(
      source: source,
      maxWidth: 1024,
      maxHeight: 1024,
    );
    if (picked != null) {
      setState(() {
        _ktpImage = File(picked.path);
        _ktpFileName = picked.name;
      });
    }
  }

  void _showKtpSourceDialog() {
    showModalBottomSheet(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.camera_alt),
              title: const Text('Ambil Foto KTP'),
              onTap: () {
                Navigator.pop(ctx);
                _pickKtpImage(ImageSource.camera);
              },
            ),
            ListTile(
              leading: const Icon(Icons.photo_library),
              title: const Text('Pilih dari Galeri'),
              onTap: () {
                Navigator.pop(ctx);
                _pickKtpImage(ImageSource.gallery);
              },
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _fetchQuotaForDate(DateTime date, {String? overrideSlug}) async {
    String? slug = overrideSlug;
    if (slug == null || slug.isEmpty) {
      final basecamps = _basecampsByTrail[_selectedTrailId] ?? [];
      final bc = _findMapById(basecamps, _selectedBasecampId ?? widget.initialBasecampId);
      slug = bc?['slug']?.toString();
    }
    if (slug == null || slug.isEmpty) {
      final api = Provider.of<ApiService>(context, listen: false);
      final bc = _findMapById(api.basecamps, _selectedBasecampId ?? widget.initialBasecampId);
      slug = bc?['slug']?.toString();
    }
    if (slug == null || slug.isEmpty) return;

    if (mounted) {
      setState(() => _isFetchingQuota = true);
    }

    final api = Provider.of<ApiService>(context, listen: false);
    final diffDays = date.difference(DateTime.now()).inDays + 2;
    final daysToFetch = diffDays > 14 ? (diffDays < 30 ? diffDays : 30) : 14;

    final quotaList = await api.fetchBasecampQuota(slug, days: daysToFetch);
    
    if (!mounted) return;
    
    if (quotaList == null) {
      setState(() => _isFetchingQuota = false);
      return;
    }

    final dateStr = DateFormat('yyyy-MM-dd').format(date);
    final match = quotaList.cast<Map<String, dynamic>?>().firstWhere(
      (q) {
        if (q == null || q['date'] == null) return false;
        final dStr = q['date'].toString();
        return dStr == dateStr || dStr.startsWith(dateStr);
      },
      orElse: () => null,
    );

    final defaultLimit = 15;
    final fallbackQuota = <String, dynamic>{
      'date': dateStr,
      'quota_limit': defaultLimit,
      'quota_used': 0,
      'available': defaultLimit,
      'has_quota': true,
    };

    if (mounted) {
      setState(() {
        _quotaForSelectedDate = match ?? fallbackQuota;
        _isFetchingQuota = false;
      });
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          _checkAndLoadAlternatives();
        }
      });
    }
  }

  void _checkAndLoadAlternatives() {
    final quota = _quotaForSelectedDate;
    if (quota != null) {
      final hasQuota = quota['has_quota'] == true;
      final limit = SafeParser.parseInt(quota['quota_limit'], 15);
      final available = hasQuota ? SafeParser.parseInt(quota['available'], 0) : limit;
      if (available <= 0 || available < _groupSize) {
        _loadAlternativeBasecamps();
      }
    } else {
      if (_groupSize > 15) {
        _loadAlternativeBasecamps();
      }
    }
  }

  String _selectedPackageType() {
    if (_selectedPackageId != null && _packagesList.isNotEmpty) {
      final pkg = _packagesList.firstWhere(
        (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
        orElse: () => null,
      );
      final pkgMap = pkg as Map<String, dynamic>?;
      final type = pkgMap?['type']?.toString() ?? pkgMap?['package_type']?.toString() ?? pkgMap?['category']?.toString();
      if (type != null && type.isNotEmpty) return type.toLowerCase();
    }
    if (_packagesList.isNotEmpty) {
      final firstMap = _packagesList.first as Map<String, dynamic>?;
      final firstType = firstMap?['type']?.toString() ?? firstMap?['package_type']?.toString() ?? firstMap?['category']?.toString();
      if (firstType != null && firstType.isNotEmpty) return firstType.toLowerCase();
    }
    return 'reguler';
  }

  Future<void> _loadAlternativeBasecamps() async {
    if (_loadingAlternatives) return;
    final date = _selectedDate;
    int? trailId = _selectedTrailId ?? widget.initialTrailId;
    if (trailId == null && _selectedBasecampId != null) {
      final api = Provider.of<ApiService>(context, listen: false);
      final bc = _findMapById(api.basecamps, _selectedBasecampId);
      trailId = SafeParser.parseInt(bc?['trail_id'] ?? bc?['trail']?['id']);
    }
    if (date == null || trailId == null || trailId <= 0) return;

    final type = _selectedPackageType();
    final api = Provider.of<ApiService>(context, listen: false);
    setState(() {
      _loadingAlternatives = true;
      _alternativesFetched = true;
    });
    try {
      final dateStr = DateFormat('yyyy-MM-dd').format(date);
      final list = await api.fetchBasecampsByPackageType(
        type,
        trailId: trailId,
        date: dateStr,
      );
      if (!mounted) return;
      final currentId = _selectedBasecampId ?? widget.initialBasecampId;
      final alternatives = <Map<String, dynamic>>[];
      for (final item in list) {
        if (item is! Map<String, dynamic>) continue;
        final bcId = SafeParser.parseInt(item['id']);
        if (bcId == currentId) continue;
        final quota = item['quota'] as Map<String, dynamic>?;
        final available = SafeParser.parseInt(quota?['available'], 15);
        final hasQuota = quota != null ? (quota['has_quota'] == true) : true;
        if (hasQuota && available >= _groupSize) {
          alternatives.add(item);
        }
      }
      setState(() {
        _altBasecamps = alternatives;
        _loadingAlternatives = false;
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          _loadingAlternatives = false;
          _alternativesFetched = false;
        });
      }
    }
  }

  Future<void> _switchToAlternativeBasecamp(Map<String, dynamic> bc) async {
    final packages = bc['packages'];
    if (packages is! List || packages.isEmpty) return;
    final firstPkg = packages.firstWhere(
      (p) => p is Map && SafeParser.parseInt(p['id']) > 0,
      orElse: () => null,
    );
    if (firstPkg is! Map<String, dynamic>) return;

    final slug = bc['slug']?.toString() ?? '';
    final bcId = SafeParser.parseInt(bc['id']);

    // Inject alt basecamp into _basecampsByTrail so _fetchQuotaForDate can find it
    if (_selectedTrailId != null && bcId > 0) {
      final existing = _basecampsByTrail[_selectedTrailId!] ?? [];
      final alreadyExists = existing.any((b) => SafeParser.parseInt(b['id']) == bcId);
      if (!alreadyExists) {
        setState(() {
          _basecampsByTrail[_selectedTrailId!] = [...existing, bc];
        });
      }
    }

    setState(() {
      _selectedBasecampId = bcId;
      _selectedPackageId = SafeParser.parseInt(firstPkg['id']);
      _altBasecamps = [];
      _alternativesFetched = false;
      _quotaForSelectedDate = null;
      _isFetchingQuota = true;
      _rentalSelection = {};
    });
    await _loadPackages(
      slug,
      preselectedPackageId: SafeParser.parseInt(firstPkg['id']),
    );
    if (_selectedDate != null && slug.isNotEmpty) {
      // Pass slug directly to avoid lookup failure before _basecampsByTrail is updated
      _fetchQuotaForDate(_selectedDate!, overrideSlug: slug);
    }

    if (mounted) {
      final name = bc['name']?.toString() ?? 'Basecamp';
      MountainSnackbar.success(
        context,
        'Berhasil beralih ke $name. Kuota tersedia!',
      );
    }
  }

  Future<void> _handleSubmit() async {
    if (_isSubmitting) return;
    final api = Provider.of<ApiService>(context, listen: false);
    if (!api.isMountainOpen) {
      _showError('Pendakian Gunung Gede sedang ditutup sementara. Silakan cek kembali nanti.');
      return;
    }
    if (_selectedTrailId == null) {
      _showError('Pilih jalur pendakian');
      return;
    }
    if (_selectedBasecampId == null) {
      _showError('Pilih pintu masuk / basecamp');
      return;
    }
    if (_selectedPackageId == null) {
      _showError('Pilih paket pendakian');
      return;
    }
    final selectedPkgRaw = _packagesList.firstWhere(
      (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
      orElse: () => null,
    );
    final selectedPkg = selectedPkgRaw as Map<String, dynamic>?;
    final minParticipants = selectedPkg != null ? SafeParser.parseInt(selectedPkg['min_participants'], 1) : 1;
    if (minParticipants > 1 && _groupSize < minParticipants) {
      _showError('Paket ${selectedPkg != null ? (selectedPkg['name'] ?? '').toString() : ''} memerlukan minimal $minParticipants pendaki (saat ini $_groupSize orang). Silakan tambahkan anggota.');
      return;
    }
    if (_selectedDate == null) {
      _showError('Pilih tanggal pendakian');
      return;
    }
    if (_isFetchingQuota) {
      _showError('Sedang memeriksa kuota, mohon tunggu sebentar...');
      return;
    }
    if (_quotaForSelectedDate != null) {
      final hasQuota = _quotaForSelectedDate!['has_quota'] == true;
      if (hasQuota) {
        final available = SafeParser.parseInt(_quotaForSelectedDate!['available'], 0);
        if (available <= 0) {
          _showError('Kuota penuh untuk tanggal yang dipilih. Silakan pilih tanggal lain.');
          return;
        }
        if (available < _groupSize) {
          _showError('Sisa kuota ($available pendaki) kurang untuk rombongan Anda ($_groupSize orang). Silakan pilih tanggal atau basecamp lain.');
          return;
        }
      } else {
        const defaultLimit = 15;
        if (_groupSize > defaultLimit) {
          _showError('Sisa kuota ($defaultLimit pendaki) kurang untuk rombongan Anda ($_groupSize orang). Silakan pilih tanggal atau basecamp lain.');
          return;
        }
      }
    } else {
      _showError('Gagal mendapatkan informasi kuota. Silakan pilih kembali tanggal pendakian.');
      return;
    }
    if (_nameCtrl.text.trim().isEmpty) {
      _showError('Masukkan nama ketua rombongan');
      return;
    }
    final phone = _phoneCtrl.text.trim();
    if (phone.isEmpty) {
      _showError('Masukkan nomor telepon');
      return;
    }
    final phoneRegex = RegExp(r'^(08|\+62|62)[0-9]{8,12}$');
    if (!phoneRegex.hasMatch(phone)) {
      _showError('Nomor telepon tidak valid (Gunakan format 08xx/62xx/+62xx)');
      return;
    }
    final nik = _nikCtrl.text.trim();
    if (nik.isNotEmpty) {
      final nikRegex = RegExp(r'^[0-9]{16}$');
      if (!nikRegex.hasMatch(nik)) {
        _showError('NIK harus berupa 16 digit angka');
        return;
      }
    }
    final emergencyPhone = _emergencyPhoneCtrl.text.trim();
    if (emergencyPhone.isNotEmpty && !phoneRegex.hasMatch(emergencyPhone)) {
      _showError('Nomor telepon kontak darurat tidak valid');
      return;
    }
    if (_selectedBasecampId == null) {
      final bcs = _basecampsByTrail[_selectedTrailId] ?? [];
      if (bcs.isNotEmpty) {
        _selectedBasecampId = SafeParser.parseInt(bcs.first['id']);
      }
    }
    if (_selectedBasecampId == null || _selectedBasecampId! <= 0) {
      _showError('Basecamp untuk jalur ini tidak tersedia');
      return;
    }
    final userProfile = api.userProfile;
    final hasUserKtp = userProfile != null &&
        userProfile['ktp_path'] != null &&
        userProfile['ktp_path'].toString().isNotEmpty;
    if (_ktpImage == null && !hasUserKtp) {
      _showError('Silakan upload foto KTP ketua rombongan');
      return;
    }
    if (!_termsAccepted) {
      _showError('Anda harus menyetujui pernyataan peraturan');
      return;
    }

    // Validasi status buka/tutup trail
    final selectedTrail = _trailsList.firstWhere(
      (t) => SafeParser.parseInt(t['id']) == _selectedTrailId,
      orElse: () => null,
    );
    if (selectedTrail != null) {
      final trailActive = selectedTrail['is_active'] == true ||
          selectedTrail['is_active'] == 1 ||
          selectedTrail['is_active'] == '1';
      if (!trailActive) {
        _showError('Jalur pendakian sedang tutup, tidak bisa melakukan pemesanan');
        return;
      }
    }

    // Validasi status buka/tutup basecamp
    final basecamps = _basecampsByTrail[_selectedTrailId] ?? [];
    final selectedBc = basecamps.firstWhere(
      (bc) => SafeParser.parseInt(bc['id']) == _selectedBasecampId,
      orElse: () => null,
    );
    if (selectedBc != null) {
      final bcActive = selectedBc['is_active'] == true ||
          selectedBc['is_active'] == 1 ||
          selectedBc['is_active'] == '1';
      final bcStatus = selectedBc['status']?.toString();
      if (!bcActive || bcStatus == 'suspended' || bcStatus == 'rejected') {
        _showError('Basecamp sedang tutup, tidak bisa melakukan pemesanan');
        return;
      }
    }

    setState(() => _isSubmitting = true);

    final dateStr =
        '${_selectedDate!.year}-${_selectedDate!.month.toString().padLeft(2, '0')}-${_selectedDate!.day.toString().padLeft(2, '0')}';

    final members = <Map<String, dynamic>>[
      {
        'name': _nameCtrl.text.trim(),
        'phone': _phoneCtrl.text.trim(),
        if (_nikCtrl.text.trim().isNotEmpty) 'nik': _nikCtrl.text.trim(),
        'gender': _gender,
        'address': _addressCtrl.text.trim(),
        'emergency_contact_name': _emergencyNameCtrl.text.trim(),
        'emergency_contact_phone': _emergencyPhoneCtrl.text.trim(),
        'emergency_contact_relation': _emergencyRelationCtrl.text.trim(),
      },
    ];

    // For group_size > 1, add placeholder members
    for (int i = 1; i < _groupSize; i++) {
      members.add({'name': 'Anggota ${i + 1}'});
    }

    // Validate rental selections against available stock before submitting
    final rentalsToSend = <Map<String, dynamic>>[];
    for (final entry in _rentalSelection.entries) {
      final itemId = entry.key;
      final qty = entry.value;
      if (qty <= 0) continue;
      final item = _rentalItems.firstWhere(
        (it) => SafeParser.parseInt(it['id']) == itemId,
        orElse: () => null,
      );
      final available = item == null
          ? 0
          : SafeParser.parseInt(item['stock_available'] ?? item['stock'] ?? 0);
      if (qty > available) {
        setState(() => _isSubmitting = false);
        _showError('Stok untuk "${item?['name'] ?? 'item'}" hanya $available');
        return;
      }
      rentalsToSend.add({'rental_item_id': itemId, 'quantity': qty});
    }

    final result = await api.createBooking(
      basecampId: _selectedBasecampId!,
      isBasecampLocked: widget.isBasecampLocked,
      packageId: _selectedPackageId!,
      checkInDate: dateStr,
      notes: _notes.isNotEmpty ? _notes : null,
      couponCode: _appliedCouponCode,
      useCashback: _useCashback,
      members: members,
      rentals: rentalsToSend,
      ktpFilePath: _ktpImage?.path,
    );

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    if (result['success'] == true) {
      final bookingData = result['data'];
      final uuid =
          (bookingData is Map<String, dynamic> ? bookingData['uuid'] : null) ??
          '';
      final paymentTarget = await _resolvePaymentTarget(
        api: api,
        bookingUuid: uuid,
        bookingData: bookingData is Map<String, dynamic> ? bookingData : null,
      );

      final isFullCashbackPaid = (paymentTarget != null && paymentTarget.amount <= 0) ||
          (bookingData is Map<String, dynamic> && bookingData['status'] == 'lunas');

      if (!mounted) return;
      MountainSnackbar.success(
        context,
        isFullCashbackPaid
            ? 'Booking berhasil & LUNAS dipotong Saldo Cashback!'
            : paymentTarget != null
                ? 'Booking berhasil. Silakan selesaikan pembayaran.'
                : result['message'] ?? 'Booking berhasil!',
      );

      if (!mounted) return;

      String trailName = 'Cibodas';
      String basecampName = '';
      try {
        final tr = api.trails.firstWhere(
          (t) => t is Map && SafeParser.parseInt(t['id']) == _selectedTrailId,
          orElse: () => null,
        );
        if (tr is Map && tr['name'] != null) {
          trailName = tr['name'].toString();
        }
      } catch (_) {}
      try {
        final basecamps = _basecampsByTrail[_selectedTrailId] ?? [];
        final bc = basecamps.firstWhere(
          (b) => b is Map && SafeParser.parseInt(b['id']) == _selectedBasecampId,
          orElse: () => null,
        );
        if (bc is Map && bc['name'] != null) {
          basecampName = bc['name'].toString();
        }
      } catch (_) {}

      const months = [
        '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
      ];
      final dateFormatted = _selectedDate != null && _selectedDate!.month >= 1 && _selectedDate!.month <= 12
          ? '${_selectedDate!.day} ${months[_selectedDate!.month]} ${_selectedDate!.year}'
          : dateStr;

      final now = DateTime.now();
      final createdText =
          '${now.day} ${months[now.month]} ${now.year} • ${now.hour.toString().padLeft(2, '0')}:${now.minute.toString().padLeft(2, '0')} WIB';
      final code = (bookingData is Map<String, dynamic> ? bookingData['booking_code']?.toString() : null) ??
          'GB-${now.year.toString().substring(2)}${now.month.toString().padLeft(2, '0')}${now.day.toString().padLeft(2, '0')}-${uuid.length >= 4 ? uuid.substring(0, 4).toUpperCase() : '1234'}';
      final statusText = isFullCashbackPaid ? 'Lunas' : (paymentTarget != null ? 'Menunggu Pembayaran' : 'Lunas');

      Navigator.pushReplacement(
        context,
        MaterialPageRoute(
          builder: (context) => BookingSuccessScreen(
            bookingUuid: uuid,
            bookingCode: code,
            trailName: trailName,
            basecampName: basecampName,
            checkInDate: dateFormatted,
            groupSize: _groupSize,
            paymentStatus: statusText,
            createdAtText: createdText,
            paymentUuid: isFullCashbackPaid ? null : paymentTarget?.uuid,
            amount: isFullCashbackPaid ? 0 : paymentTarget?.amount,
            initialUseCashback: _useCashback,
            isPaymentSuccess: isFullCashbackPaid,
          ),
        ),
      );
    } else {
      MountainSnackbar.error(context, result['message'] ?? 'Gagal membuat booking');
    }
  }

  Future<_PaymentTarget?> _resolvePaymentTarget({
    required ApiService api,
    required String bookingUuid,
    Map<String, dynamic>? bookingData,
  }) async {
    var data = bookingData;
    if (bookingUuid.isEmpty) return null;

    data ??= await api.fetchBookingDetail(bookingUuid);

    final directPayment = data?['payment'];
    if (directPayment is Map<String, dynamic>) {
      final uuid = SafeParser.parseString(directPayment['uuid'], '');
      if (uuid.isNotEmpty) {
        return _PaymentTarget(
          uuid: uuid,
          amount: SafeParser.parseDouble(
            directPayment['amount'] ?? data?['total_amount'],
          ),
        );
      }
    }

    final payments = data?['payments'];
    if (payments is List && payments.isNotEmpty) {
      final first = payments.first;
      if (first is Map) {
        final uuid = SafeParser.parseString(first['uuid'], '');
        if (uuid.isNotEmpty) {
          return _PaymentTarget(
            uuid: uuid,
            amount: SafeParser.parseDouble(first['amount'] ?? data?['total_amount']),
          );
        }
      }
    }

     return null;
   }

  void _showError(String msg) {
    MountainSnackbar.error(context, msg);
  }

  Future<void> _applyCoupon() async {
    final code = _couponCtrl.text.trim();
    if (code.isEmpty) return;

    // Calculate estimated subtotal (package + rental), matching web checkout
    final selectedPkg = _packagesList.firstWhere(
      (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
      orElse: () => null,
    );
    final packagePrice = selectedPkg != null
        ? double.tryParse(
                (selectedPkg['discount_price'] ?? selectedPkg['price']).toString()) ??
            0
        : 0.0;
    final packageSubtotal = packagePrice * _groupSize;
    double rentalSubtotal = 0.0;
    for (final entry in _rentalSelection.entries) {
      if (entry.value > 0) {
        final item = _rentalItems.firstWhere(
          (r) => SafeParser.parseInt(r['id']) == entry.key,
          orElse: () => null,
        );
        if (item != null) {
          final price =
              double.tryParse((item['price'] ?? item['price_per_day'] ?? 0).toString()) ?? 0;
          final duration = selectedPkg != null
              ? (int.tryParse((selectedPkg['duration_days'] ?? 1).toString()) ?? 1)
              : 1;
          rentalSubtotal += price * entry.value * duration;
        }
      }
    }
    final subtotal = packageSubtotal + rentalSubtotal;

    setState(() {
      _isApplyingCoupon = true;
      _couponError = null;
    });

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.applyCoupon(code, subtotal, _selectedPackageId!);

    if (!mounted) return;

    if (result['success'] == true) {
      final data = result['data'] as Map<String, dynamic>?;
      final discount = double.tryParse((data?['discount'] ?? 0).toString()) ?? 0;
      setState(() {
        _couponDiscount = discount;
        _appliedCouponCode = code;
        _isApplyingCoupon = false;
        _couponError = null;
      });
      MountainSnackbar.success(context, result['message'] ?? 'Kupon berhasil diterapkan');
    } else {
      setState(() {
        _couponDiscount = 0;
        _appliedCouponCode = null;
        _isApplyingCoupon = false;
        _couponError = result['message'] ?? 'Kupon tidak valid';
      });
    }
  }

  void _removeCoupon() {
    setState(() {
      _couponDiscount = 0;
      _appliedCouponCode = null;
      _couponError = null;
      _couponCtrl.clear();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Form Pendaftaran',
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(
            color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            height: 1.0,
          ),
        ),
      ),
      body: _isLoadingData
          ? const Center(
              child: CircularProgressIndicator(color: GedeTrekColors.primary),
            )
          : Column(
              children: [
                _buildStepIndicator(),
                Expanded(
                  child: PageView(
                    controller: _stepController,
                    physics: const NeverScrollableScrollPhysics(),
                    onPageChanged: (i) => setState(() => _currentStep = i),
                    children: [
                      _buildStep0PilihJalur(),
                      _buildStep1DataTanggal(),
                      _buildStep2ReviewBayar(),
                    ],
                  ),
                ),
                _buildStepNavButtons(),
              ],
            ),
    );
  }

  Widget _buildStepIndicator() {
    const steps = ['Basecamp & Pendaki', 'Sewa Alat', 'Review & Bayar'];
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 24),
      color: Colors.white,
      child: Stack(
        alignment: Alignment.topCenter,
        children: [
          // Background Connecting Line (Inactive)
          Positioned(
            left: 40,
            right: 40,
            top: 15, // Center of 30px circles
            child: Container(
              height: 2.5,
              decoration: BoxDecoration(
                color: const Color(0xFFE2E8F0),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          // Active Connecting Line (Progress)
          Positioned(
            left: 40,
            right: 40,
            top: 15,
            child: LayoutBuilder(
              builder: (context, constraints) {
                final width = constraints.maxWidth;
                double activeWidth = 0;
                if (_currentStep == 1) {
                  activeWidth = width / 2;
                } else if (_currentStep >= 2) {
                  activeWidth = width;
                }
                return Align(
                  alignment: Alignment.centerLeft,
                  child: AnimatedContainer(
                    duration: const Duration(milliseconds: 300),
                    width: activeWidth,
                    height: 2.5,
                    decoration: BoxDecoration(
                      color: GedeTrekColors.primary,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                );
              },
            ),
          ),
          // Stepper Circles and Labels
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: List.generate(steps.length, (stepIdx) {
              final isActive = stepIdx <= _currentStep;
              final isCurrent = stepIdx == _currentStep;
              final isCompleted = stepIdx < _currentStep;

              return SizedBox(
                width: 90, // Responsive fixed width for exact alignment
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    AnimatedContainer(
                      duration: const Duration(milliseconds: 250),
                      width: 30,
                      height: 30,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: isCompleted || isCurrent
                            ? GedeTrekColors.primary
                            : Colors.white,
                        border: Border.all(
                          color: isActive ? GedeTrekColors.primary : const Color(0xFFCBD5E1),
                          width: isCurrent ? 2.5 : 1.5,
                        ),
                      ),
                      child: Center(
                        child: isCompleted
                            ? const Icon(Icons.check_rounded, size: 16, color: Colors.white)
                            : Text(
                                '${stepIdx + 1}',
                                textAlign: TextAlign.center,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w900,
                                  color: isCurrent ? Colors.white : const Color(0xFF94A3B8),
                                  height: 1.0,
                                ),
                              ),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      steps[stepIdx],
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 10,
                        fontWeight: isCurrent ? FontWeight.w900 : FontWeight.w600,
                        color: isCurrent
                            ? GedeTrekColors.primary
                            : (isActive ? const Color(0xFF334155) : const Color(0xFF94A3B8)),
                      ),
                    ),
                  ],
                ),
              );
            }),
          ),
        ],
      ),
    );
  }

  Widget _buildStepNavButtons() {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 8,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Row(
          children: [
            if (_currentStep > 0)
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _goToStep(_currentStep - 1),
                  icon: const Icon(Icons.arrow_back_ios, size: 14),
                  label: const Text('Kembali', style: TextStyle(fontSize: 14)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: GedeTrekColors.primary,
                    side: BorderSide(color: GedeTrekColors.primary.withValues(alpha: 0.3)),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: const StadiumBorder(),
                  ),
                ),
              ),
            if (_currentStep > 0) const SizedBox(width: 12),
            Expanded(
              flex: _currentStep > 0 ? 1 : 2,
              child: FilledButton(
                onPressed: _currentStep < 2 ? _onNextStep : (_isSubmitting ? null : _handleSubmit),
                style: FilledButton.styleFrom(
                  backgroundColor: GedeTrekColors.primary,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: const StadiumBorder(),
                ),
                child: _isSubmitting && _currentStep == 2
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Text(
                  _currentStep < 2 ? 'Lanjut' : 'Ajukan Booking',
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _goToStep(int step) {
    if (step < 0 || step > 2) return;
    setState(() {
      _currentStep = step;
      _stepController.animateToPage(
        step,
        duration: const Duration(milliseconds: 300),
        curve: Curves.easeInOut,
      );
    });
  }

  void _onNextStep() {
    switch (_currentStep) {
      case 0:
        if (_selectedTrailId == null) {
          _showError('Pilih jalur pendakian');
          return;
        }
        if (_selectedBasecampId == null) {
          _showError('Pilih pintu masuk / basecamp');
          return;
        }
        if (_selectedPackageId == null) {
          _showError('Pilih paket pendakian');
          return;
        }
        if (_selectedDate == null) {
          _showError('Pilih tanggal pendakian');
          return;
        }
        if (_isFetchingQuota) {
          _showError('Sedang memeriksa kuota, mohon tunggu sebentar...');
          return;
        }
        if (_quotaForSelectedDate != null) {
          final hasQuota = _quotaForSelectedDate!['has_quota'] == true;
          if (hasQuota) {
            final available = SafeParser.parseInt(_quotaForSelectedDate!['available'], 0);
            if (available <= 0) {
              _showError('Kuota penuh untuk tanggal yang dipilih. Silakan pilih tanggal lain.');
              return;
            }
            if (available < _groupSize) {
              _showError('Sisa kuota ($available pendaki) kurang untuk rombongan Anda ($_groupSize orang). Silakan pilih tanggal atau basecamp lain.');
              return;
            }
          } else {
            const defaultLimit = 15;
            if (_groupSize > defaultLimit) {
              _showError('Sisa kuota ($defaultLimit pendaki) kurang untuk rombongan Anda ($_groupSize orang). Silakan pilih tanggal atau basecamp lain.');
              return;
            }
          }
        } else {
          _showError('Gagal mendapatkan informasi kuota. Silakan pilih kembali tanggal pendakian.');
          return;
        }
        final selectedPkgRaw = _packagesList.firstWhere(
          (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
          orElse: () => null,
        );
        final selectedPkg = selectedPkgRaw as Map<String, dynamic>?;
        final minParticipants = selectedPkg != null ? SafeParser.parseInt(selectedPkg['min_participants'], 1) : 1;
        if (minParticipants > 1 && _groupSize < minParticipants) {
          _showError('Paket ${selectedPkg != null ? (selectedPkg['name'] ?? '').toString() : ''} memerlukan minimal $minParticipants pendaki (saat ini $_groupSize orang). Silakan tambahkan anggota.');
          return;
        }
        if (_nameCtrl.text.trim().isEmpty) {
          _showError('Nama ketua rombongan harus diisi');
          return;
        }
        final phone = _phoneCtrl.text.trim();
        if (phone.isEmpty) {
          _showError('Nomor telepon harus diisi');
          return;
        }
        final phoneRegex = RegExp(r'^(08|\+62|62)[0-9]{8,12}$');
        if (!phoneRegex.hasMatch(phone)) {
          _showError('Nomor telepon tidak valid (Gunakan format 08xx/62xx/+62xx)');
          return;
        }
        if (_nikCtrl.text.trim().isNotEmpty && _nikCtrl.text.trim().length < 16) {
          _showError('NIK harus 16 digit');
          return;
        }
        if (_addressCtrl.text.trim().isEmpty) {
          _showError('Alamat harus diisi');
          return;
        }
        if (_emergencyNameCtrl.text.trim().isEmpty) {
          _showError('Nama kontak darurat harus diisi');
          return;
        }
        if (_emergencyPhoneCtrl.text.trim().isEmpty) {
          _showError('Nomor kontak darurat harus diisi');
          return;
        }
        final emergencyPhone = _emergencyPhoneCtrl.text.trim();
        if (emergencyPhone.isNotEmpty && !phoneRegex.hasMatch(emergencyPhone)) {
          _showError('Nomor telepon kontak darurat tidak valid (Gunakan format 08xx/62xx/+62xx)');
          return;
        }
        break;
      case 1:
        // Sewa Alat & Catatan opsional
        break;
      case 2:
        break;
    }
    _goToStep(_currentStep + 1);
  }

  Widget _buildStep0PilihJalur() {
    final isPreselected = widget.initialBasecampId != null;
    return SingleChildScrollView(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom + 16),
      child: Column(
        children: [
          if (!isPreselected) _buildHero(),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (isPreselected) ...[
                    _buildSectionLabel('Ringkasan Pemesanan'),
                    const SizedBox(height: 10),
                    _buildPreselectedSummaryCard(),
                    const SizedBox(height: 16),
                  ] else ...[
                    _buildSectionLabel('Pilih Jalur Pendakian'),
                    const SizedBox(height: 10),
                    _buildTrailSelection(),
                    const SizedBox(height: 24),
                    _buildBasecampSelection(),
                    const SizedBox(height: 24),
                  ],
                  if (_packagesList.isNotEmpty) ...[
                    if (!isPreselected) ...[
                      _buildSectionLabel('Pilih Paket Pendakian'),
                      const SizedBox(height: 10),
                      ..._packagesList.map(
                        (pkg) => Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: _buildPackageOption(pkg),
                        ),
                      ),
                      const SizedBox(height: 16),
                    ],
                  ],
                  _buildSectionLabel('Tanggal & Jumlah Pendaki'),
                  const SizedBox(height: 10),
                  _buildDateAndGroupRow(),
                  if (_selectedDate != null) ...[
                    const SizedBox(height: 8),
                    if (_isFetchingQuota)
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF0FDF4),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: const Color(0xFFBBF7D0)),
                        ),
                        child: Row(
                          children: [
                            const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(strokeWidth: 2, color: GedeTrekColors.primary),
                            ),
                            const SizedBox(width: 10),
                            Text(
                              'Memeriksa kuota & rekomendasi basecamp...',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 12,
                                color: GedeTrekColors.primary,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ],
                        ),
                      )
                    else if (_quotaForSelectedDate != null)
                      _buildQuotaInfo(_quotaForSelectedDate!)
                    else
                      Container(
                        margin: const EdgeInsets.only(top: 8),
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEF2F2),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: const Color(0xFFFCA5A5)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.warning_amber_rounded, size: 18, color: Color(0xFFDC2626)),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'Informasi kuota belum dimuat. Klik Coba Lagi untuk memeriksa.',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 12,
                                  color: const Color(0xFF991B1B),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                            GestureDetector(
                              onTap: () {
                                if (_selectedDate != null) {
                                  _fetchQuotaForDate(_selectedDate!);
                                }
                              },
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFDC2626),
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  'Coba Lagi',
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 11,
                                    color: Colors.white,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    _buildAlternativeBasecamps(),
                  ],
                  const SizedBox(height: 24),
                  _buildSectionLabel('Data Ketua Rombongan'),
                  const SizedBox(height: 10),
                  _buildLeaderForm(),
                  const SizedBox(height: 20),
                  _buildSectionLabel('Upload KTP', isRequired: true),
                  const SizedBox(height: 8),
                  _buildKtpUpload(),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStep1DataTanggal() {
    return SingleChildScrollView(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom + 16),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildSectionLabel('Sewa Alat Pendakian (Opsional)'),
            const SizedBox(height: 10),
            if (_rentalItems.isNotEmpty)
              _buildRentalSelection()
            else
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3)),
                ),
                child: Column(
                  children: [
                    Icon(Icons.inventory_2_outlined, size: 36, color: GedeTrekColors.textSecondary),
                    const SizedBox(height: 8),
                    Text(
                      'Basecamp ini belum menyediakan paket sewa alat.',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 12,
                        color: GedeTrekColors.textSecondary,
                        fontWeight: FontWeight.w600,
                      ),
                      textAlign: TextAlign.center,
                    ),
                  ],
                ),
              ),
            const SizedBox(height: 24),
            _buildSectionLabel('Catatan (Opsional)'),
            const SizedBox(height: 8),
            _buildNotesField(),
          ],
        ),
      ),
    );
  }



  Widget _buildStep2ReviewBayar() {
    return SingleChildScrollView(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom + 16),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _buildReviewSummary(),
              const SizedBox(height: 20),
              _buildCouponSection(),
              const SizedBox(height: 16),
              _buildCashbackSection(),
              const SizedBox(height: 16),
              _buildTermsCheck(),
              const SizedBox(height: 12),
              _buildPriceSummary(),
              const SizedBox(height: 20),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildCashbackSection() {
    final api = Provider.of<ApiService>(context, listen: false);
    if (!api.cashbackActive || api.cashbackBalance <= 0) {
      return const SizedBox.shrink();
    }
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.2)),
      ),
      child: Theme(
        data: Theme.of(context).copyWith(
          checkboxTheme: CheckboxThemeData(
            fillColor: WidgetStateProperty.resolveWith((states) {
              if (states.contains(WidgetState.selected)) return GedeTrekColors.primary;
              return Colors.white;
            }),
            checkColor: WidgetStateProperty.resolveWith((states) {
              if (states.contains(WidgetState.selected)) return Colors.white;
              return GedeTrekColors.outline;
            }),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(4)),
          ),
        ),
        child: CheckboxListTile(
          contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          title: Text(
            'Gunakan Cashback',
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: GedeTrekColors.primary,
            ),
          ),
          subtitle: Text(
            'Saldo tersedia: Rp ${NumberFormat('#,###', 'id_ID').format(api.cashbackBalance)}',
            style: TextStyle(
              fontSize: 11,
              color: GedeTrekColors.textSecondary,
            ),
          ),
          value: _useCashback,
          onChanged: (val) {
            setState(() {
              _useCashback = val ?? false;
              if (_useCashback) {
                final rawTotal = _calculateRawTotal();
                _cashbackUsed = api.cashbackBalance.toDouble();
                if (_cashbackUsed > rawTotal) {
                  _cashbackUsed = rawTotal;
                }
              } else {
                _cashbackUsed = 0;
              }
            });
          },
          controlAffinity: ListTileControlAffinity.trailing,
        ),
      ),
    );
  }

  double _calculateRawTotal() {
    final selectedPkg = _packagesList.firstWhere(
      (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
      orElse: () => null,
    );
    double packagePrice = 0;
    if (selectedPkg != null) {
      packagePrice = double.tryParse(
        (selectedPkg['discount_price'] ?? selectedPkg['price']).toString(),
      ) ?? 0;
    }
    double rentalTotal = 0;
    for (final entry in _rentalSelection.entries) {
      if (entry.value > 0) {
        final item = _rentalItems.firstWhere(
          (r) => SafeParser.parseInt(r['id']) == entry.key,
          orElse: () => null,
        );
        if (item != null) {
          rentalTotal += (double.tryParse((item['price_per_day'] ?? item['price'] ?? '0').toString()) ?? 0) * entry.value;
        }
      }
    }
    final subtotal = (packagePrice * _groupSize) + rentalTotal;
    final discountedSubtotal = (subtotal - _couponDiscount).clamp(0, double.infinity).toDouble();
    final api = Provider.of<ApiService>(context, listen: false);
    final taxAmount = discountedSubtotal * api.taxPercent / 100;
    final ppnAmount = api.ppnActive ? discountedSubtotal * api.ppnPercent / 100 : 0.0;
    return (discountedSubtotal + taxAmount + ppnAmount).clamp(0, double.infinity).toDouble();
  }

  Widget _buildReviewSummary() {
    final trail = _trailsList.firstWhere(
      (t) => SafeParser.parseInt(t['id']) == _selectedTrailId,
      orElse: () => <String, dynamic>{},
    );
    final basecamp = _selectedBasecampId != null
        ? _basecampsByTrail[_selectedTrailId]?.firstWhere(
            (bc) => SafeParser.parseInt(bc['id']) == _selectedBasecampId,
            orElse: () => <String, dynamic>{},
          )
        : <String, dynamic>{};
    final selectedPkg = _packagesList.firstWhere(
      (p) => SafeParser.parseInt(p['id']) == _selectedPackageId,
      orElse: () => null,
    );

    final rentedItemsList = <String>[];
    for (final entry in _rentalSelection.entries) {
      if (entry.value > 0) {
        final item = _rentalItems.firstWhere(
          (r) => SafeParser.parseInt(r['id']) == entry.key,
          orElse: () => null,
        );
        if (item != null && item['name'] != null) {
          rentedItemsList.add('${item['name']} (${entry.value}x)');
        }
      }
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.15)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.receipt_long, size: 18, color: GedeTrekColors.primary),
              const SizedBox(width: 8),
              Text(
                'Ringkasan Pemesanan',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const Divider(height: 20),
          _reviewRow('Jalur', trail['name']?.toString() ?? '-'),
          _reviewRow('Basecamp', basecamp['name']?.toString() ?? '-'),
          if (selectedPkg != null) _reviewRow('Paket', selectedPkg['name']?.toString() ?? '-'),
          _reviewRow('Tanggal', _selectedDate != null ? DateFormat('EEEE, dd MMM yyyy', 'id').format(_selectedDate!) : '-'),
          _reviewRow('Pendaki', '$_groupSize orang'),
          if (rentedItemsList.isNotEmpty) ...[
            _reviewRow('Sewa Alat', rentedItemsList.join('\n')),
          ],
          const Divider(height: 16),
          _reviewRow('Ketua', _nameCtrl.text),
          _reviewRow('No. Telepon', _phoneCtrl.text),
        ],
      ),
    );
  }

  Widget _reviewRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 100,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12,
                color: GedeTrekColors.textSecondary,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: GedeTrekColors.textPrimary,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBasecampSelection() {
    if (widget.initialBasecampId != null) {
      return _buildPreselectedSummaryCard();
    }

    if (_selectedTrailId == null) {
      return const SizedBox.shrink();
    }

    final basecamps = _basecampsByTrail[_selectedTrailId] ?? [];
    if (basecamps.isEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Text(
          'Tidak ada basecamp mitra aktif di jalur ini',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            color: GedeTrekColors.textSecondary,
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildSectionLabel('Pilih Basecamp / Pintu Masuk Kedatangan', isRequired: true),
        const SizedBox(height: 10),
        Column(
          children: basecamps.map((bc) {
            final id = SafeParser.parseInt(bc['id']);
            final name = SafeParser.parseString(bc['name'], 'Basecamp');
            final address = SafeParser.parseString(bc['address'], '');
            final isSelected = _selectedBasecampId == id;

            return Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: GestureDetector(
                onTap: () {
                  _onBasecampSelected(bc);
                },
                child: Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: isSelected
                          ? GedeTrekColors.primary
                          : GedeTrekColors.outlineVariant,
                      width: isSelected ? 2 : 1,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.04),
                        blurRadius: 8,
                      ),
                    ],
                  ),
                  child: Row(
                    children: [
                      Icon(
                        isSelected ? Icons.radio_button_checked : Icons.radio_button_unchecked,
                        size: 22,
                        color: isSelected
                            ? GedeTrekColors.primary
                            : GedeTrekColors.outline,
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              name,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 14,
                                fontWeight: FontWeight.bold,
                                color: GedeTrekColors.onSurface,
                              ),
                            ),
                            if (address.isNotEmpty) ...[
                              const SizedBox(height: 2),
                              Text(
                                address,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  color: GedeTrekColors.textSecondary,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                      if (isSelected)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: GedeTrekColors.primaryContainer,
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            'TERPILIH',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10,
                              fontWeight: FontWeight.w900,
                              color: GedeTrekColors.primary,
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            );
          }).toList(),
        ),
      ],
    );
  }

  Widget _buildPreselectedSummaryCard() {
    final trail = _findMapById(_trailsList, _selectedTrailId);
    final api = Provider.of<ApiService>(context, listen: false);
    final basecamps = (_basecampsByTrail[_selectedTrailId] ?? []).isNotEmpty
        ? _basecampsByTrail[_selectedTrailId]!
        : api.basecamps;
    final basecamp = _findMapById(basecamps, _selectedBasecampId ?? widget.initialBasecampId);
    final package = _findMapById(_packagesList, _selectedPackageId ?? widget.initialPackageId);

    final trailName = trail != null ? SafeParser.parseString(trail['name']) : 'Jalur Pendakian';
    final basecampName = basecamp != null ? SafeParser.parseString(basecamp['name']) : 'Basecamp Terpilih';
    final packageName = package != null ? SafeParser.parseString(package['name']) : 'Paket Pendakian';

    final priceVal = package != null ? (package['discount_price'] ?? package['price'] ?? 0) : 0;
    final parsedPrice = SafeParser.parseDouble(priceVal, 0);
    final priceStr = parsedPrice > 0 ? '${CurrencyFormatter.format(parsedPrice)} / orang' : '-';

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: GedeTrekColors.primary.withValues(alpha: 0.3),
          width: 1.5,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  const Icon(Icons.verified, color: GedeTrekColors.primary, size: 20),
                  const SizedBox(width: 8),
                  Text(
                    'BASECAMP KEDATANGAN',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.primary,
                      letterSpacing: 0.5,
                    ),
                  ),
                ],
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primary,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  'TERKUNCI 🔒',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 9.5,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                  ),
                ),
              ),
            ],
          ),
          const Padding(
            padding: EdgeInsets.only(top: 8, bottom: 10),
            child: Divider(height: 1, thickness: 1, color: Color(0xFFE2E8F0)),
          ),
          _summaryRow(Icons.route, 'Jalur', trailName),
          const SizedBox(height: 8),
          _summaryRow(Icons.holiday_village, 'Basecamp', basecampName),
          const SizedBox(height: 8),
          _summaryRow(Icons.inventory_2, 'Paket', packageName),
          const SizedBox(height: 8),
          _summaryRow(Icons.payments, 'Harga Paket', priceStr),
        ],
      ),
    );
  }

  Widget _summaryRow(IconData icon, String label, String value) {
    return Row(
      children: [
        Icon(icon, size: 16, color: GedeTrekColors.primary),
        const SizedBox(width: 10),
        Text(
          '$label: ',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: GedeTrekColors.textSecondary,
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              fontWeight: FontWeight.w800,
              color: GedeTrekColors.textPrimary,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildHero() {
    return Stack(
      children: [
        Image.asset(
          'assets/backgrounds/gede_bg.png',
          fit: BoxFit.cover,
          width: double.infinity,
          height: 160,
        ),
        Positioned.fill(
          child: DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.bottomCenter,
                end: Alignment.topCenter,
                colors: [
                  Colors.black.withValues(alpha: 0.75),
                  Colors.transparent,
                ],
                stops: const [0.0, 0.7],
              ),
            ),
          ),
        ),
        Positioned(
          left: 16,
          bottom: 16,
          right: 16,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                'Registrasi Pendakian',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 20,
                  fontWeight: FontWeight.w900,
                  color: Colors.white,
                  shadows: [
                    Shadow(
                      color: Colors.black.withValues(alpha: 0.5),
                      blurRadius: 4,
                      offset: const Offset(0, 1),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 2),
              Text(
                'Isi data rombongan sesuai identitas (KTP)',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 12,
                  color: Colors.white.withValues(alpha: 0.8),
                  fontWeight: FontWeight.w600,
                  shadows: [
                    Shadow(
                      color: Colors.black.withValues(alpha: 0.5),
                      blurRadius: 4,
                      offset: const Offset(0, 1),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildSectionLabel(String text, {bool isRequired = false}) {
    if (!isRequired) {
      return Text(
        text.toUpperCase(),
        style: GoogleFonts.hankenGrotesk(
          fontSize: 11,
          fontWeight: FontWeight.bold,
          color: GedeTrekColors.primary,
          letterSpacing: 0.5,
        ),
      );
    }
    return Row(
      children: [
        Text(
          text.toUpperCase(),
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.bold,
            color: GedeTrekColors.primary,
            letterSpacing: 0.5,
          ),
        ),
        const SizedBox(width: 4),
        Text(
          '(WAJIB DIISI)',
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.bold,
            color: Colors.red,
            letterSpacing: 0.5,
          ),
        ),
      ],
    );
  }

  Widget _buildTrailSelection() {
    if (_selectedTrailId != null) {
      final trail = _findMapById(_trailsList, _selectedTrailId);
      final trailName = trail != null ? SafeParser.parseString(trail['name'], 'Jalur Pendakian') : 'Jalur Pendakian';
      final bcCount = _basecampsByTrail[_selectedTrailId]?.length ?? 0;

      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: GedeTrekColors.primaryContainer,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: GedeTrekColors.secondary.withValues(alpha: 0.3)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.route_rounded, color: GedeTrekColors.primary, size: 22),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    trailName,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 16,
                      fontWeight: FontWeight.w900,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                ),
                if (widget.initialTrailId == null)
                  TextButton(
                    onPressed: () => setState(() => _selectedTrailId = null),
                    child: Text(
                      'Ubah Jalur',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: GedeTrekColors.secondary,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              '📍 Rute pendakian via $trailName ($bcCount basecamp mitra). Basecamp terpilih dikonfirmasi 1x pada form ini dan terkunci permanen setelah pembayaran lunas.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 11.5,
                color: GedeTrekColors.textSecondary,
                height: 1.4,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      );
    }

    if (_trailsList.isEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Text(
          'Tidak ada jalur tersedia',
          style: GoogleFonts.hankenGrotesk(
            color: GedeTrekColors.onSurfaceVariant,
          ),
        ),
      );
    }
    return Column(
      children: _trailsList.map((trail) {
        final id = SafeParser.parseInt(trail['id']);
        final name = SafeParser.parseString(trail['name'], 'Jalur');
        final difficulty = trail['difficulty']?.toString();
        final distanceVal = SafeParser.parseDouble(trail['distance_km']);
        final elevationVal = SafeParser.parseInt(trail['elevation_m']);
        final bcCount = (_basecampsByTrail[id]?.length ?? 0);
        final isSelected = _selectedTrailId == id;

        final diffColor = difficulty == 'easy'
            ? GedeTrekColors.success
            :             (difficulty == 'medium'
                  ? Colors.blue
                  : GedeTrekColors.error);
        final diffLabel = difficulty == 'easy'
            ? 'Mudah'
            : (difficulty == 'medium' ? 'Sedang' : 'Sulit');

        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: GestureDetector(
            onTap: () => _onTrailSelected(id),
            child: AnimatedContainer(
              duration: const Duration(milliseconds: 200),
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: isSelected
                      ? GedeTrekColors.primary
                      : GedeTrekColors.outlineVariant.withValues(alpha: 0.5),
                  width: isSelected ? 2 : 1,
                ),
                boxShadow: isSelected
                    ? [
                        BoxShadow(
                          color: GedeTrekColors.primary.withValues(alpha: 0.1),
                          blurRadius: 8,
                          offset: const Offset(0, 2),
                        ),
                      ]
                    : null,
              ),
              child: Row(
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(
                      color: isSelected
                          ? GedeTrekColors.primaryFixed
                          : GedeTrekColors.surfaceContainerLow,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      Icons.terrain,
                      color: isSelected
                          ? GedeTrekColors.primary
                          : GedeTrekColors.outline,
                      size: 24,
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: GedeTrekColors.onSurface,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 4),
                        Wrap(
                          crossAxisAlignment: WrapCrossAlignment.center,
                          spacing: 4,
                          runSpacing: 2,
                          children: [
                            if (difficulty != null)
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 6,
                                  vertical: 2,
                                ),
                                decoration: BoxDecoration(
                                  color: diffColor.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  diffLabel,
                                  style: GoogleFonts.hankenGrotesk(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    color: diffColor,
                                  ),
                                ),
                              ),
                            if (distanceVal > 0)
                              Text(
                                '${distanceVal.toStringAsFixed(1)} km',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  color: GedeTrekColors.onSurfaceVariant,
                                ),
                              ),
                            if (distanceVal > 0 && elevationVal > 0)
                              Text(
                                'Â·',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  color: GedeTrekColors.outline,
                                ),
                              ),
                            if (elevationVal > 0)
                              Text(
                                '$elevationVal mdpl',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 11,
                                  color: GedeTrekColors.onSurfaceVariant,
                                ),
                              ),
                            Text(
                              'Â·',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                color: GedeTrekColors.outline,
                              ),
                            ),
                            Text(
                              '$bcCount basecamp',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                color: GedeTrekColors.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  if (isSelected)
                    const Icon(
                      Icons.check_circle,
                      color: GedeTrekColors.primary,
                      size: 22,
                    )
                  else
                    const Icon(
                      Icons.chevron_right,
                      color: GedeTrekColors.outline,
                      size: 22,
                    ),
                ],
              ),
            ),
          ),
        );
      }).toList(),
    );
  }

  Widget _buildPackageOption(Map<String, dynamic> pkg) {
    final id = SafeParser.parseInt(pkg['id']);
    final pkgModel = PackageModel.fromJson(pkg);
    final title = pkgModel.typeLabel;
    final price = pkg['discount_price'] ?? pkg['price'] ?? 0;
    final isSelected = _selectedPackageId == id;
    return GestureDetector(
      onTap: () {
        setState(() {
          _selectedPackageId = id;
          _alternativesFetched = false;
          _altBasecamps = [];
        });
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) {
            _checkAndLoadAlternatives();
          }
        });
      },
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: isSelected
                ? GedeTrekColors.primary
                : GedeTrekColors.outlineVariant,
            width: isSelected ? 1.8 : 1.0,
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.04),
              blurRadius: 8,
            ),
          ],
        ),
        child: Row(
          children: [
            Icon(
              isSelected ? Icons.check_circle : Icons.radio_button_unchecked,
              size: 22,
              color: isSelected
                  ? GedeTrekColors.primary
                  : GedeTrekColors.outline,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: GedeTrekColors.onSurface,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '${CurrencyFormatter.format(price)} /orang',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: GedeTrekColors.primary,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDateAndGroupRow() {
    return Row(
      children: [
        Expanded(
          flex: 3,
          child: GestureDetector(
            onTap: () => _selectDate(context),
            child: Container(
              height: 50,
              padding: const EdgeInsets.symmetric(horizontal: 14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: GedeTrekColors.outlineVariant),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.04),
                    blurRadius: 8,
                  ),
                ],
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    _selectedDate == null
                        ? 'Pilih tanggal'
                        : '${_selectedDate!.day}-${_selectedDate!.month}-${_selectedDate!.year}',
                    style: GoogleFonts.hankenGrotesk(
                      color: _selectedDate == null
                          ? GedeTrekColors.onSurfaceVariant.withValues(
                              alpha: 0.6,
                            )
                          : GedeTrekColors.onSurface,
                      fontSize: 13,
                      fontWeight: _selectedDate == null
                          ? FontWeight.normal
                          : FontWeight.bold,
                    ),
                  ),
                  const Icon(
                    Icons.calendar_today_outlined,
                    color: GedeTrekColors.outline,
                    size: 16,
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          flex: 2,
          child: Container(
            height: 50,
            padding: const EdgeInsets.symmetric(horizontal: 12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GedeTrekColors.outlineVariant),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.04),
                  blurRadius: 8,
                ),
              ],
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  '$_groupSize org',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: GedeTrekColors.onSurface,
                  ),
                ),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    GestureDetector(
                      onTap: () {
                        if (_groupSize > 1) {
                          setState(() {
                            _groupSize--;
                            _alternativesFetched = false;
                            _altBasecamps = [];
                          });
                          WidgetsBinding.instance.addPostFrameCallback((_) {
                            if (mounted) {
                              _checkAndLoadAlternatives();
                            }
                          });
                        }
                      },
                      child: Container(
                        width: 28,
                        height: 28,
                        decoration: BoxDecoration(
                          color: GedeTrekColors.surfaceContainerLow,
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.remove,
                          size: 16,
                          color: GedeTrekColors.onSurface,
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    GestureDetector(
                      onTap: () {
                        if (_groupSize < 20) {
                          setState(() {
                            _groupSize++;
                            _alternativesFetched = false;
                            _altBasecamps = [];
                          });
                          WidgetsBinding.instance.addPostFrameCallback((_) {
                            if (mounted) {
                              _checkAndLoadAlternatives();
                            }
                          });
                        }
                      },
                      child: Container(
                        width: 28,
                        height: 28,
                        decoration: BoxDecoration(
                          color: GedeTrekColors.primaryFixed,
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.add,
                          size: 16,
                          color: GedeTrekColors.primary,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildQuotaInfo(Map<String, dynamic> quota) {
    final available = SafeParser.parseInt(quota['available'], 0);
    final limit = SafeParser.parseInt(quota['quota_limit'], 0);
    final hasQuota = quota['has_quota'] == true;
    final isFull = hasQuota && available <= 0;
    final isLow = hasQuota && available > 0 && available <= 5;
    final isInsufficient = hasQuota && available > 0 && available < _groupSize;

    if (!hasQuota && limit == 0) return const SizedBox.shrink();

    final bool useRed = isFull || isInsufficient;
    final dateLabel = _selectedDate != null
        ? DateFormat('dd MMM yyyy', 'id_ID').format(_selectedDate!)
        : 'tanggal ini';

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: useRed
            ? const Color(0xFFDC2626) // Solid red
            : isLow
                ? const Color(0xFFFFF8E1)
                : GedeTrekColors.primaryFixed,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        children: [
          Icon(
            useRed
                ? Icons.error_outline_rounded
                : Icons.people_alt_outlined,
            size: 16,
            color: useRed ? Colors.white : GedeTrekColors.primary,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              isFull
                  ? 'Kuota PENUH (0 slot tersedia) untuk $dateLabel. Silakan pilih tanggal atau basecamp lain.'
                  : isInsufficient
                      ? 'Sisa kuota $available pendaki, kurang untuk $_groupSize pendaki. Silakan pilih tanggal atau basecamp lain.'
                      : isLow
                          ? 'Sisa kuota TINGGAL $available slot untuk $dateLabel. Segera amankan slot rombongan!'
                          : 'Kuota TERSEDIA: $available dari $limit slot untuk $dateLabel. Silakan lanjutkan pendaftaran.',
              style: GoogleFonts.hankenGrotesk(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: useRed ? Colors.white : GedeTrekColors.primary,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAlternativeBasecamps() {
    if (_loadingAlternatives) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 12),
        child: Center(
          child: SizedBox(
            width: 20,
            height: 20,
            child: CircularProgressIndicator(
              strokeWidth: 2,
              color: GedeTrekColors.primary,
            ),
          ),
        ),
      );
    }

    if (_altBasecamps.isEmpty) {
      if (_alternativesFetched && _quotaForSelectedDate != null) {
        final available = SafeParser.parseInt(_quotaForSelectedDate!['available'], 0);
        final isFullOrInsufficient = available <= 0 || available < _groupSize;
        if (isFullOrInsufficient) {
          return Container(
            margin: const EdgeInsets.only(top: 10),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFF0FDF4),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: const Color(0xFFBBF7D0)),
            ),
            child: Row(
              children: [
                const Icon(Icons.info_outline_rounded, size: 16, color: Color(0xFF059669)),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Tidak ada basecamp lain di jalur ini yang memiliki kuota cukup untuk $_groupSize pendaki. Silakan coba pilih tanggal pendakian atau jenis paket lain.',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF065F46),
                    ),
                  ),
                ),
              ],
            ),
          );
        }
      }
      return const SizedBox.shrink();
    }

    return Container(
      margin: const EdgeInsets.only(top: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFF0F9FF), // Light blue background
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFBAE6FD)), // Light blue border
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.alt_route_rounded,
                size: 16,
                color: Color(0xFF0284C7),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Basecamp alternatif sejalur yang masih tersedia:',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: const Color(0xFF0369A1),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          ListView.separated(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: _altBasecamps.length,
            separatorBuilder: (context, index) => const SizedBox(height: 8),
            itemBuilder: (context, index) {
              return _buildAlternativeRow(_altBasecamps[index]);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildAlternativeRow(Map<String, dynamic> bc) {
    final name = bc['name'] ?? 'Basecamp';
    final quota = bc['quota'] as Map<String, dynamic>?;
    final available = SafeParser.parseInt(quota?['available'], 0);

    return GestureDetector(
      onTap: () => _switchToAlternativeBasecamp(bc),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: const Color(0xFFDBEAFE)),
        ),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: GedeTrekColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    'Sisa kuota: $available',
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w600,
                      color: GedeTrekColors.success,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Pilih',
                  style: GoogleFonts.hankenGrotesk(
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    color: GedeTrekColors.primary,
                  ),
                ),
                const Icon(
                  Icons.chevron_right_rounded,
                  size: 16,
                  color: GedeTrekColors.primary,
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildLeaderForm() {
    final api = Provider.of<ApiService>(context, listen: false);
    final notice = api.bookingNotice;

    return Column(
      children: [
        if (notice != null && notice.isNotEmpty)
          Container(
            padding: const EdgeInsets.all(14),
            margin: const EdgeInsets.only(bottom: 16),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [Color(0xFF012D1D), Color(0xFF065F46)],
              ),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(
                color: Colors.white.withValues(alpha: 0.15),
                width: 1.0,
              ),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF012D1D).withValues(alpha: 0.18),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Container(
                  padding: const EdgeInsets.all(7),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.18),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.verified_user_rounded,
                    color: Colors.white,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'INFORMASI PENDAFTARAN',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 9.5,
                          fontWeight: FontWeight.w900,
                          color: Colors.white.withValues(alpha: 0.85),
                          letterSpacing: 0.5,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        notice,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                          height: 1.35,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
                blurRadius: 8,
              ),
            ],
          ),
          child: Column(
            children: [
              _buildTextField(
                _nameCtrl,
                'Nama Lengkap (sesuai KTP)',
                Icons.person,
                keyboardType: TextInputType.text,
                required: true,
              ),
              const SizedBox(height: 12),
              _buildTextField(
                _phoneCtrl,
                'No. Telepon',
                Icons.phone,
                keyboardType: TextInputType.phone,
                required: true,
              ),
              const SizedBox(height: 12),
              _buildTextField(
                _nikCtrl,
                'NIK (16 digit)',
                Icons.credit_card,
                keyboardType: TextInputType.number,
                maxLength: 16,
              ),
              const SizedBox(height: 12),
              _buildGenderField(),
              const SizedBox(height: 12),
              _buildTextField(_addressCtrl, 'Alamat (sesuai KTP)', Icons.home),
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: GedeTrekColors.primaryFixed,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.emergency,
                      size: 16,
                      color: GedeTrekColors.primary,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      'Kontak Darurat',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: GedeTrekColors.primary,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              _buildTextField(
                _emergencyNameCtrl,
                'Nama Kontak Darurat',
                Icons.person_outline,
              ),
              const SizedBox(height: 12),
              _buildTextField(
                _emergencyPhoneCtrl,
                'No. Telepon Darurat',
                Icons.phone_in_talk,
                keyboardType: TextInputType.phone,
              ),
              const SizedBox(height: 12),
              _buildTextField(
                _emergencyRelationCtrl,
                'Hubungan (Orang Tua/Suami/Istri/Saudara)',
                Icons.people_outline,
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildGenderField() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
      decoration: BoxDecoration(
        border: Border.all(color: GedeTrekColors.outlineVariant),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        children: [
          const Icon(Icons.wc, size: 18, color: GedeTrekColors.outline),
          const SizedBox(width: 10),
          Text(
            'Jenis Kelamin',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 13,
              color: GedeTrekColors.onSurfaceVariant,
            ),
          ),
          const Spacer(),
          _genderChip('L', 'Laki-laki'),
          const SizedBox(width: 6),
          _genderChip('P', 'Perempuan'),
        ],
      ),
    );
  }

  Widget _genderChip(String value, String label) {
    final isSelected = _gender == value;
    return GestureDetector(
      onTap: () => setState(() => _gender = value),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? GedeTrekColors.primaryFixed : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
          border: isSelected
              ? null
              : Border.all(color: GedeTrekColors.outlineVariant),
        ),
        child: Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: isSelected
                ? GedeTrekColors.primary
                : GedeTrekColors.onSurfaceVariant,
          ),
        ),
      ),
    );
  }

  Widget _buildTextField(
    TextEditingController ctrl,
    String label,
    IconData icon, {
    TextInputType? keyboardType,
    int? maxLength,
    bool required = false,
  }) {
    return TextField(
      controller: ctrl,
      keyboardType: keyboardType,
      maxLength: maxLength,
      style: GoogleFonts.hankenGrotesk(fontSize: 14),
      decoration: InputDecoration(
        prefixIcon: Icon(icon, size: 18, color: GedeTrekColors.outline),
        labelText: required ? '$label *' : label,
        labelStyle: GoogleFonts.hankenGrotesk(
          fontSize: 13,
          color: GedeTrekColors.onSurfaceVariant,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: BorderSide(color: GedeTrekColors.outlineVariant),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: BorderSide(color: GedeTrekColors.outlineVariant),
        ),
        filled: true,
        fillColor: Colors.white,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 12,
          vertical: 12,
        ),
        counterText: '',
      ),
    );
  }

  Widget _buildKtpUpload() {
    final api = Provider.of<ApiService>(context, listen: false);
    final profile = api.userProfile;
    final hasUserKtp = profile != null &&
        profile['ktp_path'] != null &&
        profile['ktp_path'].toString().isNotEmpty;

    return GestureDetector(
      onTap: _showKtpSourceDialog,
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: GedeTrekColors.outlineVariant),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.04),
              blurRadius: 8,
            ),
          ],
        ),
        child: _ktpImage != null
            ? Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Image.file(
                      _ktpImage!,
                      width: 50,
                      height: 50,
                      fit: BoxFit.cover,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _ktpFileName ?? 'KTP',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: GedeTrekColors.onSurface,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'Ketuk untuk ganti',
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            color: GedeTrekColors.onSurfaceVariant,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const Icon(
                    Icons.check_circle,
                    color: GedeTrekColors.success,
                    size: 20,
                  ),
                ],
              )
            : hasUserKtp
                ? Row(
                    children: [
                      Container(
                        width: 44,
                        height: 44,
                        decoration: BoxDecoration(
                          color: GedeTrekColors.primary.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(Icons.badge_rounded, color: GedeTrekColors.primary, size: 22),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'KTP Profil Tersimpan',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: GedeTrekColors.primary,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'KTP dari profil Anda digunakan. Ketuk untuk unggah ulang.',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                color: GedeTrekColors.onSurfaceVariant,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const Icon(
                        Icons.check_circle,
                        color: GedeTrekColors.success,
                        size: 20,
                      ),
                    ],
                  )
                : Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(
                        Icons.upload_file,
                        color: GedeTrekColors.primary,
                        size: 22,
                      ),
                      const SizedBox(width: 8),
                      Text(
                        'Upload foto KTP (Wajib)',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: GedeTrekColors.onSurface,
                        ),
                      ),
                    ],
                  ),
      ),
    );
  }

  void _showPromoBottomSheet() {
    final api = Provider.of<ApiService>(context, listen: false);
    final basecampId = _selectedBasecampId;
    final trailId = _selectedTrailId;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return DraggableScrollableSheet(
          expand: false,
          initialChildSize: 0.6,
          maxChildSize: 0.9,
          builder: (_, controller) {
            return Container(
              padding: const EdgeInsets.all(20),
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text('Kupon Tersedia', style: GoogleFonts.hankenGrotesk(fontSize: 18, fontWeight: FontWeight.w800)),
                      IconButton(
                        icon: const Icon(Icons.close),
                        onPressed: () => Navigator.pop(ctx),
                      ),
                    ],
                  ),
                  const Divider(),
                  Expanded(
                    child: FutureBuilder<List<dynamic>>(
                      future: api.fetchCoupons(basecampId: basecampId, trailId: trailId),
                      builder: (context, snapshot) {
                        if (snapshot.connectionState == ConnectionState.waiting) {
                          return const Center(child: CircularProgressIndicator());
                        }
                        if (snapshot.hasError || !snapshot.hasData || snapshot.data!.isEmpty) {
                          return Center(
                            child: Text('Tidak ada kupon yang tersedia', style: GoogleFonts.hankenGrotesk(color: GedeTrekColors.textSecondary)),
                          );
                        }

                        final coupons = snapshot.data!;
                        return ListView.separated(
                          controller: controller,
                          itemCount: coupons.length,
                          separatorBuilder: (context, index) => const SizedBox(height: 12),
                          itemBuilder: (context, index) {
                            final coupon = coupons[index];
                            return Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: GedeTrekColors.primary.withValues(alpha: 0.2)),
                                boxShadow: [
                                  BoxShadow(
                                    color: Colors.black.withValues(alpha: 0.04),
                                    blurRadius: 4,
                                  ),
                                ],
                              ),
                              child: Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(
                                      color: GedeTrekColors.primary.withValues(alpha: 0.1),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Icon(Icons.local_offer, color: GedeTrekColors.primary, size: 20),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(coupon['code'] ?? '', style: GoogleFonts.hankenGrotesk(fontSize: 14, fontWeight: FontWeight.w800, color: GedeTrekColors.primary)),
                                        Text(coupon['name'] ?? '', style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.textSecondary)),
                                        if (coupon['discount_value'] != null)
                                          Text('Diskon: ${coupon['type'] == 'percentage' ? '${coupon['discount_value']}%' : CurrencyFormatter.format(double.tryParse(coupon['discount_value'].toString()) ?? 0)}', style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.bold, color: GedeTrekColors.success)),
                                      ],
                                    ),
                                  ),
                                  FilledButton(
                                    onPressed: () {
                                      Navigator.pop(ctx);
                                      _couponCtrl.text = coupon['code'] ?? '';
                                      _applyCoupon();
                                    },
                                    style: FilledButton.styleFrom(
                                      backgroundColor: GedeTrekColors.primary,
                                      padding: const EdgeInsets.symmetric(horizontal: 16),
                                      shape: const StadiumBorder(),
                                    ),
                                    child: Text('Pakai', style: GoogleFonts.hankenGrotesk(fontSize: 12, fontWeight: FontWeight.bold)),
                                  ),
                                ],
                              ),
                            );
                          },
                        );
                      },
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  Widget _buildCouponSection() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'KUPON DISKON',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              fontWeight: FontWeight.bold,
              color: GedeTrekColors.primary,
              letterSpacing: 0.5,
            ),
          ),
          const SizedBox(height: 10),
          if (_appliedCouponCode != null)
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: GedeTrekColors.success.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  const Icon(Icons.check_circle, color: GedeTrekColors.success, size: 20),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Kupon $_appliedCouponCode: Diskon ${CurrencyFormatter.format(_couponDiscount)}',
                      style: GoogleFonts.hankenGrotesk(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: GedeTrekColors.success,
                      ),
                    ),
                  ),
                  GestureDetector(
                    onTap: _removeCoupon,
                    child: const Icon(Icons.close, size: 18, color: GedeTrekColors.error),
                  ),
                ],
              ),
            )
          else
            Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _couponCtrl,
                        style: GoogleFonts.hankenGrotesk(fontSize: 14),
                        decoration: InputDecoration(
                          hintText: 'Masukkan kode kupon',
                          hintStyle: GoogleFonts.hankenGrotesk(
                            fontSize: 13,
                            color: GedeTrekColors.onSurfaceVariant.withValues(alpha: 0.5),
                          ),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(8),
                            borderSide: BorderSide(color: GedeTrekColors.outlineVariant),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(8),
                            borderSide: BorderSide(color: GedeTrekColors.outlineVariant),
                          ),
                          contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                          filled: true,
                          fillColor: GedeTrekColors.surfaceContainerLowest,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    SizedBox(
                      height: 46,
                      child: FilledButton(
                        onPressed: _isApplyingCoupon ? null : _applyCoupon,
                        style: FilledButton.styleFrom(
                          backgroundColor: GedeTrekColors.primary,
                          shape: const StadiumBorder(),
                        ),
                        child: _isApplyingCoupon
                            ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                            : Text('Pakai', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w700, fontSize: 13)),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: _showPromoBottomSheet,
                  icon: const Icon(Icons.discount_outlined, size: 18),
                  label: Text('Lihat Kupon Tersedia', style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.bold, fontSize: 13)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: GedeTrekColors.primary,
                    side: BorderSide(color: GedeTrekColors.primary.withValues(alpha: 0.3)),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: const StadiumBorder(),
                  ),
                ),
              ],
            ),
          if (_couponError != null)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(
                _couponError!,
                style: GoogleFonts.hankenGrotesk(fontSize: 12, color: GedeTrekColors.error),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildNotesField() {
    return TextFormField(
      maxLines: 3,
      onChanged: (val) => _notes = val,
      style: GoogleFonts.hankenGrotesk(fontSize: 14),
      decoration: InputDecoration(
        hintText: 'Catatan tambahan...',
        hintStyle: GoogleFonts.hankenGrotesk(
          color: GedeTrekColors.onSurfaceVariant.withValues(alpha: 0.5),
          fontSize: 13,
        ),
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: GedeTrekColors.outlineVariant),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: GedeTrekColors.outlineVariant),
        ),
      ),
    );
  }

  Widget _buildTermsCheck() {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 24,
          height: 24,
          child: Checkbox(
            value: _termsAccepted,
            activeColor: GedeTrekColors.primary,
            onChanged: (val) => setState(() => _termsAccepted = val ?? false),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            'Saya menyatakan bahwa data yang diberikan benar dan bersedia mengikuti ketentuan yang berlaku di basecamp yang dipilih.',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 12,
              color: GedeTrekColors.onSurfaceVariant,
              height: 1.4,
            ),
          ),
        ),
      ],
    );
  }



  Widget _buildRentalSelection() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: GedeTrekColors.outlineVariant.withValues(alpha: 0.3),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Column(
        children: _rentalItems.map((item) {
          final id = SafeParser.parseInt(item['id']);
          final name = SafeParser.parseString(item['name'], 'Alat');
          final price = SafeParser.parseDouble(
            item['price_per_day'] ?? item['price'] ?? 0,
          );
          final stock = SafeParser.parseInt(
            item['stock_available'] ?? item['stock'] ?? 0,
          );
          final selectedQty = _rentalSelection[id] ?? 0;

          if (item != _rentalItems.first)
            const Divider(height: 1, color: Color(0xFFE2E8F0));
          return Padding(
            padding: EdgeInsets.only(
              left: 16,
              right: 16,
              top: 12,
              bottom: _rentalItems.last == item ? 16 : 0,
            ),
            child: Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: GedeTrekColors.surfaceContainerLow,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(
                    Icons.backpack,
                    size: 20,
                    color: GedeTrekColors.outline,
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
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: GedeTrekColors.onSurface,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'Rp ${CurrencyFormatter.format(price)} /hari',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: GedeTrekColors.primary,
                        ),
                      ),
                      Text(
                        'Sisa: $stock unit',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 10,
                          color: GedeTrekColors.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
                Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    GestureDetector(
                      onTap: selectedQty > 0
                          ? () {
                              setState(() {
                                _rentalSelection[id] = selectedQty - 1;
                                if (_rentalSelection[id]! <= 0) {
                                  _rentalSelection.remove(id);
                                }
                              });
                            }
                          : null,
                      child: Container(
                        width: 30,
                        height: 30,
                        decoration: BoxDecoration(
                          color: selectedQty > 0
                              ? GedeTrekColors.surfaceContainerLow
                              : GedeTrekColors.surfaceContainerLow
                                  .withValues(alpha: 0.4),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          Icons.remove,
                          size: 16,
                          color: selectedQty > 0
                              ? GedeTrekColors.onSurface
                              : GedeTrekColors.onSurfaceVariant
                                  .withValues(alpha: 0.4),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    SizedBox(
                      width: 24,
                      child: Text(
                        '$selectedQty',
                        textAlign: TextAlign.center,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 14,
                          fontWeight: FontWeight.bold,
                          color: GedeTrekColors.onSurface,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    GestureDetector(
                      onTap: selectedQty < stock
                          ? () {
                              setState(() {
                                _rentalSelection[id] = selectedQty + 1;
                              });
                            }
                          : null,
                      child: Container(
                        width: 30,
                        height: 30,
                        decoration: BoxDecoration(
                          color: selectedQty < stock
                              ? GedeTrekColors.primaryFixed
                              : GedeTrekColors.surfaceContainerLow
                                  .withValues(alpha: 0.4),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          Icons.add,
                          size: 16,
                          color: selectedQty < stock
                              ? GedeTrekColors.primary
                              : GedeTrekColors.onSurfaceVariant
                                  .withValues(alpha: 0.4),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }

  Map<String, dynamic>? _findMapById(List<dynamic>? list, int? id) {
    if (list == null || id == null || id <= 0) return null;
    for (final item in list) {
      if (item is Map) {
        final itemId = SafeParser.parseInt(item['id']);
        if (itemId == id) {
          return Map<String, dynamic>.from(item);
        }
      }
    }
    return null;
  }

  Widget _buildPriceSummary() {
    final selectedPkg = _findMapById(_packagesList, _selectedPackageId);

    final packagePrice = selectedPkg != null
        ? double.tryParse(
                (selectedPkg['discount_price'] ?? selectedPkg['price'])
                    .toString(),
              ) ??
              0
        : 0.0;

    final packageSubtotal = packagePrice * _groupSize;

    final selectedRentalDetails = <Map<String, dynamic>>[];
    double rentalTotal = 0.0;
    if (_rentalSelection.isNotEmpty) {
      for (final entry in _rentalSelection.entries) {
        final itemId = entry.key;
        final qty = entry.value;
        if (qty <= 0) continue;
        final item = _findMapById(_rentalItems, itemId);
        if (item == null) continue;
        final price =
            double.tryParse(
              (item['price'] ?? item['price_per_day'] ?? 0).toString(),
            ) ??
            0;
        final duration = selectedPkg != null
            ? (int.tryParse((selectedPkg['duration_days'] ?? 1).toString()) ??
                  1)
            : 1;
        final itemSubtotal = price * qty * duration;
        rentalTotal += itemSubtotal;
        selectedRentalDetails.add({
          'name': item['name'] ?? 'Peralatan',
          'qty': qty,
          'pricePerDay': price,
          'duration': duration,
          'subtotal': itemSubtotal,
        });
      }
    }

    final api = Provider.of<ApiService>(context, listen: false);
    final taxPercent = api.taxPercent;
    final ppnActive = api.ppnActive;
    final ppnPercent = api.ppnPercent;

    final discountedSubtotal = (packageSubtotal + rentalTotal - _couponDiscount).clamp(0, double.infinity).toDouble();
    final taxAmount = discountedSubtotal * taxPercent / 100;
    final ppnAmount = ppnActive ? discountedSubtotal * ppnPercent / 100 : 0.0;
    final estimatedTotal = (discountedSubtotal + taxAmount + ppnAmount - _cashbackUsed).clamp(0, double.infinity).toDouble();

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: GedeTrekColors.outlineVariant),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Ringkasan Biaya',
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 14),
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Paket ($_groupSize org)',
                style: GoogleFonts.hankenGrotesk(fontSize: 13),
              ),
              Text(
                '${CurrencyFormatter.format(packageSubtotal)}',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
          if (selectedRentalDetails.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: GedeTrekColors.primaryContainer.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: GedeTrekColors.secondary.withValues(alpha: 0.2)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Rincian Sewa Alat (${selectedRentalDetails.length} item):',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w800,
                          color: GedeTrekColors.primary,
                        ),
                      ),
                      Text(
                        'Rp ${CurrencyFormatter.format(rentalTotal)}',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 12,
                          fontWeight: FontWeight.w900,
                          color: GedeTrekColors.secondary,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  ...selectedRentalDetails.map((rental) {
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 4),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              '• ${rental['name']} (${rental['qty']} unit x ${rental['duration']} hari)',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 11,
                                color: GedeTrekColors.textSecondary,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          Text(
                            'Rp ${CurrencyFormatter.format((rental['subtotal'] is num) ? (rental['subtotal'] as num).toDouble() : double.tryParse(rental['subtotal']?.toString() ?? '') ?? 0.0)}',
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: GedeTrekColors.textPrimary,
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                ],
              ),
            ),
          ],
          if (_couponDiscount > 0)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'Diskon Kupon',
                    style: GoogleFonts.hankenGrotesk(fontSize: 13, color: GedeTrekColors.success),
                  ),
                  Text(
                    '- ${CurrencyFormatter.format(_couponDiscount)}',
                    style: GoogleFonts.hankenGrotesk(fontSize: 13, fontWeight: FontWeight.w700, color: GedeTrekColors.success),
                  ),
                ],
              ),
            ),
          if (_useCashback && _cashbackUsed > 0)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'Potongan Cashback',
                    style: TextStyle(fontSize: 13, color: GedeTrekColors.success),
                  ),
                  Text(
                    '- ${CurrencyFormatter.format(_cashbackUsed)}',
                    style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: GedeTrekColors.success),
                  ),
                ],
              ),
            ),
          if (taxAmount > 0)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'Biaya Administrasi (${taxPercent.toStringAsFixed(0).replaceAll('.0', '')}%)',
                    style: TextStyle(fontSize: 13, color: GedeTrekColors.textSecondary),
                  ),
                  Text(
                    CurrencyFormatter.format(taxAmount),
                    style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: GedeTrekColors.textPrimary),
                  ),
                ],
              ),
            ),
          if (ppnActive && ppnAmount > 0)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'PPN ${ppnPercent.toStringAsFixed(0).replaceAll('.0', '')}%',
                    style: TextStyle(fontSize: 13, color: GedeTrekColors.textSecondary),
                  ),
                  Text(
                    CurrencyFormatter.format(ppnAmount),
                    style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: GedeTrekColors.textPrimary),
                  ),
                ],
              ),
            ),
          const Divider(height: 14),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Perkiraan Total Pembayaran',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                ),
              ),
              Text(
                '${CurrencyFormatter.format(estimatedTotal)}',
                style: GoogleFonts.hankenGrotesk(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: GedeTrekColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'Estimasi. Total akhir termasuk pajak & PPN akan dihitung ulang oleh server saat checkout.',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 11,
              color: GedeTrekColors.onSurfaceVariant,
            ),
          ),
        ],
      ),
    );
  }
}

class _PaymentTarget {
  final String uuid;
  final double amount;

  const _PaymentTarget({
    required this.uuid,
    required this.amount,
  });
}

