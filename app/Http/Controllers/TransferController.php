<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Models\Transfer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $type = $request->string('type')->toString();
        $clubSlug = $request->string('club')->toString();

        $clubs = Club::query()->orderBy('short_name')->get();

        $transfers = Transfer::query()
            ->with(['fromClub', 'toClub'])
            ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($type && $type !== 'all', fn ($q) => $q->where('transfer_type', $type))
            ->when($clubSlug !== '', function ($q) use ($clubSlug) {
                $q->where(function ($sub) use ($clubSlug) {
                    $sub->whereHas('fromClub', fn ($c) => $c->where('slug', $clubSlug))
                        ->orWhereHas('toClub', fn ($c) => $c->where('slug', $clubSlug));
                });
            })
            ->latest('announced_at')
            ->paginate(12)
            ->withQueryString();

        return view('transfers.index', compact('transfers', 'clubs', 'status', 'type', 'clubSlug'));
    }
}
