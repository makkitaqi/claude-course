@props(['title' => null])
@php($user = auth()->user())
<x-layouts.base :title="$title" class="bg-slate-50">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <div class="flex items-center gap-8">
                <x-logo />
                <nav class="hidden items-center gap-1 sm:flex" aria-label="التنقل الرئيسي">
                    <a href="{{ route('dashboard') }}" @class([
                        'rounded-md px-3 py-2 text-secondary font-medium',
                        'bg-brand-50 text-brand-800' => request()->routeIs('dashboard'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('dashboard'),
                    ]) @if (request()->routeIs('dashboard')) aria-current="page" @endif>لوحة التعلم</a>
                    <a href="{{ route('home') }}#curriculum" class="rounded-md px-3 py-2 text-secondary font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">منهج الدورة</a>
                </nav>
            </div>

            <details data-menu class="relative">
                <summary class="flex cursor-pointer items-center gap-2 rounded-lg py-1.5 ps-1.5 pe-2 hover:bg-slate-100" aria-label="قائمة الحساب">
                    <span class="flex size-8 items-center justify-center rounded-full bg-slate-900 text-secondary font-medium text-white" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                    <span class="hidden max-w-40 truncate text-secondary font-medium text-slate-800 sm:inline">{{ $user->name }}</span>
                    <x-heroicon-o-chevron-down class="size-4 text-slate-500" aria-hidden="true" />
                </summary>
                <div class="absolute left-0 top-12 w-64 rounded-xl border border-slate-200 bg-white p-2 shadow-[0_8px_24px_rgba(15,23,42,0.07)]">
                    <div class="px-3 py-2">
                        <p class="truncate text-secondary font-medium text-slate-900">{{ $user->name }}</p>
                        <p class="truncate text-meta text-slate-500" dir="ltr" style="text-align: right">{{ $user->email }}</p>
                    </div>
                    <div class="my-1 border-t border-slate-200"></div>
                    <a href="{{ route('dashboard') }}" class="block rounded-md px-3 py-2 text-secondary hover:bg-slate-100 sm:hidden">لوحة التعلم</a>
                    <a href="{{ route('home') }}#curriculum" class="block rounded-md px-3 py-2 text-secondary hover:bg-slate-100 sm:hidden">منهج الدورة</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-md px-3 py-2 text-start text-secondary text-slate-700 hover:bg-slate-100">تسجيل الخروج</button>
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
