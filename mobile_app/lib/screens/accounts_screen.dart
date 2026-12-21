import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/theme.dart';
import '../widgets/money_text.dart';
import '../widgets/section_card.dart';
import 'home_screen.dart';

class AccountsScreen extends StatelessWidget {
  const AccountsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      appBar: AppBar(title: Text(s.accounts)),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 40),
        children: [
          SectionCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(s.totalBalance, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                const SizedBox(height: 5),
                MoneyText(app.totalBalanceMinor, currency: app.baseCurrency,
                    style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800)),
              ],
            ),
          ),
          const SizedBox(height: 12),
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
                  MoneyText(account.balanceMinor, currency: account.currency,
                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                ],
              ),
            ),
            const SizedBox(height: 10),
          ],
          const SizedBox(height: 6),
          Text(
            s.pick('إضافة حساب وتعديله من نسخة الويب', 'Add and edit accounts from the web app'),
            style: const TextStyle(fontSize: 11.5, color: Tokens.textMute),
          ),
        ],
      ),
    );
  }
}
