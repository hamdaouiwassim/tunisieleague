import 'dart:async';
import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../services/favorites_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/club_badge.dart';
import '../widgets/live_clock_text.dart';
import '../widgets/match_event_icon.dart';
import '../widgets/player_avatar.dart';
import 'club_detail_screen.dart';
import 'player_detail_screen.dart';

class MatchDetailScreen extends StatefulWidget {
  final String slug;
  const MatchDetailScreen({super.key, required this.slug});

  @override
  State<MatchDetailScreen> createState() => _MatchDetailScreenState();
}

class _MatchDetailScreenState extends State<MatchDetailScreen> {
  final _api = ApiService();
  final _favs = FavoritesService.instance;
  late Future<Map<String, dynamic>> _future;
  int? _matchId;
  int _selectedSquadTab = 0;
  String? _deviceId;
  Map<String, dynamic>? _motmVotesOverride;
  bool _votingMotm = false;
  bool _showAllMotmCandidates = false;
  Timer? _liveRefreshTimer;

  @override
  void initState() {
    super.initState();
    _future = _loadMatch();
    _liveRefreshTimer = Timer.periodic(const Duration(seconds: 15), (_) async {
      if (!mounted) return;
      try {
        final latest = await _loadMatch();
        if (!mounted) return;
        final status = (latest['match'] as Map<String, dynamic>?)?['status'];
        setState(() {
          _future = Future.value(latest);
        });
        if (status == 'finished') {
          _liveRefreshTimer?.cancel();
        }
      } catch (_) {}
    });
  }

  @override
  void dispose() {
    _liveRefreshTimer?.cancel();
    super.dispose();
  }

  Future<Map<String, dynamic>> _loadMatch() async {
    _deviceId ??= await _favs.getOrCreateDeviceId();
    return _api.fetchMatchDetail(widget.slug, deviceId: _deviceId);
  }

  void _reload() => setState(() {
        _motmVotesOverride = null;
        _future = _loadMatch();
      });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('تفاصيل المباراة', style: TextStyle(fontWeight: FontWeight.w800)),
        actions: [
          if (_matchId != null)
            IconButton(
              tooltip: 'مفضلة المباراة',
              onPressed: () async {
                await _favs.toggleMatch(_matchId!);
                if (mounted) setState(() {});
              },
              icon: Icon(
                _favs.isMatchFavorite(_matchId!) ? Icons.star_rounded : Icons.star_outline_rounded,
                color: _favs.isMatchFavorite(_matchId!) ? AppColors.red600 : AppColors.slate600,
              ),
            ),
        ],
      ),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
          if (snapshot.hasError || !snapshot.hasData) return AsyncErrorView(onRetry: _reload);

          final raw = snapshot.data!['match'] as Map<String, dynamic>;
          final match = LeagueMatch.fromJson(raw);
          if (_matchId != match.id) {
            WidgetsBinding.instance.addPostFrameCallback((_) {
              if (mounted) setState(() => _matchId = match.id);
            });
          }
          final events = raw['events'] as List<dynamic>? ?? [];
          final stats = raw['stats'] as Map<String, dynamic>?;
          final homeSquad = raw['home_squad'] as Map<String, dynamic>?;
          final awaySquad = raw['away_squad'] as Map<String, dynamic>?;
          final motmVotes = _motmVotesOverride ?? (raw['motm_votes'] as Map<String, dynamic>?);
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
                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Flexible(
                            child: Text(
                              match.competition != 'ligue_1' && (match.competitionLabel?.isNotEmpty == true)
                                  ? '${match.competitionLabel} • الجولة ${match.round} • ${match.kickoffLabel ?? ''}'
                                  : 'الجولة ${match.round} • ${match.kickoffLabel ?? ''}',
                              textAlign: TextAlign.center,
                              style: const TextStyle(fontSize: 12, color: AppColors.slate500),
                            ),
                          ),
                          if (match.status == 'live') ...[
                            const SizedBox(width: 8),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
                              decoration: BoxDecoration(
                                color: AppColors.red50,
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: LiveClockText(
                                match: match,
                                showSeconds: true,
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.red700),
                              ),
                            ),
                          ],
                        ],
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
                                    (match.homeClub?.shortName.isNotEmpty == true ? match.homeClub!.shortName : match.homeClub?.name) ?? '',
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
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
                                    (match.awayClub?.shortName.isNotEmpty == true ? match.awayClub!.shortName : match.awayClub?.name) ?? '',
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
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
                      if (match.manOfTheMatch != null && match.manOfTheMatch!.isNotEmpty) ...[
                        const SizedBox(height: 10),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                          decoration: BoxDecoration(
                            color: AppColors.amber100,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            '⭐ رجل المباراة: ${match.manOfTheMatch}',
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.amber800),
                          ),
                        ),
                      ],
                      if (match.scorers.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Wrap(
                          spacing: 8,
                          runSpacing: 6,
                          alignment: WrapAlignment.center,
                          children: match.scorers.map((s) {
                            return Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              decoration: BoxDecoration(
                                color: AppColors.surfaceMuted,
                                borderRadius: BorderRadius.circular(999),
                              ),
                              child: Text(
                                "⚽ ${s.player} (${s.minute ?? ''}')",
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate700),
                              ),
                            );
                          }).toList(),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 18),
                if (match.status == 'scheduled' && raw['pre_match_comparison'] is Map<String, dynamic>) ...[
                  _buildPreMatchComparisonSection(match, raw['pre_match_comparison'] as Map<String, dynamic>),
                  const SizedBox(height: 18),
                ],
                _buildStatsSection(stats),
                if (isFinishedOrLive && motmVotes != null) ...[
                  const SizedBox(height: 18),
                  _buildMotmVoteSection(match, motmVotes),
                ],
                if (_hasSquad(homeSquad) || _hasSquad(awaySquad)) ...[
                  const SizedBox(height: 18),
                  _buildLineupsSection(match, homeSquad, awaySquad),
                ],
                if (events.isNotEmpty) ...[
                  const SizedBox(height: 18),
                  const Text(
                    'أحداث المباراة',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.slate900),
                  ),
                  const SizedBox(height: 10),
                  ..._buildHalfGroupedEvents(events),
                ],
              ],
            ),
          );
        },
      ),
    );
  }

  static const _statsLabels = <String, String>{
    'possession': 'الاستحواذ (%)',
    'shots': 'التسديدات',
    'shots_on_target': 'التسديدات على المرمى',
    'corners': 'الركنيات',
    'fouls': 'الأخطاء',
    'offsides': 'التسلل',
    'yellow_cards': 'البطاقات الصفراء',
    'red_cards': 'البطاقات الحمراء',
  };

  Widget _buildPreMatchComparisonSection(LeagueMatch match, Map<String, dynamic> comparison) {
    Widget clubColumn(Club? club, Map<String, dynamic>? info) {
      final position = info?['position'];
      final points = info?['points'];
      final lastFive = (info?['last_five'] as List<dynamic>? ?? []).whereType<Map<String, dynamic>>().toList();

      Color resultColor(String r) => switch (r) {
            'W' => AppColors.emerald600,
            'L' => AppColors.red600,
            _ => AppColors.amber800,
          };

      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: AppColors.surfaceMuted,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AppColors.border),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                ClubBadge(club: club, size: 26),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    (club?.shortName.isNotEmpty == true ? club!.shortName : club?.name) ?? '',
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: position != null ? AppColors.slate900 : AppColors.border,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    position != null ? 'المركز #$position • ${points ?? 0} ن' : 'خارج الترتيب',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: position != null ? Colors.white : AppColors.slate700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            const Text('آخر 5 مباريات:', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate600)),
            const SizedBox(height: 6),
            if (lastFive.isEmpty)
              const Text('لا توجد مباريات منتهية مسجلة.', style: TextStyle(fontSize: 11, color: AppColors.slate500))
            else ...[
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: lastFive.map((g) {
                  final r = (g['result'] ?? 'D').toString();
                  return Container(
                    width: 26,
                    height: 26,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: resultColor(r),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      r,
                      style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w800),
                    ),
                  );
                }).toList(),
              ),
              const SizedBox(height: 8),
              ...lastFive.map((g) {
                final isHome = g['is_home'] == true;
                return Padding(
                  padding: const EdgeInsets.only(bottom: 4),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                              decoration: BoxDecoration(
                                color: isHome ? const Color(0xFFECFDF5) : AppColors.surface,
                                borderRadius: BorderRadius.circular(4),
                                border: Border.all(
                                  color: isHome ? const Color(0xFFA7F3D0) : AppColors.border,
                                ),
                              ),
                              child: Text(
                                isHome ? 'Home' : 'Away',
                                style: TextStyle(
                                  fontSize: 9,
                                  fontWeight: FontWeight.w800,
                                  color: isHome ? AppColors.emerald600 : AppColors.slate600,
                                ),
                              ),
                            ),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                '${g['opponent_short'] ?? g['opponent_name'] ?? ''}',
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.slate700),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        '${g['score'] ?? ''}',
                        textDirection: TextDirection.ltr,
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.slate900),
                      ),
                    ],
                  ),
                );
              }),
            ],
          ],
        ),
      );
    }

    final homeStats = (comparison['home'] as Map<String, dynamic>?)?['stats'] as Map<String, dynamic>? ?? {};
    final awayStats = (comparison['away'] as Map<String, dynamic>?)?['stats'] as Map<String, dynamic>? ?? {};
    const chartMetrics = [
      ('points', 'النقاط', ''),
      ('won', 'إجمالي الفوز (W)', ''),
      ('drawn', 'إجمالي التعادل (D)', ''),
      ('lost', 'إجمالي الخسارة (L)', ''),
      ('goals_for', 'الأهداف المسجلة', ''),
      ('goals_against', 'الأهداف المستقبلة', ''),
      ('home_won', 'فوز على ملعبه (Home)', ''),
      ('away_won', 'فوز خارج ملعبه (Away)', ''),
      ('clean_sheets', 'شباك نظيفة', ''),
      ('win_rate', 'نسبة الفوز', '%'),
    ];

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'مقارنة الفريقين قبل المباراة',
            style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: AppColors.slate900),
          ),
          const SizedBox(height: 10),
          clubColumn(match.homeClub, comparison['home'] as Map<String, dynamic>?),
          const SizedBox(height: 10),
          clubColumn(match.awayClub, comparison['away'] as Map<String, dynamic>?),
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 12),
          const Text(
            'مقارنة الإحصائيات والرسوم البيانية',
            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.slate900),
          ),
          const SizedBox(height: 10),
          ...chartMetrics.map((m) {
            final hv = (homeStats[m.$1] as num?)?.toInt() ?? 0;
            final av = (awayStats[m.$1] as num?)?.toInt() ?? 0;
            final total = hv + av;
            final homeFlex = total > 0 ? ((hv / total) * 100).round().clamp(1, 99) : 50;
            final awayFlex = 100 - homeFlex;
            return Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Column(
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text('$hv${m.$3}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.red700)),
                      Text(m.$2, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate600)),
                      Text('$av${m.$3}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.slate900)),
                    ],
                  ),
                  const SizedBox(height: 4),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(999),
                    child: SizedBox(
                      height: 8,
                      child: Row(
                        children: [
                          Expanded(flex: homeFlex, child: Container(color: AppColors.red600)),
                          Expanded(flex: awayFlex, child: Container(color: AppColors.slate900)),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }

  Widget _buildStatsSection(Map<String, dynamic>? stats) {
    final entries = <Widget>[];
    if (stats != null) {
      for (final item in _statsLabels.entries) {
        final pair = stats[item.key];
        if (pair is! Map) continue;
        final h = (pair['home'] as num?)?.toInt() ?? 0;
        final a = (pair['away'] as num?)?.toInt() ?? 0;
        final total = h + a;
        final hPct = total > 0 ? (h / total) : 0.5;
        final isPct = item.key == 'possession';

        entries.add(Padding(
          padding: const EdgeInsets.only(bottom: 14),
          child: Column(
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text('$h${isPct ? '%' : ''}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.slate900)),
                  Text(item.value, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.slate600)),
                  Text('$a${isPct ? '%' : ''}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.slate900)),
                ],
              ),
              const SizedBox(height: 6),
              ClipRRect(
                borderRadius: BorderRadius.circular(999),
                child: SizedBox(
                  height: 8,
                  child: Row(
                    children: [
                      Expanded(
                        flex: (hPct * 100).round().clamp(1, 99),
                        child: Container(color: AppColors.red600),
                      ),
                      Expanded(
                        flex: (100 - (hPct * 100).round()).clamp(1, 99),
                        child: Container(color: AppColors.slate900),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ));
      }
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('إحصائيات المباراة', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.slate900)),
          const SizedBox(height: 14),
          if (entries.isEmpty)
            const Center(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Text('لا توجد إحصائيات مسجلة لهذه المباراة بعد.', style: TextStyle(fontSize: 13, color: AppColors.slate500)),
              ),
            )
          else
            ...entries,
        ],
      ),
    );
  }

  bool _hasSquad(Map<String, dynamic>? squad) {
    if (squad == null) return false;
    final starters = squad['starters'] as List<dynamic>? ?? [];
    final subs = squad['substitutes'] as List<dynamic>? ?? [];
    return starters.isNotEmpty || subs.isNotEmpty;
  }

  Widget _buildLineupsSection(LeagueMatch match, Map<String, dynamic>? homeSquad, Map<String, dynamic>? awaySquad) {
    final hasHome = _hasSquad(homeSquad);
    final hasAway = _hasSquad(awaySquad);
    final showAway = (_selectedSquadTab == 1 && hasAway) || !hasHome;
    final activeSquad = showAway ? awaySquad! : homeSquad!;
    final activeTeamName = showAway ? (match.awayClub?.name ?? '') : (match.homeClub?.name ?? '');

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('تشكيلة الفريقين', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.slate900)),
          const SizedBox(height: 12),
          if (hasHome && hasAway) ...[
            Container(
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: AppColors.surfaceMuted,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: _squadTabButton(
                      label: match.homeClub?.name ?? 'المضيف',
                      selected: !showAway,
                      onTap: () => setState(() => _selectedSquadTab = 0),
                    ),
                  ),
                  const SizedBox(width: 4),
                  Expanded(
                    child: _squadTabButton(
                      label: match.awayClub?.name ?? 'الضيف',
                      selected: showAway,
                      onTap: () => setState(() => _selectedSquadTab = 1),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
          ],
          AnimatedSwitcher(
            duration: const Duration(milliseconds: 240),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
            transitionBuilder: (child, anim) {
              final slideIn = Tween<Offset>(
                begin: Offset(showAway ? -0.06 : 0.06, 0),
                end: Offset.zero,
              ).animate(anim);
              return FadeTransition(
                opacity: anim,
                child: SlideTransition(position: slideIn, child: child),
              );
            },
            child: KeyedSubtree(
              key: ValueKey<bool>(showAway),
              child: _teamSquadBlock(activeTeamName, activeSquad),
            ),
          ),
        ],
      ),
    );
  }

  Widget _squadTabButton({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: selected ? AppColors.surface : Colors.transparent,
          borderRadius: BorderRadius.circular(9),
          boxShadow: selected
              ? const [BoxShadow(color: Color(0x0D000000), blurRadius: 4, offset: Offset(0, 1))]
              : null,
        ),
        alignment: Alignment.center,
        child: Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w800,
            color: selected ? AppColors.red700 : AppColors.slate600,
          ),
        ),
      ),
    );
  }

  Widget _teamSquadBlock(String teamName, Map<String, dynamic> squad) {
    final formation = (squad['formation'] ?? '').toString();
    final captainId = (squad['captain_id'] as num?)?.toInt();
    final starters = (squad['starters'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();
    final subs = (squad['substitutes'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

    Widget playerRow(Map<String, dynamic> p) {
      final slug = p['slug'] as String?;
      final isCaptain = captainId != null && (p['id'] as num?)?.toInt() == captainId;
      return InkWell(
        onTap: slug != null
            ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => PlayerDetailScreen(slug: slug)))
            : null,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 6),
          child: Row(
            children: [
              PlayerAvatar(
                photoUrl: p['photo_url'] as String?,
                squadNumber: (p['squad_number'] as num?)?.toInt(),
                size: 34,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: Text('${p['name'] ?? ''}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                        ),
                        if (isCaptain) ...[
                          const SizedBox(width: 6),
                          Container(
                            width: 18,
                            height: 18,
                            alignment: Alignment.center,
                            decoration: const BoxDecoration(color: Color(0xFFFBBF24), shape: BoxShape.circle),
                            child: const Text('C', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w900, color: AppColors.slate900)),
                          ),
                        ],
                      ],
                    ),
                    if (p['squad_number'] != null)
                      Text('#${p['squad_number']}', style: const TextStyle(fontSize: 11, color: AppColors.red700, fontWeight: FontWeight.w700)),
                  ],
                ),
              ),
              Text('${p['role'] ?? ''}', style: const TextStyle(fontSize: 11, color: AppColors.slate500)),
            ],
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(teamName, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.red700)),
            if (formation.isNotEmpty)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(color: AppColors.surfaceMuted, borderRadius: BorderRadius.circular(6)),
                child: Text(formation, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
              ),
          ],
        ),
        if (starters.isNotEmpty) ...[
          const SizedBox(height: 6),
          ...starters.map(playerRow),
        ],
        if (subs.isNotEmpty) ...[
          const SizedBox(height: 8),
          const Text('الاحتياط', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate500)),
          ...subs.map(playerRow),
        ],
      ],
    );
  }

  List<Widget> _buildHalfGroupedEvents(List<dynamic> events) {
    int baseMinute(Map<String, dynamic> e) {
      final raw = '${e['minute'] ?? ''}';
      final match = RegExp(r'^(\d+)').firstMatch(raw);
      return match != null ? int.tryParse(match.group(1)!) ?? 0 : 0;
    }

    final firstHalf = <Map<String, dynamic>>[];
    final secondHalf = <Map<String, dynamic>>[];
    for (final ev in events) {
      final e = ev as Map<String, dynamic>;
      if (baseMinute(e) > 45) {
        secondHalf.add(e);
      } else {
        firstHalf.add(e);
      }
    }

    Widget halfHeader(String title) => Padding(
          padding: const EdgeInsets.only(top: 4, bottom: 8),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(
              color: AppColors.surfaceMuted,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(
              title,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.slate700),
            ),
          ),
        );

    Widget eventTile(Map<String, dynamic> e) {
      final side = e['side'] as String?;
      final isHome = side == 'home';
      final isAway = side == 'away';

      return Container(
        margin: EdgeInsetsDirectional.only(
          start: isAway ? 40 : 0,
          end: isHome ? 40 : 0,
          bottom: 8,
        ),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: (!isHome && !isAway) ? const Color(0xFFF1F5F9) : AppColors.surface,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isHome
                ? AppColors.red600.withValues(alpha: 0.35)
                : (isAway ? AppColors.slate700.withValues(alpha: 0.35) : AppColors.border),
          ),
        ),
        child: Row(
          textDirection: isAway ? TextDirection.ltr : TextDirection.rtl,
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
            SizedBox(
              width: 24,
              child: Center(
                child: MatchEventIcon(
                  eventType: e['event_type'] as String?,
                  fallbackEmoji: e['icon'] as String?,
                ),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Column(
                crossAxisAlignment: isAway ? CrossAxisAlignment.end : CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: isAway ? MainAxisAlignment.end : MainAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Text(
                          '${e['label'] ?? ''}${(e['player_name'] ?? '').toString().isNotEmpty ? ' • ${e['player_name']}' : ''}',
                          textAlign: isAway ? TextAlign.end : TextAlign.start,
                          style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                        ),
                      ),
                      if ((e['score_after'] ?? '').toString().isNotEmpty)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                          decoration: BoxDecoration(
                            color: const Color(0xFFD1FAE5),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            '${e['score_after']}',
                            textDirection: TextDirection.ltr,
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: Color(0xFF065F46),
                            ),
                          ),
                        ),
                    ],
                  ),
                  if ((e['assist_player_name'] ?? '').toString().isNotEmpty)
                    Text(
                      'تمريرة حاسمة: ${e['assist_player_name']}',
                      textAlign: isAway ? TextAlign.end : TextAlign.start,
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: AppColors.emerald600),
                    ),
                  if ((e['description'] ?? '').toString().isNotEmpty)
                    Text(
                      '${e['description']}',
                      textAlign: isAway ? TextAlign.end : TextAlign.start,
                      style: const TextStyle(fontSize: 12, color: AppColors.slate500),
                    ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    return [
      if (secondHalf.isNotEmpty) ...[
        halfHeader('الشوط الثاني'),
        ...secondHalf.map(eventTile),
      ],
      if (firstHalf.isNotEmpty) ...[
        halfHeader('الشوط الأول'),
        ...firstHalf.map(eventTile),
      ],
    ];
  }

  Future<void> _submitMotmVote(int memberId) async {
    if (_votingMotm) return;
    setState(() => _votingMotm = true);
    try {
      final deviceId = _deviceId ?? await _favs.getOrCreateDeviceId();
      _deviceId = deviceId;
      final res = await _api.voteManOfTheMatch(
        widget.slug,
        clubMemberId: memberId,
        deviceId: deviceId,
      );
      if (!mounted) return;
      setState(() {
        _motmVotesOverride = res['motm_votes'] as Map<String, dynamic>?;
        _votingMotm = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('تم تسجيل تصويتك لرجل المباراة بنجاح')),
      );
    } catch (_) {
      if (!mounted) return;
      setState(() => _votingMotm = false);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('تعذر تسجيل التصويت. حاول مجدداً.')),
      );
    }
  }

  Widget _buildMotmVoteSection(LeagueMatch match, Map<String, dynamic> motmVotes) {
    final votingOpen = motmVotes['voting_open'] == true;
    final totalVotes = (motmVotes['total_votes'] as num?)?.toInt() ?? 0;
    final userVoteId = (motmVotes['user_vote_member_id'] as num?)?.toInt();
    final allCandidates = (motmVotes['candidates'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

    // When voting is closed: remove card if no votes exist, or show only the winner result if votes exist
    if (!votingOpen) {
      if (totalVotes == 0 || allCandidates.isEmpty) {
        return const SizedBox.shrink();
      }
      final winner = allCandidates.first;
      final pct = (winner['percentage'] as num?)?.toInt() ?? 0;
      final votes = (winner['votes'] as num?)?.toInt() ?? 0;

      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppColors.border),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'نتيجة تصويت رجل المباراة',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.slate900),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                  decoration: BoxDecoration(color: AppColors.amber100, borderRadius: BorderRadius.circular(999)),
                  child: Text(
                    '$totalVotes صوت',
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.amber800),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppColors.red50,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.red600),
              ),
              child: Row(
                children: [
                  PlayerAvatar(
                    photoUrl: winner['photo_url'] as String?,
                    squadNumber: (winner['squad_number'] as num?)?.toInt(),
                    size: 42,
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('⭐ ${winner['name'] ?? ''}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: AppColors.slate900)),
                        Text('${winner['club_name'] ?? ''}', style: const TextStyle(fontSize: 12, color: AppColors.slate600)),
                      ],
                    ),
                  ),
                  Text(
                    '$pct% ($votes)',
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.red700),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    }

    if (allCandidates.isEmpty) return const SizedBox.shrink();

    final visibleCandidates = _showAllMotmCandidates ? allCandidates : allCandidates.take(5).toList();

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'اختر رجل المباراة',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.slate900),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(color: AppColors.red50, borderRadius: BorderRadius.circular(999)),
                child: Text(
                  '$totalVotes صوت',
                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.red700),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (userVoteId != null)
            const Padding(
              padding: EdgeInsets.only(bottom: 10),
              child: Text(
                'تم تسجيل اختيارك لرجل المباراة (لا يمكن التغيير بعد التصويت)',
                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.emerald700),
              ),
            ),
          ...visibleCandidates.map((c) {
            final id = (c['id'] as num?)?.toInt() ?? 0;
            final pct = (c['percentage'] as num?)?.toInt() ?? 0;
            final votes = (c['votes'] as num?)?.toInt() ?? 0;
            final isSelected = userVoteId == id;

            return InkWell(
              onTap: (_votingMotm || !votingOpen || userVoteId != null) ? null : () => _submitMotmVote(id),
              borderRadius: BorderRadius.circular(12),
              child: Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: isSelected ? AppColors.red50 : AppColors.background,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: isSelected ? AppColors.red600 : AppColors.border),
                ),
                child: Column(
                  children: [
                    Row(
                      children: [
                        PlayerAvatar(
                          photoUrl: c['photo_url'] as String?,
                          squadNumber: (c['squad_number'] as num?)?.toInt(),
                          size: 36,
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('${c['name'] ?? ''}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800)),
                              Text('${c['club_name'] ?? ''}', style: const TextStyle(fontSize: 11, color: AppColors.slate500)),
                            ],
                          ),
                        ),
                        Text(
                          '$pct% ($votes)',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w800,
                            color: isSelected ? AppColors.red700 : AppColors.slate700,
                          ),
                        ),
                        if (isSelected) ...[
                          const SizedBox(width: 6),
                          const Icon(Icons.check_circle_rounded, size: 18, color: AppColors.red600),
                        ],
                      ],
                    ),
                    const SizedBox(height: 6),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(999),
                      child: LinearProgressIndicator(
                        value: pct / 100.0,
                        minHeight: 5,
                        backgroundColor: AppColors.surfaceMuted,
                        color: isSelected ? AppColors.red600 : AppColors.slate900,
                      ),
                    ),
                  ],
                ),
              ),
            );
          }),
          if (allCandidates.length > 5)
            Center(
              child: TextButton(
                onPressed: () => setState(() => _showAllMotmCandidates = !_showAllMotmCandidates),
                child: Text(
                  _showAllMotmCandidates ? 'عرض أقل' : 'عرض جميع اللاعبين (${allCandidates.length})',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.red700),
                ),
              ),
            ),
        ],
      ),
    );
  }
}
