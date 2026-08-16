import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart' as latlong2;
import '../models/trip_record.dart';
import 'trip_database.dart';

enum RecordingState { idle, recording, paused }

class TripRecordingService extends ChangeNotifier {
  static final TripRecordingService _instance = TripRecordingService._internal();
  factory TripRecordingService() => _instance;
  TripRecordingService._internal();

  RecordingState _state = RecordingState.idle;
  RecordingState get state => _state;
  bool get isRecording => _state == RecordingState.recording;
  bool get isPaused => _state == RecordingState.paused;

  StreamSubscription<Position>? _subscription;
  Timer? _clockTimer;

  DateTime? _startTime;
  Duration _pausedDuration = Duration.zero;
  Duration _elapsed = Duration.zero;
  Duration get elapsed => _elapsed;

  final List<TrackPoint> _path = [];
  List<TrackPoint> get path => List.unmodifiable(_path);
  List<latlong2.LatLng> get pathLatLngs =>
      _path.map((p) => latlong2.LatLng(p.latitude, p.longitude)).toList();

  double _totalDistanceKm = 0;
  double get totalDistanceKm => _totalDistanceKm;

  double _currentSpeedKmh = 0;
  double get currentSpeedKmh => _currentSpeedKmh;

  double _maxSpeedKmh = 0;
  double get maxSpeedKmh => _maxSpeedKmh;

  double _currentAltitude = 0;
  double get currentAltitude => _currentAltitude;

  double _elevationGain = 0;
  double get elevationGain => _elevationGain;

  double _elevationLoss = 0;
  double get elevationLoss => _elevationLoss;

  double _prevAltitude = 0;
  bool _hasPrevAltitude = false;

  latlong2.LatLng? _currentLocation;
  latlong2.LatLng? get currentLocation => _currentLocation;

  Future<bool> checkGps() async {
    final enabled = await Geolocator.isLocationServiceEnabled();
    if (!enabled) return false;

    var perm = await Geolocator.checkPermission();
    if (perm == LocationPermission.denied) {
      perm = await Geolocator.requestPermission();
      if (perm == LocationPermission.denied) return false;
    }
    if (perm == LocationPermission.deniedForever) return false;
    return true;
  }

  Future<void> fetchCurrentLocation() async {
    if (!await checkGps()) return;
    try {
      final pos = await Geolocator.getCurrentPosition(
        desiredAccuracy: LocationAccuracy.high,
        timeLimit: const Duration(seconds: 10),
      );
      _currentLocation = latlong2.LatLng(pos.latitude, pos.longitude);
      notifyListeners();
    } catch (_) {}
  }

  Future<void> startRecording() async {
    if (_state != RecordingState.idle) return;
    if (!await checkGps()) return;

    _startTime = DateTime.now();
    _pausedDuration = Duration.zero;
    _elapsed = Duration.zero;
    _path.clear();
    _totalDistanceKm = 0;
    _maxSpeedKmh = 0;
    _currentAltitude = 0;
    _elevationGain = 0;
    _elevationLoss = 0;
    _hasPrevAltitude = false;

    _state = RecordingState.recording;
    notifyListeners();

    _clockTimer?.cancel();
    _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (_state == RecordingState.recording && _startTime != null) {
        _elapsed = DateTime.now().difference(_startTime!) - _pausedDuration;
        notifyListeners();
      }
    });

    late final LocationSettings locationSettings;
    if (defaultTargetPlatform == TargetPlatform.android) {
      locationSettings = AndroidSettings(
        accuracy: LocationAccuracy.high,
        distanceFilter: 3,
        forceLocationManager: false,
        intervalDuration: const Duration(seconds: 2),
        foregroundNotificationConfig: const ForegroundNotificationConfig(
          notificationTitle: 'Perekaman Pendakian Aktif',
          notificationText: 'Gede Booking sedang melacak posisi trek pendakian Anda...',
          notificationIcon: AndroidResource(name: 'ic_launcher'),
          enableWakeLock: true,
        ),
      );
    } else if (defaultTargetPlatform == TargetPlatform.iOS || defaultTargetPlatform == TargetPlatform.macOS) {
      locationSettings = AppleSettings(
        accuracy: LocationAccuracy.high,
        activityType: ActivityType.fitness,
        distanceFilter: 3,
        pauseLocationUpdatesAutomatically: false,
      );
    } else {
      locationSettings = const LocationSettings(
        accuracy: LocationAccuracy.high,
        distanceFilter: 3,
      );
    }

    _subscription?.cancel();
    _subscription = Geolocator.getPositionStream(locationSettings: locationSettings).listen((pos) {
      if (_state != RecordingState.recording) return;

      final point = TrackPoint(
        latitude: pos.latitude,
        longitude: pos.longitude,
        altitude: pos.altitude,
        accuracy: pos.accuracy,
        timestamp: DateTime.now(),
      );

      _currentLocation = latlong2.LatLng(pos.latitude, pos.longitude);

      if (_path.isNotEmpty) {
        final last = _path.last;
        final d = latlong2.Distance().as(
          latlong2.LengthUnit.Kilometer,
          latlong2.LatLng(last.latitude, last.longitude),
          latlong2.LatLng(point.latitude, point.longitude),
        );
        if (d > 0.001) _totalDistanceKm += d;
      }

      _currentSpeedKmh = pos.speed * 3.6;
      if (_currentSpeedKmh > _maxSpeedKmh) _maxSpeedKmh = _currentSpeedKmh;

      _currentAltitude = pos.altitude;
      if (_hasPrevAltitude) {
        final diff = _currentAltitude - _prevAltitude;
        if (diff > 2) _elevationGain += diff;
        if (diff < -2) _elevationLoss += diff.abs();
      }
      _prevAltitude = _currentAltitude;
      _hasPrevAltitude = true;

      _path.add(point);
      notifyListeners();
    });
  }

  void pauseRecording() {
    if (_state == RecordingState.recording) {
      _state = RecordingState.paused;
      notifyListeners();
    }
  }

  void resumeRecording() {
    if (_state == RecordingState.paused) {
      _state = RecordingState.recording;
      notifyListeners();
    }
  }

  Future<void> stopRecording({String trailName = 'Pendakian Gunung Gede'}) async {
    _subscription?.cancel();
    _clockTimer?.cancel();
    _subscription = null;
    _clockTimer = null;

    if (_path.length > 1) {
      final trip = TripRecord(
        trailName: trailName,
        startTime: _startTime ?? DateTime.now(),
        endTime: DateTime.now(),
        totalDistanceKm: _totalDistanceKm,
        elevationGain: _elevationGain,
        elevationLoss: _elevationLoss,
        avgSpeedKmh: _elapsed.inSeconds > 0
            ? (_totalDistanceKm / (_elapsed.inSeconds / 3600))
            : 0,
        maxSpeedKmh: _maxSpeedKmh,
        path: List.from(_path),
      );
      await TripDatabase().insertTrip(trip);
    }

    _state = RecordingState.idle;
    notifyListeners();
  }
}
