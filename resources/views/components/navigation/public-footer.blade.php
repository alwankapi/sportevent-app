@props(['navUrl'])
<footer class="on-dark bg-midnight text-sm text-on-dark-muted">
  <div class="mx-auto max-w-300 px-5">
    <div class="grid grid-cols-2 gap-x-6 gap-y-8 py-10 lg:grid-cols-[2fr_1fr_1fr_auto] lg:gap-12 lg:py-14">
      <div class="col-span-2 lg:col-span-1">
        <a href="{{ route('public.home') }}" wire:navigate class="inline-flex min-h-11 items-center gap-2 text-[17px] font-bold text-white">
          <img src="{{ asset('media/logo-bananusportevent.svg') }}?v=2" alt="" class="h-9 w-auto">
          <span>BANANU<span class="text-lime">SPORT</span>EVENT</span>
        </a>
        <p class="mt-3 max-w-xs leading-6">Platform manajemen event dan kompetisi olahraga.</p>
      </div>
      @foreach (['Jelajahi' => ['Event' => 'public.event', 'Pertandingan' => 'public.pertandingan', 'Live' => 'public.live'], 'Kompetisi' => ['Klasemen' => 'public.klasemen', 'Bracket' => 'public.bracket']] as $heading => $links)
        <nav aria-label="{{ $heading }}">
          <h2 class="mb-2 font-semibold text-white">{{ $heading }}</h2>
          @foreach ($links as $label => $route)
            <a href="{{ $navUrl($route) }}" wire:navigate class="flex min-h-11 w-fit items-center transition-colors hover:text-lime focus-visible:text-lime">{{ $label }}</a>
          @endforeach
        </nav>
      @endforeach
      <div class="col-span-2 lg:col-span-1">
        <h2 class="mb-4 font-semibold text-white">Ikuti</h2>
        <a href="https://www.instagram.com/bananusportevent_org/" target="_blank" rel="noopener noreferrer"
           class="inline-flex min-h-12 max-w-full items-center gap-3 rounded-full border border-graphite-soft px-4 font-medium text-white transition-colors hover:border-lime hover:text-lime focus-visible:border-lime">
          <x-ui.icon name="instagram" class="text-lime" />
          <span class="wrap-anywhere">@bananusportevent_org</span>
          <span class="sr-only">di Instagram (buka tab baru)</span>
        </a>
      </div>
    </div>
    <div class="flex flex-col-reverse gap-2 border-t border-graphite-soft py-5 sm:flex-row sm:items-center sm:justify-between">
      <p class="text-xs">© {{ now()->year }} BANANUSPORTEVENT</p>
      <div class="flex gap-6">
        <a href="{{ route('public.tentang') }}" wire:navigate class="flex min-h-11 items-center hover:text-lime">Tentang</a>
        <a href="{{ route('public.privacy') }}" wire:navigate class="flex min-h-11 items-center hover:text-lime">Privasi</a>
      </div>
    </div>
  </div>
</footer>
