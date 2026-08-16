import 'dart:math';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';

/// Enhanced weather data model used internally by the weather card.
class WeatherData {
  final double temp;
  final double feelsLike;
  final String condition;
  final double humidity;
  final double windSpeed;
  final double rainChance;
  final double visibility;
  final int uvIndex;
  final double pressure;
  final String iconLabel;
  final List<HourlyForecast> hourly;
  final List<DailyForecast> daily;
  final String trailName;
  final String mountainName;

  WeatherData({
    this.temp = 14,
    this.feelsLike = 12,
    this.condition = 'Berawan',
    this.humidity = 87,
    this.windSpeed = 12,
    this.rainChance = 60,
    this.visibility = 8,
    this.uvIndex = 4,
    this.pressure = 1012,
    this.iconLabel = 'cloud',
    this.hourly = const [],
    this.daily = const [],
    this.trailName = 'Jalur Cibodas',
    this.mountainName = 'Gunung Gede Pangrango',
  });

  factory WeatherData.fromApi(Map<String, dynamic>? apiData) {
    final current = apiData?['current'] as Map<String, dynamic>?;
    final temp = (current?['temp'] ?? 18).toDouble();
    final condition = current?['condition'] as String? ?? 'Berawan';

    final iconMap = {
      'fa-sun': 'clear_day',
      'fa-cloud-sun': 'partly_cloudy',
      'fa-cloud': 'cloudy',
      'fa-smog': 'foggy',
      'fa-cloud-rain': 'rain',
      'fa-cloud-showers-heavy': 'heavy_rain',
      'fa-cloud-bolt': 'thunderstorm',
      'fa-snowflake': 'snow',
    };

    return WeatherData(
      temp: temp,
      feelsLike: temp - 2,
      condition: condition,
      humidity: (current?['humidity'] ?? 87).toDouble(),
      windSpeed: (current?['wind'] ?? 12).toDouble(),
      rainChance: temp > 20 ? 30 : 60,
      visibility: condition.contains('Kabut') ? 3 : 8,
      uvIndex: temp > 25 ? 7 : (temp > 20 ? 5 : 4),
      pressure: 1012,
      iconLabel: iconMap[current?['icon']] ?? 'cloudy',
    );
  }

  bool get isHighRainRisk => rainChance >= 70;
}

class HourlyForecast {
  final String time;
  final String icon;
  final double temp;
  HourlyForecast({required this.time, required this.icon, required this.temp});
}

class DailyForecast {
  final String day;
  final String date;
  final double tempMax;
  final double tempMin;
  final String condition;
  final String icon;
  final String color;
  DailyForecast({
    required this.day,
    required this.date,
    required this.tempMax,
    required this.tempMin,
    required this.condition,
    this.icon = 'fa-cloud',
    this.color = 'text-gray-400',
  });
}

// ─────────────────────────────────────────────────────────
// ROOM DATA — premium placeholder matching the design spec
// ─────────────────────────────────────────────────────────
WeatherData _premiumSampleData() {
  return WeatherData(
    temp: 14,
    feelsLike: 12,
    condition: 'Berawan',
    humidity: 87,
    windSpeed: 12,
    rainChance: 60,
    visibility: 8,
    uvIndex: 4,
    pressure: 1012,
    iconLabel: 'cloudy',
    trailName: 'Jalur Cibodas',
    mountainName: 'Gunung Gede Pangrango',
  );
}

// ─────────────────────────────────────────────────────────
// WEATHER ICON MAPPING
// ─────────────────────────────────────────────────────────
IconData _weatherIcon(String label) {
  switch (label) {
    case 'clear_day':    return Icons.wb_sunny;
    case 'clear_night':  return Icons.nightlight_round;
    case 'partly_cloudy': return Icons.cloud_queue;
    case 'cloudy':       return Icons.cloud;
    case 'foggy':        return Icons.foggy;
    case 'rain':         return Icons.water_drop;
    case 'heavy_rain':   return Icons.thunderstorm;
    case 'thunderstorm': return Icons.flash_on;
    case 'snow':         return Icons.ac_unit;
    default:             return Icons.cloud_queue;
  }
}

// ─────────────────────────────────────────────────────────
// EXPOSED WIDGET
// ─────────────────────────────────────────────────────────
class PremiumWeatherCard extends StatefulWidget {
  final WeatherData? data;
  final double width;
  final EdgeInsetsGeometry? margin;

  const PremiumWeatherCard({
    super.key,
    this.data,
    this.width = double.infinity,
    this.margin,
  });

  @override
  State<PremiumWeatherCard> createState() => _PremiumWeatherCardState();
}

class _PremiumWeatherCardState extends State<PremiumWeatherCard>
    with SingleTickerProviderStateMixin {
  late AnimationController _animCtrl;
  late Animation<double> _fadeIn;
  late Animation<Offset> _slideUp;

  @override
  void initState() {
    super.initState();
    _animCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 800),
    );
    _fadeIn = CurvedAnimation(parent: _animCtrl, curve: Curves.easeOutCubic);
    _slideUp = Tween<Offset>(
      begin: const Offset(0, 0.06),
      end: Offset.zero,
    ).animate(CurvedAnimation(parent: _animCtrl, curve: Curves.easeOutCubic));
    _animCtrl.forward();
  }

  @override
  void dispose() {
    _animCtrl.dispose();
    super.dispose();
  }

  WeatherData get _data => widget.data ?? _premiumSampleData();

  @override
  Widget build(BuildContext context) {
    final d = _data;
    return SlideTransition(
      position: _slideUp,
      child: FadeTransition(
        opacity: _fadeIn,
        child: SizedBox(
          width: widget.width,
          child: Column(
            children: [
              _WeatherHeader(data: d),
              const SizedBox(height: 16),
              _WeatherDetailGrid(data: d),
              const SizedBox(height: 16),
              _HourlyForecastRow(data: d),
              const SizedBox(height: 16),
              _AIRecommendationCard(data: d),
              if (d.isHighRainRisk) ...[
                const SizedBox(height: 16),
                _WarningCard(),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

// ═════════════════════════════════════════════════════════
// HEADER
// ═════════════════════════════════════════════════════════
class _WeatherHeader extends StatelessWidget {
  final WeatherData data;
  const _WeatherHeader({required this.data});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0F5132).withValues(alpha: 0.06),
            blurRadius: 24,
            offset: const Offset(0, 8),
          ),
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
        border: Border.all(
          color: Colors.white.withValues(alpha: 0.7),
          width: 1,
        ),
      ),
      child: Column(
        children: [
          // ── Badge row ──
          Row(
            children: [
              Icon(Icons.wb_cloudy, size: 18, color: const Color(0xFF0F5132)),
              const SizedBox(width: 8),
              Text(
                'Cuaca Pendakian',
                style: GoogleFonts.poppins(
                  fontWeight: FontWeight.w700,
                  fontSize: 15,
                  color: const Color(0xFF0F5132),
                  letterSpacing: -0.3,
                ),
              ),
              const Spacer(),
              _liveBadge(),
            ],
          ),
          const SizedBox(height: 16),

          // ── Location ──
          Row(
            children: [
              Icon(Icons.location_on_rounded, size: 16, color: const Color(0xFF0F5132).withValues(alpha: 0.6)),
              const SizedBox(width: 6),
              Flexible(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      data.trailName,
                      style: GoogleFonts.poppins(
                        fontWeight: FontWeight.w600,
                        fontSize: 13,
                        color: const Color(0xFF1C1C1E),
                      ),
                    ),
                    Text(
                      data.mountainName,
                      style: GoogleFonts.poppins(
                        fontWeight: FontWeight.w400,
                        fontSize: 11,
                        color: const Color(0xFF8E8E93),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),

          // ── Main temp row ──
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              // Icon
              Container(
                width: 72,
                height: 72,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: LinearGradient(
                    colors: [
                      const Color(0xFF0F5132).withValues(alpha: 0.08),
                      const Color(0xFF0F5132).withValues(alpha: 0.02),
                    ],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                ),
                child: Icon(
                  _weatherIcon(data.iconLabel),
                  size: 40,
                  color: const Color(0xFF0F5132),
                ),
              ),
              const SizedBox(width: 20),

              // Temp
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    data.temp.toStringAsFixed(0),
                    style: GoogleFonts.poppins(
                      fontWeight: FontWeight.w300,
                      fontSize: 64,
                      height: 1,
                      color: const Color(0xFF1C1C1E),
                      letterSpacing: -3,
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.only(top: 8),
                    child: Text(
                      '°C',
                      style: GoogleFonts.poppins(
                        fontWeight: FontWeight.w400,
                        fontSize: 20,
                        color: const Color(0xFF8E8E93),
                      ),
                    ),
                  ),
                ],
              ),
              const Spacer(),

              // Condition vertical
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      data.condition,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.end,
                      style: GoogleFonts.poppins(
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                        color: const Color(0xFF1C1C1E),
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'Terasa ${data.feelsLike.toStringAsFixed(0)}°C',
                      textAlign: TextAlign.end,
                      style: GoogleFonts.poppins(
                        fontWeight: FontWeight.w400,
                        fontSize: 12,
                        color: const Color(0xFF8E8E93),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _liveBadge() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: const Color(0xFF0F5132),
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0F5132).withValues(alpha: 0.25),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: const BoxDecoration(
              shape: BoxShape.circle,
              color: Color(0xFF4ADE80),
            ),
          ),
          const SizedBox(width: 5),
          Text(
            'LIVE',
            style: GoogleFonts.poppins(
              fontWeight: FontWeight.w700,
              fontSize: 9,
              color: Colors.white,
              letterSpacing: 1.2,
            ),
          ),
        ],
      ),
    );
  }
}

// ═════════════════════════════════════════════════════════
// DETAIL GRID
// ═════════════════════════════════════════════════════════
class _WeatherDetailGrid extends StatelessWidget {
  final WeatherData data;
  const _WeatherDetailGrid({required this.data});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
        border: Border.all(
          color: Colors.white.withValues(alpha: 0.7),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'DETAIL CUACA',
            style: GoogleFonts.poppins(
              fontWeight: FontWeight.w700,
              fontSize: 11,
              color: const Color(0xFF0F5132),
              letterSpacing: 1.5,
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(child: _WeatherItem(icon: Icons.water_drop, label: 'Peluang Hujan', value: '${data.rainChance.toStringAsFixed(0)}%', color: GedeTrekColors.primary)),
              const SizedBox(width: 12),
              Expanded(child: _WeatherItem(icon: Icons.air, label: 'Kecepatan Angin', value: '${data.windSpeed.toStringAsFixed(0)} km/j', color: GedeTrekColors.primary)),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(child: _WeatherItem(icon: Icons.water, label: 'Kelembapan', value: '${data.humidity.toStringAsFixed(0)}%', color: GedeTrekColors.primary)),
              const SizedBox(width: 12),
              Expanded(child: _WeatherItem(icon: Icons.visibility, label: 'Jarak Pandang', value: '${data.visibility.toStringAsFixed(0)} km', color: GedeTrekColors.primary)),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(child: _WeatherItem(icon: Icons.wb_sunny, label: 'UV Index', value: data.uvIndex.toString(), color: GedeTrekColors.primary)),
              const SizedBox(width: 12),
              Expanded(child: _WeatherItem(icon: Icons.speed, label: 'Tekanan Udara', value: '${data.pressure.toStringAsFixed(0)} hPa', color: GedeTrekColors.primary)),
            ],
          ),
        ],
      ),
    );
  }
}

class _WeatherItem extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;
  final Color color;

  const _WeatherItem({
    required this.icon,
    required this.label,
    required this.value,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 14),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.06),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: color.withValues(alpha: 0.1),
          width: 1,
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: color.withValues(alpha: 0.15),
                  blurRadius: 6,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: Icon(icon, size: 16, color: color),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: GoogleFonts.poppins(
                    fontWeight: FontWeight.w500,
                    fontSize: 9,
                    color: const Color(0xFF8E8E93),
                    letterSpacing: 0.3,
                  ),
                ),
                const SizedBox(height: 1),
                Text(
                  value,
                  style: GoogleFonts.poppins(
                    fontWeight: FontWeight.w700,
                    fontSize: 13,
                    color: const Color(0xFF1C1C1E),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// ═════════════════════════════════════════════════════════
// HOURLY FORECAST
// ═════════════════════════════════════════════════════════
class _HourlyForecastRow extends StatelessWidget {
  final WeatherData data;
  const _HourlyForecastRow({required this.data});

  List<HourlyForecast> _generateHourly() {
    final now = DateTime.now();
    final hours = <HourlyForecast>[];
    final icons = ['clear_day', 'partly_cloudy', 'cloudy', 'rain', 'foggy'];
    final baseTemp = data.temp;
    for (int i = 0; i < 6; i++) {
      final h = (now.hour + i * 3) % 24;
      hours.add(HourlyForecast(
        time: '${h.toString().padLeft(2, '0')}:00',
        icon: icons[i % icons.length],
        temp: baseTemp + sin(i * 0.8) * 4,
      ));
    }
    return hours;
  }

  @override
  Widget build(BuildContext context) {
    final hourly = _generateHourly();
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
        border: Border.all(color: Colors.white.withValues(alpha: 0.7)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.schedule, size: 14, color: const Color(0xFF0F5132)),
              const SizedBox(width: 6),
              Text(
                'PRAKIRAAN PER-JAM',
                style: GoogleFonts.poppins(
                  fontWeight: FontWeight.w700,
                  fontSize: 11,
                  color: const Color(0xFF0F5132),
                  letterSpacing: 1.5,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          SizedBox(
            height: 100,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              physics: const BouncingScrollPhysics(),
              itemCount: hourly.length,
              separatorBuilder: (_, _) => const SizedBox(width: 12),
              itemBuilder: (context, index) {
                final h = hourly[index];
                final isNow = index == 0;
                return _ForecastItem(forecast: h, isActive: isNow);
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _ForecastItem extends StatelessWidget {
  final HourlyForecast forecast;
  final bool isActive;

  const _ForecastItem({required this.forecast, this.isActive = false});

  @override
  Widget build(BuildContext context) {
    final activeColor = const Color(0xFF0F5132);
    return AnimatedContainer(
      duration: const Duration(milliseconds: 300),
      width: 68,
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
      decoration: BoxDecoration(
        color: isActive ? activeColor.withValues(alpha: 0.08) : Colors.white,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: isActive
              ? activeColor.withValues(alpha: 0.3)
              : const Color(0xFFE5E5EA),
          width: isActive ? 1.5 : 1,
        ),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(
            forecast.time,
            style: GoogleFonts.poppins(
              fontWeight: FontWeight.w600,
              fontSize: 11,
              color: isActive ? activeColor : const Color(0xFF8E8E93),
            ),
          ),
          const SizedBox(height: 8),
          Icon(
            _weatherIcon(forecast.icon),
            size: 22,
            color: isActive ? activeColor : const Color(0xFF8E8E93),
          ),
          const SizedBox(height: 6),
          Text(
            '${forecast.temp.toStringAsFixed(0)}°',
            style: GoogleFonts.poppins(
              fontWeight: FontWeight.w700,
              fontSize: 13,
              color: isActive ? activeColor : const Color(0xFF1C1C1E),
            ),
          ),
        ],
      ),
    );
  }
}

// ═════════════════════════════════════════════════════════
// AI RECOMMENDATION
// ═════════════════════════════════════════════════════════
class _AIRecommendationCard extends StatelessWidget {
  final WeatherData data;
  const _AIRecommendationCard({required this.data});

  @override
  Widget build(BuildContext context) {
    final isRisky = data.rainChance >= 50;
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: const Color(0xFF0F5132),
        borderRadius: BorderRadius.circular(8),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0F5132).withValues(alpha: 0.2),
            blurRadius: 20,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              _glassIcon(Icons.auto_awesome, size: 18, color: const Color(0xFFF4B63A)),
              const SizedBox(width: 10),
              Text(
                'Analisis AI',
                style: GoogleFonts.poppins(
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                  color: Colors.white,
                ),
              ),
              const Spacer(),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  'POWERED BY AI',
                  style: GoogleFonts.poppins(
                    fontWeight: FontWeight.w700,
                    fontSize: 7,
                    color: Colors.white.withValues(alpha: 0.7),
                    letterSpacing: 1,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          _recommendationRow(
            Icons.flag_rounded,
            'Status Jalur',
            isRisky ? '🟡 Waspada' : '🟢 Aman Dilalui',
            isRisky ? const Color(0xFFF4B63A) : const Color(0xFF4ADE80),
          ),
          const SizedBox(height: 12),
          _recommendationRow(
            Icons.warning_amber_rounded,
            'Risiko',
            'Hujan ringan mulai pukul 14.00 WIB',
            const Color(0xFFF4B63A),
          ),
          const SizedBox(height: 16),

          Text(
            'Rekomendasi',
            style: GoogleFonts.poppins(
              fontWeight: FontWeight.w600,
              fontSize: 12,
              color: Colors.white.withValues(alpha: 0.8),
            ),
          ),
          const SizedBox(height: 10),
          _bulletItem('Gunakan jaket hangat'),
          _bulletItem('Bawa jas hujan'),
          _bulletItem('Gunakan trekking pole'),
          _bulletItem('Minimal membawa air 2 Liter'),
          _bulletItem('Mulai pendakian sebelum pukul 07.00 WIB'),
        ],
      ),
    );
  }

  Widget _glassIcon(IconData icon, {double size = 18, Color color = Colors.white}) {
    return Container(
      width: 36,
      height: 36,
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: Colors.white.withValues(alpha: 0.15),
          width: 1,
        ),
      ),
      child: Icon(icon, size: size, color: color),
    );
  }

  Widget _recommendationRow(IconData icon, String label, String value, Color dotColor) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _glassIcon(icon, size: 14),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: GoogleFonts.poppins(
                  fontWeight: FontWeight.w500,
                  fontSize: 10,
                  color: Colors.white.withValues(alpha: 0.6),
                  letterSpacing: 0.5,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: GoogleFonts.poppins(
                  fontWeight: FontWeight.w600,
                  fontSize: 12,
                  color: Colors.white,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _bulletItem(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 18,
            height: 18,
            decoration: BoxDecoration(
              color: const Color(0xFF4ADE80).withValues(alpha: 0.2),
              borderRadius: BorderRadius.circular(8),
            ),
            child: const Icon(Icons.check, size: 12, color: Color(0xFF4ADE80)),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              text,
              style: GoogleFonts.poppins(
                fontWeight: FontWeight.w400,
                fontSize: 12,
                color: Colors.white.withValues(alpha: 0.85),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

// ═════════════════════════════════════════════════════════
// WARNING
// ═════════════════════════════════════════════════════════
class _WarningCard extends StatefulWidget {
  @override
  State<_WarningCard> createState() => _WarningCardState();
}

class _WarningCardState extends State<_WarningCard>
    with SingleTickerProviderStateMixin {
  late AnimationController _pulseCtrl;

  @override
  void initState() {
    super.initState();
    _pulseCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _pulseCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _pulseCtrl,
      builder: (context, child) {
        final opacity = 0.85 + (_pulseCtrl.value * 0.15);
        return Opacity(opacity: opacity, child: child);
      },
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: const Color(0xFFFFF9E6),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: const Color(0xFFF4B63A).withValues(alpha: 0.4),
            width: 1.5,
          ),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFFF4B63A).withValues(alpha: 0.12),
              blurRadius: 16,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 36,
              height: 36,
              decoration: BoxDecoration(
                color: const Color(0xFFF4B63A).withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.warning_amber_rounded, size: 20, color: Color(0xFFD97706)),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Potensi hujan deras pada sore hari',
                    style: GoogleFonts.poppins(
                      fontWeight: FontWeight.w700,
                      fontSize: 13,
                      color: const Color(0xFF92400E),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Disarankan untuk mempersiapkan perlengkapan hujan dan mempertimbangkan waktu pendakian.',
                    style: GoogleFonts.poppins(
                      fontWeight: FontWeight.w400,
                      fontSize: 11,
                      color: const Color(0xFF92400E).withValues(alpha: 0.8),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}


