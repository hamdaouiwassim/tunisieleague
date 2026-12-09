@extends('layouts.app')

@section('title', 'من نحن — ' . __('messages.site_short'))
@section('meta_description', 'تعرف على منصة TunisieLeague المتخصصة في أخبار الرابطة المحترفة الأولى التونسية، النتائج المباشرة، الترتيب، الهدافين والانتقالات.')
@section('og_type', 'website')

@section('content')
    <article class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-10">
        <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">من نحن</h1>
        <p class="mt-2 text-xs font-semibold text-red-700">TunisieLeague — بوابة الرابطة المحترفة الأولى التونسية</p>

        <div class="mt-6 space-y-4 text-sm leading-relaxed text-slate-700 sm:text-base">
            <p>
                <strong>TunisieLeague</strong> هي منصة رياضية تونسية مستقلة متخصصة في تغطية منافسات
                <strong>الرابطة المحترفة الأولى التونسية</strong> وكل ما يهم عشاق كرة القدم في تونس.
            </p>
            <p>
                نهدف إلى تقديم تغطية دقيقة وسريعة باللغة العربية تشمل:
            </p>
            <ul class="list-disc list-inside space-y-1.5 text-slate-700">
                <li>الأخبار الحصرية وتقارير المباريات وتحليلات الجولات، بالإضافة إلى ركن الأخبار العالميّة.</li>
                <li>متابعة المباريات لحظة بلحظة مع التوقيت المباشر، الإحصائيات التفصيلية، والتعليق المباشر.</li>
                <li>جدول الترتيب المحدّث وترتيب هدافي البطولة وقائمة الأندية واللاعبين والطاقم الفني.</li>
                <li>متابعة سوق الانتقالات الصيفية والشتوية (الصفقات الرسمية والشائعات).</li>
            </ul>
            <p>
                يمكنكم متابعتنا والتواصل معنا عبر صفحتنا الرسمية على فيسبوك:
                <a href="https://www.facebook.com/tunisieleaguenews" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-700 hover:underline">
                    facebook.com/tunisieleaguenews
                </a>.
            </p>
        </div>
    </article>
@endsection
