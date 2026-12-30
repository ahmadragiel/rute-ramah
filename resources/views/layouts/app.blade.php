<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F6F1E5">
    <title>@yield('title', 'RuteRamah | Peta Aksesibilitas Jalur Pedestrian')</title>
    <meta name="description" content="@yield('meta_description', 'RuteRamah membantu masyarakat menemukan informasi jalur pedestrian berdasarkan kondisi dan kebutuhan aksesibilitas.')">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:inline-flex focus:min-h-11 focus:items-center focus:rounded-lg focus:bg-forest focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-cream focus-visible:outline-focus-light">Lewati ke konten utama</a>

    <x-site-header />

    <main id="konten" tabindex="-1" class="focus:outline-none">
        @yield('content')
    </main>

    <x-site-footer />
</body>
</html>
