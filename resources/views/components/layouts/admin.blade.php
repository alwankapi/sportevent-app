<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? 'Admin' }} · {{ config('app.name') }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('media/logo-bananusportevent.svg') }}">
  @livewireStyles
  @livewireScriptConfig
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ open: false }">
<div class="flex min-h-screen">
  <div x-show="open" x-transition.opacity.duration.200ms x-cloak @click="open = false" class="fixed inset-0 z-20 bg-midnight/60 lg:hidden" aria-hidden="true"></div>
  {{-- Sidebar: tampilkan item sesuai permission (@can); backend tetap memvalidasi tiap aksi --}}
  <aside :class="open ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
         class="on-dark fixed inset-y-0 left-0 z-30 w-64 overflow-y-auto bg-midnight px-4 py-7 text-sm text-on-dark-muted transition-transform duration-200 ease-out lg:static">
    <a href="{{ url('/admin') }}" class="flex items-center gap-2 px-3 text-base font-bold text-white transition hover:text-lime">
      <img src="{{ asset('media/logo-bananusportevent.svg') }}" alt="" class="h-8 w-auto">
      <span>BANANU<span class="text-lime">SPORT</span>EVENT</span>
    </a>
    <div class="mt-7 space-y-6">
      <div><p class="label px-3 pb-2">Workspace</p>
        <x-admin.sidebar-link href="{{ url('/admin') }}" :active="request()->is('admin')">Dashboard</x-admin.sidebar-link>
        <x-admin.sidebar-link href="{{ route('internal.masters.index', 'events') }}" :active="request()->is('admin/masters/events*')">Event</x-admin.sidebar-link>
        <x-admin.sidebar-link href="{{ route('internal.masters.index', 'sports') }}" :active="request()->is('admin/masters/sports*')">Cabang Olahraga</x-admin.sidebar-link></div>
      <div><p class="label px-3 pb-2">Data Master</p>
        <x-admin.sidebar-link href="{{ route('internal.masters.index', 'teams') }}" :active="request()->is('admin/masters/teams*')">Tim</x-admin.sidebar-link>
        <x-admin.sidebar-link href="{{ route('internal.masters.index', 'players') }}" :active="request()->is('admin/masters/players*')">Pemain</x-admin.sidebar-link>
        <x-admin.sidebar-link href="{{ route('internal.registration-submissions.index') }}" :active="request()->is('admin/registration-submissions*')">Pendaftaran Tim</x-admin.sidebar-link></div>
      <div><p class="label px-3 pb-2">Kompetisi</p>
        <x-admin.sidebar-link href="{{ route('internal.competitions.index') }}" :active="request()->is('admin/competitions*')">Kelola Kompetisi</x-admin.sidebar-link></div>
    </div>
  </aside>
  <div class="min-w-0 flex-1">
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 lg:px-8">
      <div class="flex items-center gap-3">
        <button class="btn-tactile min-h-11 min-w-11 rounded-full bg-white lg:hidden" @click="open = !open" aria-label="Buka menu">☰</button>
        {{-- Konteks event wajib terlihat: isi slot ini dengan EventSwitcher --}}
        {{ $eventSwitcher ?? '' }}
      </div>
      <div class="flex items-center gap-3">{{ $actions ?? '' }}</div>
    </div>
    <main class="motion-page-enter space-y-6 px-5 pb-10 lg:px-8">
      <h1 class="display text-5xl">{{ $heading ?? 'Dashboard' }}</h1>
      {{ $slot }}
    </main>
  </div>
</div>
</body>
</html>
