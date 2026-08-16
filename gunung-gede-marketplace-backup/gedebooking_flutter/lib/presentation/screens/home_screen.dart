import 'package:flutter/material.dart';
class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});
  @override
  Widget build(BuildContext context) {
    return CustomScrollView(slivers: [
      SliverAppBar.large(title: const Text('GedeBooking'), expandedHeight: 200),
      SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.all(16), child: Column(children: [
        FilledButton(onPressed: (){}, child: const Text('Pendaftaran Pendakian'), style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(56))),
      ])))
    ]);
  }
}