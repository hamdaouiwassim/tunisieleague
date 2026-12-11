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

        $this->getJson("/api/v1/notifications/feed?club_ids={$club->id}&match_ids={$match->id}")
            ->assertOk()
            ->assertJsonStructure(['news', 'matches', 'results', 'commentary', 'motm_open']);

        $liveMatch = LeagueMatch::where('status', 'live')->first() ?? $match;
        $liveMatch->update([
            'status' => 'live',
            'match_phase' => 'second_half',
            'period_started_at' => now()->subMinutes(27), // 45 + 27 = 72'
        ]);

        $matchPlayer = ClubMember::where('member_type', 'player')
            ->whereIn('club_id', [$liveMatch->home_club_id, $liveMatch->away_club_id])
            ->first();

        if ($matchPlayer) {
            // Before 70', voting is closed
            $liveMatch->update([
                'match_phase' => 'first_half',
                'period_started_at' => now()->subMinutes(20),
            ]);
            $this->postJson("/api/v1/matches/{$liveMatch->slug}/motm-vote", [
                'club_member_id' => $matchPlayer->id,
                'device_id' => 'test-android-device-0',
            ])->assertStatus(422);

            // At >= 70', voting is open
            $liveMatch->update([
                'match_phase' => 'second_half',
                'period_started_at' => now()->subMinutes(27),
            ]);

            $this->postJson("/api/v1/matches/{$liveMatch->slug}/motm-vote", [
                'club_member_id' => $matchPlayer->id,
                'device_id' => 'test-android-device-1',
            ])
                ->assertOk()
                ->assertJsonPath('motm_votes.voting_open', true)
                ->assertJsonPath('motm_votes.total_votes', 1)
                ->assertJsonPath('motm_votes.user_vote_member_id', $matchPlayer->id);

            $otherPlayer = ClubMember::where('member_type', 'player')
                ->whereIn('club_id', [$liveMatch->home_club_id, $liveMatch->away_club_id])
                ->where('id', '!=', $matchPlayer->id)
                ->first();

            if ($otherPlayer) {
                $this->postJson("/api/v1/matches/{$liveMatch->slug}/motm-vote", [
                    'club_member_id' => $otherPlayer->id,
                    'device_id' => 'test-android-device-1',
                ])
                    ->assertStatus(409)
                    ->assertJsonPath('motm_votes.user_vote_member_id', $matchPlayer->id);
            }

            // Expired (> 5 minutes after finish) rejects new votes
            $liveMatch->status = 'finished';
            $liveMatch->updated_at = now()->subMinutes(10);
            $liveMatch->save(['timestamps' => false]);

            $this->postJson("/api/v1/matches/{$liveMatch->slug}/motm-vote", [
                'club_member_id' => $matchPlayer->id,
                'device_id' => 'test-android-device-2',
            ])->assertStatus(422);
        }
    }
}
