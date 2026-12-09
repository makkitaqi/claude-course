@props(['inverse' => false, 'size' => 'md'])
<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'group inline-flex shrink-0 items-center rounded-lg']) }}>
    <span class="sr-only">{{ config('app.name') }}، الصفحة الرئيسية</span>
    <x-brand-logo animated @class([
        'w-auto',
        'h-11' => $size === 'md',
        'h-14' => $size === 'lg',
        'text-[#25160e]' => ! $inverse,
        'text-white' => $inverse,
    ]) />
</a>
