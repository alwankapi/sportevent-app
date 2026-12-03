<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? config('app.name') }}</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
  $nav = [
    ['Event', 'events.index'], ['Pertandingan', 'matches.index'], ['Live', 'live.index'],
    ['Klasemen', 'standings.index'], ['Statistik', 'stats.index'], ['Tentang', 'about'],
  ];
@endphp
<header class="on-dark bg-midnight text-white">
  <div class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-3 px-5 py-5">
    <a href="/" class="text-[17px] font-bold">BANANU<span class="text-lime">SPORT</span>EVENT</a>
    <nav aria-label="Utama" class="hidden gap-6 rounded-full bg-graphite px-7 py-3 text-sm md:flex">
      @foreach ($nav as [$label, $route])
        @if (Route::has($route))
          <a href="{{ route($route) }}" @class(['hover:text-lime', 'text-lime' => request()->routeIs($route.'*')])>{{ $label }}</a>
        @endif
      @endforeach
    </nav>
    <div class="flex gap-2">
      <x-ui.button variant="ghost" href="{{ Route::has('login') ? route('login') : '#' }}">Masuk</x-ui.button>
      {{ $headerCta ?? '' }}
    </div>
  </div>
  {{ $hero ?? '' }}
</header>
<main>{{ $slot }}</main>
<footer class="on-dark bg-midnight text-on-dark-muted">
  <div class="mx-auto grid max-w-[1200px] gap-8 px-5 py-12 text-sm sm:grid-cols-2 lg:grid-cols-4">
    <div><b class="text-[17px] text-white">BANANU<span class="text-lime">SPORT</span>EVENT</b>
      <p class="mt-3 leading-relaxed">Platform manajemen event dan kompetisi olahraga.</p></div>
    <div><b class="text-white">Jelajahi</b><p class="mt-2 leading-8">Event<br>Pertandingan<br>Klasemen</p></div>
    <div><b class="text-white">Platform</b><p class="mt-2 leading-8">Tentang<br>Kontak</p></div>
    <div><b class="text-white">Ikuti</b><p class="mt-2 leading-8">@bananusportevent_org</p></div>
  </div>
</footer>
</body>
</html>
