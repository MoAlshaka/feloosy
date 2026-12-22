import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/formatters.dart';
import '../core/theme.dart';
import '../models/models.dart';
import '../widgets/budget_bar.dart';
import '../widgets/empty_state.dart';
import '../widgets/money_text.dart';
import '../widgets/section_card.dart';
import 'accounts_screen.dart';
import 'debts_screen.dart';
import 'exchange_rates_screen.dart';

Color hexColor(String hex) {
  final parsed = int.tryParse(hex.replaceAll('#', ''), radix: 16);
  return parsed == null ? Tokens.primary : Color(0xFF000000 | parsed);
}

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key, required this.onQuickAction});

  final void Function(String type) onQuickAction;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return RefreshIndicator(
      color: Tokens.primary,
      backgroundColor: Tokens.surface2,
      onRefresh: () => app.refresh(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        children: [
          _Header(name: app.user?.name ?? ''),
          if (app.offline) _Banner(text: s.offlineBanner, tone: Tokens.warn, icon: Icons.cloud_off_outlined),
          if (app.pendingCount > 0)
            _Banner(
              text: '${s.pendingBanner} (${app.pendingCount})',
              tone: Tokens.gold,
              icon: Icons.sync_problem_outlined,
              action: TextButton(onPressed: () => app.flushPending(), child: Text(s.retry)),
            ),
          const SizedBox(height: 12),
          _BalanceCard(app: app),
          const SizedBox(height: 14),
          Row(
            children: [
              _action(context, app.s.expense, Icons.arrow_upward, Tokens.danger, () => onQuickAction('expense')),
              const SizedBox(width: 10),
              _action(context, app.s.income, Icons.arrow_downward, Tokens.ok, () => onQuickAction('income')),
              const SizedBox(width: 10),
              _action(context, app.s.transfer, Icons.swap_horiz, Tokens.primary, () => onQuickAction('transfer')),
            ],
          ),
          if (app.templates.isNotEmpty) ...[
            const SizedBox(height: 18),
            _TemplatesRow(app: app),
          ],
          const SizedBox(height: 18),
          SectionCard(
            title: s.budgetProgress,
            subtitle: Dates.monthLabel(DateTime.now(), arabic: app.isArabic),
            child: app.budgets.isEmpty
                ? EmptyState(text: s.setBudget, icon: Icons.pie_chart_outline)
                : Column(
                    children: [
                      for (final budget in app.budgets.take(3))
                        BudgetBar(
                          label: budget.category,
                          spentMinor: budget.spentMinor,
                          limitMinor: budget.amountMinor,
                          percent: budget.percent,
                          state: budget.state,
                          currency: app.baseCurrency,
                          color: hexColor(budget.color),
                        ),
                    ],
                  ),
          ),
          const SizedBox(height: 14),
          _DebtsSummary(app: app),
          const SizedBox(height: 14),
          SectionCard(
            title: s.recent,
            child: app.transactions.isEmpty
                ? EmptyState(text: s.noTransactionsYet, icon: Icons.receipt_long_outlined)
                : Column(
                    children: [
                      for (final tx in app.transactions.take(6)) TxRow(tx: tx),
                    ],
                  ),
          ),
        ],
      ),
    );
  }

  Widget _action(BuildContext context, String label, IconData icon, Color color, VoidCallback onTap) {
    return Expanded(
      child: Material(
        color: Tokens.surface,
        borderRadius: BorderRadius.circular(14),
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: onTap,
          child: Container(
            padding: const EdgeInsets.symmetric(vertical: 14),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: Tokens.lineSoft),
            ),
            child: Column(
              children: [
                Icon(icon, color: color, size: 20),
                const SizedBox(height: 6),
                Text(label, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class TxRow extends StatelessWidget {
  const TxRow({super.key, required this.tx});

  final Tx tx;

  @override
  Widget build(BuildContext context) {
    final color = tx.isIncome ? Tokens.ok : (tx.isExpense ? Tokens.danger : Tokens.textDim);
    final icon = tx.isTransfer ? Icons.swap_horiz : (tx.isIncome ? Icons.south_west : Icons.north_east);

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        children: [
          Container(
            width: 34,
            height: 34,
            decoration: BoxDecoration(color: Tokens.surface2, borderRadius: BorderRadius.circular(10)),
            child: Icon(icon, size: 16, color: color),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(tx.title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600)),
                Text(
                  '${Dates.dayLabel(tx.occurredOn, arabic: true)} · ${tx.account?.name ?? ''}',
                  style: const TextStyle(fontSize: 11, color: Tokens.textMute),
                ),
              ],
            ),
          ),
          MoneyText(
            tx.amountMinor,
            currency: tx.currency,
            signed: true,
            style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: color),
          ),
        ],
      ),
    );
  }
}

class _Header extends StatelessWidget {
  const _Header({required this.name});

  final String name;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final hour = DateTime.now().hour;
    final greeting = app.isArabic
        ? (hour < 12 ? 'صباح الخير' : 'مساء الخير')
        : (hour < 12 ? 'Good morning' : 'Good evening');
    final first = name.isEmpty ? '' : name.split(' ').first;

    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(app.s.appName, style: const TextStyle(fontSize: 13, color: Tokens.textMute, fontWeight: FontWeight.w600)),
              const SizedBox(height: 2),
              Text('$greeting، $first', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
            ],
          ),
        ),
        IconButton(
          onPressed: () => app.setLocale(app.isArabic ? 'en' : 'ar'),
          icon: const Icon(Icons.translate, size: 20),
          tooltip: app.s.language,
        ),
        IconButton(
          onPressed: () => app.refresh(),
          icon: app.loading
              ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Tokens.primary))
              : const Icon(Icons.refresh, size: 20),
        ),
      ],
    );
  }
}

class _Banner extends StatelessWidget {
  const _Banner({required this.text, required this.tone, required this.icon, this.action});

  final String text;
  final Color tone;
  final IconData icon;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(top: 10),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: tone.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: tone.withValues(alpha: 0.3)),
      ),
      child: Row(
        children: [
          Icon(icon, size: 16, color: tone),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: TextStyle(fontSize: 12, color: tone))),
          if (action != null) action!,
        ],
      ),
    );
  }
}

class _BalanceCard extends StatelessWidget {
  const _BalanceCard({required this.app});

  final AppState app;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: const Color(0xFF1F2E3C)),
        gradient: const RadialGradient(
          center: Alignment(0.8, -1.1),
          radius: 1.6,
          colors: [Color(0x332DD4BF), Color(0xFF121C27), Color(0xFF0E1620)],
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(app.s.totalBalance, style: const TextStyle(fontSize: 12.5, color: Tokens.textDim)),
          const SizedBox(height: 6),
          MoneyText(
            app.totalBalanceMinor,
            currency: app.baseCurrency,
            style: const TextStyle(fontSize: 32, fontWeight: FontWeight.w800, letterSpacing: -0.8),
          ),
          if (app.hasRateGap)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: InkWell(
                onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const ExchangeRatesScreen())),
                child: Text(
                  app.s.pick('فيه حساب من غير سعر صرف — اضغط لإضافته', 'An account has no rate — tap to add'),
                  style: const TextStyle(fontSize: 11.5, color: Tokens.warn, decoration: TextDecoration.underline),
                ),
              ),
            ),
          const SizedBox(height: 16),
          Row(
            children: [
              _MiniStat(label: app.s.income, value: app.summaryInt('income_minor'), currency: app.baseCurrency, color: Tokens.ok),
              _MiniStat(label: app.s.expense, value: app.summaryInt('expense_minor'), currency: app.baseCurrency, color: Tokens.danger),
              _MiniStat(label: app.s.net, value: app.summaryInt('net_minor'), currency: app.baseCurrency, color: Tokens.text),
            ],
          ),
          const SizedBox(height: 14),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final account in app.accounts.take(4))
                InkWell(
                  borderRadius: BorderRadius.circular(10),
                  onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const AccountsScreen())),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Tokens.lineSoft),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 7,
                          height: 7,
                          decoration: BoxDecoration(color: hexColor(account.color), shape: BoxShape.circle),
                        ),
                        const SizedBox(width: 6),
                        Text(account.name, style: const TextStyle(fontSize: 11.5, color: Tokens.textDim)),
                        const SizedBox(width: 6),
                        MoneyText(
                          account.balanceMinor,
                          currency: account.currency,
                          style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
                        ),
                      ],
                    ),
                  ),
                ),
              InkWell(
                borderRadius: BorderRadius.circular(10),
                onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const AccountsScreen())),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                  decoration: BoxDecoration(
                    color: Tokens.primary.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: Tokens.primary.withValues(alpha: 0.35)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.add, size: 14, color: Tokens.primary),
                      const SizedBox(width: 4),
                      Text(
                        app.accounts.isEmpty
                            ? app.s.pick('إضافة حساب', 'Add account')
                            : app.s.accounts,
                        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Tokens.primary),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _MiniStat extends StatelessWidget {
  const _MiniStat({required this.label, required this.value, required this.currency, required this.color});

  final String label;
  final int value;
  final String currency;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
          const SizedBox(height: 3),
          MoneyText(value, currency: currency, style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: color)),
        ],
      ),
    );
  }
}

class _TemplatesRow extends StatelessWidget {
  const _TemplatesRow({required this.app});

  final AppState app;

  Future<void> _record(BuildContext context, QuickTemplate template) async {
    final ok = await app.addTransaction(
      type: 'expense',
      accountId: app.accounts.isEmpty ? 0 : app.accounts.first.id,
      categoryId: template.categoryId,
      amountMinor: template.amountMinor,
      currency: template.currency,
      occurredOn: DateTime.now(),
      note: template.name,
    );

    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(ok ? app.s.saved : (app.error ?? app.s.error)), duration: const Duration(seconds: 2)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(bottom: 8, right: 4, left: 4),
          child: Text(app.s.templates, style: const TextStyle(fontSize: 12.5, color: Tokens.textDim, fontWeight: FontWeight.w600)),
        ),
        SizedBox(
          height: 62,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: app.templates.length,
            separatorBuilder: (_, __) => const SizedBox(width: 8),
            itemBuilder: (context, index) {
              final template = app.templates[index];
              return Material(
                color: Tokens.surface2,
                borderRadius: BorderRadius.circular(14),
                child: InkWell(
                  borderRadius: BorderRadius.circular(14),
                  onTap: () => _record(context, template),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: Tokens.lineSoft),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(template.name, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
                        const SizedBox(height: 3),
                        MoneyText(
                          template.amountMinor,
                          currency: template.currency,
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Tokens.primary),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}

class _DebtsSummary extends StatelessWidget {
  const _DebtsSummary({required this.app});

  final AppState app;

  int _int(dynamic value) {
    if (value is num) return value.round();
    if (value is String) return int.tryParse(value) ?? 0;
    return 0;
  }

  @override
  Widget build(BuildContext context) {
    if (app.debtTotals.isEmpty) {
      return const SizedBox.shrink();
    }

    return Material(
      color: Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const DebtsScreen())),
        child: SectionCard(
          title: app.s.debts,
          action: Icon(
            app.isArabic ? Icons.chevron_left : Icons.chevron_right,
            size: 20,
            color: Tokens.textMute,
          ),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(app.s.owedByMe, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                    const SizedBox(height: 3),
                    MoneyText(_int(app.debtTotals['owed_by_me_minor']),
                        currency: app.baseCurrency,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Tokens.danger)),
                  ],
                ),
              ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(app.s.owedToMe, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                    const SizedBox(height: 3),
                    MoneyText(_int(app.debtTotals['owed_to_me_minor']),
                        currency: app.baseCurrency,
                        style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Tokens.ok)),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
