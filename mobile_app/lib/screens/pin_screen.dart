import 'package:flutter/material.dart';
import 'package:local_auth/local_auth.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/theme.dart';

class PinScreen extends StatefulWidget {
  const PinScreen({super.key});

  @override
  State<PinScreen> createState() => _PinScreenState();
}

class _PinScreenState extends State<PinScreen> {
  String _entered = '';
  bool _wrong = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _tryBiometrics());
  }

  Future<void> _tryBiometrics() async {
    final app = context.read<AppState>();
    if (!app.biometricEnabled) return;

    try {
      final auth = LocalAuthentication();
      final available = await auth.canCheckBiometrics;
      if (!available) return;

      final ok = await auth.authenticate(
        localizedReason: app.s.useBiometrics,
        options: const AuthenticationOptions(biometricOnly: true, stickyAuth: true),
      );
      if (ok && mounted) app.unlock();
    } catch (_) {
      // Fingerprint is a convenience; the PIN always works.
    }
  }

  void _press(String digit) {
    if (_entered.length >= 4) return;
    setState(() {
      _entered += digit;
      _wrong = false;
    });

    if (_entered.length == 4) {
      final app = context.read<AppState>();
      if (app.checkPin(_entered)) {
        app.unlock();
      } else {
        setState(() {
          _wrong = true;
          _entered = '';
        });
      }
    }
  }

  void _backspace() {
    if (_entered.isEmpty) return;
    setState(() => _entered = _entered.substring(0, _entered.length - 1));
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 58,
                  height: 58,
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(colors: [Tokens.primary, Color(0xFF0EA5A0)]),
                    borderRadius: BorderRadius.circular(18),
                  ),
                  child: const Center(
                    child: Text('ف', style: TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: Tokens.primaryInk)),
                  ),
                ),
                const SizedBox(height: 20),
                Text(s.pinTitle, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                const SizedBox(height: 22),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: List.generate(4, (index) {
                    final filled = index < _entered.length;
                    return Container(
                      margin: const EdgeInsets.symmetric(horizontal: 7),
                      width: 14,
                      height: 14,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: filled ? Tokens.primary : Colors.transparent,
                        border: Border.all(color: filled ? Tokens.primary : Tokens.line, width: 1.6),
                      ),
                    );
                  }),
                ),
                if (_wrong) ...[
                  const SizedBox(height: 12),
                  Text(s.pinWrong, style: const TextStyle(color: Tokens.danger, fontSize: 12.5)),
                ],
                const SizedBox(height: 26),
                for (final row in const [
                  ['1', '2', '3'],
                  ['4', '5', '6'],
                  ['7', '8', '9'],
                ])
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [for (final digit in row) _key(digit, () => _press(digit))],
                    ),
                  ),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    if (app.biometricEnabled)
                      _key('bio', _tryBiometrics, icon: Icons.fingerprint)
                    else
                      const SizedBox(width: 86),
                    _key('0', () => _press('0')),
                    _key('del', _backspace, icon: Icons.backspace_outlined),
                  ],
                ),
                const SizedBox(height: 18),
                TextButton(onPressed: () => app.logout(), child: Text(s.logout)),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _key(String label, VoidCallback onTap, {IconData? icon}) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 5),
      child: SizedBox(
        width: 76,
        height: 58,
        child: Material(
          color: Tokens.surface2,
          borderRadius: BorderRadius.circular(16),
          child: InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: onTap,
            child: Center(
              child: icon != null
                  ? Icon(icon, color: Tokens.textDim, size: 22)
                  : Text(label, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700)),
            ),
          ),
        ),
      ),
    );
  }
}
