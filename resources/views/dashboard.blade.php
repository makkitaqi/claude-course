@php
    use App\Support\Arabic;
    $firstName = \Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name;
    $overall = ($stats['lessons'][1] ?? 0) > 0 ? (int) round($stats['lessons'][0] / $stats['lessons'][1] * 100) : 0;
@endphp
<x-layouts.app title="لوحة التعلم">
    @if (request()->boolean('verified'))
        <x-alert class="mb-6">فُعّل بريدك الإلكتروني. أهلاً بك في الدورة.</x-alert>
    @endif

    {{-- ===== الترحيب والتقدم العام ===== --}}
    <section class="relative isolate overflow-hidden rounded-[2rem] bg-ink px-6 py-8 text-white animate-enter sm:px-10 sm:py-10">
        <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
            <div class="bg-grid-light absolute inset-0 [mask-image:radial-gradient(ellipse_at_left,black,transparent_70%)]"></div>
            <div data-motion="decorative" class="absolute -left-24 -top-32 size-96 rounded-full bg-brand-600/40 blur-3xl animate-drift"></div>
            <div data-motion="decorative" class="absolute -bottom-40 left-1/3 size-80 rounded-full bg-amber-500/15 blur-3xl animate-drift-slow"></div>
        </div>

        <div class="flex flex-col gap-8 md:flex-row md:items-center md:justify-between">
            <div class="min-w-0">
                <p class="text-secondary text-brand-300">{{ now()->translatedFormat('l j F') }}</p>
                <h1 class="mt-2 text-heading font-semibold sm:text-title">مرحباً، {{ $firstName }}</h1>
                <p class="mt-2 max-w-lg text-body text-stone-300">
                    @if ($course)
                        تقدّمك في دورة «{{ $course->title }}».
                    @else
                        الدورة قيد الإعداد، وستظهر هنا عند نشرها.
                    @endif
                </p>

                @if ($course)
                    <{{ $nextLesson ? 'a' : 'div' }} @if ($nextLesson) href="{{ route('lessons.show', $nextLesson) }}" @endif class="group mt-7 flex max-w-md items-center gap-4 rounded-2xl border border-white/10 bg-white/[0.06] p-3 pe-5 shadow-[inset_0_1px_0_rgb(255_255_255/0.06)] transition-colors duration-200 hover:border-white/20 hover:bg-white/[0.1]">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-linear-to-br from-brand-400 to-brand-600 text-white transition-transform duration-200 group-hover:scale-105">
                            <x-heroicon-s-play class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-meta text-stone-400">الدرس التالي</h2>
                            @if ($nextLesson)
                                <p class="truncate text-body font-medium text-white">{{ $nextLesson->title }}</p>
                                <p class="truncate text-meta text-stone-400">{{ $nextLessonLevel?->title }} · {{ $nextLessonModule?->title }}</p>
                            @else
                                <p class="text-body font-medium text-white">أكملت كل الدروس المتاحة لك. أحسنت.</p>
                            @endif
                        </div>
                    </{{ $nextLesson ? 'a' : 'div' }}>
                @endif
            </div>

            @if ($course)
                <div class="flex shrink-0 items-center gap-5 md:flex-col md:gap-2">
                    <div class="relative size-36">
                        <svg viewBox="0 0 44 44" class="size-full -rotate-90" aria-hidden="true">
                            <circle cx="22" cy="22" r="18" fill="none" stroke="rgb(255 255 255 / 0.1)" stroke-width="4" />
                            <circle cx="22" cy="22" r="18" fill="none" stroke="url(#overall-ring)" stroke-width="4" stroke-linecap="round" pathLength="100" stroke-dasharray="100" stroke-dashoffset="{{ 100 - $overall }}" class="progress-ring" />
                            <defs>
                                <linearGradient id="overall-ring" x1="0" y1="0" x2="44" y2="44" gradientUnits="userSpaceOnUse">
                                    <stop offset="0" stop-color="#fdb085" />
                                    <stop offset="1" stop-color="#ec6d32" />
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-heading font-semibold tabular-nums"><span data-count="{{ $overall }}">{{ $overall }}</span>٪</span>
                            <span class="text-meta text-stone-400">من الدورة</span>
                        </div>
                    </div>
                    <p class="text-secondary text-stone-300 md:text-center">{{ $stats['lessons'][0] }} من {{ Arabic::lessons($stats['lessons'][1]) }}</p>
                </div>
            @endif
        </div>
    </section>

    @if ($course)
        {{-- ===== المؤشرات ===== --}}
        <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['label' => 'الدروس المكتملة', 'value' => $stats['lessons'], 'icon' => 'heroicon-o-play-circle', 'tile' => 'bg-brand-50 text-brand-600', 'bar' => 'from-brand-400 to-brand-600'],
                ['label' => 'التمارين المقبولة', 'value' => $stats['exercises'], 'icon' => 'heroicon-o-pencil-square', 'tile' => 'bg-amber-50 text-amber-600', 'bar' => 'from-amber-300 to-amber-500'],
                ['label' => 'المستويات المتاحة', 'value' => $stats['levels'], 'icon' => 'heroicon-o-lock-open', 'tile' => 'bg-sky-50 text-sky-600', 'bar' => 'from-sky-300 to-sky-500'],
                ['label' => 'شهادة الدورة', 'value' => $stats['certificate'], 'icon' => 'heroicon-o-academic-cap', 'tile' => 'bg-emerald-50 text-emerald-600', 'bar' => 'from-emerald-300 to-emerald-500'],
            ] as $stat)
                @php($ratio = $stat['value'][1] > 0 ? $stat['value'][0] / $stat['value'][1] : 0)
                <div data-reveal style="--reveal-delay: {{ 100 + $loop->index * 70 }}ms" class="flex flex-col rounded-3xl border border-stone-900/10 bg-white p-5 transition-[transform,box-shadow] duration-300 ease-(--ease-out) hover:-translate-y-1 hover:shadow-[0_20px_40px_-28px_rgb(61_20_10/0.4)]">
                    <dt class="flex items-center justify-between gap-3 text-secondary text-stone-600">
                        {{ $stat['label'] }}
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $stat['tile'] }}">
                            <x-dynamic-component :component="$stat['icon']" class="size-5" aria-hidden="true" />
                        </span>
                    </dt>
                    <dd class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-title font-semibold leading-tight text-ink tabular-nums" data-count="{{ $stat['value'][0] }}">{{ $stat['value'][0] }}</span>
                        <span class="text-secondary text-stone-500">من {{ $stat['value'][1] }}</span>
                    </dd>
                    <dd class="mt-4 h-1.5 overflow-hidden rounded-full bg-stone-100" aria-hidden="true">
                        <div class="progress-fill h-full rounded-full bg-linear-to-l {{ $stat['bar'] }}" style="--p: {{ round($ratio, 3) }}"></div>
                    </dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
            {{-- ===== مسار التعلم ===== --}}
            <section data-reveal style="--reveal-delay: 200ms" class="rounded-3xl border border-stone-900/10 bg-white" aria-labelledby="path-title">
                <div class="flex items-center justify-between gap-4 border-b border-stone-100 px-5 py-5 sm:px-7">
                    <div>
                        <h2 id="path-title" class="text-lead font-semibold text-ink">مسار التعلم</h2>
                        <p class="mt-0.5 text-secondary text-stone-600">{{ Arabic::levels($levels->count()) }} تتدرج من الأساسيات إلى المتقدم.</p>
                    </div>
                    <a href="{{ route('home') }}#curriculum" class="hidden shrink-0 items-center gap-1 text-secondary font-medium text-brand-700 hover:text-brand-800 sm:flex">
                        المنهج كاملاً
                        <x-heroicon-m-arrow-left class="size-4" aria-hidden="true" />
                    </a>
                </div>

                <ol class="px-5 py-6 sm:px-7">
                    @foreach ($levels as $item)
                        <li class="relative flex gap-4 pb-7 last:pb-0 not-last:after:absolute not-last:after:bottom-0 not-last:after:right-[1.375rem] not-last:after:top-12 not-last:after:w-px not-last:after:bg-stone-200">
                            <span @class([
                                'relative z-10 flex size-11 shrink-0 items-center justify-center rounded-2xl text-body font-semibold',
                                'bg-emerald-500 text-white' => $item->status === 'completed',
                                'bg-linear-to-br from-brand-400 to-brand-600 text-white ring-4 ring-brand-100' => $item->status === 'enrolled',
                                'bg-stone-100 text-stone-500' => $item->status === 'not_enrolled',
                            ])>
                                @if ($item->status === 'completed')
                                    <x-heroicon-m-check class="size-5" aria-hidden="true" />
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>

                            <div class="min-w-0 flex-1 pt-0.5">
                                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                                    <div>
                                        <h3 class="text-body font-semibold text-ink">
                                            @if ($item->resume)
                                                <a href="{{ route('lessons.show', $item->resume) }}" class="transition-colors hover:text-brand-700">{{ $item->model->title }}</a>
                                            @else
                                                {{ $item->model->title }}
                                            @endif
                                        </h3>
                                        <p class="mt-0.5 text-secondary text-stone-600">{{ Arabic::modules($item->model->modules_count) }} · {{ Arabic::lessons($item->lessons_total) }}</p>
                                    </div>
                                    <span @class([
                                        'flex items-center gap-1.5 rounded-full px-2.5 py-1 text-meta font-medium',
                                        'bg-emerald-50 text-emerald-700' => $item->status === 'completed',
                                        'bg-brand-50 text-brand-700' => $item->status === 'enrolled',
                                        'bg-stone-100 text-stone-600' => $item->status === 'not_enrolled',
                                    ])>
                                        @if ($item->status === 'not_enrolled')
                                            <x-heroicon-m-lock-closed class="size-3.5" aria-hidden="true" />
                                            غير مشترك
                                        @elseif ($item->status === 'completed')
                                            <x-heroicon-m-check-badge class="size-3.5" aria-hidden="true" />
                                            مكتمل
                                        @else
                                            <x-heroicon-m-bolt class="size-3.5" aria-hidden="true" />
                                            مشترك
                                        @endif
                                    </span>
                                </div>

                                <div class="mt-3 flex items-center gap-3">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-stone-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item->percent }}" aria-label="نسبة إكمال {{ $item->model->title }}">
                                        <div @class([
                                            'progress-fill h-full rounded-full bg-linear-to-l',
                                            'from-emerald-400 to-emerald-600' => $item->status === 'completed',
                                            'from-brand-400 to-brand-600' => $item->status !== 'completed',
                                        ]) style="--p: {{ $item->percent / 100 }}"></div>
                                    </div>
                                    <span class="shrink-0 text-meta text-stone-500 tabular-nums">{{ $item->lessons_done }} من {{ $item->lessons_total }}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            <div class="space-y-6">
                {{-- ===== شهادة الدورة ===== --}}
                @if ($certificate)
                    <section data-reveal style="--reveal-delay: 240ms" class="relative overflow-hidden rounded-3xl bg-ink p-6 text-white" aria-labelledby="certificate-title">
                        <div data-motion="decorative" class="pointer-events-none absolute -left-16 -top-20 size-56 rounded-full bg-brand-600/40 blur-3xl animate-drift" aria-hidden="true"></div>
                        <span class="relative flex size-10 items-center justify-center rounded-xl bg-white/10 text-brand-300"><x-heroicon-o-academic-cap class="size-5" aria-hidden="true" /></span>
                        <h2 id="certificate-title" class="relative mt-4 text-body font-semibold">شهادتك جاهزة</h2>
                        <p class="relative mt-1.5 text-secondary text-stone-300">أتممت الدورة كاملة. رقمها التسلسلي <bdi dir="ltr" class="whitespace-nowrap text-white">{{ $certificate->serial }}</bdi>.</p>
                        <div class="relative mt-4 flex flex-wrap gap-2">
                            <x-ui.button :href="route('certificate.download')" variant="inverse" size="sm">
                                <x-heroicon-m-arrow-down-tray class="size-4" aria-hidden="true" />
                                حمّل الشهادة
                            </x-ui.button>
                            <x-ui.button :href="$certificate->verifyUrl()" variant="outline-inverse" size="sm">صفحة التحقق</x-ui.button>
                        </div>
                    </section>
                @elseif ($subscribed && $progress)
                    <section data-reveal style="--reveal-delay: 240ms" class="rounded-3xl border border-stone-900/10 bg-white p-6" aria-labelledby="certificate-title">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><x-heroicon-o-academic-cap class="size-5" aria-hidden="true" /></span>
                        <h2 id="certificate-title" class="mt-4 text-body font-semibold text-ink">شهادة إتمام الدورة</h2>
                        <p class="mt-1.5 text-secondary text-stone-700">تصدر تلقائياً عند إكمال كل الدروس وقبول كل التمارين.</p>
                        <dl class="mt-4 space-y-2 text-secondary">
                            <div class="flex items-center justify-between"><dt class="text-stone-600">الدروس</dt><dd class="text-ink tabular-nums">{{ $progress['lessons_done'] }} من {{ $progress['lessons_total'] }}</dd></div>
                            <div class="flex items-center justify-between"><dt class="text-stone-600">التمارين المقبولة</dt><dd class="text-ink tabular-nums">{{ $progress['exercises_approved'] }} من {{ $progress['exercises_total'] }}</dd></div>
                        </dl>
                    </section>
                @endif

                {{-- ===== الاشتراك ===== --}}
                <section data-reveal style="--reveal-delay: 280ms" class="relative overflow-hidden rounded-3xl border border-brand-200 bg-linear-to-br from-brand-50 to-white p-6" aria-labelledby="subscription-title">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-white text-brand-600 ring-1 ring-brand-200">
                        <x-dynamic-component :component="$subscribed ? 'heroicon-o-check-badge' : 'heroicon-o-sparkles'" class="size-5" aria-hidden="true" />
                    </span>
                    @if ($subscribed)
                        <h2 id="subscription-title" class="mt-4 text-body font-semibold text-ink">مشترك في الدورة كاملة</h2>
                        <p class="mt-1.5 text-secondary text-stone-700">
                            المستويات كلها مفتوحة لك منذ {{ \Illuminate\Support\Carbon::parse($subscribedSince)->translatedFormat('j F Y') }}.
                        </p>
                        <a href="{{ route('orders.index') }}" class="mt-3 inline-flex items-center gap-1.5 text-secondary font-medium text-brand-700 hover:underline">
                            مشترياتي
                            <x-heroicon-m-arrow-left class="size-4" aria-hidden="true" />
                        </a>
                    @elseif ($forSale)
                        <h2 id="subscription-title" class="mt-4 text-body font-semibold text-ink">اشترك في الدورة كاملة</h2>
                        <p class="mt-1.5 text-secondary text-stone-700">
                            المستويات الأربعة بدروسها وتمارينها مقابل <bdi dir="ltr" class="font-semibold text-ink">{{ \App\Support\Money::format($course->price) }}</bdi> ر.س شاملة الضريبة.
                        </p>
                        <x-ui.button :href="route('checkout.show')" size="sm" class="mt-4">
                            اشترك الآن
                            <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
                        </x-ui.button>
                    @else
                        <h2 id="subscription-title" class="mt-4 text-body font-semibold text-ink">الاشتراك يُفتح قريباً</h2>
                        <p class="mt-1.5 text-secondary text-stone-700">شاهد الدرس التعريفي الآن، وسنعلن سعر الدورة قريباً.</p>
                    @endif
                </section>

                {{-- ===== الجلسات المباشرة ===== --}}
                <section data-reveal style="--reveal-delay: 340ms" class="rounded-3xl border border-stone-900/10 bg-white" aria-labelledby="live-title">
                    <div class="flex items-center gap-3 border-b border-stone-100 px-6 py-4">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                            <x-heroicon-o-video-camera class="size-5" aria-hidden="true" />
                        </span>
                        <h2 id="live-title" class="text-body font-semibold text-ink">الجلسات المباشرة</h2>
                    </div>
                    @forelse ($liveSessions as $module)
                        <a href="{{ $module->live_session_url }}" target="_blank" rel="noopener noreferrer" class="group flex items-center gap-3 border-b border-stone-100 px-6 py-3.5 text-secondary transition-colors last:border-b-0 hover:bg-canvas">
                            <span class="relative flex size-2.5">
                                <span data-motion="decorative" class="absolute inline-flex size-full animate-ping rounded-full bg-rose-400 opacity-60"></span>
                                <span class="relative inline-flex size-2.5 rounded-full bg-rose-500"></span>
                            </span>
                            <span class="flex-1 text-stone-800">{{ $module->title }}</span>
                            <x-heroicon-m-arrow-up-left class="size-4 text-stone-400 transition-transform duration-200 group-hover:-translate-x-0.5 group-hover:-translate-y-0.5" aria-hidden="true" />
                        </a>
                    @empty
                        <div class="px-6 py-6 text-center">
                            <p class="text-secondary text-stone-500">لا توجد جلسات مباشرة مجدولة حالياً.</p>
                        </div>
                    @endforelse
                </section>
            </div>
        </div>
    @endif
</x-layouts.app>
