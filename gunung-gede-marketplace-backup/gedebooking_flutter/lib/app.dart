import 'package:flutter/material.dart';
import 'core/theme/app_theme.dart';
import 'presentation/screens/main_screen.dart';
class GedeBookingApp extends StatelessWidget {
  const GedeBookingApp({super.key});
  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'GedeBooking',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      darkTheme: AppTheme.darkTheme,
      home: const MainScreen(),
    );
  }
}