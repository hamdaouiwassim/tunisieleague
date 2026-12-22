import 'package:flutter/material.dart';
import '../models/league_models.dart';
import '../theme/app_theme.dart';
import 'club_badge.dart';
import 'live_clock_text.dart';

class MatchCard extends StatelessWidget {
  final LeagueMatch match;
  final VoidCallback? onTap;
  final VoidCallback? onRoundTap;

  const MatchCard({
    super.key,
    required this.match,
    this.onTap,
    this.onRoundTap,
  });

  @override
  Widget build(BuildContext context) {
    final isLive = match.status == 'live';
    final isFinished = match.status == 'finished';

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppColors.border),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: GestureDetector(
                    onTap: onRoundTap,
                    child: Text(
                      match.competition != 'ligue_1' && (match.competitionLabel?.isNotEmpty == true)
                          ? '${match.competitionLabel} • الجولة ${match.round}'
                          : 'الجولة ${match.round}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppColors.slate500,
                      ),
                    ),
                  ),
                ),
                _statusBadge(isLive, isFinished),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Flexible(
                        child: Text(
                          (match.homeClub?.shortName.isNotEmpty == true ? match.homeClub!.shortName : match.homeClub?.name) ?? '',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          textAlign: TextAlign.end,
                          style: const TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: AppColors.slate900,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      ClubBadge(club: match.homeClub, size: 28),
                    ],
                  ),
                ),
                const SizedBox(width: 10),
                Container(
                  constraints: const BoxConstraints(minWidth: 68),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: AppColors.slate900,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  alignment: Alignment.center,
                  child: Text(
                    (isFinished || isLive)
                        ? '${match.homeScore ?? 0} - ${match.awayScore ?? 0}'
                        : 'vs',
                    textDirection: TextDirection.ltr,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.start,
                    children: [
                      ClubBadge(club: match.awayClub, size: 28),
                      const SizedBox(width: 8),
                      Flexible(
                        child: Text(
                          (match.awayClub?.shortName.isNotEmpty == true ? match.awayClub!.shortName : match.awayClub?.name) ?? '',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: AppColors.slate900,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.only(top: 8),
              decoration: const BoxDecoration(
                border: Border(top: BorderSide(color: AppColors.surfaceMuted)),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      match.manOfTheMatch != null && match.manOfTheMatch!.isNotEmpty
                          ? '⭐ ${match.manOfTheMatch}'
                          : match.venue,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 11, color: AppColors.slate400),
                    ),
                  ),
                  const Text(
                    'تفاصيل المباراة',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: AppColors.red700,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _statusBadge(bool isLive, bool isFinished) {
    if (isLive) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
        decoration: BoxDecoration(
          color: AppColors.red50,
          borderRadius: BorderRadius.circular(999),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 6,
              height: 6,
              decoration: const BoxDecoration(color: AppColors.red600, shape: BoxShape.circle),
            ),
            const SizedBox(width: 5),
            LiveClockText(
              match: match,
              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.red700),
            ),
          ],
        ),
      );
    }

    if (isFinished) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
        decoration: BoxDecoration(
          color: AppColors.surfaceMuted,
          borderRadius: BorderRadius.circular(999),
        ),
        child: const Text(
          'انتهت',
          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.slate700),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(
        color: AppColors.emerald50,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        match.kickoffLabel ?? 'قادمة',
        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: AppColors.emerald700),
      ),
    );
  }
}
