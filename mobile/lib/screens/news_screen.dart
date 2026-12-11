import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';
import 'news_detail_screen.dart';

class NewsScreen extends StatefulWidget {
  final String initialCategory;

  const NewsScreen({super.key, this.initialCategory = 'all'});

  @override
  State<NewsScreen> createState() => _NewsScreenState();
}

class _NewsScreenState extends State<NewsScreen> {
  final _api = ApiService();
  final _searchCtrl = TextEditingController();
  late String _category;
  late Future<Map<String, dynamic>> _future;

  static const _categories = <String, String>{
    'all': 'الكل',
    'match_report': 'تقارير المباريات',
    'club_news': 'أخبار الأندية',
    'national_team': 'المنتخب الوطني',
    'analysis': 'تحليلات',
    'international': 'أخبار عالميّة',
  };

  @override
  void initState() {
    super.initState();
    _category = widget.initialCategory;
    _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  void _load() {
    setState(() {
      _future = _api.fetchNews(category: _category, query: _searchCtrl.text);
    });
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: TextField(
            controller: _searchCtrl,
            onSubmitted: (_) => _load(),
            decoration: InputDecoration(
              hintText: 'ابحث في الأخبار...',
              prefixIcon: const Icon(Icons.search),
              filled: true,
              fillColor: AppColors.surface,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.border),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.border),
              ),
            ),
          ),
        ),
        SizedBox(
          height: 44,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            children: _categories.entries.map((entry) {
              final active = _category == entry.key;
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
                    _category = entry.key;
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
              if (snapshot.connectionState == ConnectionState.waiting) {
                return const AsyncLoadingView();
              }
              if (snapshot.hasError || !snapshot.hasData) {
                return AsyncErrorView(onRetry: _load);
              }
              final articles = (snapshot.data!['data'] as List<dynamic>? ?? [])
                  .map((e) => NewsArticle.fromJson(e as Map<String, dynamic>))
                  .toList();

              if (articles.isEmpty) {
                return const Center(
                  child: Text('لا توجد أخبار مطابقة لبحثك حالياً.', style: TextStyle(color: AppColors.slate500)),
                );
              }

              return RefreshIndicator(
                color: AppColors.red600,
                onRefresh: () async => _load(),
                child: ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: articles.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 12),
                  itemBuilder: (context, i) {
                    final a = articles[i];
                    return InkWell(
                      onTap: () => Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => NewsDetailScreen(slug: a.slug)),
                      ),
                      borderRadius: BorderRadius.circular(14),
                      child: Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: AppColors.surface,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: AppColors.border),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (a.thumbnailUrl != null && a.thumbnailUrl!.isNotEmpty) ...[
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Image.network(
                                  a.thumbnailUrl!,
                                  width: 112,
                                  height: 92,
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
                                    a.title,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w800,
                                      color: AppColors.slate900,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    a.excerpt,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontSize: 12, color: AppColors.slate600),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    '${a.publishedLabel ?? ''} • ${a.readingMinutes} د قراءة',
                                    style: const TextStyle(fontSize: 11, color: AppColors.slate500),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}
