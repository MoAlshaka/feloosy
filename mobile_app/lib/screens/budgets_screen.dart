import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/formatters.dart';
import '../core/money.dart';
import '../core/theme.dart';
import '../widgets/budget_bar.dart';
import '../widgets/empty_state.dart';
import '../widgets/money_text.dart';
import '../widgets/section_card.dart';
import 'home_screen.dart';

class BudgetsScreen extends StatelessWidget {
  const BudgetsScreen({super.key});

  int _int(dynamic value) {
    if (value is num) return value.round();
    if (value is String) return int.tryParse(value) ?? 0;
    return 0;
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;
    final now = DateTime.now();

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 130),
      children: [
        Row(
          children: [
            Expanded(child: Text(s.budgets, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800))),
            Text(Dates.monthLabel(now, arabic: app.isArabic), style: const TextStyle(fontSize: 12, color: Tokens.textMute)),
          ],
        ),
        const SizedBox(height: 12),
        SectionCard(
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(s.planned, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                    const SizedBox(height: 4),
                    MoneyText(_int(app.budgetTotals['planned_minor']), currency: app.baseCurrency,
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
                  ],
                ),
              ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(s.spentInBudgeted, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                    const SizedBox(height: 4),
                    MoneyText(_int(app.budgetTotals['spent_minor']), currency: app.baseCurrency,
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: Tokens.danger)),
                  ],
                ),
              ),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(s.remaining, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                    const SizedBox(height: 4),
                    MoneyText(_int(app.budgetTotals['remaining_minor']), currency: app.baseCurrency,
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: Tokens.ok)),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 6),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 4),
          child: Text(
            '${s.unbudgeted}: ${Money.format(_int(app.budgetTotals['unbudgeted_minor']), currency: app.baseCurrency)} · '
            '${s.monthTotal}: ${Money.format(_int(app.budgetTotals['month_spent_minor']), currency: app.baseCurrency)}',
            style: const TextStyle(fontSize: 11.5, color: Tokens.textMute),
          ),
        ),
        const SizedBox(height: 14),
        if (app.budgets.isEmpty)
          SectionCard(child: EmptyState(text: s.setBudget, icon: Icons.pie_chart_outline))
        else
          SectionCard(
            title: s.budgetProgress,
            child: Column(
              children: [
                for (final budget in app.budgets)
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
        if (app.unbudgeted.isNotEmpty) ...[
          const SizedBox(height: 14),
          SectionCard(
            title: s.unbudgetedTitle,
            subtitle: s.unbudgetedHint,
            action: Text(
              Money.format(_int(app.budgetTotals['unbudgeted_minor']), currency: app.baseCurrency),
              style: const TextStyle(fontSize: 11.5, color: Tokens.warn, fontWeight: FontWeight.w700),
            ),
            child: Column(
              children: [
                for (final slice in app.unbudgeted)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 7),
                    child: Row(
                      children: [
                        Container(
                          width: 8,
                          height: 8,
                          decoration: BoxDecoration(color: hexColor(slice.color), borderRadius: BorderRadius.circular(3)),
                        ),
                        const SizedBox(width: 8),
                        Expanded(child: Text(slice.name, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600))),
                        MoneyText(slice.spentMinor, currency: app.baseCurrency,
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 14),
        OutlinedButton.icon(
          onPressed: () => _showBudgetSheet(context, app),
          icon: const Icon(Icons.add, size: 18),
          label: Text(s.setBudget),
        ),
      ],
    );
  }

  void _showBudgetSheet(BuildContext context, AppState app) {
    final amount = TextEditingController();
    final expenseCategories = app.categories.where((c) => c.type == 'expense').toList();
    int? categoryId = expenseCategories.isEmpty ? null : expenseCategories.first.id;

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Tokens.surface,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(22))),
      builder: (context) {
        return Padding(
          padding: EdgeInsets.fromLTRB(18, 18, 18, 18 + MediaQuery.of(context).viewInsets.bottom),
          child: StatefulBuilder(
            builder: (context, setSheetState) {
              return Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(app.s.setBudget, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 14),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final category in expenseCategories)
                        ChoiceChip(
                          label: Text(category.name),
                          selected: categoryId == category.id,
                          onSelected: (_) => setSheetState(() => categoryId = category.id),
                        ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: amount,
                    keyboardType: const TextInputType.numberWithOptions(decimal: true),
                    decoration: InputDecoration(labelText: app.s.budgetLimit, hintText: '2000'),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: () async {
                        final value = Money.parse(amount.text, currency: app.baseCurrency);
                        if (value <= 0 || categoryId == null) return;
                        final ok = await app.saveBudget(
                          categoryId: categoryId!,
                          amountMinor: value,
                          month: DateTime.now().month,
                          year: DateTime.now().year,
                        );
                        if (context.mounted && ok) Navigator.pop(context);
                      },
                      child: Text(app.s.save),
                    ),
                  ),
                ],
              );
            },
          ),
        );
      },
    );
  }
}
