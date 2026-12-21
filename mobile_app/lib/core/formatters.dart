/// Arabic-first date and number helpers. Kept local so the app needs no
/// locale data at runtime and works offline on a fresh install.
class Dates {
  const Dates._();

  static const List<String> _arMonths = [
    'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
    'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر',
  ];

  static const List<String> _arMonthsShort = [
    'ينا', 'فبر', 'مار', 'أبر', 'ماي', 'يون',
    'يول', 'أغس', 'سبت', 'أكت', 'نوف', 'ديس',
  ];

  static const List<String> _enMonths = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
  ];

  static const List<String> _enMonthsShort = [
    'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
    'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
  ];

  static const List<String> _arDays = ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد'];
  static const List<String> _enDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

  static String monthName(int month, {bool arabic = true}) =>
      (arabic ? _arMonths : _enMonths)[(month - 1).clamp(0, 11)];

  static String monthShort(int month, {bool arabic = true}) =>
      (arabic ? _arMonthsShort : _enMonthsShort)[(month - 1).clamp(0, 11)];

  static String dayName(int weekday, {bool arabic = true}) =>
      (arabic ? _arDays : _enDays)[(weekday - 1).clamp(0, 6)];

  static String monthLabel(DateTime date, {bool arabic = true}) =>
      '${monthName(date.month, arabic: arabic)} ${date.year}';

  static String dayLabel(DateTime date, {bool arabic = true}) =>
      '${date.day} ${monthShort(date.month, arabic: arabic)}';

  static String fullDate(DateTime date, {bool arabic = true}) =>
      '${date.day} ${monthName(date.month, arabic: arabic)} ${date.year}';

  /// dd/mm/yyyy, the one format every date field in the app uses, whatever
  /// language the interface is in.
  static String inputDate(DateTime date) =>
      '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year}';

  /// Reads a typed dd/mm/yyyy date, or null when it is not a real date.
  static DateTime? parseInputDate(String text) {
    final match = RegExp(r'^(\d{1,2})/(\d{1,2})/(\d{4})$').firstMatch(text.trim());
    if (match == null) return null;
    final day = int.parse(match.group(1)!);
    final month = int.parse(match.group(2)!);
    final year = int.parse(match.group(3)!);
    if (month < 1 || month > 12 || day < 1 || day > 31) return null;
    final date = DateTime(year, month, day);
    if (date.year != year || date.month != month || date.day != day) return null;
    return date;
  }

  static String iso(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';

  static DateTime? parseIso(String? value) => value == null ? null : DateTime.tryParse(value);

  static String relative(DateTime date, {bool arabic = true}) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final other = DateTime(date.year, date.month, date.day);
    final days = other.difference(today).inDays;

    if (days == 0) return arabic ? 'النهاردة' : 'Today';
    if (days == -1) return arabic ? 'أمس' : 'Yesterday';
    if (days == 1) return arabic ? 'بكرة' : 'Tomorrow';
    if (days > 1 && days <= 7) return arabic ? 'بعد $days أيام' : 'in $days days';
    if (days < -1 && days >= -7) return arabic ? 'من ${-days} أيام' : '${-days} days ago';
    return dayLabel(date, arabic: arabic);
  }
}
