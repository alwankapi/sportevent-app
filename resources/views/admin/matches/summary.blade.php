@extends('layouts.admin')

@section('content')
@php
  $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';
  $tzSuffix = $tz === 'Asia/Jakarta' ? ' WIB' : ' '.$tz;
  $scheduleLabel = $match->starts_at
      ? $match->starts_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix
      : 'Waktu belum ditetapkan';

  $homeDetail = $match->teamDetails->firstWhere('team_competition_id', $match->home_team_competition_id);
  $awayDetail = $match->teamDetails->firstWhere('team_competition_id', $match->away_team_competition_id);

  $teamPairs = array_values(array_filter([
      $match->home_team_competition_id ? [
          'id' => $match->home_team_competition_id,
          'side' => 'Tim Kandang',
          'name' => $match->homeTeam?->team?->name ?? 'Tim Kandang',
          'detail' => $homeDetail,
      ] : null,
      $match->away_team_competition_id ? [
          'id' => $match->away_team_competition_id,
          'side' => 'Tim Tandang',
          'name' => $match->awayTeam?->team?->name ?? 'Tim Tandang',
          'detail' => $awayDetail,
      ] : null,
  ]));

  $initialStaffRows = is_array(old('team_staff')) ? old('team_staff') : $staffRows;
  $initialOfficialRows = is_array(old('officials')) ? old('officials') : $officialRows;

  $isFinished = $match->status === 'finished' || $match->is_result_confirmed;
  $needsDsp = ! $state['match']['is_dsp_locked'] && (! $state['lineups']['home']['has_dsp'] || ! $state['lineups']['away']['has_dsp']);
  $hasGoalMismatch = $goalTotals['count'] > 0
      && ((int) ($match->home_score ?? 0) !== $goalTotals['home'] || (int) ($match->away_score ?? 0) !== $goalTotals['away']);
  $nextVersion = ((int) ($match->summaries->max('version') ?? 0)) + 1;

  $fieldClass = 'mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted';
  $labelClass = 'block text-xs font-semibold text-midnight';
  $personRowClass = 'grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2 md:grid-cols-[1.1fr_1fr_1.2fr_2.75rem]';
  $personLabelClass = 'mb-1.5 block text-xs font-semibold text-midnight md:sr-only';
  $personFieldClass = 'min-h-11 w-full min-w-0 rounded-xl border border-line bg-white px-3 text-sm text-midnight placeholder:text-muted';
  $lockedRoleClass = 'flex min-h-11 cursor-not-allowed items-center gap-2 rounded-xl bg-line-subtle px-3 py-2 text-sm font-semibold wrap-anywhere text-graphite-soft';
  $summaryClass = 'group/toggle flex min-h-11 w-fit cursor-pointer list-none items-center gap-2 rounded-full border border-line px-3 py-2 text-sm font-semibold text-midnight hover:bg-page group-open:bg-page [&::-webkit-details-marker]:hidden';
  $summaryLabelClass = 'sr-only group-open:not-sr-only group-focus-visible/toggle:not-sr-only';
@endphp

<div class="space-y-6">
  <div class="flex flex-wrap items-center gap-3 text-sm font-semibold">
    @if($canViewCompetition)
      <x-ui.icon-button icon="arrow-left" label="Kembali ke jadwal" :href="route('internal.competitions.matches.index', $match->competition)" wire:navigate />
    @elseif($hasOperatorAccess)
      <x-ui.icon-button icon="arrow-left" label="Kembali ke Konsol Operator" :href="route('internal.operator.home')" wire:navigate />
    @endif

    @if($canOperate)
      <x-ui.button variant="secondary" :href="route('internal.scores.show', $match)" wire:navigate>
        <x-ui.icon name="whistle" /> Konsol Skor
      </x-ui.button>
    @endif

    @if($canExportPdf)
      <x-ui.button variant="secondary" href="{{ route('internal.scores.summary.export', $match) }}" class="ml-auto min-h-11 px-4 text-sm">
        <x-ui.icon name="file-text" />
        <span>{{ $latestFinal ? 'Unduh PDF Final (v'.$latestFinal->version.')' : 'Unduh PDF Draft Match Summary' }}</span>
      </x-ui.button>
    @endif
  </div>

  <div>
    <p class="label">{{ $match->competition->event->name }} · {{ $match->competition->name }} · {{ $match->competition->sport->name }}</p>
    <h1 class="display mt-1 text-4xl text-midnight sm:text-5xl">{{ $title }}</h1>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  {{-- Ringkasan Pertandingan & Status Match Summary --}}
  <section class="on-dark rounded-[28px] bg-midnight p-5 text-white sm:p-7" aria-label="Ringkasan pertandingan">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2.5">
        <x-match.status-badge :status="$match->status" />
        @if($latestFinal)
          <span class="inline-flex items-center rounded-full bg-lime px-3 py-1 text-xs font-bold uppercase tracking-wider text-midnight">
            Final · v{{ $latestFinal->version }}
          </span>
        @else
          <span class="inline-flex items-center rounded-full border border-white/25 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white">
            Status Laporan: Draft
          </span>
        @endif
        <span class="text-xs text-on-dark-muted">
          {{ $match->stage?->name }}{{ $match->group ? ' · '.$match->group->name : '' }}
          @if($match->match_number) · NP <span class="num text-white">{{ $match->match_number }}</span>@endif
        </span>
      </div>

      <span class="num text-xs text-on-dark-muted">
        {{ $scheduleLabel }} · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}
      </span>
    </div>

    <div class="mt-6 grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2 text-center wrap-anywhere sm:gap-4">
      <div>
        <p class="label">Tim Kandang</p>
        <h2 class="mt-1 text-base font-semibold text-white sm:text-xl">{{ $match->homeTeam?->team?->name ?? 'TBA' }}</h2>
      </div>

      <div>
        <p class="display num text-5xl text-white sm:text-7xl">
          {{ $match->home_score === null || $match->away_score === null ? 'VS' : $match->home_score.' – '.$match->away_score }}
        </p>
        @if($match->hasPenaltyShootout())
          <p class="num mt-2 inline-flex rounded-full bg-graphite px-3 py-1 text-xs font-bold text-lime">
            PK {{ $match->home_penalty_score }} – {{ $match->away_penalty_score }}
          </p>
        @endif
      </div>

      <div>
        <p class="label">Tim Tandang</p>
        <h2 class="mt-1 text-base font-semibold text-white sm:text-xl">{{ $match->awayTeam?->team?->name ?? 'TBA' }}</h2>
      </div>
    </div>

    <div class="mt-5 grid grid-cols-2 gap-3 border-t border-white/15 pt-4 text-xs sm:grid-cols-4">
      <div class="rounded-xl bg-graphite p-3">
        <p class="text-on-dark-muted">Babak 1</p>
        <p class="num mt-1 text-sm font-bold text-white">{{ ($snapshot['periods'][0][0] ?? '') !== '' ? $snapshot['periods'][0][0].' – '.$snapshot['periods'][0][1] : '–' }}</p>
      </div>
      <div class="rounded-xl bg-graphite p-3">
        <p class="text-on-dark-muted">Babak 2</p>
        <p class="num mt-1 text-sm font-bold text-white">{{ ($snapshot['periods'][1][0] ?? '') !== '' ? $snapshot['periods'][1][0].' – '.$snapshot['periods'][1][1] : '–' }}</p>
      </div>
      <div class="rounded-xl bg-graphite p-3">
        <p class="text-on-dark-muted">DSP Terisi</p>
        <p class="num mt-1 text-sm font-bold text-white">
          {{ count($snapshot['teams'][0]['players'] ?? []) }} / {{ count($snapshot['teams'][1]['players'] ?? []) }} pemain
        </p>
      </div>
      <div class="rounded-xl bg-graphite p-3">
        <p class="text-on-dark-muted">Kejadian Sah</p>
        <p class="num mt-1 text-sm font-bold text-white">{{ $match->events->whereNull('voided_at')->count() }} kejadian</p>
      </div>
    </div>
  </section>

  @if($hasGoalMismatch)
    <div role="alert" class="rounded-card border border-danger/40 bg-danger/10 p-5 text-sm text-danger">
      <p class="font-semibold">Skor akhir tidak cocok dengan total gol sah</p>
      <p class="mt-1">
        Skor pertandingan tercatat <strong class="num">{{ $match->home_score }}–{{ $match->away_score }}</strong>, sedangkan total gol sah pada kejadian tercatat <strong class="num">{{ $goalTotals['home'] }}–{{ $goalTotals['away'] }}</strong>.
        Sinkronkan kejadian gol atau koreksi hasil resmi sebelum memfinalkan / merevisi Match Summary.
      </p>
    </div>
  @endif

  <nav aria-label="Langkah Match Summary" class="flex flex-wrap items-center gap-3 text-sm">
    @if($isFinished)
      <x-ui.button variant="secondary" href="#metadata-heading">
        <x-ui.icon name="clipboard-check" /> Periksa data pertandingan
      </x-ui.button>
      <x-ui.button variant="secondary" href="#events-review-heading">
        <x-ui.icon name="list-ordered" /> Periksa kejadian
      </x-ui.button>
      <x-ui.button href="#summary-lifecycle-heading">{{ $canFinalize && ! $latestFinal && ! $hasGoalMismatch ? 'Lanjut ke finalisasi' : 'Lihat status laporan' }}</x-ui.button>
    @else
      <p class="w-full text-muted">
        @if($needsDsp)
          Susunan Pemain (DSP) kedua tim harus tersimpan sebelum operator memulai babak pertama.
        @elseif($canOperate)
          Gunakan Input Match Summary untuk mengatur babak, mencatat kejadian, dan mengunci skor akhir.
        @else
          Operator mencatat kejadian selama pertandingan. Periksa laporan setelah hasil dikunci.
        @endif
      </p>
    @endif
    @if($canViewDsp)
      <x-ui.button variant="{{ $needsDsp ? 'primary' : 'secondary' }}" href="{{ route('internal.competitions.matches.lineup', $match) }}" wire:navigate>Susunan Pemain (DSP)</x-ui.button>
    @endif
    @if($canOperate && ! $match->is_result_confirmed)
      <x-ui.button variant="{{ $needsDsp || $isFinished ? 'secondary' : 'primary' }}" href="{{ route('internal.scores.operator', $match) }}" wire:navigate>Input Match Summary</x-ui.button>
    @endif
  </nav>

  {{-- Form Metadata, Warna Jersey, Staf Tim, & Perangkat Pertandingan --}}
  <section class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="metadata-heading">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line-subtle pb-4">
      <div>
        <h2 id="metadata-heading" tabindex="-1" class="scroll-mt-24 text-lg font-semibold text-midnight">Data pertandingan</h2>
        <p class="mt-1 text-sm text-muted">{{ $canManageMetadata ? 'Isi data yang tersedia. Buka bagian yang diperlukan, lalu simpan semua perubahan sebelum pindah halaman.' : 'Buka tiap bagian untuk memeriksa data. Hubungi admin jika ada yang perlu diperbaiki.' }}</p>
      </div>

      @can('update', $match->competition->event)
        <x-ui.button variant="secondary" href="{{ route('internal.events.settings.index', $match->competition->event) }}#logo-match-summary" wire:navigate>
          <x-ui.icon name="settings" />
          Atur logo PDF event
        </x-ui.button>
      @endcan

      @if(! $canManageMetadata)
        <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-page px-3.5 py-1.5 text-xs font-semibold text-muted">
          <x-ui.icon name="lock" />
          <span>{{ $latestFinal ? 'Terkunci (Final)' : 'Mode Baca Saja' }}</span>
        </span>
      @endif
    </div>

    <svg aria-hidden="true" width="0" height="0" class="absolute">
      <defs>
        @foreach(['tactics', 'briefcase', 'whistle', 'flag', 'arrow-left-right', 'clipboard-check', 'shield-check', 'users', 'camera', 'clock', 'user-check'] as $icon)
          <x-ui.icon :name="$icon" id="role-{{ $icon }}" class="size-full!" />
        @endforeach
      </defs>
    </svg>

    <form
      method="POST"
      action="{{ route('internal.scores.summary.metadata.update', $match) }}"
      class="mt-5 space-y-6"
      x-data="{
        staffRows: @js($initialStaffRows).map(row => ({ ...row, locked: @js(array_column($staffRows, 'role')).includes(row.role) })),
        officialRows: @js($initialOfficialRows).map(row => ({ ...row, locked: @js(array_column($officialRows, 'role')).includes(row.role) })),
        roleIcon(role) {
          const label = role.trim().toLowerCase();
          if (/asisten wasit|assistant referee/.test(label)) return 'flag';
          if (/penilai wasit|referee assessor/.test(label)) return 'clipboard-check';
          if (/wasit cadangan|fourth official/.test(label)) return 'arrow-left-right';
          if (/wasit|referee/.test(label)) return 'whistle';
          if (/pelatih|coach/.test(label)) return 'tactics';
          if (/mana[gj]er/.test(label)) return 'briefcase';
          if (/match comm|pengawas pertandingan/.test(label)) return 'shield-check';
          if (/coordinat|koordinator/.test(label)) return 'users';
          if (/media|fotografer/.test(label)) return 'camera';
          if (/pencatat waktu|timekeeper/.test(label)) return 'clock';
          return 'user-check';
        },
        addStaffRow(defaultTeamId) {
          this.staffRows.push({ team_competition_id: defaultTeamId, role: '', name: '' });
        },
        removeStaffRow(idx) {
          this.staffRows.splice(idx, 1);
        },
        addOfficialRow() {
          this.officialRows.push({ role: '', name: '', organization: '' });
        },
        removeOfficialRow(idx) {
          this.officialRows.splice(idx, 1);
        }
      }"
    >
      @csrf
      @method('PUT')

      <fieldset @disabled(! $canManageMetadata) class="flex min-w-0 flex-wrap gap-2 disabled:opacity-90">
        {{-- Info dasar pertandingan --}}
        <div class="mb-1 w-full border-b border-line-subtle pb-4">
          <h3 class="text-sm font-semibold text-midnight">Informasi Umum Pertandingan</h3>
          <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
              <label for="field-match_number" class="{{ $labelClass }}">Nomor Pertandingan (NP)</label>
              <input
                id="field-match_number"
                type="text"
                name="match_number"
                maxlength="40"
                placeholder="Mis. 80 atau RR-105"
                value="{{ old('match_number', $match->match_number) }}"
                class="num {{ $fieldClass }}"
              >
            </div>
            <div>
              <label for="field-weather" class="{{ $labelClass }}">Cuaca</label>
              <input
                id="field-weather"
                type="text"
                name="weather"
                maxlength="60"
                placeholder="Mis. Cerah / Hujan Ringan"
                value="{{ old('weather', $match->weather) }}"
                class="{{ $fieldClass }}"
              >
            </div>
            <div>
              <label for="field-temperature_c" class="{{ $labelClass }}">Temperatur (°C)</label>
              <input
                id="field-temperature_c"
                type="number"
                step="0.1"
                min="-50"
                max="80"
                name="temperature_c"
                placeholder="Mis. 29"
                value="{{ old('temperature_c', $match->temperature_c !== null ? rtrim(rtrim((string) $match->temperature_c, '0'), '.') : '') }}"
                class="num {{ $fieldClass }}"
              >
            </div>
            <div>
              <label for="field-attendance" class="{{ $labelClass }}">Jumlah Penonton</label>
              <input
                id="field-attendance"
                type="number"
                min="0"
                max="1000000"
                name="attendance"
                placeholder="Mis. 250"
                value="{{ old('attendance', $match->attendance) }}"
                class="num {{ $fieldClass }}"
              >
            </div>
          </div>
        </div>

        {{-- Warna Jersey Tim --}}
        @if($teamPairs !== [])
          <details class="group min-w-0 open:w-full" @if($errors->has('team_details') || $errors->has('team_details.*')) open @endif>
            <summary class="{{ $summaryClass }}" title="Warna seragam kedua tim">
              <x-ui.icon name="shirt" />
              <span class="{{ $summaryLabelClass }}">Warna seragam kedua tim</span>
              <x-ui.icon name="chevron-down" class="group-open:rotate-180" />
            </summary>
            <div class="mt-3 grid gap-4 lg:grid-cols-2">
              @foreach($teamPairs as $teamIdx => $teamPair)
                @php
                  $oldDetail = is_array(old('team_details')) ? collect(old('team_details'))->firstWhere('team_competition_id', $teamPair['id']) : null;
                @endphp
                <div class="rounded-[22px] border border-line-subtle bg-page/60 p-4">
                  <p class="label">{{ $teamPair['side'] }}</p>
                  <p class="mt-0.5 text-sm font-semibold text-midnight">{{ $teamPair['name'] }}</p>
                  <input type="hidden" name="team_details[{{ $teamIdx }}][team_competition_id]" value="{{ $teamPair['id'] }}">

                  <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div>
                      <label for="field-team_details-{{ $teamIdx }}-shirt_color" class="{{ $labelClass }}">Baju</label>
                      <input
                        id="field-team_details-{{ $teamIdx }}-shirt_color"
                        type="text"
                        name="team_details[{{ $teamIdx }}][shirt_color]"
                        maxlength="60"
                        placeholder="Mis. Merah"
                        value="{{ $oldDetail['shirt_color'] ?? $teamPair['detail']?->shirt_color }}"
                        class="{{ $fieldClass }}"
                      >
                    </div>
                    <div>
                      <label for="field-team_details-{{ $teamIdx }}-shorts_color" class="{{ $labelClass }}">Celana</label>
                      <input
                        id="field-team_details-{{ $teamIdx }}-shorts_color"
                        type="text"
                        name="team_details[{{ $teamIdx }}][shorts_color]"
                        maxlength="60"
                        placeholder="Mis. Putih"
                        value="{{ $oldDetail['shorts_color'] ?? $teamPair['detail']?->shorts_color }}"
                        class="{{ $fieldClass }}"
                      >
                    </div>
                    <div>
                      <label for="field-team_details-{{ $teamIdx }}-socks_color" class="{{ $labelClass }}">Kaus Kaki</label>
                      <input
                        id="field-team_details-{{ $teamIdx }}-socks_color"
                        type="text"
                        name="team_details[{{ $teamIdx }}][socks_color]"
                        maxlength="60"
                        placeholder="Mis. Merah"
                        value="{{ $oldDetail['socks_color'] ?? $teamPair['detail']?->socks_color }}"
                        class="{{ $fieldClass }}"
                      >
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </details>
        @endif

        {{-- Staf / Official Tim --}}
        @if($teamPairs !== [])
          <details class="group min-w-0 open:w-full" @if($errors->has('team_staff') || $errors->has('team_staff.*')) open @endif>
            <summary class="{{ $summaryClass }}" title="Pelatih, manajer, dan ofisial tim">
              <x-ui.icon name="users" class="size-5" />
              <span class="{{ $summaryLabelClass }}">Pelatih, manajer, dan ofisial tim</span>
              <x-ui.icon name="chevron-down" class="group-open:rotate-180" />
            </summary>
            <p class="my-3 text-sm text-muted">PDF menampilkan dua staf per tim, dengan prioritas pelatih kepala dan manajer.</p>
            <div class="hidden md:block" aria-hidden="true">
              <div class="{{ $personRowClass }} pb-2 text-xs font-semibold text-muted">
                <span>Jabatan</span>
                <span>Tim</span>
                <span>Nama lengkap</span>
              </div>
            </div>
            <div class="divide-y divide-line-subtle border-y border-line-subtle">
              <template x-for="(staff, idx) in staffRows" :key="'staff-' + idx">
                <div class="{{ $personRowClass }} py-4 md:py-2">
                  <template x-if="staff.locked">
                    <div class="{{ $lockedRoleClass }}">
                      <svg aria-hidden="true" class="size-4 shrink-0 text-muted">
                        <use :href="'#role-' + roleIcon(staff.role)" />
                      </svg>
                      <span class="sr-only">Jabatan terkunci:</span>
                      <span x-text="staff.role"></span>
                      <input type="hidden" :name="'team_staff[' + idx + '][role]'" :value="staff.role">
                    </div>
                  </template>
                  <template x-if="!staff.locked">
                    <label class="min-w-0">
                      <span class="{{ $personLabelClass }}">Jabatan</span>
                      <input type="text" maxlength="80" placeholder="Mis. Asisten pelatih"
                        :id="'field-team_staff-' + idx + '-role'"
                        :name="'team_staff[' + idx + '][role]'" x-model="staff.role"
                        :required="!!staff.name?.trim()" class="{{ $personFieldClass }}">
                    </label>
                  </template>
                  <label class="col-span-full min-w-0 md:col-span-1">
                    <span class="{{ $personLabelClass }}">Tim</span>
                    <select :name="'team_staff[' + idx + '][team_competition_id]'" x-model="staff.team_competition_id" class="{{ $personFieldClass }}">
                      @foreach($teamPairs as $pair)
                        <option value="{{ $pair['id'] }}">{{ $pair['name'] }} · {{ $pair['side'] }}</option>
                      @endforeach
                    </select>
                  </label>

                  <label class="col-span-full min-w-0 md:col-span-1">
                    <span class="{{ $personLabelClass }}">Nama lengkap</span>
                    <input type="text" maxlength="160" placeholder="Nama staf"
                      :id="'field-team_staff-' + idx + '-name'"
                      :name="'team_staff[' + idx + '][name]'" x-model="staff.name"
                      class="{{ $personFieldClass }}">
                  </label>
                  @if($canManageMetadata)
                    <x-ui.icon-button icon="trash" label="Hapus staf" variant="danger"
                      class="col-start-2 row-start-1 self-end md:col-start-4 md:self-center"
                      x-bind:aria-label="'Hapus staf: ' + (staff.name || staff.role || 'baris ' + (idx + 1))"
                      x-show="staffRows.length > 1" @click="removeStaffRow(idx)" />
                  @endif
                </div>
              </template>
            </div>
            @if($canManageMetadata)
              <x-ui.button variant="secondary" class="my-3" @click="addStaffRow({{ $teamPairs[0]['id'] }})">
                <x-ui.icon name="plus" />
                Tambah Staf Tim
              </x-ui.button>
            @endif
          </details>
        @endif

        {{-- Perangkat Pertandingan --}}
        <details class="group min-w-0 open:w-full" @if($errors->has('officials') || $errors->has('officials.*')) open @endif>
          <summary class="{{ $summaryClass }}" title="Wasit dan perangkat pertandingan">
            <x-ui.icon name="flag" />
            <span class="{{ $summaryLabelClass }}">Wasit dan perangkat pertandingan</span>
            <x-ui.icon name="chevron-down" class="group-open:rotate-180" />
          </summary>
          <p class="my-3 text-sm text-muted">PDF menampilkan hingga delapan perangkat. Tugas tambahan mengisi posisi yang masih kosong.</p>
          <div class="hidden md:block" aria-hidden="true">
            <div class="{{ $personRowClass }} pb-2 text-xs font-semibold text-muted">
              <span>Tugas</span>
              <span>Nama perangkat</span>
              <span>Asal organisasi</span>
            </div>
          </div>
          <div class="divide-y divide-line-subtle border-y border-line-subtle">
            <template x-for="(official, idx) in officialRows" :key="'official-' + idx">
              <div class="{{ $personRowClass }} py-4 md:py-2">
                <template x-if="official.locked">
                  <div class="{{ $lockedRoleClass }}">
                    <svg aria-hidden="true" class="size-4 shrink-0 text-muted">
                      <use :href="'#role-' + roleIcon(official.role)" />
                    </svg>
                    <span class="sr-only">Tugas terkunci:</span>
                    <span x-text="official.role"></span>
                    <input type="hidden" :name="'officials[' + idx + '][role]'" :value="official.role">
                  </div>
                </template>
                <template x-if="!official.locked">
                  <label class="min-w-0">
                    <span class="{{ $personLabelClass }}">Tugas</span>
                    <input type="text" maxlength="80" placeholder="Mis. Pencatat waktu"
                      :id="'field-officials-' + idx + '-role'"
                      :name="'officials[' + idx + '][role]'" x-model="official.role"
                      :required="!!official.name?.trim() || !!official.organization?.trim()" class="{{ $personFieldClass }}">
                  </label>
                </template>

                <label class="col-span-full min-w-0 md:col-span-1">
                  <span class="{{ $personLabelClass }}">Nama perangkat</span>
                  <input type="text" maxlength="160" placeholder="Nama lengkap"
                    :id="'field-officials-' + idx + '-name'"
                    :name="'officials[' + idx + '][name]'" x-model="official.name"
                    :required="!!official.organization?.trim()" class="{{ $personFieldClass }}">
                </label>
                <label class="col-span-full min-w-0 md:col-span-1">
                  <span class="{{ $personLabelClass }}">Asal organisasi</span>
                  <input type="text" maxlength="160" placeholder="Mis. Askot PSSI Bandung"
                    :id="'field-officials-' + idx + '-organization'"
                    :name="'officials[' + idx + '][organization]'" x-model="official.organization"
                    class="{{ $personFieldClass }}">
                </label>
                @if($canManageMetadata)
                  <x-ui.icon-button icon="trash" label="Hapus perangkat" variant="danger"
                    class="col-start-2 row-start-1 self-end md:col-start-4 md:self-center"
                    x-bind:aria-label="'Hapus perangkat: ' + (official.name || official.role || 'baris ' + (idx + 1))"
                    x-show="officialRows.length > 1" @click="removeOfficialRow(idx)" />
                @endif
              </div>
            </template>
          </div>
          @if($canManageMetadata)
            <x-ui.button variant="secondary" class="my-3" @click="addOfficialRow()">
              <x-ui.icon name="plus" />
              Tambah Perangkat
            </x-ui.button>
          @endif
        </details>
      </fieldset>

      @if($canManageMetadata)
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-subtle pt-4">
          <p class="text-xs text-muted">
            @if($latestFinal)
              Setelah menyimpan data, buat revisi resmi di bawah untuk menerbitkan versi {{ $nextVersion }}.
            @else
              Data yang disimpan akan masuk ke PDF draf berikutnya.
            @endif
          </p>
          <x-ui.button type="submit" class="min-h-12 px-6 text-sm font-bold">
            Simpan Metadata Pertandingan
          </x-ui.button>
        </div>
      @endif
    </form>
  </section>

  {{-- Panel Finalisasi & Revisi Match Summary --}}
  <section class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="summary-lifecycle-heading">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line-subtle pb-4">
      <div>
        <p class="label">Status laporan resmi</p>
        <h2 id="summary-lifecycle-heading" tabindex="-1" class="scroll-mt-24 mt-1 text-lg font-semibold text-midnight">Finalisasi &amp; Revisi Match Summary</h2>
        <p class="mt-1 text-xs text-muted">
          Finalisasi mengunci laporan resmi. Perbaikan setelah finalisasi akan disimpan sebagai versi baru.
        </p>
      </div>
    </div>

    <div class="mt-5 space-y-5">
      @if(! $isFinished)
        <div class="rounded-[22px] border border-line bg-page p-4 text-sm text-midnight">
          <p class="font-semibold">Pertandingan belum berstatus selesai</p>
          <p class="mt-1 text-xs text-muted">
            Match Summary baru dapat difinalkan setelah operator menyelesaikan pertandingan dan mengonfirmasi skor akhir.
          </p>
          @if($canOperate)
            <div class="mt-3 flex flex-wrap gap-2">
              <x-ui.button variant="secondary" href="{{ route('internal.scores.operator', $match) }}" wire:navigate class="min-h-11 px-4 text-xs">
                Buka Input Match Summary (Live)
              </x-ui.button>
              <form method="POST" action="{{ route('internal.scores.summary.draft', $match) }}">
                @csrf
                <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Perbarui draf</x-ui.button>
              </form>
            </div>
          @endif
        </div>
      @elseif($latestFinal === null)
        <div class="rounded-[22px] border border-line bg-page p-5">
          <p class="text-sm font-semibold text-midnight">{{ $hasGoalMismatch ? 'Perbaiki selisih skor sebelum finalisasi' : 'Periksa draf laporan' }}</p>
          <p class="mt-1 text-xs text-muted">
            Pertandingan telah selesai. Periksa susunan pemain, metadata, dan daftar kejadian di bawah sebelum memfinalkan dokumen PDF resmi.
          </p>

          @if($canFinalize)
            <div class="mt-4 flex flex-wrap gap-3">
              <form method="POST" action="{{ route('internal.scores.summary.draft', $match) }}">
                @csrf
                <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-sm">Segarkan Draft</x-ui.button>
              </form>
              <form method="POST" action="{{ route('internal.scores.summary.finalize', $match) }}">
                @csrf
                <x-ui.button type="submit" :disabled="$hasGoalMismatch" class="min-h-12 px-6 text-sm font-bold">
                  <x-ui.icon name="clipboard-check" />
                  <span>Finalkan Match Summary (v{{ $nextVersion }})</span>
                </x-ui.button>
              </form>
            </div>
          @else
            <p class="mt-3 text-xs font-semibold text-muted">
              Minta admin yang berwenang untuk memfinalkan laporan ini.
            </p>
          @endif
        </div>
      @else
        <div class="rounded-[22px] border border-success/30 bg-success/10 p-5">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p class="text-sm font-semibold text-success">
                Match Summary Resmi Terkunci · Versi {{ $latestFinal->version }}
              </p>
              <p class="num mt-1 text-xs text-midnight">
                Difinalkan pada {{ $latestFinal->finalized_at?->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix ?? '-' }}
                @if($latestFinal->finalizedBy) oleh {{ $latestFinal->finalizedBy->name }} @endif
              </p>
            </div>
            @if($canExportPdf)
              <x-ui.button variant="secondary" href="{{ route('internal.scores.summary.export', $match) }}" class="min-h-11 px-4 text-xs">
                <x-ui.icon name="file-text" />
                <span>Unduh PDF Final v{{ $latestFinal->version }}</span>
              </x-ui.button>
            @endif
          </div>
        </div>

        @if($canFinalize)
          <form method="POST" action="{{ route('internal.scores.summary.revise', $match) }}" class="space-y-4 rounded-[22px] border border-line bg-page p-5">
            @csrf
            <div>
              <h3 class="text-sm font-semibold text-midnight">Buat Revisi Resmi (Menjadi Versi {{ $nextVersion }})</h3>
              <p class="mt-1 text-xs text-muted">
                Versi {{ $latestFinal->version }} tetap tersimpan utuh sebagai arsip audit. Revisi membentuk versi {{ $nextVersion }} dari metadata, kejadian, dan skor terkini.
              </p>
            </div>

            <label class="block text-xs font-semibold text-midnight">
              Alasan revisi <span aria-hidden="true" class="text-danger">*</span>
              <textarea
                name="reason"
                rows="3"
                required
                minlength="5"
                maxlength="2000"
                placeholder="Contoh: Koreksi nama asisten wasit dan pencetak gol ke-2 sesuai berita acara resmi."
                class="mt-1.5 w-full rounded-xl border border-line bg-white p-3 text-sm text-midnight"
              >{{ old('reason') }}</textarea>
            </label>

            <x-ui.button type="submit" :disabled="$hasGoalMismatch" class="min-h-11 px-5 text-sm font-bold">
              Simpan Revisi sebagai Versi {{ $nextVersion }}
            </x-ui.button>
          </form>
        @endif
      @endif
    </div>
  </section>

  {{-- Audit Kejadian & Riwayat Versi --}}
  <div class="grid gap-6 xl:grid-cols-2">
    <section class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="events-review-heading">
      <h2 id="events-review-heading" tabindex="-1" class="scroll-mt-24 text-lg font-semibold text-midnight">Daftar Kejadian &amp; Pembatalan</h2>
      <p class="mt-1 text-xs text-muted">Menampilkan kejadian sah maupun yang telah dibatalkan beserta alasan audit.</p>

      @if($match->events->isEmpty())
        <div class="mt-4">
          <x-ui.empty-state title="Belum ada kejadian tercatat" text="Gol, kartu, dan pergantian yang dicatat operator tampil di sini." />
        </div>
      @else
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($match->events->sortBy([['period_number', 'asc'], ['clock_minute', 'asc'], ['stoppage_minute', 'asc'], ['id', 'asc']]) as $event)
            <li class="py-3 text-sm">
              <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                  <p @class(['font-semibold text-midnight', 'line-through text-muted' => $event->voided_at !== null])>
                    <span class="num">
                      @if(($event->event_data['is_halftime'] ?? false) === true)
                        HT
                      @elseif($event->clock_minute !== null)
                        {{ $event->clock_minute }}{{ $event->stoppage_minute ? '+'.$event->stoppage_minute : '' }}'
                      @else
                        –
                      @endif
                    </span>
                    · {{ match ($event->event_type) {
                      'goal' => ($event->event_data['own_goal'] ?? false) ? 'Gol bunuh diri' : 'Gol',
                      'yellow_card' => ($event->event_data['second_yellow'] ?? false) ? 'Kartu kuning kedua (merah)' : 'Kartu kuning',
                      'red_card' => 'Kartu merah',
                      'substitution' => 'Pergantian',
                      default => ucfirst(str_replace('_', ' ', $event->event_type)),
                    } }}
                    · {{ $event->teamCompetition?->team?->name }}
                  </p>
                  <p @class(['mt-0.5 text-xs text-muted', 'line-through' => $event->voided_at !== null])>
                    {{ $event->competitionRoster?->player?->full_name ?? 'Pemain' }}
                    @if($event->relatedRoster?->player)
                      → {{ $event->relatedRoster->player->full_name }}
                    @endif
                  </p>
                  @if($event->voided_at !== null)
                    <p class="mt-1 text-xs font-semibold text-danger">
                      Dibatalkan: {{ $event->void_reason }} ({{ $event->voidedBy?->name ?? 'Petugas' }})
                    </p>
                  @endif
                </div>

                @if($event->voided_at === null && $canVoidEvents)
                  <details class="text-right">
                    <summary class="inline-flex min-h-9 cursor-pointer items-center rounded-full border border-line px-3 text-xs font-semibold text-danger hover:bg-danger/10">
                      Batalkan
                    </summary>
                    <form method="POST" action="{{ route('internal.scores.summary.events.void', [$match, $event]) }}" class="mt-2 flex flex-wrap items-center gap-2 text-left">
                      @csrf
                      <input type="text" name="void_reason" required minlength="3" maxlength="1000" placeholder="Alasan pembatalan" class="min-h-10 rounded-xl border border-line bg-white px-3 text-xs text-midnight">
                      <button type="submit" class="min-h-10 rounded-full bg-danger px-3.5 text-xs font-bold text-white">Konfirmasi</button>
                    </form>
                  </details>
                @endif
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="versions-history-heading">
      <h2 id="versions-history-heading" class="text-lg font-semibold text-midnight">Riwayat Versi Match Summary</h2>
      <p class="mt-1 text-xs text-muted">Setiap finalisasi dan revisi menyimpan snapshot terpisah yang tidak menimpa versi lama.</p>

      @if($match->summaries->isEmpty())
        <div class="mt-4">
          <x-ui.empty-state title="Belum ada versi tersimpan" text="Draft otomatis dibentuk saat pertandingan diselesaikan, atau Anda dapat menekan Segarkan Draft." />
        </div>
      @else
        <ol class="mt-4 space-y-3">
          @foreach($match->summaries as $summaryVersion)
            <li @class([
              'rounded-[22px] border p-4 text-sm',
              'border-midnight/30 bg-page' => $summaryVersion->status === 'final',
              'border-line-subtle bg-white' => $summaryVersion->status !== 'final',
            ])>
              <div class="flex flex-wrap items-center justify-between gap-2">
                <strong class="num text-midnight">Versi {{ $summaryVersion->version }}</strong>
                <span @class([
                  'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold uppercase',
                  'bg-lime text-midnight' => $summaryVersion->status === 'final',
                  'bg-line-subtle text-muted' => $summaryVersion->status !== 'final',
                ])>
                  {{ $summaryVersion->status }}
                </span>
              </div>
              <p class="num mt-1.5 text-xs text-muted">
                Skor snapshot: {{ $summaryVersion->snapshot['home_score'] ?? '-' }} – {{ $summaryVersion->snapshot['away_score'] ?? '-' }}
                @if($summaryVersion->finalized_at)
                  · {{ $summaryVersion->finalized_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix }}
                @endif
                @if($summaryVersion->finalizedBy)
                  · {{ $summaryVersion->finalizedBy->name }}
                @endif
              </p>
              @if(! empty($summaryVersion->snapshot['revision_reason']))
                <p class="mt-2 rounded-xl border border-line-subtle bg-white px-3 py-2 text-xs text-midnight">
                  <strong>Alasan revisi:</strong> {{ $summaryVersion->snapshot['revision_reason'] }}
                </p>
              @endif
            </li>
          @endforeach
        </ol>
      @endif
    </section>
  </div>
</div>
@endsection
