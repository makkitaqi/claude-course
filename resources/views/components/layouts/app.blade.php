@props(['title' => null])
<x-layouts.base :title="$title">
    <header class="border-b border-stone-200 bg-white">
        <nav class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3" aria-label="التنقل الرئيسي">
            <a href="{{ route('home') }}" class="text-lg font-semibold text-teal-800">{{ config('app.name') }}</a>

            <div class="flex items-center gap-2 text-sm">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-md px-3 py-2 font-medium hover:bg-stone-100">لوحة التعلم</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md px-3 py-2 font-medium text-stone-600 hover:bg-stone-100">تسجيل الخروج</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-md px-3 py-2 font-medium hover:bg-stone-100">الدخول</a>
                    <a href="{{ route('register') }}" class="rounded-md bg-teal-700 px-3 py-2 font-medium text-white hover:bg-teal-800">أنشئ حسابك</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8">
        @if (session('status') && session('status') !== 'verification-link-sent')
            <x-alert class="mb-6">{{ session('status') }}</x-alert>
        @endif

        {{ $slot }}
    </main>
</x-layouts.base>
