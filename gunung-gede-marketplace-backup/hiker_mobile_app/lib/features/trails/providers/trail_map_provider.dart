import 'dart:async';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import '../models/trail_point.dart';
import '../models/trail_route.dart';
import '../models/trail_detail.dart';
import '../services/trail_map_service.dart';
import '../services/tile_cache_service.dart';

final trailMapServiceProvider = Provider<TrailMapService>((ref) {
  return TrailMapService();
});

class TrailMapState {
  final AsyncValue<TrailDetail?> trailDetail;
  final AsyncValue<List<TrailPoint>> trailPoints;
  final AsyncValue<TrailRoute?> trailRoute;
  final TrailPoint? selectedPoint;
  final LatLng? userLocation;
  final MapController mapController;
  final bool isLoading;
  
  // Offline Map properties
  final double downloadProgress;
  final bool isDownloading;
  final bool isDownloaded;
  final String? cacheDir;
  final bool isSatelliteMode;

  const TrailMapState({
    this.trailDetail = const AsyncData(null),
    this.trailPoints = const AsyncData([]),
    this.trailRoute = const AsyncData(null),
    this.selectedPoint,
    this.userLocation,
    required this.mapController,
    this.isLoading = false,
    this.downloadProgress = 0.0,
    this.isDownloading = false,
    this.isDownloaded = false,
    this.cacheDir,
    this.isSatelliteMode = false,
  });

  TrailMapState copyWith({
    AsyncValue<TrailDetail?>? trailDetail,
    AsyncValue<List<TrailPoint>>? trailPoints,
    AsyncValue<TrailRoute?>? trailRoute,
    TrailPoint? selectedPoint,
    LatLng? userLocation,
    MapController? mapController,
    bool? isLoading,
    double? downloadProgress,
    bool? isDownloading,
    bool? isDownloaded,
    String? cacheDir,
    bool? isSatelliteMode,
    bool clearSelected = false,
  }) {
    return TrailMapState(
      trailDetail: trailDetail ?? this.trailDetail,
      trailPoints: trailPoints ?? this.trailPoints,
      trailRoute: trailRoute ?? this.trailRoute,
      selectedPoint: clearSelected ? null : (selectedPoint ?? this.selectedPoint),
      userLocation: userLocation ?? this.userLocation,
      mapController: mapController ?? this.mapController,
      isLoading: isLoading ?? this.isLoading,
      downloadProgress: downloadProgress ?? this.downloadProgress,
      isDownloading: isDownloading ?? this.isDownloading,
      isDownloaded: isDownloaded ?? this.isDownloaded,
      cacheDir: cacheDir ?? this.cacheDir,
      isSatelliteMode: isSatelliteMode ?? this.isSatelliteMode,
    );
  }
}

class TrailMapNotifier extends StateNotifier<TrailMapState> {
  final TrailMapService _service;
  final TileCacheService _cacheService = TileCacheService();
  StreamSubscription<Position>? _locationSubscription;
  Timer? _apiTrackingTimer;
  bool _disposed = false;

  TrailMapNotifier(this._service)
      : super(TrailMapState(mapController: MapController()));

  Future<void> loadTrail(String slug) async {
    // Initial check of offline download status
    await checkOfflineStatus(slug);

    // 1. Load from local cache immediately (instant)
    final detail = await _service.getCachedTrailDetail(slug);
    final points = await _service.getCachedTrailPoints(slug);
    final route = await _service.getCachedTrailRoute(slug);

    state = state.copyWith(
      trailDetail: AsyncData(detail),
      trailPoints: AsyncData(points),
      trailRoute: AsyncData(route),
      isLoading: false, // Set to false immediately so the map renders!
    );

    if (points.isNotEmpty) {
      final center = LatLng(points.first.latitude, points.first.longitude);
      try {
        state.mapController.move(center, 13.0);
      } catch (_) {}
    }

    // 2. Silently fetch from network in the background to revalidate cache
    _revalidateTrailData(slug);
  }

  Future<void> _revalidateTrailData(String slug) async {
    try {
      final results = await Future.wait([
        _service.fetchTrailDetailFromNetwork(slug),
        _service.fetchTrailPointsFromNetwork(slug),
        _service.fetchTrailRouteFromNetwork(slug),
      ]);

      if (!mounted) return;

      final detail = results[0] as TrailDetail?;
      final points = results[1] as List<TrailPoint>?;
      final route = results[2] as TrailRoute?;

      if (mounted) {
        state = state.copyWith(
          trailDetail: detail != null ? AsyncData(detail) : state.trailDetail,
          trailPoints: points != null && points.isNotEmpty ? AsyncData(points) : state.trailPoints,
          trailRoute: route != null ? AsyncData(route) : state.trailRoute,
        );
      }
    } catch (_) {}
  }

  // Check map download status
  Future<void> checkOfflineStatus(String slug) async {
    final dir = await _cacheService.getCacheDir();
    final downloaded = await _cacheService.isTrailDownloaded(slug);
    state = state.copyWith(
      cacheDir: dir,
      isDownloaded: downloaded,
    );
  }

  // Pre-download tiles for the trail route
  Future<void> downloadOfflineMap(String slug) async {
    final route = state.trailRoute.valueOrNull;
    if (route == null || route.points.isEmpty) return;

    state = state.copyWith(
      isDownloading: true,
      downloadProgress: 0.0,
    );

    try {
      await _cacheService.downloadTrailMap(
        trailSlug: slug,
        routePoints: route.points,
        onProgress: (progress) {
          state = state.copyWith(downloadProgress: progress);
        },
      );
      state = state.copyWith(
        isDownloading: false,
        isDownloaded: true,
        downloadProgress: 1.0,
      );
    } catch (_) {
      state = state.copyWith(
        isDownloading: false,
      );
    }
  }

  // Start real-time GPS tracking
  Future<void> startLocationTracking() async {
    try {
      bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) return;

      LocationPermission permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
        if (permission == LocationPermission.denied) return;
      }

      if (permission == LocationPermission.deniedForever) return;

      // Get initial position
      final initialPosition = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
      );
      final latLng = LatLng(initialPosition.latitude, initialPosition.longitude);
      state = state.copyWith(userLocation: latLng);

      // Subscribe to real-time coordinate updates
      await _locationSubscription?.cancel();
      _locationSubscription = Geolocator.getPositionStream(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          distanceFilter: 5,
        ),
      ).listen((position) {
        final currentLatLng = LatLng(position.latitude, position.longitude);
        updateUserLocation(currentLatLng);
      });
    } catch (_) {}
  }

  void stopLocationTracking() {
    _locationSubscription?.cancel();
    _locationSubscription = null;
    _apiTrackingTimer?.cancel();
    _apiTrackingTimer = null;
  }

  Future<void> startHikerLocationTracking({
    required String bookingUuid,
    required dynamic api,
  }) async {
    // Stop local device geolocation tracking
    stopLocationTracking();

    // Fetch once immediately
    await _fetchHikerLocation(bookingUuid, api);

    // Periodically fetch every 15 seconds
    _apiTrackingTimer?.cancel();
    _apiTrackingTimer = Timer.periodic(const Duration(seconds: 15), (_) async {
      await _fetchHikerLocation(bookingUuid, api);
    });
  }

  Future<void> _fetchHikerLocation(String bookingUuid, dynamic api) async {
    try {
      final data = await api.fetchTracking(bookingUuid);
      if (data != null) {
        final points = data['points'] as List?;
        if (points != null && points.isNotEmpty) {
          final lastPt = points.last;
          final lat = double.tryParse(lastPt['lat']?.toString() ?? '');
          final lng = double.tryParse(lastPt['lng']?.toString() ?? '');
          if (lat != null && lng != null) {
            final latLng = LatLng(lat, lng);
            updateUserLocation(latLng);
            
            // Auto-pan/animate map to the hiker's location
            state.mapController.move(latLng, state.mapController.camera.zoom);
          }
        }
      }
    } catch (_) {}
  }

  // Send GPS data to Laravel API every 30 seconds when inside the map screen
  Future<void> startApiTracking({
    required String bookingUuid,
    required dynamic api,
  }) async {
    // Reuse the existing position stream — just forward it to the API
    await _locationSubscription?.cancel();
    _locationSubscription = Geolocator.getPositionStream(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.high,
        distanceFilter: 10, // Only send if moved ≥10m
      ),
    ).listen((position) async {
      final currentLatLng = LatLng(position.latitude, position.longitude);
      updateUserLocation(currentLatLng);
      try {
        await api.sendLocation(
          bookingUuid: bookingUuid,
          latitude: position.latitude,
          longitude: position.longitude,
          altitude: position.altitude,
          speed: position.speed,
        );
      } catch (_) {}
    });
  }

  void selectPoint(TrailPoint? point) {
    state = state.copyWith(selectedPoint: point, clearSelected: point == null);
    if (point != null) {
      state.mapController.move(LatLng(point.latitude, point.longitude), 15.0);
    }
  }

  void updateUserLocation(LatLng location) {
    // 🔒 Jangan set state setelah provider dibuang — event lokasi yang masih
    // tertunda bisa sampai setelah dispose dan memicu crash.
    if (_disposed) return;
    state = state.copyWith(userLocation: location);
  }

  void toggleSatelliteMode() {
    state = state.copyWith(isSatelliteMode: !state.isSatelliteMode);
  }

  void zoomIn() {
    final zoom = state.mapController.camera.zoom + 1;
    state.mapController.move(state.mapController.camera.center, zoom);
  }

  void zoomOut() {
    final zoom = state.mapController.camera.zoom - 1;
    state.mapController.move(state.mapController.camera.center, zoom);
  }

  void centerOnLocation() {
    final location = state.userLocation;
    if (location != null) {
      state.mapController.move(location, 15.0);
    } else if (state.trailPoints.valueOrNull != null &&
        state.trailPoints.valueOrNull!.isNotEmpty) {
      final first = state.trailPoints.valueOrNull!.first;
      state.mapController.move(LatLng(first.latitude, first.longitude), 14.0);
    }
  }

  void resetNorth() {
    state.mapController.rotate(0.0);
    centerOnLocation();
  }

  @override
  void dispose() {
    // 🔒 Batal subscription & timer saat provider dibuang (layar peta ditutup),
    // supaya event lokasi tidak lagi memanggil updateUserLocation pada element
    // yang sudah defunct (menyebabkan crash '_lifecycleState != defunct').
    _disposed = true;
    _locationSubscription?.cancel();
    _locationSubscription = null;
    _apiTrackingTimer?.cancel();
    _apiTrackingTimer = null;
    super.dispose();
  }
}

final trailMapProvider =
    StateNotifierProvider.autoDispose<TrailMapNotifier, TrailMapState>((ref) {
  final service = ref.watch(trailMapServiceProvider);
  return TrailMapNotifier(service);
});
