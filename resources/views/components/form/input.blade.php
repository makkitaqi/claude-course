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
@endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-stone-800">{{ $label }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($ltr) dir="ltr" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->except('id')->merge(['class' => 'mt-1 block w-full rounded-lg border bg-white px-3 py-2 text-base shadow-xs outline-none focus:ring-2 '.($ltr ? 'text-right ' : '').($hasError ? 'border-red-500 focus:border-red-500 focus:ring-red-200' : 'border-stone-300 focus:border-teal-600 focus:ring-teal-100')]) }}
    >

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-xs text-stone-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
