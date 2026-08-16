import 'package:path/path.dart';
import 'package:sqflite/sqflite.dart';
import '../models/trip_record.dart';

class TripDatabase {
  static final TripDatabase _instance = TripDatabase._internal();
  factory TripDatabase() => _instance;
  TripDatabase._internal();

  Database? _database;

  Future<Database> get database async {
    if (_database != null) return _database!;
    _database = await _initDb();
    return _database!;
  }

  Future<Database> _initDb() async {
    final dbPath = await getDatabasesPath();
    final path = join(dbPath, 'trips.db');
    return openDatabase(
      path,
      version: 1,
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE trips (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            trail_name TEXT NOT NULL DEFAULT 'Pendakian Gunung Gede',
            start_time TEXT NOT NULL,
            end_time TEXT,
            total_distance_km REAL NOT NULL DEFAULT 0,
            elevation_gain REAL NOT NULL DEFAULT 0,
            elevation_loss REAL NOT NULL DEFAULT 0,
            avg_speed_kmh REAL NOT NULL DEFAULT 0,
            max_speed_kmh REAL NOT NULL DEFAULT 0,
            path_json TEXT NOT NULL DEFAULT '[]'
          )
        ''');
      },
    );
  }

  Future<int> insertTrip(TripRecord trip) async {
    final db = await database;
    return db.insert('trips', trip.toMap());
  }

  Future<List<TripRecord>> getAllTrips() async {
    final db = await database;
    final maps = await db.query('trips', orderBy: 'start_time DESC');
    return maps.map((m) => TripRecord.fromMap(m)).toList();
  }

  Future<TripRecord?> getTrip(int id) async {
    final db = await database;
    final maps = await db.query('trips', where: 'id = ?', whereArgs: [id]);
    if (maps.isEmpty) return null;
    return TripRecord.fromMap(maps.first);
  }

  Future<int> deleteTrip(int id) async {
    final db = await database;
    return db.delete('trips', where: 'id = ?', whereArgs: [id]);
  }

  Future<void> deleteAll() async {
    final db = await database;
    await db.delete('trips');
  }

  Future<int> getTripCount() async {
    final db = await database;
    final result = await db.rawQuery('SELECT COUNT(*) as count FROM trips');
    return Sqflite.firstIntValue(result) ?? 0;
  }
}
