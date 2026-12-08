@props(['inverse' => false])
<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'group inline-flex items-center gap-2.5 rounded-lg']) }}>
    <x-logo-mark class="size-9 shrink-0 transition-transform duration-300 ease-(--ease-out) group-hover:-rotate-6" />
    <span @class([
        'whitespace-nowrap text-body font-semibold',
        'text-ink' => ! $inverse,
        'text-white' => $inverse,
    ])>{{ config('app.name') }}</span>
</a>
