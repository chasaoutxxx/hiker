class ChecklistItem {
  final int? id;
  final String level;
  final String name;
  final bool isChecked;
  final int sortOrder;

  ChecklistItem({
    this.id,
    required this.level,
    required this.name,
    this.isChecked = false,
    this.sortOrder = 0,
  });

  ChecklistItem copyWith({bool? isChecked}) => ChecklistItem(
    id: id, level: level, name: name,
    isChecked: isChecked ?? this.isChecked,
    sortOrder: sortOrder,
  );

  Map<String, dynamic> toMap() => {
    'level': level,
    'name': name,
    'is_checked': isChecked ? 1 : 0,
    'sort_order': sortOrder,
  };

  factory ChecklistItem.fromMap(Map<String, dynamic> map) => ChecklistItem(
    id: map['id'] as int?,
    level: map['level'] as String? ?? 'mudah',
    name: map['name'] as String? ?? '',
    isChecked: (map['is_checked'] as int? ?? 0) == 1,
    sortOrder: (map['sort_order'] as int? ?? 0),
  );
}
