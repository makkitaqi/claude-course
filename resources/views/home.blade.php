@php
    use App\Support\Arabic;
@endphp
<x-layouts.site>
    @if (! $course)
        <section class="mx-auto max-w-3xl px-4 py-24 text-center sm:px-6">
            <h1 class="text-title font-semibold">الدورة قيد الإعداد</h1>
            <p class="mt-3 text-lead text-slate-600">ستُنشر الدورة ومنهجها هنا قريباً.</p>
        </section>
    @else
        {{-- البطل: الوعد والإجراء --}}
        <section class="border-b border-slate-200 bg-slate-50">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-14 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:py-20">
                <div>
                    <p class="text-secondary font-medium text-brand-700">{{ $course->title }}</p>
                    <h1 class="mt-3 text-balance text-title font-semibold text-slate-900 sm:text-display">
                        أنجز عملك اليومي بالذكاء الاصطناعي، بدون خلفية تقنية
                    </h1>
                    <p class="mt-5 max-w-xl text-lead text-slate-600">
                        دورة مسجّلة في {{ Arabic::levels($stats['levels']) }} و{{ Arabic::modules($stats['modules']) }}. تتعلم في كل وحدة مهارة تطبّقها في تمرين من واقع عملك، وتنتهي بمشروع ختامي وشهادة إتمام.
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        @auth
                            <x-ui.button :href="route('dashboard')" size="lg">انتقل إلى لوحة التعلم</x-ui.button>
                        @else
                            <x-ui.button :href="route('register')" size="lg">أنشئ حسابك</x-ui.button>
                        @endauth
                        <x-ui.button href="#curriculum" variant="secondary" size="lg">اطّلع على المنهج</x-ui.button>
                    </div>

                    <ul class="mt-8 grid gap-3 text-secondary text-slate-700 sm:grid-cols-3">
                        <li class="flex items-center gap-2"><x-heroicon-o-check-circle class="size-5 shrink-0 text-brand-700" aria-hidden="true" />درس تعريفي مجاني</li>
                        <li class="flex items-center gap-2"><x-heroicon-o-check-circle class="size-5 shrink-0 text-brand-700" aria-hidden="true" />شهادة لكل مستوى</li>
                        <li class="flex items-center gap-2"><x-heroicon-o-check-circle class="size-5 shrink-0 text-brand-700" aria-hidden="true" />من الحاسب أو الجوال</li>
                    </ul>
                </div>

                @if ($previewModule)
                    @include('partials.lesson-preview', ['module' => $previewModule])
                @endif
            </div>
        </section>

        {{-- الدورة بالأرقام --}}
        <section aria-label="الدورة بالأرقام" class="border-b border-slate-200">
            <dl class="mx-auto grid max-w-6xl grid-cols-2 px-4 sm:px-6 md:grid-cols-4">
                @foreach ([
                    ['value' => $stats['levels'], 'label' => 'مستويات متدرجة'],
                    ['value' => $stats['modules'], 'label' => 'وحدة تعليمية'],
                    ['value' => $stats['lessons'], 'label' => 'درساً مسجّلاً'],
                    ['value' => $stats['exercises'], 'label' => 'تمريناً تطبيقياً'],
                ] as $stat)
                    <div @class([
                        'flex flex-col gap-1 py-8 md:px-6',
                        'md:border-s md:border-slate-200' => ! $loop->first,
                        'border-t border-slate-200 md:border-t-0' => $loop->index >= 2,
                    ])>
                        <dt class="text-secondary text-slate-600">{{ $stat['label'] }}</dt>
                        <dd class="order-first text-title font-semibold text-slate-900">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- كيف تتعلم --}}
        <section id="how" class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <div class="max-w-2xl">
                <h2 class="text-heading font-semibold text-slate-900 sm:text-title">كيف تتعلم في الدورة</h2>
                <p class="mt-3 text-lead text-slate-600">كل وحدة تجمع دروساً قصيرة وتمريناً من عملك، وكل مستوى يبني على ما قبله.</p>
            </div>

            <div class="mt-12 grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
                @foreach ([
                    ['icon' => 'heroicon-o-play-circle', 'title' => 'دروس فيديو قصيرة', 'text' => 'كل درس بين 8 و15 دقيقة، تشاهده داخل المنصة وتكمل من حيث توقفت.'],
                    ['icon' => 'heroicon-o-pencil-square', 'title' => 'تمرين من واقع عملك', 'text' => 'في نهاية كل وحدة تمرين تسلّمه نصاً أو ملفاً، ويراجعه فريق الدورة ويرد عليك بملاحظاته.'],
                    ['icon' => 'heroicon-o-chart-bar', 'title' => 'تقدّم على مستويات', 'text' => "يُفتح المستوى التالي بعد إكمال {$unlockThreshold}٪ من دروس مستواك مع تمرينه."],
                    ['icon' => 'heroicon-o-academic-cap', 'title' => 'شهادة لكل مستوى', 'text' => 'تصدر تلقائياً عند إتمام المستوى، برقم تسلسلي يتحقق منه أي شخص.'],
                ] as $feature)
                    <div class="bg-white p-7 sm:p-8">
                        <span class="flex size-10 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-dynamic-component :component="$feature['icon']" class="size-6" aria-hidden="true" />
                        </span>
                        <h3 class="mt-5 text-lead font-semibold text-slate-900">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-body text-slate-600">{{ $feature['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- المنهج --}}
        <section id="curriculum" class="border-y border-slate-200 bg-slate-50">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                <div class="grid gap-10 lg:grid-cols-[1fr_2fr]">
                    <div class="lg:sticky lg:top-24 lg:self-start">
                        <h2 class="text-heading font-semibold text-slate-900 sm:text-title">المنهج</h2>
                        <p class="mt-3 text-lead text-slate-600">
                            {{ Arabic::levels($stats['levels']) }} و{{ Arabic::modules($stats['modules']) }} و{{ Arabic::lessons($stats['lessons']) }}، تبدأ من أول محادثة وتنتهي بأتمتة عملية من عملك.
                        </p>
                    </div>

                    <ol class="space-y-4">
                        @foreach ($course->levels as $level)
                            @php($lessonCount = $level->modules->sum(fn ($m) => $m->lessons->count()))
                            <li>
                                <details class="group rounded-2xl border border-slate-200 bg-white" @if ($loop->first) open @endif>
                                    <summary class="flex cursor-pointer items-center gap-4 rounded-2xl p-5 hover:bg-slate-50 sm:p-6">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full border border-slate-200 text-body font-semibold text-slate-900">{{ $loop->iteration }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-lead font-semibold text-slate-900">{{ $level->title }}</span>
                                            <span class="mt-0.5 block text-secondary text-slate-600">{{ Arabic::modules($level->modules->count()) }} · {{ Arabic::lessons($lessonCount) }}</span>
                                        </span>
                                        <x-heroicon-o-chevron-down class="size-5 shrink-0 text-slate-500 transition-transform duration-200 group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true" />
                                    </summary>

                                    <div class="border-t border-slate-200 px-5 pb-6 pt-5 sm:px-6">
                                        @if ($level->description)
                                            <p class="flex items-start gap-2 text-secondary text-slate-700">
                                                <x-heroicon-o-shield-check class="mt-0.5 size-5 shrink-0 text-brand-700" aria-hidden="true" />
                                                <span>{{ $level->description }}</span>
                                            </p>
                                        @endif

                                        <div class="mt-5 space-y-5">
                                            @foreach ($level->modules as $module)
                                                <div>
                                                    <h3 class="text-body font-semibold text-slate-900">{{ $module->title }}</h3>
                                                    <ul class="mt-2 divide-y divide-slate-100 rounded-xl border border-slate-200">
                                                        @foreach ($module->lessons as $lesson)
                                                            <li class="flex items-center gap-3 px-4 py-3 text-secondary text-slate-700">
                                                                <x-heroicon-o-play-circle class="size-5 shrink-0 text-slate-400" aria-hidden="true" />
                                                                <span class="flex-1">{{ $lesson->title }}</span>
                                                                @if ($lesson->is_free_preview)
                                                                    <span class="text-meta font-medium text-brand-700">مجاني</span>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                        @foreach ($module->exercises as $exercise)
                                                            <li class="flex items-center gap-3 bg-slate-50 px-4 py-3 text-secondary text-slate-700">
                                                                <x-heroicon-o-pencil-square class="size-5 shrink-0 text-slate-400" aria-hidden="true" />
                                                                <span class="flex-1"><span class="font-medium text-slate-900">التمرين:</span> {{ $exercise->title }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </details>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        {{-- الأسئلة الشائعة --}}
        <section id="faq" class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <div class="grid gap-10 lg:grid-cols-[1fr_2fr]">
                <h2 class="text-heading font-semibold text-slate-900 sm:text-title">الأسئلة الشائعة</h2>

                <div class="divide-y divide-slate-200 border-y border-slate-200">
                    @foreach ([
                        ['q' => 'هل أحتاج خلفية تقنية؟', 'a' => 'لا. الدورة مصممة لموظفين بلا خلفية في الذكاء الاصطناعي، وتبدأ من أول محادثة مع Claude.'],
                        ['q' => 'كيف أشاهد الدروس؟', 'a' => 'الدروس فيديو مسجّل تشاهده داخل المنصة من الحاسب أو الجوال، ويحفظ موضع توقفك. بعض الوحدات قد ترافقها جلسة مباشرة اختيارية.'],
                        ['q' => 'متى يُفتح المستوى التالي؟', 'a' => "بعد إكمال {$unlockThreshold}٪ من دروس مستواك الحالي مع تسليم تمرينه."],
                        ['q' => 'هل أحصل على شهادة؟', 'a' => 'نعم، شهادة PDF لكل مستوى تصدر تلقائياً بعد إتمامه، ولها رقم تسلسلي يتحقق منه أي شخص.'],
                        ['q' => 'هل يمكن مشاركة الحساب أو تحميل الفيديو؟', 'a' => 'لا. الحساب شخصي ويعمل على جهازين كحد أقصى، والفيديو يُشاهد داخل المنصة فقط وعليه اسم المشترك.'],
                    ] as $item)
                        <details class="group py-5">
                            <summary class="flex cursor-pointer items-center justify-between gap-4 text-lead font-medium text-slate-900">
                                {{ $item['q'] }}
                                <x-heroicon-o-chevron-down class="size-5 shrink-0 text-slate-500 transition-transform duration-200 group-open:rotate-180 motion-reduce:transition-none" aria-hidden="true" />
                            </summary>
                            <p class="mt-3 max-w-2xl text-body text-slate-600">{{ $item['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- دعوة أخيرة --}}
        <section class="mx-auto max-w-6xl px-4 pb-20 sm:px-6">
            <div class="flex flex-col items-start justify-between gap-6 rounded-2xl bg-slate-900 px-6 py-10 sm:px-10 md:flex-row md:items-center">
                <div>
                    <h2 class="text-heading font-semibold text-white">ابدأ بالمستوى الأول</h2>
                    <p class="mt-2 max-w-xl text-body text-slate-300">أنشئ حسابك، وشاهد الدرس التعريفي، ثم تابع حين تكون جاهزاً.</p>
                </div>
                @auth
                    <x-ui.button :href="route('dashboard')" variant="inverse" size="lg">انتقل إلى لوحة التعلم</x-ui.button>
                @else
                    <x-ui.button :href="route('register')" variant="inverse" size="lg">أنشئ حسابك</x-ui.button>
                @endauth
            </div>
        </section>
    @endif
</x-layouts.site>
