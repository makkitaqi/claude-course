{{-- شعار اللوحة. أنماط مضمّنة لأن ملف CSS الخاص بـ Filament لا يحوي أصناف Tailwind الخاصة بالموقع --}}
<span style="display: flex; align-items: center; gap: 0.625rem; height: 100%;">
    <x-logo-mark style="width: 2rem; height: 2rem; flex-shrink: 0;" />
    <span style="font-size: 1rem; line-height: 1.25; font-weight: 600; letter-spacing: normal; white-space: nowrap;">{{ config('app.name') }}</span>
</span>
