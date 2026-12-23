import 'package:flutter/material.dart';
import '../theme/app_theme.dart';

class MatchEventIcon extends StatelessWidget {
  final String? eventType;
  final String? fallbackEmoji;

  const MatchEventIcon({
    super.key,
    this.eventType,
    this.fallbackEmoji,
  });

  @override
  Widget build(BuildContext context) {
    switch (eventType) {
      case 'yellow_card':
        return Container(
          width: 14,
          height: 19,
          decoration: BoxDecoration(
            color: const Color(0xFFFACC15),
            borderRadius: BorderRadius.circular(3),
            border: Border.all(color: const Color(0xFFCA8A04), width: 1.2),
          ),
        );
      case 'red_card':
        return Container(
          width: 14,
          height: 19,
          decoration: BoxDecoration(
            color: AppColors.red600,
            borderRadius: BorderRadius.circular(3),
            border: Border.all(color: const Color(0xFF991B1B), width: 1.2),
          ),
        );
      case 'goal':
      case 'penalty_goal':
        return const Icon(Icons.sports_soccer_rounded, size: 19, color: AppColors.emerald600);
      case 'own_goal':
        return const Icon(Icons.sports_soccer_rounded, size: 19, color: AppColors.red600);
      case 'penalty':
        return const Icon(Icons.gps_fixed_rounded, size: 19, color: AppColors.emerald600);
      case 'missed_penalty':
        return const Icon(Icons.cancel_rounded, size: 19, color: AppColors.red600);
      case 'disallowed_goal':
      case 'disallowed_penalty':
        return const Icon(Icons.block_rounded, size: 19, color: AppColors.red600);
      case 'substitution':
        return const Icon(Icons.swap_horiz_rounded, size: 19, color: AppColors.sky800);
      case 'injury':
        return const Icon(Icons.medical_services_rounded, size: 18, color: AppColors.red600);
      case 'chance':
        return const Icon(Icons.local_fire_department_rounded, size: 19, color: Color(0xFFEA580C));
      case 'var':
        return Container(
          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
          decoration: BoxDecoration(
            color: AppColors.slate900,
            borderRadius: BorderRadius.circular(4),
          ),
          child: const Text(
            'VAR',
            style: TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w800),
          ),
        );
      case 'commentary':
        return const Icon(Icons.mic_rounded, size: 18, color: AppColors.slate600);
      default:
        if (fallbackEmoji != null && fallbackEmoji!.isNotEmpty) {
          return Text(fallbackEmoji!, style: const TextStyle(fontSize: 16));
        }
        return const Icon(Icons.sports_soccer_rounded, size: 18, color: AppColors.slate600);
    }
  }
}
