<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('media/logo-bananusportevent.svg') }}">
    @livewireStyles
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-page font-sans text-text-primary flex flex-col">
    <a href="#content" class="skip-link visually-hidden">Lewati ke konten utama</a>
    
    <x-navigation.public-header />
    
    <main id="content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-12 sm:px-8 sm:py-16">
        @yield('content')
    </main>
    
    <x-navigation.public-footer />
</body>
</html>
