<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('category')->toString();
        $search = trim($request->string('q')->toString());

        $articles = NewsArticle::query()
            ->published()
            ->with(['club', 'leagueMatch.homeClub', 'leagueMatch.awayClub'])
            ->when($category && $category !== 'all', fn ($q) => $q->where('category', $category))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('news.index', compact('articles', 'category', 'search'));
    }

    public function show(string $slug): View
    {
        $article = NewsArticle::query()
            ->published()
            ->with(['club', 'leagueMatch.homeClub', 'leagueMatch.awayClub'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = NewsArticle::query()
            ->published()
            ->with('club')
            ->where('id', '!=', $article->id)
            ->where('category', $article->category)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('news.show', compact('article', 'related'));
    }
}
