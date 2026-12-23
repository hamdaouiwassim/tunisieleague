@extends('admin.layout')

@section('title', 'الطاقم واللاعبون — إدارة TunisieLeague')
@section('heading', 'إدارة الطاقم الفني واللاعبين')

@section('content')
    <div data-bulk-container>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.members.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="club_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                <option value="">كل الأندية</option>
                @foreach ($clubs as $c)
                    <option value="{{ $c->id }}" @selected($clubId === $c->id)>{{ $c->translate('name', 'ar') }} ({{ $c->short_name }})</option>
                @endforeach
            </select>

            <select name="member_type" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                <option value="all">الكل</option>
                <option value="staff" @selected($memberType === 'staff')>الطاقم الفني والإداري</option>
                <option value="player" @selected($memberType === 'player')>اللاعبون</option>
            </select>

            <x-admin-search-bar
                :action="route('admin.members.index')"
                :value="$q ?? ''"
                :clear-url="route('admin.members.index', array_filter(['club_id' => $clubId, 'member_type' => $memberType !== 'all' ? $memberType : null]))"
                placeholder="ابحث باسم اللاعب، المركز، أو النادي..."
                :standalone="false"
            />
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.members.compress-photos') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 hover:bg-slate-50">
                    ضغط الصور
                </button>
            </form>
            <form method="POST" action="{{ route('admin.members.destroy-selected') }}" data-bulk-form>
                @csrf
                @method('DELETE')
                <button type="submit" data-bulk-delete-btn disabled class="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                    حذف المحدد
                </button>
            </form>
            <a href="{{ route('admin.members.create', array_filter(['club_id' => $clubId])) }}" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700">
                + إضافة عضو / لاعب
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-10">
                            <input type="checkbox" data-select-all aria-label="تحديد الكل" class="rounded border-slate-300 text-red-600">
                        </th>
                        <th class="px-4 py-3 text-start">الاسم</th>
                        <th class="px-4 py-3 text-start">النادي</th>
                        <th class="px-4 py-3 text-center">الفئة</th>
                        <th class="px-4 py-3 text-start">الدور / المركز</th>
                        <th class="px-4 py-3 text-center">الرقم</th>
                        <th class="px-4 py-3 text-end">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $member)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" value="{{ $member->id }}" data-row-checkbox aria-label="تحديد العضو" class="rounded border-slate-300 text-red-600">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($member->photoUrl())
                                        <img src="{{ $member->photoUrl() }}" alt="" class="h-9 w-9 rounded-full object-cover border border-slate-200">
                                    @endif
                                    <div>
                                        <span class="block font-semibold text-slate-900">{{ $member->name }}</span>
                                        @if ($member->nationality)
                                            <span class="text-xs text-slate-400">{{ $member->nationality }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold text-slate-700">{{ $member->club->translate('name', 'ar') }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $member->member_type === 'staff' ? 'bg-sky-50 text-sky-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $member->member_type === 'staff' ? 'طاقم' : 'لاعب' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $member->role }}</td>
                            <td class="px-4 py-3 text-center font-bold text-slate-800">{{ $member->squad_number ?? '—' }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.members.edit', $member) }}" class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">تعديل</a>
                                    <form method="POST" action="{{ route('admin.members.destroy', $member) }}" onsubmit="return confirm('هل أنت متأكد من الحذف؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500">لا يوجد أعضاء أو لاعبون مسجلون حالياً.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $members->links() }}</div>
    </div>
@endsection
