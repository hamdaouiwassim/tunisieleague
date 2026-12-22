import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/player_avatar.dart';
import 'match_detail_screen.dart';
import 'news_detail_screen.dart';

class PlayerDetailScreen extends StatefulWidget {
  final String slug;
  const PlayerDetailScreen({super.key, required this.slug});

  @override
  State<PlayerDetailScreen> createState() => _PlayerDetailScreenState();
}

class _PlayerDetailScreenState extends State<PlayerDetailScreen> {
  final _api = ApiService();
  late Future<Map<String, dynamic>> _future;
  String _selectedCompetitionKey = 'all';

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
          final competitionStats = (data['competition_stats'] as List<dynamic>? ?? [])
              .whereType<Map<String, dynamic>>()
              .toList();
          final selectedTab = competitionStats.firstWhere(
            (t) => t['key'] == _selectedCompetitionKey,
            orElse: () => competitionStats.isNotEmpty ? competitionStats.first : <String, dynamic>{},
          );
          final seasonStats = (selectedTab['season_stats'] as Map<String, dynamic>?) ??
              (data['season_stats'] as Map<String, dynamic>);
          final appearances = (data['appearances'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();
          final playerNews = (data['news'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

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
                          if (p['name_en'] != null && '${p['name_en']}'.isNotEmpty)
                            Text('${p['name_en']}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: AppColors.slate500)),
                          const SizedBox(height: 4),
                          Text(
                            '${p['role']}${(p['role_en'] != null && '${p['role_en']}'.isNotEmpty) ? ' (${p['role_en']})' : ''} • #${p['squad_number'] ?? '-'}',
                            style: const TextStyle(fontSize: 12, color: AppColors.slate600),
                          ),
                          if (club != null) Text(club.name, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.red700)),
                          if (p['age'] != null || (p['market_value'] != null && '${p['market_value']}'.isNotEmpty)) ...[
                            const SizedBox(height: 6),
                            Wrap(
                              spacing: 6,
                              runSpacing: 4,
                              children: [
                                if (p['age'] != null)
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: AppColors.surfaceMuted,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(color: AppColors.border),
                                    ),
                                    child: Text(
                                      'العمر: ${p['age']} سنة',
                                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate700),
                                    ),
                                  ),
                                if (p['market_value'] != null && '${p['market_value']}'.isNotEmpty)
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: AppColors.emerald50,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(color: const Color(0xFFA7F3D0)),
                                    ),
                                    child: Text(
                                      'القيمة: ${p['market_value']}',
                                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: AppColors.emerald700),
                                    ),
                                  ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              if (competitionStats.isNotEmpty) ...[
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: competitionStats.map((tab) {
                      final key = tab['key'] as String? ?? 'all';
                      final label = tab['short_label'] as String? ?? tab['label'] as String? ?? key;
                      final selected = (selectedTab['key'] ?? 'all') == key;
                      return Padding(
                        padding: const EdgeInsetsDirectional.only(end: 8),
                        child: ChoiceChip(
                          label: Text(
                            label,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: selected ? Colors.white : AppColors.slate900,
                            ),
                          ),
                          selected: selected,
                          selectedColor: AppColors.slate900,
                          backgroundColor: AppColors.surface,
                          side: BorderSide(color: selected ? AppColors.slate900 : AppColors.border),
                          onSelected: (_) => setState(() => _selectedCompetitionKey = key),
                        ),
                      );
                    }).toList(),
                  ),
                ),
                const SizedBox(height: 12),
              ],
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
                  _StatBox('تمريرات حاسمة', '${seasonStats['assists'] ?? 0}'),
                  _StatBox('دقائق اللعب', "${seasonStats['minutes_played'] ?? 0}'"),
                  _StatBox('أساسي', '${seasonStats['starts'] ?? 0}'),
                  _StatBox('رجل المباراة', '${seasonStats['motm'] ?? 0}'),
                  _StatBox('بطاقة صفراء', '${seasonStats['yellow_cards'] ?? 0}'),
                ],
              ),
              if (appearances.isNotEmpty) ...[
                const SizedBox(height: 20),
                const Text('آخر المباريات', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                ...appearances.map((item) {
                  final slug = item['match_slug'] as String?;
                  final started = item['started'] == true;
                  final minutes = (item['minutes'] as num?)?.toInt() ?? 0;
                  final goals = (item['goals'] as num?)?.toInt() ?? 0;
                  return Container(
                    margin: const EdgeInsets.only(bottom: 8),
                    decoration: BoxDecoration(
                      color: AppColors.surface,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.border),
                    ),
                    child: ListTile(
                      onTap: slug != null
                          ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => MatchDetailScreen(slug: slug)))
                          : null,
                      leading: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                        decoration: BoxDecoration(
                          color: AppColors.slate900,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          '${item['home_score'] ?? 0} - ${item['away_score'] ?? 0}',
                          textDirection: TextDirection.ltr,
                          style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w800),
                        ),
                      ),
                      title: Text(
                        '${item['home_name'] ?? ''} × ${item['away_name'] ?? ''}',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                      ),
                      subtitle: Text(
                        'الجولة ${item['round'] ?? ''} • ${item['kickoff_label'] ?? ''}',
                        style: const TextStyle(fontSize: 11, color: AppColors.slate500),
                      ),
                      trailing: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            "$minutes'",
                            textDirection: TextDirection.ltr,
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.slate900),
                          ),
                          Text(
                            started ? 'أساسي' : 'بديل',
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              color: started ? AppColors.emerald700 : const Color(0xFFB45309),
                            ),
                          ),
                          if (goals > 0)
                            Text('⚽ $goals', style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: AppColors.red700)),
                        ],
                      ),
                    ),
                  );
                }),
              ],
              if (playerNews.isNotEmpty) ...[
                const SizedBox(height: 20),
                const Text('أخبار اللاعب', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                ...playerNews.map((item) {
                  final slug = item['slug'] as String?;
                  final thumb = item['thumbnail_url'] as String?;
                  return Container(
                    margin: const EdgeInsets.only(bottom: 8),
                    decoration: BoxDecoration(
                      color: AppColors.surface,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppColors.border),
                    ),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(12),
                      onTap: slug != null
                          ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => NewsDetailScreen(slug: slug)))
                          : null,
                      child: Padding(
                        padding: const EdgeInsets.all(10),
                        child: Row(
                          children: [
                            if (thumb != null && thumb.isNotEmpty) ...[
                              ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: Image.network(
                                  thumb,
                                  width: 72,
                                  height: 56,
                                  fit: BoxFit.cover,
                                  errorBuilder: (_, __, ___) => const SizedBox.shrink(),
                                ),
                              ),
                              const SizedBox(width: 10),
                            ],
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    '${item['title'] ?? ''}',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                                  ),
                                  if (item['published_label'] != null) ...[
                                    const SizedBox(height: 4),
                                    Text(
                                      '${item['published_label']}',
                                      style: const TextStyle(fontSize: 11, color: AppColors.slate500),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                }),
              ],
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
