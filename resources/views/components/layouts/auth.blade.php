@props(['title', 'subtitle' => null])
<x-layouts.base :title="$title">
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="mb-6 text-xl font-semibold text-teal-800">{{ config('app.name') }}</a>

        <div class="w-full max-w-md rounded-xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-semibold">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-stone-600">{{ $subtitle }}</p>
            @endif

            @if (session('status') && session('status') !== 'verification-link-sent')
                <x-alert class="mt-4">{{ session('status') }}</x-alert>
            @endif

            <div class="mt-6">
                {{ $slot }}
            </div>
        </div>

        @isset($footer)
            <div class="mt-6 text-sm text-stone-600">{{ $footer }}</div>
        @endisset
    </main>
</x-layouts.base>
