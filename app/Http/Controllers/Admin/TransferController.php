<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Club;
use App\Models\Transfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->where('player_name', 'like', $like)
                        ->orWhere('from_club_name', 'like', $like)
                        ->orWhere('to_club_name', 'like', $like)
                        ->orWhereHas('fromClub', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('short_name', 'like', $like))
                        ->orWhereHas('toClub', fn ($cq) => $cq->where('name', 'like', $like)->orWhere('short_name', 'like', $like));
                });
            })
            ->latest('announced_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.transfers.index', compact('transfers', 'q'));
    }

    public function create(): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();

        return view('admin.transfers.form', [
            'transfer' => new Transfer(['announced_at' => now(), 'status' => 'official', 'transfer_type' => 'permanent', 'position' => 'FW']),
            'clubs' => $clubs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateTransfer($request);
        Transfer::create($data);

        return redirect()->route('admin.transfers.index')->with('success', 'تمت إضافة الانتقال بنجاح.');
    }

    public function edit(Transfer $transfer): View
    {
        $clubs = Club::query()->orderBy('short_name')->get();

        return view('admin.transfers.form', compact('transfer', 'clubs'));
    }

    public function update(Request $request, Transfer $transfer): RedirectResponse
    {
        $data = $this->validateTransfer($request);
        $transfer->update($data);

        return redirect()->route('admin.transfers.index')->with('success', 'تم تحديث بيانات الانتقال بنجاح.');
    }

    public function destroy(Transfer $transfer): RedirectResponse
    {
        $transfer->delete();

        return redirect()->route('admin.transfers.index')->with('success', 'تم حذف الانتقال بنجاح.');
    }

    public function destroyAll(): RedirectResponse
    {
        Transfer::query()->delete();

        return redirect()->route('admin.transfers.index')->with('success', 'تم حذف جميع الانتقالات بنجاح.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        Transfer::whereIn('id', $validated['ids'])->delete();

        return redirect()->route('admin.transfers.index')->with('success', 'تم حذف الانتقالات المحددة بنجاح.');
    }

    private function validateTransfer(Request $request): array
    {
        $validated = $request->validate([
            'player_name.ar' => ['required', 'string', 'max:150'],
            'position' => ['required', Rule::in(['GK', 'DF', 'MF', 'FW'])],
            'from_club_id' => ['nullable', 'exists:clubs,id'],
            'from_club_external.ar' => ['nullable', 'string', 'max:150'],
            'to_club_id' => ['nullable', 'exists:clubs,id'],
            'to_club_external.ar' => ['nullable', 'string', 'max:150'],
            'transfer_type' => ['required', Rule::in(['permanent', 'loan', 'free'])],
            'status' => ['required', Rule::in(['official', 'rumor'])],
            'fee_display.ar' => ['required', 'string', 'max:100'],
            'summary.ar' => ['required', 'string'],
            'announced_at' => ['required', 'date'],
        ]);

        if (! empty($validated['from_club_id'])) {
            $validated['from_club_external'] = null;
        }
        if (! empty($validated['to_club_id'])) {
            $validated['to_club_external'] = null;
        }

        return $validated;
    }
}
