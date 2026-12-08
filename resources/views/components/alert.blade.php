@props(['tone' => 'success'])
@php
    $tones = [
        'success' => 'border-brand-200 bg-brand-50 text-brand-900',
        'info' => 'border-slate-200 bg-slate-50 text-slate-800',
    ];
@endphp
<div role="status" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border px-4 py-3 text-secondary '.$tones[$tone]]) }}>
    <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
    <div>{{ $slot }}</div>
</div>
