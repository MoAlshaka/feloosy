import 'package:flutter/material.dart';

import '../core/money.dart';
import '../core/theme.dart';

/// One place that decides how money looks: tabular figures, the user's
/// currency symbol, and a colour for its sign.
class MoneyText extends StatelessWidget {
  const MoneyText(
    this.minor, {
    super.key,
    this.currency,
    this.style,
    this.signed = false,
    this.colorBySign = false,
    this.compact = false,
  });

  final int minor;
  final String? currency;
  final TextStyle? style;
  final bool signed;
  final bool colorBySign;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final text = compact
        ? Money.compact(minor, currency: currency)
        : Money.format(minor, currency: currency);

    Color? color;
    if (colorBySign) {
      color = minor > 0 ? Tokens.ok : (minor < 0 ? Tokens.danger : Tokens.textDim);
    }

    return Text(
      signed && minor > 0 ? '+$text' : text,
      style: (style ?? const TextStyle(fontSize: 15, fontWeight: FontWeight.w700))
          .copyWith(color: color ?? style?.color ?? Tokens.text, fontFeatures: const [FontFeature.tabularFigures()]),
      textDirection: TextDirection.ltr,
    );
  }
}
