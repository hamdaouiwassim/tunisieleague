import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/league_models.dart';

class ApiService {
  // Override at build/run time with:
  // flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://tunisieleague.tn/api/v1',
  );

  Future<Map<String, dynamic>> _get(String path) async {
    final uri = Uri.parse('$baseUrl$path');
    final res = await http.get(uri, headers: {'Accept': 'application/json'});
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return jsonDecode(res.body) as Map<String, dynamic>;
    }
    throw Exception('HTTP ${res.statusCode}');
  }

  Future<Map<String, dynamic>> fetchHome() => _get('/home');

  Future<Map<String, dynamic>> fetchNews({String? category, String? query, int page = 1}) {
    final params = <String, String>{'page': '$page'};
    if (category != null && category.isNotEmpty && category != 'all') {
      params['category'] = category;
    }
    if (query != null && query.trim().isNotEmpty) {
      params['q'] = query.trim();
    }
    final qs = Uri(queryParameters: params).query;
    return _get('/news?$qs');
  }

  Future<Map<String, dynamic>> fetchNewsDetail(String slug) =>
      _get('/news/${Uri.encodeComponent(slug)}');

  Future<Map<String, dynamic>> fetchResults({int? round, String? status}) {
    final params = <String, String>{};
    if (round != null) params['round'] = '$round';
    if (status != null && status.isNotEmpty && status != 'all') {
      params['status'] = status;
    }
    final qs = params.isEmpty ? '' : '?${Uri(queryParameters: params).query}';
    return _get('/results$qs');
  }

  Future<Map<String, dynamic>> fetchRound(int round, String season) =>
      _get('/rounds/$round/$season');

  Future<Map<String, dynamic>> fetchMatchDetail(String slug, {String? deviceId}) {
    final qs = (deviceId != null && deviceId.isNotEmpty)
        ? '?device_id=${Uri.encodeQueryComponent(deviceId)}'
        : '';
    return _get('/matches/${Uri.encodeComponent(slug)}$qs');
  }

  Future<Map<String, dynamic>> voteManOfTheMatch(
    String slug, {
    required int clubMemberId,
    required String deviceId,
  }) async {
    final uri = Uri.parse('$baseUrl/matches/${Uri.encodeComponent(slug)}/motm-vote');
    final res = await http.post(
      uri,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: jsonEncode({
        'club_member_id': clubMemberId,
        'device_id': deviceId,
      }),
    );
    if (res.statusCode >= 200 && res.statusCode < 300) {
      return jsonDecode(res.body) as Map<String, dynamic>;
    }
    throw Exception('HTTP ${res.statusCode}');
  }

  Future<List<StandingRow>> fetchStandings() async {
    final data = await _get('/standings');
    return (data['standings'] as List<dynamic>? ?? [])
        .map((e) => StandingRow.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<List<ScorerItem>> fetchScorers() async {
    final data = await _get('/scorers');
    return (data['scorers'] as List<dynamic>? ?? [])
        .map((e) => ScorerItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<List<TransferItem>> fetchTransfers({String? status}) async {
    final qs = (status != null && status.isNotEmpty && status != 'all')
        ? '?status=$status'
        : '';
    final data = await _get('/transfers$qs');
    return (data['transfers'] as List<dynamic>? ?? [])
        .map((e) => TransferItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<List<Club>> fetchClubs() async {
    final data = await _get('/clubs');
    return (data['clubs'] as List<dynamic>? ?? [])
        .map((e) => Club.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<Map<String, dynamic>> fetchClubDetail(String slug, {int page = 1}) =>
      _get('/clubs/${Uri.encodeComponent(slug)}?page=$page');

  Future<Map<String, dynamic>> fetchPlayerDetail(String slug) =>
      _get('/players/${Uri.encodeComponent(slug)}');

  Future<Map<String, dynamic>> fetchNotificationsFeed({
    Iterable<int> clubIds = const [],
    Iterable<int> matchIds = const [],
  }) {
    final params = <String, String>{};
    if (clubIds.isNotEmpty) params['club_ids'] = clubIds.join(',');
    if (matchIds.isNotEmpty) params['match_ids'] = matchIds.join(',');
    final qs = params.isEmpty ? '' : '?${Uri(queryParameters: params).query}';
    return _get('/notifications/feed$qs');
  }
}
