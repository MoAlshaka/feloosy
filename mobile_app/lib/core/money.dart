/// Money is always handled as integer minor units (piastres, cents) so that
/// nothing in the app ever loses a piastre to floating point rounding.
class Money {
  const Money._();

  static const Map<String, int> _units = {
    'EGP': 2,
    'USD': 2,
    'EUR': 2,
    'SAR': 2,
    'AED': 2,
    'GBP': 2,
    'KWD': 3,
    'QAR': 2,
    'TRY': 2,
  };

  static const Map<String, String> symbols = {
    'EGP': 'ج.م',
    'USD': r'$',
    'EUR': '€',
    'SAR': 'ر.س',
    'AED': 'د.إ',
    'GBP': '£',
    'KWD': 'د.ك',
    'QAR': 'ر.ق',
    'TRY': '₺',
  };

  static int unitOf(String? code) => _units[(code ?? 'EGP').toUpperCase()] ?? 2;

  static String symbolOf(String? code) => symbols[(code ?? 'EGP').toUpperCase()] ?? (code ?? '');

  /// "1,234.56" from 123456.
  static String format(int minor, {String? currency, bool withSymbol = true, bool decimals = true}) {
    final unit = unitOf(currency);
    final negative = minor < 0;
    final digits = minor.abs().toString().padLeft(unit + 1, '0');
    final whole = unit == 0 ? digits : digits.substring(0, digits.length - unit);
    final fraction = unit == 0 ? '' : digits.substring(digits.length - unit);
    final grouped = _group(whole);

    var text = grouped;
    if (decimals && fraction.isNotEmpty) {
      text = '$grouped.$fraction';
    }
    if (negative) {
      text = '−$text';
    }
    if (!withSymbol) {
      return text;
    }
    return '$text ${symbolOf(currency)}';
  }

  /// 8.3k / 1.2M for tight spaces.
  static String compact(int minor, {String? currency}) {
    final major = minor / (unitOf(currency) == 0 ? 1 : _pow10(unitOf(currency)));
    final abs = major.abs();
    String body;
    if (abs >= 1000000) {
      body = '${_trim(major / 1000000)}M';
    } else if (abs >= 10000) {
      body = '${_trim(major / 1000)}k';
    } else {
      return format(minor, currency: currency);
    }
    return '$body ${symbolOf(currency)}';
  }

  static int _pow10(int power) {
    var value = 1;
    for (var i = 0; i < power; i++) {
      value *= 10;
    }
    return value;
  }

  static String _trim(double value) {
    final text = value.toStringAsFixed(1);
    return text.endsWith('.0') ? text.substring(0, text.length - 2) : text;
  }

  static String _group(String digits) {
    final buffer = StringBuffer();
    for (var i = 0; i < digits.length; i++) {
      if (i > 0 && (digits.length - i) % 3 == 0) {
        buffer.write(',');
      }
      buffer.write(digits[i]);
    }
    return buffer.toString();
  }

  /// Turn typed text ("1,250.5") into minor units for the currency.
  static int parse(String input, {String? currency}) {
    final cleaned = input.replaceAll(',', '').replaceAll(' ', '').replaceAll('٫', '.');
    if (cleaned.isEmpty) {
      return 0;
    }
    final value = double.tryParse(cleaned);
    if (value == null) {
      return 0;
    }
    return (value * _pow10(unitOf(currency))).round();
  }

  /// Plain decimal string for the API ("1250.50").
  static String toApi(int minor, {String? currency}) {
    final unit = unitOf(currency);
    if (unit == 0) {
      return minor.toString();
    }
    final negative = minor < 0;
    final digits = minor.abs().toString().padLeft(unit + 1, '0');
    final whole = digits.substring(0, digits.length - unit);
    final fraction = digits.substring(digits.length - unit);
    return '${negative ? '-' : ''}$whole.$fraction';
  }
}
