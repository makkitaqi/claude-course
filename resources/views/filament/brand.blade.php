{{-- شعار اللوحة بأنماط مضمّنة. في الوضع الداكن يصبح الاسم أبيض --}}
<x-brand-logo
    :label="config('app.name')"
    style="height: 2.5rem; width: auto; color: {{ ($inverse ?? false) ? '#ffffff' : '#25160e' }};"
/>
