@extends('layouts.app')

@section('title', 'الشروط والأحكام — ' . __('messages.site_short'))
@section('meta_description', 'الشروط والأحكام المنظمة لاستخدام موقع TunisieLeague ومحتواه الرياضي.')
@section('og_type', 'website')

@section('content')
    <article class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-10">
        <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">الشروط والأحكام</h1>
        <p class="mt-2 text-xs text-slate-500">آخر تحديث: {{ date('Y') }}</p>

        <div class="mt-6 space-y-5 text-sm leading-relaxed text-slate-700 sm:text-base">
            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">1. القبول بالشروط</h2>
                <p>
                    بدخولك وتصفحك لموقع <strong>TunisieLeague</strong> فإنك توافق على الالتزام بهذه الشروط والأحكام المعمول بها.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">2. دقة المعلومات والنتائج</h2>
                <p>
                    نحرص على تحري الدقة والسرعة في نشر النتائج المباشرة، الترتيب، الإحصائيات وأخبار الانتقالات، ومع ذلك قد تخضع بعض الإحصائيات أو أخبار الشائعات للتحديث وفق المصادر الرسمية.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">3. حقوق النشر والملكية الفكرية</h2>
                <p>
                    جميع المقالات والتقارير والتصاميم المنشورة في الموقع مخصصة للاستخدام الشخصي والإعلامي غير التجاري، ويُمنع إعادة نشر المحتوى تجارياً دون الإشارة إلى المصدر أو الحصول على إذن مسبق.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">4. التعديلات</h2>
                <p>
                    يحق لإدارة TunisieLeague تعديل هذه الشروط والأحكام في أي وقت دون إشعار مسبق، وتدخل التعديلات حيز التنفيذ فور نشرها على هذه الصفحة.
                </p>
            </section>
        </div>
    </article>
@endsection
