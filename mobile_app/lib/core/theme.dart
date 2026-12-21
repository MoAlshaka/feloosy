import 'package:flutter/material.dart';

/// Same tokens as the web app so both products look like one family.
class Tokens {
  static const Color bg = Color(0xFF070B10);
  static const Color bgSoft = Color(0xFF0A1017);
  static const Color surface = Color(0xFF101823);
  static const Color surface2 = Color(0xFF16202C);
  static const Color surface3 = Color(0xFF1E2A38);
  static const Color line = Color(0xFF223040);
  static const Color lineSoft = Color(0xFF1A2532);
  static const Color text = Color(0xFFE9F0F7);
  static const Color textDim = Color(0xFF93A5B8);
  static const Color textMute = Color(0xFF6B7C8E);
  static const Color primary = Color(0xFF2DD4BF);
  static const Color primaryInk = Color(0xFF04231F);
  static const Color gold = Color(0xFFF0B45A);
  static const Color danger = Color(0xFFF87171);
  static const Color warn = Color(0xFFFBBF24);
  static const Color ok = Color(0xFF4ADE80);
  static const double radius = 18;
  static const double radiusSm = 12;
}

ThemeData buildTheme() {
  const scheme = ColorScheme.dark(
    primary: Tokens.primary,
    onPrimary: Tokens.primaryInk,
    secondary: Tokens.gold,
    onSecondary: Color(0xFF2A1B02),
    surface: Tokens.surface,
    onSurface: Tokens.text,
    error: Tokens.danger,
    onError: Colors.white,
  );

  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: Tokens.bg,
    canvasColor: Tokens.bg,
    dividerColor: Tokens.lineSoft,
    appBarTheme: const AppBarTheme(
      backgroundColor: Colors.transparent,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      centerTitle: false,
      titleTextStyle: TextStyle(color: Tokens.text, fontSize: 20, fontWeight: FontWeight.w700),
      iconTheme: IconThemeData(color: Tokens.text),
    ),
    cardTheme: CardThemeData(
      color: Tokens.surface,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(Tokens.radius),
        side: const BorderSide(color: Tokens.lineSoft),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Tokens.bgSoft,
      hintStyle: const TextStyle(color: Tokens.textMute),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(Tokens.radiusSm),
        borderSide: const BorderSide(color: Tokens.line),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(Tokens.radiusSm),
        borderSide: const BorderSide(color: Tokens.line),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(Tokens.radiusSm),
        borderSide: const BorderSide(color: Tokens.primary, width: 1.4),
      ),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: Tokens.primary,
        foregroundColor: Tokens.primaryInk,
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 15),
        textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Tokens.radiusSm)),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(foregroundColor: Tokens.primary),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: Tokens.text,
        side: const BorderSide(color: Tokens.line),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Tokens.radiusSm)),
      ),
    ),
    chipTheme: ChipThemeData(
      backgroundColor: Tokens.surface2,
      selectedColor: const Color(0x1F2DD4BF),
      side: const BorderSide(color: Tokens.lineSoft),
      labelStyle: const TextStyle(color: Tokens.textDim, fontSize: 13),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
    ),
    snackBarTheme: SnackBarThemeData(
      backgroundColor: Tokens.surface3,
      contentTextStyle: const TextStyle(color: Tokens.text),
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Tokens.radiusSm)),
    ),
    textTheme: const TextTheme(
      displaySmall: TextStyle(color: Tokens.text, fontSize: 30, fontWeight: FontWeight.w800, letterSpacing: -0.6),
      headlineSmall: TextStyle(color: Tokens.text, fontSize: 22, fontWeight: FontWeight.w700, letterSpacing: -0.3),
      titleMedium: TextStyle(color: Tokens.text, fontSize: 16, fontWeight: FontWeight.w700),
      titleSmall: TextStyle(color: Tokens.text, fontSize: 14, fontWeight: FontWeight.w600),
      bodyMedium: TextStyle(color: Tokens.text, fontSize: 14),
      bodySmall: TextStyle(color: Tokens.textDim, fontSize: 12.5),
      labelSmall: TextStyle(color: Tokens.textMute, fontSize: 11, letterSpacing: 0.4),
    ),
  );
}
