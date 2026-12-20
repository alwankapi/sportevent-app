<div wire:poll.15s aria-live="polite" class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="num text-sm text-muted">
      Pembaruan otomatis setiap 15 detik · Diperbarui {{ $updatedAt }}
      <span wire:loading class="ml-2 inline-flex items-center gap-1.5 font-semibold text-midnight">
        <span class="size-2 animate-pulse rounded-full bg-live" aria-hidden="true"></span>
        Memuat pembaruan…
      </span>
    </p>
    <x-ui.button variant="secondary" wire:click="$refresh" wire:loading.attr="disabled" class="min-h-11 px-4 text-sm">
      Muat ulang
    </x-ui.button>
  </div>

  @if($matches->isEmpty())
    <x-ui.empty-state title="Tidak ada pertandingan live" :text="$eventId ? 'Belum ada pertandingan yang sedang berlangsung untuk pilihan ini.' : 'Belum ada pertandingan yang sedang berlangsung.'" />
  @else
    <div data-stagger class="grid gap-4 md:grid-cols-2">
      @foreach($matches as $match)
        <article wire:key="live-match-{{ $match->id }}" class="card-interactive motion-card-enter rounded-card border border-line bg-white p-6 hover:border-midnight">
          <div class="flex items-center justify-between gap-3">
            <x-match.status-badge status="live" />
            <span class="text-xs font-medium text-muted">{{ $match->competition->sport->name }}</span>
          </div>
          <p class="mt-4 text-lg font-semibold text-midnight">
            {{ $match->homeTeam?->team?->name ?? 'TBA' }}
            <span class="display num mx-2 text-2xl text-midnight">{{ $match->home_score ?? 0 }} — {{ $match->away_score ?? 0 }}</span>
            {{ $match->awayTeam?->team?->name ?? 'TBA' }}
          </p>
          <p class="mt-2 text-sm text-muted">{{ $match->competition->event->name }} · {{ $match->competition->name }} · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}</p>
          <a href="{{ route('public.matches.show', $match) }}" wire:navigate class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted">
            Lihat detail pertandingan
          </a>
        </article>
      @endforeach
    </div>
  @endif
</div>
