{{-- Deprecated: Use x-navigation.public-header instead --}}
<nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-6">
    @foreach (['home' => 'Beranda', 'event' => 'Event', 'pertandingan' => 'Pertandingan', 'klasemen' => 'Klasemen', 'tentang' => 'Tentang'] as $name => $label)
        <a href="{{ route('public.'.$name) }}" class="text-sm font-medium text-white hover:text-lime transition-colors @if(request()->routeIs('public.'.$name)) font-semibold @endif" @if(request()->routeIs('public.'.$name)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

<button type="button" class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/20 text-white hover:bg-graphite transition-colors" aria-label="Menu">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
</button>

