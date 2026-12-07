<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? config('app.name') }} | {{ config('app.name') }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('media/logo-bananusportevent.svg') }}">
  @livewireStyles
  @livewireScriptConfig
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-page font-sans text-midnight flex flex-col">
<a href="#content" class="skip-link visually-hidden">Lewati ke konten utama</a>
@php
  $nav = [
    ['Beranda', 'public.home', ['public.home']],
    ['Event', 'public.event', ['public.event*']],
    ['Pertandingan', 'public.pertandingan', ['public.pertandingan*', 'public.matches.show']],
    ['Live', 'public.live', ['public.live*']],
    ['Klasemen', 'public.klasemen', ['public.klasemen*']],
    ['Bracket', 'public.bracket', ['public.bracket*']],
    ['Statistik', 'public.statistik', ['public.statistik*']],
    ['Tentang', 'public.tentang', ['public.tentang*']],
  ];
@endphp
<header class="on-dark bg-midnight text-white" x-data="{ mobileMenuOpen: false }">
  <div class="relative z-30">
  <div class="mx-auto flex max-w-300 items-center justify-between gap-4 px-5 py-5">
    <a href="{{ route('public.home') }}" wire:navigate class="group flex shrink-0 items-center gap-2 text-[17px] font-bold whitespace-nowrap transition hover:text-lime" @if(request()->routeIs('public.home')) aria-current="page" @endif>
      <img src="{{ asset('media/logo-bananusportevent.svg') }}?v=2" alt="" class="h-9 w-auto shrink-0 transition-transform duration-200 group-hover:scale-105" aria-hidden="true">
      <span>BANANU<span class="text-lime">SPORT</span>EVENT</span>
    </a>
    <nav aria-label="Utama" class="hidden items-center gap-5 rounded-full bg-graphite px-6 py-3 text-sm lg:flex xl:gap-6">
      @foreach ($nav as [$label, $route, $patterns])
        @if (Route::has($route))
          @php($isActive = request()->routeIs(...$patterns))
          <a href="{{ route($route) }}" wire:navigate @class(['nav-link-animated whitespace-nowrap transition-colors duration-150 hover:text-lime', 'text-lime font-semibold' => $isActive]) @if($isActive) aria-current="page" @endif>{{ $label }}</a>
        @endif
      @endforeach
    </nav>
    <div class="flex shrink-0 items-center gap-2">
      <div class="hidden lg:block">
        <x-ui.button variant="ghost" class="whitespace-nowrap" href="{{ Route::has('login') ? route('login') : '#' }}" wire:navigate>Masuk</x-ui.button>
      </div>
      <button type="button" class="btn-tactile inline-flex size-12 items-center justify-center rounded-full border border-white/25 hover:border-lime lg:hidden" aria-label="Menu" aria-controls="public-mobile-menu" x-bind:aria-expanded="mobileMenuOpen" x-on:click="mobileMenuOpen = !mobileMenuOpen">
        <svg x-show="!mobileMenuOpen" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        <svg x-show="mobileMenuOpen" x-cloak class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
      {{ $headerCta ?? '' }}
    </div>
  </div>
  <nav id="public-mobile-menu" aria-label="Navigasi utama mobile" x-show="mobileMenuOpen" x-cloak
       x-transition:enter="transition ease-out duration-200"
       x-transition:enter-start="opacity-0 -translate-y-2"
       x-transition:enter-end="opacity-100 translate-y-0"
       x-transition:leave="transition ease-in duration-150"
       x-transition:leave-start="opacity-100 translate-y-0"
       x-transition:leave-end="opacity-0 -translate-y-2"
       x-on:click.outside="mobileMenuOpen = false"
       x-on:keydown.escape.window="mobileMenuOpen = false" class="absolute inset-x-0 top-full max-h-[calc(100dvh-88px)] overflow-y-auto border-t border-white/10 bg-midnight px-5 py-4 shadow-md lg:hidden">
    <div class="mx-auto grid max-w-300 gap-1">
      @foreach ($nav as [$label, $route, $patterns])
        @if (Route::has($route))
          @php($isActive = request()->routeIs(...$patterns))
          <a href="{{ route($route) }}" wire:navigate x-on:click="mobileMenuOpen = false" @class(['rounded-lg px-4 py-3 text-sm font-semibold transition-colors duration-150', 'bg-graphite text-lime' => $isActive, 'hover:bg-graphite' => !$isActive]) @if($isActive) aria-current="page" @endif>{{ $label }}</a>
        @endif
      @endforeach
      <x-ui.button variant="ghost" class="mt-2 w-full justify-center" href="{{ Route::has('login') ? route('login') : '#' }}" wire:navigate x-on:click="mobileMenuOpen = false">Masuk</x-ui.button>
    </div>
  </nav>
  </div>
  {{ $hero ?? '' }}
</header>
<main id="content" tabindex="-1" class="motion-page-enter flex-1">{{ $slot }}</main>
@unless (request()->routeIs('login'))
<footer class="on-dark bg-midnight text-on-dark-muted">
  <div class="mx-auto grid max-w-300 gap-8 px-5 py-12 text-sm sm:grid-cols-2 lg:grid-cols-4">
    <div>
      <div class="flex items-center gap-2">
        <img src="{{ asset('media/logo-bananusportevent.svg') }}?v=2" alt="" class="h-7 w-auto shrink-0">
        <b class="text-[17px] text-white">BANANU<span class="text-lime">SPORT</span>EVENT</b>
      </div>
      <p class="mt-3 leading-relaxed">Platform manajemen event dan kompetisi olahraga.</p>
    </div>
    <div>
      <b class="text-white">Jelajahi</b>
      <p class="mt-2 leading-8">
        <a class="block hover:text-lime" href="{{ route('public.event') }}" wire:navigate>Event</a>
        <a class="block hover:text-lime" href="{{ route('public.pertandingan') }}" wire:navigate>Pertandingan</a>
        <a class="block hover:text-lime" href="{{ route('public.klasemen') }}" wire:navigate>Klasemen</a>
      </p>
    </div>
    <div>
      <b class="text-white">Platform</b>
      <p class="mt-2 leading-8">
        <a class="block hover:text-lime" href="{{ route('public.tentang') }}" wire:navigate>Tentang</a>
        <a class="block hover:text-lime" href="{{ route('public.privacy') }}" wire:navigate>Privasi</a>
      </p>
    </div>
    <div><b class="text-white">Ikuti</b><p class="mt-2 leading-8">@bananusportevent_org</p></div>
  </div>
</footer>
@endunless
</body>
</html>
