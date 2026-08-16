import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../services/api_service.dart';
import 'dashboard_screen.dart';
import 'my_tickets_screen.dart';
import 'gede_info_notification_screen.dart';
import 'hiker_profile_screen.dart';

class MainNavigationScreen extends StatefulWidget {
  const MainNavigationScreen({super.key});

  @override
  State<MainNavigationScreen> createState() => _MainNavigationScreenState();
}

class _MainNavigationScreenState extends State<MainNavigationScreen> {
  int _selectedIndex = 0;

  final List<Widget> _screens = const [
    HikerDashboardScreen(),
    GedeInfoNotificationScreen(),
    MyTicketsScreen(),
    HikerProfileScreen(),
  ];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      final api = Provider.of<ApiService>(context, listen: false);
      
      // Fetch notifications for badge count (others loaded by dashboard)
      api.fetchNotifications();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(index: _selectedIndex, children: _screens),
      bottomNavigationBar: _GedeTrekBottomNav(
        selectedIndex: _selectedIndex,
        onSelected: (index) => setState(() => _selectedIndex = index),
      ),
    );
  }
}

class _GedeTrekBottomNav extends StatelessWidget {
  final int selectedIndex;
  final ValueChanged<int> onSelected;

  const _GedeTrekBottomNav({
    required this.selectedIndex,
    required this.onSelected,
  });

  static const _labels = ['Dashboard', 'Info & Notif', 'Tiket Saya', 'Pengaturan'];
  static const _glyphs = [
    GedeTrekIconGlyph.dashboard,
    GedeTrekIconGlyph.booking,
    GedeTrekIconGlyph.ticket,
    GedeTrekIconGlyph.settings,
  ];

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: GedeTrekColors.primary,
        boxShadow: [
          BoxShadow(
            color: GedeTrekColors.primary.withValues(alpha: 0.25),
            blurRadius: 16,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 58,
          child: Row(
            children: [
              for (var index = 0; index < _labels.length; index++)
                Expanded(
                  child: _BottomNavButton(
                    label: _labels[index],
                    glyph: _glyphs[index],
                    selected: selectedIndex == index,
                    activeColor: const Color(0xFFFBBF24), // Amber/Yellow color
                    onTap: () => onSelected(index),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _BottomNavButton extends StatelessWidget {
  final String label;
  final GedeTrekIconGlyph glyph;
  final bool selected;
  final Color activeColor;
  final VoidCallback onTap;
  const _BottomNavButton({
    required this.label,
    required this.glyph,
    required this.selected,
    required this.activeColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(6),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 2, vertical: 4),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            AnimatedContainer(
              duration: const Duration(milliseconds: 180),
              curve: Curves.easeOut,
              width: selected ? 54 : 34,
              height: 28,
              decoration: BoxDecoration(
                color: selected ? activeColor : Colors.transparent,
                borderRadius: BorderRadius.circular(8),
              ),
              alignment: Alignment.center,
              child: GedeTrekIcon(
                glyph,
                size: selected ? 18 : 20,
                color: selected ? const Color(0xFF012D1D) : Colors.white.withValues(alpha: 0.65),
                strokeWidth: selected ? 2.6 : 2.2,
                filled: selected,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.labelMedium?.copyWith(
                    fontSize: 11,
                    fontWeight: selected ? FontWeight.w800 : FontWeight.w600,
                    color: selected ? Colors.white : Colors.white.withValues(alpha: 0.65),
                  ),
            ),
          ],
        ),
      ),
    );
  }
}
