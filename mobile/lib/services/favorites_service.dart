import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class FavoritesService extends ChangeNotifier {
  FavoritesService._();
  static final FavoritesService instance = FavoritesService._();

  static const _clubsKey = 'favorite_club_ids';
  static const _matchesKey = 'favorite_match_ids';
  static const _notifyNewsKey = 'notify_news';
  static const _notifyMatchesKey = 'notify_matches';
  static const _notifyResultsKey = 'notify_results';
  static const _notifyCommentaryKey = 'notify_commentary';
  static const _deviceIdKey = 'mobile_device_id';

  Set<int> _clubIds = {};
  Set<int> _matchIds = {};
  bool _notifyNews = true;
  bool _notifyMatches = true;
  bool _notifyResults = true;
  bool _notifyCommentary = true;
  bool _initialized = false;

  Set<int> get clubIds => Set.unmodifiable(_clubIds);
  Set<int> get matchIds => Set.unmodifiable(_matchIds);
  bool get notifyNews => _notifyNews;
  bool get notifyMatches => _notifyMatches;
  bool get notifyResults => _notifyResults;
  bool get notifyCommentary => _notifyCommentary;

  Future<void> init() async {
    if (_initialized) return;
    final prefs = await SharedPreferences.getInstance();
    _clubIds = (prefs.getStringList(_clubsKey) ?? [])
        .map(int.tryParse)
        .whereType<int>()
        .toSet();
    _matchIds = (prefs.getStringList(_matchesKey) ?? [])
        .map(int.tryParse)
        .whereType<int>()
        .toSet();
    _notifyNews = prefs.getBool(_notifyNewsKey) ?? true;
    _notifyMatches = prefs.getBool(_notifyMatchesKey) ?? true;
    _notifyResults = prefs.getBool(_notifyResultsKey) ?? true;
    _notifyCommentary = prefs.getBool(_notifyCommentaryKey) ?? true;
    _initialized = true;
    notifyListeners();
  }

  bool isClubFavorite(int clubId) => _clubIds.contains(clubId);
  bool isMatchFavorite(int matchId) => _matchIds.contains(matchId);

  Future<String> getOrCreateDeviceId() async {
    final prefs = await SharedPreferences.getInstance();
    var id = prefs.getString(_deviceIdKey);
    if (id == null || id.isEmpty) {
      id = 'tl_${DateTime.now().microsecondsSinceEpoch}';
      await prefs.setString(_deviceIdKey, id);
    }
    return id;
  }

  Future<void> toggleClub(int clubId) async {
    await init();
    if (_clubIds.contains(clubId)) {
      _clubIds.remove(clubId);
    } else {
      _clubIds.add(clubId);
    }
    final prefs = await SharedPreferences.getInstance();
    await prefs.setStringList(_clubsKey, _clubIds.map((e) => '$e').toList());
    notifyListeners();
  }

  Future<void> toggleMatch(int matchId) async {
    await init();
    if (_matchIds.contains(matchId)) {
      _matchIds.remove(matchId);
    } else {
      _matchIds.add(matchId);
    }
    final prefs = await SharedPreferences.getInstance();
    await prefs.setStringList(_matchesKey, _matchIds.map((e) => '$e').toList());
    notifyListeners();
  }

  Future<void> setPreferences({
    bool? news,
    bool? matches,
    bool? results,
    bool? commentary,
  }) async {
    await init();
    final prefs = await SharedPreferences.getInstance();
    if (news != null) {
      _notifyNews = news;
      await prefs.setBool(_notifyNewsKey, news);
    }
    if (matches != null) {
      _notifyMatches = matches;
      await prefs.setBool(_notifyMatchesKey, matches);
    }
    if (results != null) {
      _notifyResults = results;
      await prefs.setBool(_notifyResultsKey, results);
    }
    if (commentary != null) {
      _notifyCommentary = commentary;
      await prefs.setBool(_notifyCommentaryKey, commentary);
    }
    notifyListeners();
  }
}
