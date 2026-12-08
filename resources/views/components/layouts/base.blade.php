@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f766e">
        <meta name="description" content="{{ $description ?? 'دورة عملية عن بعد تعلّم الموظفين العمل مع Claude، من الأساسيات إلى المتقدم.' }}">

        <title>{{ $title ? $title.' | '.config('app.name') : config('app.name') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body {{ $attributes->merge(['class' => 'min-h-screen bg-white font-sans text-slate-900 antialiased']) }}>
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:right-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow">تخطَّ إلى المحتوى</a>
        {{ $slot }}
    </body>
</html>
