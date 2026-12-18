<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex">
  <title>{{ $title ?? 'Konsol Operator' }} · {{ config('app.name') }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('media/logo-bananusportevent.svg') }}">
  @livewireStyles
  @livewireScriptConfig
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="mx-auto flex min-h-screen max-w-md flex-col bg-page font-sans text-midnight">
  <a href="#content" class="skip-link visually-hidden">Lewati ke konten utama</a>
  <header class="on-dark bg-midnight px-5 py-4 text-white">
    <div class="flex items-center justify-between gap-3">
      <a href="{{ route('internal.operator.home') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-white hover:text-lime">
        <img src="{{ asset('media/logo-bananusportevent.svg') }}?v=2" alt="" class="h-7 w-auto shrink-0" aria-hidden="true">
        <span>BANANU<span class="text-lime">SPORT</span>EVENT</span>
      </a>
      <span class="text-xs text-on-dark-muted">{{ $subtitle ?? '' }}</span>
    </div>
  </header>
  <main id="content" tabindex="-1" class="motion-page-enter flex-1 space-y-5 p-5">{{ $slot }}</main>
  <footer class="border-t border-line bg-white p-4">{{ $footer ?? '' }}</footer>
</body>
</html>
