{{-- شعار اللوحة بأنماط مضمّنة. في الوضع الداكن تصبح الكلمة بيضاء --}}
<x-brand-logo
    variant="horizontal"
    :label="config('app.name')"
    style="height: 2.25rem; width: auto; color: {{ ($inverse ?? false) ? '#ffffff' : '#25160e' }};"
/>
