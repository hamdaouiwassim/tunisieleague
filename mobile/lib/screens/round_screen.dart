import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/match_card.dart';
import 'match_detail_screen.dart';

class RoundScreen extends StatefulWidget {
  final int round;
  final String season;

  const RoundScreen({super.key, required this.round, required this.season});

  @override
  State<RoundScreen> createState() => _RoundScreenState();
}

class _RoundScreenState extends State<RoundScreen> {
  final _api = ApiService();
  late int _round;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _round = widget.round;
    _load();
  }

  void _load() => setState(() => _future = _api.fetchRound(_round, widget.season));

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text('الجولة $_round', style: const TextStyle(fontWeight: FontWeight.w800))),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
          if (snapshot.hasError || !snapshot.hasData) return AsyncErrorView(onRetry: _load);

          final data = snapshot.data!;
          final rounds = (data['rounds'] as List<dynamic>? ?? []).map((e) => (e as num).toInt()).toList();
          final matches = (data['matches'] as List<dynamic>? ?? [])
              .map((e) => LeagueMatch.fromJson(e as Map<String, dynamic>))
              .toList();

          return Column(
            children: [
              if (rounds.isNotEmpty)
                SizedBox(
                  height: 48,
                  child: ListView(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
                    children: rounds.map((r) {
                      final active = r == _round;
                      return Padding(
                        padding: const EdgeInsets.only(left: 6),
                        child: ChoiceChip(
                          label: Text('$r'),
                          selected: active,
                          selectedColor: AppColors.red600,
                          backgroundColor: AppColors.surface,
                          labelStyle: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: active ? Colors.white : AppColors.slate700,
                          ),
                          onSelected: (_) {
                            _round = r;
                            _load();
                          },
                        ),
                      );
                    }).toList(),
                  ),
                ),
              Expanded(
                child: ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: matches.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 10),
                  itemBuilder: (_, i) {
                    final m = matches[i];
                    return MatchCard(
                      match: m,
                      onTap: () => Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => MatchDetailScreen(slug: m.slug)),
                      ),
                    );
                  },
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
