<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\LeagueMatch;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function __construct(private readonly ImageService $images)
    {
    }

    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());

        $competitions = Competition::query()
            ->withCount('matches')
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('short_name', 'like', $like)
                        ->orWhere('key', 'like', $like)
                        ->orWhere('slug', 'like', $like);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.competitions.index', compact('competitions', 'q'));
    }

    public function create(): View
    {
        return view('admin.competitions.form', [
            'competition' => new Competition([
                'type' => 'league',
                'format' => 'league',
                'home_and_away' => true,
                'points_win' => 3,
                'points_draw' => 1,
                'affects_standings' => false,
                'is_active' => true,
                'sort_order' => (int) Competition::query()->max('sort_order') + 1,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCompetition($request);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $this->images->storeAsWebp(
                $request->file('logo'),
                'competitions',
                quality: 75,
                maxWidth: 512,
                maxHeight: 512,
                maxBytes: 61440
            );
        }

        Competition::create($data);

        return redirect()->route('admin.competitions.index')->with('success', 'تمت إضافة البطولة / المسابقة بنجاح.');
    }

    public function edit(Competition $competition): View
    {
        return view('admin.competitions.form', compact('competition'));
    }

    public function update(Request $request, Competition $competition): RedirectResponse
    {
        $data = $this->validateCompetition($request, $competition);
        $oldKey = $competition->key;

        if ($request->boolean('remove_logo') && $competition->logo_path) {
            if (! str_starts_with($competition->logo_path, 'images/')) {
                Storage::disk('public')->delete($competition->logo_path);
            }
            $data['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($competition->logo_path && ! str_starts_with($competition->logo_path, 'images/')) {
                Storage::disk('public')->delete($competition->logo_path);
            }
            $data['logo_path'] = $this->images->storeAsWebp(
                $request->file('logo'),
                'competitions',
                quality: 75,
                maxWidth: 512,
                maxHeight: 512,
                maxBytes: 61440
            );
        }

        DB::transaction(function () use ($competition, $data, $oldKey): void {
            $competition->update($data);

            if ($oldKey !== $data['key']) {
                LeagueMatch::query()
                    ->where('competition', $oldKey)
                    ->update(['competition' => $data['key']]);
            }
        });

        return redirect()->route('admin.competitions.index')->with('success', 'تم تحديث بيانات البطولة / المسابقة بنجاح.');
    }

    public function destroy(Competition $competition): RedirectResponse
    {
        if ($competition->matches()->exists()) {
            return redirect()
                ->route('admin.competitions.index')
                ->withErrors(['competition' => 'لا يمكن حذف هذه المسابقة لأنها مرتبطة بمباريات حالية.']);
        }

        if ($competition->logo_path && ! str_starts_with($competition->logo_path, 'images/')) {
            Storage::disk('public')->delete($competition->logo_path);
        }

        $competition->delete();

        return redirect()->route('admin.competitions.index')->with('success', 'تم حذف البطولة / المسابقة بنجاح.');
    }

    private function validateCompetition(Request $request, ?Competition $competition = null): array
    {
        $slugInput = trim((string) $request->input('slug'));
        $keyInput = trim((string) $request->input('key'));
        $nameInput = trim((string) $request->input('name'));

        if ($slugInput === '' && $keyInput !== '') {
            $slugInput = Str::slug($keyInput);
        } elseif ($slugInput === '' && $nameInput !== '') {
            $slugInput = Str::slug($nameInput);
        } else {
            $slugInput = Str::slug($slugInput);
        }

        if ($keyInput === '' && $slugInput !== '') {
            $keyInput = Str::snake(str_replace('-', '_', $slugInput));
        } else {
            $keyInput = Str::snake(str_replace('-', '_', $keyInput));
        }

        $request->merge([
            'slug' => $slugInput,
            'key' => $keyInput,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'short_name' => ['required', 'string', 'max:100'],
            'key' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('competitions', 'key')->ignore($competition?->id),
            ],
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('competitions', 'slug')->ignore($competition?->id),
            ],
            'type' => ['required', Rule::in(array_keys(Competition::TYPES))],
            'format' => ['required', Rule::in(array_keys(Competition::FORMATS))],
            'teams_count' => ['nullable', 'integer', 'min:2', 'max:256'],
            'groups_count' => ['nullable', 'integer', 'min:1', 'max:32'],
            'qualifiers_per_group' => ['nullable', 'integer', 'min:1', 'max:16'],
            'rounds_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'points_win' => ['nullable', 'integer', 'min:1', 'max:10'],
            'points_draw' => ['nullable', 'integer', 'min:0', 'max:5'],
            'home_and_away' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'affects_standings' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:4096'],
        ]);

        $usesGroups = in_array($validated['format'], ['groups', 'groups_knockout'], true);

        return [
            'name' => trim($validated['name']),
            'short_name' => trim($validated['short_name']),
            'key' => $validated['key'],
            'slug' => $validated['slug'],
            'type' => $validated['type'],
            'format' => $validated['format'],
            'teams_count' => isset($validated['teams_count']) ? (int) $validated['teams_count'] : null,
            'groups_count' => $usesGroups && isset($validated['groups_count']) ? (int) $validated['groups_count'] : null,
            'qualifiers_per_group' => $usesGroups && isset($validated['qualifiers_per_group']) ? (int) $validated['qualifiers_per_group'] : null,
            'rounds_count' => isset($validated['rounds_count']) ? (int) $validated['rounds_count'] : null,
            'home_and_away' => $request->boolean('home_and_away'),
            'points_win' => (int) ($validated['points_win'] ?? 3),
            'points_draw' => (int) ($validated['points_draw'] ?? 1),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'affects_standings' => $request->boolean('affects_standings'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
