@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="{{ route('internal.competitions.index') }}">← Kembali ke kompetisi</a>
    <div class="flex flex-wrap gap-2">
      <x-ui.button variant="secondary" href="{{ route('internal.competitions.edit', $competition) }}" class="min-h-11 px-4 text-sm">Edit Kompetisi</x-ui.button>
      <x-ui.button href="{{ route('internal.competitions.matches.index', $competition) }}" class="min-h-11 px-4 text-sm">Jadwal &amp; Bracket →</x-ui.button>
    </div>
  </div>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }} · {{ $competition->status }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif
  @if(session('competition_created') && auth()->user()->hasPermission('users.view'))
    <section class="flex flex-col gap-4 rounded-card border border-line bg-white p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="event-assignment-heading">
      <div class="min-w-0">
        <p class="label">Langkah opsional</p>
        <h2 id="event-assignment-heading" class="mt-1 text-lg font-semibold text-midnight">Penugasan event dikelola terpisah</h2>
        <p class="mt-1 text-sm text-muted">Atur akses pengelola pada halaman Penugasan Event. Penugasan berlaku untuk event, bukan per kompetisi.</p>
      </div>
      <x-ui.button variant="secondary" href="{{ route('internal.event-assignments.index') }}" class="shrink-0">
        Kelola Penugasan Event
      </x-ui.button>
    </section>
  @endif
  @if($errors->any())
    <div role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="grid gap-6 xl:grid-cols-2">
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="stages-heading">
      <h2 id="stages-heading" class="text-lg font-semibold text-midnight">Tahap kompetisi</h2>
      @if($competition->stages->isEmpty())
        <p class="mt-3 text-sm text-muted">Belum ada tahap.</p>
      @else
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($competition->stages as $stage)
            <li class="py-3 text-sm">
              <strong class="text-midnight">{{ $stage->name }}</strong>
              <span class="mt-0.5 block text-xs text-muted">{{ $stage->stage_type }} · urutan {{ $stage->sort_order }} · {{ $stage->status }}</span>
            </li>
          @endforeach
        </ul>
      @endif
      <form method="POST" action="{{ route('internal.competitions.stages.store', $competition) }}" class="mt-6 space-y-4 border-t border-line-subtle pt-5">
        @csrf
        <div>
          <label for="stage-name" class="block text-sm font-semibold text-midnight">Nama tahap (wajib)</label>
          <input id="stage-name" name="name" maxlength="120" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="stage-type" class="block text-sm font-semibold text-midnight">Jenis tahap (wajib)</label>
            <select id="stage-type" name="stage_type" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
              <option value="league">League</option>
              <option value="group">Grup</option>
              <option value="knockout">Knockout</option>
              <option value="placement">Placement</option>
              <option value="final">Final</option>
            </select>
          </div>
          <div>
            <label for="stage-order" class="block text-sm font-semibold text-midnight">Urutan (wajib)</label>
            <input id="stage-order" name="sort_order" type="number" min="1" max="65535" value="1" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          </div>
        </div>
        <x-ui.button type="submit">Tambah tahap</x-ui.button>
      </form>
    </section>

    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="groups-heading">
      <h2 id="groups-heading" class="text-lg font-semibold text-midnight">Grup</h2>
      @if($competition->groups->isEmpty())
        <p class="mt-3 text-sm text-muted">Belum ada grup.</p>
      @else
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($competition->groups as $group)
            <li class="py-3 text-sm">
              <strong class="text-midnight">{{ $group->name }}</strong>
              <span class="mt-0.5 block text-xs text-muted">{{ $group->stage->name }} · {{ $group->teamPlacements->count() }} tim</span>
            </li>
          @endforeach
        </ul>
      @endif
      <form method="POST" action="{{ route('internal.competitions.groups.store', $competition) }}" class="mt-6 space-y-4 border-t border-line-subtle pt-5">
        @csrf
        <div>
          <label for="group-stage" class="block text-sm font-semibold text-midnight">Tahap (wajib)</label>
          <select id="group-stage" name="stage_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Pilih tahap</option>
            @foreach($competition->stages as $stage)
              <option value="{{ $stage->id }}">{{ $stage->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="group-name" class="block text-sm font-semibold text-midnight">Nama grup (wajib)</label>
            <input id="group-name" name="name" maxlength="80" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          </div>
          <div>
            <label for="group-order" class="block text-sm font-semibold text-midnight">Urutan (wajib)</label>
            <input id="group-order" name="sort_order" type="number" min="1" max="65535" value="1" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          </div>
        </div>
        <x-ui.button type="submit">Tambah grup</x-ui.button>
      </form>
    </section>

    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="venues-heading">
      <h2 id="venues-heading" class="text-lg font-semibold text-midnight">Venue</h2>
      @if($competition->competitionVenues->isEmpty())
        <p class="mt-3 text-sm text-muted">Belum ada venue.</p>
      @else
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($competition->competitionVenues as $assignment)
            <li class="py-3 text-sm">
              <strong class="text-midnight">{{ $assignment->venue->name }}</strong>
              <span class="mt-0.5 block text-xs text-muted">{{ $assignment->venue->address ?: 'Alamat belum diisi' }}{{ $assignment->is_primary ? ' · Venue utama' : '' }}</span>
            </li>
          @endforeach
        </ul>
      @endif
      <form method="POST" action="{{ route('internal.competitions.venues.store', $competition) }}" class="mt-6 space-y-4 border-t border-line-subtle pt-5">
        @csrf
        <div>
          <label for="venue-name" class="block text-sm font-semibold text-midnight">Nama venue (wajib)</label>
          <input id="venue-name" name="name" maxlength="150" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </div>
        <div>
          <label for="venue-address" class="block text-sm font-semibold text-midnight">Alamat</label>
          <input id="venue-address" name="address" maxlength="500" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="venue-capacity" class="block text-sm font-semibold text-midnight">Kapasitas</label>
            <input id="venue-capacity" name="capacity" type="number" min="0" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          </div>
          <div>
            <label for="venue-timezone" class="block text-sm font-semibold text-midnight">Zona waktu IANA</label>
            <input id="venue-timezone" name="timezone" value="{{ $competition->event->timezone }}" maxlength="64" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          </div>
        </div>
        <div>
          <label for="venue-notes" class="block text-sm font-semibold text-midnight">Catatan</label>
          <textarea id="venue-notes" name="notes" maxlength="10000" rows="3" class="mt-2 w-full rounded-xl border border-line bg-white p-3"></textarea>
        </div>
        <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
          <input type="checkbox" name="is_primary" value="1" class="size-4">
          Jadikan venue utama
        </label>
        <x-ui.button type="submit">Tambah venue</x-ui.button>
      </form>
    </section>

    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="placements-heading">
      <h2 id="placements-heading" class="text-lg font-semibold text-midnight">Penempatan tim ke grup</h2>
      <form method="POST" action="{{ route('internal.competitions.group-teams.store', $competition) }}" class="mt-4 space-y-4">
        @csrf
        <div>
          <label for="placement-group" class="block text-sm font-semibold text-midnight">Grup (wajib)</label>
          <select id="placement-group" name="competition_group_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Pilih grup</option>
            @foreach($competition->groups as $group)
              <option value="{{ $group->id }}">{{ $group->name }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label for="placement-team" class="block text-sm font-semibold text-midnight">Tim peserta (wajib)</label>
          <select id="placement-team" name="team_competition_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Pilih tim</option>
            @foreach($competition->teamCompetitions as $teamCompetition)
              <option value="{{ $teamCompetition->id }}">{{ $teamCompetition->team->name }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label for="placement-seed" class="block text-sm font-semibold text-midnight">Seed</label>
          <input id="placement-seed" name="seed_number" type="number" min="1" max="65535" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </div>
        <x-ui.button type="submit">Tempatkan tim</x-ui.button>
      </form>
    </section>
  </div>
</div>
@endsection
