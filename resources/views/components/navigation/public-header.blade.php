<header class="sticky top-0 z-50 border-b border-border bg-midnight shadow-md" x-data="{ mobileMenuOpen: false }">
    <div class="mx-auto max-w-7xl px-4 py-4 sm:px-8 flex flex-wrap items-center justify-between gap-6">
        <a href="{{ route('public.home') }}" class="group flex items-center gap-2 font-sans text-xl font-bold tracking-tight text-white hover:text-lime transition-colors">
            <img src="{{ asset('media/logo-bananusportevent.svg') }}?v=2" alt="" class="w-12 h-12 shrink-0" aria-hidden="true">
            <span>BANANU<span class="text-lime">SPORT</span>EVENT</span>
        </a>
        
        <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-6">
            <a href="{{ route('public.home') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.home')) aria-current="page" @endif>Beranda</a>
            <a href="{{ route('public.event') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.event*')) aria-current="page" @endif>Event</a>
            <a href="{{ route('public.pertandingan') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.pertandingan*', 'public.matches.show')) aria-current="page" @endif>Pertandingan</a>
            <a href="{{ route('public.live') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.live*')) aria-current="page" @endif>Live</a>
            <a href="{{ route('public.klasemen') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.klasemen*')) aria-current="page" @endif>Klasemen</a>
            <a href="{{ route('public.bracket') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.bracket*')) aria-current="page" @endif>Bracket</a>
            <a href="{{ route('public.statistik') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.statistik*')) aria-current="page" @endif>Statistik</a>
            <a href="{{ route('public.tentang') }}" class="text-sm font-medium text-white hover:text-lime transition-colors" @if(request()->routeIs('public.tentang*')) aria-current="page" @endif>Tentang</a>
        </nav>
        
        <button type="button" class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/20 text-white hover:bg-graphite transition-colors" aria-label="Menu" aria-controls="public-mobile-navigation" x-bind:aria-expanded="mobileMenuOpen" x-on:click="mobileMenuOpen = !mobileMenuOpen">
            <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <nav id="public-mobile-navigation" aria-label="Navigasi utama mobile" x-show="mobileMenuOpen" x-cloak x-on:keydown.escape.window="mobileMenuOpen = false" class="order-last w-full border-t border-white/10 pt-3 md:hidden">
            <div class="grid gap-1">
                @foreach ([['Beranda', 'public.home'], ['Event', 'public.event'], ['Pertandingan', 'public.pertandingan'], ['Live', 'public.live'], ['Klasemen', 'public.klasemen'], ['Bracket', 'public.bracket'], ['Statistik', 'public.statistik'], ['Tentang', 'public.tentang']] as [$label, $route])
                    @if (Route::has($route))
                        <a href="{{ route($route) }}" x-on:click="mobileMenuOpen = false" @class(['rounded-lg px-4 py-3 text-sm font-medium text-white', 'bg-graphite text-lime' => request()->routeIs($route.'*'), 'hover:bg-graphite' => !request()->routeIs($route.'*')]) @if(request()->routeIs($route.'*')) aria-current="page" @endif>{{ $label }}</a>
                    @endif
                @endforeach
            </div>
        </nav>
    </div>
</header>
