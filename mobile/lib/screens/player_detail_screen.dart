import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/player_avatar.dart';

class PlayerDetailScreen extends StatefulWidget {
  final String slug;
  const PlayerDetailScreen({super.key, required this.slug});

  @override
  State<PlayerDetailScreen> createState() => _PlayerDetailScreenState();
}

class _PlayerDetailScreenState extends State<PlayerDetailScreen> {
  final _api = ApiService();
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _api.fetchPlayerDetail(widget.slug);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('ملف اللاعب', style: TextStyle(fontWeight: FontWeight.w800))),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
          if (snapshot.hasError || !snapshot.hasData) {
            return AsyncErrorView(onRetry: () => setState(() => _future = _api.fetchPlayerDetail(widget.slug)));
          }
          final data = snapshot.data!;
          final p = data['player'] as Map<String, dynamic>;
          final club = p['club'] != null ? Club.fromJson(p['club'] as Map<String, dynamic>) : null;
          final seasonStats = data['season_stats'] as Map<String, dynamic>;

          return ListView(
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
                    PlayerAvatar(
                      photoUrl: p['photo_url'] as String?,
                      squadNumber: (p['squad_number'] as num?)?.toInt(),
                      size: 56,
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('${p['name']}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                          const SizedBox(height: 4),
                          Text('${p['role']} • #${p['squad_number'] ?? '-'}', style: const TextStyle(fontSize: 12, color: AppColors.slate600)),
                          if (club != null) Text(club.name, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.red700)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              Text('إحصائيات موسم ${data['current_season']}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 10),
              GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: 3,
                mainAxisSpacing: 10,
                crossAxisSpacing: 10,
                childAspectRatio: 1.3,
                children: [
                  _StatBox('المباريات', '${seasonStats['matches_played'] ?? 0}'),
                  _StatBox('الأهداف', '${seasonStats['goals'] ?? 0}'),
                  _StatBox('رجل المباراة', '${seasonStats['motm'] ?? 0}'),
                  _StatBox('أساسي', '${seasonStats['starts'] ?? 0}'),
                  _StatBox('بطاقة صفراء', '${seasonStats['yellow_cards'] ?? 0}'),
                  _StatBox('بطاقة حمراء', '${seasonStats['red_cards'] ?? 0}'),
                ],
              ),
            ],
          );
        },
      ),
    );
  }
}

class _StatBox extends StatelessWidget {
  final String label;
  final String value;
  const _StatBox(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(value, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: AppColors.slate900)),
          const SizedBox(height: 2),
          Text(label, style: const TextStyle(fontSize: 11, color: AppColors.slate500)),
        ],
      ),
    );
  }
}
