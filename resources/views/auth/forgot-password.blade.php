<x-layouts.auth title="استعادة كلمة المرور" subtitle="أدخل بريدك وسنرسل لك رابطاً لتعيين كلمة مرور جديدة.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
        @csrf

        <x-form.input name="email" label="البريد الإلكتروني" type="email" autocomplete="email" required autofocus ltr />

        <x-button>أرسل رابط الاستعادة</x-button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="font-medium text-teal-800 hover:underline">العودة لتسجيل الدخول</a>
    </x-slot:footer>
</x-layouts.auth>
