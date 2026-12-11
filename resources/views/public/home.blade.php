{{-- Dikirim controller: $liveMatch (nullable), $featuredEvents, $upcoming, $standings --}}
<x-layouts.public title="Beranda">
  <x-slot:hero>
    <div class="on-dark mx-auto max-w-300 overflow-x-clip px-5 pb-20 pt-12 text-white lg:pb-24 lg:pt-14">
      <div class="motion-hero max-w-240" x-data="{ 
        words: ['semua kompetisi', 'setiap turnamen', 'semua pertandingan', 'setiap championship'],
        current: 0
      }" x-init="setInterval(() => { current = (current + 1) % words.length }, 2500)">
        <p class="label text-lime!">Platform manajemen event olahraga</p>
        <h1 class="display mt-5 text-[clamp(40px,10.5vw,112px)]">Satu platform<br><span class="text-lime relative inline-block max-w-full">
          <span class="invisible">setiap championship</span>
          <template x-for="(word, index) in words" :key="index">
            <span x-show="current === index" x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0 -translate-x-4" x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-4" x-text="word" class="absolute inset-0"></span>
          </template>
        </span></h1>
        <p class="mt-6 max-w-120 text-[17px] leading-relaxed text-on-dark-muted">#From Concept to Champion Event.</p>
        <div class="mt-8 flex flex-wrap gap-3">
          <x-ui.button href="{{ route('public.event') }}" wire:navigate>Jelajahi Event</x-ui.button>
        </div>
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
