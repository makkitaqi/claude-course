<x-layouts.auth title="استعادة كلمة المرور" subtitle="أدخل بريدك وسنرسل إليك رابطاً لتعيين كلمة مرور جديدة.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" novalidate>
        @csrf

        <x-form.input name="email" label="البريد الإلكتروني" type="email" autocomplete="email" required autofocus ltr />

        <x-ui.button class="w-full">أرسل رابط الاستعادة</x-ui.button>
    </form>

    <x-slot:footer>
        تذكرت كلمة المرور؟ <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:text-brand-800 hover:underline">سجّل الدخول</a>
    </x-slot:footer>
</x-layouts.auth>
