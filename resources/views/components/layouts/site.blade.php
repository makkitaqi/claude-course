@props(['title' => null])
<x-layouts.base :title="$title" class="bg-white">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:px-6">
            <x-logo />

            <nav class="hidden items-center gap-1 md:flex" aria-label="أقسام الصفحة">
                <a href="{{ route('home') }}#how" class="rounded-md px-3 py-2 text-secondary font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">كيف تتعلم</a>
                <a href="{{ route('home') }}#curriculum" class="rounded-md px-3 py-2 text-secondary font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">المنهج</a>
                <a href="{{ route('home') }}#faq" class="rounded-md px-3 py-2 text-secondary font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">الأسئلة الشائعة</a>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <x-ui.button :href="route('dashboard')" size="sm">لوحة التعلم</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm" class="max-sm:hidden">الدخول</x-ui.button>
                    <x-ui.button :href="route('register')" size="sm" class="max-sm:hidden">أنشئ حسابك</x-ui.button>
                @endauth

                <details data-menu class="relative md:hidden">
                    <summary class="flex size-10 cursor-pointer items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100" aria-label="القائمة">
                        <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
                    </summary>
                    <div class="absolute left-0 top-12 w-60 rounded-xl border border-slate-200 bg-white p-2 shadow-[0_8px_24px_rgba(15,23,42,0.07)]">
                        <a href="{{ route('home') }}#how" class="block rounded-md px-3 py-2.5 text-body hover:bg-slate-100">كيف تتعلم</a>
                        <a href="{{ route('home') }}#curriculum" class="block rounded-md px-3 py-2.5 text-body hover:bg-slate-100">المنهج</a>
                        <a href="{{ route('home') }}#faq" class="block rounded-md px-3 py-2.5 text-body hover:bg-slate-100">الأسئلة الشائعة</a>
                        @guest
                            <div class="my-2 border-t border-slate-200"></div>
                            <a href="{{ route('login') }}" class="block rounded-md px-3 py-2.5 text-body hover:bg-slate-100">الدخول</a>
                            <x-ui.button :href="route('register')" class="mt-1 w-full">أنشئ حسابك</x-ui.button>
                        @endguest
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main id="main">
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-slate-50">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.5fr_1fr_1fr]">
            <div class="max-w-sm">
                <x-logo />
                <p class="mt-4 text-secondary text-slate-600">دورة عملية عن بعد تعلّم الموظفين العمل مع Claude، من الأساسيات إلى أتمتة المهام.</p>
            </div>
            <nav aria-label="روابط الدورة">
                <h2 class="text-secondary font-semibold text-slate-900">الدورة</h2>
                <ul class="mt-3 space-y-2 text-secondary text-slate-600">
                    <li><a href="{{ route('home') }}#how" class="hover:text-slate-900">كيف تتعلم</a></li>
                    <li><a href="{{ route('home') }}#curriculum" class="hover:text-slate-900">المنهج</a></li>
                    <li><a href="{{ route('home') }}#faq" class="hover:text-slate-900">الأسئلة الشائعة</a></li>
                </ul>
            </nav>
            <nav aria-label="روابط الحساب">
                <h2 class="text-secondary font-semibold text-slate-900">الحساب</h2>
                <ul class="mt-3 space-y-2 text-secondary text-slate-600">
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="hover:text-slate-900">لوحة التعلم</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-slate-900">الدخول</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-slate-900">إنشاء حساب</a></li>
                    @endauth
                </ul>
            </nav>
        </div>
        <div class="border-t border-slate-200">
            <p class="mx-auto max-w-6xl px-4 py-5 text-meta text-slate-500 sm:px-6">© {{ now()->year }} {{ config('app.name') }}. جميع الحقوق محفوظة.</p>
        </div>
    </footer>
</x-layouts.base>
