@props(['title', 'subtitle' => null])
<x-layouts.base :title="$title" class="bg-white">
    <div class="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
        <main id="main" class="relative isolate flex flex-col px-5 py-6 sm:px-10 lg:px-16">
            <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-72 bg-linear-to-b from-canvas to-white lg:hidden" aria-hidden="true"></div>

            <div class="flex items-center justify-between gap-4">
                <x-logo />
                <a href="{{ route('home') }}" class="group flex items-center gap-1.5 text-secondary text-stone-600 transition-colors hover:text-ink">
                    <x-heroicon-m-arrow-right class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                    الرئيسية
                </a>
            </div>

            <div class="flex flex-1 items-center justify-center py-12">
                <div class="w-full max-w-[26rem]">
                    <h1 class="text-heading font-semibold text-ink animate-enter">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="mt-2 text-body text-stone-600 animate-enter [animation-delay:60ms]">{{ $subtitle }}</p>
                    @endif

                    @if (session('status') && session('status') !== 'verification-link-sent')
                        <x-alert class="mt-6">{{ session('status') }}</x-alert>
                    @endif

                    <div class="mt-8 animate-enter [animation-delay:120ms]">
                        {{ $slot }}
                    </div>

                    @isset($footer)
                        <p class="mt-8 border-t border-stone-100 pt-6 text-center text-secondary text-stone-600 animate-enter [animation-delay:180ms]">{{ $footer }}</p>
                    @endisset
                </div>
            </div>
        </main>

        {{-- لوحة بصرية جانبية على الشاشات الكبيرة --}}
        <aside class="relative isolate hidden overflow-hidden bg-ink lg:flex lg:items-center lg:justify-center" aria-hidden="true">
            <div class="bg-grid-light absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]"></div>
            <div data-motion="decorative" class="absolute -right-32 -top-32 -z-10 size-[30rem] rounded-full bg-brand-600/40 blur-3xl animate-drift"></div>
            <div data-motion="decorative" class="absolute -bottom-40 -left-24 -z-10 size-[28rem] rounded-full bg-amber-500/20 blur-3xl animate-drift-slow"></div>

            <div class="w-full max-w-md px-10">
                <p class="text-secondary font-medium text-brand-300 animate-enter">العمل مع Claude</p>
                <p class="mt-4 text-balance text-title font-semibold leading-tight text-white animate-enter [animation-delay:80ms]">تعلّم مهارة كل أسبوع، وطبّقها في عملك في اليوم نفسه.</p>

                <div class="relative mt-10 animate-enter [animation-delay:200ms]">
                    <div class="rounded-3xl border border-white/10 bg-white/[0.04] p-6 shadow-[inset_0_1px_0_rgb(255_255_255/0.06)]">
                        <div class="flex items-center gap-5">
                            <svg viewBox="0 0 44 44" class="size-20 -rotate-90">
                                <circle cx="22" cy="22" r="18" fill="none" stroke="rgb(255 255 255 / 0.1)" stroke-width="5" />
                                <circle cx="22" cy="22" r="18" fill="none" stroke="url(#auth-ring)" stroke-width="5" stroke-linecap="round" pathLength="100" stroke-dasharray="100" stroke-dashoffset="38" class="progress-ring" />
                                <defs>
                                    <linearGradient id="auth-ring" x1="0" y1="0" x2="44" y2="44" gradientUnits="userSpaceOnUse">
                                        <stop offset="0" stop-color="#fdb085" />
                                        <stop offset="1" stop-color="#ec6d32" />
                                    </linearGradient>
                                </defs>
                            </svg>
                            <div>
                                <p class="text-meta text-stone-400">تقدّمك في المستوى الأول</p>
                                <p class="text-heading font-semibold text-white">62٪</p>
                                <p class="text-meta text-stone-400">5 من 8 دروس</p>
                            </div>
                        </div>

                        <ul class="mt-6 space-y-3 text-secondary">
                            @foreach ([['ما الذكاء الاصطناعي التوليدي', true], ['كيف يعمل Claude', true], ['صياغة الطلب والتحقق', false]] as [$lesson, $done])
                                <li class="flex items-center gap-3 animate-enter" style="animation-delay: {{ 350 + $loop->index * 120 }}ms">
                                    @if ($done)
                                        <span class="flex size-6 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-400"><x-heroicon-m-check class="size-4" /></span>
                                        <span class="text-stone-300">{{ $lesson }}</span>
                                    @else
                                        <span class="flex size-6 items-center justify-center rounded-full bg-brand-500 text-white"><x-heroicon-s-play class="size-3" /></span>
                                        <span class="font-medium text-white">{{ $lesson }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div data-motion="decorative" class="absolute -bottom-16 -left-10 flex animate-float items-center gap-3 rounded-2xl border border-white/10 bg-stone-900 py-3 pe-5 ps-3 shadow-[0_20px_40px_-20px_rgb(0_0_0/0.6)]">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-amber-500/15 text-amber-400"><x-heroicon-o-academic-cap class="size-5" /></span>
                        <div>
                            <p class="text-secondary font-medium text-white">شهادة إتمام الدورة</p>
                            <p class="text-meta text-stone-400">برقم تسلسلي قابل للتحقق</p>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</x-layouts.base>
