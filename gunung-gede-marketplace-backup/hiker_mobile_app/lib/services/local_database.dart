import 'dart:convert';
import 'dart:io';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:sqflite/sqflite.dart';

class LocalDatabaseService {
  LocalDatabaseService._privateConstructor();
  static final LocalDatabaseService instance =
      LocalDatabaseService._privateConstructor();

  Database? _database;

  Future<Database> get database async {
    if (_database != null) return _database!;
    _database = await _initDatabase();
    return _database!;
  }

  Future<Database> _initDatabase() async {
    final Directory docsDir = await getApplicationDocumentsDirectory();
    final path = p.join(docsDir.path, 'hiker_local_cache.db');
    return await openDatabase(
      path,
      version: 7,
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE article_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE notification_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE basecamp_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE ticket_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE profile_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE trail_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE logistics_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE checklist_cache (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE unsynced_tracking (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_uuid TEXT NOT NULL,
            latitude REAL NOT NULL,
            longitude REAL NOT NULL,
            altitude REAL,
            speed REAL,
            timestamp TEXT NOT NULL
          )
        ''');
      },
      onUpgrade: (db, oldVersion, newVersion) async {
        if (oldVersion < 2) {
          await db.execute('''
            CREATE TABLE IF NOT EXISTS notification_cache (
              cache_key TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              updated_at TEXT NOT NULL
            )
          ''');
        }
        if (oldVersion < 3) {
          await db.execute('''
            CREATE TABLE IF NOT EXISTS basecamp_cache (
              cache_key TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              updated_at TEXT NOT NULL
            )
          ''');
          await db.execute('''
            CREATE TABLE IF NOT EXISTS ticket_cache (
              cache_key TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              updated_at TEXT NOT NULL
            )
          ''');
          await db.execute('''
            CREATE TABLE IF NOT EXISTS profile_cache (
              cache_key TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              updated_at TEXT NOT NULL
            )
          ''');
        }
        if (oldVersion < 4) {
          await db.execute('''
            CREATE TABLE IF NOT EXISTS trail_cache (
              cache_key TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              updated_at TEXT NOT NULL
            )
          ''');
        }
        if (oldVersion < 5) {
          await db.execute('''
            CREATE TABLE IF NOT EXISTS unsynced_tracking (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              booking_uuid TEXT NOT NULL,
              latitude REAL NOT NULL,
              longitude REAL NOT NULL,
              altitude REAL,
              speed REAL,
              timestamp TEXT NOT NULL
            )
          ''');
        }
        if (oldVersion < 6) {
          await db.execute('''
            CREATE TABLE IF NOT EXISTS logistics_cache (
              cache_key TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              updated_at TEXT NOT NULL
            )
          ''');
        }
        if (oldVersion < 7) {
          await db.execute('''
            CREATE TABLE IF NOT EXISTS checklist_cache (
              cache_key TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              updated_at TEXT NOT NULL
            )
          ''');
        }
      },
    );
  }

  Future<void> init() async {
    await database;
  }

  // ── Trails Cache ──
  Future<void> saveTrails(List<dynamic> trails) async {
    final db = await database;
    final payload = jsonEncode(trails);
    await db.insert('trail_cache', {
      'cache_key': 'trails',
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<dynamic>> getTrails() async {
    final db = await database;
    final rows = await db.query(
      'trail_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: ['trails'],
      limit: 1,
    );
    if (rows.isEmpty) return [];
    final payload = rows.first['payload'] as String;
    final decoded = jsonDecode(payload);
    return decoded is List ? decoded : [];
  }

  // ── Articles Cache ──
  Future<void> saveArticles(List<dynamic> articles) async {
    final db = await database;
    final payload = jsonEncode(articles);
    await db.insert('article_cache', {
      'cache_key': 'articles',
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<dynamic>> getArticles() async {
    final db = await database;
    final rows = await db.query(
      'article_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: ['articles'],
      limit: 1,
    );
    if (rows.isEmpty) return [];
    final payload = rows.first['payload'] as String;
    final decoded = jsonDecode(payload);
    return decoded is List ? decoded : [];
  }

  // ── Notifications Cache ──
  Future<void> saveNotifications(List<dynamic> notifications) async {
    final db = await database;
    final payload = jsonEncode(notifications);
    await db.insert('notification_cache', {
      'cache_key': 'notifications',
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<dynamic>> getNotifications() async {
    final db = await database;
    final rows = await db.query(
      'notification_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: ['notifications'],
      limit: 1,
    );
    if (rows.isEmpty) return [];
    final payload = rows.first['payload'] as String;
    final decoded = jsonDecode(payload);
    return decoded is List ? decoded : [];
  }

  // ── Basecamps Cache ──
  Future<void> saveBasecamps(List<dynamic> basecamps) async {
    final db = await database;
    final payload = jsonEncode(basecamps);
    await db.insert('basecamp_cache', {
      'cache_key': 'basecamps',
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<dynamic>> getBasecamps() async {
    final db = await database;
    final rows = await db.query(
      'basecamp_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: ['basecamps'],
      limit: 1,
    );
    if (rows.isEmpty) return [];
    final payload = rows.first['payload'] as String;
    final decoded = jsonDecode(payload);
    return decoded is List ? decoded : [];
  }

  // ── Tickets & Bookings Offline Cache ──
  Future<void> saveMyTickets(List<dynamic> tickets) async {
    final db = await database;
    final payload = jsonEncode(tickets);
    await db.insert('ticket_cache', {
      'cache_key': 'my_tickets',
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<dynamic>> getMyTickets() async {
    final db = await database;
    final rows = await db.query(
      'ticket_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: ['my_tickets'],
      limit: 1,
    );
    if (rows.isEmpty) return [];
    final payload = rows.first['payload'] as String;
    final decoded = jsonDecode(payload);
    return decoded is List ? decoded : [];
  }

  // ── Hiker Profile Offline Cache ──
  Future<void> saveProfile(Map<String, dynamic> profile) async {
    final db = await database;
    final payload = jsonEncode(profile);
    await db.insert('profile_cache', {
      'cache_key': 'user_profile',
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<Map<String, dynamic>?> getProfile() async {
    final db = await database;
    final rows = await db.query(
      'profile_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: ['user_profile'],
      limit: 1,
    );
    if (rows.isEmpty) return null;
    final payload = rows.first['payload'] as String;
    final decoded = jsonDecode(payload);
    return decoded is Map<String, dynamic> ? decoded : null;
  }

  Future<void> clearProfile() async {
    final db = await database;
    await db.delete(
      'profile_cache',
      where: 'cache_key = ?',
      whereArgs: ['user_profile'],
    );
  }

  // ── Unsynced Tracking ──
  Future<void> saveUnsyncedLocation(Map<String, dynamic> data) async {
    final db = await database;
    await db.insert('unsynced_tracking', {
      'booking_uuid': data['booking_uuid'],
      'latitude': data['latitude'],
      'longitude': data['longitude'],
      'altitude': data['altitude'],
      'speed': data['speed'],
      'timestamp': DateTime.now().toIso8601String(),
    });
  }

  Future<List<Map<String, dynamic>>> getUnsyncedLocations() async {
    final db = await database;
    return await db.query('unsynced_tracking', orderBy: 'timestamp ASC');
  }

  Future<void> deleteUnsyncedLocation(int id) async {
    final db = await database;
    await db.delete('unsynced_tracking', where: 'id = ?', whereArgs: [id]);
  }

  // ── Logistics Cache ──
  Future<void> saveLogistics(String key, Map<String, dynamic> data) async {
    final db = await database;
    final payload = jsonEncode(data);
    await db.insert('logistics_cache', {
      'cache_key': key,
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<Map<String, dynamic>?> getLogistics(String key) async {
    final db = await database;
    final rows = await db.query(
      'logistics_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: [key],
      limit: 1,
    );
    if (rows.isEmpty) return null;
    final payload = rows.first['payload'] as String;
    return jsonDecode(payload) as Map<String, dynamic>?;
  }

  // ── Checklist Cache ──
  Future<void> saveChecklist(String key, List<String> checkedItems) async {
    final db = await database;
    final payload = jsonEncode(checkedItems);
    await db.insert('checklist_cache', {
      'cache_key': key,
      'payload': payload,
      'updated_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<String>> getChecklist(String key) async {
    final db = await database;
    final rows = await db.query(
      'checklist_cache',
      columns: ['payload'],
      where: 'cache_key = ?',
      whereArgs: [key],
      limit: 1,
    );
    if (rows.isEmpty) return [];
    final payload = rows.first['payload'] as String;
    final decoded = jsonDecode(payload);
    return decoded is List ? List<String>.from(decoded) : [];
  }
}
