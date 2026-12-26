import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/formatters.dart';
import '../core/money.dart';
import '../core/theme.dart';
import '../models/models.dart';
import '../widgets/empty_state.dart';
import '../widgets/money_text.dart';
import '../widgets/section_card.dart';
import 'accounts_screen.dart';

class DebtsScreen extends StatefulWidget {
  const DebtsScreen({super.key});

  @override
  State<DebtsScreen> createState() => _DebtsScreenState();
}

class _DebtsScreenState extends State<DebtsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<AppState>().loadDebts());
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      appBar: AppBar(title: Text(s.debts)),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 6, 16, 10),
          child: FilledButton.icon(
            onPressed: () => _addDebt(context, app),
            icon: const Icon(Icons.add, size: 20),
            label: Text(s.pick('إضافة دين', 'Add debt')),
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(46)),
          ),
        ),
      ),
      body: RefreshIndicator(
        color: Tokens.primary,
        backgroundColor: Tokens.surface2,
        onRefresh: () => app.loadDebts(),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
          children: [
            if (app.debts.isEmpty)
              EmptyState(text: s.newDebt, icon: Icons.credit_card_outlined)
            else
              for (final debt in app.debts) ...[
                SectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(debt.counterparty, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: (debt.owedByMe ? Tokens.danger : Tokens.ok).withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(99),
                            ),
                            child: Text(
                              debt.owedByMe ? s.owedByMe : s.owedToMe,
                              style: TextStyle(fontSize: 10.5, color: debt.owedByMe ? Tokens.danger : Tokens.ok),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(s.remaining, style: const TextStyle(fontSize: 11, color: Tokens.textMute)),
                                MoneyText(debt.remainingMinor, currency: debt.currency,
                                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                              ],
                            ),
                          ),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(s.total, style: const TextStyle(fontSize: 11, color: Tokens.textMute)),
                                MoneyText(debt.totalMinor, currency: debt.currency,
                                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Tokens.textDim)),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(99),
                        child: LinearProgressIndicator(
                          value: (debt.percent / 100).clamp(0, 1).toDouble(),
                          minHeight: 6,
                          backgroundColor: Tokens.surface3,
                          valueColor: const AlwaysStoppedAnimation<Color>(Tokens.primary),
                        ),
                      ),
                      if (debt.nextDue != null) ...[
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                '${s.dueDate}: ${Dates.dayLabel(debt.nextDue!.dueDate, arabic: app.isArabic)} · ${Money.format(debt.nextDue!.amountMinor, currency: debt.currency)}',
                                style: const TextStyle(fontSize: 11.5, color: Tokens.textDim),
                              ),
                            ),
                            TextButton(
                              onPressed: () => _payInstallmentDialog(context, app, debt),
                              child: Text(s.markPaid),
                            ),
                          ],
                        ),
                      ],
                      if (debt.overdue > 0)
                        Text('${debt.overdue} ${s.overdue}', style: const TextStyle(fontSize: 11, color: Tokens.danger)),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
              ],
          ],
        ),
      ),
    );
  }

  Future<void> _payInstallmentDialog(BuildContext context, AppState app, Debt debt) async {
    final due = debt.nextDue;
    if (due == null) return;

    int? selectedAccountId = app.accounts.isEmpty ? null : app.accounts.first.id;
    bool createTransaction = app.accounts.isNotEmpty;
    bool saving = false;

    final isOwedToMe = !debt.owedByMe;
    final title = isOwedToMe
        ? app.s.pick('استلام القسط', 'Receive installment')
        : app.s.pick('دفع القسط', 'Pay installment');
    final hint = isOwedToMe
        ? app.s.pick('اختر الحساب اللي الفلوس هتتضاف عليه:', 'Choose account to credit:')
        : app.s.pick('اختر الحساب اللي الفلوس هتتخصم منه:', 'Choose account to deduct from:');

    await showDialog<void>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (dialogContext, setDialogState) => AlertDialog(
          backgroundColor: Tokens.surface2,
          title: Text(title),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${debt.counterparty} · ${isOwedToMe ? '+' : '-'}${Money.format(due.amountMinor, currency: debt.currency)}',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: isOwedToMe ? Tokens.ok : Tokens.danger,
                  ),
                ),
                const SizedBox(height: 12),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(
                    isOwedToMe
                        ? app.s.pick('إضافة المبلغ لرصيد الحساب', 'Add amount to account balance')
                        : app.s.pick('خصم المبلغ من رصيد الحساب', 'Deduct amount from account balance'),
                    style: const TextStyle(fontSize: 13),
                  ),
                  value: createTransaction,
                  activeThumbColor: Tokens.primary,
                  onChanged: (val) => setDialogState(() => createTransaction = val),
                ),
                if (createTransaction) ...[
                  const SizedBox(height: 6),
                  Text(hint, style: const TextStyle(fontSize: 12, color: Tokens.textDim)),
                  const SizedBox(height: 8),
                  if (app.accounts.isEmpty)
                    OutlinedButton.icon(
                      onPressed: () async {
                        final newId = await showAddAccountDialog(dialogContext, app);
                        if (newId != null && dialogContext.mounted) {
                          setDialogState(() => selectedAccountId = newId);
                        }
                      },
                      icon: const Icon(Icons.add, size: 18),
                      label: Text(app.s.pick('إضافة حساب جديد', 'Add new account')),
                    )
                  else
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        for (final account in app.accounts)
                          ChoiceChip(
                            label: Text('${account.name} · ${Money.format(account.balanceMinor, currency: account.currency)}'),
                            selected: account.id == selectedAccountId,
                            onSelected: (_) => setDialogState(() => selectedAccountId = account.id),
                          ),
                      ],
                    ),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: saving ? null : () => Navigator.pop(dialogContext),
              child: Text(app.s.cancel),
            ),
            FilledButton(
              onPressed: saving || (createTransaction && selectedAccountId == null)
                  ? null
                  : () async {
                      setDialogState(() => saving = true);
                      final ok = await app.payInstallment(
                        due.id,
                        accountId: createTransaction ? selectedAccountId : null,
                        createTransaction: createTransaction,
                      );
                      if (!dialogContext.mounted) return;
                      Navigator.pop(dialogContext);
                      if (context.mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(ok ? app.s.paid : (app.error ?? app.s.error))),
                        );
                      }
                    },
              child: saving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Tokens.primaryInk),
                    )
                  : Text(app.s.markPaid),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _addDebt(BuildContext context, AppState app) async {
    final counterparty = TextEditingController();
    final total = TextEditingController();
    final count = TextEditingController(text: '6');
    bool owedByMe = true;

    await showDialog<void>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          backgroundColor: Tokens.surface2,
          title: Text(app.s.newDebt),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                SegmentedButton<bool>(
                  showSelectedIcon: false,
                  segments: [
                    ButtonSegment(value: true, label: Text(app.s.owedByMe)),
                    ButtonSegment(value: false, label: Text(app.s.owedToMe)),
                  ],
                  selected: {owedByMe},
                  onSelectionChanged: (value) => setDialogState(() => owedByMe = value.first),
                ),
                const SizedBox(height: 12),
                TextField(controller: counterparty, decoration: InputDecoration(labelText: app.s.counterparty)),
                const SizedBox(height: 10),
                TextField(
                  controller: total,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: InputDecoration(labelText: app.s.total),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: count,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(labelText: app.s.installmentsCount),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context), child: Text(app.s.cancel)),
            FilledButton(
              onPressed: () async {
                final value = Money.parse(total.text, currency: app.baseCurrency);
                final installments = int.tryParse(count.text) ?? 1;
                if (value <= 0 || counterparty.text.trim().isEmpty) return;
                final ok = await app.addDebt(
                  direction: owedByMe ? 'owed_by_me' : 'owed_to_me',
                  counterparty: counterparty.text.trim(),
                  totalMinor: value,
                  currency: app.baseCurrency,
                  installments: installments,
                  firstDue: DateTime.now().add(const Duration(days: 30)),
                );
                if (context.mounted) {
                  Navigator.pop(context);
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(ok ? app.s.saved : (app.error ?? app.s.error))),
                  );
                }
              },
              child: Text(app.s.save),
            ),
          ],
        ),
      ),
    );
  }
}
