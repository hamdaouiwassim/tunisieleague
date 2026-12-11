import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'api_service.dart';
import 'favorites_service.dart';

class AppNotificationItem {
  final String id;
  final String type; // news, match, result, commentary
  final String title;
  final String body;
  final String? targetSlug;
  final DateTime createdAt;
  bool isRead;

  AppNotificationItem({
    required this.id,
    required this.type,
    required this.title,
    required this.body,
    this.targetSlug,
    required this.createdAt,
    this.isRead = false,
  });
}

class NotificationService extends ChangeNotifier {
  NotificationService._();
  static final NotificationService instance = NotificationService._();

  static const _lastNewsIdKey = 'notif_last_news_id';
  static const _lastMatchIdKey = 'notif_last_match_id';
  static const _seenResultIdsKey = 'notif_seen_result_ids';
  static const _lastEventIdKey = 'notif_last_event_id';
  static const _seededKey = 'notif_seeded';

  final _plugin = FlutterLocalNotificationsPlugin();
  final _api = ApiService();
  final List<AppNotificationItem> _items = [];
  Timer? _timer;
  bool _initialized = false;
  bool _checking = false;

  List<AppNotificationItem> get items => List.unmodifiable(_items);
  int get unreadCount => _items.where((e) => !e.isRead).length;

  Future<void> init() async {
    if (_initialized) return;

    const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
    const initSettings = InitializationSettings(android: androidInit);
    await _plugin.initialize(initSettings);

    final androidPlugin =
        _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    await androidPlugin?.requestNotificationsPermission();

    _initialized = true;
    await checkNow();
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 25), (_) => checkNow());
  }

  void markAllRead() {
    for (final item in _items) {
      item.isRead = true;
    }
    notifyListeners();
  }

  Future<void> checkNow() async {
    if (_checking) return;
    _checking = true;
    try {
      final favs = FavoritesService.instance;
      await favs.init();

      final feed = await _api.fetchNotificationsFeed(
        clubIds: favs.clubIds,
        matchIds: favs.matchIds,
      );

      final prefs = await SharedPreferences.getInstance();
      final seeded = prefs.getBool(_seededKey) ?? false;

      final newsList = (feed['news'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();
      final matchList = (feed['matches'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();
      final resultList = (feed['results'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();
      final commentaryList = (feed['commentary'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

      int maxNewsId = prefs.getInt(_lastNewsIdKey) ?? 0;
      int maxMatchId = prefs.getInt(_lastMatchIdKey) ?? 0;
      final seenResults = (prefs.getStringList(_seenResultIdsKey) ?? []).toSet();
      int maxEventId = prefs.getInt(_lastEventIdKey) ?? 0;

      if (!seeded) {
        for (final n in newsList) {
          final id = (n['id'] as num?)?.toInt() ?? 0;
          if (id > maxNewsId) maxNewsId = id;
        }
        for (final m in matchList) {
          final id = (m['id'] as num?)?.toInt() ?? 0;
          if (id > maxMatchId) maxMatchId = id;
        }
        for (final r in resultList) {
          seenResults.add('${r['id']}');
        }
        for (final c in commentaryList) {
          final id = (c['id'] as num?)?.toInt() ?? 0;
          if (id > maxEventId) maxEventId = id;
        }
        await prefs.setInt(_lastNewsIdKey, maxNewsId);
        await prefs.setInt(_lastMatchIdKey, maxMatchId);
        await prefs.setStringList(_seenResultIdsKey, seenResults.take(50).toList());
        await prefs.setInt(_lastEventIdKey, maxEventId);
        await prefs.setBool(_seededKey, true);
        return;
      }

      // 1. New blog posts
      for (final n in newsList.reversed) {
        final id = (n['id'] as num?)?.toInt() ?? 0;
        if (id > maxNewsId) {
          maxNewsId = id;
          if (favs.notifyNews) {
            await _dispatch(
              id: 'news_$id',
              type: 'news',
              title: 'خبر جديد في TunisieLeague',
              body: '${n['title'] ?? ''}',
              targetSlug: n['slug'] as String?,
            );
          }
        }
      }

      // 2. New matches added
      for (final m in matchList.reversed) {
        final id = (m['id'] as num?)?.toInt() ?? 0;
        if (id > maxMatchId) {
          maxMatchId = id;
          if (favs.notifyMatches) {
            await _dispatch(
              id: 'match_$id',
              type: 'match',
              title: 'مباراة جديدة — الجولة ${m['round']}',
              body: '${m['home_name']} ضد ${m['away_name']} (${m['kickoff_label'] ?? ''})',
              targetSlug: m['slug'] as String?,
            );
          }
        }
      }

      // 3. New finished match results
      for (final r in resultList.reversed) {
        final idStr = '${r['id']}';
        if (!seenResults.contains(idStr)) {
          seenResults.add(idStr);
          if (favs.notifyResults) {
            await _dispatch(
              id: 'result_$idStr',
              type: 'result',
              title: 'نتيجة نهائية — الجولة ${r['round']}',
              body: '${r['home_name']} ${r['home_score'] ?? 0} - ${r['away_score'] ?? 0} ${r['away_name']}',
              targetSlug: r['slug'] as String?,
            );
          }
        }
      }

      // 4. Live commentary for favorite clubs or favorite matches
      for (final c in commentaryList.reversed) {
        final id = (c['id'] as num?)?.toInt() ?? 0;
        if (id > maxEventId) {
          maxEventId = id;
          if (favs.notifyCommentary) {
            final details = (c['description'] ?? c['player_name'] ?? c['label'] ?? '').toString();
            await _dispatch(
              id: 'commentary_$id',
              type: 'commentary',
              title: '${c['icon'] ?? '🎙️'} ${c['minute'] ?? ''} • ${c['home_name']} - ${c['away_name']}',
              body: details,
              targetSlug: c['match_slug'] as String?,
            );
          }
        }
      }

      await prefs.setInt(_lastNewsIdKey, maxNewsId);
      await prefs.setInt(_lastMatchIdKey, maxMatchId);
      await prefs.setStringList(_seenResultIdsKey, seenResults.toList().reversed.take(50).toList());
      await prefs.setInt(_lastEventIdKey, maxEventId);
    } catch (_) {
      // Ignore transient network errors during background polling
    } finally {
      _checking = false;
    }
  }

  Future<void> _dispatch({
    required String id,
    required String type,
    required String title,
    required String body,
    String? targetSlug,
  }) async {
    _items.insert(
      0,
      AppNotificationItem(
        id: id,
        type: type,
        title: title,
        body: body,
        targetSlug: targetSlug,
        createdAt: DateTime.now(),
      ),
    );
    if (_items.length > 50) {
      _items.removeRange(50, _items.length);
    }
    notifyListeners();

    const androidDetails = AndroidNotificationDetails(
      'tunisieleague_updates',
      'تحديثات TunisieLeague',
      channelDescription: 'إشعارات الأخبار والمباريات والنتائج والتعليق المباشر',
      importance: Importance.high,
      priority: Priority.high,
    );
    await _plugin.show(
      id.hashCode & 0x7fffffff,
      title,
      body,
      const NotificationDetails(android: androidDetails),
    );
  }
}
