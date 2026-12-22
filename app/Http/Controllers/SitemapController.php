<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\NewsArticle;
use App\Models\SiteSetting;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'changefreq' => 'hourly', 'priority' => '1.0'],
            ['loc' => route('news.index'), 'changefreq' => 'hourly', 'priority' => '0.9'],
            ['loc' => route('results.index'), 'changefreq' => 'hourly', 'priority' => '0.9'],
            ['loc' => route('standings.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => route('scorers.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('transfers.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('clubs.index'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('pages.about'), 'changefreq' => 'monthly', 'priority' => '0.3'],
            ['loc' => route('pages.privacy'), 'changefreq' => 'monthly', 'priority' => '0.3'],
            ['loc' => route('pages.terms'), 'changefreq' => 'monthly', 'priority' => '0.3'],
        ]);

        foreach (LeagueMatch::competitionsMap(onlyActive: true) as $compMeta) {
            $urls->push([
                'loc' => route('competitions.show', ['competitionSlug' => $compMeta['slug']]),
                'changefreq' => 'daily',
                'priority' => '0.8',
            ]);
        }

        foreach (NewsController::VALID_CATEGORIES as $cat) {
            $urls->push([
                'loc' => route('news.category', ['categorySlug' => str_replace('_', '-', $cat)]),
                'changefreq' => 'daily',
                'priority' => '0.8',
            ]);
        }

        NewsArticle::query()
            ->published()
            ->whereNotNull('slug')
            ->latest('published_at')
            ->get(['slug', 'updated_at', 'published_at'])
            ->each(function (NewsArticle $article) use ($urls): void {
                $urls->push([
                    'loc' => route('news.show', ['slug' => $article->slug]),
                    'lastmod' => ($article->updated_at ?? $article->published_at)?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ]);
            });

        Club::query()
            ->domestic()
            ->whereNotNull('slug')
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->each(function (Club $club) use ($urls): void {
                $urls->push([
                    'loc' => route('clubs.show', ['slug' => $club->slug]),
                    'lastmod' => $club->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ]);
                $urls->push([
                    'loc' => route('scorers.index', ['club' => $club->slug]),
                    'lastmod' => $club->updated_at?->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.6',
                ]);
            });

        LeagueMatch::query()
            ->selectRaw('round, season, MAX(updated_at) as last_updated')
            ->groupBy('round', 'season')
            ->orderBy('season')
            ->orderBy('round')
            ->get()
            ->each(function ($row) use ($urls): void {
                $season = $row->season ?: SiteSetting::currentSeason();
                $urls->push([
                    'loc' => route('rounds.show', ['round' => $row->round, 'season' => $season]),
                    'lastmod' => $row->last_updated ? Carbon::parse($row->last_updated)->toAtomString() : null,
                    'changefreq' => 'daily',
                    'priority' => '0.7',
                ]);
            });

        LeagueMatch::query()
            ->whereNotNull('slug')
            ->orderByDesc('kickoff_at')
            ->get(['slug', 'updated_at'])
            ->each(function (LeagueMatch $match) use ($urls): void {
                $urls->push([
                    'loc' => route('matches.show', $match),
                    'lastmod' => $match->updated_at?->toAtomString(),
                    'changefreq' => 'daily',
                    'priority' => '0.7',
                ]);
            });

        ClubMember::query()
            ->where('member_type', 'player')
            ->whereNotNull('slug')
            ->orderBy('id')
            ->get(['slug', 'updated_at'])
            ->each(function (ClubMember $player) use ($urls): void {
                $urls->push([
                    'loc' => route('players.show', $player),
                    'lastmod' => $player->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                ]);
            });

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
