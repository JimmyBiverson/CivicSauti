import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../models/civic_sauti_models.dart';

abstract interface class TokenStore {
  Future<String?> read();
  Future<void> write(String token);
  Future<void> delete();
}

class SecureTokenStore implements TokenStore {
  const SecureTokenStore();

  static const _storage = FlutterSecureStorage();
  static const _key = 'civicsauti.api_token';

  @override
  Future<String?> read() => _storage.read(key: _key);

  @override
  Future<void> write(String token) => _storage.write(key: _key, value: token);

  @override
  Future<void> delete() => _storage.delete(key: _key);
}

class ApiException implements Exception {
  const ApiException(this.message, {this.statusCode, this.errors = const {}});

  final String message;
  final int? statusCode;
  final Map<String, List<String>> errors;

  @override
  String toString() => message;
}

class CivicSautiApi {
  CivicSautiApi({
    required TokenStore tokenStore,
    http.Client? client,
    Uri? baseUri,
  }) : _tokenStore = tokenStore,
       _client = client ?? http.Client(),
       _baseUri =
           baseUri ??
           Uri.parse(
             const String.fromEnvironment(
               'CIVICSAUTI_API_URL',
               defaultValue: 'http://10.0.2.2:8000/api/v1',
             ),
           ) {
    if (kReleaseMode && _baseUri.scheme != 'https') {
      throw ArgumentError(
        'The CivicSauti API must use HTTPS in release builds.',
      );
    }
  }

  final TokenStore _tokenStore;
  final http.Client _client;
  final Uri _baseUri;

  Uri _uri(String path) {
    final basePath = _baseUri.path.replaceFirst(RegExp(r'/$'), '');
    return _baseUri.replace(path: '$basePath/$path');
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, dynamic>? body,
    bool authenticated = false,
  }) async {
    final headers = <String, String>{'Accept': 'application/json'};
    if (body != null) headers['Content-Type'] = 'application/json';
    if (authenticated) {
      final token = await _tokenStore.read();
      if (token == null) {
        throw const ApiException('Sign in to continue.', statusCode: 401);
      }
      headers['Authorization'] = 'Bearer $token';
    }

    final request = http.Request(method, _uri(path))..headers.addAll(headers);
    if (body != null) request.body = jsonEncode(body);

    final response = await _client
        .send(request)
        .timeout(const Duration(seconds: 45));
    final text = await response.stream.bytesToString().timeout(
      const Duration(seconds: 45),
    );
    final decoded = text.isEmpty ? <String, dynamic>{} : _decodeMap(text);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw _exception(response.statusCode, decoded);
    }
    return decoded;
  }

  Map<String, dynamic> _decodeMap(String text) {
    final decoded = jsonDecode(text);
    if (decoded is Map<String, dynamic>) return decoded;
    throw const ApiException('The server returned an unexpected response.');
  }

  ApiException _exception(int statusCode, Map<String, dynamic> response) {
    final rawErrors = response['errors'];
    final errors = <String, List<String>>{};
    if (rawErrors is Map) {
      for (final entry in rawErrors.entries) {
        final value = entry.value;
        if (value is List) {
          errors[entry.key.toString()] = value
              .map((item) => item.toString())
              .toList();
        }
      }
    }
    return ApiException(
      response['message'] as String? ?? 'Request failed ($statusCode).',
      statusCode: statusCode,
      errors: errors,
    );
  }

  Future<CivicSautiUser?> restoreSession() async {
    if (await _tokenStore.read() == null) return null;
    try {
      return await currentUser();
    } on ApiException catch (error) {
      if (error.statusCode == 401 || error.statusCode == 403) {
        await _tokenStore.delete();
        return null;
      }
      rethrow;
    }
  }

  Future<CivicSautiUser> login({
    required String email,
    required String password,
  }) async {
    final response = await _request(
      'POST',
      'auth/login',
      body: {
        'email': email,
        'password': password,
        'device_name': 'CivicSauti mobile',
      },
    );
    return _storeSession(response);
  }

  Future<CivicSautiUser> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await _request(
      'POST',
      'auth/register',
      body: {
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
        'device_name': 'CivicSauti mobile',
      },
    );
    return _storeSession(response);
  }

  Future<CivicSautiUser> _storeSession(Map<String, dynamic> response) async {
    final data = response['data'] as Map<String, dynamic>;
    final token = data['token'] as String?;
    if (token == null || token.isEmpty) {
      throw const ApiException('The server did not issue an access token.');
    }
    await _tokenStore.write(token);
    return CivicSautiUser.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<CivicSautiUser> currentUser() async {
    final response = await _request('GET', 'auth/me', authenticated: true);
    return CivicSautiUser.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<void> logout() async {
    try {
      await _request('POST', 'auth/logout', authenticated: true);
    } finally {
      await _tokenStore.delete();
    }
  }

  Future<List<String>> categories() async {
    final response = await _request('GET', 'categories');
    return (response['data'] as List<dynamic>).cast<String>();
  }

  Future<List<CivicReport>> myReports() async {
    final response = await _request('GET', 'reports/mine', authenticated: true);
    final data = response['data'] as List<dynamic>;
    return data
        .map((item) => CivicReport.fromJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<AnonymousReportReceipt> submitReport({
    required String title,
    required String category,
    required String description,
    required String region,
    required bool requestPublication,
    required bool anonymous,
    required List<EvidenceFile> evidence,
  }) async {
    final fields = <String, String>{
      'title': title,
      'category': category,
      'description': description,
      if (region.trim().isNotEmpty) 'region': region.trim(),
      'publication_requested': requestPublication ? '1' : '0',
    };
    final path = anonymous ? 'anonymous/reports' : 'reports';
    final token = anonymous ? null : await _tokenStore.read();
    if (!anonymous && token == null) {
      throw const ApiException(
        'Sign in before submitting a report to your account.',
      );
    }

    if (evidence.isEmpty) {
      final response = await _request(
        'POST',
        path,
        body: fields,
        authenticated: !anonymous,
      );
      return AnonymousReportReceipt.fromJson(
        response['data'] as Map<String, dynamic>,
      );
    }

    final request = http.MultipartRequest('POST', _uri(path))
      ..headers['Accept'] = 'application/json'
      ..fields.addAll(fields);
    if (token != null) request.headers['Authorization'] = 'Bearer $token';

    for (final item in evidence) {
      final file = item.file;
      request.files.add(
        http.MultipartFile(
          'evidence[]',
          file.readAsByteStream(),
          item.sizeBytes,
          filename: file.name,
        ),
      );
    }

    final streamed = await _client
        .send(request)
        .timeout(const Duration(seconds: 60));
    final text = await streamed.stream.bytesToString().timeout(
      const Duration(seconds: 60),
    );
    final response = text.isEmpty ? <String, dynamic>{} : _decodeMap(text);
    if (streamed.statusCode < 200 || streamed.statusCode >= 300) {
      throw _exception(streamed.statusCode, response);
    }
    return AnonymousReportReceipt.fromJson(
      response['data'] as Map<String, dynamic>,
    );
  }

  Future<TrackedReport> trackAnonymousReport({
    required String reference,
    required String trackingCode,
  }) async {
    final response = await _request(
      'POST',
      'anonymous/reports/track',
      body: {'reference': reference, 'tracking_code': trackingCode},
    );
    return TrackedReport.fromJson(response['data'] as Map<String, dynamic>);
  }
}
