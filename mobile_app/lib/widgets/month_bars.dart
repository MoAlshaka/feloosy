import 'package:flutter/material.dart';

import '../core/formatters.dart';
import '../models/models.dart';
import '../core/theme.dart';

/// A small custom-painted bar chart: income and expense per month, no
/// dependency on a charting package.
class MonthBars extends StatelessWidget {
  const MonthBars({super.key, required this.points, this.arabic = true, this.height = 150});

  final List<MonthPoint> points;
  final bool arabic;
  final double height;

  @override
  Widget build(BuildContext context) {
    if (points.isEmpty) {
      return SizedBox(
        height: height,
        child: Center(child: Text(arabic ? 'مفيش بيانات' : 'No data', style: const TextStyle(color: Tokens.textMute))),
      );
    }

    return SizedBox(
      height: height,
      width: double.infinity,
      child: CustomPaint(painter: _BarsPainter(points, arabic)),
    );
  }
}

class _BarsPainter extends CustomPainter {
  _BarsPainter(this.points, this.arabic);

  final List<MonthPoint> points;
  final bool arabic;

  @override
  void paint(Canvas canvas, Size size) {
    const bottomPad = 18.0;
    const topPad = 6.0;
    final plotHeight = size.height - bottomPad - topPad;

    final grid = Paint()
      ..color = Tokens.lineSoft
      ..strokeWidth = 1;
    for (var i = 0; i <= 3; i++) {
      final y = topPad + plotHeight * i / 3;
      canvas.drawLine(Offset(0, y), Offset(size.width, y), grid);
    }

    var max = 1;
    for (final point in points) {
      max = [max, point.incomeMinor, point.expenseMinor].reduce((a, b) => a > b ? a : b);
    }

    final slot = size.width / points.length;
    final barWidth = (slot * 0.26).clamp(4.0, 14.0);
    final incomePaint = Paint()..color = Tokens.primary;
    final expensePaint = Paint()..color = const Color(0xFF3B4B5E);

    for (var i = 0; i < points.length; i++) {
      final point = points[i];
      final center = slot * i + slot / 2;

      final incomeHeight = point.incomeMinor <= 0 ? 0.0 : (point.incomeMinor / max) * plotHeight;
      final expenseHeight = point.expenseMinor <= 0 ? 0.0 : (point.expenseMinor / max) * plotHeight;

      if (incomeHeight > 0) {
        final rect = RRect.fromRectAndRadius(
          Rect.fromLTWH(center - barWidth - 1, topPad + plotHeight - incomeHeight, barWidth, incomeHeight),
          const Radius.circular(3),
        );
        canvas.drawRRect(rect, incomePaint);
      }
      if (expenseHeight > 0) {
        final rect = RRect.fromRectAndRadius(
          Rect.fromLTWH(center + 1, topPad + plotHeight - expenseHeight, barWidth, expenseHeight),
          const Radius.circular(3),
        );
        canvas.drawRRect(rect, expensePaint);
      }

      final label = Dates.monthShort(point.month, arabic: arabic);
      final painter = TextPainter(
        text: TextSpan(text: label, style: const TextStyle(color: Tokens.textMute, fontSize: 9.5)),
        textDirection: arabic ? TextDirection.rtl : TextDirection.ltr,
      )..layout();
      painter.paint(canvas, Offset(center - painter.width / 2, size.height - bottomPad + 4));
    }
  }

  @override
  bool shouldRepaint(covariant _BarsPainter oldDelegate) => oldDelegate.points != points;
}
