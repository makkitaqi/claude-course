<x-layouts.auth title="تسجيل الدخول" subtitle="ادخل إلى حسابك لمتابعة دروسك.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
        @csrf

        <x-form.input name="email" label="البريد الإلكتروني" type="email" autocomplete="email" required autofocus ltr />

        <div>
            <x-form.input name="password" label="كلمة المرور" type="password" autocomplete="current-password" required ltr />
            <div class="mt-3 flex items-center justify-between gap-4">
                <label class="inline-flex items-center gap-2 text-secondary text-slate-700">
                    <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 accent-brand-700" @checked(old('remember'))>
                    تذكرني
                </label>
                <a href="{{ route('password.request') }}" class="text-secondary font-medium text-brand-700 hover:text-brand-800 hover:underline">نسيت كلمة المرور؟</a>
            </div>
        </div>

        <x-ui.button class="w-full">سجّل الدخول</x-ui.button>
    </form>

    <x-slot:footer>
        ليس لديك حساب؟ <a href="{{ route('register') }}" class="font-medium text-brand-700 hover:text-brand-800 hover:underline">أنشئ حسابك</a>
    </x-slot:footer>
</x-layouts.auth>
