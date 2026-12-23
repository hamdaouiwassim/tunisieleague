<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueMatch;
use App\Models\NewsArticle;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function __construct(private readonly ImageService $images)
    {
    }
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());

        $articles = NewsArticle::query()
            ->with(['club', 'leagueMatch.homeClub', 'leagueMatch.awayClub'])
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('author_name', 'like', $like)
                        ->orWhereHas('club', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('short_name', 'like', $like));
                });
            })
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.news.index', compact('articles', 'q'));
    }

    public function create(): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();
        $matches = $this->recentMatches();
        $players = $this->clubPlayers();

        return view('admin.news.form', [
            'article' => new NewsArticle([
                'status' => 'published',
                'published_at' => now(),
                'reading_minutes' => 1,
            ]),
            'clubs' => $clubs,
            'matches' => $matches,
            'players' => $players,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateArticle($request);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $this->images->storeAsWebp(
                $request->file('thumbnail'),
                'thumbnails',
                quality: 72,
                maxWidth: 1200,
                maxHeight: 900,
                maxBytes: 102400
            );
        }

        NewsArticle::create($data);

        return redirect()->route('admin.news.index')->with('success', 'تم نشر المقال بنجاح.');
    }

    public function edit(NewsArticle $news): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();
        $matches = $this->recentMatches();
        $players = $this->clubPlayers();

        return view('admin.news.form', [
            'article' => $news,
            'clubs' => $clubs,
            'matches' => $matches,
            'players' => $players,
        ]);
    }

    public function update(Request $request, NewsArticle $news): RedirectResponse
    {
        $data = $this->validateArticle($request, $news);

        if ($request->boolean('remove_thumbnail') && $news->thumbnail_path) {
            Storage::disk('public')->delete($news->thumbnail_path);
            $data['thumbnail_path'] = null;
        }

        if ($request->hasFile('thumbnail')) {
            if ($news->thumbnail_path) {
                Storage::disk('public')->delete($news->thumbnail_path);
            }
            $data['thumbnail_path'] = $this->images->storeAsWebp(
                $request->file('thumbnail'),
                'thumbnails',
                quality: 72,
                maxWidth: 1200,
                maxHeight: 900,
                maxBytes: 102400
            );
        }

        $news->update($data);

        return redirect()->route('admin.news.index')->with('success', 'تم تحديث المقال بنجاح.');
    }

    public function destroy(NewsArticle $news): RedirectResponse
    {
        if ($news->thumbnail_path) {
            Storage::disk('public')->delete($news->thumbnail_path);
        }

        $news->delete();

        return redirect()->route('admin.news.index')->with('success', 'تم حذف المقال بنجاح.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $articles = NewsArticle::whereIn('id', $validated['ids'])->get();
        foreach ($articles as $article) {
            if ($article->thumbnail_path) {
                Storage::disk('public')->delete($article->thumbnail_path);
            }
            $article->delete();
        }

        return redirect()->route('admin.news.index')->with('success', 'تم حذف المقالات المحددة بنجاح.');
    }

    public function compressThumbnails(): RedirectResponse
    {
        $compressed = 0;
        $articles = NewsArticle::query()
            ->whereNotNull('thumbnail_path')
            ->get();

        foreach ($articles as $article) {
            $newPath = $this->images->recompressStoredAsWebp(
                $article->thumbnail_path,
                'thumbnails',
                quality: 72,
                maxWidth: 1200,
                maxHeight: 900,
                maxBytes: 102400
            );

            if ($newPath !== null) {
                $article->update(['thumbnail_path' => $newPath]);
                $compressed++;
            }
        }

        $message = $compressed > 0
            ? "تم ضغط وتحسين {$compressed} صورة مصغرة بنجاح."
            : 'جميع الصور المصغرة مضغوطة ومحسّنة بالفعل.';

        return redirect()->route('admin.news.index')->with('success', $message);
    }

    private function recentMatches()
    {
        return LeagueMatch::query()
            ->with(['homeClub', 'awayClub'])
            ->orderByDesc('kickoff_at')
            ->limit(300)
            ->get();
    }

    private function clubPlayers()
    {
        return ClubMember::query()
            ->with('club')
            ->where('member_type', 'player')
            ->orderBy('name')
            ->get();
    }

    private function validateArticle(Request $request, ?NewsArticle $article = null): array
    {
        $validated = $request->validate([
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('news_articles', 'slug')->ignore($article?->id)],
            'category' => ['required', Rule::in(['match_report', 'club_news', 'national_team', 'analysis', 'international'])],
            'status' => ['nullable', Rule::in(NewsArticle::STATUSES)],
            'club_id' => ['nullable', 'exists:clubs,id'],
            'league_match_id' => ['nullable', 'exists:league_matches,id'],
            'club_member_id' => ['nullable', 'exists:club_members,id'],
            'competition' => ['nullable', Rule::in(array_keys(LeagueMatch::competitionsMap()))],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
            'remove_thumbnail' => ['nullable', 'boolean'],
            'author_name' => ['required', 'string', 'max:100'],
            'reading_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
            'published_at' => ['required', 'date'],
            'title.ar' => ['required', 'string', 'max:255'],
            'excerpt.ar' => ['required', 'string'],
            'body.ar' => ['required', 'string'],
        ]);

        $validated['body']['ar'] = $this->sanitizeHtml($validated['body']['ar']);
        $validated['status'] = $validated['status'] ?? 'published';
        $validated['reading_minutes'] = NewsArticle::calculateReadingMinutes($validated['body']['ar']);
        $validated['is_featured'] = $request->boolean('is_featured');
        if ($validated['category'] === 'match_report') {
            $validated['club_id'] = null;
        } else {
            $validated['league_match_id'] = null;
        }
        $oldTitle = (string) ($article?->title['ar'] ?? '');
        $newTitle = (string) $validated['title']['ar'];
        $submittedSlug = trim((string) ($validated['slug'] ?? ''));

        if (
            $submittedSlug === ''
            || ($article !== null && $newTitle !== $oldTitle && $submittedSlug === (string) $article->slug)
        ) {
            $validated['slug'] = NewsArticle::generateArabicSlug($newTitle, $article?->id);
        }

        return $validated;
    }

    private function sanitizeHtml(string $html): string
    {
        $allowedTags = '<p><br><strong><b><em><i><u><s><h2><h3><h4><ul><ol><li><blockquote><a><span><table><thead><tbody><tfoot><tr><th><td>';
        $clean = strip_tags($html, $allowedTags);
        $clean = str_replace(['&nbsp;', "\xC2\xA0"], ' ', $clean);
        $clean = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]*)/iu', '', $clean) ?? $clean;
        $clean = preg_replace('/href\s*=\s*("|\')\s*(javascript|data):[^"\']*\1/iu', 'href="#"', $clean) ?? $clean;

        return trim($clean);
    }
}
