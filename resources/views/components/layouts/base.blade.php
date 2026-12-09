@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#c4511c">
        <meta name="description" content="{{ $description ?? 'دورة عملية عن بعد تعلّم الموظفين العمل مع Claude، من الأساسيات إلى المتقدم.' }}">

        <title>{{ $title ? $title.' | '.config('app.name') : config('app.name') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        {{-- يفعّل حركات الظهور فقط حين يعمل JavaScript، فلا يختفي المحتوى بدونه --}}
        <script>document.documentElement.classList.add('js')</script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body {{ $attributes->merge(['class' => 'min-h-screen bg-canvas font-sans text-ink antialiased']) }}>
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:right-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">تخطَّ إلى المحتوى</a>
        {{ $slot }}
    </body>
</html>
