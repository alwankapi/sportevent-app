@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="{{ route('internal.competitions.index') }}">← Kembali ke kompetisi</a>
    <x-ui.button variant="secondary" href="{{ route('internal.competitions.matches.index', $competition) }}" class="min-h-11 px-4 text-sm">Jadwal &amp; Bracket →</x-ui.button>
  </div>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-admin.competition-tabs :competition="$competition" active="roster" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  <div class="grid gap-6 xl:grid-cols-[1fr_25rem]">
    <section class="space-y-4" aria-labelledby="teams-roster-heading">
      <h2 id="teams-roster-heading" class="text-lg font-semibold text-midnight">Tim peserta &amp; daftar pemain</h2>

      @if($competition->teamCompetitions->isEmpty())
        <x-ui.empty-state title="Belum ada tim peserta" text="Daftarkan tim dari master global di panel sebelah atau setujui pengajuan pendaftaran publik." />
      @else
        <div class="space-y-4">
          @foreach($competition->teamCompetitions as $teamCompetition)
            <article class="rounded-card border border-line bg-white p-6">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h3 class="text-lg font-semibold text-midnight">{{ $teamCompetition->team->name }}</h3>
                  <p class="num mt-0.5 text-xs text-muted">
                    {{ $teamCompetition->rosters->where('status', 'active')->count() }} pemain aktif
                    @if($teamCompetition->seed_number)
                      · Seed {{ $teamCompetition->seed_number }}
                    @endif
                  </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-success/10 px-3 py-1 text-xs font-semibold text-success">
                  {{ $teamCompetition->status === 'approved' ? 'Disetujui' : ucfirst($teamCompetition->status) }}
                </span>
              </div>

              @if($teamCompetition->rosters->isEmpty())
                <p class="mt-4 border-t border-line-subtle pt-4 text-sm text-muted">Belum ada pemain pada roster tim ini.</p>
              @else
                <ul class="mt-4 divide-y divide-line-subtle border-t border-line-subtle">
                  @foreach($teamCompetition->rosters as $roster)
                    @php
                      $rosterStatusLabel = match ($roster->status) {
                          'active' => 'Aktif',
                          'suspended' => 'Ditangguhkan',
                          'released' => 'Dilepas',
                          default => ucfirst($roster->status),
                      };
                    @endphp
                    <li class="py-3 text-sm" x-data="{ open: false }">
                      <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                          <span class="num mr-2 inline-flex min-w-8 justify-center rounded-full bg-page px-2 py-0.5 font-semibold text-midnight">#{{ $roster->jersey_number }}</span>
                          <strong class="text-midnight">{{ $roster->player->full_name }}</strong>
                          <span class="ml-2 text-xs text-muted">{{ $roster->position }}</span>
                          @if($roster->is_captain)
                            <span class="ml-2 inline-flex items-center rounded-full bg-lime px-2.5 py-0.5 text-xs font-semibold text-midnight">Kapten</span>
                          @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                          <span @class([
                            'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-success/10 text-success' => $roster->status === 'active',
                            'bg-danger/10 text-danger' => $roster->status === 'suspended',
                            'bg-line-subtle text-muted' => $roster->status === 'released',
                          ])>
                            {{ $rosterStatusLabel }}
                          </span>
                          @if($canManage)
                            <x-ui.icon-button icon="edit" label="Ubah roster {{ $roster->player->full_name }}" @click="open = !open" x-bind:aria-expanded="open.toString()" />
                          @endif
                        </div>
                      </div>

                      @if($canManage)
                        <form x-show="open" x-cloak method="POST" action="{{ route('internal.competitions.roster.update', [$competition, $roster]) }}" class="mt-3 grid gap-3 rounded-xl border border-line-subtle bg-page p-4 sm:grid-cols-2">
                          @csrf
                          @method('PUT')
                          <div>
                            <label for="jersey-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">Nomor punggung <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                            <input id="jersey-{{ $roster->id }}" name="jersey_number" value="{{ $roster->jersey_number }}" maxlength="10" required class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3">
                          </div>
                          <div>
                            <label for="position-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">Posisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                            <input id="position-{{ $roster->id }}" name="position" list="sport-positions" value="{{ $roster->position }}" maxlength="60" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3">
                          </div>
                          <div>
                            <label for="status-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">Status <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                            <select id="status-{{ $roster->id }}" name="status" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3">
                              <option value="active" @selected($roster->status === 'active')>Aktif</option>
                              <option value="suspended" @selected($roster->status === 'suspended')>Ditangguhkan</option>
                              <option value="released" @selected($roster->status === 'released')>Dilepas</option>
                            </select>
                          </div>
                          <label class="flex min-h-11 items-center gap-2 self-end text-xs font-semibold text-midnight">
                            <input type="checkbox" name="is_captain" value="1" @checked($roster->is_captain) class="size-4">
                            Kapten tim
                          </label>
                          <div class="sm:col-span-2 flex flex-wrap gap-2">
                            <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Simpan perubahan roster</x-ui.button>
                            <x-ui.button variant="ghost" @click="open = false" class="min-h-11 px-4 text-xs text-midnight!">Batal</x-ui.button>
                          </div>
                        </form>
                      @endif
                    </li>
                  @endforeach
                </ul>
              @endif
            </article>
          @endforeach
        </div>
      @endif
    </section>

    @if($canManage)
      <div class="space-y-6">
        <section class="rounded-card border border-line bg-white p-6" aria-labelledby="enroll-team-heading">
          <h2 id="enroll-team-heading" class="text-lg font-semibold text-midnight">Daftarkan tim global</h2>
          <form method="GET" action="{{ route('internal.competitions.roster.index', $competition) }}" class="mt-4 flex gap-2">
            <input type="hidden" name="player_q" value="{{ $playerQuery }}">
            <label for="team_q" class="visually-hidden">Cari tim master global</label>
            <input id="team_q" name="team_q" value="{{ $teamQuery }}" placeholder="Cari nama/kota tim..." class="min-h-11 flex-1 rounded-xl border border-line bg-white px-3 text-sm">
            <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Cari</x-ui.button>
          </form>

          @if($availableTeams->isEmpty())
            <p class="mt-4 text-sm text-muted">Tidak ada tim global aktif yang cocok atau belum terdaftar.</p>
          @else
            <form method="POST" action="{{ route('internal.competitions.teams.store', $competition) }}" class="mt-4 space-y-4">
              @csrf
              <div>
                <label for="enroll-team-id" class="block text-sm font-semibold text-midnight">Tim master <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <select id="enroll-team-id" name="team_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
                  <option value="">Pilih tim</option>
                  @foreach($availableTeams as $team)
                    <option value="{{ $team->id }}" @selected((string) old('team_id') === (string) $team->id)>
                      {{ $team->name }}{{ $team->city ? ' · '.$team->city : '' }}
                    </option>
                  @endforeach
                </select>
                @error('team_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="enroll-seed" class="block text-sm font-semibold text-midnight">Nomor seed (opsional)</label>
                <input id="enroll-seed" name="seed_number" type="number" min="1" max="65535" value="{{ old('seed_number') }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('seed_number')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <x-ui.button type="submit" class="w-full">Daftarkan tim</x-ui.button>
            </form>
          @endif
        </section>

        <section class="rounded-card border border-line bg-white p-6" aria-labelledby="add-roster-heading">
          <h2 id="add-roster-heading" class="text-lg font-semibold text-midnight">Tambah pemain ke roster</h2>
          <form method="GET" action="{{ route('internal.competitions.roster.index', $competition) }}" class="mt-4 flex gap-2">
            <input type="hidden" name="team_q" value="{{ $teamQuery }}">
            <label for="player_q" class="visually-hidden">Cari pemain master global</label>
            <input id="player_q" name="player_q" value="{{ $playerQuery }}" placeholder="Cari nama pemain global..." class="min-h-11 flex-1 rounded-xl border border-line bg-white px-3 text-sm">
            <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Cari</x-ui.button>
          </form>

          @if($competition->teamCompetitions->isEmpty())
            <p class="mt-4 text-sm text-muted">Daftarkan minimal satu tim peserta terlebih dahulu.</p>
          @elseif($availablePlayers->isEmpty())
            <p class="mt-4 text-sm text-muted">Tidak ada pemain global aktif yang belum terdaftar di kompetisi ini.</p>
          @else
            <form method="POST" action="{{ route('internal.competitions.roster.store', $competition) }}" class="mt-4 space-y-4">
              @csrf
              <div>
                <label for="roster-team-id" class="block text-sm font-semibold text-midnight">Tim peserta <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <select id="roster-team-id" name="team_competition_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
                  <option value="">Pilih tim peserta</option>
                  @foreach($competition->teamCompetitions as $teamCompetition)
                    <option value="{{ $teamCompetition->id }}" @selected((string) old('team_competition_id') === (string) $teamCompetition->id)>
                      {{ $teamCompetition->team->name }}
                    </option>
                  @endforeach
                </select>
                @error('team_competition_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="roster-player-id" class="block text-sm font-semibold text-midnight">Pemain master <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <select id="roster-player-id" name="player_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
                  <option value="">Pilih pemain</option>
                  @foreach($availablePlayers as $player)
                    <option value="{{ $player->id }}" @selected((string) old('player_id') === (string) $player->id)>
                      {{ $player->full_name }}
                    </option>
                  @endforeach
                </select>
                @error('player_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label for="roster-jersey" class="block text-sm font-semibold text-midnight">No. punggung <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                  <input id="roster-jersey" name="jersey_number" value="{{ old('jersey_number') }}" maxlength="10" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                  @error('jersey_number')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                  <label for="roster-position" class="block text-sm font-semibold text-midnight">Posisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                  <input id="roster-position" name="position" list="sport-positions" value="{{ old('position') }}" maxlength="60" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                  @error('position')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                </div>
              </div>
              <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
                <input type="checkbox" name="is_captain" value="1" @checked(old('is_captain')) class="size-4">
                Tetapkan sebagai kapten tim
              </label>
              <x-ui.button type="submit" class="w-full">Tambah ke roster</x-ui.button>
            </form>
          @endif

          <datalist id="sport-positions">
            @foreach($positions as $positionOption)
              <option value="{{ $positionOption }}">
            @endforeach
          </datalist>
        </section>
      </div>
    @endif
  </div>
</div>
@endsection
