import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/player_avatar.dart';
import 'player_detail_screen.dart';

class ScorersScreen extends StatefulWidget {
  const ScorersScreen({super.key});

  @override
  State<ScorersScreen> createState() => _ScorersScreenState();
}

class _ScorersScreenState extends State<ScorersScreen> {
  final _api = ApiService();
  late Future<List<ScorerItem>> _future;

  @override
  void initState() {
    super.initState();
    _future = _api.fetchScorers();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('هدافو البطولة', style: TextStyle(fontWeight: FontWeight.w800))),
      body: FutureBuilder<List<ScorerItem>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
          if (snapshot.hasError || !snapshot.hasData) {
            return AsyncErrorView(onRetry: () => setState(() => _future = _api.fetchScorers()));
          }
          final scorers = snapshot.data!;
          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: scorers.length,
            separatorBuilder: (_, __) => const SizedBox(height: 8),
            itemBuilder: (_, i) {
              final s = scorers[i];
              return Container(
                decoration: BoxDecoration(
                  color: AppColors.surface,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppColors.border),
                ),
                child: ListTile(
                  onTap: s.playerSlug != null
                      ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => PlayerDetailScreen(slug: s.playerSlug!)))
                      : null,
                  leading: PlayerAvatar(
                    photoUrl: s.photoUrl,
                    squadNumber: i + 1,
                    size: 40,
                  ),
                  title: Text('${i + 1}. ${s.playerName}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                  subtitle: Text('${s.club?.name ?? ''} • تمريرات حاسمة: ${s.assists}', style: const TextStyle(fontSize: 12, color: AppColors.slate500)),
                  trailing: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(color: AppColors.red50, borderRadius: BorderRadius.circular(8)),
                    child: Text('${s.goals} هدف', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.red700)),
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
