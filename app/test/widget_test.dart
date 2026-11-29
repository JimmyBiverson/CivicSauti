import 'dart:convert';

import 'package:app/api/civic_sauti_api.dart';
import 'package:app/main.dart';
import 'package:flutter/material.dart';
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
  testWidgets('dashboard loads categories from the CivicSauti API', (
    tester,
  ) async {
    final api = CivicSautiApi(
      tokenStore: MemoryTokenStore(),
      baseUri: Uri.parse('https://api.example.test/api/v1'),
      client: MockClient((request) async {
        expect(request.url.path, '/api/v1/categories');
        return http.Response(
          jsonEncode({
            'data': ['Healthcare', 'Roads and infrastructure'],
          }),
          200,
        );
      }),
    );

    await tester.pumpWidget(CivicSautiApp(api: api));
    await tester.pumpAndSettle();
    expect(find.text('Speak up for a better community.'), findsOneWidget);
    await tester.scrollUntilVisible(
      find.text('Healthcare'),
      300,
      scrollable: find.byType(Scrollable).first,
    );

    expect(find.text('Healthcare'), findsOneWidget);
    expect(find.text('Roads and infrastructure'), findsOneWidget);
    expect(find.text('0'), findsNothing);
  });
}
