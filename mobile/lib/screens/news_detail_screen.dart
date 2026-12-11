import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';

class NewsDetailScreen extends StatefulWidget {
  final String slug;
  const NewsDetailScreen({super.key, required this.slug});

  @override
  State<NewsDetailScreen> createState() => _NewsDetailScreenState();
}

class _NewsDetailScreenState extends State<NewsDetailScreen> {
  final _api = ApiService();
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _api.fetchNewsDetail(widget.slug);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('تفاصيل الخبر', style: TextStyle(fontWeight: FontWeight.w800))),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
          if (snapshot.hasError || !snapshot.hasData) {
            return AsyncErrorView(onRetry: () => setState(() => _future = _api.fetchNewsDetail(widget.slug)));
          }
          final article = NewsArticle.fromJson(snapshot.data!['article'] as Map<String, dynamic>);

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (article.thumbnailUrl != null && article.thumbnailUrl!.isNotEmpty) ...[
                ClipRRect(
                  borderRadius: BorderRadius.circular(16),
                  child: Image.network(article.thumbnailUrl!, fit: BoxFit.cover),
                ),
                const SizedBox(height: 16),
              ],
              Text(
                article.title,
                style: const TextStyle(
                  fontSize: 21,
                  fontWeight: FontWeight.w800,
                  color: AppColors.slate900,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'بقلم ${article.authorName} • ${article.publishedLabel ?? ''} • ${article.readingMinutes} د قراءة',
                style: const TextStyle(fontSize: 12, color: AppColors.slate500),
              ),
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.surface,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppColors.border),
                ),
                child: Text(
                  article.bodyText ?? article.excerpt,
                  style: const TextStyle(
                    fontSize: 15,
                    height: 1.85,
                    color: AppColors.slate700,
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
