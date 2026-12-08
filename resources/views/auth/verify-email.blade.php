<x-layouts.auth title="فعّل بريدك الإلكتروني">
    @if (session('status') === 'verification-link-sent')
        <x-alert class="mb-5">أرسلنا رابط تفعيل جديداً إلى بريدك.</x-alert>
    @endif

    <div class="flex items-start gap-4 rounded-xl border border-stone-200 bg-stone-50 p-4">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-white text-brand-700 ring-1 ring-stone-200">
            <x-heroicon-o-envelope class="size-5" aria-hidden="true" />
        </span>
        <p class="text-secondary text-stone-700">
            أرسلنا رابط التفعيل إلى
            <span dir="ltr" class="font-medium text-stone-900">{{ auth()->user()->email }}</span>.
            افتحه لتفعيل حسابك. إن لم تجده فتحقق من مجلد الرسائل غير المرغوبة.
        </p>
    </div>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <x-ui.button class="w-full">أعد إرسال رابط التفعيل</x-ui.button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-2">
        @csrf
        <x-ui.button variant="ghost" class="w-full">تسجيل الخروج</x-ui.button>
    </form>
</x-layouts.auth>
