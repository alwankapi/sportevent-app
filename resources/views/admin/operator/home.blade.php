@extends('layouts.admin')

@section('content')
  <div class="min-w-0 space-y-6 text-midnight">
    <div>
      <p class="label">{{ $title }}</p>
      <h1 class="display mt-1 text-4xl sm:text-5xl">Daftar Pertandingan</h1>
      <p class="mt-2 text-sm text-muted">
        @if($showHistory)
          Lihat pertandingan yang selesai atau dibatalkan, termasuk jadwal dari event dan kompetisi yang diarsipkan.
        @else
          Buka kompetisi untuk melihat jadwal, mengatur DSP, atau memperbarui skor.
        @endif
      </p>
    </div>

    <nav aria-label="Tampilan pertandingan" class="inline-flex rounded-full border border-line bg-white p-1">
      @foreach([['Aktif', [], ! $showHistory], ['Riwayat', ['tampilan' => 'riwayat'], $showHistory]] as [$label, $params, $selected])
        <a href="{{ route('internal.operator.home', $params) }}" wire:navigate
           @if($selected) aria-current="page" @endif
           @class([
             'inline-flex min-h-11 items-center gap-2 rounded-full px-5 text-sm font-semibold',
             'on-dark bg-midnight text-white' => $selected,
             'text-midnight hover:bg-page' => ! $selected,
           ])>
          @if(($params['tampilan'] ?? null) === 'riwayat')
            <x-ui.icon name="clock" />
          @endif
          {{ $label }}
        </a>
      @endforeach
    </nav>

    @forelse($matchesByEvent as $eventId => $competitions)
      @php
        $event = $competitions->first()->first()->competition->event;
      @endphp
      <section aria-labelledby="event-{{ $eventId }}" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 id="event-{{ $eventId }}" class="display text-2xl leading-tight wrap-anywhere sm:text-3xl">{{ $event->name }}</h2>
          <span class="num text-sm text-muted">{{ $competitions->count() }} kompetisi</span>
        </div>

        @foreach($competitions as $matches)
          @php
            $competition = $matches->first()->competition;
            $isActive = ! $showHistory && in_array($matches->first()->status, ['live', 'break'], true);
            $isVolleyball = $competition->sport->code === 'volleyball';
          @endphp
          <details class="group rounded-card border border-line bg-white" @if($isActive || ($loop->parent->first && $loop->first)) open @endif>
            <summary class="flex min-h-12 list-none items-center gap-3 rounded-card p-4 hover:bg-line-subtle sm:px-5 [&::-webkit-details-marker]:hidden">
              <span class="min-w-0 flex-1 wrap-anywhere">
                <span class="block text-lg font-semibold">{{ $competition->name }}</span>
                <span class="num block text-sm text-muted">{{ $competition->sport->name }} · {{ $matches->count() }} pertandingan</span>
              </span>
              @if($event->status === 'archived' || $competition->status === 'archived')
                <span class="text-xs font-semibold text-muted">Diarsipkan</span>
              @elseif($isActive)
                <x-match.status-badge :status="$matches->first()->status" class="group-open:hidden" />
              @endif
              <x-ui.icon name="chevron-down" class="size-5 group-open:rotate-180" />
            </summary>
            <ul class="divide-y divide-line-subtle border-t border-line">
              @foreach($matches as $match)
                @php
                  $perms = $matchPermissions->get($match->id);
                  $canDsp = $hasGlobalMatchAccess || $perms->contains('match_lineups.view') || $perms->contains('match_lineups.manage');
                  $canScore = $hasGlobalMatchAccess || $perms->contains('matches.score.update') || $perms->contains('matches.result.confirm');
                @endphp
                <li class="grid items-center gap-4 p-4 sm:px-5 xl:grid-cols-[1fr_auto]">
                  <div class="min-w-0 space-y-2 wrap-anywhere">
                    <div class="num flex flex-wrap items-center gap-2 text-xs font-medium text-muted">
                      <x-match.status-badge :status="$match->status" />
                      @if($match->match_number)
                        <span>#{{ $match->match_number }}</span>
                      @endif
                      <span>{{ $match->starts_at?->timezone($event->timezone ?: 'Asia/Jakarta')->format('d/m/Y H:i T') ?? 'Waktu menyusul' }}</span>
                    </div>
                    <p class="flex items-center gap-3 text-base font-semibold">
                      <span class="flex-1 xl:flex-initial">{{ $match->homeTeam?->team?->name ?? 'Tim belum ditetapkan' }}</span>
                      @if($match->home_score !== null && $match->away_score !== null)
                        <span class="display num shrink-0 text-2xl">{{ $match->home_score }} – {{ $match->away_score }}</span>
                      @else
                        <span class="text-sm text-muted">vs</span>
                      @endif
                      <span class="flex-1 text-right xl:flex-initial xl:text-left">{{ $match->awayTeam?->team?->name ?? 'Tim belum ditetapkan' }}</span>
                    </p>
                    <p class="text-xs text-muted">{{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}</p>
                  </div>

                  <div class="flex flex-wrap gap-2 text-center">
                    @if($canScore && ! $isVolleyball)
                      <x-ui.button :href="route('internal.scores.operator', $match)" wire:navigate class="min-h-12 w-full sm:w-auto">
                        Input Match Summary
                      </x-ui.button>
                    @endif
                    @if($canScore)
                      <x-ui.button :variant="$isVolleyball ? 'primary' : 'secondary'" :href="route('internal.scores.show', $match)" wire:navigate class="min-h-12 flex-1 sm:flex-none">
                        Konsol Skor
                      </x-ui.button>
                    @endif
                    @if($canDsp)
                      <x-ui.button variant="secondary" :href="route('internal.competitions.matches.lineup', $match)" wire:navigate class="min-h-12 flex-1 sm:flex-none">
                        Atur DSP
                      </x-ui.button>
                    @endif
                  </div>
                </li>
              @endforeach
            </ul>
          </details>
        @endforeach
      </section>
    @empty
      @if($showHistory)
        <x-ui.empty-state title="Belum ada riwayat pertandingan" />
      @else
        <x-ui.empty-state title="Tidak ada pertandingan aktif" text="Buka Riwayat untuk melihat pertandingan yang sudah selesai atau dibatalkan." />
      @endif
    @endforelse
  </div>
@endsection
