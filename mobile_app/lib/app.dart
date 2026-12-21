import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/app_state.dart';
import 'core/theme.dart';
import 'screens/budgets_screen.dart';
import 'screens/fast_entry_screen.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'screens/pin_screen.dart';
import 'screens/reports_screen.dart';
import 'screens/settings_screen.dart';
import 'screens/transactions_screen.dart';

class FeloosyApp extends StatelessWidget {
  const FeloosyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return Consumer<AppState>(
      builder: (context, app, _) {
        return MaterialApp(
          title: app.s.appName,
          debugShowCheckedModeBanner: false,
          theme: buildTheme(),
          builder: (context, child) => Directionality(
            textDirection: app.isArabic ? TextDirection.rtl : TextDirection.ltr,
            child: child ?? const SizedBox.shrink(),
          ),
          home: const _Gate(),
        );
      },
    );
  }
}

class _Gate extends StatelessWidget {
  const _Gate();

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();

    if (app.loading && !app.ready) {
      return const _SplashScreen();
    }

    if (!app.signedIn) {
      if (app.hasToken) {
        return _UnreachableScreen(message: app.error);
      }
      return const LoginScreen();
    }

    if (app.hasPin && !app.unlocked) {
      return const PinScreen();
    }

    return const HomeShell();
  }
}

class _SplashScreen extends StatelessWidget {
  const _SplashScreen();

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();

    return Scaffold(
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 66,
              height: 66,
              decoration: BoxDecoration(
                gradient: const LinearGradient(colors: [Tokens.primary, Color(0xFF0EA5A0)]),
                borderRadius: BorderRadius.circular(20),
              ),
              child: const Center(
                child: Text('ف', style: TextStyle(fontSize: 30, fontWeight: FontWeight.w800, color: Tokens.primaryInk)),
              ),
            ),
            const SizedBox(height: 18),
            Text(app.s.appName, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
            const SizedBox(height: 6),
            Text(app.s.tagline, style: const TextStyle(color: Tokens.textMute, fontSize: 12.5)),
            const SizedBox(height: 26),
            const SizedBox(
              width: 22,
              height: 22,
              child: CircularProgressIndicator(strokeWidth: 2.2, color: Tokens.primary),
            ),
          ],
        ),
      ),
    );
  }
}

class _UnreachableScreen extends StatelessWidget {
  const _UnreachableScreen({this.message});

  final String? message;

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();

    return Scaffold(
      body: Padding(
        padding: const EdgeInsets.all(24),
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.cloud_off_outlined, size: 44, color: Tokens.textMute),
              const SizedBox(height: 14),
              Text(message ?? app.s.offlineBanner, textAlign: TextAlign.center),
              const SizedBox(height: 18),
              FilledButton(onPressed: () => app.refresh(), child: Text(app.s.retry)),
              const SizedBox(height: 8),
              TextButton(onPressed: () => app.logout(), child: Text(app.s.logout)),
            ],
          ),
        ),
      ),
    );
  }
}

/// The five-tab shell. The middle button opens the fast entry sheet, which is
/// the screen that decides whether the app gets used every day.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  Future<void> _openFastEntry({String type = 'expense', int? categoryId, int? amountMinor}) async {
    final app = context.read<AppState>();
    final created = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        fullscreenDialog: true,
        builder: (_) => FastEntryScreen(initialType: type, initialCategoryId: categoryId, initialAmountMinor: amountMinor),
      ),
    );

    if (created == true && mounted) {
      setState(() => _index = 0);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(app.s.saved), duration: const Duration(seconds: 2)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();

    final tabs = [
      HomeScreen(onQuickAction: (type) => _openFastEntry(type: type)),
      const TransactionsScreen(),
      const BudgetsScreen(),
      const ReportsScreen(),
      const SettingsScreen(),
    ];

    return Scaffold(
      body: SafeArea(bottom: false, child: IndexedStack(index: _index, children: tabs)),
      bottomNavigationBar: _BottomBar(
        index: _index,
        onSelected: (value) => setState(() => _index = value),
        onAdd: () => _openFastEntry(),
        destinations: [
          _Destination(Icons.home_outlined, Icons.home, app.s.home),
          _Destination(Icons.receipt_long_outlined, Icons.receipt_long, app.s.transactions),
          _Destination(Icons.pie_chart_outline, Icons.pie_chart, app.s.budgets),
          _Destination(Icons.insights_outlined, Icons.insights, app.s.reports),
          _Destination(Icons.settings_outlined, Icons.settings, app.s.settings),
        ],
      ),
    );
  }
}

class _Destination {
  const _Destination(this.icon, this.selectedIcon, this.label);

  final IconData icon;
  final IconData selectedIcon;
  final String label;
}

/// The bottom bar: the five destinations with the add button docked in the
/// middle as a raised item. It used to float over the page, which left a
/// button sitting on top of a budget card.
class _BottomBar extends StatelessWidget {
  const _BottomBar({
    required this.index,
    required this.onSelected,
    required this.onAdd,
    required this.destinations,
  });

  final int index;
  final ValueChanged<int> onSelected;
  final VoidCallback onAdd;
  final List<_Destination> destinations;

  @override
  Widget build(BuildContext context) {
    final left = [0, 1];
    final right = [2, 3, 4];

    return Container(
      decoration: const BoxDecoration(
        color: Tokens.bgSoft,
        border: Border(top: BorderSide(color: Tokens.lineSoft)),
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 64,
          child: Stack(
            clipBehavior: Clip.none,
            children: [
              Row(
                children: [
                  for (final i in left) _item(i),
                  const SizedBox(width: 74),
                  for (final i in right) _item(i),
                ],
              ),
              Positioned(
                left: 0,
                right: 0,
                top: -14,
                child: Center(
                  child: Material(
                    // ignore: prefer_const_constructors
                    elevation: 0,
                    color: Tokens.primary,
                    borderRadius: BorderRadius.circular(18),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(18),
                      onTap: onAdd,
                      child: const SizedBox(
                        width: 54,
                        height: 54,
                        child: Icon(Icons.add, size: 28, color: Tokens.primaryInk),
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _item(int i) {
    final selected = index == i;
    final destination = destinations[i];

    return Expanded(
      child: InkWell(
        onTap: () => onSelected(i),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              selected ? destination.selectedIcon : destination.icon,
              size: 22,
              color: selected ? Tokens.primary : Tokens.textMute,
            ),
            const SizedBox(height: 3),
            Text(
              destination.label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 10,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                color: selected ? Tokens.primary : Tokens.textMute,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
