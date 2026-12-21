import 'dart:convert';

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Everything that has to survive a restart: the API token and PIN in the
/// platform keystore, the cache and the offline queue in shared preferences.
class Store {
  Store(this._prefs, this._secure);

  final SharedPreferences _prefs;
  final FlutterSecureStorage _secure;

  static Future<Store> open() async {
    final prefs = await SharedPreferences.getInstance();
    return Store(prefs, const FlutterSecureStorage());
  }

  static const _tokenKey = 'feloosy.token';
  static const _pinKey = 'feloosy.pin';
  static const _biometricKey = 'feloosy.biometric';
  static const _baseUrlKey = 'feloosy.base_url';
  static const _localeKey = 'feloosy.locale';
  static const _cacheKey = 'feloosy.bootstrap_cache';
  static const _queueKey = 'feloosy.pending_queue';

  Future<String?> token() => _secure.read(key: _tokenKey);

  Future<void> saveToken(String? value) async {
    if (value == null || value.isEmpty) {
      await _secure.delete(key: _tokenKey);
    } else {
      await _secure.write(key: _tokenKey, value: value);
    }
  }

  Future<String?> pinHash() => _secure.read(key: _pinKey);

  Future<void> savePinHash(String? value) async {
    if (value == null) {
      await _secure.delete(key: _pinKey);
    } else {
      await _secure.write(key: _pinKey, value: value);
    }
  }

  bool biometricEnabled() => _prefs.getBool(_biometricKey) ?? false;

  Future<void> setBiometricEnabled(bool value) => _prefs.setBool(_biometricKey, value);

  /// Where the app looks for the server, in order: what the user saved in
  /// settings, then the address the build was compiled with (the APK from
  /// GitHub Actions is built with the deployed server baked in), then the
  /// development defaults.
  String baseUrl() {
    final saved = _prefs.getString(_baseUrlKey);
    if (saved != null && saved.isNotEmpty) return saved;
    if (kIsWeb) return '${Uri.base.origin}/api/v1';
    const fromBuild = String.fromEnvironment('API_BASE_URL');
    if (fromBuild.isNotEmpty) return fromBuild;
    return 'https://feloosy.wasmer.app/api/v1';
  }

  Future<void> setBaseUrl(String value) => _prefs.setString(_baseUrlKey, value);

  String locale() => _prefs.getString(_localeKey) ?? 'ar';

  Future<void> setLocale(String value) => _prefs.setString(_localeKey, value);

  Future<void> saveBootstrap(Map<String, dynamic> payload) =>
      _prefs.setString(_cacheKey, jsonEncode(payload));

  Map<String, dynamic>? cachedBootstrap() {
    final raw = _prefs.getString(_cacheKey);
    if (raw == null) return null;
    try {
      return jsonDecode(raw) as Map<String, dynamic>;
    } catch (_) {
      return null;
    }
  }

  Future<void> clearCache() => _prefs.remove(_cacheKey);

  List<Map<String, dynamic>> pending() {
    final raw = _prefs.getString(_queueKey);
    if (raw == null) return [];
    try {
      return (jsonDecode(raw) as List).cast<Map<String, dynamic>>();
    } catch (_) {
      return [];
    }
  }

  Future<void> setPending(List<Map<String, dynamic>> items) =>
      _prefs.setString(_queueKey, jsonEncode(items));

  Future<void> wipe() async {
    await saveToken(null);
    await savePinHash(null);
    await _prefs.remove(_cacheKey);
    await _prefs.remove(_queueKey);
  }
}
