import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/formatters.dart';
import '../core/money.dart';
import '../core/theme.dart';
import '../widgets/empty_state.dart';
import '../widgets/money_text.dart';
import '../widgets/section_card.dart';

class GoalsScreen extends StatefulWidget {
  const GoalsScreen({super.key});

  @override
  State<GoalsScreen> createState() => _GoalsScreenState();
}

class _GoalsScreenState extends State<GoalsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<AppState>().loadGoals());
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      appBar: AppBar(title: Text(s.goals)),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 6, 16, 10),
          child: FilledButton.icon(
            onPressed: () => _addGoal(context, app),
            icon: const Icon(Icons.add, size: 20),
            label: Text(s.pick('هدف جديد', 'New goal')),
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(46)),
          ),
        ),
      ),
      body: RefreshIndicator(
        color: Tokens.primary,
        backgroundColor: Tokens.surface2,
        onRefresh: () => app.loadGoals(),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
          children: [
            if (app.goals.isEmpty)
              EmptyState(text: s.newGoal, icon: Icons.flag_outlined)
            else
              for (final goal in app.goals) ...[
                SectionCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(child: Text(goal.name, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700))),
                          Text(
                            goal.done ? s.done : '${goal.daysLeft} ${s.daysLeft}',
                            style: TextStyle(fontSize: 11, color: goal.done ? Tokens.ok : Tokens.textMute),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          MoneyText(goal.savedMinor, currency: app.baseCurrency,
                              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                          const SizedBox(width: 6),
                          Text('/ ${Money.format(goal.targetMinor, currency: app.baseCurrency)}',
                              style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
                        ],
                      ),
                      const SizedBox(height: 10),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(99),
                        child: LinearProgressIndicator(
                          value: (goal.percent / 100).clamp(0, 1).toDouble(),
                          minHeight: 7,
                          backgroundColor: Tokens.surface3,
                          valueColor: const AlwaysStoppedAnimation<Color>(Tokens.primary),
                        ),
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: Text('${s.monthlyNeeded}: ${Money.format(goal.monthlyNeededMinor, currency: app.baseCurrency)}',
                                style: const TextStyle(fontSize: 11.5, color: Tokens.textDim)),
                          ),
                          TextButton(
                            onPressed: () => _contribute(context, app, goal.id),
                            child: Text(s.addMoney),
                          ),
                        ],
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

  Future<void> _contribute(BuildContext context, AppState app, int goalId) async {
    final controller = TextEditingController();
    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Tokens.surface2,
        title: Text(app.s.addMoney),
        content: TextField(
          controller: controller,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(labelText: app.s.amount),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(app.s.cancel)),
          FilledButton(
            onPressed: () async {
              final value = Money.parse(controller.text, currency: app.baseCurrency);
              if (value <= 0) return;
              await app.contributeToGoal(goalId, value);
              if (context.mounted) Navigator.pop(context);
            },
            child: Text(app.s.save),
          ),
        ],
      ),
    );
  }

  Future<void> _addGoal(BuildContext context, AppState app) async {
    final name = TextEditingController();
    final target = TextEditingController();
    DateTime date = DateTime.now().add(const Duration(days: 180));

    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Tokens.surface2,
        title: Text(app.s.newGoal),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: name, decoration: InputDecoration(labelText: app.s.goalName)),
            const SizedBox(height: 10),
            TextField(
              controller: target,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(labelText: app.s.target),
            ),
            const SizedBox(height: 10),
            Text('${app.s.targetDate}: ${Dates.fullDate(date, arabic: app.isArabic)}',
                style: const TextStyle(fontSize: 11.5, color: Tokens.textMute)),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(app.s.cancel)),
          FilledButton(
            onPressed: () async {
              final value = Money.parse(target.text, currency: app.baseCurrency);
              if (name.text.trim().isEmpty || value <= 0) return;
              await app.addGoal(name: name.text.trim(), targetMinor: value, targetDate: date);
              if (context.mounted) Navigator.pop(context);
            },
            child: Text(app.s.save),
          ),
        ],
      ),
    );
  }
}
