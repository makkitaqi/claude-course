@props(['tone' => 'success'])
@php
    $tones = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'info' => 'border-brand-200 bg-brand-50 text-brand-900',
        'error' => 'border-red-200 bg-red-50 text-red-900',
    ];
    $icons = [
        'success' => 'heroicon-o-check-circle',
        'info' => 'heroicon-o-information-circle',
        'error' => 'heroicon-o-exclamation-triangle',
    ];
@endphp
<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border px-4 py-3 text-secondary animate-enter '.$tones[$tone]]) }}>
    <x-dynamic-component :component="$icons[$tone]" class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
    <div>{{ $slot }}</div>
</div>
