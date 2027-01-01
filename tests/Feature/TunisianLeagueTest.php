<?php

namespace Tests\Feature;

use Database\Seeders\TunisianLeagueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TunisianLeagueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TunisianLeagueSeeder::class);
    }

    public function test_home_renders_in_arabic_with_rtl_and_tunisieleague_branding(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('TunisieLeague')
            ->assertSee('الترجي الرياضي التونسي')
            ->assertSee('هدافو البطولة')
            ->assertSee('ركن الأخبار العالميّة')
            ->assertDontSee('English')
            ->assertDontSee('Français');
    }

    public function test_news_results_transfers_and_clubs_pages_load_in_arabic(): void
    {
        $this->get('/news')
            ->assertOk()
            ->assertSee('أخبار الرابطة التونسية');

        $this->get('/news/category/international')
            ->assertOk()
            ->assertSee('دوري أبطال أفريقيا: مواجهات نارية مرتقبة');

        $this->get('/news/tunis-derby-ends-in-thrilling-draw-rades')
            ->assertOk()
            ->assertSee('ديربي العاصمة ينتهي بتعادل مثير');

        $this->get('/results')
            ->assertOk()
            ->assertSee('المباريات والنتائج')
            ->assertSee('النادي الإفريقي');

        $this->get('/tunisian-league-professional-1-scorers')
            ->assertOk()
            ->assertSee('ترتيب هدافي الرابطة المحترفة الأولى')
            ->assertSee('يوسف البلايلي');

        $this->get('/tunisian-league-professional-1-transfers')
            ->assertOk()
            ->assertSee('سوق الانتقالات التونسي')
            ->assertSee('أشرف الجبري');

        $this->get('/tunisian-league-professional-1-clubs')
            ->assertOk()
            ->assertSee('أندية الرابطة المحترفة الأولى');

        $this->get('/clubs/esperance-tunis')
            ->assertOk()
            ->assertSee('الترجي الرياضي التونسي')
            ->assertSee('images/clubs/esperance-tunis.svg', false)
            ->assertSee('الطاقم الفني والإداري')
            ->assertSee('ماهر الكنزاري')
            ->assertSee('قائمة اللاعبين')
            ->assertSee('أمان الله مميش');
    }

    public function test_pages_include_opengraph_and_seo_meta_tags(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:site_name" content="TunisieLeague">', false)
            ->assertSee('<meta property="og:locale" content="ar_TN">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<link rel="canonical"', false);

        $this->get('/news/tunis-derby-ends-in-thrilling-draw-rades')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="article:published_time"', false)
            ->assertSee('<meta property="article:author"', false)
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
            ->assertSee('<link rel="canonical" href="' . route('news.show', ['slug' => 'tunis-derby-ends-in-thrilling-draw-rades']) . '">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"NewsArticle"', false);

        $this->get('/clubs/esperance-tunis')
            ->assertOk()
            ->assertSee('<meta property="og:type" content="profile">', false);

        $derby = \App\Models\LeagueMatch::where('round', 13)->whereNotNull('stats')->firstOrFail();
        $this->get(route('matches.show', $derby))
            ->assertOk()
            ->assertSee('إحصائيات المباراة')
            ->assertSee('الركنيات')
            ->assertSee('يوسف البلايلي');
    }

    public function test_about_privacy_and_terms_pages_load(): void
    {
        $this->get('/about')->assertOk()->assertSee('من نحن');
        $this->get('/privacy')->assertOk()->assertSee('سياسة الخصوصية');
        $this->get('/terms')->assertOk()->assertSee('الشروط والأحكام');
    }

    public function test_home_and_results_show_today_this_week_and_last_round_matches(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('مباريات اليوم')
            ->assertSee('مباريات هذه الجولة')
            ->assertSee('مباريات هذا الاسبوع')
            ->assertSee('مباريات الجولة الماضية');

        $this->get('/results')
            ->assertOk()
            ->assertSee('مباريات اليوم')
            ->assertSee('مباريات هذه الجولة')
            ->assertSee('مباريات هذا الاسبوع')
            ->assertSee('مباريات الجولة الماضية')
            ->assertSee('الجولة 14')
            ->assertSee('الجولة 13');

        $this->get('/results?round=13')
            ->assertOk()
            ->assertDontSee('مباريات اليوم')
            ->assertSee('الجولة 13');

        \App\Models\LeagueMatch::whereDate('kickoff_at', today())
            ->update(['kickoff_at' => now()->addDays(10)]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('مباريات اليوم');

        $this->get('/results')
            ->assertOk()
            ->assertDontSee('مباريات اليوم');
    }

    public function test_dates_are_displayed_in_arabic_month_names(): void
    {
        $article = \App\Models\NewsArticle::published()->firstOrFail();
        $article->update(['published_at' => \Carbon\Carbon::parse('2026-12-23 15:00:00')]);

        $this->get('/news')
            ->assertOk()
            ->assertSee('23 ديسمبر 2026');

        $this->get('/news/' . urlencode($article->slug))
            ->assertOk()
            ->assertSee('23 ديسمبر 2026، 15:00');
    }

    public function test_scorers_page_uses_player_profile_photo_and_links_to_profile(): void
    {
        $player = \App\Models\ClubMember::where('member_type', 'player')->firstOrFail();
        $player->update(['photo_path' => 'members/test-scorer-avatar.webp']);

        \App\Models\LeagueScorer::create([
            'season' => \App\Models\SiteSetting::currentSeason(),
            'club_id' => $player->club_id,
            'player_name' => $player->name,
            'goals' => 25,
            'assists' => 3,
            'penalties' => 1,
            'matches_played' => 14,
            'photo_path' => null,
        ]);

        $this->get('/tunisian-league-professional-1-scorers')
            ->assertOk()
            ->assertSee('storage/members/test-scorer-avatar.webp', false)
            ->assertSee(route('players.show', $player), false);
    }

    public function test_match_links_use_seo_friendly_slug_and_resolve(): void
    {
        $est = \App\Models\Club::where('short_name', 'EST')->firstOrFail();
        $ca = \App\Models\Club::where('short_name', 'CA')->firstOrFail();

        $match = \App\Models\LeagueMatch::create([
            'season' => '2026-2027',
            'round' => 10,
            'home_club_id' => $est->id,
            'away_club_id' => $ca->id,
            'status' => 'scheduled',
            'venue' => ['ar' => 'ملعب حمادي العقربي برادس'],
            'kickoff_at' => now()->addDays(5),
        ]);

        $this->assertSame('EST-vs-CA-round-10-2026-2027', $match->slug);
        $this->assertStringEndsWith('/matches/EST-vs-CA-round-10-2026-2027', route('matches.show', $match));

        $this->get('/matches/EST-vs-CA-round-10-2026-2027')
            ->assertOk()
            ->assertSee(route('matches.show', $match), false);

        $this->get("/matches/{$match->id}")
            ->assertStatus(301)
            ->assertRedirect(route('matches.show', $match));

        $this->get("/matches/{$match->id}/events")
            ->assertStatus(301)
            ->assertRedirect(route('matches.events', $match));

        $duplicate = \App\Models\LeagueMatch::create([
            'season' => '2026-2027',
            'round' => 10,
            'home_club_id' => $est->id,
            'away_club_id' => $ca->id,
            'status' => 'scheduled',
            'venue' => ['ar' => 'ملعب حمادي العقربي برادس'],
            'kickoff_at' => now()->addDays(6),
        ]);

        $this->assertSame('EST-vs-CA-round-10-2026-2027-2', $duplicate->slug);
    }

    public function test_player_links_use_arabic_slug_and_resolve(): void
    {
        $club = \App\Models\Club::firstOrFail();

        $player = \App\Models\ClubMember::create([
            'club_id' => $club->id,
            'name' => 'يوسف المساكني',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'squad_number' => 7,
            'sort_order' => 1,
        ]);

        $this->assertSame('يوسف-المساكني', $player->slug);
        $this->assertSame(url('/players/' . rawurlencode('يوسف-المساكني')), route('players.show', $player));

        $this->get('/players/' . rawurlencode($player->slug))
            ->assertOk()
            ->assertSee('يوسف المساكني');

        $this->get("/players/{$player->id}")
            ->assertStatus(301)
            ->assertRedirect(route('players.show', $player));

        $duplicate = \App\Models\ClubMember::create([
            'club_id' => $club->id,
            'name' => 'يوسف المساكني',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'squad_number' => 17,
            'sort_order' => 2,
        ]);

        $this->assertSame('يوسف-المساكني-2', $duplicate->slug);
    }

    public function test_standings_apply_ftf_article_22_head_to_head_tiebreakers(): void
    {
        $season = '2099-2100';

        $est = \App\Models\Club::where('short_name', 'EST')->firstOrFail();
        $ca = \App\Models\Club::where('short_name', 'CA')->firstOrFail();
        $ess = \App\Models\Club::where('short_name', 'ESS')->firstOrFail();
        $css = \App\Models\Club::where('short_name', 'CSS')->firstOrFail();

        // EST beats CA 1-0 (EST +3 pts, CA 0 pts H2H)
        \App\Models\LeagueMatch::create([
            'season' => $season,
            'round' => 1,
            'home_club_id' => $est->id,
            'away_club_id' => $ca->id,
            'home_score' => 1,
            'away_score' => 0,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subDays(10),
        ]);

        // EST loses to ESS 0-3 (EST overall GD = -2, pts = 3)
        \App\Models\LeagueMatch::create([
            'season' => $season,
            'round' => 2,
            'home_club_id' => $ess->id,
            'away_club_id' => $est->id,
            'home_score' => 3,
            'away_score' => 0,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب سوسة'],
            'kickoff_at' => now()->subDays(5),
        ]);

        // CA beats CSS 5-0 (CA overall GD = +4, pts = 3)
        \App\Models\LeagueMatch::create([
            'season' => $season,
            'round' => 2,
            'home_club_id' => $ca->id,
            'away_club_id' => $css->id,
            'home_score' => 5,
            'away_score' => 0,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subDays(4),
        ]);

        // EST, CA, and ESS all have 3 points:
        // H2H mini-table among {EST, CA, ESS}:
        // - ESS: 3 pts, H2H GD +3 (beat EST 3-0, hasn't played CA yet)
        // - EST: 3 pts, H2H GD -2 (beat CA 1-0, lost to ESS 0-3)
        // - CA:  0 pts, H2H GD -1 (lost to EST 0-1)
        // Even though CA has overall GD +4 and EST has overall GD -2, EST MUST rank ahead of CA!
        $table = app(\App\Services\StandingsService::class)->getTable($season);
        $topThreeIds = $table->take(3)->pluck('club.id')->all();

        $this->assertSame([$ess->id, $est->id, $ca->id], $topThreeIds);
    }

    public function test_id_urls_for_news_and_clubs_redirect_to_slugs(): void
    {
        $club = \App\Models\Club::firstOrFail();

        $this->get("/clubs/{$club->id}")
            ->assertStatus(301)
            ->assertRedirect(route('clubs.show', ['slug' => $club->slug]));

        $article = \App\Models\NewsArticle::published()->firstOrFail();

        $this->get("/news/{$article->id}")
            ->assertStatus(301)
            ->assertRedirect(route('news.show', ['slug' => $article->slug]));
    }

    public function test_club_page_paginates_matches_with_load_more_endpoint(): void
    {
        $clubs = \App\Models\Club::take(2)->get();
        $club = $clubs[0];
        $opponent = $clubs[1];

        for ($round = 100; $round < 108; $round++) {
            \App\Models\LeagueMatch::create([
                'season' => '2025-2026',
                'round' => $round,
                'home_club_id' => $club->id,
                'away_club_id' => $opponent->id,
                'status' => 'scheduled',
                'venue' => ['ar' => 'ملعب رادس'],
                'kickoff_at' => now()->addDays($round),
            ]);
        }

        $this->get(route('clubs.show', ['slug' => $club->slug]))
            ->assertOk()
            ->assertSee('club-matches-load-more', false)
            ->assertSee('عرض المزيد من الجولات');

        $response = $this->getJson(route('clubs.show', ['slug' => $club->slug, 'page' => 2]))
            ->assertOk()
            ->assertJsonStructure(['html', 'next_page_url', 'has_more']);

        $this->assertNotEmpty($response->json('html'));
    }

    public function test_standings_has_separate_page_and_rounds_link_to_round_matches_page(): void
    {
        $this->get('/tunisian-league-professional-1-standing')
            ->assertOk()
            ->assertSee('جدول الترتيب');

        $this->get('/standings')
            ->assertStatus(301)
            ->assertRedirect('/tunisian-league-professional-1-standing');

        $this->get('/Tunisian-League-Professional-1-standing')
            ->assertStatus(301)
            ->assertRedirect('/tunisian-league-professional-1-standing');

        $this->get('/scorers')
            ->assertStatus(301)
            ->assertRedirect('/tunisian-league-professional-1-scorers');

        $this->get('/transfers')
            ->assertStatus(301)
            ->assertRedirect('/tunisian-league-professional-1-transfers');

        $this->get('/clubs')
            ->assertStatus(301)
            ->assertRedirect('/tunisian-league-professional-1-clubs');

        $this->get('/results')
            ->assertOk()
            ->assertSee(route('standings.index'), false);

        $match = \App\Models\LeagueMatch::firstOrFail();

        $roundUrl = route('rounds.show', ['round' => $match->round, 'season' => $match->season]);
        $this->assertStringEndsWith("/tunisia-league-round-{$match->round}-{$match->season}", $roundUrl);

        $this->get($roundUrl)
            ->assertOk()
            ->assertSee("مباريات ونتائج الجولة {$match->round}");

        $this->get("/rounds/{$match->round}")
            ->assertStatus(301)
            ->assertRedirect(route('rounds.show', ['round' => $match->round, 'season' => \App\Models\SiteSetting::currentSeason()]));

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee($roundUrl, false);
    }

    public function test_upcoming_matches_are_shown_before_finished_matches(): void
    {
        $clubs = \App\Models\Club::take(2)->get();
        $club = $clubs[0];
        $opponent = $clubs[1];

        \App\Models\LeagueMatch::create([
            'season' => '2025-2026',
            'round' => 50,
            'home_club_id' => $club->id,
            'away_club_id' => $opponent->id,
            'home_score' => 2,
            'away_score' => 0,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subDays(2),
        ]);

        \App\Models\LeagueMatch::create([
            'season' => '2025-2026',
            'round' => 50,
            'home_club_id' => $opponent->id,
            'away_club_id' => $club->id,
            'status' => 'scheduled',
            'venue' => ['ar' => 'ملعب المنزه'],
            'kickoff_at' => now()->addDays(2),
        ]);

        $this->get(route('rounds.show', ['round' => 50, 'season' => '2025-2026']))
            ->assertOk()
            ->assertSeeInOrder(['ملعب المنزه', 'ملعب رادس']);
    }

    public function test_dynamic_sitemap_returns_valid_xml_with_public_urls(): void
    {
        $club = \App\Models\Club::firstOrFail();
        $article = \App\Models\NewsArticle::published()->firstOrFail();
        $match = \App\Models\LeagueMatch::firstOrFail();

        $draft = \App\Models\NewsArticle::create([
            'slug' => 'draft-secret-article',
            'category' => 'club_news',
            'status' => 'draft',
            'author_name' => 'Admin',
            'published_at' => now(),
            'title' => ['ar' => 'مسودة سرية'],
            'excerpt' => ['ar' => 'مقتطف'],
            'body' => ['ar' => '<p>نص</p>'],
        ]);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee(route('home'), false)
            ->assertSee(route('standings.index'), false)
            ->assertSee(route('clubs.show', ['slug' => $club->slug]), false)
            ->assertSee(route('news.show', ['slug' => $article->slug]), false)
            ->assertSee(route('rounds.show', ['round' => $match->round, 'season' => $match->season]), false)
            ->assertSee(route('matches.show', $match), false)
            ->assertDontSee($draft->slug, false);

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
    }

    public function test_seo_best_practices_across_public_pages_and_robots(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Sitemap: https://tunisieleague.tn/sitemap.xml', (string) $robots);
        $this->assertStringContainsString('Disallow: /admin', (string) $robots);

        // Home has WebSite + SportsOrganization JSON-LD
        $this->get('/')
            ->assertOk()
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"SportsOrganization"', false);

        // News search results are noindex, follow
        $this->get('/news?q=test')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        // Match detail page has H1 + complete SportsEvent + BreadcrumbList JSON-LD
        $match = \App\Models\LeagueMatch::firstOrFail();
        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('<h1 ', false)
            ->assertSee('"@type":"SportsEvent"', false)
            ->assertSee('"endDate":', false)
            ->assertSee('"performer":', false)
            ->assertSee('"offers":', false)
            ->assertSee('"image":', false)
            ->assertSee('"description":', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        // Club detail page has SportsTeam JSON-LD
        $club = \App\Models\Club::firstOrFail();
        $this->get(route('clubs.show', ['slug' => $club->slug]))
            ->assertOk()
            ->assertSee('"@type":"SportsTeam"', false);

        // Player detail page has Person JSON-LD
        $player = \App\Models\ClubMember::where('member_type', 'player')->firstOrFail();
        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertSee('"@type":"Person"', false);

        // Admin login has noindex, nofollow
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_scorers_club_and_news_category_use_clean_seo_urls_with_301_redirects(): void
    {
        $club = \App\Models\Club::firstOrFail();

        // Query param ?club=slug and ?club=SHORT_NAME both 301-redirect to clean slug URL
        $this->get('/tunisian-league-professional-1-scorers?club=' . $club->slug)
            ->assertRedirect(route('scorers.index', ['club' => $club->slug]))
            ->assertStatus(301);

        $this->get('/tunisian-league-professional-1-scorers?club=' . strtoupper($club->short_name))
            ->assertRedirect(route('scorers.index', ['club' => $club->slug]))
            ->assertStatus(301);

        $this->get(route('scorers.index', ['club' => $club->slug]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="' . route('scorers.index', ['club' => $club->slug]) . '">', false);

        // Query param ?category=club_news 301-redirects to /news/category/club-news
        $this->get('/news?category=club_news')
            ->assertRedirect(route('news.category', ['categorySlug' => 'club-news']))
            ->assertStatus(301);

        $this->get(route('news.category', ['categorySlug' => 'club-news']))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="' . route('news.category', ['categorySlug' => 'club-news']) . '">', false);

        // Sitemap includes clean category & club scorer URLs
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('news.category', ['categorySlug' => 'club-news']), false)
            ->assertSee(route('scorers.index', ['club' => $club->slug]), false);
    }

    public function test_results_filter_urls_use_noindex_nofollow_and_301_redirect_empty_params(): void
    {
        $this->get('/results')
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('rel="nofollow"', false);

        $this->get('/results?round=7&status=scheduled')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get('/results?round=')
            ->assertStatus(301)
            ->assertRedirect(route('results.index'));

        $this->get('/results?status=all')
            ->assertStatus(301)
            ->assertRedirect(route('results.index'));

        $this->get('/results?round=&status=scheduled')
            ->assertStatus(301)
            ->assertRedirect(route('results.index', ['status' => 'scheduled']));

        $this->get(route('competitions.show', ['competitionSlug' => 'tunisian-ligue-1']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow">', false);

        $this->get(route('competitions.show', ['competitionSlug' => 'tunisian-ligue-1', 'round' => 1]))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }
}
