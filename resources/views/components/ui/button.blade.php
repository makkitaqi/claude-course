@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'submit',
])
@php
    $base = 'group/btn relative inline-flex items-center justify-center gap-2 rounded-xl font-medium whitespace-nowrap transition-[background-color,border-color,color,box-shadow,transform] duration-200 ease-(--ease-out) active:translate-y-px focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-60';

    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-[0_1px_2px_rgb(61_20_10/0.2),inset_0_1px_0_rgb(255_255_255/0.15)] hover:bg-brand-700 hover:shadow-[0_6px_20px_-6px_rgb(196_81_28/0.55)] focus-visible:outline-brand-600',
        'secondary' => 'border border-stone-300 bg-white text-ink hover:border-stone-400 hover:bg-stone-50 focus-visible:outline-brand-600',
        'ghost' => 'text-stone-700 hover:bg-stone-900/5 hover:text-ink focus-visible:outline-brand-600',
        'inverse' => 'bg-white text-ink hover:bg-brand-50 focus-visible:outline-white',
        'outline-inverse' => 'border border-white/20 text-white hover:border-white/40 hover:bg-white/5 focus-visible:outline-white',
    ];

    $sizes = [
        'sm' => 'h-10 px-4 text-secondary',
        'md' => 'h-12 px-5 text-body',
        'lg' => 'h-14 px-7 text-body',
    ];

    $classes = $base.' '.$variants[$variant].' '.$sizes[$size];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
