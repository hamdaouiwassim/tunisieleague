<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMember;
use App\Models\LeagueScorer;
use App\Models\SiteSetting;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ScorerController extends Controller
{
    public function __construct(private readonly ImageService $images)
    {
    }
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());

        $scorers = LeagueScorer::query()
            ->with('club')
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('player_name', 'like', $like)
                        ->orWhere('season', 'like', $like)
                        ->orWhereHas('club', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('short_name', 'like', $like));
                });
            })
            ->orderByDesc('goals')
            ->orderByDesc('assists')
            ->paginate(20)
            ->withQueryString();

        return view('admin.scorers.index', compact('scorers', 'q'));
    }

    public function create(): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();
        $scorer = new LeagueScorer([
            'season' => SiteSetting::currentSeason(),
            'club_id' => $clubs->first()?->id,
            'goals' => 0,
            'assists' => 0,
            'penalties' => 0,
            'matches_played' => 0,
        ]);

        return view('admin.scorers.form', [
            'scorer' => $scorer,
            'clubs' => $clubs,
            'clubPlayersByClub' => $this->clubPlayersByClub(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateScorer($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->images->storeAsWebp(
                $request->file('photo'),
                'scorers',
                quality: 75,
                maxWidth: 600,
                maxHeight: 600,
                maxBytes: 61440
            );
        }

        LeagueScorer::create($data);

        return redirect()->route('admin.scorers.index')->with('success', 'تمت إضافة الهداف بنجاح.');
    }

    public function edit(LeagueScorer $scorer): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();

        return view('admin.scorers.form', [
            'scorer' => $scorer,
            'clubs' => $clubs,
            'clubPlayersByClub' => $this->clubPlayersByClub(),
        ]);
    }

    private function clubPlayersByClub(): array
    {
        return ClubMember::query()
            ->where('member_type', 'player')
            ->orderBy('squad_number')
            ->orderBy('name')
            ->get()
            ->groupBy('club_id')
            ->map(fn ($members) => $members->map(fn (ClubMember $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'number' => $m->squad_number,
                'role' => $m->role,
            ])->values()->all())
            ->all();
    }

    public function update(Request $request, LeagueScorer $scorer): RedirectResponse
    {
        $data = $this->validateScorer($request);

        if ($request->boolean('remove_photo') && $scorer->photo_path) {
            Storage::disk('public')->delete($scorer->photo_path);
            $data['photo_path'] = null;
        }

        if ($request->hasFile('photo')) {
            if ($scorer->photo_path) {
                Storage::disk('public')->delete($scorer->photo_path);
            }
            $data['photo_path'] = $this->images->storeAsWebp(
                $request->file('photo'),
                'scorers',
                quality: 75,
                maxWidth: 600,
                maxHeight: 600,
                maxBytes: 61440
            );
        }

        $scorer->update($data);

        return redirect()->route('admin.scorers.index')->with('success', 'تم تحديث بيانات الهداف بنجاح.');
    }

    public function compressPhotos(): RedirectResponse
    {
        $compressed = 0;
        $scorers = LeagueScorer::query()->whereNotNull('photo_path')->get();

        foreach ($scorers as $scorer) {
            $newPath = $this->images->recompressStoredAsWebp(
                $scorer->photo_path,
                'scorers',
                quality: 75,
                maxWidth: 600,
                maxHeight: 600,
                maxBytes: 61440
            );

            if ($newPath !== null) {
                $scorer->update(['photo_path' => $newPath]);
                $compressed++;
            }
        }

        $message = $compressed > 0
            ? "تم ضغط وتحسين {$compressed} صورة هداف بنجاح."
            : 'جميع صور الهدافين مضغوطة ومحسّنة بالفعل.';

        return redirect()->route('admin.scorers.index')->with('success', $message);
    }

    public function destroy(LeagueScorer $scorer): RedirectResponse
    {
        if ($scorer->photo_path) {
            Storage::disk('public')->delete($scorer->photo_path);
        }

        $scorer->delete();

        return redirect()->route('admin.scorers.index')->with('success', 'تم حذف الهداف بنجاح.');
    }

    public function destroyAll(): RedirectResponse
    {
        LeagueScorer::query()
            ->whereNotNull('photo_path')
            ->pluck('photo_path')
            ->each(fn (string $path) => Storage::disk('public')->delete($path));

        LeagueScorer::query()->delete();

        return redirect()->route('admin.scorers.index')->with('success', 'تم حذف جميع الهدافين بنجاح.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $scorers = LeagueScorer::whereIn('id', $validated['ids'])->get();
        foreach ($scorers as $scorer) {
            if ($scorer->photo_path) {
                Storage::disk('public')->delete($scorer->photo_path);
            }
            $scorer->delete();
        }

        return redirect()->route('admin.scorers.index')->with('success', 'تم حذف الهدافين المحددين بنجاح.');
    }

    private function validateScorer(Request $request): array
    {
        return $request->validate([
            'season' => ['required', 'string', 'max:20'],
            'club_id' => ['required', 'exists:clubs,id'],
            'player_name' => ['required', 'string', 'max:150'],
            'goals' => ['required', 'integer', 'min:0', 'max:200'],
            'assists' => ['required', 'integer', 'min:0', 'max:200'],
            'penalties' => ['required', 'integer', 'min:0', 'max:100'],
            'matches_played' => ['required', 'integer', 'min:0', 'max:100'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);
    }
}
