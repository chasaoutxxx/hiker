import 'dart:io';
import 'dart:math';
import 'package:http/http.dart' as http;
import 'package:latlong2/latlong.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

class TileCacheService {
  static const String cacheFolder = 'map_tiles_cache';

  // Get local directory for cached tiles
  Future<String> getCacheDir() async {
    final appDir = await getApplicationDocumentsDirectory();
    final dir = Directory(p.join(appDir.path, cacheFolder));
    if (!await dir.exists()) {
      await dir.create(recursive: true);
    }
    return dir.path;
  }

  // Get indicator file path for completed download of a trail
  Future<File> _getCompletedIndicator(String trailSlug) async {
    final cacheDir = await getCacheDir();
    return File(p.join(cacheDir, '$trailSlug.completed'));
  }

  // Check if a trail has been downloaded offline
  Future<bool> isTrailDownloaded(String trailSlug) async {
    final file = await _getCompletedIndicator(trailSlug);
    return file.exists();
  }

  // Delete cache for a trail (if needed)
  Future<void> deleteTrailCache(String trailSlug) async {
    try {
      final file = await _getCompletedIndicator(trailSlug);
      if (await file.exists()) {
        await file.delete();
      }
      // Note: We don't delete shared tiles to avoid breaking other trail maps,
      // but we delete the marker indicating completed status.
    } catch (_) {}
  }

  // Convert LatLng to tile X and Y coordinates
  Point<int> _latLngToTile(double lat, double lng, int zoom) {
    final latRad = lat * pi / 180;
    final n = pow(2.0, zoom);
    final x = ((lng + 180) / 360 * n).floor();
    final y = ((1.0 - log(tan(latRad) + 1.0 / cos(latRad)) / pi) / 2.0 * n).floor();
    return Point(x, y);
  }

  // Download maps for a trail
  Future<void> downloadTrailMap({
    required String trailSlug,
    required List<LatLng> routePoints,
    required Function(double progress) onProgress,
  }) async {
    if (routePoints.isEmpty) {
      onProgress(1.0);
      return;
    }

    final cacheDir = await getCacheDir();
    final uniqueTiles = <String>{};
    final zoomLevels = [10, 11, 12, 13, 14, 15];

    // 1. Gather all unique tile coordinates (Z, X, Y) with a 3x3 neighbor grid
    for (final zoom in zoomLevels) {
      for (final pt in routePoints) {
        final centerTile = _latLngToTile(pt.latitude, pt.longitude, zoom);
        // Include center tile and its 8 neighbors (3x3 grid)
        for (int dx = -1; dx <= 1; dx++) {
          for (int dy = -1; dy <= 1; dy++) {
            final x = centerTile.x + dx;
            final y = centerTile.y + dy;
            uniqueTiles.add('$zoom/$x/$y');
          }
        }
      }
    }

    final tilesList = uniqueTiles.toList();
    final totalTiles = tilesList.length;
    int downloadedCount = 0;

    // 2. Download each unique tile
    // We can do standard HTTP requests. We download sequentially to avoid overloading the server.
    final client = http.Client();
    try {
      for (int i = 0; i < totalTiles; i++) {
        final tileKey = tilesList[i]; // Format: "z/x/y"
        final parts = tileKey.split('/');
        final z = parts[0];
        final x = parts[1];
        final y = parts[2];

        final localFilePath = p.join(cacheDir, z, x, '$y.png');
        final vecFilePath = p.join(cacheDir, 'vec', z, x, '$y.png');
        final file = File(localFilePath);
        final vecFile = File(vecFilePath);

        if (!await file.exists() && !await vecFile.exists()) {
          final subdomains = ['0', '1', '2', '3'];
          final s = subdomains[Random().nextInt(subdomains.length)];
          final url = 'https://mt$s.google.com/vt/lyrs=m&x=$x&y=$y&z=$z';
          try {
            final response = await client.get(Uri.parse(url), headers: {
              'User-Agent': 'GedeBooking/1.0.0 (com.gedebooking.hiker)',
            });

            if (response.statusCode == 200) {
              await file.parent.create(recursive: true);
              await file.writeAsBytes(response.bodyBytes);
              await vecFile.parent.create(recursive: true);
              await vecFile.writeAsBytes(response.bodyBytes);
            }
          } catch (_) {
            // Ignore single tile failures, continue downloading others
          }
        }

        downloadedCount++;
        // Update progress periodically (every 5 tiles or at the end)
        if (downloadedCount % 5 == 0 || downloadedCount == totalTiles) {
          onProgress(downloadedCount / totalTiles);
        }
      }

      // 3. Mark trail as completely downloaded
      final indicator = await _getCompletedIndicator(trailSlug);
      await indicator.create(recursive: true);
    } finally {
      client.close();
    }
  }
}
