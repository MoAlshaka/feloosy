import 'package:feloosy/core/money.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('Money', () {
    test('formats minor units with the currency symbol', () {
      expect(Money.format(123456, currency: 'EGP'), '1,234.56 ج.م');
      expect(Money.format(5, currency: 'EGP'), '0.05 ج.م');
      expect(Money.format(-1200, currency: 'EGP', withSymbol: false), '−12.00');
    });

    test('respects currencies with three decimals', () {
      expect(Money.format(12345, currency: 'KWD', withSymbol: false), '12.345');
      expect(Money.toApi(12345, currency: 'KWD'), '12.345');
    });

    test('parses typed amounts into minor units', () {
      expect(Money.parse('1,250.5'), 125050);
      expect(Money.parse('30'), 3000);
      expect(Money.parse(''), 0);
      expect(Money.parse('abc'), 0);
    });

    test('round trips through the API string', () {
      expect(Money.toApi(125050), '1250.50');
      expect(Money.parse(Money.toApi(125050)), 125050);
    });

    test('compacts large numbers for tight spaces', () {
      // 83,000.00 and 2,500,000.00 are compacted; 8,300.00 stays exact.
      expect(Money.compact(8300000), contains('k'));
      expect(Money.compact(250000000), contains('M'));
      expect(Money.compact(830000, currency: 'EGP'), contains('8,300'));
    });
  });
}
