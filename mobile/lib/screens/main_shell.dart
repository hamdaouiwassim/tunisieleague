import 'package:flutter/material.dart';
import '../services/notification_service.dart';
import '../theme/app_theme.dart';
import 'home_screen.dart';
import 'more_screen.dart';
import 'news_screen.dart';
import 'notifications_screen.dart';
import 'results_screen.dart';
import 'standings_screen.dart';

class MainShell extends StatefulWidget {
  const MainShell({super.key});

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _index = 0;
  final _notifs = NotificationService.instance;

  @override
  void initState() {
    super.initState();
    _notifs.addListener(_onNotifChanged);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _notifs.openPendingIfAny();
    });
  }

  @override
  void dispose() {
    _notifs.removeListener(_onNotifChanged);
    super.dispose();
  }

  void _onNotifChanged() {
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final screens = [
      HomeScreen(
        onOpenStandings: () => setState(() => _index = 3),
        onOpenResults: () => setState(() => _index = 2),
        onOpenNews: () => setState(() => _index = 1),
      ),
      const NewsScreen(),
      const ResultsScreen(),
      const StandingsScreen(),
      const MoreScreen(),
    ];

    return Scaffold(
      appBar: AppBar(
        titleSpacing: 16,
        actions: [
          IconButton(
            tooltip: 'الإشعارات',
            onPressed: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => const NotificationsScreen()),
            ),
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_none_rounded, color: AppColors.slate900),
                if (_notifs.unreadCount > 0)
                  Positioned(
                    right: -2,
                    top: -2,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                      decoration: BoxDecoration(
                        color: AppColors.red600,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        '${_notifs.unreadCount}',
                        style: const TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w800),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 6),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: AppColors.border),
        ),
        title: Row(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: Image.asset('assets/images/logo.png', width: 34, height: 34),
            ),
            const SizedBox(width: 10),
            const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'TunisieLeague',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppColors.slate900),
                ),
                Text(
                  'الرابطة المحترفة الأولى التونسية',
                  style: TextStyle(fontSize: 11, color: AppColors.slate500),
                ),
              ],
            ),
          ],
        ),
      ),
      body: Stack(
        children: List.generate(screens.length, (i) {
          final active = _index == i;
          return IgnorePointer(
            ignoring: !active,
            child: AnimatedOpacity(
              opacity: active ? 1.0 : 0.0,
              duration: const Duration(milliseconds: 220),
              curve: Curves.easeOutCubic,
              child: AnimatedSlide(
                offset: active ? Offset.zero : const Offset(0, 0.015),
                duration: const Duration(milliseconds: 220),
                curve: Curves.easeOutCubic,
                child: TickerMode(
                  enabled: active,
                  child: screens[i],
                ),
              ),
            ),
          );
        }),
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        backgroundColor: AppColors.surface,
        indicatorColor: AppColors.red50,
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home_rounded, color: AppColors.red700),
            label: 'الرئيسية',
          ),
          NavigationDestination(
            icon: Icon(Icons.newspaper_outlined),
            selectedIcon: Icon(Icons.newspaper_rounded, color: AppColors.red700),
            label: 'الأخبار',
          ),
          NavigationDestination(
            icon: Icon(Icons.sports_soccer_outlined),
            selectedIcon: Icon(Icons.sports_soccer_rounded, color: AppColors.red700),
            label: 'النتائج',
          ),
          NavigationDestination(
            icon: Icon(Icons.leaderboard_outlined),
            selectedIcon: Icon(Icons.leaderboard_rounded, color: AppColors.red700),
            label: 'الترتيب',
          ),
          NavigationDestination(
            icon: Icon(Icons.grid_view_outlined),
            selectedIcon: Icon(Icons.grid_view_rounded, color: AppColors.red700),
            label: 'المزيد',
          ),
        ],
      ),
    );
  }
}
