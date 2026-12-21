import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

class ApiException implements Exception {
  ApiException(this.statusCode, this.message, {this.errors = const {}});

  final int statusCode;
  final String message;
  final Map<String, List<String>> errors;

  bool get isUnauthenticated => statusCode == 401;
  bool get isOffline => statusCode == 0;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({required this.baseUrl});

  String baseUrl;
  String? token;

  static const Duration _timeout = Duration(seconds: 20);

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Uri _uri(String path, [Map<String, String>? query]) {
    final base = baseUrl.endsWith('/') ? baseUrl.substring(0, baseUrl.length - 1) : baseUrl;
    final full = '$base$path';
    final uri = Uri.parse(full);
    if (query == null || query.isEmpty) return uri;
    final merged = <String, String>{...uri.queryParameters};
    query.forEach((key, value) {
      if (value.isNotEmpty) merged[key] = value;
    });
    return uri.replace(queryParameters: merged);
  }

  Future<Map<String, dynamic>> get(String path, {Map<String, String>? query}) async {
    return _send(() => http.get(_uri(path, query), headers: _headers));
  }

  Future<Map<String, dynamic>> post(String path, [Map<String, dynamic>? body]) async {
    return _send(() => http.post(_uri(path), headers: _headers, body: jsonEncode(body ?? {})));
  }

  Future<Map<String, dynamic>> patch(String path, [Map<String, dynamic>? body]) async {
    return _send(() => http.patch(_uri(path), headers: _headers, body: jsonEncode(body ?? {})));
  }

  Future<Map<String, dynamic>> put(String path, [Map<String, dynamic>? body]) async {
    return _send(() => http.put(_uri(path), headers: _headers, body: jsonEncode(body ?? {})));
  }

  Future<Map<String, dynamic>> delete(String path, [Map<String, dynamic>? body]) async {
    return _send(() => http.delete(_uri(path), headers: _headers, body: body == null ? null : jsonEncode(body)));
  }

  Future<Map<String, dynamic>> _send(Future<http.Response> Function() request) async {
    http.Response response;
    try {
      response = await request().timeout(_timeout);
    } on TimeoutException {
      throw ApiException(0, 'انتهت مهلة الاتصال بالسيرفر');
    } catch (_) {
      throw ApiException(0, 'مفيش اتصال بالسيرفر');
    }

    final body = response.body.isEmpty ? <String, dynamic>{} : _decode(response.body);

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return body;
    }

    final errors = <String, List<String>>{};
    if (body['errors'] is Map) {
      (body['errors'] as Map).forEach((key, value) {
        if (value is List) {
          errors[key.toString()] = value.map((e) => e.toString()).toList();
        }
      });
    }

    final message = body['message']?.toString() ??
        (errors.isNotEmpty ? errors.values.first.first : 'حصلت مشكلة (${response.statusCode})');

    throw ApiException(response.statusCode, message, errors: errors);
  }

  Map<String, dynamic> _decode(String raw) {
    try {
      final decoded = jsonDecode(raw);
      return decoded is Map<String, dynamic> ? decoded : {'data': decoded};
    } catch (_) {
      return {};
    }
  }
}
