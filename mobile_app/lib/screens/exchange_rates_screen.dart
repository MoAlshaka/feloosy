import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/theme.dart';
import '../widgets/empty_state.dart';
import '../widgets/section_card.dart';

class ExchangeRatesScreen extends StatefulWidget {
  const ExchangeRatesScreen({super.key});

  @override
  State<ExchangeRatesScreen> createState() => _ExchangeRatesScreenState();
}

class _ExchangeRatesScreenState extends State<ExchangeRatesScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<AppState>().loadExchangeRates());
  }

  String _cleanRate(String raw) {
    if (!raw.contains('.')) return raw;
    return raw.replaceAll(RegExp(r'0+$'), '').replaceAll(RegExp(r'\.$'), '');
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      appBar: AppBar(title: Text(s.pick('أسعار الصرف', 'Exchange rates'))),
      bottomNavigationBar: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 6, 16, 10),
          child: FilledButton.icon(
            onPressed: () => _addRate(context, app),
            icon: const Icon(Icons.add, size: 20),
            label: Text(s.pick('إضافة سعر صرف', 'Add exchange rate')),
            style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(46)),
          ),
        ),
      ),
      body: RefreshIndicator(
        color: Tokens.primary,
        backgroundColor: Tokens.surface2,
        onRefresh: () => app.loadExchangeRates(),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
          children: [
            SectionCard(
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          s.pick('العملة الأساسية', 'Base currency'),
                          style: const TextStyle(fontSize: 11.5, color: Tokens.textMute),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          s.pick(
                            'كل سعر صرف بيساوي قيمة 1 وحدة من العملة بـ ${app.baseCurrency}',
                            'Each rate is the value of 1 unit in ${app.baseCurrency}',
                          ),
                          style: const TextStyle(fontSize: 12, color: Tokens.textDim),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 10),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: Tokens.primary.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(99),
                    ),
                    child: Text(
                      app.baseCurrency,
                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Tokens.primary),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            if (app.exchangeRates.isEmpty)
              EmptyState(
                text: s.pick('مفيش أسعار صرف مسجّلة لسه — اضغط إضافة سعر صرف تحت', 'No exchange rates yet — tap Add below'),
                icon: Icons.currency_exchange,
              )
            else
              for (final item in app.exchangeRates) ...[
                SectionCard(
                  child: Row(
                    children: [
                      Container(
                        width: 44,
                        height: 38,
                        decoration: BoxDecoration(
                          color: Tokens.primary.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Center(
                          child: Text(
                            '${item['currency_code'] ?? ''}',
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Tokens.primary),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '1 ${item['currency_code']} = ${_cleanRate('${item['rate'] ?? ''}')} ${app.baseCurrency}',
                              textDirection: TextDirection.ltr,
                              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              '${item['effective_date'] ?? ''}',
                              style: const TextStyle(fontSize: 11.5, color: Tokens.textMute),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.delete_outline, size: 18, color: Tokens.textMute),
                        onPressed: () async {
                          final id = item['id'];
                          if (id is! num) return;
                          final ok = await app.deleteExchangeRate(id.toInt());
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

  Future<void> _addRate(BuildContext context, AppState app) async {
    const allCurrencies = ['USD', 'EUR', 'SAR', 'AED', 'GBP', 'KWD', 'QAR', 'TRY', 'EGP'];
    final options = allCurrencies.where((c) => c != app.baseCurrency.toUpperCase()).toList();
    String selected = options.first;
    final rateCtrl = TextEditingController();
    bool saving = false;

    await showDialog<void>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (dialogContext, setDialogState) => AlertDialog(
          backgroundColor: Tokens.surface2,
          title: Text(app.s.pick('إضافة سعر صرف', 'Add exchange rate')),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  app.s.pick('العملة', 'Currency'),
                  style: const TextStyle(fontSize: 12, color: Tokens.textDim),
                ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: [
                    for (final code in options)
                      ChoiceChip(
                        label: Text(code),
                        selected: selected == code,
                        onSelected: (_) => setDialogState(() => selected = code),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: rateCtrl,
                  autofocus: true,
                  textDirection: TextDirection.ltr,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: InputDecoration(
                    labelText: app.s.pick('1 $selected يساوي كام ${app.baseCurrency}؟', '1 $selected in ${app.baseCurrency}'),
                    hintText: '50',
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
                      final normalized = rateCtrl.text.trim().replaceAll(',', '.');
                      final parsed = double.tryParse(normalized);
                      if (parsed == null || parsed <= 0) return;
                      setDialogState(() => saving = true);
                      final ok = await app.addExchangeRate(
                        currencyCode: selected,
                        rate: normalized,
                        effectiveDate: DateTime.now(),
                      );
                      if (!dialogContext.mounted) return;
                      if (ok) {
                        Navigator.pop(dialogContext);
                        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(app.s.saved)));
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
  }
}
