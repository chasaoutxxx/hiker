import 'package:flutter/material.dart';
class AppTheme {
  static const _seedColor = Color(0xFF2E7D32);
  static final lightTheme = ThemeData(useMaterial3: true, colorScheme: ColorScheme.fromSeed(seedColor: _seedColor));
  static final darkTheme = ThemeData(useMaterial3: true, colorScheme: ColorScheme.fromSeed(seedColor: _seedColor, brightness: Brightness.dark));
}