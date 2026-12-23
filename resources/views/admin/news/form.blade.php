@extends('admin.layout')

@php $isEdit = $article->exists; @endphp

@section('title', ($isEdit ? 'تعديل مقال' : 'نشر مقال') . ' — إدارة TunisieLeague')
@section('heading', $isEdit ? 'تعديل المقال' : 'نشر مقال جديد')

@section('content')
    @if ($isEdit && filled($article->slug))
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs max-w-5xl">
            <span class="text-xs font-semibold text-slate-600">
                الحالة الحالية:
                <strong class="{{ $article->isPublished() ? 'text-emerald-700' : 'text-amber-700' }}">
                    {{ $article->isPublished() ? 'منشور' : 'مسودة (غير منشور)' }}
                </strong>
            </span>
            <a href="{{ route('news.show', ['slug' => $article->slug]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-900 hover:bg-amber-100 transition">
                <span>{{ $article->isPublished() ? 'عرض المقال' : 'معاينة المسودة' }} ↗</span>
            </a>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('admin.news.update', $article) : route('admin.news.store') }}" enctype="multipart/form-data" class="max-w-5xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-5">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">التصنيف *</label>
                <select name="category" id="news-category-select" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['match_report', 'club_news', 'national_team', 'analysis', 'international'] as $cat)
                        <option value="{{ $cat }}" @selected(old('category', $article->category) === $cat)>{{ __('messages.news.categories.' . $cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الحالة *</label>
                <select name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="published" @selected(old('status', $article->status ?? 'published') === 'published')>منشور</option>
                    <option value="draft" @selected(old('status', $article->status) === 'draft')>مسودة</option>
                </select>
            </div>
            @php $selectedCategory = old('category', $article->category ?? 'match_report'); @endphp
            <div id="news-club-field" @class(['hidden' => $selectedCategory === 'match_report'])>
                <label class="block text-xs font-semibold text-slate-700 mb-1">النادي (اختياري)</label>
                <select name="club_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— بدون نادي —</option>
                    @foreach ($clubs as $c)
                        <option value="{{ $c->id }}" @selected(old('club_id', $article->club_id) == $c->id)>{{ $c->translate('name', 'ar') }}</option>
                    @endforeach
                </select>
            </div>
            <div id="news-match-field" @class(['hidden' => $selectedCategory !== 'match_report'])>
                <label for="news-match-search" class="block text-xs font-semibold text-slate-700 mb-1">المباراة (فريقان)</label>
                <input
                    id="news-match-search"
                    type="search"
                    placeholder="ابحث باسم الفريق، الجولة، أو المسابقة..."
                    autocomplete="off"
                    class="mb-1.5 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 focus:border-red-600 focus:bg-white focus:outline-none"
                >
                <select id="news-match-select" name="league_match_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— اختر المباراة —</option>
                    @foreach ($matches as $m)
                        @php
                            $homeAr = $m->homeClub?->translate('name', 'ar') ?? '';
                            $awayAr = $m->awayClub?->translate('name', 'ar') ?? '';
                            $compLbl = $m->competitionLabel();
                            $searchTokens = mb_strtolower(trim("{$homeAr} {$m->homeClub?->short_name} {$awayAr} {$m->awayClub?->short_name} ج{$m->round} {$m->season} {$compLbl}"));
                        @endphp
                        <option value="{{ $m->id }}" data-search="{{ $searchTokens }}" @selected(old('league_match_id', $article->league_match_id) == $m->id)>
                            {{ $homeAr }} ضد {{ $awayAr }} — ج{{ $m->round }} ({{ $m->season }})@if (! $m->isLigue1()) • {{ $m->competitionShortLabel() }}@endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">اللاعب المرتبط (اختياري)</label>
                <select name="club_member_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— بدون لاعب —</option>
                    @foreach ($players ?? [] as $p)
                        <option value="{{ $p->id }}" @selected(old('club_member_id', $article->club_member_id) == $p->id)>
                            {{ $p->name }}@if ($p->club) ({{ $p->club->short_name }})@endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">المسابقة المرتبطة (اختياري)</label>
                <select name="competition" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— بدون مسابقة —</option>
                    @foreach (\App\Models\LeagueMatch::competitionsMap() as $compKey => $compMeta)
                        <option value="{{ $compKey }}" @selected(old('competition', $article->competition) === $compKey)>
                            {{ $compMeta['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الكاتب *</label>
                <input type="text" name="author_name" value="{{ old('author_name', $article->author_name ?? 'هيئة تحرير TunisieLeague') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">مدة القراءة (تلقائي بالدقائق)</label>
                <input type="number" name="reading_minutes" data-reading-minutes-input value="{{ old('reading_minutes', $article->reading_minutes ?? 1) }}" readonly min="1" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">الرابط المختصر (تلقائي بالعربية إذا ترك فارغاً)</label>
                <input type="text" name="slug" data-slug-target value="{{ old('slug', $article->slug) }}" dir="rtl" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-start">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">تاريخ النشر *</label>
                <input type="datetime-local" name="published_at" value="{{ old('published_at', optional($article->published_at)->format('Y-m-d\TH:i')) }}" required dir="ltr" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $article->is_featured)) class="rounded border-slate-300 text-red-600">
                    <span>تثبيت في الخبر الرئيسي</span>
                </label>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <label for="thumbnail-input" class="block text-xs font-semibold text-slate-700 mb-2">الصورة المصغرة (اختياري، حد أقصى 4 ميغابايت)</label>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                @if ($article->thumbnailUrl())
                    <div class="shrink-0">
                        <img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->translate('title', 'ar') }}" class="h-20 w-32 rounded-lg border border-slate-200 object-cover">
                    </div>
                @endif
                <div class="flex-1 space-y-2">
                    <input id="thumbnail-input" type="file" name="thumbnail" accept="image/*" class="block w-full text-xs text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800">
                    @if ($article->thumbnailUrl())
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-red-700">
                            <input type="checkbox" name="remove_thumbnail" value="1" class="rounded border-slate-300 text-red-600">
                            <span>حذف الصورة المصغرة الحالية</span>
                        </label>
                    @endif
                </div>
            </div>
        </div>

        <hr class="border-slate-200">

        <div class="space-y-3 rounded-xl bg-slate-50 p-4 border border-slate-200">
            <h3 class="text-xs font-extrabold text-slate-600">محتوى المقال</h3>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">العنوان *</label>
                <input type="text" name="title[ar]" data-slug-source value="{{ old('title.ar', $article->title['ar'] ?? '') }}" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">المقتطف *</label>
                <textarea rows="2" name="excerpt[ar]" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">{{ old('excerpt.ar', $article->excerpt['ar'] ?? '') }}</textarea>
            </div>
            <div>
                <label for="body-ar-input" class="block text-xs font-semibold text-slate-700 mb-1">نص المقال *</label>
                <div
                    data-wysiwyg-editor
                    data-target="#body-ar-input"
                    data-dir="rtl"
                ></div>
                @php
                    $initialWordCount = \App\Models\NewsArticle::countWords((string) old('body.ar', $article->body['ar'] ?? ''));
                    $initialReadingMinutes = max(1, (int) ceil($initialWordCount / \App\Models\NewsArticle::WORDS_PER_MINUTE));
                @endphp
                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-600">
                    <span>عدد الكلمات: <strong data-word-count class="text-slate-900">{{ $initialWordCount }}</strong> كلمة</span>
                    <span>مدة القراءة المقدرة: <strong data-reading-time class="text-red-700">{{ $initialReadingMinutes }}</strong> د</span>
                </div>
                <textarea
                    id="body-ar-input"
                    name="body[ar]"
                    class="sr-only"
                    aria-hidden="true"
                >{{ old('body.ar', $article->body['ar'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                {{ $isEdit ? 'تحديث المقال' : 'نشر المقال' }}
            </button>
            <a href="{{ route('admin.news.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">إلغاء</a>
        </div>
    </form>

    <script>
        (function () {
            const categorySelect = document.getElementById('news-category-select');
            const clubField = document.getElementById('news-club-field');
            const matchField = document.getElementById('news-match-field');
            if (!categorySelect || !clubField || !matchField) return;

            const syncTargetFields = () => {
                const isMatchReport = categorySelect.value === 'match_report';
                clubField.classList.toggle('hidden', isMatchReport);
                matchField.classList.toggle('hidden', !isMatchReport);
            };

            categorySelect.addEventListener('change', syncTargetFields);
            syncTargetFields();

            const matchSearch = document.getElementById('news-match-search');
            const matchSelect = document.getElementById('news-match-select');
            if (matchSearch && matchSelect) {
                matchSearch.addEventListener('input', () => {
                    const query = matchSearch.value.trim().toLowerCase();
                    Array.from(matchSelect.options).forEach((opt) => {
                        if (!opt.value) return;
                        const haystack = (opt.getAttribute('data-search') || opt.textContent || '').toLowerCase();
                        const visible = query === '' || haystack.includes(query);
                        opt.hidden = !visible;
                        opt.disabled = !visible;
                    });
                });
            }
        })();
    </script>
@endsection
