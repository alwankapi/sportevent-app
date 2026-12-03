{{-- Dikirim controller: $liveMatch (nullable), $featuredEvents, $upcoming, $standings --}}
<x-layouts.public title="Beranda">
  <x-slot:hero>
    <div class="on-dark mx-auto max-w-[1200px] px-5 pb-24 pt-16 text-white">
      <p class="label !text-lime">Platform manajemen event olahraga</p>
      <h1 class="display mt-5 text-[clamp(64px,9.5vw,136px)]">Satu platform<br><span class="text-lime">semua kompetisi</span></h1>
      <p class="mt-6 max-w-[480px] text-[17px] leading-relaxed text-on-dark-muted">Jadwal, hasil, klasemen, dan skor live dalam satu tempat.</p>
      <x-ui.button class="mt-8" href="{{ Route::has('events.index') ? route('events.index') : '#' }}">Jelajahi Event →</x-ui.button>
    </div>
  </x-slot:hero>

  <div class="-mt-10 rounded-t-[40px] bg-page pt-14">
    <div class="mx-auto max-w-[1200px] space-y-16 px-5 pb-16">
      {{-- LIVE hanya tampil bila benar-benar ada pertandingan live --}}
      @if ($liveMatch)<x-match.card :match="$liveMatch" />@endif

      <section>
        <h2 class="display mb-6 text-5xl">Event unggulan</h2>
        @if (count($featuredEvents))
          <div class="-mx-5 flex snap-x gap-4 overflow-x-auto px-5 pb-2">
            @foreach ($featuredEvents as $event)<x-event.card :event="$event" />@endforeach
          </div>
        @else
          <x-ui.empty-state title="Belum ada event unggulan" text="Event yang dipublikasikan akan tampil di sini." />
        @endif
      </section>

      <section>
        <h2 class="display mb-6 text-5xl">Jadwal mendatang</h2>
        @if (count($upcoming))
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($upcoming as $match)<x-match.fixture-card :match="$match" />@endforeach
          </div>
        @else
          <x-ui.empty-state title="Belum ada jadwal" />
        @endif
      </section>

      <section>
        <h2 class="display mb-6 text-5xl">Klasemen</h2>
        <x-standings.table :rows="$standings" legend="P main · W menang · D seri · L kalah · GD selisih gol · Pts poin" />
      </section>
    </div>
  </div>
</x-layouts.public>
