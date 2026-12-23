@extends('layouts.admin')
@section('content')
@php
  $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';
  $tzSuffix = $tz === 'Asia/Jakarta' ? ' WIB' : ' '.$tz;
  $scheduleLabel = $match->starts_at
      ? $match->starts_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix
      : 'Jadwal belum ditetapkan';
  $venueLabel = $match->venue?->venue?->name ?: 'Venue belum ditetapkan';
  $stageParts = array_values(array_filter([
      $match->stage?->name,
      $match->group?->name,
      $match->round_name,
  ]));
  $stageLabel = $stageParts !== [] ? implode(' · ', $stageParts) : 'Pertandingan Kompetisi';
  $showLiveOrFinalScore = $match->home_score !== null
      && $match->away_score !== null
      && ($match->is_result_confirmed || in_array($match->status, ['live', 'break', 'finished', 'suspended'], true));

  $teamSlots = [
      'home' => [
          'roleLabel' => 'Tim Kandang',
          'teamId' => $match->home_team_competition_id,
          'teamCompetition' => $match->homeTeam,
          'visual' => $teamVisuals['home'] ?? ['name' => $match->homeTeam?->team?->name ?? 'Tim Kandang', 'initials' => 'TK', 'logo' => null],
      ],
      'away' => [
          'roleLabel' => 'Tim Tandang',
          'teamId' => $match->away_team_competition_id,
          'teamCompetition' => $match->awayTeam,
          'visual' => $teamVisuals['away'] ?? ['name' => $match->awayTeam?->team?->name ?? 'Tim Tandang', 'initials' => 'TT', 'logo' => null],
      ],
  ];
  $activeTeam = old('team_competition_id', session('dsp_team_id'));
  $showAway = $match->awayTeam && (! $match->homeTeam || (string) $activeTeam === (string) $match->away_team_competition_id);
  $hasAnyAssignedTeam = (bool) ($match->homeTeam || $match->awayTeam);
@endphp

<div class="dsp-workspace space-y-4">
  {{-- Navigasi Kontekstual --}}
  <div class="flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Navigasi kembali" class="flex items-center gap-2">
      @if($hasOperatorAccess ?? false)
        <x-ui.icon-button icon="arrow-left" label="Kembali ke Konsol Operator" :href="route('internal.operator.home')" wire:navigate />
      @endif
      @if($canViewCompetition ?? false)
        <x-ui.icon-button :icon="($hasOperatorAccess ?? false) ? 'calendar' : 'arrow-left'" label="Kembali ke jadwal" :href="route('internal.competitions.matches.index', $match->competition)" wire:navigate />
      @endif
    </nav>

    @if($canScoreConsole ?? false)
      <div class="flex flex-wrap gap-2">
        @if($match->competition->sport->code !== 'volleyball' && $match->competition->sport->scoring_model !== 'set_based')
          <x-ui.button href="{{ route('internal.scores.operator', $match) }}" wire:navigate>Lanjut ke Match Summary</x-ui.button>
        @endif
        <x-ui.button variant="secondary" href="{{ route('internal.scores.show', $match) }}" wire:navigate class="min-h-11 px-4 text-sm">
          <x-ui.icon name="clipboard-check" />
          <span>Konsol Skor</span>
        </x-ui.button>
      </div>
    @endif
  </div>

  {{-- Judul Halaman --}}
  <div>
    <p class="label">{{ $match->competition->event->name }} · {{ $match->competition->name }} · {{ $match->competition->sport->name }}</p>
    <h1 id="dsp-page-title" class="display mt-1 text-balance text-4xl text-midnight sm:text-5xl">{{ $title }}</h1>
  </div>

  {{-- Feedback Sukses & Validasi Error --}}
  @if(session('status'))
    <div role="status" class="flex items-center gap-3 rounded-card border border-success/30 bg-success/10 px-5 py-4 text-sm font-semibold text-success">
      <x-ui.icon name="clipboard-check" class="size-5" />
      <span>{{ session('status') }}</span>
    </div>
  @endif

  @if($errors->any())
    <div data-form-errors role="alert" tabindex="-1" class="rounded-card border-2 border-danger bg-white p-5">
      <p class="text-sm font-bold text-danger">Periksa kembali susunan pemain sebelum menyimpan:</p>
      <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-midnight">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Panel Konteks Pertandingan & Ringkasan Kesiapan DSP --}}
  <section class="on-dark rounded-[28px] bg-midnight p-4 text-white sm:p-5" aria-labelledby="match-overview-heading">
    <h2 id="match-overview-heading" class="visually-hidden">Ringkasan pertandingan dan kesiapan DSP</h2>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2.5">
        <x-match.status-badge :status="$match->status" />
        <span class="text-xs font-medium text-on-dark-muted">
          {{ $stageLabel }}@if($match->match_number) · <span class="num font-semibold text-white">#{{ $match->match_number }}</span>@endif
        </span>
      </div>

      @if($match->is_result_confirmed)
        <span class="inline-flex items-center gap-1.5 rounded-full bg-graphite px-3.5 py-1.5 text-xs font-semibold text-on-dark-muted">
          <x-ui.icon name="lock" class="size-3.5" />
          <span>Hasil Dikunci · DSP Terkunci</span>
        </span>
      @elseif($canManage)
        <span class="inline-flex items-center gap-1.5 rounded-full bg-lime px-3.5 py-1.5 text-xs font-bold text-midnight">
          <x-ui.icon name="user-check" class="size-3.5" />
          <span>Siap Dikelola</span>
        </span>
      @else
        <span class="inline-flex items-center gap-1.5 rounded-full bg-graphite px-3.5 py-1.5 text-xs font-semibold text-on-dark-muted">
          <x-ui.icon name="eye" class="size-3.5" />
          <span>Mode Baca Saja</span>
        </span>
      @endif
    </div>

    <fieldset id="dsp-teams" class="mt-4 grid min-w-0 scroll-mt-40 grid-cols-2 gap-2 sm:grid-cols-[1fr_auto_1fr] sm:gap-4">
      <legend class="visually-hidden">Pilih tim untuk melihat susunan pemain</legend>
      @foreach($teamSlots as $slotKey => $slot)
        @php
          $slotTeam = $slot['teamCompetition'];
          $slotTeamId = $slot['teamId'];
          $slotLineup = $slotTeamId ? $lineups->firstWhere('team_competition_id', $slotTeamId) : null;
          $slotSavedCount = $slotLineup?->players?->count() ?? 0;
          $slotStarterCount = $slotLineup ? $slotLineup->players->where('is_starter', true)->count() : 0;
          $slotBenchCount = max(0, $slotSavedCount - $slotStarterCount);
        @endphp

        @if($slotKey === 'away')
          <div class="col-span-2 row-start-2 flex items-center justify-center sm:col-span-1 sm:row-auto">
            @if($showLiveOrFinalScore)
              <p class="display num text-4xl text-white sm:text-5xl">{{ $match->home_score }} – {{ $match->away_score }}</p>
            @else
              <span class="display hidden text-2xl text-on-dark-muted sm:block">VS</span>
            @endif
          </div>
        @endif

        @if($slotTeam)
          <label class="flex min-w-0 cursor-pointer items-center gap-2 rounded-2xl border border-white/20 bg-graphite p-3 hover:border-lime has-checked:border-lime has-checked:bg-graphite-soft has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-white sm:gap-3">
            <input type="radio" name="dsp_team" value="{{ $slotKey }}" aria-controls="team-dsp-{{ $slotTeamId }}"
                   @checked($slotKey === 'away' ? $showAway : ! $showAway) class="size-4 shrink-0 accent-lime">
            <x-match.team-logo :team="$slot['visual']" :size="40" :centered="false" class="hidden sm:flex" />
            <span class="min-w-0">
              <span class="label block">{{ $slot['roleLabel'] }}</span>
              <span class="block wrap-anywhere font-semibold text-white">{{ $slotTeam->team->name }}</span>
              <span class="num block text-xs text-on-dark-muted" data-dsp-header-summary="{{ $slotTeamId }}">
                @if($slotLineup)
                  Versi {{ $slotLineup->version }} · {{ $slotSavedCount }} pemain ({{ $slotStarterCount }} inti · {{ $slotBenchCount }} cadangan)
                @else
                  Belum ada DSP
                @endif
              </span>
            </span>
          </label>
        @else
          <p class="self-center p-2 text-sm text-on-dark-muted">{{ $slot['roleLabel'] }} belum ditetapkan</p>
        @endif
      @endforeach
    </fieldset>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-white/15 pt-3 text-xs text-on-dark-muted">
      <div class="flex flex-wrap items-center gap-4">
        <span class="num inline-flex items-center gap-1.5">
          <x-ui.icon name="calendar" class="size-4 text-lime" />
          <span>{{ $scheduleLabel }}</span>
        </span>
        <span class="inline-flex items-center gap-1.5">
          <x-ui.icon name="map-pin" class="size-4 text-lime" />
          <span>{{ $venueLabel }}</span>
        </span>
      </div>
      @if($match->ruleSet)
        <span class="num">Regulasi aktif: v{{ $match->ruleSet->version }}</span>
      @endif
    </div>
  </section>

  {{-- Area Utama DSP Per Tim --}}
  @if(! $hasAnyAssignedTeam)
    <x-ui.empty-state
      class="border border-line"
      title="Tim peserta pertandingan belum ditetapkan"
      text="Susunan pemain (DSP) baru dapat diatur setelah tim kandang atau tim tandang masuk ke slot pertandingan ini."
    />
  @else
    <div>
      @foreach($teamSlots as $slotKey => $slot)
        @php
          $teamId = $slot['teamId'];
          $teamCompetition = $slot['teamCompetition'];
        @endphp
        @if($teamCompetition)
          @php
            $lineup = $lineups->firstWhere('team_competition_id', $teamId);
            $restoreInput = (string) old('team_competition_id') === (string) $teamId;
            $rosters = $teamCompetition->rosters;
            $oldPlayers = $restoreInput ? collect(old('players', [])) : collect();

            $initialSelectedCount = 0;
            $initialStarterCount = 0;
            foreach ($rosters as $rosterItem) {
                $savedItem = $lineup?->players->firstWhere('competition_roster_id', $rosterItem->id);
                $oldItem = $restoreInput ? $oldPlayers->firstWhere('competition_roster_id', $rosterItem->id) : null;
                $itemSelected = $restoreInput ? (bool) ($oldItem['selected'] ?? false) : ($savedItem !== null);
                $itemStarter = $restoreInput
                    ? (bool) ($oldItem['is_starter'] ?? false)
                    : (bool) ($savedItem?->is_starter ?? $rosterItem->is_starter);
                if ($itemSelected) {
                    $initialSelectedCount++;
                    if ($itemStarter) {
                        $initialStarterCount++;
                    }
                }
            }
            if (! $canManage && $lineup) {
                $initialSelectedCount = $lineup->players->count();
                $initialStarterCount = $lineup->players->where('is_starter', true)->count();
            }
            $initialBenchCount = max(0, $initialSelectedCount - $initialStarterCount);

            $lineupStatusLabel = match ($lineup?->status) {
                'submitted', 'confirmed', 'final' => 'Tersimpan',
                'draft' => 'Draf snapshot',
                default => $lineup ? ucfirst($lineup->status) : null,
            };
            $nextVersion = ($lineup?->version ?? 0) + 1;
          @endphp

          <section
            id="team-dsp-{{ $teamId }}"
            data-side="{{ $slotKey }}"
            data-dsp-panel="{{ $teamId }}"
            data-next-version="{{ $nextVersion }}"
            class="rounded-card border border-line bg-white p-3 sm:p-5"
            aria-labelledby="lineup-{{ $teamId }}"
          >
            {{-- Header Kartu Tim --}}
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div class="flex min-w-0 items-center gap-3.5">
                <x-match.team-logo :team="$slot['visual']" :size="48" :centered="false" />
                <div class="min-w-0">
                  <p class="label">{{ $slot['roleLabel'] }}</p>
                  <h2 id="lineup-{{ $teamId }}" class="mt-0.5 text-balance break-words text-lg font-semibold text-midnight sm:text-xl">
                    {{ $teamCompetition->team->name }}
                  </h2>
                  <p class="mt-0.5 text-xs text-muted">
                    Manajer: <span class="font-medium text-midnight">{{ $teamCompetition->team->manager_name ?: 'Belum ditetapkan' }}</span>
                  </p>
                </div>
              </div>

              @if($lineup)
                <div class="text-left sm:text-right">
                  <span class="num inline-flex items-center gap-1.5 rounded-full bg-lime px-3 py-1 text-xs font-bold text-midnight">
                    Versi {{ $lineup->version }} · {{ $lineupStatusLabel }}
                  </span>
                  @if($lineup->updated_at)
                    <p class="num mt-1 text-xs text-muted">
                      {{ $lineup->updated_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix }}{{ $lineup->updatedBy ? ' · '.$lineup->updatedBy->name : '' }}
                    </p>
                  @endif
                </div>
              @else
                <span class="inline-flex items-center rounded-full bg-line-subtle px-3 py-1 text-xs font-semibold text-midnight">
                  Belum ada DSP
                </span>
              @endif
            </div>

            {{-- Tombol Ekspor Dokumen Resmi --}}
            @if($canExportPdf ?? false)
              @php
                $pdfUrl = route('internal.competitions.matches.lineup.export', [$match, 'team_competition_id' => $teamId]);
              @endphp
              <div x-data="{ preview: false }" class="mt-4 border-t border-line-subtle pt-4">
                <x-ui.button variant="secondary" :href="$pdfUrl" aria-haspopup="dialog"
                             aria-label="PDF DSP {{ $teamCompetition->team->name }}"
                             x-on:click.prevent="$refs.pdfDialog.showModal(); preview = true">
                  <x-ui.icon name="file-text" />
                  <span>PDF DSP</span>
                </x-ui.button>
                <dialog x-ref="pdfDialog" aria-labelledby="pdf-title-{{ $teamId }}" closedby="any"
                        x-on:close="preview = false"
                        class="m-auto max-h-[95dvh] w-full max-w-5xl overscroll-contain rounded-card border border-line bg-white p-0 text-midnight backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-midnight/70">
                  <div class="flex flex-wrap items-center gap-3 border-b border-line p-4">
                    <h2 id="pdf-title-{{ $teamId }}" class="mr-auto text-lg font-semibold wrap-anywhere">PDF DSP · {{ $teamCompetition->team->name }}</h2>
                    <x-ui.button :href="$pdfUrl" download>Unduh PDF</x-ui.button>
                    <x-ui.button variant="secondary" autofocus x-on:click="$refs.pdfDialog.close()">Tutup</x-ui.button>
                  </div>
                  <template x-if="preview">
                    <object data="{{ $pdfUrl }}" type="application/pdf" aria-label="Pratinjau DSP {{ $teamCompetition->team->name }}"
                            class="block h-[75dvh] w-full bg-page">
                      <p class="p-6 text-center text-sm">Pratinjau tidak tersedia. <a href="{{ $pdfUrl }}" target="_blank" rel="noopener" class="underline">Buka PDF di tab baru</a></p>
                    </object>
                  </template>
                </dialog>
              </div>
            @endif

            {{-- Ringkasan Metrik Susunan Pemain --}}
            <div class="mt-3 grid grid-cols-2 gap-2 rounded-2xl bg-page p-2 sm:grid-cols-4">
              <div class="flex flex-wrap items-center justify-between gap-1 px-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Pemain aktif</p>
                <p class="display num mt-1 text-2xl text-midnight">{{ $rosters->count() }}</p>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-1 px-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Dipilih</p>
                <p class="display num mt-1 text-2xl text-midnight" data-dsp-count="selected">{{ $initialSelectedCount }}</p>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-1 px-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Inti</p>
                <p class="display num mt-1 text-2xl text-midnight" data-dsp-count="starter">{{ $initialStarterCount }}</p>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-1 px-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Cadangan</p>
                <p class="display num mt-1 text-2xl text-midnight" data-dsp-count="bench">{{ $initialBenchCount }}</p>
              </div>
            </div>

            {{-- Mode Baca Saja / Terkunci vs Mode Kelola --}}
            @if(! $canManage)
              <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-line bg-page p-3.5 text-sm text-midnight">
                <x-ui.icon :name="$match->is_result_confirmed ? 'lock' : 'eye'" class="mt-0.5 size-4 text-muted" />
                <p>{{ $match->is_result_confirmed ? 'DSP terkunci karena hasil pertandingan sudah dikonfirmasi.' : 'DSP hanya dapat dilihat. Anda tidak memiliki izin mengubah DSP.' }}</p>
              </div>

              @if($lineup && $lineup->players->isNotEmpty())
                @php
                  $sortedSnapshot = $lineup->players->sort(function ($a, $b) {
                      $starterCmp = ((int) $b->is_starter) <=> ((int) $a->is_starter);
                      if ($starterCmp !== 0) {
                          return $starterCmp;
                      }
                      $seqCmp = ($a->sequence_number ?? PHP_INT_MAX) <=> ($b->sequence_number ?? PHP_INT_MAX);
                      if ($seqCmp !== 0) {
                          return $seqCmp;
                      }
                      return strnatcasecmp((string) $a->jersey_number_snapshot, (string) $b->jersey_number_snapshot);
                  })->values();
                  $snapshotStarters = $sortedSnapshot->where('is_starter', true)->values();
                  $snapshotBench = $sortedSnapshot->where('is_starter', false)->values();
                @endphp

                <div class="mt-5 space-y-5">
                  @foreach([
                    ['heading' => 'Pemain Inti', 'badgeClass' => 'bg-lime text-midnight', 'badgeText' => 'Inti', 'items' => $snapshotStarters],
                    ['heading' => 'Pemain Cadangan', 'badgeClass' => 'bg-line-subtle text-midnight', 'badgeText' => 'Cadangan', 'items' => $snapshotBench],
                  ] as $groupBlock)
                    <div>
                      <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-midnight">{{ $groupBlock['heading'] }}</h3>
                        <span class="num text-xs font-semibold text-muted">{{ $groupBlock['items']->count() }} pemain</span>
                      </div>

                      @if($groupBlock['items']->isEmpty())
                        <p class="mt-2 rounded-xl border border-line-subtle bg-page px-4 py-3 text-xs text-muted">
                          Tidak ada {{ strtolower($groupBlock['heading']) }} tercatat pada snapshot ini.
                        </p>
                      @else
                        <ul class="mt-2 divide-y divide-line-subtle overflow-hidden rounded-2xl border border-line bg-white">
                          @foreach($groupBlock['items'] as $snapPlayer)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                              <div class="flex min-w-0 items-center gap-3">
                                <span class="num flex size-9 shrink-0 items-center justify-center rounded-xl bg-midnight text-xs font-bold text-lime">
                                  #{{ $snapPlayer->jersey_number_snapshot ?? '-' }}
                                </span>
                                <div class="min-w-0">
                                  <p class="break-words font-semibold text-midnight">
                                    {{ $snapPlayer->full_name_snapshot }}
                                    @if($snapPlayer->is_captain || $snapPlayer->lineup_role === 'captain')
                                      <span class="ml-1 inline-flex items-center rounded-full bg-midnight px-2 py-0.5 text-[10px] font-bold text-lime">Kapten</span>
                                    @endif
                                  </p>
                                  <p class="mt-0.5 text-xs text-muted">
                                    {{ $snapPlayer->position_snapshot ?: 'Posisi belum ditetapkan' }}
                                    @if($snapPlayer->sequence_number)
                                      · <span class="num">Urutan #{{ $snapPlayer->sequence_number }}</span>
                                    @endif
                                  </p>
                                </div>
                              </div>
                              <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-bold {{ $groupBlock['badgeClass'] }}">
                                {{ $groupBlock['badgeText'] }}
                              </span>
                            </li>
                          @endforeach
                        </ul>
                      @endif
                    </div>
                  @endforeach
                </div>
              @else
                <div class="mt-5">
                  <x-ui.empty-state
                    class="border border-line-subtle bg-page p-8"
                    title="Belum ada DSP tersimpan"
                    text="Belum ada snapshot susunan pemain yang disimpan untuk tim ini pada pertandingan ini."
                  />
                </div>
              @endif
            @else
              {{-- Mode Kelola DSP --}}
              @if($rosters->isEmpty())
                <div class="mt-5">
                  <x-ui.empty-state
                    class="border border-line-subtle bg-page p-8"
                    title="Belum ada daftar pemain aktif"
                    text="Tambahkan atau setujui daftar pemain tim pada kompetisi ini terlebih dahulu sebelum mengatur DSP."
                  >
                    @if($canViewCompetition ?? false)
                      <x-ui.button variant="secondary" href="{{ route('internal.competitions.roster.index', $match->competition) }}" wire:navigate class="min-h-11 px-5 text-sm">
                        Kelola Tim &amp; Daftar Pemain
                      </x-ui.button>
                    @endif
                  </x-ui.empty-state>
                </div>
              @else
                {{-- Pencarian & Filter Cepat Daftar Pemain --}}
                <search aria-label="Filter daftar pemain {{ $teamCompetition->team->name }}" class="mt-4 grid items-center gap-2 md:grid-cols-[1fr_auto]">
                  <div class="relative">
                    <label for="dsp-search-{{ $teamId }}" class="visually-hidden">Cari pemain di {{ $teamCompetition->team->name }}</label>
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-muted">
                      <x-ui.icon name="search" />
                    </span>
                    <input
                      id="dsp-search-{{ $teamId }}"
                      type="search"
                      data-dsp-search
                      autocorrect="off"
                      autocapitalize="none"
                      spellcheck="false"
                      placeholder="Cari nama pemain, nomor punggung, atau posisi…"
                      class="min-h-11 w-full rounded-xl border border-line bg-page pl-10 pr-4 text-sm text-midnight placeholder:text-muted focus:bg-white"
                    >
                  </div>

                  <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status pilihan pemain">
                    @foreach([
                      'all' => 'Semua',
                      'selected' => 'Masuk DSP',
                      'starter' => 'Inti',
                      'bench' => 'Cadangan',
                    ] as $filterKey => $filterLabel)
                      <button
                        type="button"
                        data-dsp-filter="{{ $filterKey }}"
                        aria-pressed="{{ $filterKey === 'all' ? 'true' : 'false' }}"
                        class="dsp-filter-pill min-h-11 rounded-full border px-3.5 text-xs font-semibold"
                      >
                        {{ $filterLabel }}
                      </button>
                    @endforeach
                  </div>
                </search>

                <form
                  data-dsp-form
                  aria-labelledby="lineup-{{ $teamId }}"
                  method="POST"
                  action="{{ route('internal.competitions.matches.lineup.store', $match) }}"
                  class="mt-4 space-y-4"
                >
                  @csrf
                  <input type="hidden" name="team_competition_id" value="{{ $teamId }}">

                  {{-- Bilah Aksi Massal --}}
                  <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-line-subtle bg-page p-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                      <x-ui.button variant="secondary" type="button" class="min-h-11 px-4 text-xs sm:text-sm" onclick="const players = [...this.form.querySelectorAll('[data-lineup-select]:not(:disabled)')]; const selectAll = !players.every(input => input.checked); players.forEach(input => input.checked = selectAll)">Pilih semua</x-ui.button>
                      <button
                        type="button"
                        data-dsp-autoseq
                        class="btn-tactile inline-flex min-h-11 items-center gap-1.5 rounded-full border border-line bg-white px-3.5 text-xs font-semibold text-midnight hover:border-midnight/30 hover:bg-line-subtle"
                      >
                        <x-ui.icon name="list-ordered" class="size-3.5" />
                        <span>Isi urutan otomatis</span>
                      </button>
                    </div>
                    <button
                      type="button"
                      data-dsp-clear
                      class="btn-tactile inline-flex min-h-11 items-center gap-1.5 rounded-full px-3 text-xs font-semibold text-muted hover:bg-white hover:text-midnight"
                    >
                      <x-ui.icon name="rotate-ccw" class="size-3.5" />
                      <span>Reset pilihan</span>
                    </button>
                  </div>

                  {{-- State Kosong Saat Filter Tidak Cocok --}}
                  <div data-dsp-filter-empty hidden class="rounded-2xl border border-line-subtle bg-page p-6 text-center">
                    <p class="text-sm font-semibold text-midnight">Tidak ada pemain yang cocok dengan filter saat ini.</p>
                    <p class="mt-1 text-xs text-muted">Ubah kata kunci pencarian atau tampilkan kembali seluruh daftar pemain.</p>
                    <button
                      type="button"
                      data-dsp-reset-filter
                      class="mt-3 inline-flex min-h-11 items-center justify-center rounded-full border border-line bg-white px-4 text-xs font-semibold text-midnight hover:bg-line-subtle"
                    >
                      Tampilkan semua pemain
                    </button>
                  </div>

                  {{-- Daftar Pemain Eligible --}}
                  <div class="space-y-3">
                    @foreach($rosters as $roster)
                      @php
                        $selected = $lineup?->players->firstWhere('competition_roster_id', $roster->id);
                        $input = $restoreInput ? $oldPlayers->firstWhere('competition_roster_id', $roster->id) : null;
                        $jerseyDisplay = $selected?->jersey_number_snapshot ?? $roster->jersey_number;
                        $nameDisplay = $selected?->full_name_snapshot ?? $roster->player->full_name;
                        $isSelectedChecked = $restoreInput ? (bool) ($input['selected'] ?? false) : ($selected !== null);
                        $isStarterChecked = $restoreInput
                            ? (bool) ($input['is_starter'] ?? false)
                            : (bool) ($selected?->is_starter ?? $roster->is_starter);
                        $isCaptainChecked = $restoreInput
                            ? (bool) ($input['is_captain'] ?? false)
                            : ($selected !== null
                                ? (bool) ($selected->is_captain || $selected->lineup_role === 'captain')
                                : (bool) $roster->is_captain);
                        $roleValue = $restoreInput
                            ? ($input['lineup_role'] ?? '')
                            : ($selected?->lineup_role ?? $roster->position ?? '');
                        $seqValue = $restoreInput
                            ? ($input['sequence_number'] ?? '')
                            : $selected?->sequence_number;
                      @endphp

                      <fieldset
                        data-dsp-row
                        data-search-text="{{ mb_strtolower($jerseyDisplay.' '.$nameDisplay.' '.$roster->position) }}"
                        @class([
                          'dsp-player-row min-w-0 scroll-my-36 rounded-2xl border p-3 xl:grid xl:grid-cols-[1fr_17rem] xl:items-center xl:gap-4',
                          'is-selected' => $isSelectedChecked,
                          'is-starter' => $isSelectedChecked && $isStarterChecked,
                          'is-bench' => $isSelectedChecked && ! $isStarterChecked,
                        ])
                      >
                        <legend class="visually-hidden">{{ $jerseyDisplay }} · {{ $nameDisplay }}</legend>
                        <input type="hidden" name="players[{{ $loop->index }}][competition_roster_id]" value="{{ $roster->id }}">

                        <div class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                          {{-- Identitas Pemain --}}
                          <div class="flex min-w-0 items-center gap-3">
                            <span class="dsp-jersey num flex size-10 shrink-0 items-center justify-center rounded-xl border text-sm font-bold" aria-hidden="true">
                              #{{ $jerseyDisplay }}
                            </span>
                            <div class="min-w-0 flex-1">
                              <p class="break-words text-sm font-semibold text-midnight sm:text-[15px]">{{ $nameDisplay }}</p>
                              <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                <span>{{ $roster->position ?: 'Posisi belum ditetapkan' }}</span>
                                @if($roster->is_captain)
                                  <span title="Kapten tim" class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-midnight text-[11px] font-bold leading-none text-lime">
                                    <span aria-hidden="true">C</span>
                                    <span class="visually-hidden">Kapten tim</span>
                                  </span>
                                @endif
                                <span class="dsp-badge-starter items-center rounded-full bg-lime px-2 py-0.5 text-[11px] font-bold text-midnight">Inti</span>
                                <span class="dsp-badge-bench items-center rounded-full bg-line-subtle px-2 py-0.5 text-[11px] font-semibold text-midnight">Cadangan</span>
                              </div>
                            </div>
                          </div>

                          {{-- Kontrol Pilihan DSP, Pemain Inti, & Kapten --}}
                          <div class="grid grid-cols-3 gap-1 sm:flex sm:shrink-0 sm:items-center">
                            <label for="dsp-select-{{ $teamId }}-{{ $loop->index }}" class="dsp-pill-select inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full border px-2 py-2 text-xs font-semibold select-none">
                              <input id="dsp-select-{{ $teamId }}-{{ $loop->index }}" type="checkbox" name="players[{{ $loop->index }}][selected]" value="1" @checked($isSelectedChecked) data-lineup-select class="dsp-checkbox size-4">
                              <span>Pilih</span>
                            </label>

                            <label for="dsp-starter-{{ $teamId }}-{{ $loop->index }}" class="dsp-pill-starter inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full border px-2 py-2 text-xs font-semibold select-none">
                              <input id="dsp-starter-{{ $teamId }}-{{ $loop->index }}" type="checkbox" name="players[{{ $loop->index }}][is_starter]" value="1" @checked($isStarterChecked) data-lineup-starter class="dsp-checkbox size-4">
                              <span>Inti</span>
                            </label>

                            <label for="dsp-captain-{{ $teamId }}-{{ $loop->index }}" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-full border border-line bg-white px-2 py-2 text-xs font-semibold text-midnight select-none">
                              <input id="dsp-captain-{{ $teamId }}-{{ $loop->index }}" type="checkbox" name="players[{{ $loop->index }}][is_captain]" value="1" @checked($isCaptainChecked) class="dsp-checkbox size-4">
                              <span>Kapten</span>
                            </label>
                          </div>
                        </div>

                        {{-- Detail Peran Pertandingan & Nomor Urut --}}
                        <div class="mt-2 grid grid-cols-[minmax(0,1fr)_6rem] gap-2 xl:mt-0">
                          <div>
                            <label for="dsp-role-{{ $teamId }}-{{ $loop->index }}" class="block text-xs font-semibold text-muted">
                              Posisi pertandingan
                            </label>
                            <input
                              id="dsp-role-{{ $teamId }}-{{ $loop->index }}"
                              name="players[{{ $loop->index }}][lineup_role]"
                              list="dsp-sport-positions"
                              maxlength="30"
                              placeholder="Mis. {{ $positions[0] ?? 'Pemain' }}"
                              value="{{ $roleValue }}"
                              data-lineup-role
                              class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight"
                            >
                          </div>

                          <div>
                            <label for="dsp-seq-{{ $teamId }}-{{ $loop->index }}" class="block text-xs font-semibold text-muted">
                              Urutan
                            </label>
                            <input
                              id="dsp-seq-{{ $teamId }}-{{ $loop->index }}"
                              type="number"
                              inputmode="numeric"
                              min="1"
                              max="65535"
                              name="players[{{ $loop->index }}][sequence_number]"
                              placeholder="Auto"
                              value="{{ $seqValue }}"
                              data-lineup-seq
                              class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight"
                            >
                          </div>
                        </div>
                      </fieldset>
                    @endforeach
                  </div>

                  {{-- Footer Simpan DSP Tim --}}
                  <div class="sticky bottom-0 z-10 grid grid-cols-[auto_1fr] items-center sm:flex sm:justify-between gap-2 border-t border-line bg-white py-3">
                    <p class="num col-span-full min-w-0 flex-1 text-xs {{ $initialSelectedCount === 0 ? 'font-semibold text-danger' : 'text-muted' }}" data-dsp-footer-hint>
                      @if($initialSelectedCount === 0)
                        Pilih minimal 1 pemain sebelum menyimpan DSP.
                      @else
                        {{ $initialSelectedCount }} pemain dipilih ({{ $initialStarterCount }} inti, {{ $initialBenchCount }} cadangan) · Siap disimpan ke versi {{ $nextVersion }}.
                      @endif
                    </p>

                    @if($match->homeTeam && $match->awayTeam)
                      <x-ui.button variant="secondary" href="#dsp-teams">Pilih tim</x-ui.button>
                    @endif
                    <x-ui.button type="submit" data-dsp-submit>
                      <span data-dsp-submit-label>Simpan DSP tim</span>
                    </x-ui.button>
                  </div>
                </form>
              @endif
            @endif
          </section>
        @endif
      @endforeach
    </div>
  @endif

  @if(! empty($positions))
    <datalist id="dsp-sport-positions">
      @foreach($positions as $positionOption)
        <option value="{{ $positionOption }}">
      @endforeach
    </datalist>
  @endif
</div>
@endsection
