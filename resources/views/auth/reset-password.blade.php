<x-layouts.auth title="تعيين كلمة مرور جديدة" subtitle="اختر كلمة مرور لم تستخدمها من قبل.">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form.input name="email" label="البريد الإلكتروني" type="email" autocomplete="email" required ltr :value="$request->email" />
        <x-form.input name="password" label="كلمة المرور الجديدة" type="password" autocomplete="new-password" required autofocus ltr hint="8 أحرف على الأقل، فيها حروف وأرقام." />
        <x-form.input name="password_confirmation" label="تأكيد كلمة المرور" type="password" autocomplete="new-password" required ltr />

        <x-ui.button class="w-full">احفظ كلمة المرور</x-ui.button>
    </form>
</x-layouts.auth>
