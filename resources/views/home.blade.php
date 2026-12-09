@php
    use App\Support\Arabic;
@endphp
<x-layouts.site>
    @if (! $course)
        <section class="mx-auto max-w-3xl px-4 py-28 text-center sm:px-6">
            <h1 class="text-title font-semibold">الدورة قيد الإعداد</h1>
            <p class="mt-3 text-lead text-stone-600">ستُنشر الدورة ومنهجها هنا قريباً.</p>
        </section>
    @else
        {{-- ===== البطل ===== --}}
        <section class="relative isolate -mt-18 overflow-hidden pt-18">
            <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                <div class="bg-grid absolute inset-0 [mask-image:radial-gradient(ellipse_75%_65%_at_50%_35%,black,transparent)]"></div>
                <div data-motion="decorative" class="absolute -right-40 -top-40 size-[36rem] rounded-full bg-brand-400/25 blur-3xl animate-drift"></div>
                <div data-motion="decorative" class="absolute -left-48 top-48 size-[32rem] rounded-full bg-amber-300/30 blur-3xl animate-drift-slow"></div>
                <div class="absolute inset-x-0 bottom-0 h-32 bg-linear-to-b from-transparent to-canvas"></div>
            </div>

            <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-16 px-4 pb-24 pt-10 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:pb-32 lg:pt-16">
                <div>
                    <p class="inline-flex items-center gap-2.5 rounded-full border border-brand-200 bg-white/80 py-1 pe-4 ps-1 text-secondary text-stone-700 animate-enter">
                        <span class="rounded-full bg-linear-to-l from-brand-500 to-brand-600 px-2.5 py-0.5 text-meta font-medium text-white">بالعربية</span>
                        <span class="sm:hidden">{{ \Illuminate\Support\Str::before($course->title, ':') }}</span>
                        <span class="max-sm:hidden">{{ $course->title }}</span>
                    </p>

                    <h1 class="mt-7 text-balance text-title font-semibold text-ink animate-enter [animation-delay:80ms] sm:text-display lg:text-hero">
                        أنجز عملك اليومي
                        <span class="whitespace-nowrap"><span class="relative isolate inline-block text-brand-600">بالذكاء الاصطناعي<span class="absolute inset-x-[-0.1em] bottom-[0.18em] -z-10 h-[0.32em] origin-right rounded-full bg-brand-200/70 animate-highlight" aria-hidden="true"></span></span>،</span>
                        بدون خلفية تقنية
                    </h1>

                    <p class="mt-7 max-w-xl text-lead text-stone-600 animate-enter [animation-delay:160ms]">
                        دورة مسجّلة في {{ Arabic::levels($stats['levels']) }} و{{ Arabic::modules($stats['modules']) }}. تتعلم في كل وحدة مهارة تطبّقها في تمرين من واقع عملك، وتنتهي بمشروع ختامي وشهادة إتمام.
                    </p>

                    <div class="mt-9 flex flex-wrap gap-3 animate-enter [animation-delay:240ms]">
                        @auth
                            <x-ui.button :href="route('dashboard')" size="lg">
                                انتقل إلى لوحة التعلم
                                <x-heroicon-m-arrow-left class="size-5 transition-transform duration-200 group-hover/btn:-translate-x-1" aria-hidden="true" />
                            </x-ui.button>
                        @else
                            <x-ui.button :href="route('register')" size="lg">
                                أنشئ حسابك
                                <x-heroicon-m-arrow-left class="size-5 transition-transform duration-200 group-hover/btn:-translate-x-1" aria-hidden="true" />
                            </x-ui.button>
                        @endauth
                        <x-ui.button href="#curriculum" variant="secondary" size="lg">
                            <x-heroicon-o-queue-list class="size-5 text-stone-500" aria-hidden="true" />
                            تصفّح المنهج
                        </x-ui.button>
                    </div>

                    <ul class="mt-10 flex flex-wrap gap-x-7 gap-y-3 text-secondary text-stone-700 animate-enter [animation-delay:320ms]">
                        <li class="flex items-center gap-2"><x-heroicon-s-check-circle class="size-5 shrink-0 text-brand-500" aria-hidden="true" />درس تعريفي مجاني</li>
                        <li class="flex items-center gap-2"><x-heroicon-s-check-circle class="size-5 shrink-0 text-brand-500" aria-hidden="true" />شهادة إتمام للدورة</li>
                        <li class="flex items-center gap-2"><x-heroicon-s-check-circle class="size-5 shrink-0 text-brand-500" aria-hidden="true" />من الحاسب أو الجوال</li>
                    </ul>
                </div>

                @include('partials.hero-chat')
            </div>
        </section>

        {{-- ===== الدورة بالأرقام ===== --}}
        <section aria-label="الدورة بالأرقام" class="relative z-10 mx-auto -mt-8 max-w-6xl px-4 sm:px-6">
            <dl data-reveal class="grid grid-cols-2 overflow-hidden rounded-3xl border border-stone-900/10 bg-white shadow-[0_24px_60px_-36px_rgb(61_20_10/0.35)] md:grid-cols-4">
                @foreach ([
                    ['value' => $stats['levels'], 'label' => 'مستويات متدرجة', 'icon' => 'heroicon-o-square-3-stack-3d', 'tone' => 'bg-brand-50 text-brand-600'],
                    ['value' => $stats['modules'], 'label' => 'وحدة تعليمية', 'icon' => 'heroicon-o-rectangle-stack', 'tone' => 'bg-amber-50 text-amber-600'],
                    ['value' => $stats['lessons'], 'label' => 'درساً مسجّلاً', 'icon' => 'heroicon-o-play-circle', 'tone' => 'bg-rose-50 text-rose-600'],
                    ['value' => $stats['exercises'], 'label' => 'تمريناً تطبيقياً', 'icon' => 'heroicon-o-pencil-square', 'tone' => 'bg-emerald-50 text-emerald-600'],
                ] as $stat)
                    <div @class([
                        'flex flex-col items-start gap-3 px-5 py-6 sm:flex-row sm:items-center sm:gap-4 sm:px-7 sm:py-8',
                        'md:border-s md:border-stone-100' => ! $loop->first,
                        'border-s border-stone-100' => $loop->index % 2 === 1,
                        'border-t border-stone-100 md:border-t-0' => $loop->index >= 2,
                    ])>
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl {{ $stat['tone'] }}">
                            <x-dynamic-component :component="$stat['icon']" class="size-6" aria-hidden="true" />
                        </span>
                        <div class="flex flex-col">
                            <dt class="text-secondary text-stone-600">{{ $stat['label'] }}</dt>
                            <dd class="order-first text-title font-semibold leading-tight text-ink tabular-nums" data-count="{{ $stat['value'] }}">{{ $stat['value'] }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- ===== كيف تتعلم ===== --}}
        <section id="how" class="mx-auto max-w-6xl px-4 py-24 sm:px-6 lg:py-32">
            <div data-reveal class="mx-auto max-w-2xl text-center">
                <p class="text-secondary font-medium text-brand-600">كيف تتعلم</p>
                <h2 class="mt-3 text-balance text-heading font-semibold text-ink sm:text-title">تعلّم بالتطبيق، وحدةً بعد وحدة</h2>
                <p class="mt-4 text-lead text-stone-600">كل وحدة تجمع دروساً قصيرة وتمريناً من عملك، وكل مستوى يبني على ما قبله.</p>
            </div>

            <div class="mt-16 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['icon' => 'heroicon-o-play-circle', 'title' => 'دروس فيديو قصيرة', 'text' => 'كل درس بين 8 و15 دقيقة، تشاهده داخل المنصة وتكمل من حيث توقفت.', 'tone' => 'from-brand-400 to-brand-600'],
                    ['icon' => 'heroicon-o-pencil-square', 'title' => 'تمرين من واقع عملك', 'text' => 'في نهاية كل وحدة تمرين تسلّمه نصاً أو ملفاً، ويرد عليك فريق الدورة بملاحظاته.', 'tone' => 'from-amber-400 to-amber-600'],
                    ['icon' => 'heroicon-o-chart-bar', 'title' => 'أربعة مستويات متدرجة', 'text' => 'من الأساسيات إلى الأتمتة والوكلاء، واشتراكك يفتحها كلها من أول يوم.', 'tone' => 'from-rose-400 to-rose-600'],
                    ['icon' => 'heroicon-o-academic-cap', 'title' => 'شهادة إتمام', 'text' => 'تصدر تلقائياً عند إتمام الدورة، برقم تسلسلي يتحقق منه أي شخص.', 'tone' => 'from-emerald-400 to-emerald-600'],
                ] as $feature)
                    <div data-reveal style="--reveal-delay: {{ $loop->index * 90 }}ms"
                         class="group relative overflow-hidden rounded-3xl border border-stone-900/10 bg-white p-7 transition-[transform,box-shadow,border-color] duration-300 ease-(--ease-out) hover:-translate-y-1.5 hover:border-brand-200 hover:shadow-[0_24px_50px_-30px_rgb(61_20_10/0.4)]">
                        <span class="pointer-events-none absolute left-6 top-4 text-[4.5rem] font-semibold leading-none text-stone-900/[0.05] transition-colors duration-300 group-hover:text-brand-500/15" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span class="relative flex size-12 items-center justify-center rounded-2xl bg-linear-to-br {{ $feature['tone'] }} text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.25)] transition-transform duration-300 ease-(--ease-out) group-hover:-rotate-6 group-hover:scale-105">
                            <x-dynamic-component :component="$feature['icon']" class="size-6" aria-hidden="true" />
                        </span>
                        <h3 class="relative mt-6 text-lead font-semibold text-ink">{{ $feature['title'] }}</h3>
                        <p class="relative mt-2 text-secondary text-stone-600">{{ $feature['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ===== رحلتك ===== --}}
        <section id="journey" class="relative isolate overflow-hidden bg-ink py-24 text-white lg:py-32">
            <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                <div class="bg-grid-light absolute inset-0 [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]"></div>
                <div data-motion="decorative" class="absolute -bottom-40 left-1/4 size-[30rem] rounded-full bg-brand-600/30 blur-3xl animate-drift"></div>
                <div data-motion="decorative" class="absolute -top-40 right-1/4 size-[26rem] rounded-full bg-amber-500/15 blur-3xl animate-drift-slow"></div>
            </div>

            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div data-reveal class="max-w-2xl">
                    <p class="text-secondary font-medium text-brand-300">رحلتك في الدورة</p>
                    <h2 class="mt-3 text-balance text-heading font-semibold sm:text-title">من أول درس إلى الشهادة في أربع خطوات</h2>
                </div>

                <div class="relative mt-16">
                <div class="absolute bottom-6 right-6 top-6 w-px bg-white/10 md:hidden" aria-hidden="true"></div>
                <div class="absolute inset-x-[12.5%] top-6 hidden h-px bg-white/10 md:block" aria-hidden="true">
                    <div class="progress-fill h-full bg-linear-to-l from-brand-300 via-brand-500 to-amber-400" style="--p: 1"></div>
                </div>
                <ol class="relative grid gap-10 md:grid-cols-4 md:gap-6">
                    @foreach ([
                        ['title' => 'أنشئ حسابك', 'text' => 'بالبريد ورقم الجوال، وفعّل بريدك في دقيقة.'],
                        ['title' => 'شاهد الدرس التعريفي', 'text' => 'الدرس الأول مجاني، لتعرف أسلوب الدورة قبل الاشتراك.'],
                        ['title' => 'اشترك في الدورة', 'text' => 'اشتراك واحد يفتح المستويات الأربعة بدروسها وتمارينها فوراً.'],
                        ['title' => 'طبّق واحصل على الشهادة', 'text' => 'سلّم تمارينك، وأكمل الدروس، وتصدر شهادتك تلقائياً.'],
                    ] as $step)
                        <li data-reveal style="--reveal-delay: {{ 150 + $loop->index * 120 }}ms" class="relative flex gap-5 md:flex-col md:items-center md:text-center">
                            <span class="relative flex size-12 shrink-0 items-center justify-center rounded-full border border-brand-400/40 bg-[#2a1b14] text-body font-semibold text-brand-300">
                                {{ $loop->iteration }}
                            </span>
                            <div>
                                <h3 class="text-lead font-semibold">{{ $step['title'] }}</h3>
                                <p class="mt-2 text-secondary text-stone-400">{{ $step['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
                </div>
            </div>
        </section>

        {{-- ===== المنهج ===== --}}
        <section id="curriculum" class="bg-canvas-deep">
            <div class="mx-auto max-w-6xl px-4 py-24 sm:px-6 lg:py-32">
                <div class="grid gap-12 lg:grid-cols-[1fr_2fr]">
                    <div data-reveal class="lg:sticky lg:top-28 lg:self-start">
                        <p class="text-secondary font-medium text-brand-600">المنهج</p>
                        <h2 class="mt-3 text-balance text-heading font-semibold text-ink sm:text-title">ماذا ستتعلم بالتفصيل</h2>
                        <p class="mt-4 text-lead text-stone-600">
                            {{ Arabic::levels($stats['levels']) }} و{{ Arabic::modules($stats['modules']) }} و{{ Arabic::lessons($stats['lessons']) }}، تبدأ من أول محادثة وتنتهي بأتمتة عملية من عملك.
                        </p>
                        <dl class="mt-8 space-y-3 text-secondary text-stone-700">
                            <div class="flex items-center gap-3"><dt class="flex size-8 items-center justify-center rounded-lg bg-white text-brand-600 ring-1 ring-stone-900/10"><x-heroicon-s-play class="size-4" aria-hidden="true" /></dt><dd>درس فيديو مسجّل</dd></div>
                            <div class="flex items-center gap-3"><dt class="flex size-8 items-center justify-center rounded-lg bg-white text-amber-600 ring-1 ring-stone-900/10"><x-heroicon-s-pencil class="size-4" aria-hidden="true" /></dt><dd>تمرين تطبيقي يراجعه الفريق</dd></div>
                            <div class="flex items-center gap-3"><dt class="flex h-8 items-center rounded-lg bg-emerald-100 px-2.5 text-meta font-medium text-emerald-800">مجاني</dt><dd>متاح قبل الاشتراك</dd></div>
                        </dl>
                    </div>

                    <ol class="space-y-4">
                        @foreach ($course->levels as $level)
                            @php($lessonCount = $level->modules->sum(fn ($m) => $m->lessons->count()))
                            <li data-reveal style="--reveal-delay: {{ $loop->index * 80 }}ms">
                                <details class="group rounded-3xl border border-stone-900/10 bg-white transition-shadow duration-300 open:shadow-[0_24px_50px_-34px_rgb(61_20_10/0.45)]" @if ($loop->first) open @endif>
                                    <summary class="flex cursor-pointer items-center gap-4 rounded-3xl p-5 transition-colors duration-200 hover:bg-brand-50/40 sm:p-6">
                                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-stone-100 text-lead font-semibold text-stone-700 transition-colors duration-300 group-open:bg-linear-to-br group-open:from-brand-400 group-open:to-brand-600 group-open:text-white">{{ $loop->iteration }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-meta font-medium text-stone-500">المستوى {{ $loop->iteration }}</span>
                                            <span class="block text-lead font-semibold text-ink">{{ $level->title }}</span>
                                            <span class="mt-0.5 block text-secondary text-stone-600">{{ Arabic::modules($level->modules->count()) }} · {{ Arabic::lessons($lessonCount) }}</span>
                                        </span>
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full border border-stone-200 text-stone-500 transition-[transform,background-color,color,border-color] duration-300 ease-(--ease-out) group-open:rotate-45 group-open:border-brand-200 group-open:bg-brand-50 group-open:text-brand-600">
                                            <x-heroicon-m-plus class="size-5" aria-hidden="true" />
                                        </span>
                                    </summary>

                                    <div data-details-body class="border-t border-stone-100 px-5 pb-6 pt-5 sm:px-6">
                                        @if ($level->description)
                                            <p class="flex items-start gap-2.5 rounded-2xl bg-brand-50/60 px-4 py-3 text-secondary text-stone-700">
                                                <x-heroicon-o-flag class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />
                                                <span>{{ $level->description }}</span>
                                            </p>
                                        @endif

                                        <div class="mt-5 space-y-6">
                                            @foreach ($level->modules as $module)
                                                <div>
                                                    <h3 class="flex items-center gap-2 text-body font-semibold text-ink">
                                                        <span class="h-4 w-1 rounded-full bg-brand-500" aria-hidden="true"></span>
                                                        {{ $module->title }}
                                                    </h3>
                                                    <ul class="mt-3 divide-y divide-stone-100 overflow-hidden rounded-2xl border border-stone-200">
                                                        @foreach ($module->lessons as $lesson)
                                                            <li class="group/row relative flex items-center gap-3 px-4 py-3 text-secondary text-stone-700 transition-colors duration-150 hover:bg-canvas">
                                                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-500 transition-colors duration-150 group-hover/row:bg-brand-600 group-hover/row:text-white">
                                                                    <x-heroicon-s-play class="size-3.5" aria-hidden="true" />
                                                                </span>
                                                                @if ($lesson->is_free_preview)
                                                                    <a href="{{ route('lessons.show', $lesson) }}" class="flex-1 font-medium text-ink underline-offset-4 after:absolute after:inset-0 hover:underline">{{ $lesson->title }}</a>
                                                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-meta font-medium text-emerald-800">شاهده مجاناً</span>
                                                                @else
                                                                    <span class="flex-1">{{ $lesson->title }}</span>
                                                                @endif
                                                            </li>
                                                        @endforeach
                                                        @foreach ($module->exercises as $exercise)
                                                            <li class="flex items-center gap-3 bg-amber-50/60 px-4 py-3 text-secondary text-stone-700">
                                                                <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                                                    <x-heroicon-s-pencil class="size-3.5" aria-hidden="true" />
                                                                </span>
                                                                <span class="flex-1"><span class="font-medium text-ink">التمرين:</span> {{ $exercise->title }}</span>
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

        {{-- ===== الاشتراك ===== --}}
        <section id="pricing" class="relative isolate overflow-hidden">
            <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                <div data-motion="decorative" class="absolute -right-40 top-10 size-[30rem] rounded-full bg-brand-200/40 blur-3xl animate-drift-slow"></div>
            </div>
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-24 sm:px-6 lg:grid-cols-[1fr_26rem] lg:py-32">
                <div data-reveal>
                    <p class="text-secondary font-medium text-brand-600">الاشتراك</p>
                    <h2 class="mt-3 text-balance text-heading font-semibold text-ink sm:text-title">اشتراك واحد يفتح الدورة كاملة</h2>
                    <p class="mt-4 max-w-xl text-lead text-stone-600">تدفع مرة واحدة، وتبدأ من أي مستوى تريد. والأهم أنك لا تتعلم وحدك: فريق الدورة يراجع تمارينك ويرافقك في الجلسات المباشرة.</p>
                    <dl class="mt-8 grid max-w-xl grid-cols-2 gap-4">
                        <div class="rounded-2xl border border-stone-900/10 bg-white p-4">
                            <dt class="text-secondary text-stone-600">يبدأ وصولك</dt>
                            <dd class="mt-1 text-body font-semibold text-ink">فور الدفع</dd>
                        </div>
                        <div class="rounded-2xl border border-stone-900/10 bg-white p-4">
                            <dt class="text-secondary text-stone-600">الدفع</dt>
                            <dd class="mt-1 text-body font-semibold text-ink">آمن عبر ماي فاتورة</dd>
                        </div>
                    </dl>
                </div>

                <div data-reveal style="--reveal-delay: 120ms" class="relative overflow-hidden rounded-3xl border border-stone-900/10 bg-white p-7 shadow-[0_30px_60px_-40px_rgb(61_20_10/0.4)] sm:p-8">
                    <div class="absolute inset-x-0 top-0 h-1 bg-linear-to-l from-brand-400 via-brand-500 to-brand-700" aria-hidden="true"></div>
                    <p class="flex items-center justify-between text-secondary font-medium text-stone-600">
                        الدورة كاملة
                        <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-meta font-medium text-brand-700">{{ \App\Support\Arabic::levels($stats['levels']) }}</span>
                    </p>
                    @if ($forSale)
                        <p class="mt-4 flex items-baseline gap-2 text-ink">
                            <bdi dir="ltr" class="text-display font-semibold tabular-nums">{{ \App\Support\Money::format($course->price) }}</bdi>
                            <span class="text-lead font-medium text-stone-600">ر.س</span>
                        </p>
                        <p class="mt-1 text-secondary text-stone-500">شامل ضريبة القيمة المضافة · دفعة واحدة</p>
                    @else
                        <p class="mt-4 text-heading font-semibold text-ink">يُعلن السعر قريباً</p>
                        <p class="mt-1 text-secondary text-stone-500">أنشئ حسابك الآن وشاهد الدرس التعريفي مجاناً.</p>
                    @endif

                    <ul class="mt-6 space-y-3 border-t border-stone-100 pt-6 text-secondary text-stone-700">
                        @foreach ([
                            \App\Support\Arabic::levels($stats['levels']).' و'.\App\Support\Arabic::modules($stats['modules']).' و'.\App\Support\Arabic::lessons($stats['lessons']),
                            'تمرين في كل وحدة يراجعه فريق الدورة بملاحظاته',
                            'جلسات مباشرة للأسئلة والتطبيق',
                            'شهادة إتمام للدورة برقم تسلسلي',
                            'تشاهد من الحاسب أو الجوال وتكمل من حيث توقفت',
                        ] as $feature)
                            <li class="flex items-start gap-2.5"><x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-brand-500" aria-hidden="true" />{{ $feature }}</li>
                        @endforeach
                    </ul>

                    <div class="mt-7">
                        @if ($subscribed)
                            <x-ui.button :href="route('dashboard')" class="w-full">أنت مشترك، انتقل إلى لوحة التعلم</x-ui.button>
                        @elseif ($forSale)
                            <x-ui.button :href="route('checkout.show')" size="lg" class="w-full">
                                اشترك الآن
                                <x-heroicon-m-arrow-left class="size-5 transition-transform duration-200 group-hover/btn:-translate-x-1" aria-hidden="true" />
                            </x-ui.button>
                        @else
                            <x-ui.button :href="route('register')" size="lg" class="w-full">أنشئ حسابك</x-ui.button>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== الأسئلة الشائعة ===== --}}
        <section id="faq" class="mx-auto max-w-6xl px-4 py-24 sm:px-6 lg:py-32">
            <div class="grid gap-12 lg:grid-cols-[1fr_2fr]">
                <div data-reveal>
                    <p class="text-secondary font-medium text-brand-600">الأسئلة الشائعة</p>
                    <h2 class="mt-3 text-balance text-heading font-semibold text-ink sm:text-title">قبل أن تبدأ</h2>
                    <p class="mt-4 text-lead text-stone-600">إجابات مختصرة عن أكثر ما يُسأل عنه.</p>
                </div>

                <div class="space-y-3">
                    @foreach ([
                        ['q' => 'هل أحتاج خلفية تقنية؟', 'a' => 'لا. الدورة مصممة لموظفين بلا خلفية في الذكاء الاصطناعي، وتبدأ من أول محادثة مع Claude.'],
                        ['q' => 'كيف أشاهد الدروس؟', 'a' => 'الدروس فيديو مسجّل تشاهده داخل المنصة من الحاسب أو الجوال، ويحفظ موضع توقفك. بعض الوحدات قد ترافقها جلسة مباشرة اختيارية.'],
                        ['q' => 'ماذا يشمل الاشتراك؟', 'a' => 'اشتراك واحد في الدورة كاملة يفتح المستويات الأربعة فوراً بدروسها وتمارينها وجلساتها المباشرة. السعر شامل ضريبة القيمة المضافة.'],
                        ['q' => 'هل أحصل على شهادة؟', 'a' => 'نعم، شهادة PDF للدورة كاملة تصدر تلقائياً عند إكمال كل الدروس وقبول تمارينك، ولها رقم تسلسلي يتحقق منه أي شخص.'],
                        ['q' => 'هل يمكن مشاركة الحساب أو تحميل الفيديو؟', 'a' => 'لا. الحساب شخصي، والدروس تُشاهد داخل المنصة فقط بمشغّل لا يتيح التنزيل.'],
                    ] as $item)
                        <details data-reveal style="--reveal-delay: {{ $loop->index * 70 }}ms" class="group rounded-2xl border border-stone-900/10 bg-white transition-[border-color,box-shadow] duration-300 open:border-brand-200 open:shadow-[0_18px_40px_-30px_rgb(61_20_10/0.45)]">
                            <summary class="flex cursor-pointer items-center justify-between gap-4 px-5 py-5 text-body font-medium text-ink sm:px-6 sm:text-lead">
                                {{ $item['q'] }}
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-600 transition-[transform,background-color,color] duration-300 ease-(--ease-out) group-open:rotate-45 group-open:bg-brand-600 group-open:text-white">
                                    <x-heroicon-m-plus class="size-5" aria-hidden="true" />
                                </span>
                            </summary>
                            <p data-details-body class="max-w-2xl px-5 pb-5 text-body text-stone-600 sm:px-6">{{ $item['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== دعوة أخيرة ===== --}}
        <section class="mx-auto max-w-6xl px-4 pb-24 sm:px-6">
            <div data-reveal class="relative isolate overflow-hidden rounded-[2rem] bg-linear-to-bl from-brand-600 via-brand-700 to-brand-900 px-6 py-14 text-white sm:px-14 sm:py-16">
                <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
                    <div class="bg-grid-light absolute inset-0 [mask-image:radial-gradient(ellipse_at_left,black,transparent_70%)]"></div>
                    <div data-motion="decorative" class="absolute -left-20 -top-24 size-80 rounded-full bg-amber-300/30 blur-3xl animate-drift"></div>
                    <div data-motion="decorative" class="absolute -bottom-32 right-10 size-96 rounded-full bg-brand-300/20 blur-3xl animate-drift-slow"></div>
                </div>

                <div class="flex flex-col items-start justify-between gap-8 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-balance text-heading font-semibold sm:text-title">ابدأ رحلتك مع Claude اليوم</h2>
                        <p class="mt-3 max-w-xl text-lead text-brand-100">أنشئ حسابك، وشاهد الدرس التعريفي مجاناً، ثم تابع حين تكون جاهزاً.</p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        @auth
                            <x-ui.button :href="route('dashboard')" variant="inverse" size="lg">انتقل إلى لوحة التعلم</x-ui.button>
                        @else
                            <x-ui.button :href="route('register')" variant="inverse" size="lg">
                                أنشئ حسابك
                                <x-heroicon-m-arrow-left class="size-5 transition-transform duration-200 group-hover/btn:-translate-x-1" aria-hidden="true" />
                            </x-ui.button>
                            <x-ui.button :href="route('login')" variant="outline-inverse" size="lg">لديّ حساب</x-ui.button>
                        @endauth
                    </div>
                </div>
            </div>
        </section>
    @endif
</x-layouts.site>
