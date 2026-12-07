<x-layouts.auth title="تسجيل الدخول" subtitle="ادخل إلى حسابك لمتابعة دروسك.">
    <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
        @csrf

        <x-form.input name="email" label="البريد الإلكتروني" type="email" autocomplete="email" required autofocus ltr />
        <x-form.input name="password" label="كلمة المرور" type="password" autocomplete="current-password" required ltr />

        <div class="flex items-center justify-between text-sm">
            <label class="inline-flex items-center gap-2">
                <input type="checkbox" name="remember" class="size-4 rounded border-stone-300 text-teal-700 focus:ring-teal-600" @checked(old('remember'))>
                <span>تذكرني على هذا الجهاز</span>
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-teal-800 hover:underline">نسيت كلمة المرور؟</a>
        </div>

        <x-button>سجّل الدخول</x-button>
    </form>

    <x-slot:footer>
        ليس لديك حساب؟ <a href="{{ route('register') }}" class="font-medium text-teal-800 hover:underline">أنشئ حسابك</a>
    </x-slot:footer>
</x-layouts.auth>
