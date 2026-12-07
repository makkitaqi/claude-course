<x-layouts.auth title="فعّل بريدك الإلكتروني">
    @if (session('status') === 'verification-link-sent')
        <x-alert class="mb-4">أرسلنا رابط تفعيل جديداً إلى بريدك.</x-alert>
    @endif

    <p class="text-sm leading-7 text-stone-700">
        أرسلنا رابط تفعيل إلى <span dir="ltr" class="font-medium">{{ auth()->user()->email }}</span>.
        افتح الرابط لتفعيل حسابك والوصول إلى الدورة. إن لم تجده، تحقق من مجلد الرسائل غير المرغوبة.
    </p>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <x-button>أعد إرسال رابط التفعيل</x-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="w-full rounded-lg px-4 py-2 text-sm font-medium text-stone-600 hover:bg-stone-100">تسجيل الخروج</button>
    </form>
</x-layouts.auth>
