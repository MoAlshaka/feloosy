import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/formatters.dart';
import '../core/theme.dart';
import '../models/models.dart';
import '../widgets/empty_state.dart';
import 'home_screen.dart';

class TransactionsScreen extends StatefulWidget {
  const TransactionsScreen({super.key});

  @override
  State<TransactionsScreen> createState() => _TransactionsScreenState();
}

class _TransactionsScreenState extends State<TransactionsScreen> {
  String? _type;
  String? _month;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<AppState>().loadTransactions());
  }

  Future<void> _load() async {
    final app = context.read<AppState>();
    await app.loadTransactions(
      type: _type,
      from: _month == null ? null : '$_month-01',
      to: _month == null ? null : '$_month-31',
    );
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;
    final now = DateTime.now();
    final monthKey = '${now.year}-${now.month.toString().padLeft(2, '0')}';

    final grouped = <String, List<Tx>>{};
    for (final tx in app.transactions) {
      final key = Dates.iso(tx.occurredOn);
      grouped.putIfAbsent(key, () => []).add(tx);
    }
    final keys = grouped.keys.toList()..sort((a, b) => b.compareTo(a));

    return RefreshIndicator(
      color: Tokens.primary,
      backgroundColor: Tokens.surface2,
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 130),
        children: [
          Row(
            children: [
              Expanded(child: Text(s.transactions, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800))),
              IconButton(onPressed: _load, icon: const Icon(Icons.refresh, size: 20)),
            ],
          ),
          const SizedBox(height: 8),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                for (final option in [null, 'expense', 'income', 'transfer'])
                  Padding(
                    padding: const EdgeInsetsDirectional.only(end: 8),
                    child: ChoiceChip(
                      label: Text(option == null ? s.all : s.txType(option)),
                      selected: _type == option,
                      onSelected: (_) {
                        setState(() {
                          _type = option;
                          _month = null;
                        });
                        _load();
                      },
                    ),
                  ),
                Padding(
                  padding: const EdgeInsetsDirectional.only(end: 8),
                  child: ChoiceChip(
                    label: Text(Dates.monthLabel(now, arabic: app.isArabic)),
                    selected: _month == monthKey,
                    onSelected: (_) {
                      setState(() => _month = _month == monthKey ? null : monthKey);
                      _load();
                    },
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (app.transactions.isEmpty)
            EmptyState(text: s.empty, icon: Icons.receipt_long_outlined)
          else
            for (final key in keys) ...[
              Padding(
                padding: const EdgeInsets.only(top: 10, bottom: 4),
                child: Text(
                  Dates.relative(DateTime.parse(key), arabic: app.isArabic),
                  style: const TextStyle(fontSize: 12, color: Tokens.textMute, fontWeight: FontWeight.w600),
                ),
              ),
              Container(
                decoration: BoxDecoration(
                  color: Tokens.surface,
                  borderRadius: BorderRadius.circular(Tokens.radius),
                  border: Border.all(color: Tokens.lineSoft),
                ),
                padding: const EdgeInsets.symmetric(horizontal: 14),
                child: Column(
                  children: [
                    for (final tx in grouped[key]!)
                      Dismissible(
                        key: ValueKey(tx.id),
                        direction: DismissDirection.endToStart,
                        background: Container(
                          alignment: AlignmentDirectional.centerEnd,
                          color: Tokens.danger.withValues(alpha: 0.16),
                          padding: const EdgeInsets.symmetric(horizontal: 18),
                          child: const Icon(Icons.delete_outline, color: Tokens.danger),
                        ),
                        confirmDismiss: (_) async {
                          return await showDialog<bool>(
                                context: context,
                                builder: (context) => AlertDialog(
                                  backgroundColor: Tokens.surface2,
                                  title: Text(s.deleteQuestion),
                                  actions: [
                                    TextButton(onPressed: () => Navigator.pop(context, false), child: Text(s.cancel)),
                                    FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(s.delete)),
                                  ],
                                ),
                              ) ??
                              false;
                        },
                        onDismissed: (_) => app.deleteTransaction(tx.id),
                        child: TxRow(tx: tx),
                      ),
                  ],
                ),
              ),
            ],
        ],
      ),
    );
  }
}
