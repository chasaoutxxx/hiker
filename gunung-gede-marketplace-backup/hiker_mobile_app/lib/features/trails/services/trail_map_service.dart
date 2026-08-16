import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:http/http.dart' as http;
import '../../../core/utils/api_config.dart';
import '../models/trail_point.dart';
import '../models/trail_route.dart';
import '../models/trail_detail.dart';

class TrailMapService {
  final String baseUrl = ApiConfig.baseUrl;

  Map<String, String> get _headers => {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  };

  Future<String> _getCacheFilePath(String filename) async {
    final appDir = await getApplicationDocumentsDirectory();
    final dir = Directory(p.join(appDir.path, 'trail_api_cache'));
    if (!await dir.exists()) {
      await dir.create(recursive: true);
    }
    return p.join(dir.path, filename);
  }

  Future<void> _writeToCache(String filename, String content) async {
    try {
      final path = await _getCacheFilePath(filename);
      await File(path).writeAsString(content);
    } catch (e) {
      _logDebug('TrailMapService: Write cache error for $filename: $e');
    }
  }

  Future<String?> _readFromCache(String filename) async {
    try {
      final path = await _getCacheFilePath(filename);
      final file = File(path);
      if (await file.exists()) {
        return await file.readAsString();
      }
    } catch (e) {
      _logDebug('TrailMapService: Read cache error for $filename: $e');
    }
    return null;
  }

  Future<TrailDetail?> fetchTrailDetail(String slug) async {
    final filename = '${slug}_detail.json';
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/trails/$slug'), headers: _headers)
          .timeout(const Duration(seconds: 4));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        await _writeToCache(filename, response.body);
        return TrailDetail.fromJson(data is Map<String, dynamic> ? data : {});
      }
    } catch (e) {
      _logDebug('TrailMapService: fetchTrailDetail error: $e');
    }

    final cached = await _readFromCache(filename);
    if (cached != null) {
      try {
        final body = jsonDecode(cached);
        final data = body['data'] ?? body;
        return TrailDetail.fromJson(data is Map<String, dynamic> ? data : {});
      } catch (_) {}
    }
    return null;
  }

  Future<List<TrailPoint>> fetchTrailPoints(String slug) async {
    final filename = '${slug}_points.json';
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/trails/$slug/points'), headers: _headers)
          .timeout(const Duration(seconds: 4));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as List<dynamic>? ?? [];
        if (data.isNotEmpty) {
          await _writeToCache(filename, response.body);
          final parsed = data
              .map((e) => TrailPoint.fromJson(e as Map<String, dynamic>))
              .toList();
          return _enrichWithDefaultPhotos(parsed, _defaultPoints(slug));
        }
      }
    } catch (e) {
      _logDebug('TrailMapService: fetchTrailPoints error: $e');
    }

    final cached = await _readFromCache(filename);
    if (cached != null) {
      try {
        final body = jsonDecode(cached);
        final data = body['data'] as List<dynamic>? ?? [];
        if (data.isNotEmpty) {
          final parsed = data
              .map((e) => TrailPoint.fromJson(e as Map<String, dynamic>))
              .toList();
          return _enrichWithDefaultPhotos(parsed, _defaultPoints(slug));
        }
      } catch (_) {}
    }
    return _defaultPoints(slug);
  }

  List<TrailPoint> _enrichWithDefaultPhotos(List<TrailPoint> points, List<TrailPoint> defaults) {
    return points.map((p) {
      if (p.photoUrl != null && p.photoUrl!.isNotEmpty) return p;
      final match = defaults.cast<TrailPoint?>().firstWhere(
        (d) => d?.id == p.id || d?.name.toLowerCase() == p.name.toLowerCase(),
        orElse: () => null as dynamic,
      );
      if (match != null && match.photoUrl != null) {
        return TrailPoint(
          id: p.id,
          name: p.name,
          type: p.type,
          latitude: p.latitude,
          longitude: p.longitude,
          elevation: p.elevation,
          distanceFromBasecamp: p.distanceFromBasecamp,
          estimatedTime: p.estimatedTime,
          photoUrl: match.photoUrl,
          description: p.description ?? match.description,
        );
      }
      return p;
    }).toList();
  }

  Future<TrailRoute?> fetchTrailRoute(String slug) async {
    final filename = '${slug}_route.json';
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/trails/$slug/route'), headers: _headers)
          .timeout(const Duration(seconds: 4));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        await _writeToCache(filename, response.body);
        return TrailRoute.fromJson(data is Map<String, dynamic> ? data : {});
      }
    } catch (e) {
      _logDebug('TrailMapService: fetchTrailRoute error: $e');
    }

    final cached = await _readFromCache(filename);
    if (cached != null) {
      try {
        final body = jsonDecode(cached);
        final data = body['data'] ?? body;
        return TrailRoute.fromJson(data is Map<String, dynamic> ? data : {});
      } catch (_) {}
    }
    return null;
  }

  // --- Public Cache Readers ---

  Future<TrailDetail?> getCachedTrailDetail(String slug) async {
    final filename = '${slug}_detail.json';
    final cached = await _readFromCache(filename);
    if (cached != null) {
      try {
        final body = jsonDecode(cached);
        final data = body['data'] ?? body;
        return TrailDetail.fromJson(data is Map<String, dynamic> ? data : {});
      } catch (_) {}
    }
    return null;
  }

  Future<List<TrailPoint>> getCachedTrailPoints(String slug) async {
    final filename = '${slug}_points.json';
    final cached = await _readFromCache(filename);
    if (cached != null) {
      try {
        final body = jsonDecode(cached);
        final data = body['data'] as List<dynamic>? ?? [];
        if (data.isNotEmpty) {
          final parsed = data
              .map((e) => TrailPoint.fromJson(e as Map<String, dynamic>))
              .toList();
          return _enrichWithDefaultPhotos(parsed, _defaultPoints(slug));
        }
      } catch (_) {}
    }
    return _defaultPoints(slug);
  }

  Future<TrailRoute?> getCachedTrailRoute(String slug) async {
    final filename = '${slug}_route.json';
    final cached = await _readFromCache(filename);
    if (cached != null) {
      try {
        final body = jsonDecode(cached);
        final data = body['data'] ?? body;
        return TrailRoute.fromJson(data is Map<String, dynamic> ? data : {});
      } catch (_) {}
    }
    return null;
  }

  // --- Network Fetchers (Write to Cache) ---

  Future<TrailDetail?> fetchTrailDetailFromNetwork(String slug) async {
    final filename = '${slug}_detail.json';
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/trails/$slug'), headers: _headers)
          .timeout(const Duration(seconds: 4));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        await _writeToCache(filename, response.body);
        return TrailDetail.fromJson(data is Map<String, dynamic> ? data : {});
      }
    } catch (e) {
      _logDebug('TrailMapService: fetchTrailDetailFromNetwork error: $e');
    }
    return null;
  }

  Future<List<TrailPoint>?> fetchTrailPointsFromNetwork(String slug) async {
    final filename = '${slug}_points.json';
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/trails/$slug/points'), headers: _headers)
          .timeout(const Duration(seconds: 4));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] as List<dynamic>? ?? [];
        if (data.isNotEmpty) {
          await _writeToCache(filename, response.body);
          return data
              .map((e) => TrailPoint.fromJson(e as Map<String, dynamic>))
              .toList();
        }
      }
    } catch (e) {
      _logDebug('TrailMapService: fetchTrailPointsFromNetwork error: $e');
    }
    return null;
  }

  Future<TrailRoute?> fetchTrailRouteFromNetwork(String slug) async {
    final filename = '${slug}_route.json';
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/trails/$slug/route'), headers: _headers)
          .timeout(const Duration(seconds: 4));
      if (response.statusCode == 200) {
        final body = jsonDecode(response.body);
        final data = body['data'] ?? body;
        await _writeToCache(filename, response.body);
        return TrailRoute.fromJson(data is Map<String, dynamic> ? data : {});
      }
    } catch (e) {
      _logDebug('TrailMapService: fetchTrailRouteFromNetwork error: $e');
    }
    return null;
  }

  List<TrailPoint> getDefaultPoints(String slug) => _defaultPoints(slug);

  List<TrailPoint> _defaultPoints(String slug) {
    final s = slug.toLowerCase();
    if (s.contains('cibodas')) {
      return _cibodasPoints();
    } else if (s.contains('putri')) {
      return _gunungPutriPoints();
    } else if (s.contains('selabintana')) {
      return _selabintanaPoints();
    }
    return _cibodasPoints();
  }

  List<TrailPoint> _cibodasPoints() {
    return [
      TrailPoint(
        id: 'basecamp',
        name: 'Basecamp Cibodas',
        type: TrailPointType.basecamp,
        latitude: -6.757,
        longitude: 106.996,
        elevation: 1367,
        distanceFromBasecamp: 0,
        estimatedTime: '0 menit',
        photoUrl: 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=800&q=80',
        description: 'Gerbang utama pendakian via Cibodas. Pos pendaftaran & pemeriksaan logistik.',
      ),
      TrailPoint(
        id: 'tarentong',
        name: 'Tarentong',
        type: TrailPointType.pos1,
        latitude: -6.758,
        longitude: 106.997,
        elevation: 1400,
        distanceFromBasecamp: 0.3,
        estimatedTime: '15 menit',
        photoUrl: 'https://images.unsplash.com/photo-1511497584788-87676104235f?auto=format&fit=crop&w=800&q=80',
        description: 'Jalur setapak awal melewati hutan hujan tropis lebat dengan vegetasi rapat dan udara segar.',
      ),
      TrailPoint(
        id: 'telaga_biru',
        name: 'Telaga Biru',
        type: TrailPointType.telaga,
        latitude: -6.760,
        longitude: 106.998,
        elevation: 1525,
        distanceFromBasecamp: 0.8,
        estimatedTime: '35 menit',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1a/Telaga_Biru_Gede_Pangrango.jpg/800px-Telaga_Biru_Gede_Pangrango.jpg',
        description: 'Danau kecil berair hijau kebiruan eksotis akibat kandungan ganggang alami di dalam air.',
      ),
      TrailPoint(
        id: 'rawa_gayonggong',
        name: 'Rawa Gayonggong',
        type: TrailPointType.rawa,
        latitude: -6.763,
        longitude: 107.000,
        elevation: 1600,
        distanceFromBasecamp: 1.3,
        estimatedTime: '55 menit',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/87/Rawa_Gayonggong%2C_Mount_Gede_Pangrango_National_Park.jpg/800px-Rawa_Gayonggong%2C_Mount_Gede_Pangrango_National_Park.jpg',
        description: 'Area rawa dengan jembatan papan kayu ikonik yang membentang indah di atas kawasan lahan basah.',
      ),
      TrailPoint(
        id: 'rawa_denok_1',
        name: 'Rawa Denok I',
        type: TrailPointType.rawa,
        latitude: -6.767,
        longitude: 107.003,
        elevation: 1700,
        distanceFromBasecamp: 1.8,
        estimatedTime: '1 jam 5 menit',
        photoUrl: 'https://images.unsplash.com/photo-1448375240586-882707db888b?auto=format&fit=crop&w=800&q=80',
        description: 'Kawasan hutan lumut lembap pertama. Waspada jalur batu licin saat musim hujan.',
      ),
      TrailPoint(
        id: 'rawa_denok_2',
        name: 'Rawa Denok II',
        type: TrailPointType.rawa,
        latitude: -6.770,
        longitude: 107.005,
        elevation: 1750,
        distanceFromBasecamp: 2.3,
        estimatedTime: '1 jam 15 menit',
        photoUrl: 'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=800&q=80',
        description: 'Rawa kedua. Medan mulai didominasi anak tangga batu alam yang tersusun rapi.',
      ),
      TrailPoint(
        id: 'batu_kukus_1',
        name: 'Batu Kukus I',
        type: TrailPointType.pos1,
        latitude: -6.773,
        longitude: 107.007,
        elevation: 1800,
        distanceFromBasecamp: 2.8,
        estimatedTime: '1 jam 30 menit',
        photoUrl: 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=800&q=80',
        description: 'Trek berbatu pertama. Medan menanjak konsisten menguji daya tahan fisik pendaki.',
      ),
      TrailPoint(
        id: 'batu_kukus_2',
        name: 'Batu Kukus II',
        type: TrailPointType.pos2,
        latitude: -6.775,
        longitude: 107.009,
        elevation: 1850,
        distanceFromBasecamp: 3.3,
        estimatedTime: '1 jam 45 menit',
        photoUrl: 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=800&q=80',
        description: 'Trek berbatu kedua di lereng gunung dengan pemandangan kanopi hutan tropis.',
      ),
      TrailPoint(
        id: 'batu_kukus_3',
        name: 'Batu Kukus III',
        type: TrailPointType.pos3,
        latitude: -6.777,
        longitude: 107.010,
        elevation: 1875,
        distanceFromBasecamp: 3.8,
        estimatedTime: '2 jam',
        photoUrl: 'https://images.unsplash.com/photo-1513836279014-a89f7a76ae86?auto=format&fit=crop&w=800&q=80',
        description: 'Trek berbatu ketiga dan terakhir sebelum mencapai area shelter istirahat.',
      ),
      TrailPoint(
        id: 'pondok_pemandangan',
        name: 'Pondok Pemandangan',
        type: TrailPointType.shelter,
        latitude: -6.778,
        longitude: 107.011,
        elevation: 2000,
        distanceFromBasecamp: 4.2,
        estimatedTime: '2 jam 10 menit',
        photoUrl: 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=800&q=80',
        description: 'Shelter istirahat dengan pemandangan terbuka menghadap lembah pegunungan hijau.',
      ),
      TrailPoint(
        id: 'air_panas',
        name: 'Air Panas',
        type: TrailPointType.airPanas,
        latitude: -6.780,
        longitude: 107.013,
        elevation: 2150,
        distanceFromBasecamp: 4.8,
        estimatedTime: '3 jam',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/05/Air_Panas_Gunung_Gede.jpg/800px-Air_Panas_Gunung_Gede.jpg',
        description: 'Aliran air panas geothermal alami yang melintasi jalur pendakian. Harap berhati-hati karena jalur licin dan uap panas.',
      ),
      TrailPoint(
        id: 'kandang_batu',
        name: 'Kandang Batu',
        type: TrailPointType.shelter,
        latitude: -6.782,
        longitude: 107.015,
        elevation: 2250,
        distanceFromBasecamp: 5.5,
        estimatedTime: '3 jam 55 menit',
        photoUrl: 'https://images.unsplash.com/photo-1533240332313-0db49b459ad6?auto=format&fit=crop&w=800&q=80',
        description: 'Area lapang berbatu dengan sumber air bersih dekat shelter. Tempat rehat favorit sebelum tanjakan akhir.',
      ),
      TrailPoint(
        id: 'panca_weuleuh',
        name: 'Panca Weuleuh',
        type: TrailPointType.shelter,
        latitude: -6.783,
        longitude: 107.016,
        elevation: 2300,
        distanceFromBasecamp: 5.8,
        estimatedTime: '4 jam 5 menit',
        photoUrl: 'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?auto=format&fit=crop&w=800&q=80',
        description: 'Air terjun kecil pegunungan berair jernih dan sangat dingin di pinggir jalur pendakian.',
      ),
      TrailPoint(
        id: 'kandang_badak',
        name: 'Kandang Badak',
        type: TrailPointType.campingGround,
        latitude: -6.785,
        longitude: 107.018,
        elevation: 2406,
        distanceFromBasecamp: 6.5,
        estimatedTime: '5 jam',
        photoUrl: 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=800&q=80',
        description: 'Camping ground utama yang luas di ketinggian 2.406 mdpl dengan fasilitas sumber air melimpah dan shelter darurat. Titik persimpangan menuju Puncak Gede atau Puncak Pangrango. Sangat ideal untuk aklimatisasi sebelum summit attack.',
      ),
      TrailPoint(
        id: 'alun_alun',
        name: 'Alun-alun Surya Kencana',
        type: TrailPointType.campingGround,
        latitude: -6.787,
        longitude: 107.020,
        elevation: 2750,
        distanceFromBasecamp: 7.5,
        estimatedTime: '6 jam',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/be/Alun-alun_Suryakencana_Gunung_Gede.jpg/800px-Alun-alun_Suryakencana_Gunung_Gede.jpg',
        description: 'Hamparan sabana bunga Edelweiss (Anaphalis javanica) seluas 50 hektar di ketinggian 2.750 mdpl. Terdapat sumber air alami di sisi barat dan timur. Area mendirikan tenda favorit sebelum ke puncak.',
      ),
      TrailPoint(
        id: 'puncak_gede',
        name: 'Puncak Gede',
        type: TrailPointType.summit,
        latitude: -6.793,
        longitude: 107.028,
        elevation: 2958,
        distanceFromBasecamp: 8.5,
        estimatedTime: '7.5 jam',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/36/Kawah_Gunung_Gede.jpg/800px-Kawah_Gunung_Gede.jpg',
        description: 'Puncak tertinggi Gunung Gede (2.958 mdpl) dengan panorama kawah aktif (Kawah Ratu, Wadon, dan Lanang) serta Samudera Awan. Suhu udara dapat turun drastis di bawah 5°C disertai angin kencang.',
      ),
      TrailPoint(
        id: 'puncak_pangrango',
        name: 'Puncak Pangrango',
        type: TrailPointType.summit,
        latitude: -6.800,
        longitude: 107.035,
        elevation: 3019,
        distanceFromBasecamp: 11.0,
        estimatedTime: '11 jam',
        photoUrl: 'https://images.unsplash.com/photo-1454496522488-7a8e488e8606?auto=format&fit=crop&w=800&q=80',
        description: 'Puncak Gunung Pangrango (3.019 mdpl) serta Lembah Mandalawangi yang sunyi nan legendaris.',
      ),
    ];
  }

  List<TrailPoint> _gunungPutriPoints() {
    return [
      TrailPoint(
        id: 'basecamp',
        name: 'Basecamp Gunung Putri',
        type: TrailPointType.basecamp,
        latitude: -6.751,
        longitude: 107.012,
        elevation: 1500,
        distanceFromBasecamp: 0,
        estimatedTime: '0 menit',
        photoUrl: 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=800&q=80',
        description: 'Gerbang pendakian jalur Gunung Putri. Jalur terpendek namun langsung menanjak curam sejak titik awal.',
      ),
      TrailPoint(
        id: 'tanah_merah',
        name: 'Pos 1 Tanah Merah',
        type: TrailPointType.pos1,
        latitude: -6.756,
        longitude: 107.015,
        elevation: 1750,
        distanceFromBasecamp: 1.0,
        estimatedTime: '30 menit',
        photoUrl: 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=800&q=80',
        description: 'Pos pertama di area perkebunan dan hutan pinus dengan tanah merah khas pegunungan.',
      ),
      TrailPoint(
        id: 'legok_leunca',
        name: 'Pos 2 Legok Leunca',
        type: TrailPointType.pos2,
        latitude: -6.762,
        longitude: 107.018,
        elevation: 1900,
        distanceFromBasecamp: 2.0,
        estimatedTime: '1 jam',
        photoUrl: 'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=800&q=80',
        description: 'Dataran kecil di tengah hutan lebat untuk istirahat sejenak mengatur napas.',
      ),
      TrailPoint(
        id: 'buntut_lutung',
        name: 'Pos 3 Buntut Lutung',
        type: TrailPointType.pos3,
        latitude: -6.768,
        longitude: 107.020,
        elevation: 2250,
        distanceFromBasecamp: 3.5,
        estimatedTime: '2.5 jam',
        photoUrl: 'https://images.unsplash.com/photo-1513836279014-a89f7a76ae86?auto=format&fit=crop&w=800&q=80',
        description: 'Tanjakan akar pohon terjal dan menantang stamina pendaki di zona hutan pegunungan tinggi.',
      ),
      TrailPoint(
        id: 'lawang_saketeng',
        name: 'Pos 4 Lawang Saketeng',
        type: TrailPointType.pos4,
        latitude: -6.773,
        longitude: 107.021,
        elevation: 2450,
        distanceFromBasecamp: 4.5,
        estimatedTime: '4 jam',
        photoUrl: 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=800&q=80',
        description: 'Celah batu alami yang menjadi penanda masuk ke vegetasi hutan lumut sub-alpin.',
      ),
      TrailPoint(
        id: 'simpang_maleber',
        name: 'Pos 5 Simpang Maleber',
        type: TrailPointType.pos5,
        latitude: -6.778,
        longitude: 107.020,
        elevation: 2675,
        distanceFromBasecamp: 5.5,
        estimatedTime: '5.5 jam',
        photoUrl: 'https://images.unsplash.com/photo-1518173946687-a4c8a683392e?auto=format&fit=crop&w=800&q=80',
        description: 'Pos pemeriksaan terakhir sebelum turun sedikit menuju padang rumput Suryakencana.',
      ),
      TrailPoint(
        id: 'suryakencana_timur',
        name: 'Suryakencana Timur',
        type: TrailPointType.campingGround,
        latitude: -6.783,
        longitude: 107.022,
        elevation: 2750,
        distanceFromBasecamp: 6.5,
        estimatedTime: '6.5 jam',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/be/Alun-alun_Suryakencana_Gunung_Gede.jpg/800px-Alun-alun_Suryakencana_Gunung_Gede.jpg',
        description: 'Gerbang timur Alun-alun Suryakencana dengan sumber air jernih dan sabana Edelweiss.',
      ),
      TrailPoint(
        id: 'suryakencana_barat',
        name: 'Suryakencana Barat',
        type: TrailPointType.campingGround,
        latitude: -6.785,
        longitude: 107.020,
        elevation: 2750,
        distanceFromBasecamp: 6.8,
        estimatedTime: '6.5 jam',
        photoUrl: 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=800&q=80',
        description: 'Area camp Suryakencana bagian barat yang berdekatan dengan jalur naik menuju Puncak Gede.',
      ),
      TrailPoint(
        id: 'puncak_gede',
        name: 'Puncak Gede',
        type: TrailPointType.summit,
        latitude: -6.793,
        longitude: 107.028,
        elevation: 2958,
        distanceFromBasecamp: 7.5,
        estimatedTime: '7.5 jam',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/36/Kawah_Gunung_Gede.jpg/800px-Kawah_Gunung_Gede.jpg',
        description: 'Puncak Gede (2.958 mdpl). Pemandangan 360 derajat ke arah Gunung Pangrango dan kawah.',
      ),
    ];
  }

  List<TrailPoint> _selabintanaPoints() {
    return [
      TrailPoint(
        id: 'basecamp',
        name: 'Resort Selabintana',
        type: TrailPointType.basecamp,
        latitude: -6.820,
        longitude: 107.010,
        elevation: 1100,
        distanceFromBasecamp: 0,
        estimatedTime: '0 menit',
        photoUrl: 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=800&q=80',
        description: 'Gerbang pendakian jalur Selabintana dari Sukabumi. Titik lapor dan pemeriksaan logistik.',
      ),
      TrailPoint(
        id: 'citingar',
        name: 'Citingar',
        type: TrailPointType.shelter,
        latitude: -6.816,
        longitude: 107.009,
        elevation: 1300,
        distanceFromBasecamp: 1.5,
        estimatedTime: '40 menit',
        photoUrl: 'https://images.unsplash.com/photo-1511497584788-87676104235f?auto=format&fit=crop&w=800&q=80',
        description: 'Shelter awal melintasi hutan perawan yang masih sangat alami dan asri.',
      ),
      TrailPoint(
        id: 'cigeber',
        name: 'Cigeber',
        type: TrailPointType.shelter,
        latitude: -6.809,
        longitude: 107.012,
        elevation: 1800,
        distanceFromBasecamp: 4.0,
        estimatedTime: '3 jam',
        photoUrl: 'https://images.unsplash.com/photo-1448375240586-882707db888b?auto=format&fit=crop&w=800&q=80',
        description: 'Shelter di tengah hutan rimba Sukabumi dengan pepohonan besar berlumut tebal.',
      ),
      TrailPoint(
        id: 'cileutik',
        name: 'Cileutik',
        type: TrailPointType.shelter,
        latitude: -6.801,
        longitude: 107.016,
        elevation: 2350,
        distanceFromBasecamp: 7.0,
        estimatedTime: '6 jam',
        photoUrl: 'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?auto=format&fit=crop&w=800&q=80',
        description: 'Shelter dengan sungai pegunungan kecil. Waspada pacet (lintah hutan) saat musim basah.',
      ),
      TrailPoint(
        id: 'simpang_gumuruh',
        name: 'Simpang Gumuruh',
        type: TrailPointType.shelter,
        latitude: -6.795,
        longitude: 107.018,
        elevation: 2700,
        distanceFromBasecamp: 8.5,
        estimatedTime: '7 jam',
        photoUrl: 'https://images.unsplash.com/photo-1518173946687-a4c8a683392e?auto=format&fit=crop&w=800&q=80',
        description: 'Persimpangan hutan tinggi sebelum terbuka menuju lembah Suryakencana.',
      ),
      TrailPoint(
        id: 'suryakencana_barat',
        name: 'Suryakencana Barat',
        type: TrailPointType.campingGround,
        latitude: -6.785,
        longitude: 107.020,
        elevation: 2750,
        distanceFromBasecamp: 9.5,
        estimatedTime: '8.5 jam',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/be/Alun-alun_Suryakencana_Gunung_Gede.jpg/800px-Alun-alun_Suryakencana_Gunung_Gede.jpg',
        description: 'Padang edelweiss Suryakencana bagian barat. Tempat mendirikan tenda yang lapang.',
      ),
      TrailPoint(
        id: 'puncak_gede',
        name: 'Puncak Gede',
        type: TrailPointType.summit,
        latitude: -6.793,
        longitude: 107.028,
        elevation: 2958,
        distanceFromBasecamp: 11.0,
        estimatedTime: '10 jam',
        photoUrl: 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/36/Kawah_Gunung_Gede.jpg/800px-Kawah_Gunung_Gede.jpg',
        description: 'Puncak Gunung Gede (2.958 mdpl) setelah pendakian panjang melintasi jalur liar.',
      ),
    ];
  }
}

  void _logDebug(String msg) {
    debugPrint(msg);
  }
