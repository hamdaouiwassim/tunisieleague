import 'package:flutter/material.dart';
import 'package:flutter_widget_from_html_core/flutter_widget_from_html_core.dart';
import 'package:url_launcher/url_launcher.dart';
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
          final htmlContent = (article.bodyHtml != null && article.bodyHtml!.trim().isNotEmpty)
              ? article.bodyHtml!
              : '<p>${article.bodyText ?? article.excerpt}</p>';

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
                child: HtmlWidget(
                  htmlContent,
                  textStyle: const TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 15,
                    height: 1.85,
                    color: AppColors.slate700,
                  ),
                  customStylesBuilder: (element) {
                    switch (element.localName) {
                      case 'h1':
                      case 'h2':
                        return {
                          'font-size': '20px',
                          'font-weight': '800',
                          'color': '#0F172A',
                          'margin': '18px 0 8px 0',
                        };
                      case 'h3':
                        return {
                          'font-size': '17px',
                          'font-weight': '700',
                          'color': '#1E293B',
                          'margin': '14px 0 6px 0',
                        };
                      case 'p':
                        return {'margin': '0 0 12px 0'};
                      case 'strong':
                      case 'b':
                        return {'font-weight': '800', 'color': '#0F172A'};
                      case 'a':
                        return {'color': '#B91C1C', 'text-decoration': 'underline'};
                      case 'blockquote':
                        return {
                          'border-right': '4px solid #DC2626',
                          'padding-right': '12px',
                          'margin': '14px 0',
                          'color': '#475569',
                          'font-style': 'italic',
                        };
                      case 'ul':
                      case 'ol':
                        return {'margin': '0 0 12px 0', 'padding-right': '18px'};
                      case 'li':
                        return {'margin': '0 0 6px 0'};
                    }
                    return null;
                  },
                  onTapUrl: (url) async {
                    final uri = Uri.tryParse(url);
                    if (uri != null) {
                      await launchUrl(uri, mode: LaunchMode.externalApplication);
                    }
                    return true;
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
