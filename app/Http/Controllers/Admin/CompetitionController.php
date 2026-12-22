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

    public function index(): View
    {
        $competitions = Competition::query()
            ->withCount('matches')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20);

        return view('admin.competitions.index', compact('competitions'));
    }

    public function create(): View
    {
        return view('admin.competitions.form', [
            'competition' => new Competition([
                'type' => 'league',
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
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'affects_standings' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:4096'],
        ]);

        return [
            'name' => trim($validated['name']),
            'short_name' => trim($validated['short_name']),
            'key' => $validated['key'],
            'slug' => $validated['slug'],
            'type' => $validated['type'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'affects_standings' => $request->boolean('affects_standings'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
