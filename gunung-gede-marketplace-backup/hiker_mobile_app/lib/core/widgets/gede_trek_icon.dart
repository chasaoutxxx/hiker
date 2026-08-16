import 'dart:math' as math;

import 'package:flutter/material.dart';

// ignore_for_file: constant_identifier_names

enum GedeTrekIconGlyph {
  // Navigation
  dashboard,
  arrowBack,
  arrowBackIos,
  arrowForward,
  chevronRight,
  chevronLeft,
  close,
  // Core actions
  booking,
  ticket,
  profile,
  settings,
  notification,
  search,
  // Nature / Outdoor
  mountain,
  terrain,
  sun,
  cabin,
  // Info & Status
  check,
  checkAll,
  error,
  info,
  star,
  cancel,
  // Location & Time
  pin,
  calendar,
  clock,
  hourglass,
  // People & Social
  people,
  favorite,
  favoriteOutline,
  // Finance
  wallet,
  bank,
  payment,
  receipt,
  // Misc
  difficulty,
  distance,
  temperature,
  package,
  copy,
  download,
  share,
  cloudUpload,
  camera,
  gallery,
  inventory,
  send,
  remove,
  add,
  // Form inputs
  mail,
  lock,
  person,
  phone,
  eyeVisible,
  eyeHidden,
  verified,
  googleLetter,
}

class GedeTrekIcon extends StatelessWidget {
  final GedeTrekIconGlyph glyph;
  final double size;
  final Color color;
  final double strokeWidth;
  final bool filled;
  final String? semanticLabel;

  const GedeTrekIcon(
    this.glyph, {
    super.key,
    this.size = 24,
    required this.color,
    this.strokeWidth = 2.4,
    this.filled = false,
    this.semanticLabel,
  });

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: semanticLabel,
      image: semanticLabel != null,
      child: SizedBox.square(
        dimension: size,
        child: CustomPaint(
          painter: _GedeTrekIconPainter(
            glyph: glyph,
            color: color,
            strokeWidth: strokeWidth,
            filled: filled,
          ),
        ),
      ),
    );
  }
}

class _GedeTrekIconPainter extends CustomPainter {
  final GedeTrekIconGlyph glyph;
  final Color color;
  final double strokeWidth;
  final bool filled;

  const _GedeTrekIconPainter({
    required this.glyph,
    required this.color,
    required this.strokeWidth,
    required this.filled,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final s = size.shortestSide;
    canvas.save();
    canvas.scale(s / 24, s / 24);

    final stroke = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;
    final fill = Paint()
      ..color = color
      ..style = PaintingStyle.fill;

    switch (glyph) {
      // ── Navigation ──────────────────────────────────────────────────────────
      case GedeTrekIconGlyph.dashboard:
        _dashboard(canvas, stroke, fill);
      case GedeTrekIconGlyph.arrowBack:
        _arrowBack(canvas, stroke, fill);
      case GedeTrekIconGlyph.arrowBackIos:
        _arrowBackIos(canvas, stroke, fill);
      case GedeTrekIconGlyph.arrowForward:
        _arrowForward(canvas, stroke, fill);
      case GedeTrekIconGlyph.chevronRight:
        _chevronRight(canvas, stroke, fill);
      case GedeTrekIconGlyph.chevronLeft:
        _chevronLeft(canvas, stroke, fill);
      case GedeTrekIconGlyph.close:
        _close(canvas, stroke, fill);
      // ── Core actions ─────────────────────────────────────────────────────────
      case GedeTrekIconGlyph.booking:
        _booking(canvas, stroke, fill);
      case GedeTrekIconGlyph.ticket:
        _ticket(canvas, stroke, fill);
      case GedeTrekIconGlyph.profile:
        _profile(canvas, stroke, fill);
      case GedeTrekIconGlyph.settings:
        _settings(canvas, stroke, fill);
      case GedeTrekIconGlyph.notification:
        _notification(canvas, stroke, fill);
      case GedeTrekIconGlyph.search:
        _search(canvas, stroke, fill);
      // ── Nature / Outdoor ─────────────────────────────────────────────────────
      case GedeTrekIconGlyph.mountain:
      case GedeTrekIconGlyph.difficulty:
        _mountain(canvas, stroke, fill);
      case GedeTrekIconGlyph.terrain:
        _terrain(canvas, stroke, fill);
      case GedeTrekIconGlyph.sun:
        _sun(canvas, stroke, fill);
      case GedeTrekIconGlyph.cabin:
        _cabin(canvas, stroke, fill);
      // ── Info & Status ─────────────────────────────────────────────────────────
      case GedeTrekIconGlyph.check:
        _check(canvas, stroke, fill);
      case GedeTrekIconGlyph.checkAll:
        _checkAll(canvas, stroke, fill);
      case GedeTrekIconGlyph.error:
        _error(canvas, stroke, fill);
      case GedeTrekIconGlyph.info:
        _info(canvas, stroke, fill);
      case GedeTrekIconGlyph.star:
        _star(canvas, stroke, fill);
      case GedeTrekIconGlyph.cancel:
        _cancel(canvas, stroke, fill);
      // ── Location & Time ───────────────────────────────────────────────────────
      case GedeTrekIconGlyph.pin:
        _pin(canvas, stroke, fill);
      case GedeTrekIconGlyph.calendar:
        _calendar(canvas, stroke, fill);
      case GedeTrekIconGlyph.clock:
        _clock(canvas, stroke, fill);
      case GedeTrekIconGlyph.hourglass:
        _hourglass(canvas, stroke, fill);
      // ── People & Social ───────────────────────────────────────────────────────
      case GedeTrekIconGlyph.people:
        _people(canvas, stroke, fill);
      case GedeTrekIconGlyph.favorite:
        _favorite(canvas, stroke, fill);
      case GedeTrekIconGlyph.favoriteOutline:
        _favoriteOutline(canvas, stroke, fill);
      // ── Finance ───────────────────────────────────────────────────────────────
      case GedeTrekIconGlyph.wallet:
        _wallet(canvas, stroke, fill);
      case GedeTrekIconGlyph.bank:
        _bank(canvas, stroke, fill);
      case GedeTrekIconGlyph.payment:
        _payment(canvas, stroke, fill);
      case GedeTrekIconGlyph.receipt:
        _receipt(canvas, stroke, fill);
      // ── Misc ──────────────────────────────────────────────────────────────────
      case GedeTrekIconGlyph.distance:
        _distance(canvas, stroke, fill);
      case GedeTrekIconGlyph.temperature:
        _temperature(canvas, stroke, fill);
      case GedeTrekIconGlyph.package:
        _package(canvas, stroke, fill);
      case GedeTrekIconGlyph.copy:
        _copy(canvas, stroke, fill);
      case GedeTrekIconGlyph.download:
        _download(canvas, stroke, fill);
      case GedeTrekIconGlyph.share:
        _share(canvas, stroke, fill);
      case GedeTrekIconGlyph.cloudUpload:
        _cloudUpload(canvas, stroke, fill);
      case GedeTrekIconGlyph.camera:
        _camera(canvas, stroke, fill);
      case GedeTrekIconGlyph.gallery:
        _gallery(canvas, stroke, fill);
      case GedeTrekIconGlyph.inventory:
        _inventory(canvas, stroke, fill);
      case GedeTrekIconGlyph.send:
        _send(canvas, stroke, fill);
      case GedeTrekIconGlyph.remove:
        _remove(canvas, stroke, fill);
      case GedeTrekIconGlyph.add:
        _addIcon(canvas, stroke, fill);
      // ── Form inputs ────────────────────────────────────────────────────────────
      case GedeTrekIconGlyph.mail:
        _mail(canvas, stroke, fill);
      case GedeTrekIconGlyph.lock:
        _lock(canvas, stroke, fill);
      case GedeTrekIconGlyph.person:
        _personIcon(canvas, stroke, fill);
      case GedeTrekIconGlyph.phone:
        _phone(canvas, stroke, fill);
      case GedeTrekIconGlyph.eyeVisible:
        _eyeVisible(canvas, stroke, fill);
      case GedeTrekIconGlyph.eyeHidden:
        _eyeHidden(canvas, stroke, fill);
      case GedeTrekIconGlyph.verified:
        _verified(canvas, stroke, fill);
      case GedeTrekIconGlyph.googleLetter:
        _googleLetter(canvas, stroke, fill);
    }

    canvas.restore();
  }

  // ─── Navigation ─────────────────────────────────────────────────────────────

  void _dashboard(Canvas canvas, Paint stroke, Paint fill) {
    final boxes = [
      const Rect.fromLTWH(3, 3, 7, 7),
      const Rect.fromLTWH(14, 3, 7, 7),
      const Rect.fromLTWH(3, 14, 7, 7),
      const Rect.fromLTWH(14, 14, 7, 7),
    ];
    for (final box in boxes) {
      if (filled) canvas.drawRRect(RRect.fromRectAndRadius(box, const Radius.circular(1.2)), fill);
      canvas.drawRRect(RRect.fromRectAndRadius(box, const Radius.circular(1.2)), stroke);
    }
  }

  void _arrowBack(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(20, 12), const Offset(4, 12), stroke);
    canvas.drawLine(const Offset(4, 12), const Offset(10, 6), stroke);
    canvas.drawLine(const Offset(4, 12), const Offset(10, 18), stroke);
  }

  void _arrowBackIos(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(15, 5), const Offset(8, 12), stroke);
    canvas.drawLine(const Offset(8, 12), const Offset(15, 19), stroke);
  }

  void _arrowForward(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(4, 12), const Offset(20, 12), stroke);
    canvas.drawLine(const Offset(14, 6), const Offset(20, 12), stroke);
    canvas.drawLine(const Offset(14, 18), const Offset(20, 12), stroke);
  }

  void _chevronRight(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(9, 6), const Offset(15, 12), stroke);
    canvas.drawLine(const Offset(15, 12), const Offset(9, 18), stroke);
  }

  void _chevronLeft(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(15, 6), const Offset(9, 12), stroke);
    canvas.drawLine(const Offset(9, 12), const Offset(15, 18), stroke);
  }

  void _close(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(5.5, 5.5), const Offset(18.5, 18.5), stroke);
    canvas.drawLine(const Offset(18.5, 5.5), const Offset(5.5, 18.5), stroke);
  }

  // ─── Core actions ────────────────────────────────────────────────────────────

  void _booking(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 8.5, stroke);
    canvas.drawLine(const Offset(12, 7), const Offset(12, 17), stroke);
    canvas.drawLine(const Offset(7, 12), const Offset(17, 12), stroke);
    if (filled) canvas.drawCircle(const Offset(12, 12), 3.2, fill);
  }

  void _ticket(Canvas canvas, Paint stroke, Paint fill) {
    final path = Path()
      ..moveTo(4, 7)
      ..lineTo(20, 7)
      ..lineTo(20, 10)
      ..arcToPoint(const Offset(20, 14), radius: const Radius.circular(2), clockwise: false)
      ..lineTo(20, 17)
      ..lineTo(4, 17)
      ..lineTo(4, 14)
      ..arcToPoint(const Offset(4, 10), radius: const Radius.circular(2), clockwise: false)
      ..close();
    if (filled) canvas.drawPath(path, fill);
    canvas.drawPath(path, stroke);
    canvas.drawLine(const Offset(9, 8.5), const Offset(9, 15.5), stroke);
    for (final y in [9.2, 12.0, 14.8]) {
      canvas.drawCircle(Offset(9, y), 0.35, fill);
    }
  }

  void _profile(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 8), 4, stroke);
    final path = Path()
      ..moveTo(4.5, 21)
      ..cubicTo(5.6, 16.4, 8.2, 14, 12, 14)
      ..cubicTo(15.8, 14, 18.4, 16.4, 19.5, 21);
    canvas.drawPath(path, stroke);
    if (filled) canvas.drawCircle(const Offset(12, 8), 2.2, fill);
  }

  void _settings(Canvas canvas, Paint stroke, Paint fill) {
    // Sliders / Equalizer icon style
    canvas.drawLine(const Offset(6, 5), const Offset(6, 19), stroke);
    canvas.drawLine(const Offset(12, 5), const Offset(12, 19), stroke);
    canvas.drawLine(const Offset(18, 5), const Offset(18, 19), stroke);
    canvas.drawCircle(const Offset(6, 9), 2.5, stroke);
    canvas.drawCircle(const Offset(12, 15), 2.5, stroke);
    canvas.drawCircle(const Offset(18, 8), 2.5, stroke);
    if (filled) {
      canvas.drawCircle(const Offset(6, 9), 1, fill);
      canvas.drawCircle(const Offset(12, 15), 1, fill);
      canvas.drawCircle(const Offset(18, 8), 1, fill);
    }
  }

  void _notification(Canvas canvas, Paint stroke, Paint fill) {
    final path = Path()
      ..moveTo(7, 17)
      ..quadraticBezierTo(8, 15, 8, 11)
      ..cubicTo(8, 7.7, 9.7, 5.5, 12, 5.5)
      ..cubicTo(14.3, 5.5, 16, 7.7, 16, 11)
      ..quadraticBezierTo(16, 15, 17, 17)
      ..close();
    canvas.drawPath(path, stroke);
    canvas.drawLine(const Offset(10, 20), const Offset(14, 20), stroke);
    canvas.drawLine(const Offset(12, 3.5), const Offset(12, 5), stroke);
    if (filled) canvas.drawCircle(const Offset(12, 18.7), 1.1, fill);
  }

  void _search(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(10.5, 10.5), 6, stroke);
    canvas.drawLine(const Offset(15, 15), const Offset(20, 20), stroke);
  }

  // ─── Nature / Outdoor ────────────────────────────────────────────────────────

  void _mountain(Canvas canvas, Paint stroke, Paint fill) {
    final path = Path()
      ..moveTo(3, 18)
      ..lineTo(9, 8)
      ..lineTo(13, 14)
      ..lineTo(16, 10)
      ..lineTo(21, 18)
      ..close();
    if (filled) canvas.drawPath(path, fill);
    canvas.drawPath(path, stroke);
    canvas.drawLine(const Offset(9, 8), const Offset(10.8, 12.4), stroke);
    canvas.drawLine(const Offset(16, 10), const Offset(15.2, 13), stroke);
  }

  void _terrain(Canvas canvas, Paint stroke, Paint fill) {
    // Detailed layered terrain peaks
    final back = Path()
      ..moveTo(2, 20)
      ..lineTo(8, 8)
      ..lineTo(14, 15)
      ..lineTo(17, 10)
      ..lineTo(22, 20)
      ..close();
    final snow = Path()
      ..moveTo(8, 8)
      ..lineTo(10.2, 12.8)
      ..lineTo(8, 8);

    if (filled) {
      fill.color = color.withValues(alpha: 0.3);
      canvas.drawPath(back, fill);
      fill.color = color;
    }
    canvas.drawPath(back, stroke);
    canvas.drawPath(snow, stroke);
    // small peak accent
    canvas.drawLine(const Offset(17, 10), const Offset(16.2, 13), stroke);
  }

  void _sun(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 4, stroke);
    for (var i = 0; i < 8; i++) {
      final angle = i * math.pi / 4;
      final dx = math.cos(angle);
      final dy = math.sin(angle);
      canvas.drawLine(
        Offset(12 + dx * 5.5, 12 + dy * 5.5),
        Offset(12 + dx * 8, 12 + dy * 8),
        stroke,
      );
    }
  }

  void _cabin(Canvas canvas, Paint stroke, Paint fill) {
    // house/cabin shape
    final roof = Path()
      ..moveTo(3, 11)
      ..lineTo(12, 3.5)
      ..lineTo(21, 11);
    canvas.drawPath(roof, stroke);
    canvas.drawRRect(
      RRect.fromRectAndRadius(const Rect.fromLTWH(6, 11, 12, 9.5), const Radius.circular(1)),
      stroke,
    );
    canvas.drawRect(const Rect.fromLTWH(9.5, 14, 5, 6.5), stroke);
  }

  // ─── Info & Status ────────────────────────────────────────────────────────────

  void _check(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 8.5, stroke);
    canvas.drawLine(const Offset(8, 12), const Offset(11, 15), stroke);
    canvas.drawLine(const Offset(11, 15), const Offset(16.5, 9), stroke);
  }

  void _checkAll(Canvas canvas, Paint stroke, Paint fill) {
    // double checkmark
    canvas.drawLine(const Offset(2, 12), const Offset(5.5, 15.5), stroke);
    canvas.drawLine(const Offset(5.5, 15.5), const Offset(11, 9), stroke);
    canvas.drawLine(const Offset(7, 12), const Offset(10.5, 15.5), stroke);
    canvas.drawLine(const Offset(10.5, 15.5), const Offset(22, 4), stroke);
  }

  void _error(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 9, stroke);
    canvas.drawLine(const Offset(12, 7.5), const Offset(12, 13.5), stroke);
    canvas.drawCircle(const Offset(12, 16.5), 0.9, fill);
  }

  void _info(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 9, stroke);
    canvas.drawCircle(const Offset(12, 8), 0.9, fill);
    canvas.drawLine(const Offset(12, 11), const Offset(12, 16.5), stroke);
  }

  void _star(Canvas canvas, Paint stroke, Paint fill) {
    const cx = 12.0;
    const cy = 12.0;
    const outerR = 8.5;
    const innerR = 3.5;
    const n = 5;
    final path = Path();
    for (var i = 0; i < n * 2; i++) {
      final angle = (i * math.pi / n) - math.pi / 2;
      final r = i.isEven ? outerR : innerR;
      final x = cx + r * math.cos(angle);
      final y = cy + r * math.sin(angle);
      if (i == 0) {
        path.moveTo(x, y);
      } else {
        path.lineTo(x, y);
      }
    }
    path.close();
    if (filled) canvas.drawPath(path, fill);
    canvas.drawPath(path, stroke);
  }

  void _cancel(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 9, stroke);
    canvas.drawLine(const Offset(7.5, 7.5), const Offset(16.5, 16.5), stroke);
  }

  // ─── Location & Time ─────────────────────────────────────────────────────────

  void _pin(Canvas canvas, Paint stroke, Paint fill) {
    final path = Path()
      ..moveTo(12, 21)
      ..cubicTo(8, 16.4, 6, 13.1, 6, 10)
      ..arcToPoint(const Offset(18, 10), radius: const Radius.circular(6))
      ..cubicTo(18, 13.1, 16, 16.4, 12, 21);
    canvas.drawPath(path, stroke);
    canvas.drawCircle(const Offset(12, 10), 2.3, stroke);
  }

  void _calendar(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(4, 5, 16, 16), const Radius.circular(2)), stroke);
    canvas.drawLine(const Offset(4, 10), const Offset(20, 10), stroke);
    canvas.drawLine(const Offset(8, 3.5), const Offset(8, 7), stroke);
    canvas.drawLine(const Offset(16, 3.5), const Offset(16, 7), stroke);
    for (final x in [8.0, 12.0, 16.0]) {
      canvas.drawCircle(Offset(x, 14), 0.8, fill);
      canvas.drawCircle(Offset(x, 18), 0.8, fill);
    }
  }

  void _clock(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 8, stroke);
    canvas.drawLine(const Offset(12, 7.5), const Offset(12, 12.5), stroke);
    canvas.drawLine(const Offset(12, 12.5), const Offset(15.5, 14.5), stroke);
  }

  void _hourglass(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(5, 4), const Offset(19, 4), stroke);
    canvas.drawLine(const Offset(5, 20), const Offset(19, 20), stroke);
    final top = Path()
      ..moveTo(5, 4)
      ..lineTo(19, 4)
      ..lineTo(12, 12)
      ..close();
    final bottom = Path()
      ..moveTo(5, 20)
      ..lineTo(19, 20)
      ..lineTo(12, 12)
      ..close();
    canvas.drawPath(top, stroke);
    canvas.drawPath(bottom, stroke);
    // Sand inside hourglass bottom
    final sand = Path()
      ..moveTo(9, 18)
      ..lineTo(15, 18)
      ..lineTo(12, 14)
      ..close();
    canvas.drawPath(sand, fill);
  }

  // ─── People & Social ──────────────────────────────────────────────────────────

  void _people(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(9, 9), 3.2, stroke);
    canvas.drawCircle(const Offset(16, 10), 2.6, stroke);
    canvas.drawArc(const Rect.fromLTWH(4, 13, 10, 8), math.pi, math.pi, false, stroke);
    canvas.drawArc(const Rect.fromLTWH(12, 14, 8, 6), math.pi, math.pi, false, stroke);
  }

  void _favorite(Canvas canvas, Paint stroke, Paint fill) {
    final path = _heartPath();
    canvas.drawPath(path, fill);
    canvas.drawPath(path, stroke);
  }

  void _favoriteOutline(Canvas canvas, Paint stroke, Paint fill) {
    final path = _heartPath();
    canvas.drawPath(path, stroke);
  }

  Path _heartPath() {
    return Path()
      ..moveTo(12, 19.5)
      ..cubicTo(5, 14.5, 2, 10, 3.5, 6.5)
      ..cubicTo(5, 3.5, 9, 3, 12, 7)
      ..cubicTo(15, 3, 19, 3.5, 20.5, 6.5)
      ..cubicTo(22, 10, 19, 14.5, 12, 19.5)
      ..close();
  }

  // ─── Finance ─────────────────────────────────────────────────────────────────

  void _wallet(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(4, 7, 17, 12), const Radius.circular(2.4)), stroke);
    canvas.drawLine(const Offset(6, 7), const Offset(16, 4.5), stroke);
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(14, 11, 7, 5), const Radius.circular(1.8)), stroke);
    canvas.drawCircle(const Offset(17, 13.5), 0.7, fill);
  }

  void _bank(Canvas canvas, Paint stroke, Paint fill) {
    // columns
    canvas.drawLine(const Offset(5, 10), const Offset(5, 17), stroke);
    canvas.drawLine(const Offset(9, 10), const Offset(9, 17), stroke);
    canvas.drawLine(const Offset(13, 10), const Offset(13, 17), stroke);
    canvas.drawLine(const Offset(17, 10), const Offset(17, 17), stroke);
    // base & top
    canvas.drawLine(const Offset(3, 17), const Offset(21, 17), stroke);
    canvas.drawLine(const Offset(3, 20), const Offset(21, 20), stroke);
    // roof
    final roof = Path()
      ..moveTo(3, 10)
      ..lineTo(12, 4)
      ..lineTo(21, 10);
    canvas.drawPath(roof, stroke);
  }

  void _payment(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(
      RRect.fromRectAndRadius(const Rect.fromLTWH(4, 6, 16, 12), const Radius.circular(2)),
      stroke,
    );
    canvas.drawLine(const Offset(4, 10), const Offset(20, 10), stroke);
    canvas.drawLine(const Offset(7, 14), const Offset(10, 14), stroke);
  }

  void _receipt(Canvas canvas, Paint stroke, Paint fill) {
    final path = Path()
      ..moveTo(6, 3)
      ..lineTo(18, 3)
      ..lineTo(18, 21)
      ..lineTo(15, 19.5)
      ..lineTo(12, 21)
      ..lineTo(9, 19.5)
      ..lineTo(6, 21)
      ..close();
    canvas.drawPath(path, stroke);
    canvas.drawLine(const Offset(9, 8), const Offset(15, 8), stroke);
    canvas.drawLine(const Offset(9, 12), const Offset(15, 12), stroke);
    canvas.drawLine(const Offset(9, 16), const Offset(12, 16), stroke);
  }

  // ─── Misc ─────────────────────────────────────────────────────────────────────

  void _distance(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(4, 8, 16, 8), const Radius.circular(1.8)), stroke);
    for (final x in [7.0, 10.0, 13.0, 16.0]) {
      canvas.drawLine(Offset(x, 8), Offset(x, 11), stroke);
    }
  }

  void _temperature(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(12, 5), const Offset(12, 14), stroke);
    canvas.drawCircle(const Offset(12, 17), 3, stroke);
    canvas.drawLine(const Offset(15.5, 7), const Offset(18, 7), stroke);
    canvas.drawLine(const Offset(15.5, 11), const Offset(18, 11), stroke);
  }

  void _package(Canvas canvas, Paint stroke, Paint fill) {
    final path = Path()
      ..moveTo(12, 3.5)
      ..lineTo(20, 8)
      ..lineTo(20, 16)
      ..lineTo(12, 20.5)
      ..lineTo(4, 16)
      ..lineTo(4, 8)
      ..close();
    canvas.drawPath(path, stroke);
    canvas.drawLine(const Offset(4.5, 8.5), const Offset(12, 13), stroke);
    canvas.drawLine(const Offset(19.5, 8.5), const Offset(12, 13), stroke);
    canvas.drawLine(const Offset(12, 13), const Offset(12, 20), stroke);
  }

  void _copy(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(8, 7, 10, 12), const Radius.circular(2)), stroke);
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(5, 4, 10, 12), const Radius.circular(2)), stroke);
  }

  void _download(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(12, 4), const Offset(12, 15), stroke);
    canvas.drawLine(const Offset(8, 11), const Offset(12, 15), stroke);
    canvas.drawLine(const Offset(16, 11), const Offset(12, 15), stroke);
    canvas.drawLine(const Offset(5, 20), const Offset(19, 20), stroke);
  }

  void _share(Canvas canvas, Paint stroke, Paint fill) {
    const a = Offset(7, 12);
    const b = Offset(17, 7);
    const c = Offset(17, 17);
    canvas.drawLine(a, b, stroke);
    canvas.drawLine(a, c, stroke);
    canvas.drawCircle(a, 2, stroke);
    canvas.drawCircle(b, 2, stroke);
    canvas.drawCircle(c, 2, stroke);
  }

  void _cloudUpload(Canvas canvas, Paint stroke, Paint fill) {
    final cloud = Path()
      ..moveTo(6, 16)
      ..cubicTo(3, 15.5, 2, 13, 3.5, 11.5)
      ..cubicTo(3.5, 8, 7, 7, 9, 8.5)
      ..cubicTo(10, 5.5, 14, 5, 15.5, 7)
      ..cubicTo(18, 6.5, 21, 9, 20, 11.5)
      ..cubicTo(21.5, 13, 21, 15.5, 18, 16);
    canvas.drawPath(cloud, stroke);
    canvas.drawLine(const Offset(12, 21), const Offset(12, 13), stroke);
    canvas.drawLine(const Offset(9, 16), const Offset(12, 13), stroke);
    canvas.drawLine(const Offset(15, 16), const Offset(12, 13), stroke);
  }

  void _camera(Canvas canvas, Paint stroke, Paint fill) {
    final body = RRect.fromRectAndRadius(const Rect.fromLTWH(3, 8, 18, 13), const Radius.circular(2.5));
    canvas.drawRRect(body, stroke);
    canvas.drawCircle(const Offset(12, 14.5), 4, stroke);
    final viewfinder = Path()
      ..moveTo(8, 8)
      ..lineTo(9.5, 5)
      ..lineTo(14.5, 5)
      ..lineTo(16, 8);
    canvas.drawPath(viewfinder, stroke);
  }

  void _gallery(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(4, 6, 16, 14), const Radius.circular(2)), stroke);
    canvas.drawCircle(const Offset(8.5, 10.5), 1.5, stroke);
    final landscape = Path()
      ..moveTo(4, 17)
      ..lineTo(9, 12)
      ..lineTo(13, 15)
      ..lineTo(16.5, 11)
      ..lineTo(20, 14);
    canvas.drawPath(landscape, stroke);
  }

  void _inventory(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(3, 6, 18, 16), const Radius.circular(2)), stroke);
    final lid = Path()
      ..moveTo(3, 10)
      ..lineTo(3, 6)
      ..lineTo(21, 6)
      ..lineTo(21, 10);
    canvas.drawPath(lid, stroke);
    canvas.drawLine(const Offset(3, 10), const Offset(21, 10), stroke);
    canvas.drawLine(const Offset(9, 13.5), const Offset(15, 13.5), stroke);
  }

  void _send(Canvas canvas, Paint stroke, Paint fill) {
    final path = Path()
      ..moveTo(21, 3)
      ..lineTo(3, 10)
      ..lineTo(10, 13)
      ..lineTo(13, 21)
      ..close();
    canvas.drawPath(path, stroke);
    canvas.drawLine(const Offset(10, 13), const Offset(21, 3), stroke);
  }

  void _remove(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(5, 12), const Offset(19, 12), stroke);
  }

  void _addIcon(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawLine(const Offset(12, 5), const Offset(12, 19), stroke);
    canvas.drawLine(const Offset(5, 12), const Offset(19, 12), stroke);
  }

  // ─── Form inputs ─────────────────────────────────────────────────────────

  void _mail(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(
      RRect.fromRectAndRadius(const Rect.fromLTWH(3, 6, 18, 13), const Radius.circular(2)),
      stroke,
    );
    final flap = Path()
      ..moveTo(3, 6)
      ..lineTo(12, 14)
      ..lineTo(21, 6);
    canvas.drawPath(flap, stroke);
  }

  void _lock(Canvas canvas, Paint stroke, Paint fill) {
    final shackle = Path()
      ..moveTo(7, 11)
      ..lineTo(7, 8)
      ..arcToPoint(const Offset(17, 8), radius: const Radius.circular(5))
      ..lineTo(17, 11);
    canvas.drawPath(shackle, stroke);
    canvas.drawRRect(
      RRect.fromRectAndRadius(const Rect.fromLTWH(5, 11, 14, 9), const Radius.circular(2)),
      stroke,
    );
    canvas.drawCircle(const Offset(12, 15), 1.5, stroke);
    canvas.drawLine(const Offset(12, 15), const Offset(12, 17), stroke);
  }

  void _personIcon(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 8), 4, stroke);
    canvas.drawLine(const Offset(4, 17), const Offset(20, 17), stroke);
    final body = Path()
      ..moveTo(6, 21)
      ..lineTo(6, 17)
      ..lineTo(18, 17)
      ..lineTo(18, 21);
    canvas.drawPath(body, stroke);
  }

  void _phone(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawRRect(
      RRect.fromRectAndRadius(const Rect.fromLTWH(8, 3, 8, 18), const Radius.circular(2)),
      stroke,
    );
    canvas.drawLine(const Offset(10, 6), const Offset(14, 6), stroke);
  }

  void _eyeVisible(Canvas canvas, Paint stroke, Paint fill) {
    final eye = Path()
      ..moveTo(2, 12)
      ..quadraticBezierTo(12, 5, 22, 12)
      ..quadraticBezierTo(12, 19, 2, 12);
    canvas.drawPath(eye, stroke);
    canvas.drawCircle(const Offset(12, 12), 3, stroke);
  }

  void _eyeHidden(Canvas canvas, Paint stroke, Paint fill) {
    final eye = Path()
      ..moveTo(2, 12)
      ..quadraticBezierTo(12, 5, 22, 12)
      ..quadraticBezierTo(12, 19, 2, 12);
    canvas.drawPath(eye, stroke);
    canvas.drawCircle(const Offset(12, 12), 3, stroke);
    canvas.drawLine(const Offset(5, 6), const Offset(19, 18), stroke);
  }

  void _verified(Canvas canvas, Paint stroke, Paint fill) {
    final hexagon = Path()
      ..moveTo(12, 3)
      ..lineTo(20, 7)
      ..lineTo(20, 16)
      ..lineTo(12, 21)
      ..lineTo(4, 16)
      ..lineTo(4, 7)
      ..close();
    if (fill.color.a > 0) {
      canvas.drawPath(hexagon, fill);
    }
    canvas.drawPath(hexagon, stroke);
    final check = Path()
      ..moveTo(7, 12.5)
      ..lineTo(10.5, 16)
      ..lineTo(17, 9);
    canvas.drawPath(check, stroke);
  }

  void _googleLetter(Canvas canvas, Paint stroke, Paint fill) {
    canvas.drawCircle(const Offset(12, 12), 9, stroke);
    final g = Path()
      ..moveTo(14, 7)
      ..lineTo(19, 7)
      ..lineTo(19, 17)
      ..lineTo(10, 17)
      ..lineTo(10, 12)
      ..lineTo(14, 12);
    canvas.drawPath(g, stroke);
  }

  @override
  bool shouldRepaint(covariant _GedeTrekIconPainter oldDelegate) {
    return oldDelegate.glyph != glyph ||
        oldDelegate.color != color ||
        oldDelegate.strokeWidth != strokeWidth ||
        oldDelegate.filled != filled;
  }
}
