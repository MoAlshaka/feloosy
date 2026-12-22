import 'dart:convert';

import 'package:crypto/crypto.dart';
import 'package:flutter/foundation.dart' hide Category;
import 'package:uuid/uuid.dart';

import '../models/models.dart';
import 'api_client.dart';
import 'formatters.dart';
import 'storage.dart';
import 'strings.dart';

/// One store for the whole app: the session, the data the screens read and
/// the offline queue. Screens watch it and never call the API directly.
class AppState extends ChangeNotifier {
  AppState(this._store) {
    _api = ApiClient(baseUrl: _store.baseUrl());
    locale = _store.locale();
  }

  final Store _store;
  late ApiClient _api;
  final Uuid _uuid = const Uuid();

  AppUser? user;
  List<Account> accounts = [];
  List<Category> categories = [];
  List<Budget> budgets = [];
  List<UnbudgetedSlice> unbudgeted = [];
  List<QuickTemplate> templates = [];
  List<Tx> transactions = [];
  List<Goal> goals = [];
  List<Debt> debts = [];
  List<Map<String, dynamic>> exchangeRates = [];
  List<MonthPoint> monthly = [];
  List<CategorySlice> topExpense = [];
  List<CategorySlice> topIncome = [];

  Map<String, dynamic> summary = {};
  Map<String, dynamic> budgetTotals = {};
  Map<String, dynamic> debtTotals = {};

  int totalBalanceMinor = 0;
  bool hasRateGap = false;

  bool loading = false;
  bool offline = false;
  bool ready = false;
  String? error;
  String locale = 'ar';
  int pendingCount = 0;
  String? pinHash;
  bool biometricEnabled = false;
  bool unlocked = false;
  bool hasToken = false;

  S get s => S(locale == 'ar');
  bool get isArabic => locale == 'ar';
  bool get signedIn => user != null;
  bool get hasPin => pinHash != null && pinHash!.isNotEmpty;
  String get baseCurrency => user?.baseCurrency ?? 'EGP';
  String get serverUrl => _api.baseUrl;

  /// The user's own currency symbol, used by every money label.
  String get currency => baseCurrency;

  Future<void> init() async {
    locale = _store.locale();
    biometricEnabled = _store.biometricEnabled();
    pinHash = await _store.pinHash();
    pendingCount = _store.pending().length;

    final token = await _store.token();
    if (token == null || token.isEmpty) {
      unlocked = true;
      notifyListeners();
      return;
    }

    _api.token = token;
    hasToken = true;
    unlocked = !hasPin;

    final cached = _store.cachedBootstrap();
    if (cached != null) {
      _applyBootstrap(cached);
      ready = true;
      offline = true; // until the live call succeeds
    }

    notifyListeners();
    await refresh(silent: true);
  }

  // ---------------------------------------------------------------- session

  Future<void> login(String email, String password) async {
    await _guard(() async {
      final response = await _api.post('/login', {
        'email': email.trim(),
        'password': password,
        'device_name': 'feloosy-mobile',
      });

      final token = response['token'] as String?;
      if (token == null) {
        throw ApiException(422, s.pick('مفيش توكن في الرد', 'No token in the response'));
      }

      _api.token = token;
      hasToken = true;
      await _store.saveToken(token);
      await refresh();
      unlocked = true;
    });
  }

  Future<void> register(String name, String email, String password) async {
    await _guard(() async {
      final response = await _api.post('/register', {
        'name': name.trim(),
        'email': email.trim(),
        'password': password,
        'device_name': 'feloosy-mobile',
        'locale': locale,
      });

      final token = response['token'] as String?;
      if (token != null) {
        _api.token = token;
        hasToken = true;
        await _store.saveToken(token);
      }
      await refresh();
      unlocked = true;
    });
  }

  Future<void> logout() async {
    try {
      await _api.post('/logout');
    } catch (_) {
      // Signing out locally must work even with no connection.
    }
    await _store.wipe();
    _api.token = null;
    hasToken = false;
    user = null;
    accounts = [];
    categories = [];
    budgets = [];
    unbudgeted = [];
    templates = [];
    transactions = [];
    goals = [];
    debts = [];
    exchangeRates = [];
    monthly = [];
    topExpense = [];
    topIncome = [];
    summary = {};
    budgetTotals = {};
    debtTotals = {};
    totalBalanceMinor = 0;
    ready = false;
    offline = false;
    pendingCount = 0;
    unlocked = true;
    notifyListeners();
  }

  // ------------------------------------------------------------------- data

  Future<void> refresh({bool silent = false}) async {
    if (!silent) {
      loading = true;
      error = null;
      notifyListeners();
    }

    try {
      final payload = await _api.get('/bootstrap');
      _applyBootstrap(payload);
      await _store.saveBootstrap(payload);
      offline = false;
      ready = true;
      error = null;
      await loadTransactions();
      if (pendingCount > 0) {
        await flushPending();
      }
    } on ApiException catch (e) {
      if (e.isOffline) {
        offline = true;
        final cached = _store.cachedBootstrap();
        if (cached != null) {
          _applyBootstrap(cached);
          ready = true;
        }
      } else if (e.isUnauthenticated) {
        await logout();
      } else {
        error = e.message;
      }
    } finally {
      loading = false;
      notifyListeners();
    }
  }

  void _applyBootstrap(Map<String, dynamic> payload) {
    final userJson = payload['user'];
    if (userJson is Map<String, dynamic>) {
      user = AppUser.fromJson(userJson);
    }

    accounts = _list(payload['accounts']).map(Account.fromJson).toList();
    categories = _list(payload['categories']).map(Category.fromJson).toList();
    budgets = _list(payload['budgets']).map(Budget.fromJson).toList();
    unbudgeted = _list(payload['unbudgeted']).map(UnbudgetedSlice.fromJson).toList();
    templates = _list(payload['templates']).map(QuickTemplate.fromJson).toList();

    final total = payload['total_balance'];
    if (total is Map<String, dynamic>) {
      totalBalanceMinor = total['minor'] is num ? (total['minor'] as num).round() : 0;
      final missing = total['missing'];
      hasRateGap = missing is Map && missing.isNotEmpty;
    }

    summary = payload['summary'] is Map<String, dynamic> ? payload['summary'] as Map<String, dynamic> : {};
    budgetTotals = payload['budget_totals'] is Map<String, dynamic> ? payload['budget_totals'] as Map<String, dynamic> : {};
    debtTotals = payload['debt_totals'] is Map<String, dynamic> ? payload['debt_totals'] as Map<String, dynamic> : {};
  }

  List<Map<String, dynamic>> _list(dynamic value) {
    if (value is List) {
      return value.whereType<Map<String, dynamic>>().toList();
    }
    return const [];
  }

  int summaryInt(String key) {
    final value = summary[key];
    if (value is num) return value.round();
    if (value is String) return int.tryParse(value) ?? 0;
    return 0;
  }

  double summaryDouble(String key) {
    final value = summary[key];
    if (value is num) return value.toDouble();
    if (value is String) return double.tryParse(value) ?? 0;
    return 0;
  }

  Future<void> loadTransactions({String? from, String? to, String? type, int? accountId, String? q}) async {
    try {
      final response = await _api.get('/transactions', query: {
        if (from != null) 'from': from,
        if (to != null) 'to': to,
        if (type != null) 'type': type,
        if (accountId != null) 'account_id': accountId.toString(),
        if (q != null) 'q': q,
        'per_page': '60',
      });
      final data = response['data'];
      transactions = data is List
          ? data.whereType<Map<String, dynamic>>().map(Tx.fromJson).toList()
          : [];
      offline = false;
    } on ApiException catch (e) {
      if (e.isOffline) {
        offline = true;
      } else {
        error = e.message;
      }
    }
    notifyListeners();
  }

  /// Add an entry. With no connection it is queued and replayed later, so the
  /// user never loses a coffee they already paid for.
  Future<bool> addTransaction({
    required String type,
    required int accountId,
    int? categoryId,
    required int amountMinor,
    required String currency,
    required DateTime occurredOn,
    String? note,
    int? transferAccountId,
    int? transferAmountMinor,
    String? transferCurrency,
  }) async {
    final payload = <String, dynamic>{
      'type': type,
      'account_id': accountId,
      if (categoryId != null) 'category_id': categoryId,
      'amount': _amountString(amountMinor, currency),
      'occurred_on': Dates.iso(occurredOn),
      if (note != null && note.isNotEmpty) 'note': note,
      if (type == 'transfer' && transferAccountId != null) 'transfer_account_id': transferAccountId,
      if (type == 'transfer' && transferAmountMinor != null && transferAmountMinor > 0 && transferCurrency != null)
        'transfer_amount': _amountString(transferAmountMinor, transferCurrency),
      'client_uuid': _uuid.v4(),
    };

    try {
      await _api.post('/transactions', payload);
      offline = false;
      await refresh(silent: true);
      return true;
    } on ApiException catch (e) {
      if (e.isOffline) {
        final queue = _store.pending()..add(payload);
        await _store.setPending(queue);
        pendingCount = queue.length;
        offline = true;
        notifyListeners();
        return true;
      }
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> flushPending() async {
    final queue = _store.pending();
    if (queue.isEmpty) {
      pendingCount = 0;
      return;
    }

    final remaining = <Map<String, dynamic>>[];
    for (final payload in queue) {
      try {
        await _api.post('/transactions', payload);
      } on ApiException catch (e) {
        if (e.isOffline) {
          remaining.add(payload);
        }
        // A rejected payload (422) is dropped: retrying it forever helps nobody.
      }
    }

    await _store.setPending(remaining);
    pendingCount = remaining.length;
    if (remaining.isEmpty) {
      await refresh(silent: true);
    }
    notifyListeners();
  }

  Future<int?> addAccount({
    required String name,
    required String type,
    required String currencyCode,
    int openingBalanceMinor = 0,
  }) async {
    try {
      final response = await _api.post('/accounts', {
        'name': name.trim(),
        'type': type,
        'currency_code': currencyCode.toUpperCase(),
        'opening_balance': _amountString(openingBalanceMinor, currencyCode),
      });
      await refresh(silent: true);
      final account = response['account'];
      if (account is Map<String, dynamic> && account['id'] is num) {
        return (account['id'] as num).toInt();
      }
      return accounts.isNotEmpty ? accounts.last.id : 0;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return null;
    }
  }

  Future<bool> deleteAccount(int id) async {
    try {
      await _api.delete('/accounts/$id');
      await refresh(silent: true);
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> deleteTransaction(int id) async {
    try {
      await _api.delete('/transactions/$id');
      transactions.removeWhere((tx) => tx.id == id);
      await refresh(silent: true);
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
    }
  }

  Future<void> loadGoals() async {
    try {
      final response = await _api.get('/goals');
      goals = _list(response['goals']).map(Goal.fromJson).toList();
      notifyListeners();
    } on ApiException catch (_) {
      notifyListeners();
    }
  }

  Future<bool> addGoal({required String name, required int targetMinor, required DateTime targetDate}) async {
    try {
      await _api.post('/goals', {
        'name': name,
        'target': _amountString(targetMinor, baseCurrency),
        'target_date': Dates.iso(targetDate),
      });
      await loadGoals();
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<bool> contributeToGoal(int goalId, int amountMinor) async {
    try {
      await _api.post('/goals/$goalId/contribute', {
        'amount': _amountString(amountMinor, baseCurrency),
        'contributed_on': Dates.iso(DateTime.now()),
      });
      await loadGoals();
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> loadExchangeRates() async {
    try {
      final response = await _api.get('/currencies');
      exchangeRates = _list(response['rates']);
      notifyListeners();
    } on ApiException catch (_) {
      notifyListeners();
    }
  }

  Future<bool> addExchangeRate({
    required String currencyCode,
    required String rate,
    required DateTime effectiveDate,
  }) async {
    try {
      await _api.post('/currencies/rates', {
        'currency_code': currencyCode.toUpperCase(),
        'rate': rate.trim(),
        'effective_date': Dates.iso(effectiveDate),
      });
      await loadExchangeRates();
      await refresh(silent: true);
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<bool> deleteExchangeRate(int id) async {
    try {
      await _api.delete('/currencies/rates/$id');
      await loadExchangeRates();
      await refresh(silent: true);
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> loadDebts() async {
    try {
      final response = await _api.get('/debts');
      debts = _list(response['debts']).map(Debt.fromJson).toList();
      final totals = response['totals'];
      if (totals is Map<String, dynamic>) {
        debtTotals = totals;
      }
      notifyListeners();
    } on ApiException catch (_) {
      notifyListeners();
    }
  }

  Future<bool> addDebt({
    required String direction,
    required String counterparty,
    required int totalMinor,
    required String currency,
    required int installments,
    required DateTime firstDue,
  }) async {
    try {
      await _api.post('/debts', {
        'direction': direction,
        'counterparty': counterparty,
        'total': _amountString(totalMinor, currency),
        'currency_code': currency,
        'installments_count': installments,
        'first_due_date': Dates.iso(firstDue),
      });
      await loadDebts();
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<bool> payInstallment(int installmentId, {int? accountId, bool createTransaction = true}) async {
    try {
      await _api.post('/installments/$installmentId/pay', {
        if (accountId != null) 'account_id': accountId,
        'create_transaction': createTransaction,
      });
      await loadDebts();
      await refresh(silent: true);
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> loadReports({int? month, int? year}) async {
    final now = DateTime.now();
    final targetYear = year ?? now.year;
    final targetMonth = month ?? now.month;
    final monthKey = '${targetYear.toString().padLeft(4, '0')}-${targetMonth.toString().padLeft(2, '0')}';

    try {
      final results = await Future.wait([
        _api.get('/reports/summary', query: {'month': monthKey}),
        _api.get('/reports/categories', query: {'month': monthKey}),
        _api.get('/reports/yearly', query: {'year': targetYear.toString()}),
      ]);

      final overview = results[0]['overview'];
      if (overview is Map<String, dynamic> && overview['current'] is Map<String, dynamic>) {
        summary = overview['current'] as Map<String, dynamic>;
      }

      topExpense = _list(results[1]['expense']).map(CategorySlice.fromJson).toList();
      topIncome = _list(results[1]['income']).map(CategorySlice.fromJson).toList();
      monthly = _list(results[2]['months']).map(MonthPoint.fromJson).toList();
      notifyListeners();
    } on ApiException catch (e) {
      if (e.isOffline) {
        offline = true;
      }
      notifyListeners();
    }
  }

  Future<bool> saveBudget({
    required int categoryId,
    required int amountMinor,
    required int month,
    required int year,
    int threshold = 80,
  }) async {
    try {
      await _api.post('/budgets', {
        'category_id': categoryId,
        'month': '${year.toString().padLeft(4, '0')}-${month.toString().padLeft(2, '0')}',
        'amount': _amountString(amountMinor, baseCurrency),
        'alert_threshold': threshold,
      });
      await refresh(silent: true);
      return true;
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
      return false;
    }
  }

  Future<void> updateProfile({
    String? name,
    bool? dailyNudge,
    String? nudgeTime,
    int? remindBefore,
    String? localeCode,
    String? baseCurrency,
  }) async {
    try {
      final response = await _api.patch('/me', {
        if (name != null) 'name': name,
        if (dailyNudge != null) 'daily_nudge_enabled': dailyNudge,
        if (nudgeTime != null) 'daily_nudge_time': nudgeTime,
        if (remindBefore != null) 'remind_before_days': remindBefore,
        if (localeCode != null) 'locale': localeCode,
        if (baseCurrency != null) 'base_currency': baseCurrency,
      });
      final updated = response['user'];
      if (updated is Map<String, dynamic>) {
        user = AppUser.fromJson(updated);
      }
      notifyListeners();
    } on ApiException catch (e) {
      error = e.message;
      notifyListeners();
    }
  }

  Future<void> setLocale(String value) async {
    locale = value;
    await _store.setLocale(value);
    notifyListeners();
    if (signedIn) {
      await updateProfile(localeCode: value);
    }
  }

  Future<void> setServerUrl(String value) async {
    _api.baseUrl = value;
    await _store.setBaseUrl(value);
    notifyListeners();
  }

  Future<bool> testConnection() async {
    try {
      await _api.get('/me');
      return true;
    } on ApiException catch (e) {
      // 401 still proves the server answered.
      return e.statusCode == 401;
    }
  }

  // -------------------------------------------------------------------- pin

  Future<void> setPin(String pin, {bool biometric = false}) async {
    final digest = sha256.convert(utf8.encode('feloosy:$pin')).toString();
    pinHash = digest;
    biometricEnabled = biometric;
    await _store.savePinHash(digest);
    await _store.setBiometricEnabled(biometric);
    unlocked = true;
    notifyListeners();
  }

  Future<void> removePin() async {
    pinHash = null;
    biometricEnabled = false;
    await _store.savePinHash(null);
    await _store.setBiometricEnabled(false);
    notifyListeners();
  }

  bool checkPin(String pin) {
    if (pinHash == null) return true;
    return sha256.convert(utf8.encode('feloosy:$pin')).toString() == pinHash;
  }

  void unlock() {
    unlocked = true;
    notifyListeners();
  }

  void lock() {
    if (hasPin) {
      unlocked = false;
      notifyListeners();
    }
  }

  String _amountString(int minor, String currency) {
    // Convert minor units to the decimal string the API expects.
    final unit = currency == 'KWD' ? 3 : 2;
    final negative = minor < 0;
    final digits = minor.abs().toString().padLeft(unit + 1, '0');
    final whole = digits.substring(0, digits.length - unit);
    final fraction = digits.substring(digits.length - unit);
    return '${negative ? '-' : ''}$whole.$fraction';
  }

  Future<void> _guard(Future<void> Function() action) async {
    loading = true;
    error = null;
    notifyListeners();
    try {
      await action();
    } on ApiException catch (e) {
      error = e.message;
      offline = e.isOffline;
    } finally {
      loading = false;
      notifyListeners();
    }
  }
}
