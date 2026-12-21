import 'package:flutter_test/flutter_test.dart';
import 'package:feloosy/core/formatters.dart';

void main() {
  test('formats every date as dd/mm/yyyy', () {
    expect(Dates.inputDate(DateTime(2026, 3, 5)), '05/03/2026');
    expect(Dates.inputDate(DateTime(2026, 12, 25)), '25/12/2026');
  });

  test('reads a typed dd/mm/yyyy date', () {
    expect(Dates.parseInputDate('05/03/2026'), DateTime(2026, 3, 5));
    expect(Dates.parseInputDate('5/3/2026'), DateTime(2026, 3, 5));
  });

  test('reads 05/12/2026 as 5 December, not 12 May', () {
    expect(Dates.parseInputDate('05/12/2026'), DateTime(2026, 12, 5));
    expect(Dates.parseInputDate('05/12/2026')!.month, 12);
  });

  test('rejects impossible and half-typed dates', () {
    expect(Dates.parseInputDate('31/02/2026'), isNull);
    expect(Dates.parseInputDate('05/13/2026'), isNull);
    expect(Dates.parseInputDate('05/03'), isNull);
    expect(Dates.parseInputDate(''), isNull);
    expect(Dates.parseInputDate('2026-03-05'), isNull);
  });
}
