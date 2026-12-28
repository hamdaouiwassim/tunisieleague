class Club {
  final int id;
  final String slug;
  final String shortName;
  final String name;
  final String city;
  final String stadium;
  final int? foundedYear;
  final int titlesCount;
  final String? primaryColor;
  final String? secondaryColor;
  final String? logoUrl;

  Club({
    required this.id,
    required this.slug,
    required this.shortName,
    required this.name,
    required this.city,
    required this.stadium,
    this.foundedYear,
    this.titlesCount = 0,
    this.primaryColor,
    this.secondaryColor,
    this.logoUrl,
  });

  factory Club.fromJson(Map<String, dynamic> json) => Club(
        id: json['id'] ?? 0,
        slug: json['slug'] ?? '',
        shortName: json['short_name'] ?? '',
        name: json['name'] ?? '',
        city: json['city'] ?? '',
        stadium: json['stadium'] ?? '',
        foundedYear: json['founded_year'],
        titlesCount: json['titles_count'] ?? 0,
        primaryColor: json['primary_color'],
        secondaryColor: json['secondary_color'],
        logoUrl: json['logo_url'],
      );
}

class NewsArticle {
  final int id;
  final String slug;
  final String category;
  final String title;
  final String excerpt;
  final String authorName;
  final int readingMinutes;
  final bool isFeatured;
  final String? thumbnailUrl;
  final String? publishedLabel;
  final String? bodyHtml;
  final String? bodyText;
  final Club? club;

  NewsArticle({
    required this.id,
    required this.slug,
    required this.category,
    required this.title,
    required this.excerpt,
    required this.authorName,
    required this.readingMinutes,
    this.isFeatured = false,
    this.thumbnailUrl,
    this.publishedLabel,
    this.bodyHtml,
    this.bodyText,
    this.club,
  });

  factory NewsArticle.fromJson(Map<String, dynamic> json) => NewsArticle(
        id: json['id'] ?? 0,
        slug: json['slug'] ?? '',
        category: json['category'] ?? 'club_news',
        title: json['title'] ?? '',
        excerpt: json['excerpt'] ?? '',
        authorName: json['author_name'] ?? '',
        readingMinutes: json['reading_minutes'] ?? 1,
        isFeatured: json['is_featured'] ?? false,
        thumbnailUrl: json['thumbnail_url'],
        publishedLabel: json['published_label'],
        bodyHtml: json['body_html'],
        bodyText: json['body_text'],
        club: json['club'] != null ? Club.fromJson(json['club']) : null,
      );
}

class MatchScorerItem {
  final String player;
  final dynamic minute;
  final String team;

  MatchScorerItem({required this.player, this.minute, required this.team});

  factory MatchScorerItem.fromJson(Map<String, dynamic> json) => MatchScorerItem(
        player: json['player'] ?? '',
        minute: json['minute'],
        team: json['team'] ?? 'home',
      );
}

class LeagueMatch {
  final int id;
  final String slug;
  final String competition;
  final String? competitionLabel;
  final String season;
  final int round;
  final String status;
  final String? matchPhase;
  final int? currentMinute;
  final DateTime? periodStartedAt;
  final int firstHalfAddedTime;
  final int addedTime;
  final bool autoFinish;
  final Duration serverOffset;
  final int? homeScore;
  final int? awayScore;
  final String venue;
  final String? kickoffLabel;
  final Club? homeClub;
  final Club? awayClub;
  final List<MatchScorerItem> scorers;
  final String? manOfTheMatch;

  LeagueMatch({
    required this.id,
    required this.slug,
    this.competition = 'ligue_1',
    this.competitionLabel,
    required this.season,
    required this.round,
    required this.status,
    this.matchPhase,
    this.currentMinute,
    this.periodStartedAt,
    this.firstHalfAddedTime = 0,
    this.addedTime = 0,
    this.autoFinish = false,
    this.serverOffset = Duration.zero,
    this.homeScore,
    this.awayScore,
    required this.venue,
    this.kickoffLabel,
    this.homeClub,
    this.awayClub,
    this.scorers = const [],
    this.manOfTheMatch,
  });

  factory LeagueMatch.fromJson(Map<String, dynamic> json) {
    DateTime? parsedStartedAt;
    if (json['period_started_at'] is String && (json['period_started_at'] as String).isNotEmpty) {
      parsedStartedAt = DateTime.tryParse(json['period_started_at'])?.toUtc();
    }
    var offset = Duration.zero;
    if (json['server_now'] is String && (json['server_now'] as String).isNotEmpty) {
      final serverNow = DateTime.tryParse(json['server_now'])?.toUtc();
      if (serverNow != null) {
        offset = serverNow.difference(DateTime.now().toUtc());
      }
    }
    return LeagueMatch(
      id: json['id'] ?? 0,
      slug: json['slug'] ?? '',
      competition: json['competition'] ?? 'ligue_1',
      competitionLabel: json['competition_label'],
      season: json['season'] ?? '',
      round: json['round'] ?? 1,
      status: json['status'] ?? 'scheduled',
      matchPhase: json['match_phase'],
      currentMinute: json['current_minute'],
      periodStartedAt: parsedStartedAt,
      firstHalfAddedTime: (json['first_half_added_time'] as num?)?.toInt() ?? 0,
      addedTime: (json['added_time'] as num?)?.toInt() ?? 0,
      autoFinish: json['auto_finish'] == true,
      serverOffset: offset,
      homeScore: json['home_score'],
      awayScore: json['away_score'],
      venue: json['venue'] ?? '',
      kickoffLabel: json['kickoff_label'],
      homeClub: json['home_club'] != null ? Club.fromJson(json['home_club']) : null,
      awayClub: json['away_club'] != null ? Club.fromJson(json['away_club']) : null,
      scorers: (json['scorers'] as List<dynamic>? ?? [])
          .map((e) => MatchScorerItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      manOfTheMatch: json['man_of_the_match'],
    );
  }

  String liveClockLabel({bool showSeconds = false}) {
    if (status == 'finished') return 'انتهت';
    if (matchPhase == 'halftime') return "استراحة (45')";

    if (periodStartedAt != null) {
      final serverNow = DateTime.now().toUtc().add(serverOffset);
      final elapsedSec = serverNow.difference(periodStartedAt!).inSeconds.clamp(0, 86400);
      final baseMinute = matchPhase == 'second_half' ? 46 : 1;
      final minute = baseMinute + (elapsedSec ~/ 60);
      final sec = (elapsedSec % 60).toString().padLeft(2, '0');

      if (matchPhase == 'second_half' && autoFinish && minute >= 90 + addedTime) {
        return 'انتهت';
      }

      String minuteDisplay = "$minute'";
      if (matchPhase != 'second_half' && minute > 45 && firstHalfAddedTime > 0) {
        minuteDisplay = "45+${minute - 45}'";
      } else if (matchPhase == 'second_half' && minute > 90 && addedTime > 0) {
        minuteDisplay = "90+${minute - 90}'";
      }

      if (showSeconds) {
        return "$minuteDisplay (${(minute - 1).toString().padLeft(2, '0')}:$sec)";
      }
      return matchPhase == 'second_half' ? 'الشوط الثاني $minuteDisplay' : 'الشوط الأول $minuteDisplay';
    }

    final fallbackMin = currentMinute ?? (matchPhase == 'second_half' ? 46 : 1);
    return matchPhase == 'second_half' ? "الشوط الثاني $fallbackMin'" : "الشوط الأول $fallbackMin'";
  }
}

class StandingRow {
  final int position;
  final int played;
  final int won;
  final int drawn;
  final int lost;
  final int gf;
  final int ga;
  final int gd;
  final int points;
  final List<String> form;
  final bool isLive;
  final Club club;

  StandingRow({
    required this.position,
    required this.played,
    required this.won,
    required this.drawn,
    required this.lost,
    required this.gf,
    required this.ga,
    required this.gd,
    required this.points,
    required this.form,
    this.isLive = false,
    required this.club,
  });

  factory StandingRow.fromJson(Map<String, dynamic> json) => StandingRow(
        position: json['position'] ?? 0,
        played: json['played'] ?? 0,
        won: json['won'] ?? 0,
        drawn: json['drawn'] ?? 0,
        lost: json['lost'] ?? 0,
        gf: json['gf'] ?? 0,
        ga: json['ga'] ?? 0,
        gd: json['gd'] ?? 0,
        points: json['points'] ?? 0,
        form: (json['form'] as List<dynamic>? ?? []).map((e) => e.toString()).toList(),
        isLive: json['is_live'] == true,
        club: Club.fromJson(json['club'] as Map<String, dynamic>),
      );
}

class ScorerItem {
  final int id;
  final String playerName;
  final String? playerSlug;
  final int goals;
  final int assists;
  final int matchesPlayed;
  final String? photoUrl;
  final Club? club;

  ScorerItem({
    required this.id,
    required this.playerName,
    this.playerSlug,
    required this.goals,
    required this.assists,
    required this.matchesPlayed,
    this.photoUrl,
    this.club,
  });

  factory ScorerItem.fromJson(Map<String, dynamic> json) => ScorerItem(
        id: json['id'] ?? 0,
        playerName: json['player_name'] ?? '',
        playerSlug: json['player_slug'],
        goals: json['goals'] ?? 0,
        assists: json['assists'] ?? 0,
        matchesPlayed: json['matches_played'] ?? 0,
        photoUrl: json['photo_url'],
        club: json['club'] != null ? Club.fromJson(json['club']) : null,
      );
}

class TransferItem {
  final int id;
  final String playerName;
  final String fromClub;
  final String toClub;
  final String fee;
  final String status;
  final String? announcedAt;

  TransferItem({
    required this.id,
    required this.playerName,
    required this.fromClub,
    required this.toClub,
    required this.fee,
    required this.status,
    this.announcedAt,
  });

  factory TransferItem.fromJson(Map<String, dynamic> json) => TransferItem(
        id: json['id'] ?? 0,
        playerName: json['player_name'] ?? '',
        fromClub: json['from_club'] ?? '',
        toClub: json['to_club'] ?? '',
        fee: json['fee'] ?? '',
        status: json['status'] ?? 'official',
        announcedAt: json['announced_at'],
      );
}

class ClubMemberItem {
  final int id;
  final String? slug;
  final String name;
  final String role;
  final String? roleEn;
  final int? squadNumber;
  final String? nationality;
  final String? photoUrl;

  ClubMemberItem({
    required this.id,
    this.slug,
    required this.name,
    required this.role,
    this.roleEn,
    this.squadNumber,
    this.nationality,
    this.photoUrl,
  });

  String get displayRole => (roleEn != null && roleEn!.isNotEmpty) ? '$role ($roleEn)' : role;

  factory ClubMemberItem.fromJson(Map<String, dynamic> json) => ClubMemberItem(
        id: json['id'] ?? 0,
        slug: json['slug'],
        name: json['name'] ?? '',
        role: json['role'] ?? '',
        roleEn: json['role_en'],
        squadNumber: json['squad_number'],
        nationality: json['nationality'],
        photoUrl: json['photo_url'],
      );
}
