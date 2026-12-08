@props([
    'name',
    'label',
    'type' => 'text',
    'hint' => null,
    'value' => null,
    'ltr' => false,
])
@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = collect([$hint ? $id.'-hint' : null, $hasError ? $id.'-error' : null])->filter()->implode(' ');
    $state = $hasError
        ? 'border-red-600 focus:border-red-600 focus:ring-red-600/15'
        : 'border-slate-300 hover:border-slate-400 focus:border-brand-700 focus:ring-brand-700/15';
@endphp
<div>
    <label for="{{ $id }}" class="block text-secondary font-medium text-slate-800">{{ $label }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($ltr) dir="ltr" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->except('id')->merge(['class' => 'mt-1.5 block h-11 w-full rounded-lg border bg-white px-3.5 text-body text-slate-900 placeholder:text-slate-400 outline-none transition-colors duration-150 focus:ring-4 '.($ltr ? 'text-right ' : '').$state]) }}
    >

    @error($name)
        <p id="{{ $id }}-error" class="mt-1.5 text-secondary text-red-700">{{ $message }}</p>
    @else
        @if ($hint)
            <p id="{{ $id }}-hint" class="mt-1.5 text-meta text-slate-500">{{ $hint }}</p>
        @endif
    @enderror
</div>
