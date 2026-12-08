<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 rounded-md']) }}>
    <x-logo-mark />
    <span class="whitespace-nowrap text-body font-semibold text-slate-900">{{ config('app.name') }}</span>
</a>
