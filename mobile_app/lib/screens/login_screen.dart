import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_state.dart';
import '../core/theme.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _name = TextEditingController();
  final _server = TextEditingController();

  bool _registering = false;
  bool _showServer = false;
  bool _obscurePassword = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _server.text = context.read<AppState>().serverUrl;
  }

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    _name.dispose();
    _server.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _error = null);

    final app = context.read<AppState>();

    if (_showServer && _server.text.trim().isNotEmpty) {
      await app.setServerUrl(_server.text.trim());
    }

    if (_registering) {
      await app.register(_name.text, _email.text, _password.text);
    } else {
      await app.login(_email.text, _password.text);
    }

    if (!mounted) return;
    if (app.error != null) {
      setState(() => _error = app.error);
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.s;

    return Scaffold(
      body: Container(
        decoration: const BoxDecoration(
          gradient: RadialGradient(
            center: Alignment(-0.5, -1.05),
            radius: 0.95,
            colors: [Color(0x1F2DD4BF), Color(0x00070B10)],
            stops: [0.0, 0.62],
          ),
        ),
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 28),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      TextButton(
                        onPressed: () => app.setLocale(app.isArabic ? 'en' : 'ar'),
                        child: Text(app.isArabic ? 'English' : 'العربية'),
                      ),
                    ],
                  ),
                  Align(
                    alignment: AlignmentDirectional.centerStart,
                    child: Container(
                      width: 56,
                      height: 56,
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(colors: [Tokens.primary, Color(0xFF0EA5A0)]),
                        borderRadius: BorderRadius.circular(18),
                      ),
                      child: const Center(
                        child: Text('ف', style: TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: Tokens.primaryInk)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  Text(
                    _registering ? s.createAccountHint : s.loginSubtitle,
                    style: const TextStyle(fontSize: 15, color: Tokens.textDim),
                  ),
                  const SizedBox(height: 26),
                  Form(
                    key: _formKey,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (_registering) ...[
                          TextFormField(
                            controller: _name,
                            decoration: InputDecoration(labelText: s.name),
                            validator: (value) => (value == null || value.trim().isEmpty) ? s.name : null,
                          ),
                          const SizedBox(height: 12),
                        ],
                        TextFormField(
                          controller: _email,
                          keyboardType: TextInputType.emailAddress,
                          textDirection: TextDirection.ltr,
                          decoration: InputDecoration(labelText: s.email),
                          validator: (value) {
                            final text = value?.trim() ?? '';
                            if (text.isEmpty || !text.contains('@')) return s.email;
                            return null;
                          },
                        ),
                        const SizedBox(height: 12),
                        TextFormField(
                          controller: _password,
                          obscureText: _obscurePassword,
                          textDirection: TextDirection.ltr,
                          decoration: InputDecoration(
                            labelText: s.password,
                            suffixIcon: IconButton(
                              icon: Icon(
                                _obscurePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                                size: 20,
                                color: Tokens.textMute,
                              ),
                              onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                            ),
                          ),
                          validator: (value) => (value == null || value.length < 8) ? s.password : null,
                        ),
                      ],
                    ),
                  ),
                  if (_error != null) ...[
                    const SizedBox(height: 12),
                    Text(_error!, style: const TextStyle(color: Tokens.danger, fontSize: 12.5)),
                  ],
                  const SizedBox(height: 20),
                  FilledButton(
                    onPressed: app.loading ? null : _submit,
                    child: app.loading
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Tokens.primaryInk),
                          )
                        : Text(_registering ? s.register : s.login),
                  ),
                  const SizedBox(height: 8),
                  TextButton(
                    onPressed: () => setState(() {
                      _registering = !_registering;
                      _error = null;
                    }),
                    child: Text(_registering ? '${s.haveAccount} ${s.login}' : '${s.noAccount} ${s.register}'),
                  ),
                  TextButton(
                    onPressed: () => setState(() => _showServer = !_showServer),
                    child: Text(s.serverAddress, style: const TextStyle(color: Tokens.textMute, fontSize: 12)),
                  ),
                  if (_showServer)
                    TextField(
                      controller: _server,
                      textDirection: TextDirection.ltr,
                      decoration: InputDecoration(labelText: s.serverAddress, hintText: 'https://feloosy.wasmer.app/api/v1'),
                    ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
