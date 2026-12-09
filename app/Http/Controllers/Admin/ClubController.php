<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function index(): View
    {
        $clubs = Club::query()->orderBy('short_name')->paginate(15);

        return view('admin.clubs.index', compact('clubs'));
    }

    public function create(): View
    {
        return view('admin.clubs.form', ['club' => new Club()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateClub($request);
        Club::create($data);

        return redirect()->route('admin.clubs.index')->with('success', 'Club created successfully.');
    }

    public function edit(Club $club): View
    {
        return view('admin.clubs.form', compact('club'));
    }

    public function update(Request $request, Club $club): RedirectResponse
    {
        $data = $this->validateClub($request, $club);
        $club->update($data);

        return redirect()->route('admin.clubs.index')->with('success', 'Club updated successfully.');
    }

    public function destroy(Club $club): RedirectResponse
    {
        $club->delete();

        return redirect()->route('admin.clubs.index')->with('success', 'Club deleted successfully.');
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
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['short_name']) . '-' . Str::lower(Str::random(4));
        }

        return $validated;
    }
}
