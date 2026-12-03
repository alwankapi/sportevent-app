@extends('layouts.admin')
@section('content')
<a class="inline-flex min-h-12 items-center underline" href="{{ route('internal.competitions.matches.index', $match->competition) }}">Kembali ke jadwal</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold">{{ $title }}</h1>
<p class="mt-3 text-text-secondary">{{ $match->competition->event->name }} · {{ $match->competition->name }}</p>
@if(session('status'))<p role="status" class="mt-6 border border-border bg-surface p-4">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert" class="mt-6 border border-accent-600 bg-surface p-4"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="mt-8 border border-border bg-surface p-5" aria-labelledby="score-heading">
<h2 id="score-heading" class="text-xl font-bold">{{ $match->homeTeam->team->name }} vs {{ $match->awayTeam->team->name }}</h2>
<p class="mt-2 text-text-secondary">{{ $match->status }} · {{ $match->starts_at?->format('d/m/Y H:i') ?: 'Waktu belum ditetapkan' }} · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}</p>
@if(!$match->is_result_confirmed)
<form method="POST" action="{{ route('internal.scores.status', $match) }}" class="mt-5 flex flex-wrap items-end gap-3">
@csrf
<label class="block font-medium">Status pertandingan<select name="status" class="mt-2 min-h-12 rounded-lg border border-border p-3"><option value="scheduled" @selected($match->status === 'scheduled')>Scheduled</option><option value="live" @selected($match->status === 'live')>Live</option><option value="postponed" @selected($match->status === 'postponed')>Ditunda</option><option value="cancelled" @selected($match->status === 'cancelled')>Dibatalkan</option></select></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700">Perbarui status</button>
</form>
@endif

@if(!$match->is_result_confirmed)
<section class="mt-6 border-t border-border pt-6" aria-labelledby="event-heading">
<h3 id="event-heading" class="text-lg font-bold">Catat event pertandingan</h3>
<form method="POST" action="{{ route('internal.scores.matches.events.store', $match) }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
@csrf
<label class="block font-medium">Tim<select name="team_competition_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tim</option><option value="{{ $match->home_team_competition_id }}">{{ $match->homeTeam->team->name }}</option><option value="{{ $match->away_team_competition_id }}">{{ $match->awayTeam->team->name }}</option></select></label>
<label class="block font-medium">Jenis event<select name="event_type" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="goal">Gol</option><option value="yellow_card">Kartu kuning</option><option value="red_card">Kartu merah</option><option value="substitution">Pergantian</option><option value="point">Poin</option><option value="timeout">Timeout</option><option value="other">Lainnya</option></select></label>
<label class="block font-medium">Menit<input type="number" min="0" max="999" name="clock_minute" value="{{ old('clock_minute') }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block font-medium">Period/set<input type="number" min="1" max="99" name="period_number" value="{{ old('period_number') }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block font-medium sm:col-span-2">Catatan<input type="text" maxlength="500" name="note" value="{{ old('note') }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700 sm:col-span-2 lg:col-span-3">Catat event</button>
</form>
</section>
@endif

@if($match->events->isNotEmpty())
<section class="mt-6" aria-labelledby="timeline-heading">
<h3 id="timeline-heading" class="text-lg font-bold">Timeline</h3>
<ol class="mt-3 divide-y divide-border border-y border-border">@foreach($match->events as $event)<li class="py-3"><strong>{{ $event->occurred_at->format('H:i') }}</strong><span class="ml-3">{{ str_replace('_', ' ', ucfirst($event->event_type)) }}</span><span class="ml-2 text-sm text-text-secondary">{{ $event->teamCompetition?->team?->name }}{{ $event->clock_minute !== null ? ' · Menit '.$event->clock_minute : '' }}{{ $event->period_number !== null ? ' · Period '.$event->period_number : '' }}{{ $event->competitionRoster?->player?->full_name ? ' · '.$event->competitionRoster->player->full_name : '' }}</span></li>@endforeach</ol>
</section>
@endif

@if($match->competition->sport->code === 'volleyball')
@if($match->is_result_confirmed)
<p class="mt-6">Hasil sudah dikunci; perubahan skor set hanya melalui koreksi berizin dan tercatat.</p>
<ul class="mt-3 space-y-2">
@foreach($match->sets as $set)
<li>Set {{ $set->set_number }}: {{ $set->home_points }} – {{ $set->away_points }}</li>
@endforeach
</ul>
@else
<div class="mt-6 space-y-4">
@for($setNumber = 1; $setNumber <= 5; $setNumber++)
@php($set = $match->sets->firstWhere('set_number', $setNumber))
<form method="POST" action="{{ route('internal.scores.matches.score.set', $match) }}" class="grid gap-3 border border-border p-4 sm:grid-cols-[auto_1fr_1fr_1fr] sm:items-end">
@csrf
<input type="hidden" name="set_number" value="{{ $setNumber }}">
<p class="min-h-12 font-semibold flex items-center">Set {{ $setNumber }}</p>
<label class="block">Home poin<input type="number" min="0" name="home_points" value="{{ $set?->home_points ?? 0 }}" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Away poin<input type="number" min="0" name="away_points" value="{{ $set?->away_points ?? 0 }}" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Status<select name="status" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="pending" @selected(($set?->status ?? 'pending') === 'pending')>Pending</option><option value="live" @selected(($set?->status ?? '') === 'live')>Live</option><option value="finished" @selected(($set?->status ?? '') === 'finished')>Finished</option></select></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-4 text-accent-700 sm:col-span-4">Simpan set {{ $setNumber }}</button>
</form>
@endfor
</div>
<form method="POST" action="{{ route('internal.scores.matches.score.finalize-volleyball', $match) }}" class="mt-6">
@csrf
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white" @disabled($match->is_result_confirmed)>Kunci hasil volleyball</button>
</form>
@endif
@else
<form method="POST" action="{{ route('internal.scores.matches.score.finalize', $match) }}" class="mt-6 grid max-w-xl gap-4 sm:grid-cols-2">
@csrf
<label class="block font-medium">Skor {{ $match->homeTeam->team->name }}<input type="number" min="0" name="home_score" value="{{ old('home_score', $match->home_score ?? 0) }}" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block font-medium">Skor {{ $match->awayTeam->team->name }}<input type="number" min="0" name="away_score" value="{{ old('away_score', $match->away_score ?? 0) }}" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white sm:col-span-2" @disabled($match->is_result_confirmed)>Kunci hasil</button>
</form>
@endif

@if($match->is_result_confirmed)
<section class="mt-8 border-t border-border pt-6" aria-labelledby="correction-heading">
<h3 id="correction-heading" class="text-lg font-bold">Koreksi hasil final</h3>
<form method="POST" action="{{ route('internal.scores.matches.score.correct', $match) }}" class="mt-4 grid max-w-xl gap-4 sm:grid-cols-2">
@csrf
@if($match->competition->sport->code === 'volleyball')
<p id="set-correction-note" class="sm:col-span-2">Isi seluruh set hasil koreksi secara berurutan. Kosongkan kedua poin set terakhir yang tidak dimainkan. Skor akhir dihitung dari set sesuai aturan pertandingan. Alasan dan skor sebelum/sesudah dicatat; perubahan pemenang ditolak jika mengubah peserta pertandingan lanjutan yang sudah dimainkan.</p>
@for($index = 0; $index < ($match->ruleSet->sport_config['best_of'] ?? 5); $index++)
@php($set = $match->sets->firstWhere('set_number', $index + 1))
<input type="hidden" name="sets[{{ $index }}][set_number]" value="{{ $index + 1 }}">
<label class="block">Set {{ $index + 1 }} home<input type="number" min="0" max="65535" name="sets[{{ $index }}][home_points]" value="{{ old('sets.'.$index.'.home_points', $set?->home_points) }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Set {{ $index + 1 }} away<input type="number" min="0" max="65535" name="sets[{{ $index }}][away_points]" value="{{ old('sets.'.$index.'.away_points', $set?->away_points) }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
@endfor
@else
<label class="block">Skor home<input type="number" min="0" name="home_score" value="{{ $match->home_score }}" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Skor away<input type="number" min="0" name="away_score" value="{{ $match->away_score }}" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
@endif
<label class="block sm:col-span-2">Alasan koreksi (wajib)<textarea name="reason" minlength="5" maxlength="2000" required rows="3" class="mt-2 w-full rounded-lg border border-border p-3">{{ old('reason') }}</textarea></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700 sm:col-span-2">Simpan koreksi</button>
</form>
</section>
@endif

@if($match->resultRevisions->isNotEmpty())
<section class="mt-8" aria-labelledby="revision-heading"><h3 id="revision-heading" class="text-lg font-bold">Riwayat koreksi</h3><ul class="mt-3 space-y-2">@foreach($match->resultRevisions as $revision)<li class="border-t border-border py-3"><strong>{{ $revision->occurred_at->format('d/m/Y H:i') }}</strong><span class="block text-sm text-text-secondary">{{ $revision->reason }}</span></li>@endforeach</ul></section>
@endif
</section>
@endsection
