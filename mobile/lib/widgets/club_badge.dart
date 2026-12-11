import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../theme/app_theme.dart';

class ClubBadge extends StatelessWidget {
  final Club? club;
  final double size;

  const ClubBadge({super.key, required this.club, this.size = 32});

  @override
  Widget build(BuildContext context) {
    final logoUrl = club?.logoUrl;
    if (logoUrl != null && logoUrl.isNotEmpty) {
      return ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: Image.network(
          logoUrl,
          width: size,
          height: size,
          fit: BoxFit.contain,
          errorBuilder: (_, __, ___) => _fallbackBadge(),
        ),
      );
    }
    return _fallbackBadge();
  }

  Widget _fallbackBadge() {
    final bg = AppTheme.parseHexColor(club?.primaryColor, fallback: AppColors.slate900);
    final label = (club?.shortName ?? 'TL');
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        label.length > 3 ? label.substring(0, 3) : label,
        style: TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w800,
          fontSize: size * 0.34,
        ),
      ),
    );
  }
}
