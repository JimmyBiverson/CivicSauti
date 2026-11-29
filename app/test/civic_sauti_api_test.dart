import 'dart:convert';

import 'package:app/api/civic_sauti_api.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

class MemoryTokenStore implements TokenStore {
  String? token;

  @override
  Future<String?> read() async => token;

  @override
  Future<void> write(String value) async => token = value;

  @override
  Future<void> delete() async => token = null;
}

void main() {
  group('CivicSautiApi', () {
    test('login persists the Sanctum token and returns the user', () async {
      final tokenStore = MemoryTokenStore();
      final api = CivicSautiApi(
        tokenStore: tokenStore,
        baseUri: Uri.parse('https://api.example.test/api/v1'),
        client: MockClient((request) async {
          expect(request.method, 'POST');
          expect(request.url.path, '/api/v1/auth/login');
          expect(jsonDecode(request.body), {
            'email': 'citizen@example.test',
            'password': 'Example-password-123!',
            'device_name': 'CivicSauti mobile',
          });
          return http.Response(
            jsonEncode({
              'data': {
                'token': 'issued-token',
                'user': {
                  'id': 42,
                  'name': 'A Citizen',
                  'email': 'citizen@example.test',
                },
              },
            }),
            200,
          );
        }),
      );

      final user = await api.login(
        email: 'citizen@example.test',
        password: 'Example-password-123!',
      );

      expect(tokenStore.token, 'issued-token');
      expect(user.name, 'A Citizen');
      expect(user.id, 42);
    });

    test('expired session tokens are removed during restore', () async {
      final tokenStore = MemoryTokenStore()..token = 'expired-token';
      final api = CivicSautiApi(
        tokenStore: tokenStore,
        baseUri: Uri.parse('https://api.example.test/api/v1'),
        client: MockClient((request) async {
          expect(request.headers['authorization'], 'Bearer expired-token');
          return http.Response(
            jsonEncode({'message': 'Unauthenticated.'}),
            401,
          );
        }),
      );

      expect(await api.restoreSession(), isNull);
      expect(tokenStore.token, isNull);
    });

    test(
      'anonymous report submission returns its one-time tracking receipt',
      () async {
        final api = CivicSautiApi(
          tokenStore: MemoryTokenStore(),
          baseUri: Uri.parse('https://api.example.test/api/v1'),
          client: MockClient((request) async {
            expect(request.method, 'POST');
            expect(request.url.path, '/api/v1/anonymous/reports');
            expect(jsonDecode(request.body), {
              'title': 'Unsafe road crossing',
              'category': 'Roads and infrastructure',
              'description':
                  'A damaged crossing near the market has remained unsafe for several months.',
              'publication_requested': '1',
            });
            return http.Response(
              jsonEncode({
                'data': {
                  'reference': 'CS-2026-ABCD1234',
                  'tracking_code': 'private-one-time-code-1234567890',
                  'status': 'submitted',
                  'evidence_count': 0,
                },
              }),
              201,
            );
          }),
        );

        final receipt = await api.submitReport(
          title: 'Unsafe road crossing',
          category: 'Roads and infrastructure',
          description:
              'A damaged crossing near the market has remained unsafe for several months.',
          region: '',
          requestPublication: true,
          anonymous: true,
          evidence: const [],
        );

        expect(receipt.reference, 'CS-2026-ABCD1234');
        expect(receipt.trackingCode, 'private-one-time-code-1234567890');
        expect(receipt.status, 'submitted');
      },
    );

    test(
      'anonymous report tracking sends both private lookup values',
      () async {
        final api = CivicSautiApi(
          tokenStore: MemoryTokenStore(),
          baseUri: Uri.parse('https://api.example.test/api/v1'),
          client: MockClient((request) async {
            expect(request.url.path, '/api/v1/anonymous/reports/track');
            expect(jsonDecode(request.body), {
              'reference': 'CS-2026-ABCD1234',
              'tracking_code': 'private-one-time-code-1234567890',
            });
            return http.Response(
              jsonEncode({
                'data': {
                  'reference': 'CS-2026-ABCD1234',
                  'title': 'Unsafe road crossing',
                  'category': 'Roads and infrastructure',
                  'description':
                      'A damaged crossing has remained unsafe for months.',
                  'status': 'in_review',
                  'submitted_at': '2026-02-14T10:00:00.000000Z',
                  'evidence_count': 1,
                },
              }),
              200,
            );
          }),
        );

        final report = await api.trackAnonymousReport(
          reference: 'CS-2026-ABCD1234',
          trackingCode: 'private-one-time-code-1234567890',
        );

        expect(report.status, 'in_review');
        expect(report.evidenceCount, 1);
      },
    );
  });
}
