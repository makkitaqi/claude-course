<x-layouts.auth title="إنشاء حساب" subtitle="سجّل لتبدأ الدورة. سنرسل رابط تفعيل إلى بريدك.">
    <form method="POST" action="{{ route('register') }}" class="space-y-4" novalidate>
        @csrf

        <x-form.input name="name" label="الاسم الكامل" autocomplete="name" required autofocus hint="يظهر الاسم على شهاداتك." />
        <x-form.input name="email" label="البريد الإلكتروني" type="email" autocomplete="email" required ltr />
        <x-form.input name="phone" label="رقم الجوال" type="tel" inputmode="tel" autocomplete="tel" required ltr placeholder="05XXXXXXXX" hint="رقم سعودي يبدأ بـ 05." />
        <x-form.input name="password" label="كلمة المرور" type="password" autocomplete="new-password" required ltr hint="8 أحرف على الأقل، فيها حروف وأرقام." />
        <x-form.input name="password_confirmation" label="تأكيد كلمة المرور" type="password" autocomplete="new-password" required ltr />

        <p class="text-xs text-stone-600">
            بإنشاء الحساب توافق على أن الدروس لاستخدامك الشخصي فقط، وأن مشاركتها تعرّض الحساب للإيقاف.
        </p>

        <x-button>أنشئ الحساب</x-button>
    </form>

    <x-slot:footer>
        لديك حساب؟ <a href="{{ route('login') }}" class="font-medium text-teal-800 hover:underline">سجّل الدخول</a>
    </x-slot:footer>
</x-layouts.auth>
