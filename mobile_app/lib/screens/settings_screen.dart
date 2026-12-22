import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/theme.dart';
import '../widgets/section_card.dart';
import 'accounts_screen.dart';
import 'debts_screen.dart';
import 'exchange_rates_screen.dart';
import 'goals_screen.dart';

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 130),
      children: [
        Text(s.settings, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
        const SizedBox(height: 12),
        SectionCard(
          child: Row(
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: Tokens.surface3,
                child: Text(
                  (app.user?.name ?? '?').characters.first,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(app.user?.name ?? '', style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700)),
                    Text(app.user?.email ?? '', style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                  ],
                ),
              ),
              Text(app.baseCurrency, style: const TextStyle(fontSize: 12, color: Tokens.textDim)),
            ],
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: s.more,
          child: Column(
            children: [
              _row(context, Icons.account_balance_wallet_outlined, s.accounts, () {
                Navigator.of(context).push(MaterialPageRoute(builder: (_) => const AccountsScreen()));
              }),
              _row(context, Icons.flag_outlined, s.goals, () {
                Navigator.of(context).push(MaterialPageRoute(builder: (_) => const GoalsScreen()));
              }),
              _row(context, Icons.credit_card_outlined, s.debts, () {
                Navigator.of(context).push(MaterialPageRoute(builder: (_) => const DebtsScreen()));
              }),
              _row(context, Icons.currency_exchange, s.pick('أسعار الصرف', 'Exchange rates'), () {
                Navigator.of(context).push(MaterialPageRoute(builder: (_) => const ExchangeRatesScreen()));
              }),
            ],
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: s.settings,
          child: Column(
            children: [
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(s.language, style: const TextStyle(fontSize: 13.5)),
                subtitle: Text(app.isArabic ? 'العربية' : 'English', style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                value: app.isArabic,
                activeThumbColor: Tokens.primary,
                onChanged: (value) => app.setLocale(value ? 'ar' : 'en'),
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(s.dailyNudge, style: const TextStyle(fontSize: 13.5)),
                subtitle: Text('${s.nudgeTime}: ${app.user?.dailyNudgeTime ?? '21:00'}',
                    style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                value: app.user?.dailyNudgeEnabled ?? true,
                activeThumbColor: Tokens.primary,
                onChanged: (value) => app.updateProfile(dailyNudge: value),
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(s.pinLock, style: const TextStyle(fontSize: 13.5)),
                subtitle: Text(app.hasPin ? s.pick('مفعّل', 'On') : s.pick('مقفول', 'Off'),
                    style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                value: app.hasPin,
                activeThumbColor: Tokens.primary,
                onChanged: (value) async {
                  if (value) {
                    await _setPin(context, app);
                  } else {
                    await app.removePin();
                  }
                },
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: s.server,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(app.serverUrl, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute), textDirection: TextDirection.ltr),
              const SizedBox(height: 10),
              Row(
                children: [
                  OutlinedButton(
                    onPressed: () => _editServer(context, app),
                    child: Text(s.serverAddress),
                  ),
                  const SizedBox(width: 8),
                  OutlinedButton(
                    onPressed: () async {
                      final ok = await app.testConnection();
                      if (!context.mounted) return;
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text(ok ? s.connected : s.error)),
                      );
                    },
                    child: Text(s.testConnection),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Text(s.exportHint, style: const TextStyle(fontSize: 11, color: Tokens.textMute)),
            ],
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: s.about,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('${s.appName} · ${s.version} 1.0.0', style: const TextStyle(fontSize: 12.5)),
              const SizedBox(height: 4),
              Text(s.tagline, style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () => app.logout(),
                  icon: const Icon(Icons.logout, size: 16),
                  label: Text(s.logout),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _row(BuildContext context, IconData icon, String label, VoidCallback onTap) {
    return ListTile(
      contentPadding: EdgeInsets.zero,
      leading: Icon(icon, size: 20, color: Tokens.textDim),
      title: Text(label, style: const TextStyle(fontSize: 13.5)),
      trailing: const Icon(Icons.chevron_left, size: 18, color: Tokens.textMute),
      onTap: onTap,
    );
  }

  Future<void> _setPin(BuildContext context, AppState app) async {
    final controller = TextEditingController();
    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Tokens.surface2,
        title: Text(app.s.pinSet),
        content: TextField(
          controller: controller,
          keyboardType: TextInputType.number,
          maxLength: 4,
          obscureText: true,
          textDirection: TextDirection.ltr,
          decoration: InputDecoration(labelText: app.s.pinTitle),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(app.s.cancel)),
          FilledButton(
            onPressed: () async {
              if (controller.text.length == 4) {
                await app.setPin(controller.text);
                if (context.mounted) Navigator.pop(context);
              }
            },
            child: Text(app.s.save),
          ),
        ],
      ),
    );
  }

  Future<void> _editServer(BuildContext context, AppState app) async {
    final controller = TextEditingController(text: app.serverUrl);
    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Tokens.surface2,
        title: Text(app.s.serverAddress),
        content: TextField(controller: controller, textDirection: TextDirection.ltr),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(app.s.cancel)),
          FilledButton(
            onPressed: () async {
              await app.setServerUrl(controller.text.trim());
              if (context.mounted) Navigator.pop(context);
            },
            child: Text(app.s.save),
          ),
        ],
      ),
    );
  }
}
