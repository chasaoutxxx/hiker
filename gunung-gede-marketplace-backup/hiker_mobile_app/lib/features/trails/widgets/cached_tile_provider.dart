import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:path/path.dart' as p;
import 'package:http/http.dart' as http;

class CachedTileProvider extends TileProvider {
  final String cacheDir;

  CachedTileProvider({required this.cacheDir});

  @override
  ImageProvider getImage(TileCoordinates coordinates, TileLayer options) {
    final url = getTileUrl(coordinates, options);
    final isSat = url.contains('lyrs=y') || url.contains('lyrs=s') || url.contains('sat');
    final prefix = isSat ? 'sat' : 'vec';
    
    // 1. Check Path structure: <cacheDir>/<prefix>/<z>/<x>/<y>.png
    final localPath = p.join(
      cacheDir,
      prefix,
      coordinates.z.toString(),
      coordinates.x.toString(),
      '${coordinates.y}.png',
    );

    final file = File(localPath);
    if (file.existsSync()) {
      return FileImage(file);
    }

    // 2. Fallback Path structure: <cacheDir>/<z>/<x>/<y>.png (direct tiles)
    final directPath = p.join(
      cacheDir,
      coordinates.z.toString(),
      coordinates.x.toString(),
      '${coordinates.y}.png',
    );

    final directFile = File(directPath);
    if (directFile.existsSync()) {
      return FileImage(directFile);
    }

    // 3. Tile not found locally -> kick off background download for future offline use
    _downloadAndSaveTile(url, file);
    return NetworkImage(url);
  }

  Future<void> _downloadAndSaveTile(String url, File file) async {
    try {
      final response = await http.get(Uri.parse(url), headers: {
        'User-Agent': 'GedeBooking/1.0.0 (com.gedebooking.hiker)',
      });
      if (response.statusCode == 200) {
        if (!await file.exists()) {
          await file.parent.create(recursive: true);
          await file.writeAsBytes(response.bodyBytes);
        }
      }
    } catch (_) {
      // Catch background network/disk failures silently
    }
  }
}
