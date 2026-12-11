import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import '../widgets/club_badge.dart';
import '../widgets/match_card.dart';
import 'match_detail_screen.dart';
import 'news_detail_screen.dart';
import 'round_screen.dart';

class HomeScreen extends StatefulWidget {
  final VoidCallback onOpenStandings;
  final VoidCallback onOpenResults;
  final VoidCallback onOpenNews;

  const HomeScreen({
    super.key,
    required this.onOpenStandings,
    required this.onOpenResults,
    required this.onOpenNews,
  });

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final _api = ApiService();
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _api.fetchHome();
  }

  void _reload() {
    if (!mounted) return;
    setState(() => _future = _api.fetchHome());
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<Map<String, dynamic>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const AsyncLoadingView();
        }
        if (snapshot.hasError || !snapshot.hasData) {
          return AsyncErrorView(onRetry: _reload);
        }

        final data = snapshot.data!;
        final featured = data['featured_news'] != null
            ? NewsArticle.fromJson(data['featured_news'] as Map<String, dynamic>)
            : null;
        final latestNews = (data['latest_news'] as List<dynamic>? ?? [])
            .map((e) => NewsArticle.fromJson(e as Map<String, dynamic>))
            .toList();
        final todayMatches = (data['today_matches'] as List<dynamic>? ?? [])
            .map((e) => LeagueMatch.fromJson(e as Map<String, dynamic>))
            .toList();
        final currentRoundMatches = (data['current_round_matches'] as List<dynamic>? ?? [])
            .map((e) => LeagueMatch.fromJson(e as Map<String, dynamic>))
            .toList();
        final standings = (data['standings_preview'] as List<dynamic>? ?? [])
            .map((e) => StandingRow.fromJson(e as Map<String, dynamic>))
            .toList();
        final topScorers = (data['top_scorers'] as List<dynamic>? ?? [])
            .map((e) => ScorerItem.fromJson(e as Map<String, dynamic>))
            .toList();

        return RefreshIndicator(
          color: AppColors.red600,
          onRefresh: () async => _reload(),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (featured != null) ...[
                _FeaturedCard(
                  article: featured,
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => NewsDetailScreen(slug: featured.slug)),
                  ),
                ),
                const SizedBox(height: 20),
              ],
              _SectionHeader(
                title: 'آخر الأخبار',
                actionLabel: 'كل الأخبار',
                onAction: widget.onOpenNews,
              ),
              const SizedBox(height: 10),
              ...latestNews.map((a) => Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: _NewsListTile(
                      article: a,
                      onTap: () => Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => NewsDetailScreen(slug: a.slug)),
                      ),
                    ),
                  )),
              const SizedBox(height: 16),
              if (todayMatches.isNotEmpty) ...[
                const _SectionHeader(title: 'مباريات اليوم', dotColor: AppColors.red600),
                const SizedBox(height: 10),
                ...todayMatches.map((m) => Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: _buildMatchCard(m),
                    )),
                const SizedBox(height: 16),
              ],
              if (currentRoundMatches.isNotEmpty) ...[
                _SectionHeader(
                  title: 'مباريات هذه الجولة',
                  actionLabel: 'كل النتائج',
                  onAction: widget.onOpenResults,
                  dotColor: AppColors.red600,
                ),
                const SizedBox(height: 10),
                ...currentRoundMatches.take(4).map((m) => Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: _buildMatchCard(m),
                    )),
                const SizedBox(height: 16),
              ],
              if (standings.isNotEmpty) ...[
                _SectionHeader(
                  title: 'جدول الترتيب',
                  actionLabel: 'الترتيب الكامل',
                  onAction: widget.onOpenStandings,
                ),
                const SizedBox(height: 10),
                _StandingsPreviewCard(rows: standings),
                const SizedBox(height: 16),
              ],
              if (topScorers.isNotEmpty) ...[
                const _SectionHeader(title: 'هدافو البطولة'),
                const SizedBox(height: 10),
                _TopScorersCard(scorers: topScorers),
              ],
            ],
          ),
        );
      },
    );
  }

  Widget _buildMatchCard(LeagueMatch m) {
    return MatchCard(
      match: m,
      onTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => MatchDetailScreen(slug: m.slug)),
      ),
      onRoundTap: () => Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => RoundScreen(round: m.round, season: m.season)),
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;
  final Color? dotColor;

  const _SectionHeader({
    required this.title,
    this.actionLabel,
    this.onAction,
    this.dotColor,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Row(
          children: [
            if (dotColor != null) ...[
              Container(
                width: 9,
                height: 9,
                decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle),
              ),
              const SizedBox(width: 8),
            ],
            Text(
              title,
              style: const TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w800,
                color: AppColors.slate900,
              ),
            ),
          ],
        ),
        if (actionLabel != null && onAction != null)
          GestureDetector(
            onTap: onAction,
            child: Text(
              actionLabel!,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: AppColors.red700,
              ),
            ),
          ),
      ],
    );
  }
}

class _FeaturedCard extends StatelessWidget {
  final NewsArticle article;
  final VoidCallback onTap;

  const _FeaturedCard({required this.article, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(18),
      child: Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(18),
          gradient: const LinearGradient(
            colors: [AppColors.slate900, Color(0xFF1E293B), Color(0xFF991B1B)],
            begin: Alignment.topRight,
            end: Alignment.bottomLeft,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
              decoration: BoxDecoration(
                color: AppColors.red600,
                borderRadius: BorderRadius.circular(999),
              ),
              child: const Text(
                'الخبر الرئيسي',
                style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
              ),
            ),
            const SizedBox(height: 12),
            Text(
              article.title,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 18,
                fontWeight: FontWeight.w800,
                height: 1.4,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              article.excerpt,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(color: Color(0xFFCBD5E1), fontSize: 13),
            ),
          ],
        ),
      ),
    );
  }
}

class _NewsListTile extends StatelessWidget {
  final NewsArticle article;
  final VoidCallback onTap;

  const _NewsListTile({required this.article, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppColors.border),
        ),
        child: Row(
          children: [
            if (article.thumbnailUrl != null && article.thumbnailUrl!.isNotEmpty) ...[
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: Image.network(
                  article.thumbnailUrl!,
                  width: 78,
                  height: 62,
                  fit: BoxFit.cover,
                  errorBuilder: (_, __, ___) => const SizedBox.shrink(),
                ),
              ),
              const SizedBox(width: 12),
            ],
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    article.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: AppColors.slate900,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    article.publishedLabel ?? '',
                    style: const TextStyle(fontSize: 11, color: AppColors.slate500),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _StandingsPreviewCard extends StatelessWidget {
  final List<StandingRow> rows;
  const _StandingsPreviewCard({required this.rows});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        children: rows.map((r) {
          final isTop = r.position <= 2;
          final isThird = r.position == 3;
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(
              children: [
                Container(
                  width: 24,
                  height: 24,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: isTop
                        ? AppColors.emerald100
                        : (isThird ? AppColors.sky100 : AppColors.surfaceMuted),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    '${r.position}',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: isTop
                          ? AppColors.emerald700
                          : (isThird ? AppColors.sky800 : AppColors.slate700),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                ClubBadge(club: r.club, size: 24),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    r.club.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: AppColors.slate900,
                    ),
                  ),
                ),
                Text(
                  '${r.played}',
                  style: const TextStyle(fontSize: 12, color: AppColors.slate500),
                ),
                const SizedBox(width: 14),
                Text(
                  '${r.points}',
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: AppColors.slate900,
                  ),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _TopScorersCard extends StatelessWidget {
  final List<ScorerItem> scorers;
  const _TopScorersCard({required this.scorers});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        children: scorers.asMap().entries.map((entry) {
          final idx = entry.key;
          final s = entry.value;
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Row(
              children: [
                Container(
                  width: 22,
                  height: 22,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: idx == 0 ? AppColors.amber100 : AppColors.surfaceMuted,
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    '${idx + 1}',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: idx == 0 ? AppColors.amber800 : AppColors.slate700,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        s.playerName,
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: AppColors.slate900,
                        ),
                      ),
                      if (s.club != null)
                        Text(
                          s.club!.name,
                          style: const TextStyle(fontSize: 11, color: AppColors.slate500),
                        ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: AppColors.red50,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    '${s.goals}',
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      color: AppColors.red700,
                    ),
                  ),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }
}
