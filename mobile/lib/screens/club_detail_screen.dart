import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../services/favorites_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/club_badge.dart';
import '../widgets/match_card.dart';
import '../widgets/player_avatar.dart';
import 'match_detail_screen.dart';
import 'player_detail_screen.dart';
import 'round_screen.dart';

class ClubDetailScreen extends StatefulWidget {
  final String slug;
  const ClubDetailScreen({super.key, required this.slug});

  @override
  State<ClubDetailScreen> createState() => _ClubDetailScreenState();
}

class _ClubDetailScreenState extends State<ClubDetailScreen> {
  final _api = ApiService();
  final _favs = FavoritesService.instance;
  Club? _club;
  List<ClubMemberItem> _players = [];
  List<Map<String, dynamic>> _coachChanges = [];
  List<LeagueMatch> _matches = [];
  bool _hasMoreMatches = false;
  int _nextPage = 2;
  bool _loading = true;
  bool _loadingMore = false;
  bool _error = false;

  @override
  void initState() {
    super.initState();
    _loadInitial();
  }

  Future<void> _loadInitial() async {
    setState(() {
      _loading = true;
      _error = false;
    });
    try {
      final data = await _api.fetchClubDetail(widget.slug, page: 1);
      final clubRaw = data['club'] as Map<String, dynamic>;
      setState(() {
        _club = Club.fromJson(clubRaw);
        _players = (clubRaw['players'] as List<dynamic>? ?? [])
            .map((e) => ClubMemberItem.fromJson(e as Map<String, dynamic>))
            .toList();
        _coachChanges = (clubRaw['coach_changes'] as List<dynamic>? ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
        _matches = (data['matches'] as List<dynamic>? ?? [])
            .map((e) => LeagueMatch.fromJson(e as Map<String, dynamic>))
            .toList();
        _hasMoreMatches = data['has_more_matches'] == true;
        _nextPage = (data['next_matches_page'] as int?) ?? 2;
        _loading = false;
      });
    } catch (_) {
      setState(() {
        _loading = false;
        _error = true;
      });
    }
  }

  Future<void> _loadMoreMatches() async {
    if (_loadingMore || !_hasMoreMatches) return;
    setState(() => _loadingMore = true);
    try {
      final data = await _api.fetchClubDetail(widget.slug, page: _nextPage);
      final more = (data['matches'] as List<dynamic>? ?? [])
          .map((e) => LeagueMatch.fromJson(e as Map<String, dynamic>))
          .toList();
      setState(() {
        _matches.addAll(more);
        _hasMoreMatches = data['has_more_matches'] == true;
        _nextPage = (data['next_matches_page'] as int?) ?? (_nextPage + 1);
        _loadingMore = false;
      });
    } catch (_) {
      setState(() => _loadingMore = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_club?.name ?? 'بطاقة النادي', style: const TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          if (_club != null)
            IconButton(
              tooltip: 'مفضلة النادي',
              onPressed: () async {
                await _favs.toggleClub(_club!.id);
                if (mounted) setState(() {});
              },
              icon: Icon(
                _favs.isClubFavorite(_club!.id) ? Icons.star_rounded : Icons.star_outline_rounded,
                color: _favs.isClubFavorite(_club!.id) ? AppColors.red600 : AppColors.slate600,
              ),
            ),
        ],
      ),
      body: _loading
          ? const AsyncLoadingView()
          : (_error || _club == null)
              ? AsyncErrorView(onRetry: _loadInitial)
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: AppColors.surface,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppColors.border),
                      ),
                      child: Row(
                        children: [
                          ClubBadge(club: _club, size: 56),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(_club!.name, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 4),
                                Text('${_club!.city} • ${_club!.stadium}', style: const TextStyle(fontSize: 12, color: AppColors.slate600)),
                                const SizedBox(height: 4),
                                Text('الألقاب: ${_club!.titlesCount}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.red700)),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (_coachChanges.isNotEmpty) ...[
                      const SizedBox(height: 20),
                      const Text('تغييرات المدربين', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 10),
                      ..._coachChanges.map((c) => Container(
                            margin: const EdgeInsets.only(bottom: 8),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: AppColors.surface,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: AppColors.border),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text('${c['season'] ?? ''}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.red700)),
                                    Text('${c['changed_label'] ?? c['changed_at'] ?? ''}', style: const TextStyle(fontSize: 11, color: AppColors.slate500)),
                                  ],
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  (c['outgoing_coach_name'] ?? '').toString().isNotEmpty
                                      ? '${c['outgoing_coach_name']} ← ${c['incoming_coach_name']}'
                                      : '${c['incoming_coach_name'] ?? ''}',
                                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                                ),
                                if ((c['reason'] ?? '').toString().isNotEmpty) ...[
                                  const SizedBox(height: 2),
                                  Text('${c['reason']}', style: const TextStyle(fontSize: 11, color: AppColors.slate500)),
                                ],
                              ],
                            ),
                          )),
                    ],
                    if (_players.isNotEmpty) ...[
                      const SizedBox(height: 20),
                      const Text('قائمة اللاعبين', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 10),
                      ..._buildGroupedPlayers(),
                    ],
                    const SizedBox(height: 20),
                    const Text('مباريات النادي', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 10),
                    ..._matches.map((m) => Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: MatchCard(
                            match: m,
                            onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => MatchDetailScreen(slug: m.slug))),
                            onRoundTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => RoundScreen(round: m.round, season: m.season))),
                          ),
                        )),
                    if (_hasMoreMatches)
                      Center(
                        child: OutlinedButton(
                          onPressed: _loadingMore ? null : _loadMoreMatches,
                          style: OutlinedButton.styleFrom(
                            foregroundColor: AppColors.slate900,
                            side: const BorderSide(color: AppColors.border),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          child: Text(_loadingMore ? 'جاري التحميل...' : 'عرض المزيد من الجولات', style: const TextStyle(fontWeight: FontWeight.w700)),
                        ),
                      ),
                  ],
                ),
    );
  }

  static String _positionGroupKey(String role) {
    return switch (role) {
      'حارس مرمى' => 'gk',
      'مدافع' || 'ظهير أيمن' || 'ظهير أيسر' => 'defenders',
      'وسط دفاعي' || 'وسط ميدان' || 'صانع ألعاب' => 'midfielders',
      'جناح أيمن' || 'جناح أيسر' || 'مهاجم' => 'forwards',
      _ => 'other',
    };
  }

  List<Widget> _buildGroupedPlayers() {
    const groups = [
      ('gk', 'حراس المرمى'),
      ('defenders', 'المدافعون'),
      ('midfielders', 'وسط الميدان'),
      ('forwards', 'المهاجمون'),
      ('other', 'لاعبون آخرون'),
    ];

    final widgets = <Widget>[];
    for (final (key, label) in groups) {
      final list = _players.where((p) => _positionGroupKey(p.role) == key).toList();
      if (list.isEmpty) continue;

      widgets.add(Padding(
        padding: const EdgeInsets.only(top: 6, bottom: 8),
        child: Text(
          label,
          style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.red700),
        ),
      ));

      for (final p in list) {
        widgets.add(Container(
          margin: const EdgeInsets.only(bottom: 8),
          decoration: BoxDecoration(
            color: AppColors.surface,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: AppColors.border),
          ),
          child: ListTile(
            onTap: p.slug != null
                ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => PlayerDetailScreen(slug: p.slug!)))
                : null,
            leading: PlayerAvatar(
              photoUrl: p.photoUrl,
              squadNumber: p.squadNumber,
              size: 40,
            ),
            title: Text(
              p.squadNumber != null ? '#${p.squadNumber} ${p.name}' : p.name,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            subtitle: Text(p.displayRole, style: const TextStyle(fontSize: 12, color: AppColors.slate500)),
            trailing: p.nationality != null ? Text(p.nationality!, style: const TextStyle(fontSize: 12)) : null,
          ),
        ));
      }
    }

    return widgets;
  }
}
