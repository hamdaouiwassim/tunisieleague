import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../services/api_service.dart';
import '../theme/app_theme.dart';
import '../widgets/async_state.dart';

class TransfersScreen extends StatefulWidget {
  const TransfersScreen({super.key});

  @override
  State<TransfersScreen> createState() => _TransfersScreenState();
}

class _TransfersScreenState extends State<TransfersScreen> {
  final _api = ApiService();
  late Future<List<TransferItem>> _future;

  @override
  void initState() {
    super.initState();
    _future = _api.fetchTransfers();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('سوق الانتقالات', style: TextStyle(fontWeight: FontWeight.w800))),
      body: FutureBuilder<List<TransferItem>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const AsyncLoadingView();
          if (snapshot.hasError || !snapshot.hasData) {
            return AsyncErrorView(onRetry: () => setState(() => _future = _api.fetchTransfers()));
          }
          final items = snapshot.data!;
          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: items.length,
            separatorBuilder: (_, __) => const SizedBox(height: 10),
            itemBuilder: (_, i) {
              final t = items[i];
              final isOfficial = t.status == 'official';
              return Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: AppColors.surface,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppColors.border),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(t.playerName, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                          const SizedBox(height: 4),
                          Text('${t.fromClub} ← ${t.toClub}', style: const TextStyle(fontSize: 12, color: AppColors.slate600)),
                          if (t.fee.isNotEmpty) ...[
                            const SizedBox(height: 2),
                            Text('القيمة: ${t.fee}', style: const TextStyle(fontSize: 11, color: AppColors.slate500)),
                          ],
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: isOfficial ? AppColors.emerald50 : AppColors.amber100,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        isOfficial ? 'رسمي' : 'إشاعة',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: isOfficial ? AppColors.emerald700 : AppColors.amber800,
                        ),
                      ),
                    ),
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}
