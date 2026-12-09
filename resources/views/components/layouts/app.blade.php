@props(['title' => null])
@php($user = auth()->user())
<x-layouts.base :title="$title">
    <header data-header class="sticky top-0 z-40 border-b border-stone-900/10 bg-white/90 backdrop-blur-md transition-shadow duration-300 data-scrolled:shadow-[0_10px_30px_-18px_rgb(28_20_16/0.25)]">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <div class="flex items-center gap-8">
                <x-logo />
                <nav class="hidden items-center gap-1 rounded-xl bg-stone-100/80 p-1 sm:flex" aria-label="التنقل الرئيسي">
                    <a href="{{ route('dashboard') }}" @class([
                        'flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-secondary font-medium transition-colors duration-200',
                        'bg-white text-brand-700 shadow-[0_1px_2px_rgb(28_20_16/0.08)]' => request()->routeIs('dashboard'),
                        'text-stone-600 hover:text-ink' => ! request()->routeIs('dashboard'),
                    ]) @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <x-heroicon-o-squares-2x2 class="size-4" aria-hidden="true" />
                        لوحة التعلم
                    </a>
                    <a href="{{ route('home') }}#curriculum" class="flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-secondary font-medium text-stone-600 transition-colors duration-200 hover:text-ink">
                        <x-heroicon-o-queue-list class="size-4" aria-hidden="true" />
                        منهج الدورة
                    </a>
                </nav>
            </div>

            <details data-menu class="relative">
                <summary class="flex cursor-pointer items-center gap-2 rounded-xl py-1.5 ps-1.5 pe-2.5 transition-colors hover:bg-stone-900/5" aria-label="قائمة الحساب">
                    <span class="flex size-9 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-brand-600 text-secondary font-medium text-white ring-2 ring-white" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                    <span class="hidden max-w-40 truncate text-secondary font-medium text-ink sm:inline">{{ $user->name }}</span>
                    <x-heroicon-m-chevron-down class="size-4 text-stone-500" aria-hidden="true" />
                </summary>
                <div data-menu-panel class="absolute left-0 top-13 w-64 origin-top-left rounded-2xl border border-stone-900/10 bg-white p-2 shadow-[0_20px_40px_-20px_rgb(28_20_16/0.3)]">
                    <div class="flex items-center gap-3 px-3 py-2.5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-brand-400 to-brand-600 text-body font-medium text-white" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-secondary font-medium text-ink">{{ $user->name }}</p>
                            <p class="truncate text-meta text-stone-500" dir="ltr" style="text-align: right">{{ $user->email }}</p>
                        </div>
                    </div>
                    <div class="my-1 border-t border-stone-100"></div>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-secondary text-stone-700 hover:bg-canvas sm:hidden"><x-heroicon-o-squares-2x2 class="size-5 text-stone-400" aria-hidden="true" />لوحة التعلم</a>
                    <a href="{{ route('home') }}#curriculum" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-secondary text-stone-700 hover:bg-canvas sm:hidden"><x-heroicon-o-queue-list class="size-5 text-stone-400" aria-hidden="true" />منهج الدورة</a>
                    <a href="{{ route('orders.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-secondary text-stone-700 hover:bg-canvas"><x-heroicon-o-receipt-percent class="size-5 text-stone-400" aria-hidden="true" />مشترياتي</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-start text-secondary text-stone-700 hover:bg-red-50 hover:text-red-700">
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-5 text-stone-400" aria-hidden="true" />
                            تسجيل الخروج
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </header>

    <main id="main" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
        @if (session('status') && session('status') !== 'verification-link-sent')
            <x-alert class="mb-6">{{ session('status') }}</x-alert>
        @endif

        {{ $slot }}
    </main>
</x-layouts.base>
