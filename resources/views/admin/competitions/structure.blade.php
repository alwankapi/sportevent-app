@extends('layouts.admin')
@section('content')
<a class="inline-flex min-h-12 items-center underline" href="{{ route('internal.dashboard') }}">Kembali ke dashboard</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold">{{ $title }}</h1>
<p class="mt-3 text-text-secondary">{{ $competition->sport->name }} · {{ $competition->event->name }} · {{ $competition->status }}</p>
@if(session('status'))<p role="status" class="mt-6 border border-border bg-surface p-4">{{ session('status') }}</p>@endif
@if($errors->any())<div role="alert" class="mt-6 border border-accent-600 bg-surface p-4"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="mt-8 grid gap-8 xl:grid-cols-2">
<section class="border border-border bg-surface p-5" aria-labelledby="stages-heading">
<h2 id="stages-heading" class="text-xl font-bold">Tahap kompetisi</h2>
@if($competition->stages->isEmpty())<p class="mt-4 text-text-secondary">Belum ada tahap.</p>@else
<ul class="mt-4 space-y-3">@foreach($competition->stages as $stage)<li class="border-b border-border pb-3"><strong>{{ $stage->name }}</strong><span class="block text-sm text-text-secondary">{{ $stage->stage_type }} · urutan {{ $stage->sort_order }} · {{ $stage->status }}</span></li>@endforeach</ul>@endif
<form method="POST" action="{{ route('internal.competitions.stages.store', $competition) }}" class="mt-6 space-y-4">
@csrf
<label for="stage-name" class="block font-medium">Nama tahap (wajib)</label><input id="stage-name" name="name" maxlength="120" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<label for="stage-type" class="block font-medium">Jenis tahap (wajib)</label><select id="stage-type" name="stage_type" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="league">League</option><option value="group">Grup</option><option value="knockout">Knockout</option><option value="placement">Placement</option><option value="final">Final</option></select>
<label for="stage-order" class="block font-medium">Urutan (wajib)</label><input id="stage-order" name="sort_order" type="number" min="1" max="65535" value="1" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white">Tambah tahap</button>
</form>
</section>

<section class="border border-border bg-surface p-5" aria-labelledby="groups-heading">
<h2 id="groups-heading" class="text-xl font-bold">Grup</h2>
@if($competition->groups->isEmpty())<p class="mt-4 text-text-secondary">Belum ada grup.</p>@else
<ul class="mt-4 space-y-3">@foreach($competition->groups as $group)<li class="border-b border-border pb-3"><strong>{{ $group->name }}</strong><span class="block text-sm text-text-secondary">{{ $group->stage->name }} · {{ $group->teamPlacements->count() }} tim</span></li>@endforeach</ul>@endif
<form method="POST" action="{{ route('internal.competitions.groups.store', $competition) }}" class="mt-6 space-y-4">
@csrf
<label for="group-stage" class="block font-medium">Tahap (wajib)</label><select id="group-stage" name="stage_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tahap</option>@foreach($competition->stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select>
<label for="group-name" class="block font-medium">Nama grup (wajib)</label><input id="group-name" name="name" maxlength="80" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<label for="group-order" class="block font-medium">Urutan (wajib)</label><input id="group-order" name="sort_order" type="number" min="1" max="65535" value="1" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white">Tambah grup</button>
</form>
</section>

<section class="border border-border bg-surface p-5" aria-labelledby="venues-heading">
<h2 id="venues-heading" class="text-xl font-bold">Venue</h2>
@if($competition->competitionVenues->isEmpty())<p class="mt-4 text-text-secondary">Belum ada venue.</p>@else
<ul class="mt-4 space-y-3">@foreach($competition->competitionVenues as $assignment)<li class="border-b border-border pb-3"><strong>{{ $assignment->venue->name }}</strong><span class="block text-sm text-text-secondary">{{ $assignment->venue->address ?: 'Alamat belum diisi' }}{{ $assignment->is_primary ? ' · Venue utama' : '' }}</span></li>@endforeach</ul>@endif
<form method="POST" action="{{ route('internal.competitions.venues.store', $competition) }}" class="mt-6 space-y-4">
@csrf
<label for="venue-name" class="block font-medium">Nama venue (wajib)</label><input id="venue-name" name="name" maxlength="150" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<label for="venue-address" class="block">Alamat</label><input id="venue-address" name="address" maxlength="500" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<label for="venue-capacity" class="block">Kapasitas</label><input id="venue-capacity" name="capacity" type="number" min="0" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<label for="venue-timezone" class="block">Zona waktu IANA</label><input id="venue-timezone" name="timezone" value="{{ $competition->event->timezone }}" maxlength="64" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<label for="venue-notes" class="block">Catatan</label><textarea id="venue-notes" name="notes" maxlength="10000" rows="3" class="mt-2 w-full rounded-lg border border-border p-3"></textarea>
<label class="flex min-h-12 items-center gap-3"><input type="checkbox" name="is_primary" value="1"> Jadikan venue utama</label>
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white">Tambah venue</button>
</form>
</section>

<section class="border border-border bg-surface p-5" aria-labelledby="placements-heading">
<h2 id="placements-heading" class="text-xl font-bold">Penempatan tim</h2>
<form method="POST" action="{{ route('internal.competitions.group-teams.store', $competition) }}" class="mt-4 space-y-4">
@csrf
<label for="placement-group" class="block font-medium">Grup (wajib)</label><select id="placement-group" name="competition_group_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih grup</option>@foreach($competition->groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</select>
<label for="placement-team" class="block font-medium">Tim peserta (wajib)</label><select id="placement-team" name="team_competition_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tim</option>@foreach($competition->teamCompetitions as $teamCompetition)<option value="{{ $teamCompetition->id }}">{{ $teamCompetition->team->name }}</option>@endforeach</select>
<label for="placement-seed" class="block">Seed</label><input id="placement-seed" name="seed_number" type="number" min="1" max="65535" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white">Tempatkan tim</button>
</form>
</section>
</div>
@endsection
