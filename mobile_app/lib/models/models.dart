/// Plain data models. Every number that is money arrives twice from the API:
/// a decimal string for display and integer minor units for arithmetic. The
/// app only ever calculates with the integer.
library;

int _asInt(dynamic value) {
  if (value is int) return value;
  if (value is num) return value.round();
  if (value is String) return int.tryParse(value) ?? 0;
  return 0;
}

double _asDouble(dynamic value) {
  if (value is double) return value;
  if (value is num) return value.toDouble();
  if (value is String) return double.tryParse(value) ?? 0;
  return 0;
}

String _asString(dynamic value, [String fallback = '']) =>
    value is String ? value : (value == null ? fallback : value.toString());

DateTime? _asDate(dynamic value) => value is String ? DateTime.tryParse(value) : null;

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.baseCurrency,
    required this.locale,
    this.dailyNudgeEnabled = true,
    this.dailyNudgeTime = '21:00',
    this.remindBeforeDays = 2,
  });

  final int id;
  final String name;
  final String email;
  final String baseCurrency;
  final String locale;
  final bool dailyNudgeEnabled;
  final String dailyNudgeTime;
  final int remindBeforeDays;

  factory AppUser.fromJson(Map<String, dynamic> json) => AppUser(
        id: _asInt(json['id']),
        name: _asString(json['name']),
        email: _asString(json['email']),
        baseCurrency: _asString(json['base_currency'], 'EGP'),
        locale: _asString(json['locale'], 'ar'),
        dailyNudgeEnabled: json['daily_nudge_enabled'] == true,
        dailyNudgeTime: _asString(json['daily_nudge_time'], '21:00'),
        remindBeforeDays: _asInt(json['remind_before_days']),
      );
}

class Account {
  const Account({
    required this.id,
    required this.name,
    required this.type,
    required this.currency,
    required this.balanceMinor,
    required this.color,
    required this.icon,
  });

  final int id;
  final String name;
  final String type;
  final String currency;
  final int balanceMinor;
  final String color;
  final String icon;

  factory Account.fromJson(Map<String, dynamic> json) => Account(
        id: _asInt(json['id']),
        name: _asString(json['name']),
        type: _asString(json['type'], 'cash'),
        currency: _asString(json['currency_code'], 'EGP'),
        balanceMinor: _asInt(json['balance_minor']),
        color: _asString(json['color'], '#2DD4BF'),
        icon: _asString(json['icon'], 'wallet'),
      );
}

class Category {
  const Category({
    required this.id,
    required this.name,
    required this.type,
    required this.color,
    required this.icon,
  });

  final int id;
  final String name;
  final String type;
  final String color;
  final String icon;

  factory Category.fromJson(Map<String, dynamic> json) => Category(
        id: _asInt(json['id']),
        name: _asString(json['name'] ?? json['name_ar']),
        type: _asString(json['type'], 'expense'),
        color: _asString(json['color'], '#2DD4BF'),
        icon: _asString(json['icon'], 'tag'),
      );
}

class TxAccountRef {
  const TxAccountRef({required this.id, required this.name, required this.currency});
  final int id;
  final String name;
  final String currency;

  factory TxAccountRef.fromJson(Map<String, dynamic>? json) => TxAccountRef(
        id: _asInt(json?['id']),
        name: _asString(json?['name']),
        currency: _asString(json?['currency_code'], 'EGP'),
      );
}

class Tx {
  const Tx({
    required this.id,
    required this.type,
    required this.amountMinor,
    required this.currency,
    required this.baseAmountMinor,
    required this.occurredOn,
    this.note,
    this.account,
    this.category,
    this.transferAccount,
    this.transferAmountMinor,
    this.transferCurrency,
    this.isRecurring = false,
  });

  final int id;
  final String type;
  final int amountMinor;
  final String currency;
  final int baseAmountMinor;
  final DateTime occurredOn;
  final String? note;
  final TxAccountRef? account;
  final Category? category;
  final TxAccountRef? transferAccount;
  final int? transferAmountMinor;
  final String? transferCurrency;
  final bool isRecurring;

  bool get isIncome => type == 'income';
  bool get isExpense => type == 'expense';
  bool get isTransfer => type == 'transfer';

  String get title {
    if (isTransfer) {
      return '${account?.name ?? ''} ← ${transferAccount?.name ?? ''}';
    }
    return note?.isNotEmpty == true ? note! : (category?.name ?? '');
  }

  factory Tx.fromJson(Map<String, dynamic> json) => Tx(
        id: _asInt(json['id']),
        type: _asString(json['type'], 'expense'),
        amountMinor: _asInt(json['amount_minor']),
        currency: _asString(json['currency_code'], 'EGP'),
        baseAmountMinor: _asInt(json['base_amount_minor']),
        occurredOn: _asDate(json['occurred_on']) ?? DateTime.now(),
        note: json['note'] as String?,
        account: json['account'] is Map<String, dynamic> ? TxAccountRef.fromJson(json['account'] as Map<String, dynamic>) : null,
        category: json['category'] is Map<String, dynamic> ? Category.fromJson(json['category'] as Map<String, dynamic>) : null,
        transferAccount: json['transfer_account'] is Map<String, dynamic>
            ? TxAccountRef.fromJson(json['transfer_account'] as Map<String, dynamic>)
            : null,
        transferAmountMinor: json['transfer_amount_minor'] == null ? null : _asInt(json['transfer_amount_minor']),
        transferCurrency: json['transfer_currency_code'] as String?,
        isRecurring: json['is_recurring'] == true,
      );
}

class Budget {
  const Budget({
    required this.id,
    required this.categoryId,
    required this.category,
    required this.color,
    required this.month,
    required this.amountMinor,
    required this.spentMinor,
    required this.remainingMinor,
    required this.percent,
    required this.state,
    required this.alertThreshold,
  });

  final int id;
  final int categoryId;
  final String category;
  final String color;
  final String month;
  final int amountMinor;
  final int spentMinor;
  final int remainingMinor;
  final double percent;
  final String state;
  final int alertThreshold;

  factory Budget.fromJson(Map<String, dynamic> json) => Budget(
        id: _asInt(json['id']),
        categoryId: _asInt(json['category_id']),
        category: _asString(json['category']),
        color: _asString(json['color'], '#2DD4BF'),
        month: _asString(json['month']),
        amountMinor: _asInt(json['amount_minor']),
        spentMinor: _asInt(json['spent_minor']),
        remainingMinor: _asInt(json['remaining_minor']),
        percent: _asDouble(json['percent']),
        state: _asString(json['state'], 'ok'),
        alertThreshold: _asInt(json['alert_threshold']),
      );
}

/// Spending in a category the user has not budgeted. The budgets screen shows
/// these separately so its total never hides the biggest expense of the month.
class UnbudgetedSlice {
  const UnbudgetedSlice({
    required this.categoryId,
    required this.name,
    required this.color,
    required this.spentMinor,
    required this.entries,
  });

  final int? categoryId;
  final String name;
  final String color;
  final int spentMinor;
  final int entries;

  factory UnbudgetedSlice.fromJson(Map<String, dynamic> json) => UnbudgetedSlice(
        categoryId: json['category_id'] == null ? null : _asInt(json['category_id']),
        name: _asString(json['category']),
        color: _asString(json['color'], '#5B6B7C'),
        spentMinor: _asInt(json['spent_minor']),
        entries: _asInt(json['entries']),
      );
}

class Goal {
  const Goal({
    required this.id,
    required this.name,
    required this.targetMinor,
    required this.savedMinor,
    required this.percent,
    required this.monthlyNeededMinor,
    required this.targetDate,
    required this.daysLeft,
    required this.done,
    required this.color,
  });

  final int id;
  final String name;
  final int targetMinor;
  final int savedMinor;
  final double percent;
  final int monthlyNeededMinor;
  final DateTime targetDate;
  final int daysLeft;
  final bool done;
  final String color;

  factory Goal.fromJson(Map<String, dynamic> json) => Goal(
        id: _asInt(json['id']),
        name: _asString(json['name']),
        targetMinor: _asInt(json['target_minor']),
        savedMinor: _asInt(json['saved_minor']),
        percent: _asDouble(json['percent']),
        monthlyNeededMinor: _asInt(json['monthly_needed_minor']),
        targetDate: _asDate(json['target_date']) ?? DateTime.now(),
        daysLeft: _asInt(json['days_left']),
        done: json['done'] == true,
        color: _asString(json['color'], '#F0B45A'),
      );
}

class Installment {
  const Installment({
    required this.id,
    required this.sequence,
    required this.dueDate,
    required this.amountMinor,
    required this.paid,
    required this.overdue,
  });

  final int id;
  final int sequence;
  final DateTime dueDate;
  final int amountMinor;
  final bool paid;
  final bool overdue;

  factory Installment.fromJson(Map<String, dynamic> json) => Installment(
        id: _asInt(json['id']),
        sequence: _asInt(json['sequence']),
        dueDate: _asDate(json['due_date']) ?? DateTime.now(),
        amountMinor: _asInt(json['amount_minor']),
        paid: json['paid'] == true || json['paid_at'] != null,
        overdue: json['overdue'] == true,
      );
}

class Debt {
  const Debt({
    required this.id,
    required this.direction,
    required this.counterparty,
    required this.totalMinor,
    required this.currency,
    required this.paidMinor,
    required this.remainingMinor,
    required this.percent,
    required this.overdue,
    this.nextDue,
  });

  final int id;
  final String direction;
  final String counterparty;
  final int totalMinor;
  final String currency;
  final int paidMinor;
  final int remainingMinor;
  final double percent;
  final int overdue;
  final Installment? nextDue;

  bool get owedByMe => direction == 'owed_by_me';

  factory Debt.fromJson(Map<String, dynamic> json) => Debt(
        id: _asInt(json['id']),
        direction: _asString(json['direction'], 'owed_by_me'),
        counterparty: _asString(json['counterparty']),
        totalMinor: _asInt(json['total_minor']),
        currency: _asString(json['currency_code'], 'EGP'),
        paidMinor: _asInt(json['paid_minor']),
        remainingMinor: _asInt(json['remaining_minor']),
        percent: _asDouble(json['percent']),
        overdue: _asInt(json['overdue']),
        nextDue: json['next_due'] is Map<String, dynamic>
            ? Installment.fromJson({
                ...json['next_due'] as Map<String, dynamic>,
                'paid': false,
              })
            : null,
      );
}

class MonthPoint {
  const MonthPoint({required this.month, required this.incomeMinor, required this.expenseMinor});
  final int month;
  final int incomeMinor;
  final int expenseMinor;

  factory MonthPoint.fromJson(Map<String, dynamic> json) => MonthPoint(
        month: _asInt(json['month']),
        incomeMinor: _asInt(json['income_minor']),
        expenseMinor: _asInt(json['expense_minor']),
      );
}

class CategorySlice {
  const CategorySlice({required this.name, required this.color, required this.totalMinor, required this.percent});
  final String name;
  final String color;
  final int totalMinor;
  final double percent;

  factory CategorySlice.fromJson(Map<String, dynamic> json) => CategorySlice(
        name: _asString(json['name']),
        color: _asString(json['color'], '#2DD4BF'),
        totalMinor: _asInt(json['total_minor']),
        percent: _asDouble(json['percent']),
      );
}

class QuickTemplate {
  const QuickTemplate({
    required this.categoryId,
    required this.name,
    required this.color,
    required this.amountMinor,
    required this.currency,
  });

  final int categoryId;
  final String name;
  final String color;
  final int amountMinor;
  final String currency;

  factory QuickTemplate.fromJson(Map<String, dynamic> json) => QuickTemplate(
        categoryId: _asInt(json['category_id']),
        name: _asString(json['name']),
        color: _asString(json['color'], '#2DD4BF'),
        amountMinor: _asInt(json['amount_minor']),
        currency: _asString(json['currency_code'], 'EGP'),
      );
}
