import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/club_badge.dart';
import 'club_detail_screen.dart';

class StandingsScreen extends StatefulWidget {
  const StandingsScreen({super.key});

  @override
  State<StandingsScreen> createState() => _StandingsScreenState();
}

class _StandingsScreenState extends State<StandingsScreen> {
  final _api = ApiService();
  late Future<List<StandingRow>> _future;

  @override
  void initState() {
    super.initState();
    _future = _api.fetchStandings();
  }

  void _reload() => setState(() => _future = _api.fetchStandings());

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<List<StandingRow>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
        if (snapshot.hasError || !snapshot.hasData) return AsyncErrorView(onRetry: _reload);

        final rows = snapshot.data!;
        return RefreshIndicator(
          color: AppColors.red600,
          onRefresh: () async => _reload(),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              const Text(
                'جدول الترتيب',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: AppColors.slate900),
              ),
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.surface,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppColors.border),
                ),
                child: Column(
                  children: [
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 8),
                      child: Row(
                        children: [
                          SizedBox(width: 28, child: Text('#', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate500))),
                          Expanded(child: Text('النادي', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate500))),
                          SizedBox(width: 30, child: Text('لعب', textAlign: TextAlign.center, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate500))),
                          SizedBox(width: 34, child: Text('فارق', textAlign: TextAlign.center, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate500))),
                          SizedBox(width: 36, child: Text('نقاط', textAlign: TextAlign.center, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate500))),
                        ],
                      ),
                    ),
                    const Divider(height: 1),
                    ...rows.map((r) {
                      final zoneBg = r.position <= 2
                          ? AppColors.emerald100
                          : (r.position == 3
                              ? AppColors.sky100
                              : (r.position >= 13 ? AppColors.red100 : AppColors.surfaceMuted));
                      final zoneFg = r.position <= 2
                          ? AppColors.emerald700
                          : (r.position == 3
                              ? AppColors.sky800
                              : (r.position >= 13 ? AppColors.red700 : AppColors.slate700));
                      return InkWell(
                        onTap: () => Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => ClubDetailScreen(slug: r.club.slug)),
                        ),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          child: Row(
                            children: [
                              Container(
                                width: 24,
                                height: 24,
                                alignment: Alignment.center,
                                decoration: BoxDecoration(color: zoneBg, borderRadius: BorderRadius.circular(6)),
                                child: Text('${r.position}', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: zoneFg)),
                              ),
                              const SizedBox(width: 8),
                              ClubBadge(club: r.club, size: 24),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Row(
                                  children: [
                                    Flexible(
                                      child: Text(
                                        r.club.name,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: AppColors.slate900),
                                      ),
                                    ),
                                    if (r.isLive) ...[
                                      const SizedBox(width: 6),
                                      Container(
                                        width: 6,
                                        height: 6,
                                        decoration: const BoxDecoration(color: AppColors.red600, shape: BoxShape.circle),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                              SizedBox(width: 30, child: Text('${r.played}', textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: AppColors.slate700))),
                              SizedBox(
                                width: 34,
                                child: Text(
                                  r.gd > 0 ? '+${r.gd}' : '${r.gd}',
                                  textDirection: TextDirection.ltr,
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(fontSize: 12, color: AppColors.slate700),
                                ),
                              ),
                              SizedBox(
                                width: 36,
                                child: Text(
                                  '${r.points}',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: AppColors.slate900),
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    }),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              const Wrap(
                spacing: 14,
                runSpacing: 8,
                children: [
                  _LegendDot(color: AppColors.emerald100, label: 'دوري أبطال أفريقيا'),
                  _LegendDot(color: AppColors.sky100, label: 'كأس الكونفدرالية'),
                  _LegendDot(color: AppColors.red100, label: 'منطقة الهبوط'),
                ],
              ),
            ],
          ),
        );
      },
    );
  }
}

class _LegendDot extends StatelessWidget {
  final Color color;
  final String label;
  const _LegendDot({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(width: 12, height: 12, decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(4))),
        const SizedBox(width: 6),
        Text(label, style: const TextStyle(fontSize: 12, color: AppColors.slate600)),
      ],
    );
  }
}
