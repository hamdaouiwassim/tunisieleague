@extends('layouts.app')

@section('title', 'سياسة الخصوصية — ' . __('messages.site_short'))
@section('meta_description', 'سياسة الخصوصية وحماية البيانات الخاصة بمستخدمي وزوار موقع TunisieLeague.')
@section('og_type', 'website')

@section('content')
    <article class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-10">
        <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">سياسة الخصوصية</h1>
        <p class="mt-2 text-xs text-slate-500">آخر تحديث: {{ date('Y') }}</p>

        <div class="mt-6 space-y-5 text-sm leading-relaxed text-slate-700 sm:text-base">
            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">1. المعلومات التي نجمعها</h2>
                <p>
                    يحترم موقع <strong>TunisieLeague</strong> خصوصية زواره ولا يطلب تسجيل حساب لتصفح الأخبار أو النتائج أو الإحصائيات.
                    قد نستخدم ملفات تعريف الارتباط (Cookies) الأساسية لتحسين تجربة التصفح وحفظ الجلسات التقنية فقط.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">2. استخدام البيانات</h2>
                <p>
                    تُستخدم أي بيانات تقنية قياسية (مثل نوع المتصفح أو صفحات الزيارة) حصرياً لتحسين أداء الموقع وسرعة الاستجابة وضمان استقرار الخدمة.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">3. الروابط الخارجية</h2>
                <p>
                    قد يحتوي الموقع على روابط لصفحات خارجية مثل صفحتنا على فيسبوك. لسنا مسؤولين عن سياسات الخصوصية الخاصة بتلك المنصات الخارجية.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">4. التعديلات على السياسة</h2>
                <p>
                    يحتفظ موقع TunisieLeague بالحق في تحديث هذه السياسة عند الحاجة، ويُعد استمرار استخدام الموقع موافقة على النسخة المحدّثة.
                </p>
            </section>
        </div>
    </article>
@endsection
