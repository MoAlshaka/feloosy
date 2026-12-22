import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/formatters.dart';
import '../core/money.dart';
import '../core/theme.dart';
import '../widgets/amount_keypad.dart';
import '../widgets/category_picker.dart';
import 'accounts_screen.dart';

/// The two-tap entry screen: keypad, recent categories, templates, save.
class FastEntryScreen extends StatefulWidget {
  const FastEntryScreen({super.key, this.initialType = 'expense', this.initialCategoryId, this.initialAmountMinor});

  final String initialType;
  final int? initialCategoryId;
  final int? initialAmountMinor;

  @override
  State<FastEntryScreen> createState() => _FastEntryScreenState();
}

class _FastEntryScreenState extends State<FastEntryScreen> {
  final _note = TextEditingController();
  final _received = TextEditingController();

  late String _type;
  int? _categoryId;
  int? _accountId;
  int? _toAccountId;
  int _amount = 0;
  DateTime _date = DateTime.now();
  late final TextEditingController _dateField =
      TextEditingController(text: Dates.inputDate(_date));
  bool _saving = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _type = widget.initialType;
    _categoryId = widget.initialCategoryId;
    _amount = widget.initialAmountMinor ?? 0;
    final app = context.read<AppState>();
    _accountId = app.accounts.isEmpty ? null : app.accounts.first.id;
    _syncTransferDestination(app);
    if (_categoryId == null) {
      final first = app.categories.where((c) => c.type == _type).toList();
      _categoryId = first.isEmpty ? null : first.first.id;
    }
  }

  void _syncTransferDestination(AppState app) {
    final others = app.accounts.where((a) => a.id != _accountId).toList();
    if (others.isEmpty) {
      _toAccountId = null;
    } else if (_toAccountId == null || _toAccountId == _accountId || !others.any((a) => a.id == _toAccountId)) {
      _toAccountId = others.first.id;
    }
  }

  @override
  void dispose() {
    _note.dispose();
    _received.dispose();
    super.dispose();
  }

  String get _currency {
    final app = context.read<AppState>();
    final account = app.accounts.where((a) => a.id == _accountId).toList();
    return account.isEmpty ? app.baseCurrency : account.first.currency;
  }

  String get _toCurrency {
    final app = context.read<AppState>();
    final account = app.accounts.where((a) => a.id == _toAccountId).toList();
    return account.isEmpty ? _currency : account.first.currency;
  }

  Future<void> _save() async {
    final app = context.read<AppState>();

    if (_amount <= 0) {
      setState(() => _error = app.s.pick('اكتب المبلغ الأول', 'Enter an amount first'));
      return;
    }
    if (_accountId == null) {
      setState(() => _error = app.s.chooseAccount);
      return;
    }
    if (_type == 'transfer') {
      if (app.accounts.length < 2) {
        setState(() => _error = app.s.pick('لازم يكون عندك حسابين على الأقل عشان تحوّل بينهم', 'You need at least 2 accounts to transfer'));
        return;
      }
      if (_toAccountId == null || _toAccountId == _accountId) {
        setState(() => _error = app.s.pick('اختار حساب تاني للتحويل إليه', 'Choose a different destination account'));
        return;
      }
    }

    setState(() {
      _saving = true;
      _error = null;
    });

    final receivedRaw = _received.text.trim();
    final parsedReceived = receivedRaw.isEmpty ? null : Money.parse(receivedRaw, currency: _toCurrency);
    final transferAmountMinor = (parsedReceived != null && parsedReceived > 0) ? parsedReceived : null;

    final ok = await app.addTransaction(
      type: _type,
      accountId: _accountId!,
      categoryId: _type == 'transfer' ? null : _categoryId,
      amountMinor: _amount,
      currency: _currency,
      occurredOn: _date,
      note: _note.text.trim().isEmpty ? null : _note.text.trim(),
      transferAccountId: _type == 'transfer' ? _toAccountId : null,
      transferAmountMinor: _type == 'transfer' ? transferAmountMinor : null,
      transferCurrency: _type == 'transfer' && transferAmountMinor != null ? _toCurrency : null,
    );

    if (!mounted) return;
    if (ok) {
      Navigator.of(context).pop(true);
    } else {
      setState(() {
        _saving = false;
        _error = app.error ?? app.s.error;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      appBar: AppBar(
        title: Text(s.newTransaction),
        leading: IconButton(
          icon: const Icon(Icons.close),
          onPressed: () => Navigator.of(context).pop(false),
        ),
        actions: [
          if (app.templates.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(left: 8, right: 8),
              child: Center(
                child: Text(
                  '${app.templates.length} ${s.templates}',
                  style: const TextStyle(fontSize: 11, color: Tokens.textMute),
                ),
              ),
            ),
        ],
      ),
      body: SafeArea(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: SegmentedButton<String>(
                showSelectedIcon: false,
                style: ButtonStyle(
                  backgroundColor: WidgetStateProperty.resolveWith((states) {
                    if (states.contains(WidgetState.selected)) {
                      return _tone.withValues(alpha: 0.16);
                    }
                    return Tokens.bgSoft;
                  }),
                  foregroundColor: WidgetStateProperty.resolveWith((states) {
                    return states.contains(WidgetState.selected) ? _tone : Tokens.textDim;
                  }),
                  side: const WidgetStatePropertyAll(BorderSide(color: Tokens.line)),
                ),
                segments: [
                  ButtonSegment(value: 'expense', label: Text(s.expense)),
                  ButtonSegment(value: 'income', label: Text(s.income)),
                  ButtonSegment(value: 'transfer', label: Text(s.transfer)),
                ],
                selected: {_type},
                onSelectionChanged: (value) {
                  setState(() {
                    _type = value.first;
                    _error = null;
                    if (_type == 'transfer') {
                      _syncTransferDestination(app);
                    } else {
                      final options = app.categories.where((c) => c.type == _type).toList();
                      _categoryId = options.isEmpty ? null : options.first.id;
                    }
                  });
                },
              ),
            ),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (app.templates.isNotEmpty && _type == 'expense') ...[
                      Text(s.templates, style: const TextStyle(fontSize: 12, color: Tokens.textDim, fontWeight: FontWeight.w600)),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          for (final template in app.templates.take(6))
                            ActionChip(
                              label: Text('${template.name} · ${Money.format(template.amountMinor, currency: template.currency, withSymbol: false)}'),
                              onPressed: () {
                                setState(() {
                                  _categoryId = template.categoryId;
                                  _amount = template.amountMinor;
                                });
                              },
                            ),
                        ],
                      ),
                      const SizedBox(height: 14),
                    ],
                    Text(s.account, style: const TextStyle(fontSize: 12, color: Tokens.textDim, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 8),
                    if (app.accounts.isEmpty)
                      OutlinedButton.icon(
                        onPressed: () async {
                          final newId = await showAddAccountDialog(context, app);
                          if (newId != null && mounted) {
                            setState(() {
                              _accountId = newId;
                              _error = null;
                              if (_type == 'transfer') _syncTransferDestination(app);
                            });
                          }
                        },
                        icon: const Icon(Icons.add, size: 18),
                        label: Text(s.pick('إضافة حساب جديد', 'Add new account')),
                      )
                    else
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          for (final account in app.accounts)
                            ChoiceChip(
                              label: Text('${account.name} · ${account.currency}'),
                              selected: account.id == _accountId,
                              onSelected: (_) => setState(() {
                                _accountId = account.id;
                                _error = null;
                                if (_type == 'transfer') _syncTransferDestination(app);
                              }),
                            ),
                          ActionChip(
                            avatar: const Icon(Icons.add, size: 16, color: Tokens.primary),
                            label: Text(s.pick('حساب جديد', 'New account')),
                            onPressed: () async {
                              final newId = await showAddAccountDialog(context, app);
                              if (newId != null && mounted) {
                                setState(() {
                                  _accountId ??= newId;
                                  _error = null;
                                  if (_type == 'transfer') _syncTransferDestination(app);
                                });
                              }
                            },
                          ),
                        ],
                      ),
                    const SizedBox(height: 14),
                    if (_type == 'transfer') ...[
                      Text(s.toAccount, style: const TextStyle(fontSize: 12, color: Tokens.textDim, fontWeight: FontWeight.w600)),
                      const SizedBox(height: 8),
                      if (app.accounts.where((a) => a.id != _accountId).isEmpty)
                        OutlinedButton.icon(
                          onPressed: () async {
                            final newId = await showAddAccountDialog(context, app);
                            if (newId != null && mounted) {
                              setState(() {
                                if (_accountId == null) {
                                  _accountId = newId;
                                } else {
                                  _toAccountId = newId;
                                }
                                _error = null;
                              });
                            }
                          },
                          icon: const Icon(Icons.add, size: 18),
                          label: Text(s.pick('إضافة حساب تاني للتحويل', 'Add second account for transfer')),
                        )
                      else
                        Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          children: [
                            for (final account in app.accounts.where((a) => a.id != _accountId))
                              ChoiceChip(
                                label: Text('${account.name} · ${account.currency}'),
                                selected: account.id == _toAccountId,
                                onSelected: (_) => setState(() {
                                  _toAccountId = account.id;
                                  _error = null;
                                }),
                              ),
                          ],
                        ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: _received,
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        decoration: InputDecoration(labelText: s.pick('المبلغ المستلم (اختياري)', 'Received amount (optional)')),
                      ),
                    ] else ...[
                      Text(s.category, style: const TextStyle(fontSize: 12, color: Tokens.textDim, fontWeight: FontWeight.w600)),
                      const SizedBox(height: 8),
                      CategoryPicker(
                        categories: app.categories,
                        selectedId: _categoryId,
                        type: _type,
                        onSelected: (id) => setState(() => _categoryId = id),
                      ),
                    ],
                    const SizedBox(height: 14),
                    TextField(
                      controller: _note,
                      decoration: InputDecoration(labelText: s.note, hintText: s.pick('قهوة مع أحمد', 'Coffee with Ahmed')),
                      maxLength: 120,
                    ),
                    Row(
                      children: [
                        ChoiceChip(
                          label: Text(s.today),
                          selected: Dates.iso(_date) == Dates.iso(DateTime.now()),
                          onSelected: (_) => setState(() {
                            _date = DateTime.now();
                            _dateField.text = Dates.inputDate(_date);
                          }),
                        ),
                        const SizedBox(width: 8),
                        ChoiceChip(
                          label: Text(s.yesterday),
                          selected: Dates.iso(_date) == Dates.iso(DateTime.now().subtract(const Duration(days: 1))),
                          onSelected: (_) => setState(() {
                            _date = DateTime.now().subtract(const Duration(days: 1));
                            _dateField.text = Dates.inputDate(_date);
                          }),
                        ),
                        const SizedBox(width: 8),
                        SizedBox(
                          width: 118,
                          child: TextField(
                            controller: _dateField,
                            textDirection: TextDirection.ltr,
                            textAlign: TextAlign.center,
                            keyboardType: TextInputType.number,
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                            decoration: const InputDecoration(
                              isDense: true,
                              hintText: 'dd/mm/yyyy',
                              contentPadding: EdgeInsets.symmetric(horizontal: 8, vertical: 10),
                            ),
                            onChanged: (value) {
                              final parsed = Dates.parseInputDate(value);
                              if (parsed != null) setState(() => _date = parsed);
                            },
                          ),
                        ),
                        IconButton(
                          onPressed: () async {
                            final picked = await showDatePicker(
                              context: context,
                              initialDate: _date,
                              firstDate: DateTime(2020),
                              lastDate: DateTime(2100),
                            );
                            if (picked != null) {
                              setState(() {
                                _date = picked;
                                _dateField.text = Dates.inputDate(picked);
                              });
                            }
                          },
                          icon: const Icon(Icons.calendar_today_outlined, size: 18),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            Container(
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
              decoration: const BoxDecoration(
                color: Tokens.bgSoft,
                border: Border(top: BorderSide(color: Tokens.lineSoft)),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Text(
                        _error!,
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: Tokens.danger, fontSize: 12.5, fontWeight: FontWeight.w600),
                      ),
                    ),
                  AmountKeypad(
                    currency: _currency,
                    accent: _tone,
                    initial: widget.initialAmountMinor == null ? '' : Money.toApi(widget.initialAmountMinor!, currency: _currency),
                    onChanged: (value) => setState(() => _amount = value),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: _saving ? null : _save,
                      child: _saving
                          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Tokens.primaryInk))
                          : Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text('${s.save} · ${Money.format(_amount, currency: _currency)}'),
                              ],
                            ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Color get _tone => switch (_type) {
        'income' => Tokens.ok,
        'transfer' => Tokens.primary,
        _ => Tokens.danger,
      };
}
