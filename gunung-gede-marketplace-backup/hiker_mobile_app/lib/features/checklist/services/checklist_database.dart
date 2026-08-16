import 'package:path/path.dart';
import 'package:sqflite/sqflite.dart';
import '../models/checklist_item.dart';

class ChecklistDatabase {
  static final ChecklistDatabase _instance = ChecklistDatabase._internal();
  factory ChecklistDatabase() => _instance;
  ChecklistDatabase._internal();

  Database? _database;

  Future<Database> get database async {
    if (_database != null) return _database!;
    _database = await _initDb();
    return _database!;
  }

  Future<Database> _initDb() async {
    final dbPath = await getDatabasesPath();
    final path = join(dbPath, 'checklist.db');
    return openDatabase(path, version: 1,
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE checklist_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            level TEXT NOT NULL,
            name TEXT NOT NULL,
            is_checked INTEGER DEFAULT 0,
            sort_order INTEGER DEFAULT 0
          )
        ''');
        await _seed(db);
      },
    );
  }

  Future<void> _seed(Database db) async {
    final items = <ChecklistItem>[
      // Mudah
      ChecklistItem(level: 'mudah', name: 'Jas Hujan / Raincoat (Wajib)', sortOrder: 1),
      ChecklistItem(level: 'mudah', name: 'Sepatu Gunung berpola cakar (Trekking Shoes)', sortOrder: 2),
      ChecklistItem(level: 'mudah', name: 'Air Minum minimal 1.5 Liter per orang', sortOrder: 3),
      ChecklistItem(level: 'mudah', name: 'Senter / Headlamp dengan baterai cadangan', sortOrder: 4),
      ChecklistItem(level: 'mudah', name: 'Kotak P3K Pribadi & Obat Khusus', sortOrder: 5),
      ChecklistItem(level: 'mudah', name: 'Pakaian Ganti (dikemas dalam kantong plastik)', sortOrder: 6),
      ChecklistItem(level: 'mudah', name: 'Logistik Ringan (Cokelat, kurma, dll.)', sortOrder: 7),
      // Sedang
      ChecklistItem(level: 'sedang', name: 'Jas Hujan / Raincoat (Wajib)', sortOrder: 1),
      ChecklistItem(level: 'sedang', name: 'Sepatu Gunung & Kaos Kaki Tebal', sortOrder: 2),
      ChecklistItem(level: 'sedang', name: 'Jaket Gunung Hangat (Windproof & Waterproof)', sortOrder: 3),
      ChecklistItem(level: 'sedang', name: 'Sleeping Bag & Matras Pendaki', sortOrder: 4),
      ChecklistItem(level: 'sedang', name: 'Tenda Dome Double Layer (Jika menginap)', sortOrder: 5),
      ChecklistItem(level: 'sedang', name: 'Peralatan Masak Camping & Gas Portabel', sortOrder: 6),
      ChecklistItem(level: 'sedang', name: 'Air Minum minimal 2-3 Liter per orang', sortOrder: 7),
      ChecklistItem(level: 'sedang', name: 'Senter / Headlamp & P3K Lengkap', sortOrder: 8),
      ChecklistItem(level: 'sedang', name: 'Pakaian Hangat Tambahan & Sarung Tangan', sortOrder: 9),
      // Ekstrem
      ChecklistItem(level: 'ekstrem', name: 'Jas Hujan / Raincoat (Wajib)', sortOrder: 1),
      ChecklistItem(level: 'ekstrem', name: 'Sepatu Gunung khusus medan berbatu terjal', sortOrder: 2),
      ChecklistItem(level: 'ekstrem', name: 'Jaket Gunung Polar / Down Jacket tebal', sortOrder: 3),
      ChecklistItem(level: 'ekstrem', name: 'Sleeping Bag thermal & Matras Foam/Tiup', sortOrder: 4),
      ChecklistItem(level: 'ekstrem', name: 'Tenda badak/gunung tersertifikasi', sortOrder: 5),
      ChecklistItem(level: 'ekstrem', name: 'Emergency Blanket / Selimut Aluminium foil', sortOrder: 6),
      ChecklistItem(level: 'ekstrem', name: 'Tali Webbing & Sarung Tangan Safety', sortOrder: 7),
      ChecklistItem(level: 'ekstrem', name: 'Gaiter & Kupluk hangat pelindung kepala', sortOrder: 8),
      ChecklistItem(level: 'ekstrem', name: 'Air Minum (3L) & Water Filter portabel', sortOrder: 9),
      ChecklistItem(level: 'ekstrem', name: 'Senter Kepala (Headlamp) intensitas tinggi', sortOrder: 10),
    ];
    for (final item in items) {
      await db.insert('checklist_items', item.toMap());
    }
  }

  Future<List<ChecklistItem>> getByLevel(String level) async {
    final db = await database;
    final maps = await db.query('checklist_items',
      where: 'level = ?', whereArgs: [level.toLowerCase()],
      orderBy: 'sort_order ASC',
    );
    return maps.map((m) => ChecklistItem.fromMap(m)).toList();
  }

  Future<void> updateCheck(int id, bool checked) async {
    final db = await database;
    await db.update('checklist_items',
      {'is_checked': checked ? 1 : 0},
      where: 'id = ?', whereArgs: [id],
    );
  }

  Future<void> resetLevel(String level) async {
    final db = await database;
    await db.update('checklist_items',
      {'is_checked': 0},
      where: 'level = ?', whereArgs: [level.toLowerCase()],
    );
  }

  Future<Map<String, int>> getProgress() async {
    final db = await database;
    final result = await db.rawQuery('''
      SELECT level, COUNT(*) as total, SUM(is_checked) as checked
      FROM checklist_items GROUP BY level
    ''');
    final progress = <String, int>{};
    for (final row in result) {
      final level = row['level'] as String;
      final total = row['total'] as int;
      final checked = (row['checked'] as int?) ?? 0;
      progress['${level}_total'] = total;
      progress['${level}_checked'] = checked;
    }
    return progress;
  }
}
