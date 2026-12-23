<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\ClubMember;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClubMemberController extends Controller
{
    public function __construct(private readonly ImageService $images)
    {
    }
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $clubId = $request->integer('club_id') ?: null;
        $memberType = $request->string('member_type')->toString();

        $clubs = Club::query()->orderBy('short_name')->get();

        $members = ClubMember::query()
            ->with('club')
            ->when($clubId, fn ($query) => $query->where('club_id', $clubId))
            ->when($memberType && $memberType !== 'all', fn ($query) => $query->where('member_type', $memberType))
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('name_en', 'like', $like)
                        ->orWhere('role', 'like', $like)
                        ->orWhere('role_en', 'like', $like)
                        ->orWhere('nationality', 'like', $like)
                        ->orWhereHas('club', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('short_name', 'like', $like));
                });
            })
            ->orderBy('club_id')
            ->orderBy('member_type')
            ->orderBy('sort_order')
            ->paginate(20)
            ->withQueryString();

        return view('admin.members.index', compact('members', 'clubs', 'clubId', 'memberType', 'q'));
    }

    public function create(Request $request): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();
        $member = new ClubMember([
            'club_id' => $request->integer('club_id') ?: null,
            'member_type' => 'player',
            'sort_order' => 0,
        ]);

        return view('admin.members.form', compact('member', 'clubs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateMember($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $this->images->storeAsWebp(
                $request->file('photo'),
                'members',
                quality: 75,
                maxWidth: 600,
                maxHeight: 600,
                maxBytes: 61440
            );
        }

        ClubMember::create($data);

        return redirect()->route('admin.members.index', ['club_id' => $data['club_id']])
            ->with('success', 'تمت إضافة العضو بنجاح.');
    }

    public function edit(ClubMember $member): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();

        return view('admin.members.form', compact('member', 'clubs'));
    }

    public function update(Request $request, ClubMember $member): RedirectResponse
    {
        $data = $this->validateMember($request);

        if ($request->boolean('remove_photo') && $member->photo_path) {
            Storage::disk('public')->delete($member->photo_path);
            $data['photo_path'] = null;
        }

        if ($request->hasFile('photo')) {
            if ($member->photo_path) {
                Storage::disk('public')->delete($member->photo_path);
            }
            $data['photo_path'] = $this->images->storeAsWebp(
                $request->file('photo'),
                'members',
                quality: 75,
                maxWidth: 600,
                maxHeight: 600,
                maxBytes: 61440
            );
        }

        $member->update($data);

        return redirect()->route('admin.members.index', ['club_id' => $data['club_id']])
            ->with('success', 'تم تحديث بيانات العضو بنجاح.');
    }

    public function compressPhotos(): RedirectResponse
    {
        $compressed = 0;
        $members = ClubMember::query()->whereNotNull('photo_path')->get();

        foreach ($members as $member) {
            $newPath = $this->images->recompressStoredAsWebp(
                $member->photo_path,
                'members',
                quality: 75,
                maxWidth: 600,
                maxHeight: 600,
                maxBytes: 61440
            );

            if ($newPath !== null) {
                $member->update(['photo_path' => $newPath]);
                $compressed++;
            }
        }

        $message = $compressed > 0
            ? "تم ضغط وتحسين {$compressed} صورة لاعب/إداري بنجاح."
            : 'جميع صور اللاعبين والطاقم مضغوطة ومحسّنة بالفعل.';

        return back()->with('success', $message);
    }

    public function destroy(ClubMember $member): RedirectResponse
    {
        $clubId = $member->club_id;
        if ($member->photo_path) {
            Storage::disk('public')->delete($member->photo_path);
        }

        $member->delete();

        return redirect()->route('admin.members.index', ['club_id' => $clubId])
            ->with('success', 'تم حذف العضو بنجاح.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $members = ClubMember::whereIn('id', $validated['ids'])->get();
        foreach ($members as $member) {
            if ($member->photo_path) {
                Storage::disk('public')->delete($member->photo_path);
            }
            $member->delete();
        }

        return back()->with('success', 'تم حذف الأعضاء المحددين بنجاح.');
    }

    private function validateMember(Request $request): array
    {
        $validated = $request->validate([
            'club_id' => ['required', 'exists:clubs,id'],
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'member_type' => ['required', Rule::in(['staff', 'player'])],
            'role' => ['required', 'string', 'max:100', Rule::in(ClubMember::allRoles())],
            'role_en' => ['nullable', 'string', 'max:100'],
            'squad_number' => ['nullable', 'integer', 'min:1', 'max:99'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'market_value' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        if ($validated['member_type'] === 'staff') {
            $validated['squad_number'] = null;
        }

        return $validated;
    }
}
