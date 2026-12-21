import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/formatters.dart';
import '../core/theme.dart';
import '../widgets/empty_state.dart';
import '../widgets/money_text.dart';
import '../widgets/month_bars.dart';
import '../widgets/section_card.dart';

class ReportsScreen extends StatefulWidget {
  const ReportsScreen({super.key});

  @override
  State<ReportsScreen> createState() => _ReportsScreenState();
}

class _ReportsScreenState extends State<ReportsScreen> {
  int _month = DateTime.now().month;
  int _year = DateTime.now().year;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<AppState>().loadReports());
  }

  void _shift(int delta) {
    setState(() {
      _month += delta;
      if (_month > 12) {
        _month = 1;
        _year += 1;
      } else if (_month < 1) {
        _month = 12;
        _year -= 1;
      }
    });
    context.read<AppState>().loadReports(month: _month, year: _year);
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 130),
      children: [
        Row(
          children: [
            Expanded(child: Text(s.reports, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800))),
            IconButton(onPressed: () => _shift(-1), icon: const Icon(Icons.chevron_left, size: 20)),
            Text('${Dates.monthShort(_month, arabic: app.isArabic)} $_year',
                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600)),
            IconButton(onPressed: () => _shift(1), icon: const Icon(Icons.chevron_right, size: 20)),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            _tile(app, s.income, app.summaryInt('income_minor'), Tokens.ok),
            const SizedBox(width: 10),
            _tile(app, s.expense, app.summaryInt('expense_minor'), Tokens.danger),
            const SizedBox(width: 10),
            _tile(app, s.net, app.summaryInt('net_minor'), Tokens.text),
          ],
        ),
        const SizedBox(height: 14),
        SectionCard(
          title: s.monthlyFlow,
          subtitle: '$_year',
          child: MonthBars(points: app.monthly, arabic: app.isArabic),
        ),
        const SizedBox(height: 14),
        SectionCard(
          title: s.topCategories,
          child: app.topExpense.isEmpty
              ? EmptyState(text: s.empty, icon: Icons.pie_chart_outline)
              : Column(
                  children: [
                    for (final slice in app.topExpense)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 7),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(child: Text(slice.name, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600))),
                                MoneyText(slice.totalMinor, currency: app.baseCurrency,
                                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                const SizedBox(width: 8),
                                Text('${slice.percent.toStringAsFixed(1)}%',
                                    style: const TextStyle(fontSize: 11, color: Tokens.textMute)),
                              ],
                            ),
                            const SizedBox(height: 6),
                            ClipRRect(
                              borderRadius: BorderRadius.circular(99),
                              child: LinearProgressIndicator(
                                value: (slice.percent / 100).clamp(0, 1).toDouble(),
                                minHeight: 6,
                                backgroundColor: Tokens.surface3,
                                valueColor: AlwaysStoppedAnimation<Color>(
                                  () {
                                    final hex = int.tryParse(slice.color.replaceAll('#', ''), radix: 16);
                                    return hex == null ? Tokens.primary : Color(0xFF000000 | hex);
                                  }(),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
        ),
        const SizedBox(height: 14),
        SectionCard(
          title: s.savingsRate,
          child: Row(
            children: [
              Text('${app.summaryDouble('savings_rate').toStringAsFixed(1)}%',
                  style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: Tokens.primary)),
              const SizedBox(width: 10),
              Expanded(child: Text(s.thisMonthVsLast, style: const TextStyle(fontSize: 12, color: Tokens.textMute))),
            ],
          ),
        ),
      ],
    );
  }

  Widget _tile(AppState app, String label, int value, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Tokens.surface,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: Tokens.lineSoft),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
            const SizedBox(height: 5),
            MoneyText(value, currency: app.baseCurrency, style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700, color: color)),
          ],
        ),
      ),
    );
  }
}
