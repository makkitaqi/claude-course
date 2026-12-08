<x-layouts.auth title="أنشئ حسابك" subtitle="سنرسل رابط تفعيل إلى بريدك بعد التسجيل.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5" novalidate>
        @csrf

        <x-form.input name="name" label="الاسم الكامل" autocomplete="name" required autofocus hint="يظهر هذا الاسم على شهاداتك." />
        <x-form.input name="email" label="البريد الإلكتروني" type="email" autocomplete="email" required ltr />
        <x-form.input name="phone" label="رقم الجوال" type="tel" inputmode="tel" autocomplete="tel" required ltr placeholder="05XXXXXXXX" hint="رقم جوال سعودي يبدأ بـ 05." />
        <x-form.input name="password" label="كلمة المرور" type="password" autocomplete="new-password" required ltr hint="8 أحرف على الأقل، فيها حروف وأرقام." />
        <x-form.input name="password_confirmation" label="تأكيد كلمة المرور" type="password" autocomplete="new-password" required ltr />

        <x-ui.button class="w-full">أنشئ الحساب</x-ui.button>

        <p class="text-meta text-stone-500">
            الدروس لاستخدامك الشخصي فقط. مشاركة الحساب أو المحتوى تعرّض الحساب للإيقاف.
        </p>
    </form>

    <x-slot:footer>
        لديك حساب؟ <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:text-brand-800 hover:underline">سجّل الدخول</a>
    </x-slot:footer>
</x-layouts.auth>
