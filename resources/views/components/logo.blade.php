@props(['inverse' => false, 'latin' => false])
<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'group inline-flex shrink-0 items-center rounded-lg']) }}>
    <span class="sr-only">{{ config('app.name') }}، الصفحة الرئيسية</span>
    @if ($latin)
        <x-brand-logo variant="lockup" animated :class="$inverse ? 'h-16 w-auto text-white' : 'h-16 w-auto text-[#25160e]'" />
    @else
        <x-brand-logo variant="horizontal" animated :class="$inverse ? 'h-10 w-auto text-white' : 'h-10 w-auto text-[#25160e]'" />
    @endif
</a>
