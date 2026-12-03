{{-- Dikirim controller: $liveMatch (nullable), $featuredEvents, $upcoming, $standings --}}
<x-layouts.public title="Beranda">
  <x-slot:hero>
    <div class="on-dark motion-hero hero-parallax mx-auto max-w-300 px-5 pb-24 pt-16 text-white">
      <p class="label text-lime!">Platform manajemen event olahraga</p>
      <h1 class="display mt-5 text-[clamp(64px,9.5vw,136px)]">Satu platform<br><span class="text-lime">semua kompetisi</span></h1>
      <p class="mt-6 max-w-120 text-[17px] leading-relaxed text-on-dark-muted">#From Concept to Champion Event.</p>
      <div class="mt-8 flex flex-wrap gap-3">
        <x-ui.button href="{{ route('public.event') }}" wire:navigate class="group">Jelajahi Event <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">→</span></x-ui.button>
        @if($openRegistrations->isNotEmpty())
          <div x-data="{ open: false }" class="relative">
            <x-ui.button variant="ghost" @click="open = !open" x-bind:aria-expanded="open">
              Daftarkan Tim
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" x-bind:class="open ? 'rotate-180' : ''" class="transition-transform duration-200"><path d="m6 9 6 6 6-6"/></svg>
            </x-ui.button>
            <div x-show="open" @click.outside="open = false"
                 x-transition:enter="transition ease-out duration-200 origin-top-left"
                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-150 origin-top-left"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                 x-cloak
                 class="absolute left-0 top-full z-10 mt-2 min-w-80 rounded-xl border border-white/25 bg-midnight p-2 shadow-md">
              @foreach($openRegistrations as $competition)
                <a href="{{ route('public.registrations.create', $competition) }}" class="block rounded px-4 py-3 text-sm text-white transition-colors duration-150 hover:bg-white/10">
                  <strong class="block font-semibold">{{ $competition->name }}</strong>
                  <span class="mt-1 block text-xs text-on-dark-muted">{{ $competition->event->name }} · {{ $competition->sport->name }}</span>
                </a>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </div>
  </x-slot:hero>

  <div class="-mt-10 rounded-t-[40px] bg-page pt-14">
    <div class="mx-auto max-w-300 space-y-16 px-5 pb-16">
      {{-- LIVE hanya tampil bila benar-benar ada pertandingan live --}}
      @if ($liveMatch)<x-match.card :match="$liveMatch" data-reveal />@endif

      <section>
        <h2 data-reveal class="display mb-6 text-5xl">Event unggulan</h2>
        @if (count($featuredEvents))
          <div data-stagger class="-mx-5 flex snap-x gap-4 overflow-x-auto px-5 pb-2">
            @foreach ($featuredEvents as $event)<x-event.card :event="$event" />@endforeach
          </div>
        @else
          <x-ui.empty-state title="Belum ada event unggulan" text="Event yang dipublikasikan akan tampil di sini." />
        @endif
      </section>

      <section>
        <h2 data-reveal class="display mb-6 text-5xl">Jadwal mendatang</h2>
        @if (count($upcoming))
          <div data-stagger class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($upcoming as $match)<x-match.fixture-card :match="$match" />@endforeach
          </div>
        @else
          <x-ui.empty-state title="Belum ada jadwal" />
        @endif
      </section>

      <section>
        <h2 data-reveal class="display mb-6 text-5xl">Klasemen</h2>
        <x-standings.table :rows="$standings" legend="P main · W menang · D seri · L kalah · GD selisih gol · Pts poin" />
      </section>
    </div>
  </div>
</x-layouts.public>
