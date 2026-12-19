{{-- Dikirim controller: $liveMatch (nullable), $featuredEvents, $upcoming, $standings --}}
<x-layouts.public title="Beranda">
  <x-slot:hero>
    <div class="on-dark mx-auto max-w-300 overflow-x-clip px-5 pb-20 pt-12 text-white lg:pb-24 lg:pt-14">
      @php($phrases = ['semua kompetisi', 'setiap turnamen', 'setiap laga', 'semua cabang'])
      <div class="home-hero max-w-240" x-data="{
        current: 0,
        previous: null,
        paused: false,
        init() {
          const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
          this.timer = setInterval(() => {
            if (this.paused || reducedMotion.matches || document.hidden) return;
            this.previous = this.current;
            this.current = (this.current + 1) % {{ count($phrases) }};
          }, 3000);
        },
        destroy() { clearInterval(this.timer); }
      }">
        <p class="label text-lime!">Platform manajemen event olahraga</p>
        <h1 class="display mt-5 text-[clamp(36px,10.5vw,112px)]">
          <span class="block overflow-clip"><span class="block home-hero-title">Satu platform</span></span>
          <span class="sr-only">{{ $phrases[0] }}</span>
          <span class="home-hero-phrases grid overflow-clip text-lime" aria-hidden="true">
            @foreach ($phrases as $index => $phrase)
              <span class="col-start-1 row-start-1 flex" @if ($loop->first) data-position="current" @endif
                x-bind:data-position="current === {{ $index }} ? 'current' : previous === {{ $index }} ? 'previous' : null">
                @if ($loop->first)
                  @foreach (mb_str_split($phrase) as $letter)
                    <span class="whitespace-pre" style="--letter: {{ $loop->index }}">{{ $letter }}</span>
                  @endforeach
                @else
                  {{ $phrase }}
                @endif
              </span>
            @endforeach
          </span>
        </h1>
        <p class="mt-6 max-w-120 text-[17px] leading-relaxed text-on-dark-muted">#From Concept to Champion Event.</p>
        <div class="mt-8 flex flex-wrap gap-3">
          <x-ui.button href="{{ route('public.event') }}" wire:navigate>Jelajahi Event</x-ui.button>
          <x-ui.button variant="ghost" class="motion-reduce:hidden" x-cloak x-on:click="paused = !paused">
            <span x-show="!paused">Jeda animasi</span>
            <span x-show="paused">Lanjutkan animasi</span>
          </x-ui.button>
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
