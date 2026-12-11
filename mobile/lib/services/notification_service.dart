import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../main.dart';
import '../screens/match_detail_screen.dart';
import '../screens/news_detail_screen.dart';
import 'api_service.dart';
import 'favorites_service.dart';

class AppNotificationItem {
  final String id;
  final String type; // news, match, result, commentary
  final String title;
  final String body;
  final String? targetSlug;
  final String? imageUrl;
  final String? iconEmoji;
  final String? eventType;
  final DateTime createdAt;
  bool isRead;

  AppNotificationItem({
    required this.id,
    required this.type,
    required this.title,
    required this.body,
    this.targetSlug,
    this.imageUrl,
    this.iconEmoji,
    this.eventType,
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
  static const _seenMotmOpenIdsKey = 'notif_seen_motm_open_ids';
  static const _seededKey = 'notif_seeded';

  final _plugin = FlutterLocalNotificationsPlugin();
  final _api = ApiService();
  final List<AppNotificationItem> _items = [];
  Timer? _timer;
  bool _initialized = false;
  bool _checking = false;
  String? _pendingPayload;

  List<AppNotificationItem> get items => List.unmodifiable(_items);
  int get unreadCount => _items.where((e) => !e.isRead).length;

  Future<void> init() async {
    if (_initialized) return;

    const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
    const initSettings = InitializationSettings(android: androidInit);
    await _plugin.initialize(
      initSettings,
      onDidReceiveNotificationResponse: (NotificationResponse response) {
        _handlePayload(response.payload);
      },
    );

    final launchDetails = await _plugin.getNotificationAppLaunchDetails();
    if (launchDetails?.didNotificationLaunchApp == true) {
      _pendingPayload = launchDetails?.notificationResponse?.payload;
    }

    final androidPlugin =
        _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    await androidPlugin?.requestNotificationsPermission();

    _initialized = true;
    await checkNow();
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 25), (_) => checkNow());
  }

  void openPendingIfAny() {
    final payload = _pendingPayload;
    if (payload == null) return;
    _pendingPayload = null;
    _handlePayload(payload);
  }

  void _handlePayload(String? payload) {
    if (payload == null || payload.isEmpty) return;
    try {
      final data = jsonDecode(payload) as Map<String, dynamic>;
      final type = (data['type'] ?? '').toString();
      final slug = (data['slug'] ?? '').toString();
      if (slug.isEmpty) return;

      final nav = appNavigatorKey.currentState;
      if (nav == null) {
        _pendingPayload = payload;
        return;
      }

      if (type == 'news') {
        nav.push(MaterialPageRoute(builder: (_) => NewsDetailScreen(slug: slug)));
      } else {
        nav.push(MaterialPageRoute(builder: (_) => MatchDetailScreen(slug: slug)));
      }
    } catch (_) {
      // Ignore malformed notification payload
    }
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
      final motmOpenList = (feed['motm_open'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

      int maxNewsId = prefs.getInt(_lastNewsIdKey) ?? 0;
      int maxMatchId = prefs.getInt(_lastMatchIdKey) ?? 0;
      final seenResults = (prefs.getStringList(_seenResultIdsKey) ?? []).toSet();
      int maxEventId = prefs.getInt(_lastEventIdKey) ?? 0;
      final seenMotmOpen = (prefs.getStringList(_seenMotmOpenIdsKey) ?? []).toSet();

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
        for (final mo in motmOpenList) {
          seenMotmOpen.add('${mo['id']}');
        }
        await prefs.setInt(_lastNewsIdKey, maxNewsId);
        await prefs.setInt(_lastMatchIdKey, maxMatchId);
        await prefs.setStringList(_seenResultIdsKey, seenResults.take(50).toList());
        await prefs.setInt(_lastEventIdKey, maxEventId);
        await prefs.setStringList(_seenMotmOpenIdsKey, seenMotmOpen.take(50).toList());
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
              imageUrl: n['thumbnail_url'] as String?,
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
              iconEmoji: c['icon'] as String?,
              eventType: c['event_type'] as String?,
            );
          }
        }
      }

      // 5. Man of the Match voting open at 70'
      for (final mo in motmOpenList) {
        final idStr = '${mo['id']}';
        if (!seenMotmOpen.contains(idStr)) {
          seenMotmOpen.add(idStr);
          await _dispatch(
            id: 'motm_$idStr',
            type: 'motm',
            title: "⭐ اختر رجل المباراة — الدقيقة ${mo['minute'] ?? 70}'",
            body: '${mo['home_name']} ضد ${mo['away_name']} — التصويت متاح الآن!',
            targetSlug: mo['slug'] as String?,
            iconEmoji: '⭐',
          );
        }
      }

      await prefs.setInt(_lastNewsIdKey, maxNewsId);
      await prefs.setInt(_lastMatchIdKey, maxMatchId);
      await prefs.setStringList(_seenResultIdsKey, seenResults.toList().reversed.take(50).toList());
      await prefs.setInt(_lastEventIdKey, maxEventId);
      await prefs.setStringList(_seenMotmOpenIdsKey, seenMotmOpen.toList().reversed.take(50).toList());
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
    String? imageUrl,
    String? iconEmoji,
    String? eventType,
  }) async {
    _items.insert(
      0,
      AppNotificationItem(
        id: id,
        type: type,
        title: title,
        body: body,
        targetSlug: targetSlug,
        imageUrl: imageUrl,
        iconEmoji: iconEmoji,
        eventType: eventType,
        createdAt: DateTime.now(),
      ),
    );
    if (_items.length > 50) {
      _items.removeRange(50, _items.length);
    }
    notifyListeners();

    ByteArrayAndroidBitmap? bitmap;
    if (imageUrl != null && imageUrl.isNotEmpty) {
      try {
        final res = await http.get(Uri.parse(imageUrl)).timeout(const Duration(seconds: 4));
        if (res.statusCode == 200 && res.bodyBytes.isNotEmpty) {
          bitmap = ByteArrayAndroidBitmap(res.bodyBytes);
        }
      } catch (_) {
        // Fallback to standard notification without thumbnail
      }
    }

    final androidDetails = AndroidNotificationDetails(
      'tunisieleague_updates',
      'تحديثات TunisieLeague',
      channelDescription: 'إشعارات الأخبار والمباريات والنتائج والتعليق المباشر',
      importance: Importance.high,
      priority: Priority.high,
      largeIcon: bitmap,
      styleInformation: bitmap != null
          ? BigPictureStyleInformation(bitmap, largeIcon: bitmap, contentTitle: title, summaryText: body)
          : null,
    );

    final payload = (targetSlug != null && targetSlug.isNotEmpty)
        ? jsonEncode({'type': type, 'slug': targetSlug})
        : null;

    await _plugin.show(
      id.hashCode & 0x7fffffff,
      title,
      body,
      NotificationDetails(android: androidDetails),
      payload: payload,
    );
  }
}
