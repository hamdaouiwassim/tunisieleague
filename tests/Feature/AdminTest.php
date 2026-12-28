<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\LeagueScorer;
use App\Models\MatchEvent;
use App\Models\NewsArticle;
use App\Models\Transfer;
use App\Models\User;
use Database\Seeders\TunisianLeagueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TunisianLeagueSeeder::class);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_non_admin_user_is_forbidden(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_login_and_access_dashboard(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@tunisieleague.tn',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->get('/admin')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('TunisieLeague')
            ->assertSee('لوحة التحكم')
            ->assertSee('إدارة الكل');
    }

    public function test_admin_can_crud_clubs_news_matches_and_transfers(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // Create Club
        $this->post('/admin/clubs', [
            'short_name' => 'USM',
            'name' => ['ar' => 'نادي تجريبي'],
            'city' => ['ar' => 'تونس'],
            'stadium' => ['ar' => 'ملعب تجريبي'],
            'primary_color' => '#111111',
            'secondary_color' => '#FFFFFF',
            'founded_year' => 2000,
            'titles_count' => 1,
        ])->assertRedirect('/admin/clubs');

        $club = Club::where('short_name', 'USM')->firstOrFail();
        $this->assertDatabaseHas('clubs', ['id' => $club->id, 'short_name' => 'USM']);

        // Create News
        $this->post('/admin/news', [
            'category' => 'club_news',
            'club_id' => $club->id,
            'author_name' => 'Admin',
            'reading_minutes' => 2,
            'published_at' => now()->format('Y-m-d\TH:i'),
            'title' => ['ar' => 'خبر تجريبي'],
            'excerpt' => ['ar' => 'مقتطف تجريبي'],
            'body' => ['ar' => 'محتوى الخبر التجريبي'],
        ])->assertRedirect('/admin/news');

        $article = NewsArticle::where('club_id', $club->id)->firstOrFail();
        $this->assertDatabaseHas('news_articles', ['id' => $article->id]);

        // Update & Delete Match
        $otherClub = Club::where('short_name', 'EST')->firstOrFail();
        $this->post('/admin/matches', [
            'season' => '2025-2026',
            'round' => 16,
            'home_club_id' => $club->id,
            'away_club_id' => $otherClub->id,
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 1,
            'kickoff_at' => now()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        $match = LeagueMatch::where('round', 16)->where('home_club_id', $club->id)->firstOrFail();
        $this->assertEquals(2, $match->home_score);

        // Create Transfer
        $this->post('/admin/transfers', [
            'player_name' => ['ar' => 'لاعب تجريبي'],
            'position' => 'MF',
            'from_club_id' => $otherClub->id,
            'to_club_id' => $club->id,
            'transfer_type' => 'permanent',
            'status' => 'official',
            'fee_display' => ['ar' => 'انتقال حر'],
            'summary' => ['ar' => 'ملخص الصفقة'],
            'announced_at' => now()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/transfers');

        $transfer = Transfer::where('to_club_id', $club->id)->firstOrFail();
        $this->assertDatabaseHas('transfers', ['id' => $transfer->id]);

        // Cleanup via DELETE endpoints
        $this->delete("/admin/transfers/{$transfer->id}")->assertRedirect('/admin/transfers');
        $this->delete("/admin/matches/{$match->id}")->assertRedirect('/admin/matches');
        $this->delete("/admin/news/{$article->id}")->assertRedirect('/admin/news');
        $this->delete("/admin/clubs/{$club->id}")->assertRedirect('/admin/clubs');

        $this->assertDatabaseMissing('clubs', ['id' => $club->id]);
    }

    public function test_admin_news_form_has_wysiwyg_editor_and_sanitizes_html(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/news/create')
            ->assertOk()
            ->assertSee('data-wysiwyg-editor', false);

        $this->post('/admin/news', [
            'category' => 'analysis',
            'author_name' => 'Admin',
            'reading_minutes' => 4,
            'published_at' => now()->format('Y-m-d\TH:i'),
            'slug' => 'wysiwyg-test-article',
            'title' => ['ar' => 'مقال بالمحرر المرئي'],
            'excerpt' => ['ar' => 'ملخص المقال'],
            'body' => ['ar' => '<p>فقرة <strong>مهمة</strong></p><table><thead><tr><th>الفريق</th><th>النقاط</th></tr></thead><tbody><tr><td>الترجي</td><td>30</td></tr></tbody></table><script>alert(1)</script>'],
        ])->assertRedirect('/admin/news');

        $article = NewsArticle::where('slug', 'wysiwyg-test-article')->firstOrFail();
        $this->assertStringContainsString('<p>فقرة <strong>مهمة</strong></p>', $article->body['ar']);
        $this->assertStringContainsString('<table><thead><tr><th>الفريق</th><th>النقاط</th></tr></thead><tbody><tr><td>الترجي</td><td>30</td></tr></tbody></table>', $article->body['ar']);
        $this->assertStringNotContainsString('<script>', $article->body['ar']);

        $this->get('/news/wysiwyg-test-article')
            ->assertOk()
            ->assertSee('<p>فقرة <strong>مهمة</strong></p>', false)
            ->assertSee('<table><thead><tr><th>الفريق</th><th>النقاط</th></tr></thead>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_admin_news_supports_published_draft_status_word_count_and_auto_reading_time(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/news/create')
            ->assertOk()
            ->assertSee('data-word-count', false)
            ->assertSee('data-reading-time', false)
            ->assertSee('data-reading-minutes-input', false)
            ->assertSee('value="published"', false)
            ->assertSee('value="draft"', false);

        $bodyWords = implode(' ', array_fill(0, 450, 'كلمة'));

        $this->post('/admin/news', [
            'category' => 'analysis',
            'status' => 'draft',
            'author_name' => 'Admin',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'slug' => 'draft-auto-time-article',
            'title' => ['ar' => 'مقال مسودة للاختبار'],
            'excerpt' => ['ar' => 'مقتطف مسودة'],
            'body' => ['ar' => "<p>{$bodyWords}</p>"],
        ])->assertRedirect('/admin/news');

        $draft = NewsArticle::where('slug', 'draft-auto-time-article')->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->assertSame(3, $draft->reading_minutes);

        // Draft is visible in admin list but hidden from public pages
        $this->get('/admin/news')
            ->assertOk()
            ->assertSee('مقال مسودة للاختبار')
            ->assertSee('مسودة')
            ->assertSee(route('news.show', ['slug' => 'draft-auto-time-article']), false);

        $this->get('/news')->assertOk()->assertDontSee('مقال مسودة للاختبار');

        // Admin can preview unpublished draft article
        $this->get('/news/draft-auto-time-article')
            ->assertOk()
            ->assertSee('معاينة مسودة')
            ->assertSee('مقال مسودة للاختبار');

        // Guests cannot access unpublished draft article
        auth()->logout();
        $this->get('/news/draft-auto-time-article')->assertNotFound();
        $this->actingAs($admin);

        // Publishing makes it visible publicly
        $this->put("/admin/news/{$draft->id}", [
            'category' => 'analysis',
            'status' => 'published',
            'author_name' => 'Admin',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'slug' => 'draft-auto-time-article',
            'title' => ['ar' => 'مقال مسودة للاختبار'],
            'excerpt' => ['ar' => 'مقتطف مسودة'],
            'body' => ['ar' => "<p>{$bodyWords}</p>"],
        ])->assertRedirect('/admin/news');

        $this->assertSame('published', $draft->fresh()->status);
        $this->get('/news')->assertOk()->assertSee('مقال مسودة للاختبار');
        $this->get('/news/draft-auto-time-article')->assertOk()->assertSee('3 د قراءة');
    }

    public function test_admin_news_generates_arabic_slug_and_article_has_social_share_links(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->post('/admin/news', [
            'category' => 'club_news',
            'status' => 'published',
            'author_name' => 'Admin',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'title' => ['ar' => 'انتصار كبير للترجي في رادس'],
            'excerpt' => ['ar' => 'ملخص المباراة'],
            'body' => ['ar' => '<p>حقق الترجي فوزاً مهماً.</p>'],
        ])->assertRedirect('/admin/news');

        $article = NewsArticle::where('slug', 'انتصار-كبير-للترجي-في-رادس')->firstOrFail();

        $this->get('/news/' . urlencode($article->slug))
            ->assertOk()
            ->assertSee('مشاركة المقال')
            ->assertSee('facebook.com/sharer/sharer.php', false)
            ->assertSee('twitter.com/intent/tweet', false)
            ->assertSee('wa.me/', false)
            ->assertSee('t.me/share/url', false)
            ->assertSee('linkedin.com/sharing/share-offsite', false)
            ->assertSee('data-copy-link', false);

        // Updating the title regenerates the slug automatically
        $this->put("/admin/news/{$article->id}", [
            'slug' => $article->slug,
            'category' => 'club_news',
            'status' => 'published',
            'author_name' => 'Admin',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'title' => ['ar' => 'تعادل مثير في ديربي العاصمة'],
            'excerpt' => ['ar' => 'ملخص المباراة'],
            'body' => ['ar' => '<p>حقق الترجي فوزاً مهماً.</p>'],
        ])->assertRedirect('/admin/news');

        $this->assertSame('تعادل-مثير-في-ديربي-العاصمة', $article->fresh()->slug);
    }

    public function test_admin_sees_edit_button_on_public_articles_while_guests_do_not(): void
    {
        $article = NewsArticle::published()->firstOrFail();
        $editUrl = route('admin.news.edit', $article);

        $this->get('/')->assertOk()->assertDontSee($editUrl, false);
        $this->get('/news')->assertOk()->assertDontSee($editUrl, false);
        $this->get('/news/' . urlencode($article->slug))->assertOk()->assertDontSee($editUrl, false);

        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/')->assertOk()->assertSee($editUrl, false);
        $this->get('/news')->assertOk()->assertSee($editUrl, false);
        $this->get('/news/' . urlencode($article->slug))->assertOk()->assertSee($editUrl, false);
    }

    public function test_admin_sees_edit_buttons_on_matches_results_clubs_players_transfers_and_scorers(): void
    {
        $match = LeagueMatch::firstOrFail();
        $club = Club::firstOrFail();
        $player = ClubMember::where('member_type', 'player')->firstOrFail();
        $transfer = Transfer::firstOrFail();
        $scorer = LeagueScorer::firstOrFail();

        $matchEditUrl = route('admin.matches.edit', $match);
        $standingsEditUrl = route('admin.standings.edit');
        $clubEditUrl = route('admin.clubs.edit', $club);
        $playerEditUrl = route('admin.members.edit', $player);
        $transferEditUrl = route('admin.transfers.edit', $transfer);
        $scorerEditUrl = route('admin.scorers.edit', $scorer);

        // Guests must not see admin edit links
        $this->get(route('standings.index'))->assertOk()->assertDontSee($standingsEditUrl, false);
        $this->get(route('matches.show', $match))->assertOk()->assertDontSee($matchEditUrl, false);
        $this->get(route('clubs.index'))->assertOk()->assertDontSee($clubEditUrl, false);
        $this->get("/clubs/{$club->slug}")->assertOk()->assertDontSee($clubEditUrl, false);
        $this->get(route('players.show', $player))->assertOk()->assertDontSee($playerEditUrl, false);
        $this->get(route('transfers.index'))->assertOk()->assertDontSee($transferEditUrl, false);
        $this->get(route('scorers.index'))->assertOk()->assertDontSee($scorerEditUrl, false);

        // Logged-in admin sees all edit links
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('standings.index'))->assertOk()->assertSee($standingsEditUrl, false);
        $this->get(route('matches.show', $match))->assertOk()->assertSee($matchEditUrl, false);
        $this->get(route('clubs.index'))->assertOk()->assertSee($clubEditUrl, false);
        $this->get("/clubs/{$club->slug}")->assertOk()->assertSee($clubEditUrl, false);
        $this->get(route('players.show', $player))->assertOk()->assertSee($playerEditUrl, false);
        $this->get(route('transfers.index'))->assertOk()->assertSee($transferEditUrl, false);
        $this->get(route('scorers.index'))->assertOk()->assertSee($scorerEditUrl, false);
    }

    public function test_scorer_and_match_best_player_forms_fetch_players_from_database(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $player = ClubMember::where('member_type', 'player')->firstOrFail();
        $scorerForPlayersClub = LeagueScorer::create([
            'season' => '2025-2026',
            'club_id' => $player->club_id,
            'player_name' => $player->name,
            'goals' => 5,
            'assists' => 2,
            'penalties' => 0,
            'matches_played' => 10,
        ]);
        $match = LeagueMatch::where('home_club_id', $player->club_id)
            ->orWhere('away_club_id', $player->club_id)
            ->firstOrFail();

        $this->get('/admin/scorers/create')
            ->assertOk()
            ->assertSee('id="scorer-player-select"', false)
            ->assertSee(json_encode($player->name), false);

        $this->get("/admin/scorers/{$scorerForPlayersClub->id}/edit")
            ->assertOk()
            ->assertSee('id="scorer-player-select"', false)
            ->assertSee($player->name);

        $this->get("/admin/matches/{$match->id}/edit")
            ->assertOk()
            ->assertSee('id="motm-player-select"', false)
            ->assertSee($player->name);
    }

    public function test_admin_can_upload_and_delete_news_thumbnail(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $file = UploadedFile::fake()->image('derby.jpg', 800, 450);

        $this->post('/admin/news', [
            'category' => 'match_report',
            'author_name' => 'Admin',
            'reading_minutes' => 3,
            'published_at' => now()->format('Y-m-d\TH:i'),
            'slug' => 'thumbnail-test-article',
            'title' => ['ar' => 'مقال مع صورة مصغرة'],
            'excerpt' => ['ar' => 'ملخص'],
            'body' => ['ar' => '<p>محتوى</p>'],
            'thumbnail' => $file,
        ])->assertRedirect('/admin/news');

        $article = NewsArticle::where('slug', 'thumbnail-test-article')->firstOrFail();
        $this->assertNotNull($article->thumbnail_path);
        $this->assertStringEndsWith('.webp', $article->thumbnail_path);
        Storage::disk('public')->assertExists($article->thumbnail_path);
        $this->assertSame('WEBP', substr(Storage::disk('public')->get($article->thumbnail_path), 8, 4));

        $this->get('/news/thumbnail-test-article')
            ->assertOk()
            ->assertSee($article->thumbnailUrl(), false);

        $path = $article->thumbnail_path;
        $this->delete("/admin/news/{$article->id}")->assertRedirect('/admin/news');
        Storage::disk('public')->assertMissing($path);
    }

    public function test_admin_can_compress_existing_news_thumbnails(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is not available.');
        }

        Storage::fake('public');
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $rawFile = UploadedFile::fake()->image('legacy-large.png', 2000, 1400);
        $oldPath = $rawFile->store('thumbnails', 'public');

        $article = NewsArticle::create([
            'slug' => 'legacy-thumbnail-article',
            'category' => 'club_news',
            'status' => 'published',
            'author_name' => 'Admin',
            'reading_minutes' => 2,
            'published_at' => now(),
            'title' => ['ar' => 'مقال بصورة قديمة'],
            'excerpt' => ['ar' => 'ملخص'],
            'body' => ['ar' => '<p>نص</p>'],
            'thumbnail_path' => $oldPath,
        ]);

        $this->get('/admin/news')
            ->assertOk()
            ->assertSee(route('admin.news.compress-thumbnails'), false);

        $this->post(route('admin.news.compress-thumbnails'))
            ->assertRedirect('/admin/news')
            ->assertSessionHas('success');

        $article->refresh();
        $this->assertStringEndsWith('.webp', $article->thumbnail_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($article->thumbnail_path);
        $this->assertLessThanOrEqual(102400, Storage::disk('public')->size($article->thumbnail_path));
    }

    public function test_admin_can_compress_existing_club_member_and_scorer_images(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is not available.');
        }

        Storage::fake('public');
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $club = Club::firstOrFail();
        $oldLogo = UploadedFile::fake()->image('club-logo.png', 1200, 1200)->store('clubs', 'public');
        $club->update(['logo_path' => $oldLogo]);

        $member = ClubMember::create([
            'club_id' => $club->id,
            'name' => 'لاعب بصورة قديمة',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'sort_order' => 1,
            'photo_path' => UploadedFile::fake()->image('member.png', 1400, 1400)->store('members', 'public'),
        ]);
        $oldMemberPhoto = $member->photo_path;

        $scorer = LeagueScorer::create([
            'club_id' => $club->id,
            'season' => \App\Models\SiteSetting::currentSeason(),
            'player_name' => 'هداف بصورة قديمة',
            'goals' => 5,
            'assists' => 1,
            'matches_played' => 6,
            'penalties' => 0,
            'photo_path' => UploadedFile::fake()->image('scorer.png', 1400, 1400)->store('scorers', 'public'),
        ]);
        $oldScorerPhoto = $scorer->photo_path;

        $this->get('/admin/clubs')->assertOk()->assertSee(route('admin.clubs.compress-logos'), false);
        $this->get('/admin/members')->assertOk()->assertSee(route('admin.members.compress-photos'), false);
        $this->get('/admin/scorers')->assertOk()->assertSee(route('admin.scorers.compress-photos'), false);

        $this->post(route('admin.clubs.compress-logos'))->assertRedirect('/admin/clubs')->assertSessionHas('success');
        $this->post(route('admin.members.compress-photos'))->assertRedirect()->assertSessionHas('success');
        $this->post(route('admin.scorers.compress-photos'))->assertRedirect('/admin/scorers')->assertSessionHas('success');

        $club->refresh();
        $member->refresh();
        $scorer->refresh();

        $this->assertStringEndsWith('.webp', $club->logo_path);
        $this->assertStringEndsWith('.webp', $member->photo_path);
        $this->assertStringEndsWith('.webp', $scorer->photo_path);

        Storage::disk('public')->assertMissing($oldLogo);
        Storage::disk('public')->assertMissing($oldMemberPhoto);
        Storage::disk('public')->assertMissing($oldScorerPhoto);

        $this->assertLessThanOrEqual(61440, Storage::disk('public')->size($club->logo_path));
        $this->assertLessThanOrEqual(61440, Storage::disk('public')->size($member->photo_path));
        $this->assertLessThanOrEqual(61440, Storage::disk('public')->size($scorer->photo_path));
    }

    public function test_admin_can_manage_club_staff_and_members(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $club = Club::where('short_name', 'EST')->firstOrFail();
        $photo = UploadedFile::fake()->image('coach.jpg', 300, 300);

        $this->post('/admin/members', [
            'club_id' => $club->id,
            'name' => 'نبيل معلول',
            'member_type' => 'staff',
            'role' => 'مدير فني',
            'nationality' => 'تونس',
            'sort_order' => 5,
            'photo' => $photo,
        ])->assertRedirect("/admin/members?club_id={$club->id}");

        $member = ClubMember::where('name', 'نبيل معلول')->firstOrFail();
        Storage::disk('public')->assertExists($member->photo_path);

        $this->get('/clubs/esperance-tunis')
            ->assertOk()
            ->assertSee('نبيل معلول')
            ->assertSee('مدير فني');

        $photoPath = $member->photo_path;
        $this->delete("/admin/members/{$member->id}")
            ->assertRedirect("/admin/members?club_id={$club->id}");

        Storage::disk('public')->assertMissing($photoPath);
        $this->assertDatabaseMissing('club_members', ['id' => $member->id]);
    }

    public function test_admin_can_manage_league_top_scorers(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $club = Club::where('short_name', 'CA')->firstOrFail();

        $this->post('/admin/scorers', [
            'season' => '2025-2026',
            'club_id' => $club->id,
            'player_name' => 'هداف تجريبي',
            'goals' => 15,
            'assists' => 4,
            'penalties' => 2,
            'matches_played' => 14,
        ])->assertRedirect('/admin/scorers');

        $scorer = LeagueScorer::where('player_name', 'هداف تجريبي')->firstOrFail();
        $this->assertEquals(15, $scorer->goals);

        $this->get(route('scorers.index'))
            ->assertOk()
            ->assertSee('هداف تجريبي');

        $this->delete("/admin/scorers/{$scorer->id}")->assertRedirect('/admin/scorers');
        $this->assertDatabaseMissing('league_scorers', ['id' => $scorer->id]);
    }

    public function test_admin_can_save_match_stats_and_goal_scorers(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $home = Club::where('short_name', 'CA')->firstOrFail();
        $away = Club::where('short_name', 'CSS')->firstOrFail();

        $this->post('/admin/matches', [
            'season' => '2025-2026',
            'round' => 17,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 0,
            'kickoff_at' => now()->format('Y-m-d\TH:i'),
            'stats' => [
                'possession' => ['home' => 58, 'away' => 42],
                'corners' => ['home' => 8, 'away' => 3],
                'yellow_cards' => ['home' => 1, 'away' => 4],
                'red_cards' => ['home' => 0, 'away' => 1],
            ],
            'scorers_rows' => [
                ['player' => 'حمدي العبيدي', 'minute' => 24, 'team' => 'home'],
                ['player' => 'بسام الصرارفي', 'minute' => 77, 'team' => 'home'],
            ],
        ])->assertRedirect('/admin/matches');

        $match = LeagueMatch::where('round', 17)->where('home_club_id', $home->id)->firstOrFail();
        $this->assertEquals(8, $match->stats['corners']['home']);
        $this->assertEquals(1, $match->stats['red_cards']['away']);
        $this->assertCount(2, $match->scorers);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('إحصائيات المباراة')
            ->assertSee('البطاقات الحمراء')
            ->assertSee('حمدي العبيدي');
    }

    public function test_admin_can_save_and_view_halftime_stats_on_web(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::where('status', 'finished')->firstOrFail();

        $this->put("/admin/matches/{$match->id}", [
            'season' => $match->season,
            'round' => $match->round,
            'home_club_id' => $match->home_club_id,
            'away_club_id' => $match->away_club_id,
            'status' => 'finished',
            'home_score' => 2,
            'away_score' => 1,
            'kickoff_at' => $match->kickoff_at->format('Y-m-d\TH:i'),
            'stats' => [
                'first_half' => [
                    'possession' => ['home' => 60, 'away' => 40],
                    'shots' => ['home' => 6, 'away' => 3],
                ],
                'second_half' => [
                    'possession' => ['home' => 50, 'away' => 50],
                    'shots' => ['home' => 8, 'away' => 5],
                ],
            ],
        ])->assertRedirect('/admin/matches');

        $match->refresh();
        $this->assertEquals(60, $match->stats['first_half']['possession']['home']);
        $this->assertEquals(50, $match->stats['second_half']['possession']['home']);
        // Auto-computed full-match stats from both halves
        $this->assertEquals(55, $match->stats['possession']['home']);
        $this->assertEquals(14, $match->stats['shots']['home']);
        $this->assertEquals(8, $match->stats['shots']['away']);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('المباراة كاملة')
            ->assertSee('الشوط الأول')
            ->assertSee('الشوط الثاني')
            ->assertSee('data-stats-panel="first_half"', false)
            ->assertSee('data-stats-panel="second_half"', false);
    }

    public function test_admin_can_control_live_match_phases_in_realtime(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::where('status', 'scheduled')->firstOrFail();

        // Start Match (1st half)
        $this->post("/admin/matches/{$match->id}/start")->assertRedirect();
        $match->refresh();
        $this->assertEquals('live', $match->status);
        $this->assertEquals('first_half', $match->match_phase);
        $this->assertNotNull($match->period_started_at);
        $this->assertEquals(0, $match->home_score);

        // Halftime (Mi-temps)
        $this->post("/admin/matches/{$match->id}/halftime")->assertRedirect();
        $match->refresh();
        $this->assertEquals('live', $match->status);
        $this->assertEquals('halftime', $match->match_phase);
        $this->assertNull($match->period_started_at);
        $this->assertEquals(45, $match->currentMinute());

        // Start 2nd Half
        $this->post("/admin/matches/{$match->id}/second-half")->assertRedirect();
        $match->refresh();
        $this->assertEquals('live', $match->status);
        $this->assertEquals('second_half', $match->match_phase);
        $this->assertNotNull($match->period_started_at);
        $this->assertGreaterThanOrEqual(46, $match->currentMinute());

        // Finish Match
        $this->post("/admin/matches/{$match->id}/finish")->assertRedirect();
        $match->refresh();
        $this->assertEquals('finished', $match->status);
        $this->assertEquals('finished', $match->match_phase);
        $this->assertNull($match->period_started_at);
    }

    public function test_updating_live_match_minute_continues_realtime_clock(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::where('status', 'scheduled')->firstOrFail();

        $this->put("/admin/matches/{$match->id}", [
            'season' => $match->season,
            'round' => $match->round,
            'home_club_id' => $match->home_club_id,
            'away_club_id' => $match->away_club_id,
            'status' => 'live',
            'home_score' => 1,
            'away_score' => 0,
            'minute' => 62,
            'kickoff_at' => $match->kickoff_at->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        $match->refresh();
        $this->assertEquals('second_half', $match->match_phase);
        $this->assertNotNull($match->period_started_at);
        $this->assertEquals(62, $match->currentMinute());
    }

    public function test_admin_can_add_and_delete_live_match_commentary_events(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::where('status', 'scheduled')->firstOrFail();
        $this->post("/admin/matches/{$match->id}/start")->assertRedirect();

        // Add goal event for home club
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'goal',
            'minute' => 14,
            'club_id' => $match->home_club_id,
            'player_name' => 'يوسف البلايلي',
            'description' => 'تسديدة صاروخية تسكن الشباك!',
        ])->assertRedirect();

        $match->refresh();
        $this->assertEquals(1, $match->home_score);
        $this->assertCount(1, $match->scorers);

        // Add commentary event
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'yellow_card',
            'minute' => 22,
            'club_id' => $match->away_club_id,
            'player_name' => 'لاعب الوسط',
            'description' => 'إنذار بعد تدخل قوي في وسط الميدان.',
        ])->assertRedirect();

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('التعليق المباشر وأحداث المباراة')
            ->assertSee('تسديدة صاروخية تسكن الشباك!')
            ->assertSee('إنذار بعد تدخل قوي في وسط الميدان.');

        $this->getJson(route('matches.events', $match))
            ->assertOk()
            ->assertJsonCount(2, 'events');

        $event = MatchEvent::where('league_match_id', $match->id)->firstOrFail();
        $this->delete("/admin/matches/{$match->id}/events/{$event->id}")->assertRedirect();
        $this->assertDatabaseMissing('match_events', ['id' => $event->id]);
    }

    public function test_admin_can_upload_and_delete_club_logo(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $logo = UploadedFile::fake()->image('club-logo.png', 200, 200);

        $this->post('/admin/clubs', [
            'short_name' => 'LOGO',
            'name' => ['ar' => 'نادي الشعار'],
            'city' => ['ar' => 'تونس'],
            'stadium' => ['ar' => 'ملعب الشعار'],
            'primary_color' => '#C8102E',
            'secondary_color' => '#FFFFFF',
            'titles_count' => 0,
            'logo' => $logo,
        ])->assertRedirect('/admin/clubs');

        $club = Club::where('short_name', 'LOGO')->firstOrFail();
        $this->assertNotNull($club->logo_path);
        $this->assertStringEndsWith('.webp', $club->logo_path);
        Storage::disk('public')->assertExists($club->logo_path);
        $this->assertSame('WEBP', substr(Storage::disk('public')->get($club->logo_path), 8, 4));

        $path = $club->logo_path;
        $this->delete("/admin/clubs/{$club->id}")->assertRedirect('/admin/clubs');
        Storage::disk('public')->assertMissing($path);
    }

    public function test_admin_can_delete_all_matches_transfers_and_scorers(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->assertGreaterThan(0, LeagueMatch::count());
        $this->assertGreaterThan(0, Transfer::count());
        $this->assertGreaterThan(0, LeagueScorer::count());

        $this->delete('/admin/matches/destroy-all')->assertRedirect('/admin/matches');
        $this->assertDatabaseCount('league_matches', 0);

        $this->delete('/admin/transfers/destroy-all')->assertRedirect('/admin/transfers');
        $this->assertDatabaseCount('transfers', 0);

        $this->delete('/admin/scorers/destroy-all')->assertRedirect('/admin/scorers');
        $this->assertDatabaseCount('league_scorers', 0);
    }

    public function test_admin_can_bulk_delete_selected_items_across_all_pages(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // News
        $newsIds = NewsArticle::limit(2)->pluck('id')->all();
        $this->delete('/admin/news/destroy-selected', ['ids' => $newsIds])->assertRedirect('/admin/news');
        foreach ($newsIds as $id) {
            $this->assertDatabaseMissing('news_articles', ['id' => $id]);
        }

        // Matches
        $matchIds = LeagueMatch::limit(2)->pluck('id')->all();
        $this->delete('/admin/matches/destroy-selected', ['ids' => $matchIds])->assertRedirect('/admin/matches');
        foreach ($matchIds as $id) {
            $this->assertDatabaseMissing('league_matches', ['id' => $id]);
        }

        // Scorers
        $scorerIds = LeagueScorer::limit(2)->pluck('id')->all();
        $this->delete('/admin/scorers/destroy-selected', ['ids' => $scorerIds])->assertRedirect('/admin/scorers');
        foreach ($scorerIds as $id) {
            $this->assertDatabaseMissing('league_scorers', ['id' => $id]);
        }

        // Transfers
        $transferIds = Transfer::limit(2)->pluck('id')->all();
        $this->delete('/admin/transfers/destroy-selected', ['ids' => $transferIds])->assertRedirect('/admin/transfers');
        foreach ($transferIds as $id) {
            $this->assertDatabaseMissing('transfers', ['id' => $id]);
        }

        // Members
        $memberIds = ClubMember::limit(2)->pluck('id')->all();
        $this->delete('/admin/members/destroy-selected', ['ids' => $memberIds])->assertRedirect();
        foreach ($memberIds as $id) {
            $this->assertDatabaseMissing('club_members', ['id' => $id]);
        }

        // Clubs
        $clubIds = Club::limit(2)->pluck('id')->all();
        $this->delete('/admin/clubs/destroy-selected', ['ids' => $clubIds])->assertRedirect('/admin/clubs');
        foreach ($clubIds as $id) {
            $this->assertDatabaseMissing('clubs', ['id' => $id]);
        }
    }

    public function test_admin_can_update_current_season_setting(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('2025-2026');

        $this->put('/admin/settings', [
            'current_season' => '2026-2027',
            'sync_existing' => '1',
        ])->assertRedirect('/admin/settings');

        $this->get('/')
            ->assertOk()
            ->assertSee('موسم 2026-2027');

        $this->get('/admin/matches/create')
            ->assertOk()
            ->assertSee('value="2026-2027"', false);

        $this->assertEquals(0, LeagueMatch::where('season', '!=', '2026-2027')->count());
        $this->assertEquals(0, LeagueScorer::where('season', '!=', '2026-2027')->count());
    }

    public function test_match_auto_finishes_when_90_plus_added_time_elapsed(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::where('status', 'scheduled')->firstOrFail();

        // Set live in 2nd half with 4 min added time and auto_finish = true, started 49 mins ago (min 95 >= 94)
        $match->update([
            'status' => 'live',
            'match_phase' => 'second_half',
            'home_score' => 1,
            'away_score' => 1,
            'minute' => 95,
            'added_time' => 4,
            'auto_finish' => true,
            'period_started_at' => now()->subMinutes(49),
        ]);

        $this->get('/results')->assertOk();

        $match->refresh();
        $this->assertEquals('finished', $match->status);
        $this->assertEquals('finished', $match->match_phase);
        $this->assertEquals(94, $match->minute);
        $this->assertNull($match->period_started_at);

        // When auto_finish is false, match remains live past 90 + added_time
        $otherMatch = LeagueMatch::where('status', 'scheduled')->firstOrFail();
        $otherMatch->update([
            'status' => 'live',
            'match_phase' => 'second_half',
            'home_score' => 0,
            'away_score' => 0,
            'minute' => 96,
            'added_time' => 3,
            'auto_finish' => false,
            'period_started_at' => now()->subMinutes(50),
        ]);

        $this->get('/results')->assertOk();

        $otherMatch->refresh();
        $this->assertEquals('live', $otherMatch->status);
    }

    public function test_match_auto_starts_when_kickoff_time_is_reached(): void
    {
        $matches = LeagueMatch::where('status', 'scheduled')->take(2)->get();
        $dueMatch = $matches[0];
        $futureMatch = $matches[1];

        $kickoffAt = now()->subMinutes(10)->startOfMinute();
        $dueMatch->update([
            'kickoff_at' => $kickoffAt,
            'home_score' => null,
            'away_score' => null,
        ]);

        $futureMatch->update([
            'kickoff_at' => now()->addHours(2),
        ]);

        $this->get('/results')->assertOk();

        $dueMatch->refresh();
        $this->assertEquals('live', $dueMatch->status);
        $this->assertEquals('first_half', $dueMatch->match_phase);
        $this->assertEquals(0, $dueMatch->home_score);
        $this->assertEquals(0, $dueMatch->away_score);
        $this->assertEquals($kickoffAt->timestamp, $dueMatch->period_started_at?->timestamp);
        $this->assertGreaterThanOrEqual(10, $dueMatch->currentMinute());

        $futureMatch->refresh();
        $this->assertEquals('scheduled', $futureMatch->status);
    }

    public function test_finishing_match_recalculates_standings_and_syncs_player_goals(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $est = Club::where('short_name', 'EST')->firstOrFail();
        $ess = Club::where('short_name', 'ESS')->firstOrFail();

        $beforeTable = app(\App\Services\StandingsService::class)->getTable()->keyBy(fn($r) => $r['club']->id);
        $beforePoints = $beforeTable[$est->id]['points'];
        $beforeBelailiGoals = LeagueScorer::where('club_id', $est->id)->where('player_name', 'يوسف البلايلي')->value('goals');

        $match = LeagueMatch::where('home_club_id', $est->id)->where('away_club_id', $ess->id)->where('status', 'scheduled')->firstOrFail();

        $this->post("/admin/matches/{$match->id}/start")->assertRedirect();
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'goal',
            'minute' => 15,
            'club_id' => $est->id,
            'player_name' => 'يوسف البلايلي',
            'description' => 'هدف أول للترجي',
        ])->assertRedirect();
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'goal',
            'minute' => 70,
            'club_id' => $est->id,
            'player_name' => 'هداف جديد',
            'description' => 'هدف ثاني للترجي',
        ])->assertRedirect();

        // Finish match -> recalculates standings & syncs player goals
        $this->post("/admin/matches/{$match->id}/finish")->assertRedirect();

        $afterTable = app(\App\Services\StandingsService::class)->getTable()->keyBy(fn($r) => $r['club']->id);
        $this->assertEquals($beforePoints + 3, $afterTable[$est->id]['points']);

        $this->assertEquals(
            $beforeBelailiGoals + 1,
            LeagueScorer::where('club_id', $est->id)->where('player_name', 'يوسف البلايلي')->value('goals')
        );
        $this->assertEquals(
            1,
            LeagueScorer::where('club_id', $est->id)->where('player_name', 'هداف جديد')->value('goals')
        );

        // Calling finish again must not double-count goals
        $this->post("/admin/matches/{$match->id}/finish")->assertRedirect();
        $this->assertEquals(
            $beforeBelailiGoals + 1,
            LeagueScorer::where('club_id', $est->id)->where('player_name', 'يوسف البلايلي')->value('goals')
        );
    }

    public function test_live_match_result_affects_standings_and_syncs_chrono(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $est = Club::where('short_name', 'EST')->firstOrFail();
        $ess = Club::where('short_name', 'ESS')->firstOrFail();

        $beforeTable = app(\App\Services\StandingsService::class)->getTable()->keyBy(fn ($r) => $r['club']->id);
        $beforeEstPoints = $beforeTable[$est->id]['points'];
        $beforeEssPoints = $beforeTable[$ess->id]['points'];

        $match = LeagueMatch::where('home_club_id', $est->id)->where('away_club_id', $ess->id)->where('status', 'scheduled')->firstOrFail();

        $this->post("/admin/matches/{$match->id}/start")->assertRedirect();
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'goal',
            'minute' => 12,
            'club_id' => $est->id,
            'player_name' => 'يوسف البلايلي',
            'description' => 'هدف التقدم',
        ])->assertRedirect();

        $liveTable = app(\App\Services\StandingsService::class)->getTable()->keyBy(fn ($r) => $r['club']->id);
        $this->assertEquals($beforeEstPoints + 3, $liveTable[$est->id]['points']);
        $this->assertEquals($beforeEssPoints, $liveTable[$ess->id]['points']);
        $this->assertTrue($liveTable[$est->id]['is_live']);
        $this->assertTrue($liveTable[$ess->id]['is_live']);

        $this->getJson('/api/v1/standings')
            ->assertOk()
            ->assertJsonFragment(['is_live' => true]);

        $this->getJson(route('matches.events', $match))
            ->assertOk()
            ->assertJsonStructure(['status', 'match_phase', 'period_started_at', 'added_time', 'auto_finish', 'current_minute', 'server_now', 'home_score', 'away_score', 'events']);

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonStructure(['match' => ['period_started_at', 'added_time', 'auto_finish', 'server_now', 'current_minute']]);
    }

    public function test_admin_can_recalculate_standings_and_scorers_from_database(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // Corrupt a scorer goal count in DB manually
        $est = Club::where('short_name', 'EST')->firstOrFail();
        LeagueScorer::where('club_id', $est->id)
            ->where('player_name', 'يوسف البلايلي')
            ->update(['goals' => 99]);

        $this->post('/admin/recalculate')->assertRedirect();

        // In seeded finished matches, يوسف البلايلي has 1 goal (Round 13 EST vs CA)
        $this->assertEquals(
            1,
            LeagueScorer::where('club_id', $est->id)->where('player_name', 'يوسف البلايلي')->value('goals')
        );
    }

    public function test_updating_match_home_club_updates_stadium_automatically(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $est = Club::where('short_name', 'EST')->firstOrFail();
        $match = LeagueMatch::where('home_club_id', $est->id)->with('awayClub')->firstOrFail();
        $newHome = $match->awayClub;

        // Flip home/away sides while submitting the old home club's stadium string
        $this->put("/admin/matches/{$match->id}", [
            'season' => $match->season,
            'round' => $match->round,
            'home_club_id' => $newHome->id,
            'away_club_id' => $est->id,
            'status' => $match->status,
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'venue' => ['ar' => $est->stadium['ar']],
            'kickoff_at' => $match->kickoff_at->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        $match->refresh();
        $this->assertEquals($newHome->stadium['ar'], $match->venue['ar']);
    }

    public function test_admin_can_update_standings_manually_and_reset(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/standings')
            ->assertOk()
            ->assertSee('تعديل جدول الترتيب يدوياً');

        $asg = Club::where('short_name', 'ASG')->firstOrFail();

        $this->put('/admin/standings', [
            'rows' => [
                [
                    'club_id' => $asg->id,
                    'played' => 15,
                    'won' => 14,
                    'drawn' => 1,
                    'lost' => 0,
                    'gf' => 40,
                    'ga' => 5,
                    'points' => 43,
                ],
            ],
        ])->assertRedirect('/admin/standings');

        $table = app(\App\Services\StandingsService::class)->getTable();
        $this->assertEquals($asg->id, $table->first()['club']->id);
        $this->assertEquals(43, $table->first()['points']);

        $this->delete('/admin/standings/reset')->assertRedirect('/admin/standings');
        $resetTable = app(\App\Services\StandingsService::class)->getTable();
        $this->assertNotEquals(43, $resetTable->firstWhere('club.id', $asg->id)['points'] ?? null);
    }

    public function test_admin_can_set_man_of_the_match(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::where('status', 'finished')->firstOrFail();

        $this->put("/admin/matches/{$match->id}", [
            'season' => $match->season,
            'round' => $match->round,
            'home_club_id' => $match->home_club_id,
            'away_club_id' => $match->away_club_id,
            'status' => 'finished',
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'kickoff_at' => $match->kickoff_at->format('Y-m-d\TH:i'),
            'man_of_the_match' => 'بسام الصرارفي',
            'man_of_the_match_club_id' => $match->away_club_id,
        ])->assertRedirect('/admin/matches');

        $match->refresh();
        $this->assertEquals('بسام الصرارفي', $match->man_of_the_match);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('رجل المباراة:')
            ->assertSee('بسام الصرارفي');
    }

    public function test_web_motm_voting_and_admin_management(): void
    {
        $match = LeagueMatch::where('status', 'scheduled')->firstOrFail();
        $player = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'مهاجم التصويت',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'squad_number' => 10,
        ]);

        // Live at 75' -> MOTM voting is open on the web
        $match->update([
            'status' => 'live',
            'match_phase' => 'second_half',
            'period_started_at' => now()->subMinutes(29),
            'home_score' => 1,
            'away_score' => 0,
            'home_squad' => ['starters' => [$player->id], 'substitutes' => []],
        ]);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('اختر رجل المباراة')
            ->assertSee('مهاجم التصويت');

        $this->post(route('matches.motm-vote', $match), [
            'club_member_id' => $player->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('match_motm_votes', [
            'league_match_id' => $match->id,
            'club_member_id' => $player->id,
        ]);

        // Duplicate vote is blocked
        $this->post(route('matches.motm-vote', $match), [
            'club_member_id' => $player->id,
        ])->assertSessionHas('error');

        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // Admin sees vote summary and can adopt the fan-voted winner
        $this->get(route('admin.matches.edit', $match))
            ->assertOk()
            ->assertSee('تصويت الجمهور لرجل المباراة')
            ->assertSee('مهاجم التصويت');

        $this->post(route('admin.matches.motm.adopt', $match))
            ->assertRedirect();

        $match->refresh();
        $this->assertEquals('مهاجم التصويت', $match->man_of_the_match);
        $this->assertEquals($match->home_club_id, $match->man_of_the_match_club_id);

        // Admin can reset fan votes
        $this->delete(route('admin.matches.motm.reset', $match))
            ->assertRedirect();

        $this->assertDatabaseMissing('match_motm_votes', [
            'league_match_id' => $match->id,
        ]);
    }

    public function test_admin_can_set_match_squads_and_formations(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::firstOrFail();

        $homeStarter = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'أمين الشرميطي',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'squad_number' => 9,
        ]);

        $homeSub = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'بلال العيفة',
            'member_type' => 'player',
            'role' => 'مدافع',
            'squad_number' => 4,
        ]);

        $awayStarter = ClubMember::create([
            'club_id' => $match->away_club_id,
            'name' => 'يوسف المساكني',
            'member_type' => 'player',
            'role' => 'صانع ألعاب',
            'squad_number' => 7,
        ]);

        $this->put("/admin/matches/{$match->id}", [
            'season' => $match->season,
            'round' => $match->round,
            'home_club_id' => $match->home_club_id,
            'away_club_id' => $match->away_club_id,
            'status' => $match->status,
            'home_score' => $match->home_score,
            'away_score' => $match->away_score,
            'kickoff_at' => $match->kickoff_at->format('Y-m-d\TH:i'),
            'home_formation' => '4-3-3',
            'away_formation' => '4-2-3-1',
            'home_squad' => [
                'captain_id' => $homeStarter->id,
                'starters' => [$homeStarter->id],
                // Include homeStarter in substitutes too to verify deduplication, plus awayStarter to verify club filtering
                'substitutes' => [$homeStarter->id, $homeSub->id, $awayStarter->id],
            ],
            'away_squad' => [
                'captain_id' => $awayStarter->id,
                'starters' => [$awayStarter->id],
                'substitutes' => [],
            ],
        ])->assertRedirect('/admin/matches');

        $match->refresh();
        $this->assertEquals('4-3-3', $match->home_formation);
        $this->assertEquals('4-2-3-1', $match->away_formation);
        $this->assertEquals([$homeStarter->id], $match->home_squad['starters']);
        $this->assertEquals([$homeSub->id], $match->home_squad['substitutes']);
        $this->assertEquals($homeStarter->id, $match->home_squad['captain_id']);
        $this->assertEquals([$awayStarter->id], $match->away_squad['starters']);
        $this->assertEquals($awayStarter->id, $match->away_squad['captain_id']);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('تشكيلة الفريقين')
            ->assertSee('4-3-3')
            ->assertSee('4-2-3-1')
            ->assertSee('أمين الشرميطي')
            ->assertSee('بلال العيفة')
            ->assertSee('يوسف المساكني')
            ->assertSee('title="قائد الفريق"', false);

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.home_squad.captain_id', $homeStarter->id)
            ->assertJsonPath('match.away_squad.captain_id', $awayStarter->id);
    }

    public function test_admin_can_log_substitution_event_with_out_and_in_players(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::firstOrFail();

        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'substitution',
            'minute' => 68,
            'club_id' => $match->home_club_id,
            'player_out' => 'أمين الشرميطي',
            'player_in' => 'بلال العيفة',
            'description' => 'تبديل في صفوف الفريق: خروج أمين الشرميطي ودخول بلال العيفة.',
        ])->assertRedirect();

        $this->assertDatabaseHas('match_events', [
            'league_match_id' => $match->id,
            'event_type' => 'substitution',
            'minute' => 68,
            'player_name' => 'خروج: أمين الشرميطي | دخول: بلال العيفة',
        ]);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('خروج: أمين الشرميطي | دخول: بلال العيفة');
    }

    public function test_commentary_player_select_shows_starters_and_subbed_in_players_only(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::firstOrFail();

        $starter = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'أساسي أول',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'squad_number' => 11,
        ]);

        $enteredSub = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'بديل دخل',
            'member_type' => 'player',
            'role' => 'وسط ميدان',
            'squad_number' => 16,
        ]);

        $unusedSub = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'بديل لم يدخل',
            'member_type' => 'player',
            'role' => 'مدافع',
            'squad_number' => 19,
        ]);

        $match->update([
            'home_squad' => [
                'starters' => [$starter->id],
                'substitutes' => [$enteredSub->id, $unusedSub->id],
                'captain_id' => $starter->id,
            ],
        ]);

        // Before substitution: only starter is in #event-player-select; subs are not
        $resBefore = $this->get(route('admin.matches.edit', $match))->assertOk()->getContent();
        preg_match('/<select id="event-player-select".*?<\/select>/s', $resBefore, $selectBefore);
        $this->assertStringContainsString('أساسي أول', $selectBefore[0]);
        $this->assertStringNotContainsString('بديل دخل', $selectBefore[0]);
        $this->assertStringNotContainsString('بديل لم يدخل', $selectBefore[0]);

        // Log substitution: starter out, enteredSub in
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'substitution',
            'minute' => 65,
            'club_id' => $match->home_club_id,
            'player_out' => 'أساسي أول',
            'player_in' => 'بديل دخل',
            'description' => 'تبديل',
        ])->assertRedirect();

        // After substitution: enteredSub and replaced starter are both in #event-player-select; unusedSub is not
        $resAfter = $this->get(route('admin.matches.edit', $match))->assertOk()->getContent();
        preg_match('/<select id="event-player-select".*?<\/select>/s', $resAfter, $selectAfter);
        $this->assertStringContainsString('بديل دخل', $selectAfter[0]);
        $this->assertStringContainsString('أساسي أول', $selectAfter[0]);
        $this->assertStringNotContainsString('بديل لم يدخل', $selectAfter[0]);
    }

    public function test_admin_can_log_commentary_with_added_time_minutes(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::firstOrFail();

        // String format "45 + 1"
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'commentary',
            'minute' => '45 + 1',
            'description' => 'فرصة خطيرة في الوقت بدل الضائع للشوط الأول.',
        ])->assertRedirect();

        // Separate minute + added_minute fields for "90 + 3"
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'goal',
            'minute' => 90,
            'added_minute' => 3,
            'club_id' => $match->home_club_id,
            'player_name' => 'سيف الدين الجزيري',
            'description' => 'هدف قاتل في الوقت بدل الضائع!',
        ])->assertRedirect();

        $this->assertDatabaseHas('match_events', [
            'league_match_id' => $match->id,
            'minute' => 45,
            'added_minute' => 1,
        ]);

        $this->assertDatabaseHas('match_events', [
            'league_match_id' => $match->id,
            'minute' => 90,
            'added_minute' => 3,
        ]);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee("45 + 1'")
            ->assertSee("90 + 3'");

        $this->getJson(route('matches.events', $match))
            ->assertOk()
            ->assertJsonFragment(['minute' => '45 + 1'])
            ->assertJsonFragment(['minute' => '90 + 3']);
    }

    public function test_match_lineup_displays_players_ordered_by_position(): void
    {
        $match = LeagueMatch::firstOrFail();

        $gk = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'حارس المرمى الأول',
            'member_type' => 'player',
            'role' => 'حارس مرمى',
            'squad_number' => 1,
        ]);
        $def = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'المدافع الأول',
            'member_type' => 'player',
            'role' => 'مدافع',
            'squad_number' => 5,
        ]);
        $mid = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'لاعب الوسط الأول',
            'member_type' => 'player',
            'role' => 'وسط ميدان',
            'squad_number' => 8,
        ]);
        $wing = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'الجناح الأول',
            'member_type' => 'player',
            'role' => 'جناح أيمن',
            'squad_number' => 11,
        ]);
        $fwd = ClubMember::create([
            'club_id' => $match->home_club_id,
            'name' => 'المهاجم الأول',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'squad_number' => 9,
        ]);

        // Store in reverse order to verify sorting
        $match->update([
            'home_formation' => '4-3-3',
            'home_squad' => [
                'starters' => [$fwd->id, $wing->id, $mid->id, $def->id, $gk->id],
                'substitutes' => [],
            ],
        ]);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSeeInOrder([
                'حارس المرمى الأول',
                'المدافع الأول',
                'لاعب الوسط الأول',
                'الجناح الأول',
                'المهاجم الأول',
            ]);
    }

    public function test_player_profile_shows_season_and_career_stats_from_league_matches(): void
    {
        $clubs = Club::take(2)->get();
        $homeClub = $clubs[0];
        $awayClub = $clubs[1];

        $player = ClubMember::create([
            'club_id' => $homeClub->id,
            'name' => 'طه ياسين الخنيسي',
            'name_en' => 'Taha Yassine Khenissi',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'role_en' => 'Forward',
            'squad_number' => 11,
            'nationality' => 'تونس',
            'birth_date' => now()->subYears(26)->format('Y-m-d'),
            'market_value' => '650 ألف €',
        ]);

        // Current season match (starter, 2 goals)
        LeagueMatch::create([
            'season' => '2025-2026',
            'round' => 20,
            'home_club_id' => $homeClub->id,
            'away_club_id' => $awayClub->id,
            'home_score' => 2,
            'away_score' => 0,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subDays(2),
            'home_squad' => ['starters' => [$player->id], 'substitutes' => []],
            'scorers' => [
                ['player' => ['ar' => 'طه ياسين الخنيسي'], 'minute' => 15, 'team' => 'home'],
                ['player' => ['ar' => 'طه ياسين الخنيسي'], 'minute' => 70, 'team' => 'home'],
            ],
        ]);

        // Previous season match (sub appearance + 1 goal)
        $oldMatch = LeagueMatch::create([
            'season' => '2024-2025',
            'round' => 10,
            'home_club_id' => $homeClub->id,
            'away_club_id' => $awayClub->id,
            'home_score' => 1,
            'away_score' => 1,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subYear(),
            'home_squad' => ['starters' => [], 'substitutes' => [$player->id]],
            'scorers' => [
                ['player' => ['ar' => 'طه ياسين الخنيسي'], 'minute' => 85, 'team' => 'home'],
            ],
        ]);

        $oldMatch->events()->create([
            'event_type' => 'substitution',
            'minute' => 60,
            'club_id' => $homeClub->id,
            'player_name' => 'خروج: لاعب آخر | دخول: طه ياسين الخنيسي',
            'description' => 'تبديل هجومي',
        ]);

        $this->get("/clubs/{$homeClub->slug}")
            ->assertOk()
            ->assertSee(route('players.show', $player), false);

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertSee('طه ياسين الخنيسي')
            ->assertSee('Taha Yassine Khenissi')
            ->assertSee('Forward')
            ->assertSee('🇹🇳')
            ->assertSee('العمر: 26 سنة')
            ->assertSee('القيمة التسويقية: 650 ألف €')
            ->assertSee('2025-2026')
            ->assertSee('2024-2025')
            ->assertSee('سجل المواسم')
            ->assertViewHas('seasonStats', fn ($s) => $s['matches_played'] === 1 && $s['starts'] === 1 && $s['goals'] === 2 && $s['minutes_played'] === 90)
            ->assertViewHas('careerStats', fn ($c) => $c['matches_played'] === 2 && $c['starts'] === 1 && $c['sub_appearances'] === 1 && $c['goals'] === 3 && $c['minutes_played'] === 120)
            ->assertSee("90'", false)
            ->assertSee("30'", false);

        $this->getJson('/api/v1/players/' . rawurlencode($player->slug))
            ->assertOk()
            ->assertJsonPath('player.name_en', 'Taha Yassine Khenissi')
            ->assertJsonPath('player.role_en', 'Forward')
            ->assertJsonPath('player.age', 26)
            ->assertJsonPath('player.market_value', '650 ألف €')
            ->assertJsonPath('season_stats.minutes_played', 90)
            ->assertJsonPath('career_stats.minutes_played', 120)
            ->assertJsonPath('appearances.0.minutes', 90)
            ->assertJsonPath('appearances.1.minutes', 30);
    }

    public function test_news_article_can_link_to_player_and_appears_on_player_page(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $club = Club::firstOrFail();
        $player = ClubMember::create([
            'club_id' => $club->id,
            'name' => 'لاعب الخبر الخاص',
            'member_type' => 'player',
            'role' => 'مهاجم',
            'squad_number' => 7,
        ]);

        $this->post('/admin/news', [
            'category' => 'club_news',
            'status' => 'published',
            'club_id' => $club->id,
            'club_member_id' => $player->id,
            'author_name' => 'Admin',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'slug' => 'حوار-خاص-مع-لاعب-الخبر',
            'title' => ['ar' => 'حوار خاص مع نجم الفريق'],
            'excerpt' => ['ar' => 'ملخص الحوار'],
            'body' => ['ar' => '<p>تفاصيل الحوار</p>'],
        ])->assertRedirect('/admin/news');

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertSee('أخبار اللاعب')
            ->assertSee('حوار خاص مع نجم الفريق');

        $this->get('/news/' . rawurlencode('حوار-خاص-مع-لاعب-الخبر'))
            ->assertOk()
            ->assertSee('لاعب الخبر الخاص')
            ->assertSee(route('players.show', $player), false);

        $this->getJson('/api/v1/players/' . rawurlencode($player->slug))
            ->assertOk()
            ->assertJsonPath('news.0.title', 'حوار خاص مع نجم الفريق');
    }

    public function test_match_report_article_links_to_match_and_appears_on_both_clubs(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $est = Club::where('short_name', 'EST')->firstOrFail();
        $ca = Club::where('short_name', 'CA')->firstOrFail();

        $match = LeagueMatch::create([
            'season' => '2026-2027',
            'round' => 11,
            'home_club_id' => $est->id,
            'away_club_id' => $ca->id,
            'home_score' => 2,
            'away_score' => 1,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب حمادي العقربي برادس'],
            'kickoff_at' => now()->subDay(),
        ]);

        $this->post('/admin/news', [
            'category' => 'match_report',
            'status' => 'published',
            'club_id' => $est->id,
            'league_match_id' => $match->id,
            'author_name' => 'Admin',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'slug' => 'تقرير-ديربي-العاصمة',
            'title' => ['ar' => 'تقرير ديربي العاصمة المثير'],
            'excerpt' => ['ar' => 'ملخص مواجهة الترجي والإفريقي'],
            'body' => ['ar' => '<p>فاز الترجي على الإفريقي بهدفين لهدف.</p>'],
        ])->assertRedirect('/admin/news');

        $article = NewsArticle::where('slug', 'تقرير-ديربي-العاصمة')->firstOrFail();
        $this->assertNull($article->club_id);
        $this->assertSame($match->id, $article->league_match_id);

        $this->get('/news/' . rawurlencode($article->slug))
            ->assertOk()
            ->assertSee(route('matches.show', $match), false)
            ->assertSee($est->translate('name', 'ar'))
            ->assertSee($ca->translate('name', 'ar'));

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('تقارير المباراة')
            ->assertSee('تقرير ديربي العاصمة المثير');

        $this->get("/clubs/{$est->slug}")
            ->assertOk()
            ->assertSee('تقرير ديربي العاصمة المثير');

        $this->get("/clubs/{$ca->slug}")
            ->assertOk()
            ->assertSee('تقرير ديربي العاصمة المثير');
    }

    public function test_admin_can_regenerate_all_slugs_from_dashboard(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $est = Club::where('short_name', 'EST')->firstOrFail();
        $ca = Club::where('short_name', 'CA')->firstOrFail();

        $match = LeagueMatch::create([
            'season' => '2026-2027',
            'round' => 12,
            'home_club_id' => $est->id,
            'away_club_id' => $ca->id,
            'status' => 'scheduled',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->addDays(2),
            'slug' => 'old-match-slug',
        ]);

        $player = ClubMember::create([
            'club_id' => $est->id,
            'name' => 'أنيس البدري',
            'member_type' => 'player',
            'role' => 'جناح أيمن',
            'sort_order' => 1,
            'slug' => 'old-player-slug',
        ]);

        $article = NewsArticle::create([
            'slug' => 'old-article-slug',
            'category' => 'club_news',
            'status' => 'published',
            'club_id' => $est->id,
            'title' => ['ar' => 'أخبار الترجي اليوم'],
            'excerpt' => ['ar' => 'ملخص'],
            'body' => ['ar' => '<p>نص الخبر</p>'],
            'author_name' => 'Admin',
            'reading_minutes' => 1,
            'published_at' => now(),
        ]);

        $this->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.regenerate-slugs'), false);

        $this->post(route('admin.regenerate-slugs'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('EST-vs-CA-round-12-2026-2027', $match->fresh()->slug);
        $this->assertSame('أنيس-البدري', $player->fresh()->slug);
        $this->assertSame('أخبار-الترجي-اليوم', $article->fresh()->slug);
    }

    public function test_admin_matches_index_can_filter_by_round(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $rounds = LeagueMatch::query()->select('round')->distinct()->orderBy('round')->pluck('round');
        $targetRound = (int) $rounds->first();
        $otherRound = (int) $rounds->last();
        $this->assertNotSame($targetRound, $otherRound);

        $this->get("/admin/matches?round={$targetRound}")
            ->assertOk()
            ->assertSee("الجولة {$targetRound}")
            ->assertViewHas('matches', fn ($paginator) => $paginator->every(fn ($m) => (int) $m->round === $targetRound));
    }

    public function test_penalty_commentary_supports_scored_goal_and_missed_outcomes(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $match = LeagueMatch::where('status', 'scheduled')->firstOrFail();
        $match->update([
            'status' => 'live',
            'match_phase' => 'first_half',
            'home_score' => 0,
            'away_score' => 0,
            'period_started_at' => now()->subMinutes(20),
        ]);

        // Scored penalty -> stored as penalty_goal, increments score and adds scorer
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'penalty',
            'penalty_outcome' => 'scored',
            'minute' => 25,
            'club_id' => $match->home_club_id,
            'player_name' => 'يوسف البلايلي',
            'description' => 'هدف من ضربة جزاء!',
        ])->assertRedirect();

        $match->refresh();
        $this->assertEquals(1, $match->home_score);
        $this->assertEquals(0, $match->away_score);
        $this->assertDatabaseHas('match_events', [
            'league_match_id' => $match->id,
            'event_type' => 'penalty_goal',
            'player_name' => 'يوسف البلايلي',
        ]);
        $this->assertCount(1, $match->scorers ?? []);

        // Missed penalty -> stored as missed_penalty, does not increment score
        $this->post("/admin/matches/{$match->id}/events", [
            'event_type' => 'penalty',
            'penalty_outcome' => 'missed',
            'minute' => 40,
            'club_id' => $match->away_club_id,
            'player_name' => 'مهاجم الضيف',
            'description' => 'إضاعة ضربة جزاء!',
        ])->assertRedirect();

        $match->refresh();
        $this->assertEquals(1, $match->home_score);
        $this->assertEquals(0, $match->away_score);
        $this->assertDatabaseHas('match_events', [
            'league_match_id' => $match->id,
            'event_type' => 'missed_penalty',
            'player_name' => 'مهاجم الضيف',
        ]);
    }

    public function test_caf_competitions_do_not_affect_ligue_1_standings_and_filter_cleanly(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $est = Club::where('short_name', 'EST')->firstOrFail();
        $css = Club::where('short_name', 'CSS')->firstOrFail();

        $beforeTable = app(\App\Services\StandingsService::class)->getTable()->keyBy(fn ($r) => $r['club']->id);
        $beforeEstPoints = $beforeTable[$est->id]['points'];

        // Create finished CAF Champions League & CAF Confederation Cup matches
        $this->post('/admin/matches', [
            'competition' => 'caf_champions_league',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 1,
            'home_club_id' => $est->id,
            'away_club_id' => $css->id,
            'home_score' => 3,
            'away_score' => 0,
            'status' => 'finished',
            'kickoff_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        $this->post('/admin/matches', [
            'competition' => 'caf_confederation_cup',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 2,
            'home_club_id' => $css->id,
            'away_club_id' => $est->id,
            'home_score' => 2,
            'away_score' => 1,
            'status' => 'finished',
            'kickoff_at' => now()->subHours(12)->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        // Ligue 1 standings must remain unchanged
        $afterTable = app(\App\Services\StandingsService::class)->getTable()->keyBy(fn ($r) => $r['club']->id);
        $this->assertEquals($beforeEstPoints, $afterTable[$est->id]['points']);

        $cafMatch = LeagueMatch::where('competition', 'caf_champions_league')->firstOrFail();
        $this->assertStringStartsWith('caf-champions-league-', $cafMatch->slug);

        $this->get('/results?competition=caf-champions-league')
            ->assertRedirect(route('competitions.show', ['competitionSlug' => 'caf-champions-league']))
            ->assertStatus(301);

        $this->get(route('competitions.show', ['competitionSlug' => 'caf-champions-league']))
            ->assertOk()
            ->assertSee('دوري أبطال أفريقيا')
            ->assertSee($cafMatch->slug);

        $this->get(route('competitions.show', ['competitionSlug' => 'caf-confederation-cup']))
            ->assertOk()
            ->assertSee('كأس الكونفدرالية الأفريقية');

        $this->getJson("/api/v1/matches/{$cafMatch->slug}")
            ->assertOk()
            ->assertJsonPath('match.competition', 'caf_champions_league')
            ->assertJsonPath('match.competition_label', 'دوري أبطال أفريقيا');
    }

    public function test_admin_can_manage_leagues_and_competitions(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // Index shows seeded competitions and direct "+ إضافة مباراة" links
        $this->get('/admin/competitions')
            ->assertOk()
            ->assertSee('الرابطة المحترفة الأولى')
            ->assertSee('دوري أبطال أفريقيا')
            ->assertSee(route('admin.matches.create', ['competition' => 'caf_champions_league']), false);

        // Create a new league/competition with groups + knockout format settings
        $this->post('/admin/competitions', [
            'name' => 'كأس السوبر التونسي',
            'short_name' => 'السوبر التونسي',
            'key' => 'tunisian_super_cup',
            'slug' => 'tunisian-super-cup',
            'type' => 'cup',
            'format' => 'groups_knockout',
            'teams_count' => 8,
            'groups_count' => 2,
            'qualifiers_per_group' => 2,
            'rounds_count' => 5,
            'points_win' => 3,
            'points_draw' => 1,
            'home_and_away' => '0',
            'sort_order' => 5,
            'affects_standings' => '0',
            'is_active' => '1',
        ])->assertRedirect('/admin/competitions');

        $competition = \App\Models\Competition::where('key', 'tunisian_super_cup')->firstOrFail();
        $this->assertSame('كأس السوبر التونسي', $competition->name);
        $this->assertSame('groups_knockout', $competition->format);
        $this->assertSame(8, $competition->teams_count);
        $this->assertSame(2, $competition->groups_count);
        $this->assertSame(2, $competition->qualifiers_per_group);
        $this->assertFalse($competition->home_and_away);
        $this->assertFalse($competition->affects_standings);
        $this->assertTrue($competition->is_active);

        // New competition appears in admin match form and pre-selects via ?competition=
        $this->get('/admin/matches/create?competition=tunisian_super_cup')
            ->assertOk()
            ->assertSee('كأس السوبر التونسي')
            ->assertSee('value="tunisian_super_cup" selected', false);

        $this->get('/competitions/tunisian-super-cup')
            ->assertOk()
            ->assertSee('كأس السوبر التونسي')
            ->assertSee('مجموعات + خروج المغلوب')
            ->assertSee('8 فريق')
            ->assertSee('2 مجموعات');

        // Create a match using the new competition
        $clubs = Club::take(2)->get();
        $this->post('/admin/matches', [
            'competition' => 'tunisian_super_cup',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 1,
            'home_club_id' => $clubs[0]->id,
            'away_club_id' => $clubs[1]->id,
            'status' => 'scheduled',
            'kickoff_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        // Cannot delete competition while matches exist
        $this->delete("/admin/competitions/{$competition->id}")
            ->assertRedirect('/admin/competitions')
            ->assertSessionHasErrors('competition');
        $this->assertDatabaseHas('competitions', ['id' => $competition->id]);

        // Update competition key cascades to matches and switching to knockout clears groups
        $this->put("/admin/competitions/{$competition->id}", [
            'name' => 'كأس السوبر التونسي الممتاز',
            'short_name' => 'السوبر الممتاز',
            'key' => 'super_cup_tn',
            'slug' => 'super-cup-tn',
            'type' => 'cup',
            'format' => 'knockout',
            'teams_count' => 4,
            'groups_count' => 2,
            'sort_order' => 6,
            'affects_standings' => '0',
            'is_active' => '1',
        ])->assertRedirect('/admin/competitions');

        $competition->refresh();
        $this->assertSame('knockout', $competition->format);
        $this->assertNull($competition->groups_count);

        $this->assertDatabaseHas('league_matches', ['competition' => 'super_cup_tn']);
        $this->assertDatabaseMissing('league_matches', ['competition' => 'tunisian_super_cup']);

        // Delete match then delete competition succeeds
        LeagueMatch::where('competition', 'super_cup_tn')->delete();
        $this->delete("/admin/competitions/{$competition->id}")
            ->assertRedirect('/admin/competitions');
        $this->assertDatabaseMissing('competitions', ['id' => $competition->id]);
    }

    public function test_foreign_clubs_appear_in_competitions_only_and_not_in_ligue_1(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // Create a foreign club via admin
        $this->post('/admin/clubs', [
            'short_name' => 'AHL',
            'slug' => 'al-ahly-egypt',
            'titles_count' => 0,
            'primary_color' => '#C8102E',
            'secondary_color' => '#FFFFFF',
            'name' => ['ar' => 'النادي الأهلي المصري'],
            'city' => ['ar' => 'القاهرة'],
            'stadium' => ['ar' => 'ستاد القاهرة الدولي'],
            'is_foreign' => '1',
        ])->assertRedirect('/admin/clubs');

        $foreignClub = Club::where('slug', 'al-ahly-egypt')->firstOrFail();
        $this->assertTrue($foreignClub->is_foreign);

        // Excluded from public Ligue 1 clubs page, standings, scorers, sitemap, and API clubs list
        $this->get('/tunisian-league-professional-1-clubs')
            ->assertOk()
            ->assertDontSee('النادي الأهلي المصري');

        $this->get('/tunisian-league-professional-1-standing')
            ->assertOk()
            ->assertDontSee('النادي الأهلي المصري');

        $this->get('/tunisian-league-professional-1-scorers')
            ->assertOk()
            ->assertDontSee('النادي الأهلي المصري');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('/clubs/al-ahly-egypt');

        $this->getJson('/api/v1/clubs')
            ->assertOk()
            ->assertJsonMissing(['slug' => 'al-ahly-egypt']);

        // Available in admin clubs foreign filter and in match creation dropdown with (أجنبي) label
        $this->get('/admin/clubs?type=foreign')
            ->assertOk()
            ->assertSee('النادي الأهلي المصري');

        $this->get('/admin/matches/create?competition=caf_champions_league')
            ->assertOk()
            ->assertSee('النادي الأهلي المصري (أجنبي)');

        // Can create a CAF Champions League match with the foreign club and view it publicly
        $est = Club::where('short_name', 'EST')->firstOrFail();
        $this->post('/admin/matches', [
            'competition' => 'caf_champions_league',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 1,
            'home_club_id' => $est->id,
            'away_club_id' => $foreignClub->id,
            'home_score' => 2,
            'away_score' => 1,
            'status' => 'finished',
            'kickoff_at' => now()->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        $this->get('/competitions/caf-champions-league')
            ->assertOk()
            ->assertSee('النادي الأهلي المصري');
    }

    public function test_player_profile_and_api_show_competition_stats_tabs_when_club_participates(): void
    {
        $clubs = Club::take(2)->get();
        $est = $clubs[0];
        $opponent = $clubs[1];

        $player = ClubMember::create([
            'club_id' => $est->id,
            'member_type' => 'player',
            'name' => 'يوسف البلايلي اختبار',
            'role' => 'مهاجم',
            'squad_number' => 10,
            'sort_order' => 1,
        ]);

        // Only ligue_1 match so far -> no competition tabs
        LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 1,
            'home_club_id' => $est->id,
            'away_club_id' => $opponent->id,
            'home_score' => 1,
            'away_score' => 0,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subDays(5),
            'home_squad' => ['starters' => [$player->id], 'substitutes' => []],
            'away_squad' => ['starters' => [], 'substitutes' => []],
            'scorers' => [['team' => 'home', 'player' => 'يوسف البلايلي اختبار', 'minute' => 25]],
        ]);

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertDontSee('data-player-stats-tab=', false);

        $this->getJson('/api/v1/players/' . rawurlencode($player->slug))
            ->assertOk()
            ->assertJsonCount(0, 'competition_stats');

        // Add a CAF Champions League match for the player's club
        LeagueMatch::create([
            'competition' => 'caf_champions_league',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 1,
            'home_club_id' => $est->id,
            'away_club_id' => $opponent->id,
            'home_score' => 2,
            'away_score' => 0,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subDays(2),
            'home_squad' => ['starters' => [$player->id], 'substitutes' => []],
            'away_squad' => ['starters' => [], 'substitutes' => []],
            'scorers' => [
                ['team' => 'home', 'player' => 'يوسف البلايلي اختبار', 'minute' => 12],
                ['team' => 'home', 'player' => 'يوسف البلايلي اختبار', 'minute' => 60],
            ],
        ]);

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertSee('data-player-stats-tab="all"', false)
            ->assertSee('data-player-stats-tab="ligue_1"', false)
            ->assertSee('data-player-stats-tab="caf_champions_league"', false)
            ->assertSee('كل المسابقات')
            ->assertSee('دوري أبطال أفريقيا');

        $this->getJson('/api/v1/players/' . rawurlencode($player->slug))
            ->assertOk()
            ->assertJsonPath('season_stats.matches_played', 2)
            ->assertJsonPath('season_stats.goals', 3)
            ->assertJsonPath('competition_stats.0.key', 'all')
            ->assertJsonPath('competition_stats.0.season_stats.goals', 3)
            ->assertJsonPath('competition_stats.1.key', 'ligue_1')
            ->assertJsonPath('competition_stats.1.season_stats.goals', 1)
            ->assertJsonPath('competition_stats.2.key', 'caf_champions_league')
            ->assertJsonPath('competition_stats.2.season_stats.goals', 2);
    }

    public function test_goal_commentary_shows_running_score_after_each_goal(): void
    {
        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 4,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 2,
            'away_score' => 1,
            'status' => 'finished',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subDay(),
        ]);

        \App\Models\MatchEvent::create([
            'league_match_id' => $match->id,
            'club_id' => $home->id,
            'minute' => 15,
            'event_type' => 'goal',
            'player_name' => 'لاعب 1',
            'description' => 'الهدف الأول',
        ]);

        \App\Models\MatchEvent::create([
            'league_match_id' => $match->id,
            'club_id' => $away->id,
            'minute' => 40,
            'event_type' => 'penalty_goal',
            'player_name' => 'لاعب 2',
            'description' => 'هدف التعادل',
        ]);

        \App\Models\MatchEvent::create([
            'league_match_id' => $match->id,
            'club_id' => $home->id,
            'minute' => 82,
            'event_type' => 'goal',
            'player_name' => 'لاعب 3',
            'description' => 'هدف الفوز',
        ]);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('1 - 0')
            ->assertSee('1 - 1')
            ->assertSee('2 - 1')
            ->assertSee('data-event-side="home"', false)
            ->assertSee('data-event-side="away"', false);

        $this->getJson(route('matches.events', $match))
            ->assertOk()
            ->assertJsonPath('events.0.score_after', '2 - 1')
            ->assertJsonPath('events.0.side', 'home')
            ->assertJsonPath('events.1.score_after', '1 - 1')
            ->assertJsonPath('events.1.side', 'away')
            ->assertJsonPath('events.2.score_after', '1 - 0')
            ->assertJsonPath('events.2.side', 'home');

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.events.0.score_after', '2 - 1')
            ->assertJsonPath('match.events.0.side', 'home')
            ->assertJsonPath('match.events.1.score_after', '1 - 1')
            ->assertJsonPath('match.events.1.side', 'away')
            ->assertJsonPath('match.events.2.score_after', '1 - 0');
    }

    public function test_admin_can_log_var_disallowed_goal_without_changing_score(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 6,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 0,
            'away_score' => 0,
            'status' => 'live',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subMinutes(30),
        ]);

        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'disallowed_goal',
            'minute' => 28,
            'club_id' => $home->id,
            'player_name' => 'مهاجم الاختبار',
            'description' => 'إلغاء الهدف بداعي التسلل بعد مراجعة الـ VAR.',
        ])->assertRedirect();

        $match->refresh();
        $this->assertSame(0, $match->home_score);
        $this->assertSame(0, $match->away_score);
        $this->assertEmpty($match->scorers);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('هدف ملغى بتقنية الفيديو VAR')
            ->assertSee('مهاجم الاختبار');

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.events.0.event_type', 'disallowed_goal')
            ->assertJsonPath('match.events.0.score_after', '0 - 0');

        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'disallowed_penalty',
            'minute' => 35,
            'club_id' => $away->id,
            'player_name' => 'مهاجم الضيف',
            'description' => 'إلغاء ضربة الجزاء بعد مراجعة الـ VAR.',
        ])->assertRedirect();

        $match->refresh();
        $this->assertSame(0, $match->home_score);
        $this->assertSame(0, $match->away_score);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('ضربة جزاء ملغاة بتقنية الفيديو VAR');

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.events.0.event_type', 'disallowed_penalty')
            ->assertJsonPath('match.events.0.score_after', null);

        // Log a goal then disallow it via VAR -> score & scorers are corrected back to 0 - 0
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'goal',
            'minute' => 40,
            'club_id' => $home->id,
            'player_name' => 'مهاجم الاختبار',
            'description' => 'هدف أول.',
        ])->assertRedirect();

        $match->refresh();
        $this->assertSame(1, $match->home_score);
        $this->assertCount(1, $match->scorers);

        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'disallowed_goal',
            'minute' => 42,
            'club_id' => $home->id,
            'player_name' => 'مهاجم الاختبار',
            'description' => 'تصحيح النتيجة وإلغاء الهدف بعد الـ VAR.',
        ])->assertRedirect();

        $match->refresh();
        $this->assertSame(0, $match->home_score);
        $this->assertSame(0, $match->away_score);
        $this->assertEmpty($match->scorers);

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.events.0.event_type', 'disallowed_goal')
            ->assertJsonPath('match.events.0.score_after', '0 - 0')
            ->assertJsonPath('match.events.1.event_type', 'goal')
            ->assertJsonPath('match.events.1.score_after', '1 - 0');
    }

    public function test_goal_supports_assist_player_while_penalty_ignores_assist(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 7,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 0,
            'away_score' => 0,
            'status' => 'live',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subMinutes(50),
        ]);

        // Open-play goal with assist
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'goal',
            'minute' => 18,
            'club_id' => $home->id,
            'player_name' => 'مهاجم مسجل',
            'assist_player_name' => 'صانع الألعاب',
            'description' => 'هدف جميل بعد تمريرة حاسمة.',
        ])->assertRedirect();

        // Penalty goal -> assist must be ignored
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'penalty',
            'penalty_outcome' => 'scored',
            'minute' => 55,
            'club_id' => $home->id,
            'player_name' => 'منفذ الركلة',
            'assist_player_name' => 'صانع الألعاب',
            'description' => 'هدف من ضربة جزاء.',
        ])->assertRedirect();

        $match->refresh();
        $this->assertSame(2, $match->home_score);
        $this->assertSame('صانع الألعاب', $match->scorers[0]['assist'] ?? null);
        $this->assertArrayNotHasKey('assist', $match->scorers[1]);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('تمريرة حاسمة: صانع الألعاب');

        $this->getJson(route('matches.events', $match))
            ->assertOk()
            ->assertJsonPath('events.0.assist_player_name', null)
            ->assertJsonPath('events.1.assist_player_name', 'صانع الألعاب');

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.events.0.assist_player_name', null)
            ->assertJsonPath('match.events.1.assist_player_name', 'صانع الألعاب');

        // Assisting player profile and API include assists count
        $assistPlayer = ClubMember::create([
            'club_id' => $home->id,
            'member_type' => 'player',
            'name' => 'صانع الألعاب',
            'role' => 'وسط ميدان',
            'squad_number' => 8,
            'sort_order' => 2,
        ]);

        $this->get(route('players.show', $assistPlayer))
            ->assertOk()
            ->assertSee('تمريرات حاسمة')
            ->assertSee('🎯 1');

        $this->getJson('/api/v1/players/' . rawurlencode($assistPlayer->slug))
            ->assertOk()
            ->assertJsonPath('season_stats.assists', 1)
            ->assertJsonPath('career_stats.assists', 1)
            ->assertJsonPath('appearances.0.assists', 1);
    }

    public function test_admin_can_update_commentary_event_player_and_assist(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 8,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 0,
            'away_score' => 0,
            'status' => 'live',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subMinutes(40),
        ]);

        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'goal',
            'minute' => 20,
            'club_id' => $home->id,
            'player_name' => 'لاعب قديم',
            'description' => 'هدف أول.',
        ])->assertRedirect();

        $event = \App\Models\MatchEvent::where('league_match_id', $match->id)->firstOrFail();

        $this->get(route('admin.matches.edit', $match))
            ->assertOk()
            ->assertSee(route('admin.matches.events.update', [$match, $event]), false);

        $this->put(route('admin.matches.events.update', [$match, $event]), [
            'event_type' => 'goal',
            'minute' => 21,
            'added_minute' => 0,
            'club_id' => $home->id,
            'player_name' => 'لاعب جديد',
            'assist_player_name' => 'ممرر جديد',
            'description' => 'هدف معدل مع تمريرة حاسمة.',
        ])->assertRedirect();

        $event->refresh();
        $match->refresh();

        $this->assertSame(21, $event->minute);
        $this->assertSame('لاعب جديد', $event->player_name);
        $this->assertSame('ممرر جديد', $event->assist_player_name);
        $this->assertSame('هدف معدل مع تمريرة حاسمة.', $event->description);
        $this->assertSame(1, $match->home_score);
        $this->assertSame('لاعب جديد', $match->scorers[0]['player']['ar'] ?? null);
        $this->assertSame('ممرر جديد', $match->scorers[0]['assist'] ?? null);
        $this->assertSame(21, $match->scorers[0]['minute'] ?? null);
    }

    public function test_news_article_can_link_to_competition_and_appears_on_competition_page(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin/news/create')
            ->assertOk()
            ->assertSee('المسابقة المرتبطة (اختياري)');

        $this->post('/admin/news', [
            'category' => 'international',
            'status' => 'published',
            'competition' => 'caf_champions_league',
            'author_name' => 'Admin',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'title' => ['ar' => 'خبر قرعة دوري أبطال أفريقيا'],
            'excerpt' => ['ar' => 'تفاصيل قرعة دوري أبطال أفريقيا للأندية التونسية.'],
            'body' => ['ar' => '<p>محتوى خبر دوري الأبطال</p>'],
        ])->assertRedirect('/admin/news');

        $article = NewsArticle::where('competition', 'caf_champions_league')->firstOrFail();

        $this->get(route('news.show', ['slug' => $article->slug]))
            ->assertOk()
            ->assertSee('🏆 دوري أبطال أفريقيا')
            ->assertSee(route('competitions.show', ['competitionSlug' => 'caf-champions-league']), false);

        $this->get(route('competitions.show', ['competitionSlug' => 'caf-champions-league']))
            ->assertOk()
            ->assertSee('أخبار دوري أبطال أفريقيا')
            ->assertSee('خبر قرعة دوري أبطال أفريقيا');

        $this->getJson('/api/v1/news/' . rawurlencode($article->slug))
            ->assertOk()
            ->assertJsonPath('article.competition', 'caf_champions_league')
            ->assertJsonPath('article.competition_label', 'دوري أبطال أفريقيا');
    }

    public function test_motm_candidates_and_selection_only_include_players_who_participated(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $starter = ClubMember::create([
            'club_id' => $home->id,
            'member_type' => 'player',
            'name' => 'لاعب أساسي مشارك',
            'role' => 'مهاجم',
            'squad_number' => 9,
            'sort_order' => 1,
        ]);
        $subUsed = ClubMember::create([
            'club_id' => $home->id,
            'member_type' => 'player',
            'name' => 'بديل شارك في اللعب',
            'role' => 'وسط ميدان',
            'squad_number' => 14,
            'sort_order' => 2,
        ]);
        $subUnused = ClubMember::create([
            'club_id' => $home->id,
            'member_type' => 'player',
            'name' => 'بديل لم يشارك',
            'role' => 'مدافع',
            'squad_number' => 22,
            'sort_order' => 3,
        ]);

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 10,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 1,
            'away_score' => 0,
            'status' => 'live',
            'match_phase' => 'second_half',
            'minute' => 75,
            'period_started_at' => now()->subMinutes(30),
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subMinutes(80),
            'home_squad' => [
                'starters' => [$starter->id],
                'substitutes' => [$subUsed->id, $subUnused->id],
            ],
            'away_squad' => ['starters' => [], 'substitutes' => []],
        ]);

        \App\Models\MatchEvent::create([
            'league_match_id' => $match->id,
            'club_id' => $home->id,
            'minute' => 65,
            'event_type' => 'substitution',
            'player_name' => "خروج: {$starter->name} | دخول: {$subUsed->name}",
            'description' => 'تبديل',
        ]);

        $summary = $match->motmVotesSummary();
        $candidateIds = collect($summary['candidates'])->pluck('id')->all();
        $this->assertContains($starter->id, $candidateIds);
        $this->assertContains($subUsed->id, $candidateIds);
        $this->assertNotContains($subUnused->id, $candidateIds);

        // Public web vote rejects unused bench player, accepts subbed-in player
        $this->post(route('matches.motm-vote', $match), ['club_member_id' => $subUnused->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->post(route('matches.motm-vote', $match), ['club_member_id' => $subUsed->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        // API vote rejects unused bench player with 422
        $this->postJson("/api/v1/matches/{$match->slug}/motm-vote", [
            'club_member_id' => $subUnused->id,
            'device_id' => 'device-unused-test',
        ])->assertStatus(422);

        // Admin update rejects unused bench player, accepts starter
        $this->put(route('admin.matches.update', $match), [
            'competition' => 'ligue_1',
            'season' => $match->season,
            'round' => $match->round,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 1,
            'away_score' => 0,
            'status' => 'finished',
            'kickoff_at' => $match->kickoff_at->format('Y-m-d\TH:i'),
            'home_squad' => $match->home_squad,
            'man_of_the_match' => $subUnused->name,
            'man_of_the_match_club_id' => $home->id,
        ])->assertSessionHasErrors('man_of_the_match');

        $this->put(route('admin.matches.update', $match), [
            'competition' => 'ligue_1',
            'season' => $match->season,
            'round' => $match->round,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 1,
            'away_score' => 0,
            'status' => 'finished',
            'kickoff_at' => $match->kickoff_at->format('Y-m-d\TH:i'),
            'home_squad' => $match->home_squad,
            'man_of_the_match' => $subUsed->name,
            'man_of_the_match_club_id' => $home->id,
        ])->assertRedirect('/admin/matches');

        $this->assertSame($subUsed->name, $match->fresh()->man_of_the_match);
    }

    public function test_all_admin_pages_support_search_input(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $est = Club::where('short_name', 'EST')->first() ?? $clubs[0];

        $this->get('/admin/news?q=' . urlencode('تونس'))
            ->assertOk()
            ->assertSee('name="q"', false);

        $this->get('/admin/matches?q=' . urlencode($est->short_name))
            ->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee($est->translate('name', 'ar'));

        $this->get('/admin/competitions?q=' . urlencode('أبطال'))
            ->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee('دوري أبطال أفريقيا')
            ->assertDontSee('كأس تونس');

        $this->get('/admin/scorers?q=' . urlencode('ZZZ_NO_MATCH'))
            ->assertOk()
            ->assertSee('name="q"', false);

        $this->get('/admin/transfers?q=' . urlencode('ZZZ_NO_MATCH'))
            ->assertOk()
            ->assertSee('name="q"', false);

        $this->get('/admin/clubs?q=' . urlencode($est->short_name))
            ->assertOk()
            ->assertSee('name="q"', false)
            ->assertSee($est->translate('name', 'ar'));

        $this->get('/admin/members?q=' . urlencode('ZZZ_NO_MATCH'))
            ->assertOk()
            ->assertSee('name="q"', false);
    }

    public function test_second_yellow_card_automatically_generates_red_card_commentary(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 11,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 0,
            'away_score' => 0,
            'status' => 'live',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subMinutes(60),
        ]);

        // First yellow card -> no red card yet
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'yellow_card',
            'minute' => 22,
            'club_id' => $home->id,
            'player_name' => 'لاعب الإنذارات',
            'description' => 'إنذار أول للتدخل القوي.',
        ])->assertRedirect();

        $this->assertSame(1, $match->events()->where('event_type', 'yellow_card')->count());
        $this->assertSame(0, $match->events()->where('event_type', 'red_card')->count());

        // Second yellow card -> red card commentary is automatically added
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'yellow_card',
            'minute' => 68,
            'club_id' => $home->id,
            'player_name' => 'لاعب الإنذارات',
            'description' => 'إنذار ثانٍ للاعب.',
        ])->assertRedirect();

        $this->assertSame(2, $match->events()->where('event_type', 'yellow_card')->count());
        $redCard = $match->events()->where('event_type', 'red_card')->first();
        $this->assertNotNull($redCard);
        $this->assertSame(68, $redCard->minute);
        $this->assertSame('لاعب الإنذارات', $redCard->player_name);
        $this->assertStringContainsString('الإنذار الثاني', $redCard->description);
    }

    public function test_admin_can_set_first_and_second_half_extra_time(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        LeagueMatch::where('round', 29)->delete();

        $this->post('/admin/matches', [
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 29,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 0,
            'away_score' => 0,
            'status' => 'live',
            'minute' => 46,
            'first_half_added_time' => 3,
            'added_time' => 5,
            'kickoff_at' => now()->subMinutes(47)->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        $match = LeagueMatch::where('round', 29)->latest('id')->firstOrFail();
        $this->assertSame(3, $match->first_half_added_time);
        $this->assertSame(5, $match->added_time);

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('data-first-half-added-time="3"', false)
            ->assertSee('data-added-time="5"', false);

        $this->getJson(route('matches.events', $match))
            ->assertOk()
            ->assertJsonPath('first_half_added_time', 3)
            ->assertJsonPath('added_time', 5);

        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.first_half_added_time', 3)
            ->assertJsonPath('match.added_time', 5);
    }

    public function test_commentary_events_can_be_logged_and_updated_without_extra_description(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 13,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 0,
            'away_score' => 0,
            'status' => 'live',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subMinutes(50),
        ]);

        // Goal + assist with no description
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'goal',
            'minute' => 14,
            'club_id' => $home->id,
            'player_name' => 'مهاجم 1',
            'assist_player_name' => 'صانع 1',
        ])->assertRedirect();

        // Yellow card with no description
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'yellow_card',
            'minute' => 25,
            'club_id' => $away->id,
            'player_name' => 'مدافع 2',
        ])->assertRedirect();

        // Substitution with no description
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'substitution',
            'minute' => 60,
            'club_id' => $home->id,
            'player_out' => 'مهاجم 1',
            'player_in' => 'بديل 3',
        ])->assertRedirect();

        // Missed penalty with no description
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'penalty',
            'penalty_outcome' => 'missed',
            'minute' => 75,
            'club_id' => $away->id,
            'player_name' => 'مهاجم 4',
        ])->assertRedirect();

        $this->assertSame(4, $match->events()->count());

        $this->get(route('matches.show', $match))
            ->assertOk()
            ->assertSee('مهاجم 1')
            ->assertSee('تمريرة حاسمة: صانع 1')
            ->assertSee('مدافع 2')
            ->assertSee('خروج: مهاجم 1 | دخول: بديل 3')
            ->assertSee('مهاجم 4');
    }

    public function test_admin_can_record_club_coach_replacement_with_date_and_season(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $club = Club::firstOrFail();
        $oldCoach = ClubMember::create([
            'club_id' => $club->id,
            'member_type' => 'staff',
            'name' => 'المدرب القديم',
            'role' => 'مدرب أول',
            'nationality' => 'تونسي',
            'sort_order' => 1,
        ]);

        $season = \App\Models\SiteSetting::currentSeason();

        $this->get('/admin/clubs')
            ->assertOk()
            ->assertSee('تغيير المدرب');

        $this->post(route('admin.clubs.coach-changes.store', $club), [
            'season' => $season,
            'outgoing_coach_name' => 'المدرب القديم',
            'incoming_coach_name' => 'المدرب الجديد',
            'incoming_coach_nationality' => 'فرنسي',
            'changed_at' => '2026-12-23',
            'reason' => 'فك ارتباط بالتراضي',
            'update_staff' => '1',
        ])->assertRedirect(route('admin.clubs.edit', $club) . '#coach-changes');

        $change = \App\Models\ClubCoachChange::where('club_id', $club->id)->firstOrFail();
        $this->assertSame('المدرب القديم', $change->outgoing_coach_name);
        $this->assertSame('المدرب الجديد', $change->incoming_coach_name);
        $this->assertSame('2026-12-23', $change->changed_at->format('Y-m-d'));

        // Old coach profile is preserved as former_staff (not overwritten)
        $oldCoach->refresh();
        $this->assertSame('المدرب القديم', $oldCoach->name);
        $this->assertSame('former_staff', $oldCoach->member_type);

        // New coach gets a brand-new profile assigned as head coach in staff
        $newCoach = $club->staff()->where('role', 'مدرب أول')->where('name', 'المدرب الجديد')->first();
        $this->assertNotNull($newCoach);
        $this->assertNotSame($oldCoach->id, $newCoach->id);
        $this->assertSame('فرنسي', $newCoach->nationality);

        // Visible on public club page & API
        $this->get(route('clubs.show', ['slug' => $club->slug]))
            ->assertOk()
            ->assertSee('تغييرات المدربين في الموسم')
            ->assertSee('المدرب القديم')
            ->assertSee('المدرب الجديد')
            ->assertSee('فك ارتباط بالتراضي');

        $this->getJson("/api/v1/clubs/{$club->slug}")
            ->assertOk()
            ->assertJsonPath('club.coach_changes.0.incoming_coach_name', 'المدرب الجديد')
            ->assertJsonPath('club.coach_changes.0.outgoing_coach_name', 'المدرب القديم')
            ->assertJsonPath('club.coach_changes.0.changed_at', '2026-12-23');

        // Delete coach change record
        $this->delete(route('admin.clubs.coach-changes.destroy', [$club, $change]))
            ->assertRedirect(route('admin.clubs.edit', $club) . '#coach-changes');
        $this->assertDatabaseMissing('club_coach_changes', ['id' => $change->id]);
    }

    public function test_own_goal_awards_opponent_and_excludes_player_goal_stats(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        $clubs = Club::take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];

        $defender = ClubMember::create([
            'club_id' => $home->id,
            'member_type' => 'player',
            'name' => 'مدافع هدف عكسي',
            'role' => 'مدافع',
            'squad_number' => 4,
            'sort_order' => 1,
        ]);

        $match = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'round' => 14,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'home_score' => 0,
            'away_score' => 0,
            'status' => 'live',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->subMinutes(40),
            'home_squad' => ['starters' => [$defender->id], 'substitutes' => []],
            'away_squad' => ['starters' => [], 'substitutes' => []],
        ]);

        // Home defender scores an own goal -> away_score becomes 1
        $this->post(route('admin.matches.events.store', $match), [
            'event_type' => 'own_goal',
            'minute' => 33,
            'club_id' => $home->id,
            'player_name' => $defender->name,
        ])->assertRedirect();

        $match->refresh();
        $this->assertSame(0, $match->home_score);
        $this->assertSame(1, $match->away_score);
        $this->assertSame('away', $match->scorers[0]['team'] ?? null);
        $this->assertTrue((bool) ($match->scorers[0]['own_goal'] ?? false));

        // Running score on own goal event shows 0 - 1
        $this->getJson("/api/v1/matches/{$match->slug}")
            ->assertOk()
            ->assertJsonPath('match.events.0.event_type', 'own_goal')
            ->assertJsonPath('match.events.0.score_after', '0 - 1');

        // Own goal does NOT credit the player with a personal goal
        $this->getJson('/api/v1/players/' . rawurlencode($defender->slug))
            ->assertOk()
            ->assertJsonPath('season_stats.goals', 0)
            ->assertJsonPath('career_stats.goals', 0);

        // Finishing match does NOT add own goal to LeagueScorer leaderboard
        $match->update(['status' => 'finished']);
        $match->syncScorersToLeaderboard();
        $this->assertDatabaseMissing('league_scorers', [
            'season' => $match->season,
            'player_name' => $defender->name,
        ]);
    }

    public function test_league_round_enforces_max_8_matches_one_match_per_club_and_delete_option(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // Ensure we have 16 domestic clubs (18 if needed, or create extra domestic clubs for test)
        while (Club::query()->domestic()->count() < 18) {
            $idx = Club::count() + 1;
            Club::create([
                'short_name' => "T{$idx}",
                'slug' => "test-club-{$idx}",
                'name' => ['ar' => "نادي اختبار {$idx}"],
                'city' => ['ar' => 'تونس'],
                'stadium' => ['ar' => 'ملعب اختبار'],
                'primary_color' => '#111111',
                'secondary_color' => '#FFFFFF',
                'titles_count' => 0,
                'is_foreign' => false,
            ]);
        }

        $clubs = Club::query()->domestic()->orderBy('id')->take(18)->get();
        $season = \App\Models\SiteSetting::currentSeason();
        $round = 28;

        // Clear any pre-seeded matches in round 28 for clean count
        LeagueMatch::where('competition', 'ligue_1')->where('season', $season)->where('round', $round)->delete();

        // Create 1st match: club 0 vs club 1
        $this->post('/admin/matches', [
            'competition' => 'ligue_1',
            'season' => $season,
            'round' => $round,
            'home_club_id' => $clubs[0]->id,
            'away_club_id' => $clubs[1]->id,
            'status' => 'scheduled',
            'kickoff_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect('/admin/matches');

        // Club 0 cannot play a 2nd match in the same round
        $this->post('/admin/matches', [
            'competition' => 'ligue_1',
            'season' => $season,
            'round' => $round,
            'home_club_id' => $clubs[0]->id,
            'away_club_id' => $clubs[2]->id,
            'status' => 'scheduled',
            'kickoff_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('home_club_id');

        // Create remaining 7 matches (total 8 matches in round 28)
        for ($i = 1; $i < 8; $i++) {
            $this->post('/admin/matches', [
                'competition' => 'ligue_1',
                'season' => $season,
                'round' => $round,
                'home_club_id' => $clubs[$i * 2]->id,
                'away_club_id' => $clubs[$i * 2 + 1]->id,
                'status' => 'scheduled',
                'kickoff_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            ])->assertRedirect('/admin/matches');
        }

        // 9th match in same round is rejected (max 8 matches per round)
        $this->post('/admin/matches', [
            'competition' => 'ligue_1',
            'season' => $season,
            'round' => $round,
            'home_club_id' => $clubs[16]->id,
            'away_club_id' => $clubs[17]->id,
            'status' => 'scheduled',
            'kickoff_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('round');

        // Create form includes roundUsage data and edit form includes delete match button
        $firstMatch = LeagueMatch::where('season', $season)->where('round', $round)->firstOrFail();
        $this->get('/admin/matches/create')
            ->assertOk()
            ->assertSee('round-capacity-notice', false);

        $this->get(route('admin.matches.edit', $firstMatch))
            ->assertOk()
            ->assertSee('delete-match-form', false)
            ->assertSee('حذف المباراة');

        // Delete match via delete route
        $this->delete(route('admin.matches.destroy', $firstMatch))
            ->assertRedirect('/admin/matches');
        $this->assertDatabaseMissing('league_matches', ['id' => $firstMatch->id]);
    }

    public function test_admin_can_audit_existing_matches_and_round_constraints(): void
    {
        $admin = User::where('email', 'admin@tunisieleague.tn')->firstOrFail();
        $this->actingAs($admin);

        // Both dashboard and matches index show the global audit button
        $this->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.matches.audit-constraints'), false);

        $this->get('/admin/matches')
            ->assertOk()
            ->assertSee(route('admin.matches.audit-constraints'), false);

        // Clean seeded matches pass audit
        $this->from('/admin/matches')
            ->post(route('admin.matches.audit-constraints'))
            ->assertRedirect('/admin/matches')
            ->assertSessionHas('success');

        // Insert a conflicting duplicate-club match in round 27
        $clubs = Club::query()->domestic()->take(3)->get();
        $season = \App\Models\SiteSetting::currentSeason();
        LeagueMatch::where('round', 27)->where('season', $season)->delete();

        LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => $season,
            'round' => 27,
            'home_club_id' => $clubs[0]->id,
            'away_club_id' => $clubs[1]->id,
            'status' => 'scheduled',
            'venue' => ['ar' => 'ملعب 1'],
            'kickoff_at' => now()->addDay(),
        ]);

        LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => $season,
            'round' => 27,
            'home_club_id' => $clubs[0]->id,
            'away_club_id' => $clubs[2]->id,
            'status' => 'scheduled',
            'venue' => ['ar' => 'ملعب 2'],
            'kickoff_at' => now()->addDay(),
        ]);

        $response = $this->followingRedirects()
            ->from('/admin/matches')
            ->post(route('admin.matches.audit-constraints'));

        $response->assertOk()
            ->assertSee('نتائج فحص قيود الجولات والمباريات')
            ->assertSee('الجولة 27')
            ->assertSee($clubs[0]->translate('name', 'ar'));
    }

    public function test_upcoming_match_shows_club_comparison_widget_with_position_and_last_5_results(): void
    {
        $clubs = Club::query()->domestic()->take(2)->get();
        $home = $clubs[0];
        $away = $clubs[1];
        $season = \App\Models\SiteSetting::currentSeason();

        $upcoming = LeagueMatch::create([
            'competition' => 'ligue_1',
            'season' => $season,
            'round' => 30,
            'home_club_id' => $home->id,
            'away_club_id' => $away->id,
            'status' => 'scheduled',
            'venue' => ['ar' => 'ملعب رادس'],
            'kickoff_at' => now()->addDays(5),
        ]);

        $this->get(route('matches.show', $upcoming))
            ->assertOk()
            ->assertSee('id="pre-match-comparison"', false)
            ->assertSee('id="pre-match-charts"', false)
            ->assertSee('مقارنة الفريقين قبل المباراة')
            ->assertSee('مقارنة الإحصائيات والرسوم البيانية')
            ->assertSee('الأهداف المسجلة')
            ->assertSee('الأهداف المستقبلة')
            ->assertSee('فوز على ملعبه (Home)')
            ->assertSee('المركز #');

        $this->getJson("/api/v1/matches/{$upcoming->slug}")
            ->assertOk()
            ->assertJsonPath('match.pre_match_comparison.home.club_id', $home->id)
            ->assertJsonPath('match.pre_match_comparison.away.club_id', $away->id)
            ->assertJsonStructure([
                'match' => [
                    'pre_match_comparison' => [
                        'home' => [
                            'club_id',
                            'position',
                            'points',
                            'last_five',
                            'stats' => ['points', 'won', 'drawn', 'lost', 'goals_for', 'goals_against', 'home_won', 'away_won', 'clean_sheets', 'win_rate'],
                        ],
                        'away' => [
                            'club_id',
                            'position',
                            'points',
                            'last_five',
                            'stats' => ['points', 'won', 'drawn', 'lost', 'goals_for', 'goals_against', 'home_won', 'away_won', 'clean_sheets', 'win_rate'],
                        ],
                    ],
                ],
            ]);
    }

    public function test_foreign_player_displays_english_name_when_present_while_tunisian_displays_arabic(): void
    {
        $club = Club::query()->domestic()->firstOrFail();

        $foreignWithEn = ClubMember::create([
            'club_id' => $club->id,
            'member_type' => 'player',
            'name' => 'رودريغو رودريغيز',
            'name_en' => 'Rodrigo Rodrigues',
            'role' => 'مهاجم',
            'nationality' => 'البرازيل',
            'squad_number' => 99,
            'sort_order' => 1,
        ]);

        $foreignWithoutEn = ClubMember::create([
            'club_id' => $club->id,
            'member_type' => 'player',
            'name' => 'يان ساسي',
            'name_en' => null,
            'role' => 'جناح أيمن',
            'nationality' => 'البرازيل',
            'squad_number' => 98,
            'sort_order' => 2,
        ]);

        $tunisianWithEn = ClubMember::create([
            'club_id' => $club->id,
            'member_type' => 'player',
            'name' => 'ياسين مرياح',
            'name_en' => 'Yassine Meriah',
            'role' => 'مدافع',
            'nationality' => 'تونس',
            'squad_number' => 97,
            'sort_order' => 3,
        ]);

        $this->assertSame('Rodrigo Rodrigues', $foreignWithEn->displayName());
        $this->assertSame('يان ساسي', $foreignWithoutEn->displayName());
        $this->assertSame('ياسين مرياح', $tunisianWithEn->displayName());

        $this->get(route('players.show', $foreignWithEn))
            ->assertOk()
            ->assertSee('<h1 class="mt-2 text-2xl font-black text-slate-900 sm:text-3xl">Rodrigo Rodrigues</h1>', false)
            ->assertSee('FWD');

        $this->get(route('clubs.show', ['slug' => $club->slug]))
            ->assertOk()
            ->assertSee('Rodrigo Rodrigues')
            ->assertSee('FWD')
            ->assertSee('DEF');

        $this->getJson('/api/v1/players/' . rawurlencode($foreignWithEn->slug))
            ->assertOk()
            ->assertJsonPath('player.name', 'Rodrigo Rodrigues')
            ->assertJsonPath('player.name_ar', 'رودريغو رودريغيز')
            ->assertJsonPath('player.name_en', 'Rodrigo Rodrigues')
            ->assertJsonPath('player.role_en', 'Forward');

        $this->getJson('/api/v1/players/' . rawurlencode($tunisianWithEn->slug))
            ->assertOk()
            ->assertJsonPath('player.name', 'ياسين مرياح')
            ->assertJsonPath('player.role_en', 'Defender');
    }

    public function test_web_motm_voting_shows_all_participating_players_from_both_clubs(): void
    {
        $match = LeagueMatch::where('status', 'scheduled')->firstOrFail();

        $homeIds = [];
        $awayIds = [];
        $expectedNames = [];

        for ($i = 1; $i <= 6; $i++) {
            $homePlayer = ClubMember::create([
                'club_id' => $match->home_club_id,
                'name' => "لاعب محلي {$i}",
                'member_type' => 'player',
                'role' => 'لاعب وسط',
                'squad_number' => 50 + $i,
            ]);
            $awayPlayer = ClubMember::create([
                'club_id' => $match->away_club_id,
                'name' => "لاعب ضيف {$i}",
                'member_type' => 'player',
                'role' => 'مدافع',
                'squad_number' => 60 + $i,
            ]);

            $homeIds[] = $homePlayer->id;
            $awayIds[] = $awayPlayer->id;
            $expectedNames[] = $homePlayer->name;
            $expectedNames[] = $awayPlayer->name;
        }

        $match->update([
            'status' => 'live',
            'match_phase' => 'second_half',
            'period_started_at' => now()->subMinutes(29),
            'home_score' => 1,
            'away_score' => 1,
            'home_squad' => ['starters' => $homeIds, 'substitutes' => []],
            'away_squad' => ['starters' => $awayIds, 'substitutes' => []],
        ]);

        $response = $this->get(route('matches.show', $match));
        $response->assertOk()
            ->assertSee('الكل (12)')
            ->assertSee('id="motm-candidate-search"', false);

        foreach ($expectedNames as $name) {
            $response->assertSee($name);
        }
    }

    public function test_scorers_list_excludes_players_with_zero_goals(): void
    {
        $club = Club::query()->domestic()->firstOrFail();

        LeagueScorer::create([
            'club_id' => $club->id,
            'player_name' => 'هداف بأهداف',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'goals' => 3,
            'assists' => 1,
            'matches_played' => 5,
            'penalties' => 0,
        ]);

        LeagueScorer::create([
            'club_id' => $club->id,
            'player_name' => 'لاعب بدون أهداف',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'goals' => 0,
            'assists' => 4,
            'matches_played' => 5,
            'penalties' => 0,
        ]);

        $this->get(route('scorers.index'))
            ->assertOk()
            ->assertSee('هداف بأهداف')
            ->assertDontSee('لاعب بدون أهداف');

        $this->getJson('/api/v1/scorers')
            ->assertOk()
            ->assertJsonFragment(['player_name' => 'هداف بأهداف'])
            ->assertJsonMissing(['player_name' => 'لاعب بدون أهداف']);
    }

    public function test_club_page_shows_current_position_last_five_and_best_goalers_cards(): void
    {
        $club = Club::query()->domestic()->firstOrFail();

        $this->get(route('clubs.show', ['slug' => $club->slug]))
            ->assertOk()
            ->assertSee('المركز الحالي وآخر 5 مباريات')
            ->assertSee('أفضل هدافي الفريق')
            ->assertSee('المركز: #');
    }

    public function test_scorers_list_shows_foreign_player_english_name_when_present(): void
    {
        $club = Club::query()->domestic()->firstOrFail();

        ClubMember::create([
            'club_id' => $club->id,
            'member_type' => 'player',
            'name' => 'رودريغو هداف',
            'name_en' => 'Rodrigo Scorer',
            'role' => 'مهاجم',
            'nationality' => 'البرازيل',
            'squad_number' => 98,
        ]);

        LeagueScorer::create([
            'club_id' => $club->id,
            'player_name' => 'رودريغو هداف',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'goals' => 25,
            'assists' => 2,
            'matches_played' => 10,
            'penalties' => 0,
        ]);

        $this->get(route('scorers.index'))
            ->assertOk()
            ->assertSee('Rodrigo Scorer')
            ->assertDontSee('رودريغو هداف');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Rodrigo Scorer');

        $this->getJson('/api/v1/scorers')
            ->assertOk()
            ->assertJsonFragment(['player_name' => 'Rodrigo Scorer']);
    }

    public function test_scorers_list_excludes_foreign_clubs_and_competition_matches(): void
    {
        $foreignClub = Club::create([
            'name' => ['ar' => 'نادي أجنبي', 'en' => 'Foreign FC'],
            'short_name' => 'FFC',
            'slug' => 'foreign-fc',
            'city' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
            'stadium' => ['ar' => 'ملعب أجنبي', 'en' => 'Foreign Stadium'],
            'founded_year' => 1950,
            'titles_count' => 1,
            'primary_color' => '#111111',
            'secondary_color' => '#FFFFFF',
            'is_foreign' => true,
        ]);

        LeagueScorer::create([
            'club_id' => $foreignClub->id,
            'player_name' => 'هداف أجنبي خارج الدوري',
            'season' => \App\Models\SiteSetting::currentSeason(),
            'goals' => 30,
            'assists' => 5,
            'matches_played' => 10,
            'penalties' => 0,
        ]);

        $this->get(route('scorers.index'))
            ->assertOk()
            ->assertDontSee('هداف أجنبي خارج الدوري');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('هداف أجنبي خارج الدوري');

        $this->getJson('/api/v1/scorers')
            ->assertOk()
            ->assertJsonMissing(['player_name' => 'هداف أجنبي خارج الدوري']);
    }
}
