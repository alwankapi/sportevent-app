@extends('layouts.admin')
@section('content')
@php
  $statusLabels = [
      'draft' => 'Draft',
      'ready' => 'Siap',
      'published' => 'Dipublikasikan',
      'ongoing' => 'Berlangsung',
      'live' => 'Berlangsung',
      'completed' => 'Selesai',
      'finished' => 'Selesai',
      'archived' => 'Diarsipkan',
  ];
  $stageTypeLabels = [
      'league' => 'Liga',
      'group' => 'Grup',
      'knockout' => 'Knockout',
      'placement' => 'Placement',
      'final' => 'Final',
  ];
  $stageStatusLabels = [
      'pending' => 'Menunggu',
      'active' => 'Aktif',
      'completed' => 'Selesai',
  ];

  $competitionStatusLabel = $statusLabels[$competition->status] ?? ucfirst($competition->status);
  $stagesCount = $competition->stages->count();
  $groupsCount = $competition->groups->count();
  $venuesCount = $competition->competitionVenues->count();
  $totalTeamsCount = $competition->teamCompetitions->count();
  $placedTeamIds = $competition->groupTeams->pluck('team_competition_id')->unique();
  $placedTeamsCount = $placedTeamIds->count();
  $unplacedTeams = $competition->teamCompetitions->reject(fn ($tc) => $placedTeamIds->contains($tc->id))->values();
  $sortedVenues = $competition->competitionVenues->sortByDesc('is_primary')->values();

  $nextStageOrder = ((int) ($competition->stages->max('sort_order') ?? 0)) + 1;
  $nextGroupOrderByStage = $competition->stages->mapWithKeys(fn ($stage) => [
      (string) $stage->id => ((int) ($stage->groups->max('sort_order') ?? 0)) + 1,
  ])->all();

  $activeForm = (string) old('_form', '');
  $initialPanel = '';
  if ($canUpdate) {
      if ($activeForm === 'create-stage') {
          $initialPanel = 'stage';
      } elseif ($activeForm === 'create-group') {
          $initialPanel = 'group';
      } elseif ($activeForm === 'create-venue') {
          $initialPanel = 'venue';
      } elseif ($activeForm === 'create-placement') {
          $initialPanel = 'placement';
      } elseif ($activeForm === '' && $errors->any()) {
          if ($errors->hasAny(['stage_type'])) {
              $initialPanel = 'stage';
          } elseif ($errors->hasAny(['stage_id'])) {
              $initialPanel = 'group';
          } elseif ($errors->hasAny(['address', 'capacity', 'timezone', 'notes', 'is_primary'])) {
              $initialPanel = 'venue';
          } elseif ($errors->hasAny(['competition_group_id', 'team_competition_id', 'seed_number'])) {
              $initialPanel = 'placement';
          }
      }
  }

  $fieldClass = 'mt-1.5 min-h-12 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted';
  $compactFieldClass = 'mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight placeholder:text-muted';
  $labelClass = 'block text-sm font-semibold text-midnight';
  $compactLabelClass = 'block text-xs font-semibold text-midnight';
@endphp

<div
  class="space-y-6"
  x-data="{
    activePanel: @js($initialPanel),
    nextGroupOrderByStage: @js($nextGroupOrderByStage),
    openPanel(panel, preset = {}) {
      const isSameWithoutPreset = this.activePanel === panel && Object.keys(preset).length === 0;
      this.activePanel = isSameWithoutPreset ? '' : panel;
      if (!this.activePanel) return;

      this.$nextTick(() => {
        if (panel === 'group') {
          if (preset.stageId && this.$refs.groupStageSelect) {
            this.$refs.groupStageSelect.value = String(preset.stageId);
          }
          if (this.$refs.groupOrderInput && this.$refs.groupStageSelect) {
            const sid = String(this.$refs.groupStageSelect.value || '');
            this.$refs.groupOrderInput.value = String(this.nextGroupOrderByStage[sid] || 1);
          }
          this.$refs.groupNameInput?.focus({ preventScroll: true });
        } else if (panel === 'placement') {
          if (preset.groupId && this.$refs.placementGroupSelect) {
            this.$refs.placementGroupSelect.value = String(preset.groupId);
          }
          this.$refs.placementTeamSelect?.focus({ preventScroll: true });
        } else if (panel === 'stage') {
          this.$refs.stageNameInput?.focus({ preventScroll: true });
        } else if (panel === 'venue') {
          this.$refs.venueNameInput?.focus({ preventScroll: true });
        }

        this.$refs.actionPanel?.scrollIntoView({
          behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
          block: 'nearest',
        });
      });
    },
    syncNextGroupOrder(stageId) {
      if (this.$refs.groupOrderInput) {
        this.$refs.groupOrderInput.value = String(this.nextGroupOrderByStage[String(stageId)] || 1);
      }
    }
  }"
  @keydown.escape.window="if (!$event.defaultPrevented && activePanel) { activePanel = ''; }"
>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar kompetisi" :href="route('internal.competitions.index')" wire:navigate />
    <div class="flex flex-wrap gap-2">
      @if(\App\Support\CompetitionAccess::allowsEvent(auth()->user(), $competition->event_id, 'update'))
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.edit', $competition) }}" wire:navigate class="min-h-11 px-4 text-sm">Edit Kompetisi</x-ui.button>
      @endif
      <x-ui.button variant="secondary" href="{{ route('internal.competitions.matches.index', $competition) }}" wire:navigate class="min-h-11 px-4 text-sm">Jadwal &amp; Bracket →</x-ui.button>
    </div>
  </div>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }} · {{ $competitionStatusLabel }}</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-admin.competition-tabs :competition="$competition" active="structure" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  @if($competition->event->status === 'draft')
    <p class="rounded-card border border-line bg-white p-4 text-sm text-midnight">
      <strong>Event masih draft.</strong> Publikasikan event agar kompetisi bisa tampil dan menerima pendaftaran sesuai jadwal.
      @can('update', $competition->event)
        <a class="font-semibold underline" href="{{ route('internal.masters.edit', ['events', $competition->event_id]) }}" wire:navigate>Ubah Event</a>
      @endcan
    </p>
  @endif

  @if(session('competition_created') && auth()->user()->hasPermission('users.view'))
    <section class="flex flex-col gap-4 rounded-card border border-line bg-white p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="event-assignment-heading">
      <div class="min-w-0">
        <p class="label">Langkah opsional</p>
        <h2 id="event-assignment-heading" class="mt-1 text-lg font-semibold text-midnight">Penugasan event dikelola terpisah</h2>
        <p class="mt-1 text-sm text-muted">Atur akses pengelola pada halaman Penugasan Event. Penugasan berlaku untuk event, bukan per kompetisi.</p>
      </div>
      <x-ui.button variant="secondary" href="{{ route('internal.event-assignments.index') }}" wire:navigate class="shrink-0">
        Kelola Penugasan Event
      </x-ui.button>
    </section>
  @endif

  <x-form.validation-summary :errors="$errors" />

  {{-- Ringkasan angka + bar aksi cepat --}}
  <section class="overflow-hidden rounded-card border border-line bg-white" aria-label="Ringkasan struktur dan aksi cepat">
    <dl class="grid grid-cols-2 gap-px bg-line-subtle sm:grid-cols-4">
      <div class="bg-white px-5 py-4">
        <dt class="label">Tahap</dt>
        <dd class="display num mt-1.5 text-3xl text-midnight sm:text-4xl">{{ $stagesCount }}</dd>
      </div>
      <div class="bg-white px-5 py-4">
        <dt class="label">Grup</dt>
        <dd class="display num mt-1.5 text-3xl text-midnight sm:text-4xl">{{ $groupsCount }}</dd>
      </div>
      <div class="bg-white px-5 py-4">
        <dt class="label">Tim di grup</dt>
        <dd class="mt-1.5 flex items-baseline gap-1.5">
          <span class="display num text-3xl text-midnight sm:text-4xl">{{ $placedTeamsCount }}</span>
          @if($totalTeamsCount > 0)
            <span class="num text-sm font-medium text-muted">/ {{ $totalTeamsCount }} tim</span>
          @endif
        </dd>
      </div>
      <div class="bg-white px-5 py-4">
        <dt class="label">Venue</dt>
        <dd class="display num mt-1.5 text-3xl text-midnight sm:text-4xl">{{ $venuesCount }}</dd>
      </div>
    </dl>

    @if($canUpdate)
      @php
        $spanPrimaryOnMobile = $stagesCount > 0 && $groupsCount === 0;
      @endphp
      <div class="border-t border-line-subtle bg-page/50 px-5 py-3.5">
        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
          <x-ui.button
            type="button"
            @click="openPanel('stage')"
            x-bind:aria-expanded="(activePanel === 'stage').toString()"
            aria-controls="create-stage-panel"
            x-bind:class="activePanel === 'stage' ? 'ring-2 ring-midnight ring-offset-2' : ''"
            class="min-h-11 whitespace-nowrap px-4 text-sm {{ $spanPrimaryOnMobile ? 'col-span-2 sm:col-span-1' : '' }}"
          >
            <x-ui.icon name="plus" />
            Tambah tahap
          </x-ui.button>

          @if($stagesCount > 0)
            <button
              type="button"
              @click="openPanel('group')"
              x-bind:aria-expanded="(activePanel === 'group').toString()"
              aria-controls="create-group-panel"
              x-bind:class="activePanel === 'group' ? 'on-dark border-midnight bg-midnight text-white hover:bg-graphite' : 'border-line bg-white text-midnight hover:border-midnight/30 hover:bg-line-subtle'"
              class="btn-tactile inline-flex min-h-11 items-center justify-center gap-2 whitespace-nowrap rounded-full border px-4 text-sm font-semibold"
            >
              <x-ui.icon name="layers" />
              Tambah grup
            </button>
          @endif

          @if($groupsCount > 0)
            <button
              type="button"
              @click="openPanel('placement')"
              x-bind:aria-expanded="(activePanel === 'placement').toString()"
              aria-controls="create-placement-panel"
              x-bind:class="activePanel === 'placement' ? 'on-dark border-midnight bg-midnight text-white hover:bg-graphite' : 'border-line bg-white text-midnight hover:border-midnight/30 hover:bg-line-subtle'"
              class="btn-tactile inline-flex min-h-11 items-center justify-center gap-2 whitespace-nowrap rounded-full border px-4 text-sm font-semibold"
            >
              <x-ui.icon name="users" />
              Tempatkan tim
            </button>
          @endif

          <button
            type="button"
            @click="openPanel('venue')"
            x-bind:aria-expanded="(activePanel === 'venue').toString()"
            aria-controls="create-venue-panel"
            x-bind:class="activePanel === 'venue' ? 'on-dark border-midnight bg-midnight text-white hover:bg-graphite' : 'border-line bg-white text-midnight hover:border-midnight/30 hover:bg-line-subtle'"
            class="btn-tactile inline-flex min-h-11 items-center justify-center gap-2 whitespace-nowrap rounded-full border px-4 text-sm font-semibold"
          >
            <x-ui.icon name="map-pin" />
            Tambah venue
          </button>
        </div>
      </div>
    @endif
  </section>

  {{-- Panel form on-demand (hanya tampil saat diminta agar layar utama tetap bersih) --}}
  @if($canUpdate)
    <div x-ref="actionPanel" class="space-y-4">
      {{-- Panel Tambah Tahap --}}
      <section
        id="create-stage-panel"
        x-show="activePanel === 'stage'"
        @if($initialPanel !== 'stage') x-cloak @endif
        class="rounded-card border border-midnight bg-white p-5 sm:p-6"
        aria-labelledby="create-stage-heading"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="label">Tahap baru</p>
            <h2 id="create-stage-heading" class="mt-0.5 text-lg font-semibold text-midnight">Tambah tahap kompetisi</h2>
            <p class="mt-1 text-sm text-muted">Atur urutan babak seperti penyisihan grup, liga, hingga knockout atau final.</p>
          </div>
          <button
            type="button"
            @click="activePanel = ''"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
          >
            <x-ui.icon name="x" />
            Tutup <span class="visually-hidden">form tambah tahap</span>
          </button>
        </div>

        <form method="POST" action="{{ route('internal.competitions.stages.store', $competition) }}" aria-labelledby="create-stage-heading" class="mt-5 grid gap-4 sm:grid-cols-12 sm:items-end">
          @csrf
          <input type="hidden" name="_form" value="create-stage">
          <div class="sm:col-span-5">
            <label for="stage-name" class="{{ $labelClass }}">Nama tahap <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
            <input
              id="stage-name"
              x-ref="stageNameInput"
              name="name"
              value="{{ $activeForm === 'create-stage' ? old('name') : '' }}"
              maxlength="120"
              required
              placeholder="Contoh: Babak Penyisihan"
              aria-invalid="{{ $activeForm === 'create-stage' && $errors->has('name') ? 'true' : 'false' }}"
              class="{{ $fieldClass }}"
            >
            @if($activeForm === 'create-stage')
              @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            @endif
          </div>
          <div class="sm:col-span-3">
            <label for="stage-type" class="{{ $labelClass }}">Jenis tahap <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
            <select
              id="stage-type"
              name="stage_type"
              required
              aria-invalid="{{ $activeForm === 'create-stage' && $errors->has('stage_type') ? 'true' : 'false' }}"
              class="{{ $fieldClass }}"
            >
              @foreach($stageTypeLabels as $typeValue => $typeLabel)
                <option value="{{ $typeValue }}" @selected(($activeForm === 'create-stage' ? old('stage_type') : 'group') === $typeValue)>{{ $typeLabel }}</option>
              @endforeach
            </select>
            @if($activeForm === 'create-stage')
              @error('stage_type')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            @endif
          </div>
          <div class="sm:col-span-2">
            <label for="stage-order" class="{{ $labelClass }}">Urutan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
            <input
              id="stage-order"
              name="sort_order"
              type="number"
              min="1"
              max="65535"
              value="{{ $activeForm === 'create-stage' ? old('sort_order', $nextStageOrder) : $nextStageOrder }}"
              required
              aria-invalid="{{ $activeForm === 'create-stage' && $errors->has('sort_order') ? 'true' : 'false' }}"
              class="num {{ $fieldClass }}"
            >
            @if($activeForm === 'create-stage')
              @error('sort_order')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            @endif
          </div>
          <div class="sm:col-span-2">
            <x-ui.button type="submit" class="min-h-12 w-full text-sm">Simpan tahap</x-ui.button>
          </div>
        </form>
      </section>

      {{-- Panel Tambah Grup --}}
      <section
        id="create-group-panel"
        x-show="activePanel === 'group'"
        @if($initialPanel !== 'group') x-cloak @endif
        class="rounded-card border border-midnight bg-white p-5 sm:p-6"
        aria-labelledby="create-group-heading"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="label">Grup baru</p>
            <h2 id="create-group-heading" class="mt-0.5 text-lg font-semibold text-midnight">Tambah grup pada tahap</h2>
            <p class="mt-1 text-sm text-muted">Kelompokkan peserta ke dalam grup untuk pembagian jadwal dan klasemen.</p>
          </div>
          <button
            type="button"
            @click="activePanel = ''"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
          >
            <x-ui.icon name="x" />
            Tutup <span class="visually-hidden">form tambah grup</span>
          </button>
        </div>

        @if($competition->stages->isEmpty())
          <p class="mt-4 text-sm text-muted">Tambahkan minimal satu tahap terlebih dahulu sebelum membuat grup.</p>
        @else
          <form method="POST" action="{{ route('internal.competitions.groups.store', $competition) }}" aria-labelledby="create-group-heading" class="mt-5 grid gap-4 sm:grid-cols-12 sm:items-end">
            @csrf
            <input type="hidden" name="_form" value="create-group">
            <div class="sm:col-span-4">
              <label for="group-stage" class="{{ $labelClass }}">Tahap <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <select
                id="group-stage"
                x-ref="groupStageSelect"
                name="stage_id"
                required
                @change="syncNextGroupOrder($event.target.value)"
                aria-invalid="{{ $activeForm === 'create-group' && $errors->has('stage_id') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
                <option value="">Pilih tahap</option>
                @foreach($competition->stages as $stage)
                  <option value="{{ $stage->id }}" @selected($activeForm === 'create-group' && (string) old('stage_id') === (string) $stage->id)>{{ $stage->name }}</option>
                @endforeach
              </select>
              @if($activeForm === 'create-group')
                @error('stage_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div class="sm:col-span-4">
              <label for="group-name" class="{{ $labelClass }}">Nama grup <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <input
                id="group-name"
                x-ref="groupNameInput"
                name="name"
                value="{{ $activeForm === 'create-group' ? old('name') : '' }}"
                maxlength="80"
                required
                placeholder="Contoh: Grup A"
                aria-invalid="{{ $activeForm === 'create-group' && $errors->has('name') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
              @if($activeForm === 'create-group')
                @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div class="sm:col-span-2">
              <label for="group-order" class="{{ $labelClass }}">Urutan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <input
                id="group-order"
                x-ref="groupOrderInput"
                name="sort_order"
                type="number"
                min="1"
                max="65535"
                value="{{ $activeForm === 'create-group' ? old('sort_order', 1) : 1 }}"
                required
                aria-invalid="{{ $activeForm === 'create-group' && $errors->has('sort_order') ? 'true' : 'false' }}"
                class="num {{ $fieldClass }}"
              >
              @if($activeForm === 'create-group')
                @error('sort_order')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div class="sm:col-span-2">
              <x-ui.button type="submit" class="min-h-12 w-full text-sm">Simpan grup</x-ui.button>
            </div>
          </form>
        @endif
      </section>

      {{-- Panel Tempatkan Tim ke Grup --}}
      <section
        id="create-placement-panel"
        x-show="activePanel === 'placement'"
        @if($initialPanel !== 'placement') x-cloak @endif
        class="rounded-card border border-midnight bg-white p-5 sm:p-6"
        aria-labelledby="create-placement-heading"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="label">Penempatan tim</p>
            <h2 id="create-placement-heading" class="mt-0.5 text-lg font-semibold text-midnight">Tempatkan tim ke grup</h2>
            <p class="mt-1 text-sm text-muted">Pilih grup tujuan dan tim peserta terdaftar. Nomor seed bersifat opsional.</p>
          </div>
          <button
            type="button"
            @click="activePanel = ''"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
          >
            <x-ui.icon name="x" />
            Tutup <span class="visually-hidden">form penempatan tim</span>
          </button>
        </div>

        @if($competition->groups->isEmpty())
          <p class="mt-4 text-sm text-muted">Tambahkan minimal satu grup terlebih dahulu sebelum menempatkan tim.</p>
        @elseif($competition->teamCompetitions->isEmpty())
          <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line-subtle bg-page p-4">
            <p class="text-sm text-muted">Belum ada tim peserta terdaftar pada kompetisi ini.</p>
            <x-ui.button variant="secondary" href="{{ route('internal.competitions.roster.index', $competition) }}" wire:navigate class="min-h-11 px-4 text-xs">
              Buka Tim &amp; Daftar Pemain
            </x-ui.button>
          </div>
        @else
          <form method="POST" action="{{ route('internal.competitions.group-teams.store', $competition) }}" aria-labelledby="create-placement-heading" class="mt-5 grid gap-4 sm:grid-cols-12 sm:items-end">
            @csrf
            <input type="hidden" name="_form" value="create-placement">
            <div class="sm:col-span-4">
              <label for="placement-group" class="{{ $labelClass }}">Grup <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <select
                id="placement-group"
                x-ref="placementGroupSelect"
                name="competition_group_id"
                required
                aria-invalid="{{ $activeForm === 'create-placement' && $errors->has('competition_group_id') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
                <option value="">Pilih grup</option>
                @foreach($competition->groups as $group)
                  <option value="{{ $group->id }}" @selected($activeForm === 'create-placement' && (string) old('competition_group_id') === (string) $group->id)>{{ $group->stage->name }} · {{ $group->name }}</option>
                @endforeach
              </select>
              @if($activeForm === 'create-placement')
                @error('competition_group_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div class="sm:col-span-4">
              <label for="placement-team" class="{{ $labelClass }}">Tim peserta <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <select
                id="placement-team"
                x-ref="placementTeamSelect"
                name="team_competition_id"
                required
                aria-invalid="{{ $activeForm === 'create-placement' && $errors->has('team_competition_id') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
                <option value="">Pilih tim</option>
                @foreach($competition->teamCompetitions as $teamCompetition)
                  <option value="{{ $teamCompetition->id }}" @selected($activeForm === 'create-placement' && (string) old('team_competition_id') === (string) $teamCompetition->id)>{{ $teamCompetition->team->name }}</option>
                @endforeach
              </select>
              @if($activeForm === 'create-placement')
                @error('team_competition_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div class="sm:col-span-2">
              <label for="placement-seed" class="{{ $labelClass }}">Seed</label>
              <input
                id="placement-seed"
                name="seed_number"
                type="number"
                min="1"
                max="65535"
                value="{{ $activeForm === 'create-placement' ? old('seed_number') : '' }}"
                placeholder="Opsional"
                aria-invalid="{{ $activeForm === 'create-placement' && $errors->has('seed_number') ? 'true' : 'false' }}"
                class="num {{ $fieldClass }}"
              >
              @if($activeForm === 'create-placement')
                @error('seed_number')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div class="sm:col-span-2">
              <x-ui.button type="submit" class="min-h-12 w-full text-sm">Tempatkan</x-ui.button>
            </div>
          </form>
        @endif
      </section>

      {{-- Panel Tambah Venue --}}
      <section
        id="create-venue-panel"
        x-show="activePanel === 'venue'"
        @if($initialPanel !== 'venue') x-cloak @endif
        class="rounded-card border border-midnight bg-white p-5 sm:p-6"
        aria-labelledby="create-venue-heading"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="label">Lokasi pertandingan</p>
            <h2 id="create-venue-heading" class="mt-0.5 text-lg font-semibold text-midnight">Tambah venue</h2>
            <p class="mt-1 text-sm text-muted">Tambahkan lapangan atau GOR yang digunakan untuk jadwal kompetisi ini.</p>
          </div>
          <button
            type="button"
            @click="activePanel = ''"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
          >
            <x-ui.icon name="x" />
            Tutup <span class="visually-hidden">form tambah venue</span>
          </button>
        </div>

        <form method="POST" action="{{ route('internal.competitions.venues.store', $competition) }}" aria-labelledby="create-venue-heading" class="mt-5 space-y-4">
          @csrf
          <input type="hidden" name="_form" value="create-venue">
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label for="venue-name" class="{{ $labelClass }}">Nama venue <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <input
                id="venue-name"
                x-ref="venueNameInput"
                name="name"
                value="{{ $activeForm === 'create-venue' ? old('name') : '' }}"
                maxlength="150"
                required
                placeholder="Contoh: GOR Pajajaran"
                aria-invalid="{{ $activeForm === 'create-venue' && $errors->has('name') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
              @if($activeForm === 'create-venue')
                @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div>
              <label for="venue-address" class="{{ $labelClass }}">Alamat</label>
              <input
                id="venue-address"
                name="address"
                value="{{ $activeForm === 'create-venue' ? old('address') : '' }}"
                maxlength="500"
                autocomplete="street-address"
                placeholder="Jalan, kecamatan, atau kota"
                aria-invalid="{{ $activeForm === 'create-venue' && $errors->has('address') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
              @if($activeForm === 'create-venue')
                @error('address')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
          </div>

          <div class="grid gap-4 sm:grid-cols-3">
            <div>
              <label for="venue-capacity" class="{{ $labelClass }}">Kapasitas penonton</label>
              <input
                id="venue-capacity"
                name="capacity"
                type="number"
                min="0"
                value="{{ $activeForm === 'create-venue' ? old('capacity') : '' }}"
                placeholder="Opsional"
                aria-invalid="{{ $activeForm === 'create-venue' && $errors->has('capacity') ? 'true' : 'false' }}"
                class="num {{ $fieldClass }}"
              >
              @if($activeForm === 'create-venue')
                @error('capacity')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div>
              <label for="venue-timezone" class="{{ $labelClass }}">Zona waktu IANA</label>
              <input
                id="venue-timezone"
                name="timezone"
                value="{{ $activeForm === 'create-venue' ? old('timezone', $competition->event->timezone) : $competition->event->timezone }}"
                maxlength="64"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                aria-invalid="{{ $activeForm === 'create-venue' && $errors->has('timezone') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
              @if($activeForm === 'create-venue')
                @error('timezone')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
            <div>
              <label for="venue-notes" class="{{ $labelClass }}">Catatan singkat</label>
              <input
                id="venue-notes"
                name="notes"
                value="{{ $activeForm === 'create-venue' ? old('notes') : '' }}"
                maxlength="10000"
                placeholder="Mis. Lapangan indoor lantai vinyl"
                aria-invalid="{{ $activeForm === 'create-venue' && $errors->has('notes') ? 'true' : 'false' }}"
                class="{{ $fieldClass }}"
              >
              @if($activeForm === 'create-venue')
                @error('notes')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              @endif
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-subtle pt-4">
            <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
              <input type="checkbox" name="is_primary" value="1" @checked($activeForm === 'create-venue' ? old('is_primary') : $venuesCount === 0) class="dsp-checkbox size-4">
              Jadikan venue utama kompetisi
            </label>
            <x-ui.button type="submit" class="min-h-12 px-6 text-sm">Simpan venue</x-ui.button>
          </div>
        </form>
      </section>
    </div>
  @endif

  {{-- Ruang kerja utama: Struktur hierarkis (Tahap -> Grup -> Tim) di kiri, Venue di kanan --}}
  <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_23rem] xl:items-start">
    {{-- Kolom kiri: Tahap, Grup, & Penempatan Tim --}}
    <section class="min-w-0 space-y-4" aria-labelledby="stages-heading">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 id="stages-heading" class="text-lg font-semibold text-midnight">Tahap &amp; grup kompetisi</h2>
          <p class="mt-0.5 text-sm text-muted">Alur babak beserta pembagian grup dan tim peserta dalam satu tampilan berurutan.</p>
        </div>
        @if($canUpdate && $stagesCount > 0)
          <button
            type="button"
            @click="openPanel('stage')"
            class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-line bg-white px-4 text-xs font-semibold text-midnight transition-colors hover:bg-page"
          >
            <x-ui.icon name="plus" />
            Tahap baru
          </button>
        @endif
      </div>

      @if($competition->stages->isEmpty())
        <x-ui.empty-state title="Belum ada tahap kompetisi" text="Mulai dengan menambahkan tahap pertama, misalnya Babak Penyisihan atau Fase Gugur.">
          @if($canUpdate)
            <x-ui.button type="button" @click="openPanel('stage')" class="min-h-11 px-5 text-sm">
              <x-ui.icon name="plus" />
              Tambah tahap pertama
            </x-ui.button>
          @endif
        </x-ui.empty-state>
      @else
        <ol class="space-y-4">
          @foreach($competition->stages as $stage)
            @php
              $stageGroups = $stage->groups;
              $stageTeamsCount = $stageGroups->sum(fn ($g) => $g->teamPlacements->count());
              $stageEditKey = 'edit-stage-'.$stage->id;
              $isEditingStage = $activeForm === $stageEditKey;
              $stageTypeLabel = $stageTypeLabels[$stage->stage_type] ?? ucfirst($stage->stage_type);
              $stageStatusLabel = $stageStatusLabels[$stage->status] ?? ucfirst($stage->status);
              $stageOrderDisplay = str_pad((string) $stage->sort_order, 2, '0', STR_PAD_LEFT);
            @endphp

            <li
              class="overflow-hidden rounded-card border border-line bg-white"
              x-data="{ openEdit: @js($isEditingStage) }"
              @keydown.escape.window="if (!$event.defaultPrevented && openEdit) { openEdit = false; }"
            >
              {{-- Header tahap --}}
              <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div class="flex min-w-0 items-start gap-3.5">
                  <span
                    aria-hidden="true"
                    @class([
                        'display num flex size-11 shrink-0 items-center justify-center rounded-full text-base',
                        'bg-midnight text-lime' => $stage->status === 'active',
                        'bg-page text-midnight border border-line' => $stage->status !== 'active',
                    ])
                  >
                    {{ $stageOrderDisplay }}
                  </span>

                  <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                      <h3 class="text-base font-semibold text-midnight sm:text-lg">{{ $stage->name }}</h3>
                      <span class="inline-flex items-center rounded-full border border-line bg-page px-2.5 py-0.5 text-xs font-semibold text-midnight">
                        {{ $stageTypeLabel }}
                      </span>
                      <span @class([
                          'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                          'bg-lime text-midnight' => $stage->status === 'active',
                          'bg-success/10 text-success' => $stage->status === 'completed',
                          'bg-line-subtle text-muted' => $stage->status === 'pending',
                      ])>
                        {{ $stageStatusLabel }}
                      </span>
                    </div>
                    <p class="num mt-1 text-xs text-muted">
                      Urutan {{ $stage->sort_order }}
                      · {{ $stageGroups->count() }} grup
                      @if($stageTeamsCount > 0)
                        · {{ $stageTeamsCount }} tim ditempatkan
                      @endif
                    </p>
                  </div>
                </div>

                @if($canUpdate)
                  <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button
                      type="button"
                      @click="openPanel('group', { stageId: {{ $stage->id }} })"
                      class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-line bg-white px-3.5 text-xs font-semibold text-midnight transition-colors hover:bg-page"
                    >
                      <x-ui.icon name="plus" />
                      Grup <span class="visually-hidden">untuk {{ $stage->name }}</span>
                    </button>
                    <x-ui.icon-button
                      icon="edit"
                      label="Ubah tahap {{ $stage->name }}"
                      @click="openEdit = !openEdit"
                      x-bind:aria-expanded="openEdit.toString()"
                      aria-controls="stage-edit-form-{{ $stage->id }}"
                    />
                    <form method="POST" action="{{ route('internal.competitions.stages.destroy', [$competition, $stage]) }}">
                      @csrf @method('DELETE')
                      <x-ui.icon-button icon="trash" variant="danger" type="submit" label="Hapus tahap {{ $stage->name }}" />
                    </form>
                  </div>
                @endif
              </div>

              {{-- Form edit tahap inline --}}
              @if($canUpdate)
                <form
                  id="stage-edit-form-{{ $stage->id }}"
                  x-show="openEdit"
                  @if(! $isEditingStage) x-cloak @endif
                  method="POST"
                  action="{{ route('internal.competitions.stages.update', [$competition, $stage]) }}"
                  aria-label="Ubah tahap {{ $stage->name }}"
                  class="mx-5 mb-5 grid gap-3 rounded-xl border border-line-subtle bg-page p-4 sm:mx-6 sm:grid-cols-12"
                >
                  @csrf @method('PUT')
                  <input type="hidden" name="_form" value="{{ $stageEditKey }}">
                  <div class="sm:col-span-5">
                    <label for="stage-name-{{ $stage->id }}" class="{{ $compactLabelClass }}">Nama tahap <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <input
                      id="stage-name-{{ $stage->id }}"
                      name="name"
                      value="{{ $isEditingStage ? old('name', $stage->name) : $stage->name }}"
                      maxlength="120"
                      required
                      aria-invalid="{{ $isEditingStage && $errors->has('name') ? 'true' : 'false' }}"
                      class="{{ $compactFieldClass }}"
                    >
                    @if($isEditingStage)
                      @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    @endif
                  </div>
                  <div class="sm:col-span-3">
                    <label for="stage-type-{{ $stage->id }}" class="{{ $compactLabelClass }}">Jenis tahap <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <select
                      id="stage-type-{{ $stage->id }}"
                      name="stage_type"
                      required
                      aria-invalid="{{ $isEditingStage && $errors->has('stage_type') ? 'true' : 'false' }}"
                      class="{{ $compactFieldClass }}"
                    >
                      @foreach($stageTypeLabels as $typeValue => $typeLabel)
                        <option value="{{ $typeValue }}" @selected(($isEditingStage ? old('stage_type', $stage->stage_type) : $stage->stage_type) === $typeValue)>{{ $typeLabel }}</option>
                      @endforeach
                    </select>
                    @if($isEditingStage)
                      @error('stage_type')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    @endif
                  </div>
                  <div class="sm:col-span-2">
                    <label for="stage-order-{{ $stage->id }}" class="{{ $compactLabelClass }}">Urutan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <input
                      id="stage-order-{{ $stage->id }}"
                      name="sort_order"
                      type="number"
                      min="1"
                      max="65535"
                      value="{{ $isEditingStage ? old('sort_order', $stage->sort_order) : $stage->sort_order }}"
                      required
                      aria-invalid="{{ $isEditingStage && $errors->has('sort_order') ? 'true' : 'false' }}"
                      class="num {{ $compactFieldClass }}"
                    >
                    @if($isEditingStage)
                      @error('sort_order')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    @endif
                  </div>
                  <div class="sm:col-span-2">
                    <label for="stage-status-{{ $stage->id }}" class="{{ $compactLabelClass }}">Status <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <select
                      id="stage-status-{{ $stage->id }}"
                      name="status"
                      required
                      aria-invalid="{{ $isEditingStage && $errors->has('status') ? 'true' : 'false' }}"
                      class="{{ $compactFieldClass }}"
                    >
                      @foreach($stageStatusLabels as $statusValue => $statusText)
                        <option value="{{ $statusValue }}" @selected(($isEditingStage ? old('status', $stage->status) : $stage->status) === $statusValue)>{{ $statusText }}</option>
                      @endforeach
                    </select>
                    @if($isEditingStage)
                      @error('status')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    @endif
                  </div>
                  <div class="flex flex-wrap gap-2 sm:col-span-12">
                    <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Simpan perubahan</x-ui.button>
                    <button type="button" @click="openEdit = false" class="inline-flex min-h-11 items-center rounded-full px-4 text-xs font-semibold text-muted transition-colors hover:bg-white hover:text-midnight">Batal</button>
                  </div>
                </form>
              @endif

              {{-- Isi tahap: Grup & Tim di dalamnya --}}
              <div class="border-t border-line-subtle bg-page/50 px-5 py-4 sm:px-6 sm:py-5">
                @if($stageGroups->isEmpty())
                  <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <p class="text-muted">
                      @if($stage->stage_type === 'group')
                        Belum ada grup pada tahap ini. Tambahkan grup untuk membagi peserta.
                      @else
                        Tidak ada grup pada tahap {{ mb_strtolower($stageTypeLabel) }} ini.
                      @endif
                    </p>
                    @if($canUpdate && $stage->stage_type === 'group')
                      <button
                        type="button"
                        @click="openPanel('group', { stageId: {{ $stage->id }} })"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-line bg-white px-4 text-xs font-semibold text-midnight transition-colors hover:bg-line-subtle"
                      >
                        <x-ui.icon name="plus" />
                        Tambah grup
                      </button>
                    @endif
                  </div>
                @else
                  <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($stageGroups as $group)
                      @php
                        $groupEditKey = 'edit-group-'.$group->id;
                        $isEditingGroup = $activeForm === $groupEditKey;
                        $placements = $group->teamPlacements->sortBy(fn ($p) => [$p->seed_number ?? PHP_INT_MAX, $p->id])->values();
                      @endphp

                      <div
                        class="flex flex-col rounded-[22px] border border-line bg-white p-4"
                        x-data="{ openGroupEdit: @js($isEditingGroup) }"
                        @keydown.escape.window="if (!$event.defaultPrevented && openGroupEdit) { openGroupEdit = false; }"
                      >
                        <div class="flex items-start justify-between gap-2">
                          <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                              <h4 class="truncate text-sm font-semibold text-midnight">{{ $group->name }}</h4>
                              <span class="num inline-flex items-center rounded-full bg-page px-2 py-0.5 text-xs font-semibold text-midnight">{{ $placements->count() }} tim</span>
                            </div>
                            <p class="num mt-0.5 text-xs text-muted">Urutan {{ $group->sort_order }}</p>
                          </div>

                          @if($canUpdate)
                            <div class="flex shrink-0 items-center gap-1.5">
                              <x-ui.icon-button
                                icon="edit"
                                label="Ubah grup {{ $group->name }}"
                                @click="openGroupEdit = !openGroupEdit"
                                x-bind:aria-expanded="openGroupEdit.toString()"
                                aria-controls="group-edit-form-{{ $group->id }}"
                              />
                              <form method="POST" action="{{ route('internal.competitions.groups.destroy', [$competition, $group]) }}">
                                @csrf @method('DELETE')
                                <x-ui.icon-button icon="trash" variant="danger" type="submit" label="Hapus grup {{ $group->name }}" />
                              </form>
                            </div>
                          @endif
                        </div>

                        @if($canUpdate)
                          <form
                            id="group-edit-form-{{ $group->id }}"
                            x-show="openGroupEdit"
                            @if(! $isEditingGroup) x-cloak @endif
                            method="POST"
                            action="{{ route('internal.competitions.groups.update', [$competition, $group]) }}"
                            aria-label="Ubah grup {{ $group->name }}"
                            class="mt-3 grid gap-3 rounded-xl border border-line-subtle bg-page p-3.5 sm:grid-cols-3"
                          >
                            @csrf @method('PUT')
                            <input type="hidden" name="_form" value="{{ $groupEditKey }}">
                            <div class="sm:col-span-2">
                              <label for="group-name-{{ $group->id }}" class="{{ $compactLabelClass }}">Nama grup <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                              <input
                                id="group-name-{{ $group->id }}"
                                name="name"
                                value="{{ $isEditingGroup ? old('name', $group->name) : $group->name }}"
                                maxlength="80"
                                required
                                aria-invalid="{{ $isEditingGroup && $errors->has('name') ? 'true' : 'false' }}"
                                class="{{ $compactFieldClass }}"
                              >
                              @if($isEditingGroup)
                                @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                              @endif
                            </div>
                            <div>
                              <label for="group-order-{{ $group->id }}" class="{{ $compactLabelClass }}">Urutan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                              <input
                                id="group-order-{{ $group->id }}"
                                name="sort_order"
                                type="number"
                                min="1"
                                max="65535"
                                value="{{ $isEditingGroup ? old('sort_order', $group->sort_order) : $group->sort_order }}"
                                required
                                aria-invalid="{{ $isEditingGroup && $errors->has('sort_order') ? 'true' : 'false' }}"
                                class="num {{ $compactFieldClass }}"
                              >
                              @if($isEditingGroup)
                                @error('sort_order')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                              @endif
                            </div>
                            <div class="flex flex-wrap gap-2 sm:col-span-3">
                              <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Simpan</x-ui.button>
                              <button type="button" @click="openGroupEdit = false" class="inline-flex min-h-11 items-center rounded-full px-3 text-xs font-semibold text-muted hover:bg-white hover:text-midnight">Batal</button>
                            </div>
                          </form>
                        @endif

                        {{-- Daftar tim di dalam grup --}}
                        @if($placements->isEmpty())
                          <p class="mt-3 rounded-xl border border-dashed border-line bg-page/60 px-3.5 py-3 text-xs text-muted">
                            Belum ada tim di grup ini.
                          </p>
                        @else
                          <ul class="mt-3 space-y-2">
                            @foreach($placements as $placement)
                              @php
                                $placementEditKey = 'edit-placement-'.$placement->id;
                                $isEditingPlacement = $activeForm === $placementEditKey;
                              @endphp
                              <li
                                class="rounded-xl border border-line-subtle bg-page px-3 py-2 text-sm"
                                x-data="{ openPlacementEdit: @js($isEditingPlacement) }"
                                @keydown.escape.window="if (!$event.defaultPrevented && openPlacementEdit) { openPlacementEdit = false; }"
                              >
                                <div class="flex items-center justify-between gap-2">
                                  <div class="flex min-w-0 items-center gap-2">
                                    @if($placement->seed_number)
                                      <span class="num inline-flex shrink-0 items-center rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-midnight border border-line">
                                        #{{ $placement->seed_number }}
                                      </span>
                                    @endif
                                    <span class="truncate font-medium text-midnight">{{ $placement->teamCompetition->team->name }}</span>
                                  </div>

                                  @if($canUpdate)
                                    <div class="flex shrink-0 items-center gap-1">
                                      <x-ui.icon-button
                                        icon="edit"
                                        label="Ubah penempatan {{ $placement->teamCompetition->team->name }}"
                                        @click="openPlacementEdit = !openPlacementEdit"
                                        x-bind:aria-expanded="openPlacementEdit.toString()"
                                        aria-controls="placement-edit-form-{{ $placement->id }}"
                                      />
                                      <form method="POST" action="{{ route('internal.competitions.group-teams.destroy', [$competition, $placement]) }}">
                                        @csrf @method('DELETE')
                                        <x-ui.icon-button icon="trash" variant="danger" type="submit" label="Hapus penempatan {{ $placement->teamCompetition->team->name }}" />
                                      </form>
                                    </div>
                                  @endif
                                </div>

                                @if($canUpdate)
                                  <form
                                    id="placement-edit-form-{{ $placement->id }}"
                                    x-show="openPlacementEdit"
                                    @if(! $isEditingPlacement) x-cloak @endif
                                    method="POST"
                                    action="{{ route('internal.competitions.group-teams.update', [$competition, $placement]) }}"
                                    aria-label="Ubah penempatan {{ $placement->teamCompetition->team->name }}"
                                    class="mt-3 grid gap-3 rounded-xl border border-line bg-white p-3 sm:grid-cols-2"
                                  >
                                    @csrf @method('PUT')
                                    <input type="hidden" name="_form" value="{{ $placementEditKey }}">
                                    <div>
                                      <label for="placement-group-{{ $placement->id }}" class="{{ $compactLabelClass }}">Grup <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                                      <select
                                        id="placement-group-{{ $placement->id }}"
                                        name="competition_group_id"
                                        required
                                        aria-invalid="{{ $isEditingPlacement && $errors->has('competition_group_id') ? 'true' : 'false' }}"
                                        class="{{ $compactFieldClass }}"
                                      >
                                        @foreach($competition->groups as $optionGroup)
                                          <option value="{{ $optionGroup->id }}" @selected((int) ($isEditingPlacement ? old('competition_group_id', $placement->competition_group_id) : $placement->competition_group_id) === $optionGroup->id)>{{ $optionGroup->stage->name }} · {{ $optionGroup->name }}</option>
                                        @endforeach
                                      </select>
                                      @if($isEditingPlacement)
                                        @error('competition_group_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                                      @endif
                                    </div>
                                    <div>
                                      <label for="placement-seed-{{ $placement->id }}" class="{{ $compactLabelClass }}">Seed</label>
                                      <input
                                        id="placement-seed-{{ $placement->id }}"
                                        name="seed_number"
                                        type="number"
                                        min="1"
                                        max="65535"
                                        value="{{ $isEditingPlacement ? old('seed_number', $placement->seed_number) : $placement->seed_number }}"
                                        placeholder="Opsional"
                                        aria-invalid="{{ $isEditingPlacement && $errors->has('seed_number') ? 'true' : 'false' }}"
                                        class="num {{ $compactFieldClass }}"
                                      >
                                      @if($isEditingPlacement)
                                        @error('seed_number')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                                      @endif
                                    </div>
                                    <div class="flex flex-wrap gap-2 sm:col-span-2">
                                      <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Simpan</x-ui.button>
                                      <button type="button" @click="openPlacementEdit = false" class="inline-flex min-h-11 items-center rounded-full px-3 text-xs font-semibold text-muted hover:bg-page hover:text-midnight">Batal</button>
                                    </div>
                                  </form>
                                @endif
                              </li>
                            @endforeach
                          </ul>
                        @endif

                        @if($canUpdate)
                          <div class="mt-3 pt-1">
                            <button
                              type="button"
                              @click="openPanel('placement', { groupId: {{ $group->id }} })"
                              class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-full border border-dashed border-line bg-white px-3 text-xs font-semibold text-midnight transition-colors hover:border-midnight hover:bg-page"
                            >
                              <x-ui.icon name="plus" />
                              Tempatkan tim ke {{ $group->name }}
                            </button>
                          </div>
                        @endif
                      </div>
                    @endforeach
                  </div>
                @endif
              </div>
            </li>
          @endforeach
        </ol>

        @if($groupsCount > 0 && $unplacedTeams->isNotEmpty())
          <div class="flex flex-col gap-3 rounded-card border border-line bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
              <p class="label">Tim belum masuk grup</p>
              <p class="mt-1 text-sm text-midnight">
                <span class="num font-semibold">{{ $unplacedTeams->count() }} tim</span> terdaftar belum ditempatkan:
                <span class="text-muted">{{ $unplacedTeams->take(5)->pluck('team.name')->implode(', ') }}@if($unplacedTeams->count() > 5), dan {{ $unplacedTeams->count() - 5 }} lainnya @endif</span>
              </p>
            </div>
            @if($canUpdate)
              <x-ui.button variant="secondary" type="button" @click="openPanel('placement')" class="min-h-11 shrink-0 px-4 text-xs">
                <x-ui.icon name="users" />
                Tempatkan tim
              </x-ui.button>
            @endif
          </div>
        @endif
      @endif
    </section>

    {{-- Kolom kanan: Venue Pertandingan --}}
    <section class="rounded-card border border-line bg-white p-5 sm:p-6 xl:sticky xl:top-6" aria-labelledby="venues-heading">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 id="venues-heading" class="text-lg font-semibold text-midnight">Venue</h2>
          <p class="mt-0.5 text-xs text-muted">Lokasi pertandingan untuk jadwal kompetisi.</p>
        </div>
        @if($canUpdate && $venuesCount > 0)
          <button
            type="button"
            @click="openPanel('venue')"
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line bg-white px-3.5 text-xs font-semibold text-midnight transition-colors hover:bg-page"
          >
            <x-ui.icon name="plus" />
            Venue
          </button>
        @endif
      </div>

      @if($sortedVenues->isEmpty())
        <div class="mt-4 rounded-[22px] border border-dashed border-line bg-page/60 p-5 text-center">
          <p class="text-sm font-semibold text-midnight">Belum ada venue</p>
          <p class="mt-1 text-xs text-muted">Tambahkan minimal satu lokasi agar jadwal pertandingan dapat ditentukan.</p>
          @if($canUpdate)
            <div class="mt-4">
              <x-ui.button variant="secondary" type="button" @click="openPanel('venue')" class="min-h-11 px-4 text-xs">
                <x-ui.icon name="map-pin" />
                Tambah venue
              </x-ui.button>
            </div>
          @endif
        </div>
      @else
        <ul class="mt-4 space-y-3">
          @foreach($sortedVenues as $assignment)
            @php
              $venueEditKey = 'edit-venue-'.$assignment->id;
              $isEditingVenue = $activeForm === $venueEditKey;
            @endphp

            <li
              @class([
                  'rounded-[22px] border p-4 text-sm',
                  'border-midnight/30 bg-page' => $assignment->is_primary,
                  'border-line-subtle bg-white' => ! $assignment->is_primary,
              ])
              x-data="{ openVenueEdit: @js($isEditingVenue) }"
              @keydown.escape.window="if (!$event.defaultPrevented && openVenueEdit) { openVenueEdit = false; }"
            >
              <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-semibold text-midnight wrap-anywhere">{{ $assignment->venue->name }}</h3>
                    @if($assignment->is_primary)
                      <span class="inline-flex items-center rounded-full bg-lime px-2.5 py-0.5 text-xs font-semibold text-midnight">Utama</span>
                    @endif
                  </div>
                  <p class="mt-1 text-xs text-muted wrap-anywhere">
                    {{ $assignment->venue->address ?: 'Alamat belum diisi' }}
                  </p>
                  <p class="num mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted">
                    @if($assignment->venue->capacity !== null)
                      <span>Kapasitas {{ number_format($assignment->venue->capacity, 0, ',', '.') }}</span>
                    @endif
                    @if($assignment->venue->timezone)
                      @if($assignment->venue->capacity !== null)
                        <span aria-hidden="true">·</span>
                      @endif
                      <span>{{ $assignment->venue->timezone }}</span>
                    @endif
                  </p>
                  @if($assignment->venue->notes)
                    <p class="mt-2 border-t border-line-subtle pt-2 text-xs text-muted wrap-anywhere">{{ $assignment->venue->notes }}</p>
                  @endif
                </div>

                @if($canUpdate)
                  <div class="flex shrink-0 items-center gap-1.5">
                    <x-ui.icon-button
                      icon="edit"
                      label="Ubah venue {{ $assignment->venue->name }}"
                      @click="openVenueEdit = !openVenueEdit"
                      x-bind:aria-expanded="openVenueEdit.toString()"
                      aria-controls="venue-edit-form-{{ $assignment->id }}"
                    />
                    <form method="POST" action="{{ route('internal.competitions.venues.destroy', [$competition, $assignment]) }}">
                      @csrf @method('DELETE')
                      <x-ui.icon-button icon="trash" variant="danger" type="submit" label="Hapus venue {{ $assignment->venue->name }}" />
                    </form>
                  </div>
                @endif
              </div>

              @if($canUpdate)
                <form
                  id="venue-edit-form-{{ $assignment->id }}"
                  x-show="openVenueEdit"
                  @if(! $isEditingVenue) x-cloak @endif
                  method="POST"
                  action="{{ route('internal.competitions.venues.update', [$competition, $assignment]) }}"
                  aria-label="Ubah venue {{ $assignment->venue->name }}"
                  class="mt-4 space-y-3 rounded-xl border border-line bg-white p-3.5"
                >
                  @csrf @method('PUT')
                  <input type="hidden" name="_form" value="{{ $venueEditKey }}">
                  <div>
                    <label for="venue-name-{{ $assignment->id }}" class="{{ $compactLabelClass }}">Nama venue <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <input
                      id="venue-name-{{ $assignment->id }}"
                      name="name"
                      value="{{ $isEditingVenue ? old('name', $assignment->venue->name) : $assignment->venue->name }}"
                      maxlength="150"
                      required
                      aria-invalid="{{ $isEditingVenue && $errors->has('name') ? 'true' : 'false' }}"
                      class="{{ $compactFieldClass }}"
                    >
                    @if($isEditingVenue)
                      @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    @endif
                  </div>
                  <div>
                    <label for="venue-address-{{ $assignment->id }}" class="{{ $compactLabelClass }}">Alamat</label>
                    <input
                      id="venue-address-{{ $assignment->id }}"
                      name="address"
                      value="{{ $isEditingVenue ? old('address', $assignment->venue->address) : $assignment->venue->address }}"
                      maxlength="500"
                      autocomplete="street-address"
                      aria-invalid="{{ $isEditingVenue && $errors->has('address') ? 'true' : 'false' }}"
                      class="{{ $compactFieldClass }}"
                    >
                    @if($isEditingVenue)
                      @error('address')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    @endif
                  </div>
                  <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                      <label for="venue-cap-{{ $assignment->id }}" class="{{ $compactLabelClass }}">Kapasitas</label>
                      <input
                        id="venue-cap-{{ $assignment->id }}"
                        name="capacity"
                        type="number"
                        min="0"
                        value="{{ $isEditingVenue ? old('capacity', $assignment->venue->capacity) : $assignment->venue->capacity }}"
                        aria-invalid="{{ $isEditingVenue && $errors->has('capacity') ? 'true' : 'false' }}"
                        class="num {{ $compactFieldClass }}"
                      >
                      @if($isEditingVenue)
                        @error('capacity')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>
                    <div>
                      <label for="venue-tz-{{ $assignment->id }}" class="{{ $compactLabelClass }}">Zona waktu IANA</label>
                      <input
                        id="venue-tz-{{ $assignment->id }}"
                        name="timezone"
                        value="{{ $isEditingVenue ? old('timezone', $assignment->venue->timezone ?: $competition->event->timezone) : ($assignment->venue->timezone ?: $competition->event->timezone) }}"
                        maxlength="64"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        aria-invalid="{{ $isEditingVenue && $errors->has('timezone') ? 'true' : 'false' }}"
                        class="{{ $compactFieldClass }}"
                      >
                      @if($isEditingVenue)
                        @error('timezone')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                      @endif
                    </div>
                  </div>
                  <div>
                    <label for="venue-notes-{{ $assignment->id }}" class="{{ $compactLabelClass }}">Catatan</label>
                    <textarea
                      id="venue-notes-{{ $assignment->id }}"
                      name="notes"
                      rows="2"
                      maxlength="10000"
                      aria-invalid="{{ $isEditingVenue && $errors->has('notes') ? 'true' : 'false' }}"
                      class="mt-1 w-full rounded-xl border border-line bg-white p-2.5 text-sm text-midnight"
                    >{{ $isEditingVenue ? old('notes', $assignment->venue->notes) : $assignment->venue->notes }}</textarea>
                    @if($isEditingVenue)
                      @error('notes')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    @endif
                  </div>
                  <label class="flex min-h-11 items-center gap-2.5 text-xs font-semibold text-midnight">
                    <input
                      type="checkbox"
                      name="is_primary"
                      value="1"
                      @checked($isEditingVenue ? old('is_primary') : $assignment->is_primary)
                      class="dsp-checkbox size-4"
                    >
                    Jadikan venue utama
                  </label>
                  <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Simpan perubahan</x-ui.button>
                    <button type="button" @click="openVenueEdit = false" class="inline-flex min-h-11 items-center rounded-full px-3 text-xs font-semibold text-muted hover:bg-page hover:text-midnight">Batal</button>
                  </div>
                </form>
              @endif
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
</div>
@endsection
