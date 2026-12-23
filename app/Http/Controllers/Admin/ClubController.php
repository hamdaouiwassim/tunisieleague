<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubCoachChange;
use App\Models\ClubMember;
use App\Models\SiteSetting;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function __construct(private readonly ImageService $images)
    {
    }
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $type = $request->string('type')->toString();
        if (! in_array($type, ['domestic', 'foreign'], true)) {
            $type = '';
        }

        $clubs = Club::query()
            ->when($type === 'domestic', fn ($query) => $query->where('is_foreign', false))
            ->when($type === 'foreign', fn ($query) => $query->where('is_foreign', true))
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('short_name', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('stadium', 'like', $like);
                });
            })
            ->orderBy('is_foreign')
            ->orderBy('short_name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.clubs.index', compact('clubs', 'type', 'q'));
    }

    public function create(): View
    {
        return view('admin.clubs.form', ['club' => new Club()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateClub($request);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $this->images->storeAsWebp(
                $request->file('logo'),
                'clubs',
                quality: 75,
                maxWidth: 512,
                maxHeight: 512,
                maxBytes: 61440
            );
        }

        Club::create($data);

        return redirect()->route('admin.clubs.index')->with('success', 'تمت إضافة النادي بنجاح.');
    }

    public function edit(Club $club): View
    {
        $club->load('coachChanges');
        $currentCoach = $club->staff()->whereIn('role', ['مدرب أول', 'مدير فني'])->first();
        $currentSeason = SiteSetting::currentSeason();

        return view('admin.clubs.form', compact('club', 'currentCoach', 'currentSeason'));
    }

    public function storeCoachChange(Request $request, Club $club): RedirectResponse
    {
        $validated = $request->validate([
            'season' => ['required', 'string', 'max:20'],
            'outgoing_coach_name' => ['nullable', 'string', 'max:150'],
            'incoming_coach_name' => ['required', 'string', 'max:150'],
            'incoming_coach_nationality' => ['nullable', 'string', 'max:80'],
            'incoming_coach_photo' => ['nullable', 'image', 'max:4096'],
            'changed_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'update_staff' => ['nullable', 'boolean'],
        ]);

        $incomingName = trim($validated['incoming_coach_name']);

        $club->coachChanges()->create([
            'season' => trim($validated['season']),
            'outgoing_coach_name' => trim((string) ($validated['outgoing_coach_name'] ?? '')) ?: null,
            'incoming_coach_name' => $incomingName,
            'changed_at' => $validated['changed_at'],
            'reason' => trim((string) ($validated['reason'] ?? '')) ?: null,
        ]);

        if ($request->boolean('update_staff')) {
            // Archive previous head coach profile(s) without overwriting their record
            $club->staff()
                ->whereIn('role', ['مدرب أول', 'مدير فني'])
                ->update(['member_type' => 'former_staff']);

            $photoPath = null;
            if ($request->hasFile('incoming_coach_photo')) {
                $photoPath = $this->images->storeAsWebp(
                    $request->file('incoming_coach_photo'),
                    'members',
                    quality: 75,
                    maxWidth: 640,
                    maxHeight: 640,
                    maxBytes: 71680
                );
            }

            // Create a brand-new profile for the incoming coach and assign as head coach
            $club->members()->create([
                'member_type' => 'staff',
                'name' => $incomingName,
                'role' => 'مدرب أول',
                'nationality' => trim((string) ($validated['incoming_coach_nationality'] ?? '')) ?: null,
                'photo_path' => $photoPath,
                'sort_order' => 1,
            ]);
        }

        return redirect()->to(route('admin.clubs.edit', $club) . '#coach-changes')
            ->with('success', 'تم تسجيل تغيير المدرب وإنشاء ملف المدرب الجديد بنجاح.');
    }

    public function destroyCoachChange(Club $club, ClubCoachChange $coachChange): RedirectResponse
    {
        if ($coachChange->club_id !== $club->id) {
            abort(404);
        }

        $coachChange->delete();

        return redirect()->to(route('admin.clubs.edit', $club) . '#coach-changes')
            ->with('success', 'تم حذف سجل تغيير المدرب.');
    }

    public function update(Request $request, Club $club): RedirectResponse
    {
        $data = $this->validateClub($request, $club);

        if ($request->boolean('remove_logo') && $club->logo_path) {
            if (! str_starts_with($club->logo_path, 'images/')) {
                Storage::disk('public')->delete($club->logo_path);
            }
            $data['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($club->logo_path && ! str_starts_with($club->logo_path, 'images/')) {
                Storage::disk('public')->delete($club->logo_path);
            }
            $data['logo_path'] = $this->images->storeAsWebp(
                $request->file('logo'),
                'clubs',
                quality: 75,
                maxWidth: 512,
                maxHeight: 512,
                maxBytes: 61440
            );
        }

        $club->update($data);

        return redirect()->route('admin.clubs.index')->with('success', 'تم تحديث بيانات النادي بنجاح.');
    }

    public function compressLogos(): RedirectResponse
    {
        $compressed = 0;
        $clubs = Club::query()->whereNotNull('logo_path')->get();

        foreach ($clubs as $club) {
            if (str_starts_with((string) $club->logo_path, 'images/')) {
                continue;
            }

            $newPath = $this->images->recompressStoredAsWebp(
                $club->logo_path,
                'clubs',
                quality: 75,
                maxWidth: 512,
                maxHeight: 512,
                maxBytes: 61440
            );

            if ($newPath !== null) {
                $club->update(['logo_path' => $newPath]);
                $compressed++;
            }
        }

        $message = $compressed > 0
            ? "تم ضغط وتحسين {$compressed} شعار نادي بنجاح."
            : 'جميع شعارات الأندية مضغوطة ومحسّنة بالفعل.';

        return redirect()->route('admin.clubs.index')->with('success', $message);
    }

    public function destroy(Club $club): RedirectResponse
    {
        if ($club->logo_path && ! str_starts_with($club->logo_path, 'images/')) {
            Storage::disk('public')->delete($club->logo_path);
        }

        $club->delete();

        return redirect()->route('admin.clubs.index')->with('success', 'تم حذف النادي بنجاح.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $clubs = Club::whereIn('id', $validated['ids'])->get();
        foreach ($clubs as $club) {
            if ($club->logo_path && ! str_starts_with($club->logo_path, 'images/')) {
                Storage::disk('public')->delete($club->logo_path);
            }
            $club->delete();
        }

        return redirect()->route('admin.clubs.index')->with('success', 'تم حذف الأندية المحددة بنجاح.');
    }

    private function validateClub(Request $request, ?Club $club = null): array
    {
        $validated = $request->validate([
            'short_name' => ['required', 'string', 'max:10'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('clubs', 'slug')->ignore($club?->id)],
            'name.ar' => ['required', 'string', 'max:150'],
            'city.ar' => ['required', 'string', 'max:100'],
            'stadium.ar' => ['required', 'string', 'max:150'],
            'primary_color' => ['required', 'string', 'max:20'],
            'secondary_color' => ['required', 'string', 'max:20'],
            'founded_year' => ['nullable', 'integer', 'min:1850', 'max:2100'],
            'titles_count' => ['required', 'integer', 'min:0', 'max:200'],
            'is_foreign' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $validated['is_foreign'] = $request->boolean('is_foreign');

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['short_name']) . '-' . Str::lower(Str::random(4));
        }

        return $validated;
    }
}
