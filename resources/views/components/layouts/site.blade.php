@props(['title' => null])
@php
    $sections = [
        'how' => 'كيف تتعلم',
        'journey' => 'رحلتك',
        'curriculum' => 'المنهج',
        'pricing' => 'الاشتراك',
        'faq' => 'الأسئلة الشائعة',
    ];
    $skills = ['كتابة الطلب الفعّال', 'تلخيص المستندات', 'الملفات والصور والبحث', 'الكتابة والتحرير والترجمة', 'Artifacts', 'Projects', 'تحليل البيانات', 'الموصلات', 'Claude Code', 'الوكلاء والأتمتة', 'MCP وAPI'];
@endphp
<x-layouts.base :title="$title">
    <header data-header class="sticky top-0 z-40 border-b border-transparent transition-[background-color,border-color,box-shadow] duration-300 data-scrolled:border-stone-900/10 data-scrolled:bg-canvas/90 data-scrolled:shadow-[0_10px_30px_-18px_rgb(28_20_16/0.25)] data-scrolled:backdrop-blur-md">
        <div class="mx-auto flex h-18 max-w-6xl items-center justify-between gap-6 px-4 sm:px-6">
            <x-logo />

            <nav class="hidden items-center lg:flex" aria-label="أقسام الصفحة">
                @foreach ($sections as $id => $label)
                    <a href="{{ route('home') }}#{{ $id }}" data-spy="{{ $id }}"
                       class="relative rounded-full px-4 py-2 text-secondary font-medium text-stone-600 transition-colors duration-200 after:absolute after:inset-x-4 after:bottom-0.5 after:h-0.5 after:origin-center after:scale-x-0 after:rounded-full after:bg-brand-500 after:transition-transform after:duration-200 after:ease-(--ease-out) hover:text-ink hover:after:scale-x-100 data-active:text-brand-700 data-active:after:scale-x-100">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <x-ui.button :href="route('dashboard')" size="sm">
                        لوحة التعلم
                        <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
                    </x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm" class="max-sm:hidden">الدخول</x-ui.button>
                    <x-ui.button :href="route('register')" size="sm" class="max-sm:hidden">
                        ابدأ الآن
                        <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
                    </x-ui.button>
                @endauth

                <details data-menu class="relative lg:hidden">
                    <summary class="flex size-11 cursor-pointer items-center justify-center rounded-xl text-stone-700 transition-colors hover:bg-stone-900/5" aria-label="القائمة">
                        <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
                    </summary>
                    <div data-menu-panel class="absolute left-0 top-13 w-64 origin-top-left rounded-2xl border border-stone-900/10 bg-white p-2 shadow-[0_20px_40px_-20px_rgb(28_20_16/0.3)]">
                        @foreach ($sections as $id => $label)
                            <a href="{{ route('home') }}#{{ $id }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 text-body text-stone-800 hover:bg-canvas">
                                {{ $label }}
                                <x-heroicon-m-chevron-left class="size-4 text-stone-400" aria-hidden="true" />
                            </a>
                        @endforeach
                        @guest
                            <div class="my-2 border-t border-stone-200"></div>
                            <a href="{{ route('login') }}" class="block rounded-xl px-3 py-2.5 text-body text-stone-800 hover:bg-canvas">الدخول</a>
                            <x-ui.button :href="route('register')" class="mt-1 w-full">أنشئ حسابك</x-ui.button>
                        @endguest
                    </div>
                </details>
            </div>
        </div>

        {{-- شريط تقدّم القراءة --}}
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-0.5 overflow-hidden" aria-hidden="true">
            <div data-scroll-progress class="h-full origin-right scale-x-0 bg-linear-to-l from-brand-400 via-brand-500 to-brand-600"></div>
        </div>
    </header>

    <main id="main">
        {{ $slot }}
    </main>

    <footer class="relative isolate overflow-hidden bg-ink text-stone-300">
        {{-- توهّج خلفي بطيء --}}
        <div class="pointer-events-none absolute -top-56 left-1/2 -z-10 size-[40rem] -translate-x-1/2 rounded-full bg-brand-600/20 blur-3xl" aria-hidden="true">
            <div data-motion="decorative" class="size-full rounded-full bg-amber-500/10 animate-drift-slow"></div>
        </div>
        <div class="bg-grid-light pointer-events-none absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_top,black,transparent_70%)]" aria-hidden="true"></div>

        {{-- خط علوي يمرّ عليه وميض --}}
        <div class="relative h-px overflow-hidden bg-white/10" aria-hidden="true">
            <span data-motion="decorative" class="absolute inset-y-0 w-1/3 bg-linear-to-l from-transparent via-brand-400 to-transparent animate-shine"></span>
        </div>

        {{-- شريط المهارات المتحرك --}}
        <div class="overflow-hidden border-b border-white/10 py-6 [mask-image:linear-gradient(to_right,transparent,black_12%,black_88%,transparent)]" aria-hidden="true">
            <div data-motion="decorative" class="flex w-max animate-marquee hover:[animation-play-state:paused]">
                @foreach ([1, 2] as $copy)
                    <div class="flex shrink-0 items-center gap-10 pe-10">
                        @foreach ($skills as $skill)
                            <span class="flex items-center gap-10 whitespace-nowrap text-lead text-stone-400">
                                {{ $skill }}
                                <svg viewBox="0 0 12 12" class="size-3 text-brand-500" fill="currentColor"><path d="M6 0l1.6 4.4L12 6l-4.4 1.6L6 12 4.4 7.6 0 6l4.4-1.6z"/></svg>
                            </span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mx-auto grid max-w-6xl grid-cols-2 gap-x-6 gap-y-12 px-4 pb-10 pt-16 sm:px-6 md:grid-cols-[1.6fr_1fr_1fr]">
            <div class="col-span-2 max-w-sm md:col-span-1">
                <x-logo inverse size="lg" />
                <p class="mt-5 text-secondary text-stone-400">دورة عملية عن بعد تعلّم الموظفين العمل مع Claude، من كتابة أول طلب إلى أتمتة المهام وبناء الوكلاء.</p>
                @guest
                    <x-ui.button :href="route('register')" variant="inverse" size="sm" class="mt-6">
                        أنشئ حسابك مجاناً
                        <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
                    </x-ui.button>
                @endguest
            </div>
            <nav aria-label="روابط الدورة">
                <h2 class="text-secondary font-semibold text-white">الدورة</h2>
                <ul class="mt-4 space-y-3 text-secondary">
                    @foreach ($sections as $id => $label)
                        <li><a href="{{ route('home') }}#{{ $id }}" class="inline-block text-stone-400 transition-[color,transform] duration-200 hover:-translate-x-1 hover:text-brand-300">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <nav aria-label="روابط الحساب">
                <h2 class="text-secondary font-semibold text-white">الحساب</h2>
                <ul class="mt-4 space-y-3 text-secondary">
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="inline-block text-stone-400 transition-[color,transform] duration-200 hover:-translate-x-1 hover:text-brand-300">لوحة التعلم</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="inline-block text-stone-400 transition-[color,transform] duration-200 hover:-translate-x-1 hover:text-brand-300">الدخول</a></li>
                        <li><a href="{{ route('register') }}" class="inline-block text-stone-400 transition-[color,transform] duration-200 hover:-translate-x-1 hover:text-brand-300">إنشاء حساب</a></li>
                        <li><a href="{{ route('password.request') }}" class="inline-block text-stone-400 transition-[color,transform] duration-200 hover:-translate-x-1 hover:text-brand-300">استعادة كلمة المرور</a></li>
                    @endauth
                    <li><a href="{{ route('certificates.lookup') }}" class="inline-block text-stone-400 transition-[color,transform] duration-200 hover:-translate-x-1 hover:text-brand-300">التحقق من شهادة</a></li>
                </ul>
            </nav>
        </div>

        {{-- كلمة الشعار بحجم كبير تتلاشى للأسفل --}}
        <div class="pointer-events-none select-none px-4 pb-2 pt-4 opacity-[0.07] [mask-image:linear-gradient(to_bottom,black_35%,transparent)] max-sm:hidden" aria-hidden="true">
            <x-brand-logo variant="wordmark" class="mx-auto h-[clamp(5rem,13vw,10rem)] w-auto text-white" />
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-5 sm:px-6">
                <p class="text-meta text-stone-500">© {{ now()->year }} {{ config('app.name') }}. جميع الحقوق محفوظة.</p>
                <a href="#main" class="group flex shrink-0 items-center gap-2 whitespace-nowrap text-meta text-stone-400 transition-colors hover:text-white">
                    العودة للأعلى
                    <span class="flex size-8 items-center justify-center rounded-full border border-white/15 transition-[transform,border-color] duration-200 group-hover:-translate-y-0.5 group-hover:border-brand-400">
                        <x-heroicon-m-arrow-up class="size-4" aria-hidden="true" />
                    </span>
                </a>
            </div>
        </div>
    </footer>
</x-layouts.base>
