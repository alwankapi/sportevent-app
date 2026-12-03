@extends('layouts.admin')
@section('content')
<a class="inline-flex min-h-12 items-center underline" href="{{ route('internal.competitions.matches.index', $match->competition) }}">Kembali ke jadwal</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold">{{ $title }}</h1>
<p class="mt-3 text-text-secondary">{{ $match->competition->event->name }} · {{ $match->competition->name }} · {{ $match->round_name ?: 'Pertandingan' }}</p>
@if(session('status'))<p role="status" class="mt-6 border border-border bg-surface p-4">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert" class="mt-6 border border-accent-600 bg-surface p-4"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="mt-8 flex flex-wrap gap-3">
@if(auth()->user()->hasPermission('match_lineups.export_pdf') || auth()->user()->hasRole('super_admin'))
<a class="min-h-12 inline-flex items-center rounded-lg border border-accent-600 px-5 font-semibold text-accent-700" href="{{ route('internal.competitions.matches.lineup.export', $match) }}" target="_blank">Buka cetak DSP</a>
@endif
</div>

<div class="mt-8 grid gap-8 xl:grid-cols-2">
@foreach([$match->home_team_competition_id => $match->homeTeam, $match->away_team_competition_id => $match->awayTeam] as $teamId => $teamCompetition)
@if($teamCompetition)
@php($lineup = $lineups->firstWhere('team_competition_id', $teamId))
<section class="border border-border bg-surface p-5" aria-labelledby="lineup-{{ $teamId }}">
<h2 id="lineup-{{ $teamId }}" class="text-xl font-bold">{{ $teamCompetition->team->name }}</h2>
@if($lineup)<p class="mt-2 text-sm text-text-secondary">Versi {{ $lineup->version }} · {{ $lineup->status }}</p>@endif
<form method="POST" action="{{ route('internal.competitions.matches.lineup.store', $match) }}" class="mt-5 space-y-5">
@csrf
<input type="hidden" name="team_competition_id" value="{{ $teamId }}">
<p class="text-sm text-text-secondary">Pilih pemain eligible dari roster tim untuk pertandingan ini.</p>
@php($rosters = $teamCompetition->rosters()->with('player')->whereIn('status', ['approved', 'active'])->orderBy('jersey_number')->get())
@if($rosters->isEmpty())<p class="border-y border-border py-6">Belum ada roster aktif untuk tim ini.</p>@else
<div class="space-y-3">
@foreach($rosters as $roster)
@php($selected = $lineup?->players->firstWhere('competition_roster_id', $roster->id))
<fieldset class="border border-border p-4">
<legend class="px-2 font-medium">{{ $roster->jersey_number }} · {{ $roster->player->full_name }} · {{ $roster->position }}</legend>
<label class="mt-3 flex min-h-12 items-center gap-3"><input type="checkbox" name="players[{{ $loop->index }}][selected]" value="1" @checked($selected) data-lineup-select> Pilih pemain</label>
<input type="hidden" name="players[{{ $loop->index }}][competition_roster_id]" value="{{ $roster->id }}">
<label class="mt-3 flex min-h-12 items-center gap-3"><input type="checkbox" name="players[{{ $loop->index }}][is_starter]" value="1" @checked($selected ? $selected->is_starter : true)> Pemain inti</label>
<label class="mt-3 block">Posisi/role<input name="players[{{ $loop->index }}][lineup_role]" maxlength="30" value="{{ old('players.'.($loop->index).'.lineup_role', $selected?->lineup_role ?: 'player') }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="mt-3 block">Urutan tampil<input type="number" min="1" max="65535" name="players[{{ $loop->index }}][sequence_number]" value="{{ old('players.'.($loop->index).'.sequence_number', $selected?->sequence_number) }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
</fieldset>
@endforeach
</div>
@endif
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white">Simpan DSP tim</button>
</form>
</section>
@endif
@endforeach
</div>
@endsection
