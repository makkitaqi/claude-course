@php use App\Support\Arabic; @endphp
<x-filament-widgets::widget>
    <section class="relative isolate overflow-hidden rounded-3xl bg-ink px-6 py-8 text-white sm:px-10 animate-enter">
        <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
            <div data-motion="decorative" class="absolute -left-24 -top-32 size-96 rounded-full bg-[#c4511c]/45 blur-3xl animate-drift"></div>
            <div data-motion="decorative" class="absolute -bottom-40 left-1/3 size-80 rounded-full bg-amber-500/20 blur-3xl animate-drift [animation-direction:alternate-reverse]"></div>
            <div class="absolute inset-0 [background-image:linear-gradient(to_right,rgb(255_255_255/0.05)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.05)_1px,transparent_1px)] [background-size:44px_44px] [mask-image:radial-gradient(ellipse_at_left,black,transparent_70%)]"></div>
        </div>

        <div class="flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-sm text-[#fdb085]">{{ now()->translatedFormat('l j F Y') }}</p>
                <h2 class="mt-2 text-2xl font-semibold sm:text-3xl">مرحباً، {{ $firstName }}</h2>
                <p class="mt-2 max-w-xl text-base text-stone-300">
                    @if ($pendingReviews > 0)
                        لديك {{ Arabic::count($pendingReviews, ['تسليم واحد', 'تسليمان', 'تسليمات', 'تسليماً', 'تسليم']) }} بانتظار المراجعة.
                    @else
                        لا توجد تسليمات بانتظار المراجعة.
                    @endif
                    @if ($lessonsWithoutVideo > 0)
                        {{ Arabic::lessons($lessonsWithoutVideo) }} تنتظر رفع الفيديو.
                    @endif
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ $createLessonUrl }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#c4511c] px-5 text-sm font-medium text-white transition-colors duration-200 hover:bg-[#a93f17]">
                        <x-filament::icon icon="heroicon-m-plus" class="size-5" />
                        إضافة درس
                    </a>
                    <a href="{{ $levelsUrl }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-white/20 px-5 text-sm font-medium text-white transition-colors duration-200 hover:border-white/40 hover:bg-white/5">
                        <x-filament::icon icon="heroicon-o-squares-2x2" class="size-5" />
                        إدارة المستويات
                    </a>
                    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="inline-flex h-11 items-center gap-2 rounded-xl px-4 text-sm font-medium text-stone-300 transition-colors duration-200 hover:text-white">
                        عرض الموقع
                        <x-filament::icon icon="heroicon-m-arrow-up-left" class="size-4" />
                    </a>
                </div>
            </div>

            <dl class="grid shrink-0 grid-cols-3 gap-3 sm:gap-4">
                @foreach ([
                    ['label' => 'طلاب جدد', 'hint' => 'هذا الأسبوع', 'value' => $newStudents],
                    ['label' => 'للمراجعة', 'hint' => 'تسليمات', 'value' => $pendingReviews],
                    ['label' => 'بلا فيديو', 'hint' => 'دروس', 'value' => $lessonsWithoutVideo],
                ] as $item)
                    <div class="flex flex-col rounded-2xl border border-white/10 bg-white/[0.05] px-4 py-4 shadow-[inset_0_1px_0_rgb(255_255_255/0.06)] sm:min-w-28">
                        <dt class="text-xs text-stone-400">{{ $item['label'] }}</dt>
                        <dd class="order-first text-3xl font-semibold tabular-nums">{{ $item['value'] }}</dd>
                        <dd class="text-xs text-stone-500">{{ $item['hint'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
</x-filament-widgets::widget>
