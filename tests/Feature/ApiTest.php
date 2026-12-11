<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\NewsArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_api_v1_endpoints_return_expected_json_structures(): void
    {
        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonStructure([
                'season',
                'featured_news',
                'latest_news',
                'today_matches',
                'current_round_matches',
                'standings_preview',
                'top_scorers',
                'transfers',
            ]);

        $this->getJson('/api/v1/news')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'last_page', 'has_more']);

        $article = NewsArticle::published()->firstOrFail();
        $this->getJson('/api/v1/news/' . urlencode($article->slug))
            ->assertOk()
            ->assertJsonPath('article.slug', $article->slug);

        $this->getJson('/api/v1/results')
            ->assertOk()
            ->assertJsonStructure(['season', 'rounds', 'today_matches', 'current_round_matches', 'last_round_matches']);

        $match = LeagueMatch::firstOrFail();
        $this->getJson("/api/v1/rounds/{$match->round}/{$match->season}")
            ->assertOk()
            ->assertJsonPath('round', $match->round);

        $this->getJson('/api/v1/matches/' . $match->slug)
            ->assertOk()
            ->assertJsonPath('match.slug', $match->slug);

        $this->getJson('/api/v1/standings')
            ->assertOk()
            ->assertJsonStructure(['season', 'standings']);

        $this->getJson('/api/v1/scorers')
            ->assertOk()
            ->assertJsonStructure(['season', 'scorers']);

        $this->getJson('/api/v1/transfers')
            ->assertOk()
            ->assertJsonStructure(['transfers']);

        $club = Club::firstOrFail();
        $this->getJson('/api/v1/clubs')
            ->assertOk()
            ->assertJsonStructure(['clubs']);

        $this->getJson('/api/v1/clubs/' . $club->slug)
            ->assertOk()
            ->assertJsonPath('club.slug', $club->slug)
            ->assertJsonStructure(['club', 'matches', 'has_more_matches', 'news', 'transfers']);

        $player = ClubMember::where('member_type', 'player')->firstOrFail();
        $this->getJson('/api/v1/players/' . urlencode($player->slug))
            ->assertOk()
            ->assertJsonPath('player.slug', $player->slug)
            ->assertJsonStructure(['player', 'current_season', 'season_stats', 'career_stats']);
    }
}
