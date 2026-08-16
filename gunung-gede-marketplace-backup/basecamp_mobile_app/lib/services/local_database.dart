import 'dart:convert';
import 'package:sqflite/sqflite.dart';
import 'package:path/path.dart' as p;

class LocalDatabase {
  static Database? _db;

  static Future<Database> get database async {
    if (_db != null) return _db!;
    _db = await _init();
    return _db!;
  }

  static Future<Database> _init() async {
    final dbPath = await getDatabasesPath();
    final path = p.join(dbPath, 'basecamp_cache.db');
    return openDatabase(
      path,
      version: 1,
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE cache (
            key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            synced_at TEXT NOT NULL
          )
        ''');
        await db.execute('''
          CREATE TABLE pending_mutations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            type TEXT NOT NULL,
            endpoint TEXT NOT NULL,
            method TEXT NOT NULL DEFAULT 'POST',
            body TEXT,
            created_at TEXT NOT NULL
          )
        ''');
      },
    );
  }

  static Future<void> cachePut(String key, dynamic data) async {
    final db = await database;
    await db.insert('cache', {
      'key': key,
      'payload': jsonEncode(data),
      'synced_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  static Future<dynamic> cacheGet(String key) async {
    final db = await database;
    final rows = await db.query('cache', where: 'key = ?', limit: 1, whereArgs: [key]);
    if (rows.isEmpty) return null;
    return jsonDecode(rows.first['payload'] as String);
  }

  static Future<void> cacheRemove(String key) async {
    final db = await database;
    await db.delete('cache', where: 'key = ?', whereArgs: [key]);
  }

  static Future<void> cacheClear() async {
    final db = await database;
    await db.delete('cache');
    await db.delete('pending_mutations');
  }

  static Future<void> addMutation(String type, String endpoint, {Map<String, dynamic>? body, String method = 'POST'}) async {
    final db = await database;
    await db.insert('pending_mutations', {
      'type': type,
      'endpoint': endpoint,
      'method': method,
      'body': body != null ? jsonEncode(body) : null,
      'created_at': DateTime.now().toIso8601String(),
    });
  }

  static Future<List<Map<String, dynamic>>> getPendingMutations() async {
    final db = await database;
    return db.query('pending_mutations', orderBy: 'id ASC');
  }

  static Future<void> removeMutation(int id) async {
    final db = await database;
    await db.delete('pending_mutations', where: 'id = ?', whereArgs: [id]);
  }

  static Future<int> pendingMutationCount() async {
    final db = await database;
    final result = await db.rawQuery('SELECT COUNT(*) as cnt FROM pending_mutations');
    return Sqflite.firstIntValue(result) ?? 0;
  }
}
