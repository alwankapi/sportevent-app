@extends('layouts.admin')
@section('content')
@php
  $editingRosterId = old('editing_roster_id');
  $editingTeamId = old('editing_team_id');
  $deletingTeamId = old('deleting_team_id');
  $initialPanel = '';
  if ($canManage && ! $editingRosterId && ! $editingTeamId && ! $deletingTeamId) {
      if ($teamQuery !== '' || $errors->hasAny(['team_id', 'team_name', 'city', 'seed_number'])) {
          $initialPanel = 'team';
      } elseif ($playerQuery !== '' || $errors->hasAny(['team_competition_id', 'player_id', 'player_name', 'nik', 'photo', 'ktp', 'jersey_number', 'position'])) {
          $initialPanel = 'player';
      }
  }

  $teamsMeta = $competition->teamCompetitions->map(function ($tc): array {
      $playerNames = $tc->rosters->map(fn ($r) => $r->player->full_name.' '.$r->jersey_number)->implode(' ');

      return [
          'id' => $tc->id,
          'empty' => $tc->rosters->isEmpty(),
          'search' => mb_strtolower(trim($tc->team->name.' '.($tc->team->city ?? '').' '.($tc->team->organization_name ?? '').' '.$playerNames)),
      ];
  })->values()->all();

  $playersByTeam = $competition->teamCompetitions->mapWithKeys(function ($tc): array {
      return [
          $tc->id => $tc->rosters->map(fn ($r): array => [
              'id' => $r->id,
              'status' => $r->status,
              'search' => mb_strtolower(trim($r->jersey_number.' '.$r->player->full_name.' '.$r->position)),
          ])->values()->all(),
      ];
  })->all();
@endphp

<div
  class="space-y-6"
  x-data="{
    selectedTeamId: @js($selectedTeamId),
    activePanel: @js($initialPanel),
    teamFilter: '',
    teamFilterMode: 'all',
    playerFilter: '',
    playerStatus: 'all',
    teamsMeta: @js($teamsMeta),
    playersByTeam: @js($playersByTeam),
    init() {
      if (window.location.hash === '#enroll-team-heading' && @js($canManage)) {
        this.activePanel = 'team';
      }
      this.$watch('teamFilter', () => this.syncSelectedTeam());
      this.$watch('teamFilterMode', () => this.syncSelectedTeam());
    },
    matchesTeam(item) {
      if (this.teamFilterMode === 'empty' && !item.empty) return false;
      const q = this.teamFilter.trim().toLowerCase();
      return q === '' || item.search.includes(q);
    },
    teamVisible(id) {
      const item = this.teamsMeta.find((t) => t.id === id);
      return item ? this.matchesTeam(item) : false;
    },
    get visibleTeams() {
      return this.teamsMeta.filter((item) => this.matchesTeam(item));
    },
    syncSelectedTeam() {
      const visible = this.visibleTeams;
      if (visible.length > 0 && !visible.some((t) => t.id === this.selectedTeamId)) {
        this.selectedTeamId = visible[0].id;
        this.playerFilter = '';
        this.playerStatus = 'all';
      }
    },
    selectTeam(id) {
      this.selectedTeamId = id;
      this.playerFilter = '';
      this.playerStatus = 'all';
    },
    matchesPlayer(teamId, rosterId) {
      const list = this.playersByTeam[teamId] || [];
      const item = list.find((p) => p.id === rosterId);
      if (!item) return false;
      if (this.playerStatus !== 'all' && item.status !== this.playerStatus) return false;
      const q = this.playerFilter.trim().toLowerCase();
      return q === '' || item.search.includes(q);
    },
    visiblePlayerCount(teamId) {
      const list = this.playersByTeam[teamId] || [];
      const q = this.playerFilter.trim().toLowerCase();
      return list.filter((item) => (this.playerStatus === 'all' || item.status === this.playerStatus) && (q === '' || item.search.includes(q))).length;
    },
    openPanel(panel, teamId = null) {
      if (panel === 'player' && teamId !== null) {
        this.selectedTeamId = teamId;
        this.activePanel = 'player';
        this.$nextTick(() => {
          if (this.$refs.playerTeamSelect) {
            this.$refs.playerTeamSelect.value = String(teamId);
          }
          this.$refs.actionPanel?.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'nearest',
          });
        });
        return;
      }
      this.activePanel = this.activePanel === panel ? '' : panel;
      if (this.activePanel === 'player' && this.selectedTeamId !== null) {
        this.$nextTick(() => {
          if (this.$refs.playerTeamSelect && !this.$refs.playerTeamSelect.value) {
            this.$refs.playerTeamSelect.value = String(this.selectedTeamId);
          }
        });
      }
    }
  }"
  @keydown.escape.window="if (!$event.defaultPrevented && activePanel) { activePanel = ''; }"
>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar kompetisi" :href="route('internal.competitions.index')" />
    <x-ui.button variant="secondary" href="{{ route('internal.competitions.matches.index', $competition) }}" class="min-h-11 px-4 text-sm">Jadwal &amp; Bracket →</x-ui.button>
  </div>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }}</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-admin.competition-tabs :competition="$competition" active="roster" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  {{-- Ringkasan ringkas + tombol aksi utama --}}
  <div class="flex flex-col gap-4 rounded-card border border-line bg-white p-5 lg:flex-row lg:items-center lg:justify-between">
    <dl class="order-2 flex flex-wrap items-center gap-x-6 gap-y-3 lg:order-1">
      <div>
        <dt class="label">Tim terdaftar</dt>
        <dd class="display num mt-1 text-3xl text-midnight">{{ $totalTeams }}</dd>
      </div>
      <div class="border-l border-line-subtle pl-6">
        <dt class="label">Pemain aktif</dt>
        <dd class="display num mt-1 text-3xl text-midnight">{{ $totalActivePlayers }}</dd>
      </div>
      @if($emptyTeamsCount > 0)
        <div class="border-l border-line-subtle pl-6">
          <dt class="label">Belum ada pemain</dt>
          <dd class="display num mt-1 text-3xl text-muted">{{ $emptyTeamsCount }}</dd>
        </div>
      @endif
      @if($withdrawnTeamsCount > 0)
        <div class="border-l border-line-subtle pl-6">
          <dt class="label">Tim mundur</dt>
          <dd class="display num mt-1 text-3xl text-danger">{{ $withdrawnTeamsCount }}</dd>
        </div>
      @endif
    </dl>

    @if($canManage || $canViewRegistrations)
      <div class="order-1 flex shrink-0 flex-wrap items-center justify-end gap-2 lg:order-2 lg:self-start">
        @if($canManage)
          <x-ui.button
            type="button"
            @click="openPanel('team')"
            x-bind:aria-expanded="(activePanel === 'team').toString()"
            aria-controls="enroll-team-panel"
            class="min-h-11 whitespace-nowrap px-4 text-sm"
          >
            <x-ui.icon name="users" />
            Tambah tim
          </x-ui.button>
        @endif

        @if($canViewRegistrations)
          <x-ui.button
            variant="secondary"
            href="{{ route('internal.registration-submissions.index') }}"
            class="min-h-11 whitespace-nowrap px-4 text-sm"
          >
            <x-ui.icon name="clipboard-check" />
            Pendaftaran Tim
          </x-ui.button>
        @endif
      </div>
    @endif
  </div>

  {{-- Panel form input cepat (buka-tutup agar daftar tim tetap ringkas) --}}
  @if($canManage)
    <div x-ref="actionPanel" class="space-y-4">
      <section
        id="enroll-team-panel"
        x-show="activePanel === 'team'"
        @if($initialPanel !== 'team') x-cloak @endif
        class="rounded-card border border-midnight bg-white p-5 sm:p-6"
        aria-labelledby="enroll-team-heading"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="label">Input langsung</p>
            <h2 id="enroll-team-heading" class="mt-0.5 text-lg font-semibold text-midnight">Tambah tim ke kompetisi</h2>
            <p class="mt-1 text-sm text-muted">
              Tim yang disetujui lewat
              @if($canViewRegistrations)
                <a href="{{ route('internal.registration-submissions.index') }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-full px-2 align-middle font-semibold text-midnight hover:bg-line-subtle">
                  <x-ui.icon name="clipboard-check" /> Pendaftaran Tim
                </a>
              @else
                Pendaftaran Tim
              @endif
              otomatis masuk. Gunakan form ini untuk menambah tim undangan atau susulan secara langsung.
            </p>
          </div>
          <button
            type="button"
            @click="activePanel = ''"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
          >
            <x-ui.icon name="x" />
            Tutup <span class="visually-hidden">form tambah tim</span>
          </button>
        </div>

        <form method="POST" action="{{ route('internal.competitions.teams.store', $competition) }}" class="mt-5 grid gap-4 sm:grid-cols-12 sm:items-end">
          @csrf
          <div class="sm:col-span-5">
            <label for="enroll-team-name" class="block text-sm font-semibold text-midnight">Nama tim <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
            <input
              id="enroll-team-name"
              name="team_name"
              list="existing-teams"
              value="{{ $editingTeamId ? '' : old('team_name') }}"
              maxlength="160"
              required
              placeholder="Contoh: Garuda Muda FC"
              class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4 text-sm text-midnight placeholder:text-muted"
            >
            @if(! $editingTeamId)
              @error('team_name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @error('team_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            @endif
          </div>
          <div class="sm:col-span-3">
            <label for="enroll-team-city" class="block text-sm font-semibold text-midnight">Kota / asal (opsional)</label>
            <input
              id="enroll-team-city"
              name="city"
              value="{{ $editingTeamId ? '' : old('city') }}"
              maxlength="120"
              placeholder="Contoh: Bandung"
              class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4 text-sm text-midnight placeholder:text-muted"
            >
            @if(! $editingTeamId)
              @error('city')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            @endif
          </div>
          <div class="sm:col-span-2">
            <label for="enroll-seed" class="block text-sm font-semibold text-midnight">No. seed</label>
            <input
              id="enroll-seed"
              name="seed_number"
              type="number"
              min="1"
              max="65535"
              value="{{ $editingTeamId ? '' : old('seed_number') }}"
              placeholder="Opsional"
              class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4 text-sm text-midnight placeholder:text-muted"
            >
            @if(! $editingTeamId)
              @error('seed_number')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            @endif
          </div>
          <div class="sm:col-span-2">
            <x-ui.button type="submit" class="w-full">Simpan tim</x-ui.button>
          </div>
        </form>

        <datalist id="existing-teams">
          @foreach($availableTeams as $team)
            <option value="{{ $team->name }}">{{ $team->name }}{{ $team->city ? ' · '.$team->city : '' }}</option>
          @endforeach
        </datalist>
      </section>

      <section
        id="add-roster-panel"
        x-show="activePanel === 'player'"
        @if($initialPanel !== 'player') x-cloak @endif
        class="rounded-card border border-midnight bg-white p-5 sm:p-6"
        aria-labelledby="add-roster-heading"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="label">Input langsung</p>
            <h2 id="add-roster-heading" class="mt-0.5 text-lg font-semibold text-midnight">Tambah pemain ke tim</h2>
          </div>
          <button
            type="button"
            @click="activePanel = ''"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
          >
            <x-ui.icon name="x" />
            Tutup <span class="visually-hidden">form tambah pemain</span>
          </button>
        </div>

        @if($competition->teamCompetitions->isEmpty())
          <p class="mt-4 text-sm text-muted">Tambahkan minimal satu tim terlebih dahulu.</p>
        @else
          <form method="POST" action="{{ route('internal.competitions.roster.store', $competition) }}" enctype="multipart/form-data" class="mt-5 space-y-5">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.35fr)_minmax(0,1.1fr)_7.5rem]">
              <div class="min-w-0">
                <label for="roster-team-id" class="block text-sm font-semibold text-midnight">Tim <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <select id="roster-team-id" x-ref="playerTeamSelect" name="team_competition_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                  <option value="">Pilih tim</option>
                  @foreach($competition->teamCompetitions as $teamCompetition)
                    <option
                      value="{{ $teamCompetition->id }}"
                      @selected((string) old('team_competition_id', $selectedTeamId) === (string) $teamCompetition->id && $teamCompetition->status !== 'withdrawn')
                      @disabled($teamCompetition->status === 'withdrawn')
                    >
                      {{ $teamCompetition->team->name }}{{ $teamCompetition->status === 'withdrawn' ? ' (Mundur)' : '' }}
                    </option>
                  @endforeach
                </select>
                @error('team_competition_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div class="min-w-0">
                <label for="roster-player-name" class="block text-sm font-semibold text-midnight">Nama lengkap pemain <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input
                  id="roster-player-name"
                  name="player_name"
                  list="existing-players"
                  value="{{ old('player_name') }}"
                  maxlength="160"
                  required
                  placeholder="Contoh: Rizky Pratama"
                  class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4 text-sm text-midnight placeholder:text-muted"
                >
                @error('player_name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                @error('player_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div class="min-w-0">
                <label for="roster-nik" class="block text-sm font-semibold text-midnight">NIK (16 digit) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input
                  id="roster-nik"
                  name="nik"
                  inputmode="numeric"
                  pattern="[0-9]{16}"
                  maxlength="16"
                  value="{{ $editingRosterId ? '' : old('nik') }}"
                  required
                  placeholder="16 digit angka"
                  class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4 text-sm text-midnight placeholder:text-muted"
                >
                @if(! $editingRosterId)
                  @error('nik')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                @endif
              </div>
              <div class="min-w-0">
                <label for="roster-jersey" class="block text-sm font-semibold text-midnight">No. punggung <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="roster-jersey" name="jersey_number" value="{{ $editingRosterId ? '' : old('jersey_number') }}" maxlength="10" required placeholder="10" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4 text-sm text-midnight placeholder:text-muted">
                @if(! $editingRosterId)
                  @error('jersey_number')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                @endif
              </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[12.5rem_minmax(0,1fr)_minmax(0,1fr)]">
              <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                <label for="roster-position" class="block text-sm font-semibold text-midnight">Posisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                @if(! empty($positions))
                  <select id="roster-position" name="position" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                    <option value="">Pilih posisi</option>
                    @foreach($positions as $positionOption)
                      <option value="{{ $positionOption }}" @selected(! $editingRosterId && old('position') === $positionOption)>{{ $positionOption }}</option>
                    @endforeach
                  </select>
                @else
                  <input id="roster-position" name="position" value="{{ $editingRosterId ? '' : old('position') }}" maxlength="60" required placeholder="Penyerang" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4 text-sm text-midnight">
                @endif
                @if(! $editingRosterId)
                  @error('position')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                @endif
              </div>
              <div class="min-w-0">
                <label for="roster-photo" class="block text-sm font-semibold text-midnight">Pas foto <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input
                  id="roster-photo"
                  name="photo"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  aria-describedby="roster-photo-hint"
                  required
                  class="mt-2 block min-h-12 w-full min-w-0 rounded-xl border border-line bg-page px-3 py-2.5 text-xs text-midnight file:mr-3 file:rounded-full file:border-0 file:bg-midnight file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-graphite"
                >
                <p id="roster-photo-hint" class="mt-1.5 text-xs text-muted">JPG/PNG/WebP · maks. 2 MB.</p>
                @if(! $editingRosterId)
                  @error('photo')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                @endif
              </div>
              <div class="min-w-0">
                <label for="roster-ktp" class="block text-sm font-semibold text-midnight">Foto KTP <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input
                  id="roster-ktp"
                  name="ktp"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  aria-describedby="roster-ktp-hint"
                  required
                  class="mt-2 block min-h-12 w-full min-w-0 rounded-xl border border-line bg-page px-3 py-2.5 text-xs text-midnight file:mr-3 file:rounded-full file:border-0 file:bg-midnight file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-graphite"
                >
                <p id="roster-ktp-hint" class="mt-1.5 text-xs text-muted">JPG/PNG/WebP · maks. 2 MB · privat.</p>
                @if(! $editingRosterId)
                  @error('ktp')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                @endif
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-subtle pt-4">
              <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
                <input type="checkbox" name="is_captain" value="1" @checked(! $editingRosterId && old('is_captain')) class="size-4">
                Tetapkan sebagai kapten tim
              </label>
              <x-ui.button type="submit" class="px-6">Simpan pemain</x-ui.button>
            </div>
          </form>
        @endif

        <datalist id="existing-players">
          @foreach($availablePlayers as $player)
            <option value="{{ $player->full_name }}"></option>
          @endforeach
        </datalist>
      </section>
    </div>
  @endif

  {{-- Ruang kerja Master-Detail: daftar tim ringkas di kiri, detail pemain di kanan --}}
  @if($competition->teamCompetitions->isEmpty())
    <x-ui.empty-state title="Belum ada tim terdaftar" text="Setujui pengajuan dari menu Pendaftaran Tim atau tambahkan tim secara langsung.">
      <div class="flex flex-wrap items-center justify-center gap-3">
        @if($canManage)
          <x-ui.button variant="secondary" type="button" @click="openPanel('team')" class="min-h-11 px-5 text-sm">
            <x-ui.icon name="users" />
            Tambah tim langsung
          </x-ui.button>
        @endif
        @if($canViewRegistrations)
          <x-ui.button variant="secondary" href="{{ route('internal.registration-submissions.index') }}" class="min-h-11 px-4 text-sm">
            <x-ui.icon name="clipboard-check" />
            Pendaftaran Tim
          </x-ui.button>
        @endif
      </div>
    </x-ui.empty-state>
  @else
    <div class="grid gap-5 lg:grid-cols-[20rem_1fr] lg:items-start">
      {{-- Kolom kiri: daftar tim ringkas & dapat di-scroll --}}
      <section class="overflow-hidden rounded-card border border-line bg-white" aria-labelledby="teams-list-heading">
        <div class="space-y-3 border-b border-line-subtle p-4">
          <div class="flex items-center justify-between gap-2">
            <h2 id="teams-list-heading" class="text-base font-semibold text-midnight">Daftar tim</h2>
            <span class="num text-xs font-medium text-muted" x-text="visibleTeams.length + ' dari ' + teamsMeta.length"></span>
          </div>

          <search aria-label="Cari tim atau pemain terdaftar">
            <label for="registered-team-search" class="visually-hidden">Cari tim, kota, atau pemain</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-muted">
                <x-ui.icon name="search" />
              </span>
              <input
                id="registered-team-search"
                type="search"
                x-model="teamFilter"
                placeholder="Cari tim, kota, atau pemain..."
                class="min-h-11 w-full rounded-xl border border-line bg-page pl-10 pr-3 text-sm text-midnight placeholder:text-muted focus:bg-white"
              >
            </div>
          </search>

          @if($emptyTeamsCount > 0)
            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter kelengkapan tim">
              <button
                type="button"
                @click="teamFilterMode = 'all'"
                :aria-pressed="(teamFilterMode === 'all').toString()"
                :class="teamFilterMode === 'all' ? 'bg-midnight text-white border-midnight on-dark' : 'bg-white text-midnight border-line hover:bg-page'"
                class="inline-flex min-h-11 items-center rounded-full border px-3.5 text-xs font-semibold transition-colors"
              >
                Semua (<span class="num">{{ $totalTeams }}</span>)
              </button>
              <button
                type="button"
                @click="teamFilterMode = 'empty'"
                :aria-pressed="(teamFilterMode === 'empty').toString()"
                :class="teamFilterMode === 'empty' ? 'bg-midnight text-white border-midnight on-dark' : 'bg-white text-midnight border-line hover:bg-page'"
                class="inline-flex min-h-11 items-center rounded-full border px-3.5 text-xs font-semibold transition-colors"
              >
                Belum ada pemain (<span class="num">{{ $emptyTeamsCount }}</span>)
              </button>
            </div>
          @endif
        </div>

        <ul class="max-h-72 divide-y divide-line-subtle overflow-y-auto overscroll-y-contain lg:max-h-[34rem]">
          @foreach($competition->teamCompetitions as $teamCompetition)
            @php
              $activeCount = $teamCompetition->rosters->where('status', 'active')->count();
              $initials = mb_strtoupper(mb_substr($teamCompetition->team->short_name ?: $teamCompetition->team->name, 0, 2));
            @endphp
            <li x-show="teamVisible({{ $teamCompetition->id }})">
              <button
                type="button"
                @click="selectTeam({{ $teamCompetition->id }})"
                :aria-pressed="(selectedTeamId === {{ $teamCompetition->id }}).toString()"
                :class="selectedTeamId === {{ $teamCompetition->id }} ? 'bg-midnight text-white on-dark' : 'bg-white text-midnight hover:bg-page'"
                class="flex min-h-14 w-full items-center gap-3 px-4 py-3 text-left transition-colors"
              >
                <span
                  aria-hidden="true"
                  :class="selectedTeamId === {{ $teamCompetition->id }} ? 'bg-lime text-midnight' : 'bg-page text-midnight border border-line'"
                  class="display flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full text-sm"
                >
                  @if($teamCompetition->team->logo_path)
                    <img
                      src="{{ route('internal.competitions.teams.logo', [$competition, $teamCompetition]) }}"
                      alt=""
                      width="36"
                      height="36"
                      class="size-full object-cover"
                    >
                  @else
                    {{ $initials }}
                  @endif
                </span>

                <span class="min-w-0 flex-1">
                  <span class="block truncate text-sm font-semibold">{{ $teamCompetition->team->name }}</span>
                  <span
                    :class="selectedTeamId === {{ $teamCompetition->id }} ? 'text-on-dark-muted' : 'text-muted'"
                    class="num mt-0.5 block truncate text-xs"
                  >
                    @if($teamCompetition->status === 'withdrawn')
                      Mundur{{ $teamCompetition->team->city ? ' · '.$teamCompetition->team->city : '' }}
                    @else
                      @if($teamCompetition->team->city)
                        {{ $teamCompetition->team->city }}@if($teamCompetition->seed_number) · @endif
                      @endif
                      @if($teamCompetition->seed_number)
                        Seed {{ $teamCompetition->seed_number }}
                      @elseif(! $teamCompetition->team->city)
                        {{ $teamCompetition->status === 'approved' ? 'Disetujui' : ($teamCompetition->status === 'active' ? 'Aktif' : ucfirst($teamCompetition->status)) }}
                      @endif
                    @endif
                  </span>
                </span>

                <span
                  :class="selectedTeamId === {{ $teamCompetition->id }}
                    ? 'bg-lime text-midnight'
                    : ({{ $activeCount }} > 0 ? 'bg-page text-midnight' : 'border border-dashed border-line text-muted')"
                  class="num inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                >
                  {{ $activeCount }}
                </span>
              </button>
            </li>
          @endforeach
        </ul>

        <div x-show="visibleTeams.length === 0" x-cloak class="p-6 text-center">
          <p class="text-sm font-semibold text-midnight">Tim tidak ditemukan</p>
          <p class="mt-1 text-xs text-muted">Coba kata kunci lain atau tampilkan semua tim.</p>
          <button
            type="button"
            @click="teamFilter = ''; teamFilterMode = 'all'"
            class="mt-3 inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-page"
          >
            Reset filter
          </button>
        </div>
      </section>

      {{-- Kolom kanan: detail daftar pemain untuk tim terpilih --}}
      <section class="min-w-0" aria-labelledby="teams-roster-heading">
        <h2 id="teams-roster-heading" class="visually-hidden">Tim &amp; daftar pemain</h2>

        @foreach($competition->teamCompetitions as $teamCompetition)
          @php
            $activeCount = $teamCompetition->rosters->where('status', 'active')->count();
            $suspendedCount = $teamCompetition->rosters->where('status', 'suspended')->count();
            $releasedCount = $teamCompetition->rosters->where('status', 'released')->count();
            $totalPlayers = $teamCompetition->rosters->count();
            $initials = mb_strtoupper(mb_substr($teamCompetition->team->short_name ?: $teamCompetition->team->name, 0, 2));
            $isDeletingThisTeam = (string) $deletingTeamId === (string) $teamCompetition->id;
            $isEditingThisTeam = (string) $editingTeamId === (string) $teamCompetition->id || $isDeletingThisTeam;
            $isWithdrawn = $teamCompetition->status === 'withdrawn';
            $teamStatusLabel = match ($teamCompetition->status) {
                'approved' => 'Disetujui',
                'active' => 'Aktif',
                'withdrawn' => 'Mundur',
                default => ucfirst($teamCompetition->status),
            };
            $deleteBlockReason = $teamDeleteBlockReasons[$teamCompetition->id] ?? null;
            $hasTeamContact = filled($teamCompetition->team->manager_name)
                || filled($teamCompetition->team->contact_phone)
                || filled($teamCompetition->team->contact_email);
          @endphp

          <article
            x-show="selectedTeamId === {{ $teamCompetition->id }}"
            x-data="{ editingTeam: @js($isEditingThisTeam) }"
            @keydown.escape.window="if (!$event.defaultPrevented && editingTeam && selectedTeamId === {{ $teamCompetition->id }}) { editingTeam = false; }"
            @if($selectedTeamId !== $teamCompetition->id) x-cloak @endif
            class="overflow-hidden rounded-card border border-line bg-white"
          >
            {{-- Header tim --}}
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line-subtle p-5 sm:p-6">
              <div class="flex min-w-0 items-start gap-3.5">
                <span aria-hidden="true" class="display flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-midnight text-base text-lime">
                  @if($teamCompetition->team->logo_path)
                    <img
                      src="{{ route('internal.competitions.teams.logo', [$competition, $teamCompetition]) }}"
                      alt=""
                      width="44"
                      height="44"
                      class="size-full object-cover"
                    >
                  @else
                    {{ $initials }}
                  @endif
                </span>
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <h3 class="truncate text-lg font-semibold text-midnight sm:text-xl">{{ $teamCompetition->team->name }}</h3>
                    <span @class([
                      'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                      'bg-danger/10 text-danger' => $isWithdrawn,
                      'bg-success/10 text-success' => ! $isWithdrawn,
                    ])>
                      {{ $teamStatusLabel }}
                    </span>
                    @if($teamCompetition->seed_number)
                      <span class="num inline-flex items-center rounded-full bg-page px-2.5 py-0.5 text-xs font-semibold text-midnight">
                        Seed {{ $teamCompetition->seed_number }}
                      </span>
                    @endif
                  </div>
                  <p class="num mt-0.5 text-xs text-muted">
                    {{ $activeCount }} pemain aktif
                    @if($totalPlayers > $activeCount)
                      · {{ $totalPlayers }} total terdaftar
                    @endif
                    @if($teamCompetition->team->organization_name)
                      · {{ $teamCompetition->team->organization_name }}
                    @endif
                    @if($teamCompetition->team->city)
                      · {{ $teamCompetition->team->city }}
                    @endif
                  </p>
                  <p class="mt-1 text-xs text-muted">
                    @if($hasTeamContact)
                      @if($teamCompetition->team->manager_name)
                        Manajer: <span class="font-medium text-midnight">{{ $teamCompetition->team->manager_name }}</span>
                      @endif
                      @if($teamCompetition->team->contact_phone)
                        @if($teamCompetition->team->manager_name) · @endif
                        <span class="num">{{ $teamCompetition->team->contact_phone }}</span>
                      @endif
                      @if($teamCompetition->team->contact_email)
                        @if($teamCompetition->team->manager_name || $teamCompetition->team->contact_phone) · @endif
                        <span>{{ $teamCompetition->team->contact_email }}</span>
                      @endif
                    @else
                      Data manajer &amp; kontak belum dilengkapi.
                    @endif
                    @if(! $teamCompetition->team->logo_path)
                      · Logo belum diunggah
                    @endif
                  </p>
                </div>
              </div>

              @if($canManage)
                <div class="flex flex-wrap items-center gap-2">
                  <x-ui.button
                    variant="secondary"
                    type="button"
                    @click="editingTeam = !editingTeam"
                    x-bind:aria-expanded="editingTeam.toString()"
                    aria-controls="edit-team-panel-{{ $teamCompetition->id }}"
                    class="min-h-11 px-4 text-xs"
                  >
                    <x-ui.icon name="edit" />
                    Edit profil tim <span class="visually-hidden">{{ $teamCompetition->team->name }}</span>
                  </x-ui.button>
                  @if($isWithdrawn)
                    <x-ui.button
                      variant="secondary"
                      type="button"
                      disabled
                      title="Tim berstatus mundur. Ubah status ke Disetujui di Edit profil tim untuk menambah pemain."
                      class="min-h-11 px-4 text-xs"
                    >
                      <x-ui.icon name="user-plus" />
                      Tambah pemain <span class="visually-hidden">ke {{ $teamCompetition->team->name }}</span>
                    </x-ui.button>
                  @else
                    <x-ui.button
                      variant="secondary"
                      type="button"
                      @click="openPanel('player', {{ $teamCompetition->id }})"
                      class="min-h-11 px-4 text-xs"
                    >
                      <x-ui.icon name="user-plus" />
                      Tambah pemain <span class="visually-hidden">ke {{ $teamCompetition->team->name }}</span>
                    </x-ui.button>
                  @endif
                </div>
              @endif
            </div>

            @if($canManage)
              <section
                id="edit-team-panel-{{ $teamCompetition->id }}"
                x-show="editingTeam"
                @if(! $isEditingThisTeam) x-cloak @endif
                aria-labelledby="edit-team-heading-{{ $teamCompetition->id }}"
                class="border-b border-line-subtle bg-page p-5 sm:p-6"
              >
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <p class="label">Profil tim</p>
                    <h4 id="edit-team-heading-{{ $teamCompetition->id }}" class="mt-0.5 text-base font-semibold text-midnight">
                      Edit profil {{ $teamCompetition->team->name }}
                    </h4>
                    <p class="mt-1 text-xs text-muted">
                      Data kontak bersifat privat untuk pengelola. No. seed berlaku khusus untuk kompetisi ini.
                    </p>
                  </div>
                  <button
                    type="button"
                    @click="editingTeam = false"
                    class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line bg-white px-3.5 text-xs font-semibold text-midnight hover:bg-line-subtle"
                  >
                    <x-ui.icon name="x" />
                    Tutup <span class="visually-hidden">form edit profil tim</span>
                  </button>
                </div>

                <form
                  method="POST"
                  action="{{ route('internal.competitions.teams.update', [$competition, $teamCompetition]) }}"
                  enctype="multipart/form-data"
                  class="mt-4 space-y-4"
                >
                  @csrf
                  @method('PUT')
                  <input type="hidden" name="editing_team_id" value="{{ $teamCompetition->id }}">

                  <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="min-w-0">
                      <label for="edit-team-name-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">
                        Nama tim <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
                      </label>
                      <input
                        id="edit-team-name-{{ $teamCompetition->id }}"
                        name="team_name"
                        value="{{ $isEditingThisTeam ? old('team_name', $teamCompetition->team->name) : $teamCompetition->team->name }}"
                        maxlength="160"
                        required
                        @if($isEditingThisTeam && $errors->has('team_name')) aria-invalid="true" aria-describedby="edit-team-name-error-{{ $teamCompetition->id }}" @endif
                        class="mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted"
                      >
                      @if($isEditingThisTeam)
                        @error('team_name')<p id="edit-team-name-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0">
                      <label for="edit-team-org-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">Organisasi / klub</label>
                      <input
                        id="edit-team-org-{{ $teamCompetition->id }}"
                        name="organization_name"
                        value="{{ $isEditingThisTeam ? old('organization_name', $teamCompetition->team->organization_name) : $teamCompetition->team->organization_name }}"
                        maxlength="180"
                        placeholder="Contoh: PB Garuda Jaya"
                        @if($isEditingThisTeam && $errors->has('organization_name')) aria-invalid="true" aria-describedby="edit-team-org-error-{{ $teamCompetition->id }}" @endif
                        class="mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted"
                      >
                      @if($isEditingThisTeam)
                        @error('organization_name')<p id="edit-team-org-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0">
                      <label for="edit-team-city-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">Kota / asal</label>
                      <input
                        id="edit-team-city-{{ $teamCompetition->id }}"
                        name="city"
                        value="{{ $isEditingThisTeam ? old('city', $teamCompetition->team->city) : $teamCompetition->team->city }}"
                        maxlength="120"
                        placeholder="Contoh: Bandung"
                        @if($isEditingThisTeam && $errors->has('city')) aria-invalid="true" aria-describedby="edit-team-city-error-{{ $teamCompetition->id }}" @endif
                        class="mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted"
                      >
                      @if($isEditingThisTeam)
                        @error('city')<p id="edit-team-city-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0">
                      <label for="edit-team-manager-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">Nama manajer (privat)</label>
                      <input
                        id="edit-team-manager-{{ $teamCompetition->id }}"
                        name="manager_name"
                        value="{{ $isEditingThisTeam ? old('manager_name', $teamCompetition->team->manager_name) : $teamCompetition->team->manager_name }}"
                        maxlength="150"
                        placeholder="Contoh: Budi Santoso"
                        @if($isEditingThisTeam && $errors->has('manager_name')) aria-invalid="true" aria-describedby="edit-team-manager-error-{{ $teamCompetition->id }}" @endif
                        class="mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted"
                      >
                      @if($isEditingThisTeam)
                        @error('manager_name')<p id="edit-team-manager-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0">
                      <label for="edit-team-phone-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">Telepon / WA (privat)</label>
                      <input
                        id="edit-team-phone-{{ $teamCompetition->id }}"
                        name="contact_phone"
                        type="tel"
                        inputmode="tel"
                        value="{{ $isEditingThisTeam ? old('contact_phone', $teamCompetition->team->contact_phone) : $teamCompetition->team->contact_phone }}"
                        maxlength="30"
                        placeholder="Contoh: 08123456789"
                        @if($isEditingThisTeam && $errors->has('contact_phone')) aria-invalid="true" aria-describedby="edit-team-phone-error-{{ $teamCompetition->id }}" @endif
                        class="num mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted"
                      >
                      @if($isEditingThisTeam)
                        @error('contact_phone')<p id="edit-team-phone-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0">
                      <label for="edit-team-email-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">Email (privat)</label>
                      <input
                        id="edit-team-email-{{ $teamCompetition->id }}"
                        name="contact_email"
                        type="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        value="{{ $isEditingThisTeam ? old('contact_email', $teamCompetition->team->contact_email) : $teamCompetition->team->contact_email }}"
                        maxlength="191"
                        placeholder="manajer@tim.id"
                        @if($isEditingThisTeam && $errors->has('contact_email')) aria-invalid="true" aria-describedby="edit-team-email-error-{{ $teamCompetition->id }}" @endif
                        class="mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted"
                      >
                      @if($isEditingThisTeam)
                        @error('contact_email')<p id="edit-team-email-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0">
                      <label for="edit-team-seed-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">No. seed</label>
                      <input
                        id="edit-team-seed-{{ $teamCompetition->id }}"
                        name="seed_number"
                        type="number"
                        min="1"
                        max="65535"
                        value="{{ $isEditingThisTeam && ! $isDeletingThisTeam ? old('seed_number', $teamCompetition->seed_number) : $teamCompetition->seed_number }}"
                        placeholder="Opsional"
                        @if($isEditingThisTeam && $errors->has('seed_number')) aria-invalid="true" aria-describedby="edit-team-seed-error-{{ $teamCompetition->id }}" @endif
                        class="num mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted"
                      >
                      @if($isEditingThisTeam)
                        @error('seed_number')<p id="edit-team-seed-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0 sm:col-span-2">
                      @php
                        $currentTeamStatus = ($isEditingThisTeam && ! $isDeletingThisTeam)
                            ? old('status', $teamCompetition->status)
                            : $teamCompetition->status;
                      @endphp
                      <label for="edit-team-status-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">
                        Status kepesertaan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
                      </label>
                      <select
                        id="edit-team-status-{{ $teamCompetition->id }}"
                        name="status"
                        required
                        aria-describedby="edit-team-status-hint-{{ $teamCompetition->id }}{{ $isEditingThisTeam && $errors->has('status') ? ' edit-team-status-error-'.$teamCompetition->id : '' }}"
                        @if($isEditingThisTeam && $errors->has('status')) aria-invalid="true" @endif
                        class="mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight"
                      >
                        <option value="approved" @selected($currentTeamStatus === 'approved')>Disetujui (aktif mengikuti kompetisi)</option>
                        @if($teamCompetition->status === 'active')
                          <option value="active" @selected($currentTeamStatus === 'active')>Aktif</option>
                        @endif
                        <option value="withdrawn" @selected($currentTeamStatus === 'withdrawn')>Mundur (riwayat pertandingan tetap tersimpan)</option>
                      </select>
                      <p id="edit-team-status-hint-{{ $teamCompetition->id }}" class="mt-1 text-xs text-muted">
                        Gunakan status Mundur bila tim batal melanjutkan kompetisi namun sudah memiliki riwayat pertandingan atau DSP.
                      </p>
                      @if($isEditingThisTeam)
                        @error('status')<p id="edit-team-status-error-{{ $teamCompetition->id }}" class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>

                    <div class="min-w-0 sm:col-span-2 lg:col-span-3">
                      <div class="space-y-3 rounded-xl border border-line bg-white p-4">
                        <label for="edit-team-logo-{{ $teamCompetition->id }}" class="block text-xs font-semibold text-midnight">
                          {{ $teamCompetition->team->logo_path ? 'Ganti logo tim (opsional)' : 'Unggah logo tim (opsional)' }}
                        </label>
                        @if($teamCompetition->team->logo_path)
                          <div class="flex flex-wrap items-center gap-4">
                            <img
                              src="{{ route('internal.competitions.teams.logo', [$competition, $teamCompetition]) }}"
                              alt="Logo {{ $teamCompetition->team->name }}"
                              width="56"
                              height="56"
                              class="size-14 rounded-full border border-line object-cover"
                            >
                            <label class="inline-flex min-h-11 items-center gap-2 text-xs font-semibold text-danger">
                              <input
                                type="checkbox"
                                name="remove_logo"
                                value="1"
                                @checked($isEditingThisTeam && ! $isDeletingThisTeam && old('remove_logo'))
                                class="size-4"
                              >
                              Hapus logo saat ini
                            </label>
                          </div>
                        @else
                          <p class="text-xs text-muted">Belum ada logo tim. Anda dapat mengunggah logo susulan dari manajer di sini.</p>
                        @endif
                        <input
                          id="edit-team-logo-{{ $teamCompetition->id }}"
                          name="team_logo"
                          type="file"
                          accept="image/jpeg,image/png,image/webp"
                          aria-describedby="edit-team-logo-hint-{{ $teamCompetition->id }}{{ $isEditingThisTeam && $errors->has('team_logo') ? ' edit-team-logo-error-'.$teamCompetition->id : '' }}"
                          @if($isEditingThisTeam && $errors->has('team_logo')) aria-invalid="true" @endif
                          class="block min-h-11 w-full min-w-0 rounded-xl border border-line bg-page px-2.5 py-2 text-xs text-midnight file:mr-3 file:rounded-full file:border-0 file:bg-midnight file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-graphite"
                        >
                        <p id="edit-team-logo-hint-{{ $teamCompetition->id }}" class="text-xs text-muted">JPG, PNG, atau WebP · maks. 2 MB · maks. 4096 × 4096 px.</p>
                        @if($isEditingThisTeam)
                          @error('team_logo')<p id="edit-team-logo-error-{{ $teamCompetition->id }}" class="text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                        @endif
                      </div>
                    </div>
                  </div>

                  <div class="flex flex-wrap items-center gap-2 border-t border-line-subtle pt-4">
                    <x-ui.button type="submit" class="min-h-11 px-5 text-xs">Simpan profil tim</x-ui.button>
                    <x-ui.button variant="secondary" type="button" @click="editingTeam = false" class="min-h-11 px-4 text-xs">Batal</x-ui.button>
                  </div>
                </form>

                {{-- Hapus tim dari kompetisi --}}
                <div class="mt-5 border-t border-line pt-4">
                  @if($deleteBlockReason)
                    <div class="rounded-xl border border-line bg-white p-4">
                      <p class="text-xs font-semibold text-midnight">Hapus tim dari kompetisi tidak tersedia</p>
                      <p class="mt-1 text-xs text-muted">{{ $deleteBlockReason }}</p>
                    </div>
                  @else
                    <details @if($isDeletingThisTeam) open @endif class="rounded-xl border border-danger/30 bg-white p-4">
                      <summary class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-semibold text-danger">
                        <x-ui.icon name="trash" />
                        <span>Hapus tim dari kompetisi</span>
                      </summary>
                      <form
                        method="POST"
                        action="{{ route('internal.competitions.teams.destroy', [$competition, $teamCompetition]) }}"
                        class="mt-3 space-y-3 border-t border-line-subtle pt-3"
                      >
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="deleting_team_id" value="{{ $teamCompetition->id }}">
                        <p class="text-xs text-midnight">
                          Menghapus <strong>{{ $teamCompetition->team->name }}</strong> dari kompetisi ini akan ikut menghapus
                          @if($totalPlayers > 0)
                            <span class="num font-semibold">{{ $totalPlayers }}</span> data daftar pemain pada kompetisi ini dan penempatan grup (jika ada).
                          @else
                            penempatan grup pada kompetisi ini (jika ada).
                          @endif
                          Data master tim dan kompetisi lain tidak terpengaruh.
                        </p>
                        <label class="flex min-h-11 items-center gap-2.5 text-xs font-medium text-midnight">
                          <input type="checkbox" name="confirm_delete_team" value="1" required class="size-4">
                          <span>Saya mengonfirmasi penghapusan tim ini dari kompetisi.</span>
                        </label>
                        @if($isDeletingThisTeam)
                          @error('confirm_delete_team')<p class="text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                          @error('delete_team')<p class="text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                        @endif
                        <div>
                          <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-danger bg-white px-4 text-xs font-semibold text-danger transition-colors hover:bg-danger/10"
                          >
                            <x-ui.icon name="trash" />
                            Konfirmasi hapus tim
                          </button>
                        </div>
                      </form>
                    </details>
                  @endif
                </div>
              </section>
            @endif

            @if($teamCompetition->rosters->isEmpty())
              <div class="p-8 text-center">
                <p class="text-base font-semibold text-midnight">Belum ada pemain pada daftar pemain tim ini.</p>
                @if($isWithdrawn)
                  <p class="mt-1 text-sm text-muted">Tim berstatus mundur. Ubah status ke Disetujui di Edit profil tim bila ingin menambah pemain.</p>
                @else
                  <p class="mt-1 text-sm text-muted">Tambahkan pemain secara langsung agar tim siap disusun ke DSP pertandingan.</p>
                  @if($canManage)
                    <div class="mt-4">
                      <x-ui.button variant="secondary" type="button" @click="openPanel('player', {{ $teamCompetition->id }})" class="min-h-11 px-5 text-sm">
                        <x-ui.icon name="user-plus" />
                        Tambah pemain pertama
                      </x-ui.button>
                    </div>
                  @endif
                @endif
              </div>
            @else
              {{-- Filter pencarian pemain dalam tim terpilih --}}
              <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-subtle bg-page/60 px-5 py-3 sm:px-6">
                <search aria-label="Filter pemain {{ $teamCompetition->team->name }}" class="min-w-0 flex-1 sm:max-w-xs">
                  <label for="player-filter-{{ $teamCompetition->id }}" class="visually-hidden">Cari nama, nomor punggung, atau posisi</label>
                  <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-muted">
                      <x-ui.icon name="search" />
                    </span>
                    <input
                      id="player-filter-{{ $teamCompetition->id }}"
                      type="search"
                      x-model="playerFilter"
                      placeholder="Cari nama, no., atau posisi..."
                      class="min-h-11 w-full rounded-xl border border-line bg-white pl-10 pr-3 text-sm text-midnight placeholder:text-muted"
                    >
                  </div>
                </search>

                @if($suspendedCount > 0 || $releasedCount > 0)
                  <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status pemain">
                    <button
                      type="button"
                      @click="playerStatus = 'all'"
                      :aria-pressed="(playerStatus === 'all').toString()"
                      :class="playerStatus === 'all' ? 'bg-midnight text-white border-midnight on-dark' : 'bg-white text-midnight border-line hover:bg-page'"
                      class="inline-flex min-h-11 items-center rounded-full border px-3 text-xs font-semibold transition-colors"
                    >
                      Semua
                    </button>
                    <button
                      type="button"
                      @click="playerStatus = 'active'"
                      :aria-pressed="(playerStatus === 'active').toString()"
                      :class="playerStatus === 'active' ? 'bg-midnight text-white border-midnight on-dark' : 'bg-white text-midnight border-line hover:bg-page'"
                      class="inline-flex min-h-11 items-center rounded-full border px-3 text-xs font-semibold transition-colors"
                    >
                      Aktif
                    </button>
                    @if($suspendedCount > 0)
                      <button
                        type="button"
                        @click="playerStatus = 'suspended'"
                        :aria-pressed="(playerStatus === 'suspended').toString()"
                        :class="playerStatus === 'suspended' ? 'bg-midnight text-white border-midnight on-dark' : 'bg-white text-midnight border-line hover:bg-page'"
                        class="inline-flex min-h-11 items-center rounded-full border px-3 text-xs font-semibold transition-colors"
                      >
                        Ditangguhkan
                      </button>
                    @endif
                    @if($releasedCount > 0)
                      <button
                        type="button"
                        @click="playerStatus = 'released'"
                        :aria-pressed="(playerStatus === 'released').toString()"
                        :class="playerStatus === 'released' ? 'bg-midnight text-white border-midnight on-dark' : 'bg-white text-midnight border-line hover:bg-page'"
                        class="inline-flex min-h-11 items-center rounded-full border px-3 text-xs font-semibold transition-colors"
                      >
                        Dilepas
                      </button>
                    @endif
                  </div>
                @endif
              </div>

              {{-- Header kolom desktop --}}
              <div class="hidden border-b border-line-subtle bg-page/40 px-6 py-2.5 text-xs font-semibold uppercase tracking-wider text-muted sm:grid sm:grid-cols-[3.5rem_1fr_9rem_7.5rem_2.75rem] sm:items-center sm:gap-3">
                <span>No.</span>
                <span>Pemain</span>
                <span>Posisi</span>
                <span>Status</span>
                <span class="visually-hidden">Aksi</span>
              </div>

              <ul class="divide-y divide-line-subtle">
                @foreach($teamCompetition->rosters as $roster)
                  @php
                    $rosterStatusLabel = match ($roster->status) {
                        'active' => 'Aktif',
                        'suspended' => 'Ditangguhkan',
                        'released' => 'Dilepas',
                        default => ucfirst($roster->status),
                    };
                    $isEditingThis = (string) $editingRosterId === (string) $roster->id;
                  @endphp
                  <li
                    x-show="matchesPlayer({{ $teamCompetition->id }}, {{ $roster->id }})"
                    x-data="{ open: @js($isEditingThis) }"
                    class="px-5 py-3 text-sm transition-colors hover:bg-page/40 sm:px-6"
                  >
                    <div class="grid grid-cols-[3rem_1fr_auto] items-center gap-3 sm:grid-cols-[3.5rem_1fr_9rem_7.5rem_2.75rem]">
                      <div>
                        <span @class([
                          'num inline-flex h-8 min-w-10 items-center justify-center rounded-full px-2 text-xs font-semibold',
                          'bg-midnight text-lime' => $roster->is_captain,
                          'bg-page text-midnight' => ! $roster->is_captain,
                        ])>#{{ $roster->jersey_number }}</span>
                      </div>

                      <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                          <strong class="truncate text-midnight">{{ $roster->player->full_name }}</strong>
                          @if($roster->is_captain)
                            <span title="Kapten tim" class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-lime text-[11px] font-bold leading-none text-midnight">
                              <span aria-hidden="true">C</span>
                              <span class="visually-hidden">Kapten tim</span>
                            </span>
                          @endif
                        </div>
                        <span class="mt-0.5 block truncate text-xs text-muted sm:hidden">{{ $roster->position }}</span>
                      </div>

                      <div class="hidden truncate text-sm text-muted sm:block">{{ $roster->position }}</div>

                      <div class="flex items-center justify-end gap-2 sm:justify-start">
                        <span @class([
                          'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                          'bg-success/10 text-success' => $roster->status === 'active',
                          'bg-danger/10 text-danger' => $roster->status === 'suspended',
                          'bg-line-subtle text-muted' => $roster->status === 'released',
                        ])>
                          {{ $rosterStatusLabel }}
                        </span>
                        @if($canManage)
                          <div class="sm:hidden">
                            <x-ui.icon-button icon="edit" label="Ubah data {{ $roster->player->full_name }}" @click="open = !open" x-bind:aria-expanded="open.toString()" />
                          </div>
                        @endif
                      </div>

                      <div class="hidden justify-end sm:flex">
                        @if($canManage)
                          <x-ui.icon-button icon="edit" label="Ubah data {{ $roster->player->full_name }}" @click="open = !open" x-bind:aria-expanded="open.toString()" />
                        @endif
                      </div>
                    </div>

                    @if($canManage)
                      <form x-show="open" @if(! $isEditingThis) x-cloak @endif method="POST" action="{{ route('internal.competitions.roster.update', [$competition, $roster]) }}" enctype="multipart/form-data" class="mt-3 grid gap-3 rounded-xl border border-line-subtle bg-page p-4 sm:grid-cols-2 lg:grid-cols-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="editing_roster_id" value="{{ $roster->id }}">
                        <div>
                          <label for="jersey-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">Nomor punggung <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                          <input id="jersey-{{ $roster->id }}" name="jersey_number" value="{{ $isEditingThis ? old('jersey_number', $roster->jersey_number) : $roster->jersey_number }}" maxlength="10" required class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3">
                          @if($isEditingThis)
                            @error('jersey_number')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                          @endif
                        </div>
                        <div class="min-w-0">
                          <label for="position-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">Posisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                          @php
                            $currentPos = $isEditingThis ? old('position', $roster->position) : $roster->position;
                            $editPositions = ! empty($positions) && $currentPos && ! in_array($currentPos, $positions, true)
                                ? [$currentPos, ...$positions]
                                : $positions;
                          @endphp
                          @if(! empty($editPositions))
                            <select id="position-{{ $roster->id }}" name="position" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-xs text-midnight">
                              @foreach($editPositions as $positionOption)
                                <option value="{{ $positionOption }}" @selected($currentPos === $positionOption)>{{ $positionOption }}</option>
                              @endforeach
                            </select>
                          @else
                            <input id="position-{{ $roster->id }}" name="position" value="{{ $currentPos }}" maxlength="60" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-xs">
                          @endif
                          @if($isEditingThis)
                            @error('position')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                          @endif
                        </div>
                        <div class="min-w-0">
                          <label for="status-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">Status <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                          <select id="status-{{ $roster->id }}" name="status" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-xs text-midnight">
                            <option value="active" @selected(($isEditingThis ? old('status', $roster->status) : $roster->status) === 'active')>Aktif</option>
                            <option value="suspended" @selected(($isEditingThis ? old('status', $roster->status) : $roster->status) === 'suspended')>Ditangguhkan</option>
                            <option value="released" @selected(($isEditingThis ? old('status', $roster->status) : $roster->status) === 'released')>Dilepas</option>
                          </select>
                        </div>
                        <label class="flex min-h-11 items-center gap-2 self-end text-xs font-semibold text-midnight">
                          <input type="checkbox" name="is_captain" value="1" @checked($isEditingThis ? old('is_captain', $roster->is_captain) : $roster->is_captain) class="size-4">
                          Kapten tim
                        </label>

                        <div class="grid gap-3 border-t border-line-subtle pt-3 sm:col-span-2 sm:grid-cols-2 lg:col-span-4 lg:grid-cols-[12rem_minmax(0,1fr)_minmax(0,1fr)]">
                          <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                            <label for="nik-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">NIK (16 digit · privat)</label>
                            <input
                              id="nik-{{ $roster->id }}"
                              name="nik"
                              inputmode="numeric"
                              pattern="[0-9]{16}"
                              maxlength="16"
                              value="{{ $isEditingThis ? old('nik', $roster->nik) : $roster->nik }}"
                              placeholder="16 digit angka"
                              class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-xs"
                            >
                            @if($isEditingThis)
                              @error('nik')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                            @endif
                          </div>
                          <div class="min-w-0">
                            <label for="photo-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">{{ $roster->photo_path ? 'Ganti pas foto (opsional)' : 'Unggah pas foto' }}</label>
                            <input
                              id="photo-{{ $roster->id }}"
                              name="photo"
                              type="file"
                              accept="image/jpeg,image/png,image/webp"
                              class="mt-1 block min-h-11 w-full min-w-0 rounded-xl border border-line bg-white px-2.5 py-2 text-xs text-midnight file:mr-2 file:rounded-full file:border-0 file:bg-midnight file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-graphite"
                            >
                            @if($isEditingThis)
                              @error('photo')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                            @endif
                          </div>
                          <div class="min-w-0">
                            <label for="ktp-{{ $roster->id }}" class="block text-xs font-semibold text-midnight">{{ $roster->ktp_path ? 'Ganti foto KTP (opsional)' : 'Unggah foto KTP' }}</label>
                            <input
                              id="ktp-{{ $roster->id }}"
                              name="ktp"
                              type="file"
                              accept="image/jpeg,image/png,image/webp"
                              class="mt-1 block min-h-11 w-full min-w-0 rounded-xl border border-line bg-white px-2.5 py-2 text-xs text-midnight file:mr-2 file:rounded-full file:border-0 file:bg-midnight file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-graphite"
                            >
                            @if($isEditingThis)
                              @error('ktp')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                            @endif
                          </div>
                        </div>

                        <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                          <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Simpan perubahan</x-ui.button>
                          <x-ui.button variant="ghost" @click="open = false" class="min-h-11 px-4 text-xs text-midnight!">Batal</x-ui.button>
                        </div>
                      </form>
                    @endif
                  </li>
                @endforeach
              </ul>

              <div x-show="visiblePlayerCount({{ $teamCompetition->id }}) === 0" x-cloak class="p-8 text-center">
                <p class="text-sm font-semibold text-midnight">Tidak ada pemain yang cocok dengan filter.</p>
                <button
                  type="button"
                  @click="playerFilter = ''; playerStatus = 'all'"
                  class="mt-3 inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-page"
                >
                  Reset filter pemain
                </button>
              </div>
            @endif
          </article>
        @endforeach
      </section>
    </div>
  @endif
</div>
@endsection
