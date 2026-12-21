import 'package:flutter/material.dart';

import '../core/money.dart';
import '../core/theme.dart';

/// The big keypad that makes a transaction two taps: it owns the typed string
/// and reports the minor-unit value on every change.
class AmountKeypad extends StatefulWidget {
  const AmountKeypad({
    super.key,
    required this.currency,
    required this.onChanged,
    this.initial = '',
    this.accent = Tokens.danger,
  });

  final String currency;
  final ValueChanged<int> onChanged;
  final String initial;
  final Color accent;

  @override
  State<AmountKeypad> createState() => AmountKeypadState();
}

class AmountKeypadState extends State<AmountKeypad> {
  String _raw = '';

  @override
  void initState() {
    super.initState();
    _raw = widget.initial;
  }

  void setValue(String value) {
    setState(() => _raw = value);
    widget.onChanged(Money.parse(_raw, currency: widget.currency));
  }

  void _press(String key) {
    setState(() {
      if (key == 'del') {
        if (_raw.isNotEmpty) {
          _raw = _raw.substring(0, _raw.length - 1);
        }
      } else if (key == '.') {
        if (!_raw.contains('.')) {
          _raw = _raw.isEmpty ? '0.' : '$_raw.';
        }
      } else {
        if (_raw == '0') {
          _raw = key;
        } else if (_raw.length < 12) {
          _raw = '$_raw$key';
        }
      }
    });
    widget.onChanged(Money.parse(_raw, currency: widget.currency));
  }

  @override
  Widget build(BuildContext context) {
    final display = _raw.isEmpty ? '0' : _raw;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 18),
          decoration: BoxDecoration(
            color: Tokens.bgSoft,
            borderRadius: BorderRadius.circular(Tokens.radius),
            border: Border.all(color: Tokens.line),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.end,
            crossAxisAlignment: CrossAxisAlignment.baseline,
            textBaseline: TextBaseline.alphabetic,
            children: [
              Flexible(
                child: FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerRight,
                  child: Text(
                    display,
                    textDirection: TextDirection.ltr,
                    style: TextStyle(
                      fontSize: 40,
                      fontWeight: FontWeight.w800,
                      color: _raw.isEmpty ? Tokens.textMute : Tokens.text,
                      letterSpacing: -1,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                Money.symbolOf(widget.currency),
                style: const TextStyle(fontSize: 15, color: Tokens.textDim, fontWeight: FontWeight.w600),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        // A numeric keypad reads 1 2 3 everywhere, Arabic included, so the grid
        // is left-to-right even when the rest of the screen is right-to-left.
        Directionality(
          textDirection: TextDirection.ltr,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              _row(['1', '2', '3']),
              _row(['4', '5', '6']),
              _row(['7', '8', '9']),
              _row(['.', '0', 'del']),
            ],
          ),
        ),
      ],
    );
  }

  Widget _row(List<String> keys) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          for (final key in keys)
            Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 4),
                child: Material(
                  color: Tokens.surface2,
                  borderRadius: BorderRadius.circular(14),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(14),
                    onTap: () => _press(key),
                    child: SizedBox(
                      height: 54,
                      child: Center(
                        child: key == 'del'
                            ? const Icon(Icons.backspace_outlined, size: 20, color: Tokens.textDim)
                            : Text(
                                key,
                                style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w700),
                              ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}
