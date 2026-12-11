import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/match_card.dart';
import 'match_detail_screen.dart';
import 'round_screen.dart';

class ResultsScreen extends StatefulWidget {
  const ResultsScreen({super.key});

  @override
  State<ResultsScreen> createState() => _ResultsScreenState();
}

class _ResultsScreenState extends State<ResultsScreen> {
  final _api = ApiService();
  String _status = 'all';
  int? _round;
  late Future<Map<String, dynamic>> _future;

  static const _statuses = <String, String>{
    'all': 'الكل',
    'live': 'مباشر',
    'finished': 'انتهت',
    'scheduled': 'قادمة',
  };

  @override
  void initState() {
    super.initState();
    _load();
  }

  void _load() {
    setState(() {
      _future = _api.fetchResults(round: _round, status: _status);
    });
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        SizedBox(
          height: 50,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
            children: _statuses.entries.map((entry) {
              final active = _status == entry.key;
              return Padding(
                padding: const EdgeInsets.only(left: 8),
                child: ChoiceChip(
                  label: Text(entry.value),
                  selected: active,
                  selectedColor: AppColors.red600,
                  backgroundColor: AppColors.surface,
                  labelStyle: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: active ? Colors.white : AppColors.slate700,
                  ),
                  side: BorderSide(color: active ? AppColors.red600 : AppColors.border),
                  onSelected: (_) {
                    _status = entry.key;
                    _load();
                  },
                ),
              );
            }).toList(),
          ),
        ),
        Expanded(
          child: FutureBuilder<Map<String, dynamic>>(
            future: _future,
            builder: (context, snapshot) {
              if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
              if (snapshot.hasError || !snapshot.hasData) return AsyncErrorView(onRetry: _load);

              final data = snapshot.data!;
              final isFiltered = data['is_filtered'] == true;
              final season = (data['season'] ?? '') as String;

              if (isFiltered) {
                final matches = (data['matches'] as List<dynamic>? ?? [])
                    .map((e) => LeagueMatch.fromJson(e as Map<String, dynamic>))
                    .toList();
                return _buildList(context, [
                  if (matches.isEmpty)
                    const Center(
                      child: Padding(
                        padding: EdgeInsets.all(24),
                        child: Text('لا توجد مباريات مطابقة.', style: TextStyle(color: AppColors.slate500)),
                      ),
                    )
                  else
                    ...matches.map((m) => Padding(padding: const EdgeInsets.only(bottom: 10), child: _card(context, m))),
                ]);
              }

              final today = _parseList(data['today_matches']);
              final currentRound = data['current_round'] as int?;
              final currentMatches = _parseList(data['current_round_matches']);
              final thisWeek = _parseList(data['this_week_matches']);
              final lastRound = data['last_round'] as int?;
              final lastMatches = _parseList(data['last_round_matches']);

              return _buildList(context, [
                if (today.isNotEmpty) ...[
                  const _Heading('مباريات اليوم', AppColors.red600),
                  ...today.map((m) => Padding(padding: const EdgeInsets.only(bottom: 10), child: _card(context, m))),
                  const SizedBox(height: 14),
                ],
                if (currentMatches.isNotEmpty) ...[
                  _Heading(
                    'مباريات هذه الجولة${currentRound != null ? ' (الجولة $currentRound)' : ''}',
                    AppColors.red600,
                    onTap: currentRound != null
                        ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => RoundScreen(round: currentRound, season: season)))
                        : null,
                  ),
                  ...currentMatches.map((m) => Padding(padding: const EdgeInsets.only(bottom: 10), child: _card(context, m))),
                  const SizedBox(height: 14),
                ],
                if (thisWeek.isNotEmpty) ...[
                  const _Heading('مباريات هذا الأسبوع', AppColors.emerald600),
                  ...thisWeek.map((m) => Padding(padding: const EdgeInsets.only(bottom: 10), child: _card(context, m))),
                  const SizedBox(height: 14),
                ],
                if (lastMatches.isNotEmpty) ...[
                  _Heading(
                    'مباريات الجولة الماضية${lastRound != null ? ' (الجولة $lastRound)' : ''}',
                    AppColors.slate600,
                    onTap: lastRound != null
                        ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => RoundScreen(round: lastRound, season: season)))
                        : null,
                  ),
                  ...lastMatches.map((m) => Padding(padding: const EdgeInsets.only(bottom: 10), child: _card(context, m))),
                ],
              ]);
            },
          ),
        ),
      ],
    );
  }

  List<LeagueMatch> _parseList(dynamic raw) {
    return (raw as List<dynamic>? ?? [])
        .map((e) => LeagueMatch.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Widget _buildList(BuildContext context, List<Widget> children) {
    return RefreshIndicator(
      color: AppColors.red600,
      onRefresh: () async => _load(),
      child: ListView(padding: const EdgeInsets.all(16), children: children),
    );
  }

  Widget _card(BuildContext context, LeagueMatch m) {
    return MatchCard(
      match: m,
      onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => MatchDetailScreen(slug: m.slug))),
      onRoundTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => RoundScreen(round: m.round, season: m.season))),
    );
  }
}

class _Heading extends StatelessWidget {
  final String text;
  final Color dotColor;
  final VoidCallback? onTap;

  const _Heading(this.text, this.dotColor, {this.onTap});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: GestureDetector(
        onTap: onTap,
        child: Row(
          children: [
            Container(width: 9, height: 9, decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle)),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                text,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.slate900),
              ),
            ),
            if (onTap != null)
              const Text('عرض الكل', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.red700)),
          ],
        ),
      ),
    );
  }
}
