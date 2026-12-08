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
        : 'border-stone-300 hover:border-stone-400 focus:border-brand-600 focus:ring-brand-500/20';
@endphp
<div>
    <label for="{{ $id }}" class="block text-secondary font-medium text-stone-800">{{ $label }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($ltr) dir="ltr" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        {{ $attributes->except('id')->merge(['class' => 'mt-1.5 block h-12 w-full rounded-xl border bg-white px-4 text-body text-ink placeholder:text-stone-400 outline-none transition-[border-color,box-shadow] duration-150 focus:ring-4 '.($ltr ? 'text-right ' : '').$state]) }}
    >

    @error($name)
        <p id="{{ $id }}-error" class="mt-1.5 text-secondary text-red-700">{{ $message }}</p>
    @else
        @if ($hint)
            <p id="{{ $id }}-hint" class="mt-1.5 text-meta text-stone-500">{{ $hint }}</p>
        @endif
    @enderror
</div>
