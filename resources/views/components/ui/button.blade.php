@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'submit',
])
@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg font-medium whitespace-nowrap transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-60';

    $variants = [
        'primary' => 'bg-brand-700 text-white hover:bg-brand-800 focus-visible:outline-brand-700',
        'secondary' => 'border border-slate-300 bg-white text-slate-900 hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-brand-700',
        'ghost' => 'text-slate-700 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-brand-700',
        'inverse' => 'bg-white text-slate-900 hover:bg-slate-100 focus-visible:outline-white',
    ];

    $sizes = [
        'sm' => 'h-9 px-3.5 text-secondary',
        'md' => 'h-11 px-5 text-body',
        'lg' => 'h-12 px-6 text-body',
    ];

    $classes = $base.' '.$variants[$variant].' '.$sizes[$size];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
