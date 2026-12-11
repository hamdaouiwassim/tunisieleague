import 'package:flutter/material.dart';
import '../services/favorites_service.dart';
import '../services/notification_service.dart';
import '../theme/app_theme.dart';
import '../widgets/match_event_icon.dart';
import 'match_detail_screen.dart';
import 'news_detail_screen.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final _favs = FavoritesService.instance;
  final _notifs = NotificationService.instance;

  @override
  void initState() {
    super.initState();
    _notifs.markAllRead();
    _favs.addListener(_refresh);
    _notifs.addListener(_refresh);
  }

  @override
  void dispose() {
    _favs.removeListener(_refresh);
    _notifs.removeListener(_refresh);
    super.dispose();
  }

  void _refresh() {
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final items = _notifs.items;
    return Scaffold(
      appBar: AppBar(
        title: const Text('الإشعارات والمفضلة', style: TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          IconButton(
            tooltip: 'تحديث الآن',
            onPressed: () => _notifs.checkNow(),
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppColors.surface,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppColors.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('إعدادات التنبيهات', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                const SizedBox(height: 6),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  activeThumbColor: AppColors.red600,
                  title: const Text('أخبار جديدة', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                  value: _favs.notifyNews,
                  onChanged: (v) => _favs.setPreferences(news: v),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  activeThumbColor: AppColors.red600,
                  title: const Text('مباريات جديدة مضافة', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                  value: _favs.notifyMatches,
                  onChanged: (v) => _favs.setPreferences(matches: v),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  activeThumbColor: AppColors.red600,
                  title: const Text('النتائج النهائية', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                  value: _favs.notifyResults,
                  onChanged: (v) => _favs.setPreferences(results: v),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  activeThumbColor: AppColors.red600,
                  title: const Text('تعليق مباشر للأندية والمباريات المفضلة', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                  subtitle: Text(
                    'الأندية المفضلة: ${_favs.clubIds.length} • المباريات المفضلة: ${_favs.matchIds.length}',
                    style: const TextStyle(fontSize: 11, color: AppColors.slate500),
                  ),
                  value: _favs.notifyCommentary,
                  onChanged: (v) => _favs.setPreferences(commentary: v),
                ),
              ],
            ),
          ),
          const SizedBox(height: 18),
          const Text('أحدث الإشعارات', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          const SizedBox(height: 10),
          if (items.isEmpty)
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: AppColors.border),
              ),
              child: const Text(
                'لا توجد إشعارات جديدة حالياً. أضف نادياً أو مباراة إلى المفضلة لتصلك تنبيهات التعليق المباشر فوراً.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: AppColors.slate500),
              ),
            )
          else
            ...items.map((item) => Container(
                  margin: const EdgeInsets.only(bottom: 10),
                  decoration: BoxDecoration(
                    color: AppColors.surface,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: AppColors.border),
                  ),
                  child: ListTile(
                    onTap: item.targetSlug == null
                        ? null
                        : () {
                            if (item.type == 'news') {
                              Navigator.push(context, MaterialPageRoute(builder: (_) => NewsDetailScreen(slug: item.targetSlug!)));
                            } else {
                              Navigator.push(context, MaterialPageRoute(builder: (_) => MatchDetailScreen(slug: item.targetSlug!)));
                            }
                          },
                    leading: (item.imageUrl != null && item.imageUrl!.isNotEmpty)
                        ? ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: Image.network(
                              item.imageUrl!,
                              width: 48,
                              height: 48,
                              fit: BoxFit.cover,
                              errorBuilder: (_, __, ___) => const CircleAvatar(
                                backgroundColor: AppColors.red50,
                                child: Icon(Icons.newspaper_rounded, color: AppColors.red700),
                              ),
                            ),
                          )
                        : CircleAvatar(
                            backgroundColor: AppColors.red50,
                            child: item.eventType != null
                                ? MatchEventIcon(eventType: item.eventType, fallbackEmoji: item.iconEmoji)
                                : (item.iconEmoji != null && item.iconEmoji!.isNotEmpty)
                                    ? Text(item.iconEmoji!, style: const TextStyle(fontSize: 18))
                                    : Icon(
                                        item.type == 'news'
                                            ? Icons.newspaper_rounded
                                            : (item.type == 'commentary' ? Icons.campaign_rounded : Icons.sports_soccer_rounded),
                                        color: AppColors.red700,
                                      ),
                          ),
                    title: Text(item.title, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800)),
                    subtitle: Text(item.body, style: const TextStyle(fontSize: 12, color: AppColors.slate600)),
                  ),
                )),
        ],
      ),
    );
  }
}
