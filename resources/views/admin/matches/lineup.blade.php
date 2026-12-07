@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-4 text-sm font-semibold">
      @if(\App\Support\AdminEventContext::hasOperatorAccess(auth()->user()))
        <a class="inline-flex min-h-11 items-center text-midnight underline hover:text-muted" href="{{ route('internal.operator.home') }}">← Konsol Operator</a>
      @endif
      @if(auth()->user()->hasPermission('competitions.view') || \App\Support\CoreAccess::allows(auth()->user(), 'events', 'view', $match->competition->event_id))
        <a class="inline-flex min-h-11 items-center text-midnight underline hover:text-muted" href="{{ route('internal.competitions.matches.index', $match->competition) }}">Kembali ke jadwal</a>
      @endif
    </div>

    @if($canExportPdf ?? false)
      <div class="flex flex-wrap gap-2">
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.matches.lineup.export', $match) }}" target="_blank" class="min-h-11 px-5 text-sm">
          Unduh PDF DSP
        </x-ui.button>
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.matches.lineup.export', [$match, 'format' => 'print']) }}" target="_blank" class="min-h-11 px-4 text-sm">
          Versi Cetak
        </x-ui.button>
      </div>
    @endif
  </div>

  <div>
    <p class="label">{{ $match->competition->event->name }} · {{ $match->competition->name }} · {{ $match->round_name ?: 'Pertandingan' }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif
  @if($errors->any())
    <div role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="grid gap-6 xl:grid-cols-2">
    @foreach([$match->home_team_competition_id => $match->homeTeam, $match->away_team_competition_id => $match->awayTeam] as $teamId => $teamCompetition)
      @if($teamCompetition)
        @php($lineup = $lineups->firstWhere('team_competition_id', $teamId))
        <section class="rounded-card border border-line bg-white p-6" aria-labelledby="lineup-{{ $teamId }}">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="lineup-{{ $teamId }}" class="text-lg font-semibold text-midnight">{{ $teamCompetition->team->name }}</h2>
            @if($lineup)
              <span class="rounded-full bg-line-subtle px-3 py-1 text-xs font-semibold text-midnight">Versi {{ $lineup->version }} · {{ $lineup->status }}</span>
            @endif
          </div>

          <form method="POST" action="{{ route('internal.competitions.matches.lineup.store', $match) }}" class="mt-4 space-y-5">
            @csrf
            <input type="hidden" name="team_competition_id" value="{{ $teamId }}">
            <p class="text-sm text-muted">Pilih pemain eligible dari daftar pemain tim untuk pertandingan ini.</p>

            @php($rosters = $teamCompetition->rosters()->with('player')->whereIn('status', ['approved', 'active'])->orderBy('jersey_number')->get())
            @if($rosters->isEmpty())
              <x-ui.empty-state title="Belum ada daftar pemain aktif" text="Tambahkan atau setujui daftar pemain tim pada kompetisi ini terlebih dahulu." />
            @else
              <div class="space-y-3">
                @foreach($rosters as $roster)
                  @php($selected = $lineup?->players->firstWhere('competition_roster_id', $roster->id))
                  <fieldset class="rounded-xl border border-line p-4">
                    <legend class="px-2 text-sm font-semibold text-midnight">{{ $roster->jersey_number }} · {{ $roster->player->full_name }} · {{ $roster->position }}</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                      <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
                        <input type="checkbox" name="players[{{ $loop->index }}][selected]" value="1" @checked($selected) data-lineup-select class="size-4">
                        Pilih pemain
                      </label>
                      <input type="hidden" name="players[{{ $loop->index }}][competition_roster_id]" value="{{ $roster->id }}">
                      <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
                        <input type="checkbox" name="players[{{ $loop->index }}][is_starter]" value="1" @checked($selected ? $selected->is_starter : true) class="size-4">
                        Pemain inti
                      </label>
                      <label class="block text-xs font-semibold text-muted">
                        Posisi/role
                        <input name="players[{{ $loop->index }}][lineup_role]" maxlength="30" value="{{ old('players.'.($loop->index).'.lineup_role', $selected?->lineup_role ?: 'player') }}" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                      </label>
                      <label class="block text-xs font-semibold text-muted">
                        Urutan tampil
                        <input type="number" min="1" max="65535" name="players[{{ $loop->index }}][sequence_number]" value="{{ old('players.'.($loop->index).'.sequence_number', $selected?->sequence_number) }}" class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                      </label>
                    </div>
                  </fieldset>
                @endforeach
              </div>
            @endif

            <x-ui.button type="submit">Simpan DSP tim</x-ui.button>
          </form>
        </section>
      @endif
    @endforeach
  </div>
</div>
@endsection
