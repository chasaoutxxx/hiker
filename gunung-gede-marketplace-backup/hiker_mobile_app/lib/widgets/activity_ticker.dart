import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:hiker_mobile_app/core/theme/gede_trek_colors.dart';

class ActivityTicker extends StatefulWidget {
  final Map<String, dynamic>? data;
  const ActivityTicker({super.key, this.data});

  @override
  State<ActivityTicker> createState() => _ActivityTickerState();
}

class _ActivityTickerState extends State<ActivityTicker>
    with SingleTickerProviderStateMixin {
  late AnimationController _ctrl;
  String _displayText = '';
  bool _isEmpty = true;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 25),
    );
    _buildText();
  }

  void _buildText() {
    final d = widget.data;
    if (d == null) {
      _isEmpty = true;
      return;
    }

    final bookings = d['recent_bookings'] as List<dynamic>? ?? [];
    final totalBookings = d['total_bookings'] as int? ?? 0;
    final totalPendaki = d['total_pendaki'] as int? ?? 0;

    final parts = <String>[];
    for (final b in bookings) {
      parts.add('${b['basecamp']} — ${b['participants']} pendaki, ${b['date']}');
    }
    if (bookings.length < 3) {
      parts.add('$totalBookings+ booking sukses terverifikasi');
      parts.add('Bergabung dengan $totalPendaki+ pendaki');
    }

    _displayText = parts.join('  •  ');
    _isEmpty = _displayText.isEmpty;
    if (!_isEmpty) {
      _ctrl.repeat();
    }
  }

  @override
  void didUpdateWidget(ActivityTicker oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.data != oldWidget.data) {
      _ctrl.stop();
      _buildText();
    }
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (_isEmpty) return const SizedBox.shrink();

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(
          top: BorderSide(color: Colors.grey.shade200, width: 1),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: Row(
        children: [
          _liveBadge(),
          const SizedBox(width: 8),
          Expanded(
            child: SizedBox(
              height: 18,
              child: _marquee(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _liveBadge() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: GedeTrekColors.primaryContainer,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: GedeTrekColors.primary.withValues(alpha: 0.3),
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 6,
            height: 6,
            decoration: const BoxDecoration(
              shape: BoxShape.circle,
              color: GedeTrekColors.primary,
            ),
          ),
          const SizedBox(width: 4),
          Text(
            'LIVE',
            style: GoogleFonts.hankenGrotesk(
              fontSize: 9.5,
              fontWeight: FontWeight.w900,
              color: GedeTrekColors.primary,
              letterSpacing: 0.6,
            ),
          ),
        ],
      ),
    );
  }

  Widget _marquee() {
    return LayoutBuilder(
      builder: (context, constraints) {
        final textStyle = GoogleFonts.hankenGrotesk(
          fontSize: 12,
          color: GedeTrekColors.primary,
          fontWeight: FontWeight.w700,
        );

        final textPainter = TextPainter(
          text: TextSpan(text: _displayText, style: textStyle),
          maxLines: 1,
          textDirection: TextDirection.ltr,
        )..layout();

        const double gap = 48.0;
        final double measuredWidth = textPainter.width + gap;
        final double itemWidth = measuredWidth < constraints.maxWidth ? constraints.maxWidth : measuredWidth;

        return ClipRect(
          child: AnimatedBuilder(
            animation: _ctrl,
            builder: (context, child) {
              final shiftX = _ctrl.value * itemWidth;
              return Transform.translate(
                offset: Offset(-shiftX, 0),
                child: child,
              );
            },
            child: OverflowBox(
              alignment: Alignment.centerLeft,
              minWidth: itemWidth * 2,
              maxWidth: itemWidth * 2,
              minHeight: 18,
              maxHeight: 18,
              child: Row(
                children: [
                  SizedBox(
                    width: itemWidth,
                    child: Text(
                      _displayText,
                      maxLines: 1,
                      softWrap: false,
                      overflow: TextOverflow.clip,
                      style: textStyle,
                    ),
                  ),
                  SizedBox(
                    width: itemWidth,
                    child: Text(
                      _displayText,
                      maxLines: 1,
                      softWrap: false,
                      overflow: TextOverflow.clip,
                      style: textStyle,
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}
