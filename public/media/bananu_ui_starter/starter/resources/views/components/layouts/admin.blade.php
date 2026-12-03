<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? 'Admin' }} · {{ config('app.name') }}</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ open: false }">
<div class="flex min-h-screen">
  {{-- Sidebar: tampilkan item sesuai permission (@can); backend tetap memvalidasi tiap aksi --}}
  <aside :class="open ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
         class="on-dark fixed inset-y-0 left-0 z-30 w-64 overflow-y-auto bg-midnight px-4 py-7 text-sm text-on-dark-muted transition-transform lg:static">
    <a href="{{ url('/admin') }}" class="block px-3 text-base font-bold text-white">BANANU<span class="text-lime">SPORT</span>EVENT</a>
    <div class="mt-7 space-y-6">
      <div><p class="label px-3 pb-2">Workspace</p>
        <x-admin.sidebar-link href="{{ url('/admin') }}" :active="request()->is('admin')">Dashboard</x-admin.sidebar-link>
        <x-admin.sidebar-link href="#">Event</x-admin.sidebar-link>
        <x-admin.sidebar-link href="#">Kompetisi</x-admin.sidebar-link></div>
      <div><p class="label px-3 pb-2">Kompetisi</p>
        <x-admin.sidebar-link href="#">Tim &amp; Pemain</x-admin.sidebar-link>
        <x-admin.sidebar-link href="#">Pendaftaran &amp; Roster</x-admin.sidebar-link>
        <x-admin.sidebar-link href="#">Jadwal &amp; Venue</x-admin.sidebar-link>
        <x-admin.sidebar-link href="#">Pertandingan</x-admin.sidebar-link>
        <x-admin.sidebar-link href="#">Klasemen</x-admin.sidebar-link></div>
      <div><p class="label px-3 pb-2">Administrasi</p>
        <x-admin.sidebar-link href="#">Pengguna</x-admin.sidebar-link>
        <x-admin.sidebar-link href="#">Activity Log</x-admin.sidebar-link></div>
    </div>
  </aside>
  <div class="min-w-0 flex-1">
    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 lg:px-8">
      <div class="flex items-center gap-3">
        <button class="min-h-11 min-w-11 rounded-full bg-white lg:hidden" @click="open = !open" aria-label="Buka menu">☰</button>
        {{-- Konteks event wajib terlihat: isi slot ini dengan EventSwitcher --}}
        {{ $eventSwitcher ?? '' }}
      </div>
      <div class="flex items-center gap-3">{{ $actions ?? '' }}</div>
    </div>
    <main class="space-y-6 px-5 pb-10 lg:px-8">
      <h1 class="display text-5xl">{{ $heading ?? 'Dashboard' }}</h1>
      {{ $slot }}
    </main>
  </div>
</div>
</body>
</html>
