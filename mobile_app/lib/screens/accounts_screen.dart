import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/money.dart';
import '../core/theme.dart';
import '../widgets/empty_state.dart';
import '../widgets/money_text.dart';
import '../widgets/section_card.dart';
import 'home_screen.dart';

/// Opens a dialog to create a new account and returns the newly created account ID
/// (or null if cancelled / failed).
Future<int?> showAddAccountDialog(BuildContext context, AppState app) async {
  final name = TextEditingController();
  final opening = TextEditingController(text: '0');
  String type = 'cash';
  String currency = app.baseCurrency;
  bool saving = false;
  int? createdId;

  const currencies = ['EGP', 'USD', 'EUR', 'SAR', 'AED', 'GBP', 'KWD', 'QAR', 'TRY'];

  await showDialog<void>(
    context: context,
    builder: (dialogContext) => StatefulBuilder(
      builder: (dialogContext, setDialogState) => AlertDialog(
        backgroundColor: Tokens.surface2,
        title: Text(app.s.pick('إضافة حساب جديد', 'New account')),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                controller: name,
                autofocus: true,
                decoration: InputDecoration(
                  labelText: app.s.pick('اسم الحساب', 'Account name'),
                  hintText: app.s.pick('مثال: كاش، البنك، فودافون كاش', 'e.g. Cash, Bank, Wallet'),
                ),
              ),
              const SizedBox(height: 12),
              Text(
                app.s.pick('نوع الحساب', 'Account type'),
                style: const TextStyle(fontSize: 12, color: Tokens.textDim),
              ),
              const SizedBox(height: 6),
              SegmentedButton<String>(
                showSelectedIcon: false,
                segments: [
                  ButtonSegment(value: 'cash', label: Text(app.s.accountType('cash'))),
                  ButtonSegment(value: 'bank', label: Text(app.s.accountType('bank'))),
                  ButtonSegment(value: 'wallet', label: Text(app.s.accountType('wallet'))),
                ],
                selected: {type},
                onSelectionChanged: (value) => setDialogState(() => type = value.first),
              ),
              const SizedBox(height: 12),
              Text(
                app.s.pick('العملة', 'Currency'),
                style: const TextStyle(fontSize: 12, color: Tokens.textDim),
              ),
              const SizedBox(height: 6),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  for (final code in currencies)
                    ChoiceChip(
                      label: Text(code),
                      selected: currency == code,
                      onSelected: (_) => setDialogState(() => currency = code),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              TextField(
                controller: opening,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                decoration: InputDecoration(
                  labelText: app.s.pick('الرصيد الافتتاحي', 'Opening balance'),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: saving ? null : () => Navigator.pop(dialogContext),
            child: Text(app.s.cancel),
          ),
          FilledButton(
            onPressed: saving
                ? null
                : () async {
                    if (name.text.trim().isEmpty) return;
                    setDialogState(() => saving = true);
                    final openingMinor = Money.parse(opening.text.trim(), currency: currency);
                    final id = await app.addAccount(
                      name: name.text.trim(),
                      type: type,
                      currencyCode: currency,
                      openingBalanceMinor: openingMinor,
                    );
                    if (!dialogContext.mounted) return;
                    if (id != null) {
                      createdId = id;
                      Navigator.pop(dialogContext);
                    } else {
                      setDialogState(() => saving = false);
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text(app.error ?? app.s.error)),
                      );
                    }
                  },
            child: saving
                ? const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(strokeWidth: 2, color: Tokens.primaryInk),
                  )
                : Text(app.s.save),
          ),
        ],
      ),
    ),
  );

  return createdId;
}

class AccountsScreen extends StatelessWidget {
  const AccountsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      appBar: AppBar(title: Text(s.accounts)),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 6, 16, 10),
          child: FilledButton.icon(
            onPressed: () async {
              final id = await showAddAccountDialog(context, app);
              if (id != null && context.mounted) {
                ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(s.saved)));
              }
            },
            icon: const Icon(Icons.add, size: 20),
            label: Text(s.pick('إضافة حساب', 'Add account')),
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(46)),
          ),
        ),
      ),
      body: RefreshIndicator(
        color: Tokens.primary,
        backgroundColor: Tokens.surface2,
        onRefresh: () => app.refresh(),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
          children: [
            SectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(s.totalBalance, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                  const SizedBox(height: 5),
                  MoneyText(app.totalBalanceMinor,
                      currency: app.baseCurrency,
                      style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800)),
                ],
              ),
            ),
            const SizedBox(height: 12),
            if (app.accounts.isEmpty)
              EmptyState(
                text: s.pick('مفيش حسابات لسه — اضغط إضافة حساب تحت', 'No accounts yet — tap Add account below'),
                icon: Icons.account_balance_wallet_outlined,
              )
            else
              for (final account in app.accounts) ...[
                SectionCard(
                  child: Row(
                    children: [
                      Container(
                        width: 38,
                        height: 38,
                        decoration: BoxDecoration(
                          color: hexColor(account.color).withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Icon(Icons.account_balance_wallet_outlined, size: 18, color: hexColor(account.color)),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(account.name, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600)),
                            Text('${s.accountType(account.type)} · ${account.currency}',
                                style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                          ],
                        ),
                      ),
                      MoneyText(account.balanceMinor,
                          currency: account.currency,
                          style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                      const SizedBox(width: 4),
                      IconButton(
                        icon: const Icon(Icons.delete_outline, size: 18, color: Tokens.textMute),
                        onPressed: () async {
                          final ok = await app.deleteAccount(account.id);
                          if (!context.mounted) return;
                          if (!ok) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(content: Text(app.error ?? s.error)),
                            );
                          }
                        },
                      ),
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
}
