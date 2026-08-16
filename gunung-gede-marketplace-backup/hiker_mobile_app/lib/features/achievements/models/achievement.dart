enum AchievementCondition { totalTrips, totalDistance, maxAltitude, hasJalurCibodas, hasJalurPutri, hasJalurSelabintana }

class Achievement {
  final String id;
  final String name;
  final String description;
  final String iconAsset;
  final AchievementCondition condition;
  final double threshold;
  final bool isUnlocked;

  Achievement({
    required this.id,
    required this.name,
    required this.description,
    required this.iconAsset,
    required this.condition,
    this.threshold = 0,
    this.isUnlocked = false,
  });

  Achievement copyWith({bool? isUnlocked}) => Achievement(
    id: id, name: name, description: description,
    iconAsset: iconAsset, condition: condition,
    threshold: threshold, isUnlocked: isUnlocked ?? this.isUnlocked,
  );

  static List<Achievement> all() => [
    Achievement(
      id: 'first_hike', name: 'Pendakian Pertama',
      description: 'Rekam pendakian pertamamu',
      iconAsset: 'assets/badges/first_hike.svg',
      condition: AchievementCondition.totalTrips, threshold: 1,
    ),
    Achievement(
      id: 'explorer', name: 'Penjelajah',
      description: 'Total jarak tempuh 10 km',
      iconAsset: 'assets/badges/explorer.svg',
      condition: AchievementCondition.totalDistance, threshold: 10,
    ),
    Achievement(
      id: 'mountain_lover', name: 'Pecinta Gunung',
      description: 'Total jarak tempuh 50 km',
      iconAsset: 'assets/badges/mountain_lover.svg',
      condition: AchievementCondition.totalDistance, threshold: 50,
    ),
    Achievement(
      id: '100km', name: '100 Kilometer',
      description: 'Total jarak tempuh 100 km',
      iconAsset: 'assets/badges/100km.svg',
      condition: AchievementCondition.totalDistance, threshold: 100,
    ),
    Achievement(
      id: 'summit', name: 'Penakluk Puncak',
      description: 'Capai altitude 2.900 mdpl',
      iconAsset: 'assets/badges/summit.svg',
      condition: AchievementCondition.maxAltitude, threshold: 2900,
    ),
    Achievement(
      id: 'navigator', name: 'Navigator',
      description: 'Jelajahi jalur Cibodas',
      iconAsset: 'assets/badges/navigator.svg',
      condition: AchievementCondition.hasJalurCibodas, threshold: 0,
    ),
    Achievement(
      id: 'adventure', name: 'Petualang Sejati',
      description: 'Jelajahi semua 3 jalur (Cibodas, GP, Selabintana)',
      iconAsset: 'assets/badges/adventure.svg',
      condition: AchievementCondition.hasJalurSelabintana, threshold: 0,
    ),
  ];
}
