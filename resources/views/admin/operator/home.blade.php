@extends('layouts.admin')

@section('content')
  <div class="w-full min-w-0 space-y-4">
    <div>
      <p class="label">Penugasan Pertandingan</p>
      <h1 class="display mt-1 text-4xl text-midnight">Daftar Pertandingan</h1>
      <p class="mt-2 text-sm text-muted">Pilih pertandingan yang ditugaskan untuk mengelola DSP atau memperbarui skor langsung.</p>
    </div>

    @if($matches->isEmpty())
      <x-ui.empty-state title="Belum ada penugasan pertandingan" text="Pertandingan yang ditugaskan kepada akun Anda akan tampil di sini." />
    @else
      <div data-stagger class="space-y-4">
        @foreach($matches as $match)
          @php
            $perms = $hasGlobalMatchAccess ? collect() : ($matchPermissions->get($match->id) ?? collect());
            $canDsp = $hasGlobalMatchAccess || $perms->contains('match_lineups.view') || $perms->contains('match_lineups.manage');
            $canScore = $hasGlobalMatchAccess || $perms->contains('matches.score.update') || $perms->contains('matches.result.confirm');
            $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';
          @endphp
          <article class="card-interactive rounded-card border border-line bg-white p-5 hover:border-midnight">
            <div class="flex items-center justify-between gap-2">
              <x-match.status-badge :status="$match->status" />
              <span class="text-xs font-medium text-muted">{{ $match->competition->sport->name }}</span>
            </div>

            <p class="mt-3 text-xs font-medium text-muted">
              {{ $match->competition->event->name }} · {{ $match->competition->name }}
            </p>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
              <p class="min-w-0 flex-1 break-words text-base font-semibold text-midnight">{{ $match->homeTeam?->team?->name ?? 'TBA' }}</p>
              <span class="display num shrink-0 whitespace-nowrap text-3xl text-midnight">{{ $match->home_score ?? 0 }} – {{ $match->away_score ?? 0 }}</span>
              <p class="min-w-0 flex-1 break-words text-right text-base font-semibold text-midnight">{{ $match->awayTeam?->team?->name ?? 'TBA' }}</p>
            </div>

            <p class="num mt-3 text-xs text-muted">
              {{ $match->starts_at ? $match->starts_at->timezone($tz)->format('d/m/Y H:i').' WIB' : 'Waktu menyusul' }}
              · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
              @if($canScore && $match->competition->sport->code !== 'volleyball')
                <x-ui.button href="{{ route('internal.scores.operator', $match) }}" class="flex-1 min-h-12 px-4 text-sm">
                  Input Match Summary
                </x-ui.button>
              @endif
              @if($canScore)
                <x-ui.button variant="{{ $match->competition->sport->code !== 'volleyball' ? 'secondary' : 'primary' }}" href="{{ route('internal.scores.show', $match) }}" class="flex-1 min-h-12 px-4 text-sm">
                  Konsol Skor
                </x-ui.button>
              @endif
              @if($canDsp)
                <x-ui.button variant="secondary" href="{{ route('internal.competitions.matches.lineup', $match) }}" class="flex-1 min-h-12 px-4 text-sm">
                  Atur DSP
                </x-ui.button>
              @endif
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </div>
@endsection
