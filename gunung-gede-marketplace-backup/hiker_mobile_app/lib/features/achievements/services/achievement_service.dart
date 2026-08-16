import '../models/achievement.dart';
import '../../trips/services/trip_database.dart';

class AchievementService {
  final TripDatabase _tripDb = TripDatabase();

  Future<List<Achievement>> checkAll() async {
    final trips = await _tripDb.getAllTrips();

    double totalDistance = 0;
    double maxAltitude = 0;
    final jalurSet = <String>{};

    for (final trip in trips) {
      totalDistance += trip.totalDistanceKm;
      if (trip.maxSpeedKmh > 0) {
        for (final pt in trip.path) {
          if (pt.altitude != null && pt.altitude! > maxAltitude) {
            maxAltitude = pt.altitude!;
          }
        }
      }
      final slug = trip.trailName.toLowerCase();
      if (slug.contains('cibodas')) jalurSet.add('cibodas');
      if (slug.contains('putri')) jalurSet.add('putri');
      if (slug.contains('selabintana')) jalurSet.add('selabintana');
    }

    return Achievement.all().map((a) {
      bool unlocked = false;
      switch (a.condition) {
        case AchievementCondition.totalTrips:
          unlocked = trips.length >= a.threshold;
        case AchievementCondition.totalDistance:
          unlocked = totalDistance >= a.threshold;
        case AchievementCondition.maxAltitude:
          unlocked = maxAltitude >= a.threshold;
        case AchievementCondition.hasJalurCibodas:
          unlocked = jalurSet.contains('cibodas');
        case AchievementCondition.hasJalurPutri:
          unlocked = jalurSet.contains('putri');
        case AchievementCondition.hasJalurSelabintana:
          unlocked = jalurSet.length >= 3;
      }
      return a.copyWith(isUnlocked: unlocked);
    }).toList();
  }
}
