@extends('layouts.admin')
@section('content')
<a class="inline-flex min-h-12 items-center underline" href="{{ route('internal.competitions.structure', $competition) }}">Kembali ke struktur kompetisi</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold">{{ $title }}</h1>
<p class="mt-3 text-text-secondary">{{ $competition->sport->name }} · {{ $competition->event->name }}</p>
@if(session('status'))<p role="status" class="mt-6 border border-border bg-surface p-4">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert" class="mt-6 border border-accent-600 bg-surface p-4"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="mt-8 grid gap-8 xl:grid-cols-[1fr_28rem]">
<section aria-labelledby="match-list-heading">
<h2 id="match-list-heading" class="text-xl font-bold">Daftar pertandingan</h2>
@if($matches->isEmpty())<p class="mt-4 border-y border-border py-8">Belum ada jadwal pertandingan.</p>@else
<div class="mt-4 space-y-4">
@foreach($matches as $match)
<details class="border border-border bg-surface p-4">
<summary class="min-h-12 cursor-pointer font-semibold">{{ $match->round_name ?: 'Pertandingan' }} {{ $match->match_number ? '· '.$match->match_number : '' }} · {{ $match->starts_at ? $match->starts_at->format('d/m/Y H:i') : 'Waktu belum ditetapkan' }}</summary>
<div class="mt-4 border-t border-border pt-4">
<p>{{ $match->homeTeam?->team?->name ?: 'Peserta belum ditetapkan' }} <strong>vs</strong> {{ $match->awayTeam?->team?->name ?: 'Peserta belum ditetapkan' }}</p>
<p class="mt-2 text-sm text-text-secondary">{{ $match->stage->name }}{{ $match->group ? ' · '.$match->group->name : '' }} · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }} · {{ $match->status }}</p>
@if(! $match->is_result_confirmed)
<form method="POST" action="{{ route('internal.competitions.matches.update', [$competition, $match]) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
@csrf @method('PUT')
<input type="hidden" name="stage_id" value="{{ $match->stage_id }}"><input type="hidden" name="group_id" value="{{ $match->group_id }}"><input type="hidden" name="rule_set_id" value="{{ $match->rule_set_id }}"><input type="hidden" name="home_team_competition_id" value="{{ $match->home_team_competition_id }}"><input type="hidden" name="away_team_competition_id" value="{{ $match->away_team_competition_id }}"><input type="hidden" name="competition_venue_id" value="{{ $match->competition_venue_id }}"><input type="hidden" name="round_name" value="{{ $match->round_name }}"><input type="hidden" name="match_number" value="{{ $match->match_number }}">
<label class="block">Mulai<input type="datetime-local" name="starts_at" value="{{ old('starts_at', $match->starts_at?->format('Y-m-d\TH:i')) }}" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Selesai<input type="datetime-local" name="ends_at" value="{{ old('ends_at', $match->ends_at?->format('Y-m-d\TH:i')) }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-4 text-accent-700 sm:col-span-2">Perbarui jadwal</button>
</form>
<form method="POST" action="{{ route('internal.competitions.matches.operators.store', [$competition, $match]) }}" class="mt-5 flex flex-wrap items-end gap-3">
@csrf
<label class="block">Operator aktif<select name="user_id" required class="mt-2 min-h-12 rounded-lg border border-border p-3">@foreach(\App\Models\User::where('status', 'active')->orderBy('name')->get() as $operator)<option value="{{ $operator->id }}">{{ $operator->name }}</option>@endforeach</select></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-4 text-accent-700">Tugaskan operator</button>
</form>
@endif
@if($match->assignments->isNotEmpty())
<ul class="mt-4 space-y-2">@foreach($match->assignments as $assignment)<li class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-3"><span>{{ $assignment->user->name }} · {{ $assignment->status }}</span>@if($assignment->status === 'active')<form method="POST" action="{{ route('internal.competitions.matches.operators.revoke', [$competition, $match, $assignment]) }}">@csrf<button type="submit" class="min-h-12 underline">Cabut</button></form>@endif</li>@endforeach</ul>
@endif
</div>
</details>
@endforeach
</div>
<div class="mt-6">{{ $matches->links() }}</div>
@endif
</section>

<section class="border border-border bg-surface p-5" aria-labelledby="match-create-heading">
<h2 id="match-create-heading" class="text-xl font-bold">Tambahkan pertandingan</h2>
<form method="POST" action="{{ route('internal.competitions.matches.store', $competition) }}" class="mt-4 space-y-4">
@csrf
<label class="block font-medium">Tahap<select name="stage_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tahap</option>@foreach($competition->stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select></label>
<label class="block">Grup<select name="group_id" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Tidak ada / knockout</option>@foreach($competition->groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</select></label>
<label class="block font-medium">Rule set<select name="rule_set_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih rule set</option>@foreach($competition->ruleSets as $ruleSet)<option value="{{ $ruleSet->id }}">Versi {{ $ruleSet->version }} · {{ $ruleSet->status }}</option>@endforeach</select></label>
<label class="block font-medium">Tim home<select name="home_team_competition_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tim</option>@foreach($competition->teamCompetitions as $team)<option value="{{ $team->id }}">{{ $team->team->name }}</option>@endforeach</select></label>
<label class="block font-medium">Tim away<select name="away_team_competition_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tim</option>@foreach($competition->teamCompetitions as $team)<option value="{{ $team->id }}">{{ $team->team->name }}</option>@endforeach</select></label>
<label class="block">Venue<select name="competition_venue_id" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Belum ditetapkan</option>@foreach($competition->competitionVenues as $venue)<option value="{{ $venue->id }}">{{ $venue->venue->name }}</option>@endforeach</select></label>
<label class="block">Ronde<input name="round_name" maxlength="80" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Nomor pertandingan<input name="match_number" maxlength="40" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block font-medium">Mulai (wajib)<input type="datetime-local" name="starts_at" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Selesai perkiraan<input type="datetime-local" name="ends_at" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white">Simpan jadwal</button>
</form>
<form method="POST" action="{{ route('internal.competitions.matches.bracket.store', $competition) }}" class="mt-4 border-b border-border pb-6 space-y-4">
@csrf
<label class="block font-medium">Tahap knockout<select name="stage_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tahap knockout</option>@foreach($competition->stages->where('stage_type', 'knockout') as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select></label>
<fieldset class="space-y-2"><legend class="font-medium">Tim peserta (2/4/8/16 tim)</legend>@foreach($competition->teamCompetitions as $team)<label class="flex min-h-12 items-center gap-3 border-b border-border py-2"><input type="checkbox" name="team_ids[]" value="{{ $team->id }}"><span>{{ $team->team->name }}{{ $team->seed_number ? ' · Seed '.$team->seed_number : '' }}</span></label>@endforeach</fieldset>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700">Bangun bracket</button>
</form>
</section>
</div>
@endsection
