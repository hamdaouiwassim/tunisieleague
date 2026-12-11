import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/club_badge.dart';
import 'club_detail_screen.dart';

class MatchDetailScreen extends StatefulWidget {
  final String slug;
  const MatchDetailScreen({super.key, required this.slug});

  @override
  State<MatchDetailScreen> createState() => _MatchDetailScreenState();
}

class _MatchDetailScreenState extends State<MatchDetailScreen> {
  final _api = ApiService();
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _api.fetchMatchDetail(widget.slug);
  }

  void _reload() => setState(() => _future = _api.fetchMatchDetail(widget.slug));

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('تفاصيل المباراة', style: TextStyle(fontWeight: FontWeight.w800))),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
          if (snapshot.hasError || !snapshot.hasData) return AsyncErrorView(onRetry: _reload);

          final raw = snapshot.data!['match'] as Map<String, dynamic>;
          final match = LeagueMatch.fromJson(raw);
          final events = raw['events'] as List<dynamic>? ?? [];
          final isFinishedOrLive = match.status == 'finished' || match.status == 'live';

          return RefreshIndicator(
            color: AppColors.red600,
            onRefresh: () async => _reload(),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Container(
                  padding: const EdgeInsets.all(18),
                  decoration: BoxDecoration(
                    color: AppColors.surface,
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(color: AppColors.border),
                  ),
                  child: Column(
                    children: [
                      Text(
                        'الجولة ${match.round} • ${match.kickoffLabel ?? ''}',
                        style: const TextStyle(fontSize: 12, color: AppColors.slate500),
                      ),
                      const SizedBox(height: 16),
                      Row(
                        children: [
                          Expanded(
                            child: GestureDetector(
                              onTap: match.homeClub != null
                                  ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => ClubDetailScreen(slug: match.homeClub!.slug)))
                                  : null,
                              child: Column(
                                children: [
                                  ClubBadge(club: match.homeClub, size: 46),
                                  const SizedBox(height: 8),
                                  Text(
                                    match.homeClub?.name ?? '',
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                                  ),
                                ],
                              ),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                            decoration: BoxDecoration(
                              color: AppColors.slate900,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(
                              isFinishedOrLive ? '${match.homeScore ?? 0} - ${match.awayScore ?? 0}' : 'vs',
                              textDirection: TextDirection.ltr,
                              style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800),
                            ),
                          ),
                          Expanded(
                            child: GestureDetector(
                              onTap: match.awayClub != null
                                  ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => ClubDetailScreen(slug: match.awayClub!.slug)))
                                  : null,
                              child: Column(
                                children: [
                                  ClubBadge(club: match.awayClub, size: 46),
                                  const SizedBox(height: 8),
                                  Text(
                                    match.awayClub?.name ?? '',
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                      if (match.venue.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Text(match.venue, style: const TextStyle(fontSize: 12, color: AppColors.slate500)),
                      ],
                    ],
                  ),
                ),
                if (events.isNotEmpty) ...[
                  const SizedBox(height: 18),
                  const Text(
                    'أحداث المباراة',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.slate900),
                  ),
                  const SizedBox(height: 10),
                  ...events.map((ev) {
                    final e = ev as Map<String, dynamic>;
                    return Container(
                      margin: const EdgeInsets.only(bottom: 8),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppColors.surface,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: AppColors.border),
                      ),
                      child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(
                              color: AppColors.slate900,
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              '${e['minute'] ?? ''}',
                              style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w800),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Text('${e['icon'] ?? ''}', style: const TextStyle(fontSize: 16)),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  '${e['player_name'] ?? e['label'] ?? ''}',
                                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                                ),
                                if ((e['description'] ?? '').toString().isNotEmpty)
                                  Text(
                                    '${e['description']}',
                                    style: const TextStyle(fontSize: 12, color: AppColors.slate500),
                                  ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                ],
              ],
            ),
          );
        },
      ),
    );
  }
}
