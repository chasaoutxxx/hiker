import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:latlong2/latlong.dart';
import '../providers/trail_map_provider.dart';
import 'trail_marker.dart';
import 'cached_tile_provider.dart';

class TrailMapWidget extends ConsumerWidget {
  const TrailMapWidget({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(trailMapProvider);
    final points = state.trailPoints.valueOrNull ?? [];
    final route = state.trailRoute.valueOrNull;

    // Cluster calculation: group points within ~0.003 (~300m) threshold
    final markers = <Marker>[];
    final distanceCalc = const Distance();
    final List<List<dynamic>> clusters = [];

    for (final pt in points) {
      bool addedToCluster = false;
      final ptLatLng = LatLng(pt.latitude, pt.longitude);

      for (final cluster in clusters) {
        final clusterPt = cluster.first as LatLng;
        final distMeters = distanceCalc.as(LengthUnit.Meter, ptLatLng, clusterPt);

        // If distance is less than 150 meters, add to existing cluster
        if (distMeters < 150) {
          cluster.add(pt);
          addedToCluster = true;
          break;
        }
      }

      if (!addedToCluster) {
        clusters.add([ptLatLng, pt]);
      }
    }

    for (final cluster in clusters) {
      final pts = cluster.sublist(1).cast<dynamic>();

      if (pts.length == 1) {
        final point = pts.first;
        final isSelected = state.selectedPoint?.id == point.id;
        markers.add(
          TrailMarkerWidget(
            point: point,
            isSelected: isSelected,
            onTap: () {
              ref.read(trailMapProvider.notifier).selectPoint(point);
            },
          ).toMarker(),
        );
      } else {
        // Render Cluster Marker
        final centerLatLng = cluster.first as LatLng;
        final hasSelectedInCluster = pts.any((p) => state.selectedPoint?.id == p.id);

        markers.add(
          Marker(
            point: centerLatLng,
            width: 44,
            height: 44,
            child: GestureDetector(
              onTap: () {
                final currentZoom = state.mapController.camera.zoom;
                state.mapController.move(centerLatLng, currentZoom + 1.8);
              },
              child: Container(
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [Color(0xFF012D1D), Color(0xFF0D9488)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  shape: BoxShape.circle,
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.25),
                      blurRadius: 6,
                      offset: const Offset(0, 2),
                    ),
                  ],
                  border: Border.all(
                    color: hasSelectedInCluster ? const Color(0xFF10B981) : Colors.white,
                    width: 2.0,
                  ),
                ),
                child: Center(
                  child: Text(
                    '${pts.length}',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 13,
                      fontWeight: FontWeight.w900,
                    ),
                  ),
                ),
              ),
            ),
          ),
        );
      }
    }

    if (state.userLocation != null) {
      markers.add(
        Marker(
          point: state.userLocation!,
          width: 40,
          height: 40,
          child: Container(
            padding: const EdgeInsets.all(2.5),
            decoration: BoxDecoration(
              color: const Color(0xFF012D1D),
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.35),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
              border: Border.all(
                color: const Color(0xFF059669),
                width: 2.0,
              ),
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(100),
              child: Image.asset(
                'assets/app_icon.png',
                fit: BoxFit.cover,
              ),
            ),
          ),
        ),
      );
    }

    return FlutterMap(
      mapController: state.mapController,
      options: MapOptions(
        initialCenter: points.isNotEmpty
            ? LatLng(points.first.latitude, points.first.longitude)
            : const LatLng(-6.757, 106.996),
        initialZoom: 13.0,
        minZoom: 10.0,
        maxZoom: 18.0,
        interactionOptions: const InteractionOptions(
          flags: InteractiveFlag.all,
        ),
        onTap: (tapPos, latLng) {
          ref.read(trailMapProvider.notifier).selectPoint(null);
        },
      ),
      children: [
        TileLayer(
          urlTemplate: state.isSatelliteMode
              ? 'https://mt{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'
              : 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
          subdomains: const ['0', '1', '2', '3'],
          maxNativeZoom: 18,
          userAgentPackageName: 'com.gedebooking.hiker',
          tileProvider: state.cacheDir != null
              ? CachedTileProvider(cacheDir: state.cacheDir!)
              : NetworkTileProvider(),
        ),
        if (route != null)
          PolylineLayer(
            polylines: [
              Polyline(
                points: route.points,
                color: const Color(0xFF16A34A),
                strokeWidth: 4.0,
                borderColor: const Color(0xFF012D1D),
                borderStrokeWidth: 1.0,
              ),
            ],
          ),
        MarkerLayer(
          markers: markers,
        ),
      ],
    );
  }
}
