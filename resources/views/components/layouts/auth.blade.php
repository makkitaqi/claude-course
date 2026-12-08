@props(['title', 'subtitle' => null])
<x-layouts.base :title="$title" class="bg-slate-50">
    <main id="main" class="flex min-h-screen flex-col items-center px-4 py-10 sm:justify-center sm:py-16">
        <x-logo class="mb-8" />

        <div class="w-full max-w-[26rem] rounded-2xl border border-slate-200 bg-white p-6 shadow-[0_1px_3px_rgba(15,23,42,0.05)] sm:p-8">
            <h1 class="text-subheading font-semibold text-slate-900">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1.5 text-secondary text-slate-600">{{ $subtitle }}</p>
            @endif

            @if (session('status') && session('status') !== 'verification-link-sent')
                <x-alert class="mt-5">{{ session('status') }}</x-alert>
            @endif

            <div class="mt-6">
                {{ $slot }}
            </div>
        </div>

        @isset($footer)
            <p class="mt-6 text-secondary text-slate-600">{{ $footer }}</p>
        @endisset
    </main>
</x-layouts.base>
