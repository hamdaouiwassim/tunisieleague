import 'package:flutter/material.dart';
import '../theme/app_theme.dart';
import 'clubs_screen.dart';
import 'scorers_screen.dart';
import 'transfers_screen.dart';

class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final items = [
      (
        icon: Icons.shield_outlined,
        title: 'الأندية',
        subtitle: 'بطاقات الأندية، الملاعب، التشكيلة والمباريات',
        page: const ClubsScreen(),
      ),
      (
        icon: Icons.emoji_events_outlined,
        title: 'الهدافون',
        subtitle: 'ترتيب هدافي الرابطة المحترفة الأولى',
        page: const ScorersScreen(),
      ),
      (
        icon: Icons.swap_horiz_rounded,
        title: 'الانتقالات',
        subtitle: 'آخر صفقات الميركاتو التونسي',
        page: const TransfersScreen(),
      ),
    ];

    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: items.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (context, i) {
        final item = items[i];
        return Container(
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppColors.border),
          ),
          child: ListTile(
            onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => item.page)),
            leading: CircleAvatar(
              backgroundColor: AppColors.red50,
              child: Icon(item.icon, color: AppColors.red700),
            ),
            title: Text(item.title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
            subtitle: Text(item.subtitle, style: const TextStyle(fontSize: 12, color: AppColors.slate500)),
            trailing: const Icon(Icons.chevron_right_rounded, color: AppColors.slate400),
          ),
        );
      },
    );
  }
}
