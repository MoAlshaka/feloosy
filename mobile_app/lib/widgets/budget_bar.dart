import 'package:flutter/material.dart';

import '../core/money.dart';
import '../core/theme.dart';

class BudgetBar extends StatelessWidget {
  const BudgetBar({
    super.key,
    required this.label,
    required this.spentMinor,
    required this.limitMinor,
    required this.percent,
    required this.state,
    this.currency,
    this.color,
    this.onTap,
  });

  final String label;
  final int spentMinor;
  final int limitMinor;
  final double percent;
  final String state;
  final String? currency;
  final Color? color;
  final VoidCallback? onTap;

  Color get _tone => switch (state) {
        'over' => Tokens.danger,
        'warn' => Tokens.warn,
        _ => Tokens.primary,
      };

  @override
  Widget build(BuildContext context) {
    final width = (percent.clamp(0, 100)) / 100;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(Tokens.radiusSm),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 7),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                if (color != null) ...[
                  Container(
                    width: 8,
                    height: 8,
                    decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(3)),
                  ),
                  const SizedBox(width: 8),
                ],
                Expanded(
                  child: Text(label, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600)),
                ),
                Text(
                  '${Money.format(spentMinor, currency: currency)} / ${Money.format(limitMinor, currency: currency)}',
                  style: const TextStyle(fontSize: 11.5, color: Tokens.textMute),
                  textDirection: TextDirection.ltr,
                ),
              ],
            ),
            const SizedBox(height: 7),
            ClipRRect(
              borderRadius: BorderRadius.circular(99),
              child: LinearProgressIndicator(
                value: width.toDouble(),
                minHeight: 7,
                backgroundColor: Tokens.surface3,
                valueColor: AlwaysStoppedAnimation<Color>(_tone),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
