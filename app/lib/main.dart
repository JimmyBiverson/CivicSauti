import 'package:flutter/material.dart';

import 'api/civic_sauti_api.dart';
import 'screens/home_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(
    CivicSautiApp(api: CivicSautiApi(tokenStore: const SecureTokenStore())),
  );
}

class CivicSautiApp extends StatelessWidget {
  const CivicSautiApp({required this.api, super.key});

  final CivicSautiApi api;

  static const brandGreen = Color(0xFF159767);
  static const navy = Color(0xFF103B50);
  static const page = Color(0xFFF3F6F9);

  @override
  Widget build(BuildContext context) {
    final scheme = ColorScheme.fromSeed(
      seedColor: brandGreen,
      primary: brandGreen,
      secondary: navy,
      surface: Colors.white,
    );
    return MaterialApp(
      title: 'CivicSauti',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: scheme,
        scaffoldBackgroundColor: page,
        appBarTheme: const AppBarTheme(
          backgroundColor: navy,
          foregroundColor: Colors.white,
          centerTitle: false,
          elevation: 0,
        ),
        cardTheme: CardThemeData(
          color: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
            side: const BorderSide(color: Color(0xFFE4EAF0)),
          ),
        ),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: Colors.white,
          contentPadding: const EdgeInsets.symmetric(
            horizontal: 14,
            vertical: 13,
          ),
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(10),
            borderSide: const BorderSide(color: Color(0xFFD5DEE6)),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(10),
            borderSide: const BorderSide(color: Color(0xFFD5DEE6)),
          ),
        ),
      ),
      home: HomeScreen(api: api),
    );
  }
}
