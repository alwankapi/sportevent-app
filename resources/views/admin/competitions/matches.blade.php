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
  $competitionStatusLabel = $statusLabels[$competition->status] ?? ucfirst($competition->status);

  $fieldClass = 'mt-1.5 min-h-12 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted';
  $labelClass = 'block text-sm font-semibold text-midnight';
  $requiredMark = '<span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>';
  $readyCount = collect($readiness)->where('ready', true)->count();
  $allReady = $readyCount === count($readiness);
  $hasActiveFilter = $filters['stage'] !== null || $filters['status'] !== null || $filters['needs_attention'];
  $hasActiveRuleSet = $competition->ruleSets->contains('status', 'active');
  $assignmentLabels = ['active' => 'Aktif', 'revoked' => 'Dicabut'];
  $statusOptions = [
      'scheduled' => 'Terjadwal',
      'live' => 'LIVE',
      'break' => 'Istirahat',
      'finished' => 'Selesai',
      'postponed' => 'Ditunda',
      'cancelled' => 'Dibatalkan',
      'suspended' => 'Dihentikan sementara',
  ];
  $baseUrl = route('internal.competitions.matches.index', $competition);

  $hasCreatorValidationError = in_array(old('_form'), ['auto_flow', 'manual', 'round_robin', 'knockout', 'knockout_standings'], true);
  $openCreatorInitially = $canUpdate && (
      $hasCreatorValidationError
      || request()->filled('buat')
  );
  $openReadinessInitially = ! $allReady && $summary['total'] === 0;
@endphp

<div
  class="space-y-6"
  x-data="{
    creatorOpen: @js($openCreatorInitially),
    hasMatches: @js($flowPlan['has_existing_matches']),
    mode: @js($creatorMode),
    showReadiness: @js($openReadinessInitially),
    init() {
      if (window.location.hash === '#buat-jadwal' && @js($canUpdate)) {
        this.creatorOpen = true;
      }
    },
    openCreator(targetMode = null) {
      if (targetMode) {
        this.mode = targetMode;
        this.creatorOpen = true;
      } else {
        this.creatorOpen = ! this.creatorOpen;
      }
      if (this.creatorOpen) {
        this.$nextTick(() => {
          this.$refs.creatorPanel?.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'nearest',
          });
        });
      }
    }
  }"
  @keydown.escape.window="if (!$event.defaultPrevented && creatorOpen) { creatorOpen = false; }"
>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar kompetisi" :href="route('internal.competitions.index')" wire:navigate />
    <div class="flex flex-wrap gap-2">
      @if(\App\Support\CompetitionAccess::allowsEvent(auth()->user(), $competition->event_id, 'update'))
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.edit', $competition) }}" wire:navigate class="min-h-11 px-4 text-sm">Edit Kompetisi</x-ui.button>
      @endif
      <x-ui.button variant="secondary" href="{{ route('internal.competitions.structure', $competition) }}" wire:navigate class="min-h-11 px-4 text-sm">Struktur &amp; Venue</x-ui.button>
    </div>
  </div>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }} · {{ $competitionStatusLabel }}</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-admin.competition-tabs :competition="$competition" active="matches" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  {{-- Ringkasan angka + bar navigasi tampilan & aksi cepat --}}
  <section class="overflow-hidden rounded-card border border-line bg-white" aria-label="Ringkasan jadwal dan kontrol tampilan">
    <dl class="grid grid-cols-2 gap-px bg-line-subtle lg:grid-cols-4">
      <div class="flex flex-col bg-white p-5">
        <dt class="label">Total pertandingan</dt>
        <dd class="display num mt-2.5 text-3xl leading-none text-midnight sm:text-4xl">{{ $summary['total'] }}</dd>
      </div>
      <div class="flex flex-col bg-white p-5">
        <dt class="label">Akan datang</dt>
        <dd class="display num mt-2.5 text-3xl leading-none text-midnight sm:text-4xl">{{ $summary['upcoming'] }}</dd>
      </div>
      <div class="flex flex-col bg-white p-5">
        <dt class="label">Selesai</dt>
        <dd class="display num mt-2.5 text-3xl leading-none text-midnight sm:text-4xl">{{ $summary['finished'] }}</dd>
      </div>
      <div class="flex flex-col bg-white p-5">
        <dt class="label">Perlu dilengkapi</dt>
        <dd class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
          <span class="display num text-3xl leading-none text-midnight sm:text-4xl">{{ $summary['needs_attention'] }}</span>
          @if($summary['needs_attention'] > 0)
            <x-ui.icon-button icon="eye" label="Lihat pertandingan yang perlu dilengkapi" href="{{ $baseUrl }}?perlu_dilengkapi=1#daftar-pertandingan" wire:navigate />
          @endif
        </dd>
      </div>
    </dl>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-subtle bg-page/50 px-5 py-3.5">
      <nav aria-label="Tampilan jadwal" class="inline-flex rounded-full border border-line bg-white p-1">
        @foreach(['jadwal' => ['Daftar jadwal', $summary['total']], 'bracket' => ['Bracket knockout', $brackets->count()]] as $viewKey => [$viewLabel, $viewCount])
          <a href="{{ $viewKey === 'jadwal' ? $baseUrl : $baseUrl.'?tampilan=bracket' }}" wire:navigate
             @if($activeView === $viewKey) aria-current="page" @endif
             @class([
               'inline-flex min-h-11 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors',
               'on-dark bg-midnight text-white' => $activeView === $viewKey,
               'text-midnight hover:bg-page' => $activeView !== $viewKey,
             ])>
            {{ $viewLabel }}
            <span @class(['num rounded-full px-2 py-0.5 text-xs', 'bg-lime text-midnight' => $activeView === $viewKey, 'bg-page text-midnight' => $activeView !== $viewKey])>{{ $viewCount }}</span>
          </a>
        @endforeach
      </nav>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          @click="showReadiness = ! showReadiness"
          :aria-expanded="showReadiness.toString()"
          aria-controls="readiness-panel"
          @class([
            'btn-tactile inline-flex min-h-11 items-center gap-2 rounded-full border px-4 text-xs font-semibold',
            'border-success/30 bg-success/10 text-success hover:bg-white' => $allReady,
            'border-line bg-white text-midnight hover:bg-line-subtle' => ! $allReady,
          ])
        >
          <span aria-hidden="true">{{ $allReady ? '✓' : '!' }}</span>
          <span class="num">{{ $readyCount }}/{{ count($readiness) }} terpenuhi</span>
        </button>

        @if($canUpdate)
          <x-ui.button
            type="button"
            @click="openCreator(hasMatches ? null : 'auto_flow')"
            x-bind:aria-expanded="creatorOpen.toString()"
            aria-controls="buat-jadwal"
            class="min-h-11 whitespace-nowrap px-4 text-sm"
          >
            <x-ui.icon name="plus" />
            {{ $flowPlan['has_existing_matches'] ? 'Tambah jadwal' : 'Buat alur otomatis' }}
          </x-ui.button>
        @endif
      </div>
    </div>
  </section>

  {{-- Alur Tahap Kompetisi (otomatis dari tahap awal sampai Final & Juara; tahap selesai ditandai coretan) --}}
  @if($stageTimeline !== [])
    <section class="rounded-card border border-line bg-white p-5" aria-labelledby="stage-timeline-heading">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <p class="label">Alur turnamen</p>
          <h2 id="stage-timeline-heading" class="mt-0.5 text-base font-semibold text-midnight">Progres tahap sampai juara</h2>
        </div>
        @if($champion)
          <p class="on-dark inline-flex items-center gap-2 rounded-full bg-midnight px-3.5 py-1.5 text-xs font-semibold text-white">
            <span class="text-on-dark-muted">Juara</span>
            <span class="text-lime">{{ $champion }}</span>
          </p>
        @endif
      </div>

      <ol class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($stageTimeline as $item)
          @php
            $st = $item['stage'];
            $isCompleted = $item['state'] === 'completed';
            $isActive = $item['state'] === 'active';
            $isFilteredThis = $filters['stage'] === $st->id;
          @endphp
          <li class="min-w-0">
            <a
              href="{{ $item['url'] }}" wire:navigate
              @class([
                'flex h-full flex-col justify-between gap-3 rounded-[22px] border p-4 transition-colors',
                'border-success/30 bg-page/60 hover:border-midnight' => $isCompleted && ! $isFilteredThis,
                'border-midnight bg-white' => $isActive || $isFilteredThis,
                'border-line-subtle bg-page/40 hover:border-line' => ! $isCompleted && ! $isActive && ! $isFilteredThis,
              ])
            >
              <div class="flex items-start justify-between gap-2">
                <div class="flex min-w-0 items-center gap-2.5">
                  <span
                    aria-hidden="true"
                    @class([
                      'num flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                      'bg-success/10 text-success border border-success/30' => $isCompleted,
                      'bg-midnight text-lime' => $isActive,
                      'bg-white text-muted border border-line' => ! $isCompleted && ! $isActive,
                    ])
                  >
                    {{ $isCompleted ? '✓' : $item['order'] }}
                  </span>
                  <div class="min-w-0">
                    <p @class([
                      'truncate text-sm font-semibold',
                      'line-through text-muted' => $isCompleted,
                      'text-midnight' => ! $isCompleted,
                    ])>{{ $st->name }}</p>
                    <p class="text-xs text-muted">{{ $item['type_label'] }}</p>
                  </div>
                </div>

                <span @class([
                  'inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                  'bg-success/10 text-success' => $isCompleted,
                  'bg-lime text-midnight' => $isActive,
                  'bg-line-subtle text-muted' => ! $isCompleted && ! $isActive,
                ])>
                  {{ $isCompleted ? 'Selesai' : ($isActive ? 'Berlangsung' : 'Menunggu') }}
                </span>
              </div>

              <div class="space-y-1.5">
                @if($item['total_matches'] > 0)
                  <div class="h-1.5 w-full overflow-hidden rounded-full bg-line-subtle" role="progressbar" aria-label="Progres {{ $st->name }}" aria-valuemin="0" aria-valuemax="{{ $item['total_matches'] }}" aria-valuenow="{{ $item['confirmed_matches'] }}">
                    <div @class(['h-full rounded-full', 'bg-success' => $isCompleted, 'bg-midnight' => ! $isCompleted]) style="width: {{ $item['progress_percent'] }}%"></div>
                  </div>
                  <p class="num flex items-center justify-between gap-2 text-xs text-muted">
                    <span>{{ $item['confirmed_matches'] }}/{{ $item['total_matches'] }} laga selesai</span>
                    @if($item['auto_linked'] && ! $isCompleted)
                      <span class="font-medium text-midnight">Auto lanjut</span>
                    @endif
                  </p>
                @else
                  <p class="text-xs text-muted">Belum ada laga terjadwal</p>
                @endif
              </div>
            </a>
          </li>
        @endforeach

        {{-- Kartu Akhir: Status Juara --}}
        <li class="min-w-0">
          <div @class([
            'flex h-full flex-col justify-between gap-3 rounded-[22px] border p-4',
            'on-dark border-midnight bg-midnight text-white' => $champion !== null,
            'border-dashed border-line bg-page/40 text-midnight' => $champion === null,
          ])>
            <div class="flex items-center justify-between gap-2">
              <span @class(['label', 'text-on-dark-muted' => $champion !== null])>Penentuan Juara</span>
              <span @class([
                'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                'bg-lime text-midnight' => $champion !== null,
                'bg-line-subtle text-muted' => $champion === null,
              ])>
                {{ $champion !== null ? 'Juara' : 'Menunggu' }}
              </span>
            </div>
            @if($champion)
              <p class="display truncate text-2xl text-lime">{{ $champion }}</p>
            @else
              <p class="text-xs text-muted">Terisi otomatis saat hasil pertandingan Final dikunci.</p>
            @endif
          </div>
        </li>
      </ol>
    </section>
  @endif

  {{-- Checklist Kesiapan (buka-tutup agar halaman utama tetap bersih saat siap) --}}
  <section
    id="readiness-panel"
    x-show="showReadiness"
    @if(! $openReadinessInitially) x-cloak @endif
    class="rounded-card border border-line bg-white p-5 sm:p-6"
    aria-labelledby="readiness-heading"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="min-w-0">
        <p class="label">Kesiapan Publikasi</p>
        <h2 id="readiness-heading" class="mt-0.5 text-base font-semibold text-midnight">Checklist kesiapan jadwal</h2>
        <p class="mt-0.5 text-sm text-muted">
          {{ $allReady ? 'Semua syarat terpenuhi. Jadwal siap dipublikasikan.' : 'Klik item yang belum lengkap untuk langsung menuju bagian yang perlu diisi.' }}
        </p>
      </div>
      <button
        type="button"
        @click="showReadiness = false"
        class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
      >
        <x-ui.icon name="x" />
        Tutup
      </button>
    </div>

    <ul class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
      @foreach($readiness as $item)
        <li class="min-w-0">
          @if($item['ready'])
            <div class="flex h-full flex-col items-start gap-2.5 rounded-[22px] border border-line-subtle bg-page p-4 text-sm">
              <span class="inline-flex items-center gap-1 rounded-full bg-lime px-2.5 py-0.5 text-xs font-semibold text-midnight"><span aria-hidden="true">✓</span> Siap</span>
              <div class="space-y-0.5">
                <h3 class="font-semibold text-midnight">{{ $item['label'] }}</h3>
                <p class="num text-xs leading-relaxed text-muted">{{ $item['detail'] }}</p>
              </div>
            </div>
          @elseif($item['action_url'])
            <a href="{{ $item['action_url'] }}" wire:navigate class="flex h-full flex-col items-start gap-2.5 rounded-[22px] border border-midnight/30 bg-white p-4 text-sm transition-colors hover:border-midnight hover:bg-page">
              <span class="inline-flex items-center gap-1 rounded-full bg-line-subtle px-2.5 py-0.5 text-xs font-semibold text-midnight"><span aria-hidden="true">!</span> Perlu dilengkapi</span>
              <span class="space-y-0.5">
                <span class="block font-semibold text-midnight">{{ $item['label'] }}</span>
                <span class="num block text-xs leading-relaxed text-muted">{{ $item['detail'] }}</span>
              </span>
              <span class="mt-auto inline-flex items-center gap-2 text-xs font-semibold text-midnight">
                {{ $item['action_label'] }} <x-ui.icon name="chevron-down" class="-rotate-90" />
              </span>
            </a>
          @else
            <div class="flex h-full flex-col items-start gap-2.5 rounded-[22px] border border-line-subtle bg-page p-4 text-sm">
              <span class="inline-flex items-center gap-1 rounded-full bg-line-subtle px-2.5 py-0.5 text-xs font-semibold text-midnight"><span aria-hidden="true">!</span> Perlu dilengkapi</span>
              <div class="space-y-0.5">
                <h3 class="font-semibold text-midnight">{{ $item['label'] }}</h3>
                <p class="num text-xs leading-relaxed text-muted">{{ $item['detail'] }}</p>
              </div>
            </div>
          @endif
        </li>
      @endforeach
    </ul>
  </section>

  @if($canUpdate && $thirdPlacePrompt !== null)
    <section class="flex flex-col gap-4 rounded-card border border-midnight/30 bg-white p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="third-place-prompt-heading">
      <div class="min-w-0">
        <p class="label">Tahap {{ $thirdPlacePrompt['stage']->name }}</p>
        <h2 id="third-place-prompt-heading" class="mt-1 text-base font-semibold text-midnight">
          Laga {{ $thirdPlacePrompt['stage']->name }} belum dibuat
        </h2>
        <p class="mt-1 text-sm text-muted">
          @if($thirdPlacePrompt['ready_teams_count'] === 2)
            Kedua laga Semi Final sudah selesai. Buat laga sekarang untuk langsung menarik 2 tim yang kalah di Semi Final.
          @else
            Buat laga sekarang agar 2 tim yang kalah di Semi Final otomatis terisi begitu hasil Semi Final dikunci.
          @endif
        </p>
      </div>
      <form method="POST" action="{{ route('internal.competitions.matches.third-place.store', $competition) }}" class="shrink-0">
        @csrf
        <x-ui.button variant="secondary" type="submit" class="min-h-11 px-5 text-sm">
          Buat laga {{ $thirdPlacePrompt['stage']->name }}
        </x-ui.button>
      </form>
    </section>
  @endif

  @if($canUpdate && $readyStandingsStage && $nextKnockoutStage)
    <section class="flex flex-col gap-4 rounded-card border border-midnight/30 bg-white p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="next-stage-ready-heading">
      <div class="min-w-0">
        <p class="label">Transisi Tahap</p>
        <h2 id="next-stage-ready-heading" class="mt-1 text-base font-semibold text-midnight">
          {{ $readyStandingsStage['name'] }} selesai: siap membangun bracket {{ $nextKnockoutStage->name }}
        </h2>
        <p class="num mt-1 text-sm text-muted">
          Seluruh {{ $readyStandingsStage['confirmed_matches'] }} pertandingan pada {{ $readyStandingsStage['name'] }} sudah dikunci hasilnya.
        </p>
      </div>
      <x-ui.button variant="secondary" type="button" @click="openCreator('knockout')" class="shrink-0">
        Ambil tim lolos ke bracket
      </x-ui.button>
    </section>
  @endif

  {{-- ===================== PANEL BUAT JADWAL ON-DEMAND ===================== --}}
  @if($canUpdate)
    <section
      id="buat-jadwal"
      x-ref="creatorPanel"
      x-show="creatorOpen"
      @if(! $openCreatorInitially) x-cloak @endif
      class="overflow-hidden rounded-card border border-midnight bg-white"
      aria-labelledby="creator-heading"
    >
      <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line-subtle p-5 sm:p-6">
        <div>
          <p class="label">Pembuatan jadwal</p>
          <h2 id="creator-heading" class="mt-0.5 text-lg font-semibold text-midnight">Atur jadwal &amp; bracket kompetisi</h2>
        </div>
        <button
          type="button"
          @click="creatorOpen = false"
          class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page"
        >
          <x-ui.icon name="x" />
          Tutup
        </button>
      </div>

      {{-- Pilihan mode ringkas --}}
      <div class="border-b border-line-subtle bg-page/50 px-5 py-3.5 sm:px-6">
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Mode pembuatan jadwal">
          @foreach([
            'auto_flow' => 'Alur otomatis (1× buat)',
            'manual' => 'Satu pertandingan',
            'round_robin' => 'Round robin',
            'knockout' => 'Bracket gugur',
          ] as $modeKey => $modeLabel)
            <button
              type="button"
              role="tab"
              @click="mode = @js($modeKey)"
              :aria-selected="(mode === @js($modeKey)).toString()"
              :class="mode === @js($modeKey) ? 'on-dark border-midnight bg-midnight text-white' : 'border-line bg-white text-midnight hover:bg-line-subtle'"
              class="btn-tactile inline-flex min-h-11 items-center rounded-full border px-4 text-xs font-semibold"
            >
              {{ $modeLabel }}
            </button>
          @endforeach
        </div>
      </div>

      <div class="p-5 sm:p-6">
        @if(! $hasActiveRuleSet)
          <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-midnight/30 bg-page p-3.5 text-sm text-midnight">
            <p>Belum ada versi aturan aktif. Aktifkan aturan sebelum menjadwalkan pertandingan.</p>
            <x-ui.button variant="secondary" href="{{ route('internal.competitions.rules.index', $competition) }}#ruleset-form-heading" wire:navigate>
              <x-ui.icon name="sliders" /> Buat atau aktifkan aturan
            </x-ui.button>
          </div>
        @endif

        {{-- Mode 1: ALUR OTOMATIS (Cukup satu kali buat mulai dari tahap sampai Final & Juara) --}}
        @php
          $isAutoFlow = old('_form') === 'auto_flow';
          $autoIncludeKoDefault = $isAutoFlow
              ? (bool) old('include_knockout')
              : ($flowPlan['has_elimination_stage'] || $flowPlan['flow_type'] === 'knockout_only');
          $autoQuotaDefault = (int) ($isAutoFlow ? old('qualifiers_per_group', $flowPlan['default_quota']) : $flowPlan['default_quota']);
          $autoWildcardsDefault = $isAutoFlow ? (bool) old('allow_wildcards') : (bool) $flowPlan['default_wildcards'];
          $autoPairingDefault = (string) ($isAutoFlow ? old('pairing_mode', $flowPlan['default_pairing_mode']) : $flowPlan['default_pairing_mode']);
        @endphp
        <div x-show="mode === 'auto_flow'" @if($creatorMode !== 'auto_flow') x-cloak @endif>
          @if($flowPlan['has_existing_matches'])
            <div class="rounded-[22px] border border-success/30 bg-success/10 p-5 text-sm text-midnight">
              <p class="font-semibold text-success">Alur jadwal kompetisi sudah dibuat</p>
              <p class="mt-1 text-muted">
                Anda cukup membuat alur satu kali saja. Setiap hasil pertandingan yang dikunci di Konsol Skor akan otomatis memajukan tahap dan mengisi tim lolos sampai Final &amp; Juara. Gunakan tab lain jika perlu menambah laga susulan secara manual.
              </p>
            </div>
          @elseif($flowPlan['blocking_reason'] !== null)
            <div class="rounded-[22px] border border-line bg-page p-5 text-sm">
              <p class="font-semibold text-midnight">Belum siap membuat alur otomatis</p>
              <p class="mt-1 text-muted">{{ $flowPlan['blocking_reason'] }}</p>
              <div class="mt-4 flex flex-wrap gap-2">
                <x-ui.button variant="secondary" href="{{ route('internal.competitions.structure', $competition) }}" wire:navigate class="min-h-11 px-4 text-xs">Buka Struktur &amp; Venue</x-ui.button>
                <x-ui.button variant="secondary" href="{{ route('internal.competitions.roster.index', $competition) }}" wire:navigate class="min-h-11 px-4 text-xs">Buka Tim &amp; Daftar Pemain</x-ui.button>
              </div>
            </div>
          @else
            <form
              method="POST"
              action="{{ route('internal.competitions.matches.auto-flow.store', $competition) }}"
              aria-label="Buat alur turnamen otomatis"
              class="space-y-5"
              x-data="{
                busy: false,
                flowType: @js($flowPlan['flow_type']),
                hasPreliminary: {{ $flowPlan['preliminary_stage'] !== null ? 'true' : 'false' }},
                hasMultiGroups: {{ $flowPlan['has_multi_groups'] ? 'true' : 'false' }},
                preliminarySingle: {{ (int) $flowPlan['preliminary_single_matches'] }},
                eligibleCount: {{ (int) $flowPlan['eligible_team_count'] }},
                plans: @js($flowPlan['knockout_plans']),
                start: @js($isAutoFlow ? (string) old('starts_at') : now($eventTimezone)->addDay()->setTime(9, 0)->format('Y-m-d\TH:i')),
                duration: {{ (int) ($isAutoFlow ? old('match_duration_minutes', $flowPlan['default_duration_minutes']) : $flowPlan['default_duration_minutes']) }},
                interval: {{ (int) ($isAutoFlow ? old('interval_minutes', $flowPlan['default_interval_minutes']) : $flowPlan['default_interval_minutes']) }},
                doubleRr: {{ $isAutoFlow && old('double_round_robin') ? 'true' : 'false' }},
                includeKnockout: {{ $autoIncludeKoDefault ? 'true' : 'false' }},
                quota: {{ $autoQuotaDefault }},
                wildcards: {{ $autoWildcardsDefault ? 'true' : 'false' }},
                pairingMode: @js($autoPairingDefault),
                get basePlan() {
                  return this.plans[this.quota + '_0'] || null;
                },
                get needsWildcardChoice() {
                  return Boolean(this.hasPreliminary && this.includeKnockout && this.basePlan && ! this.basePlan.valid && this.basePlan.needs_wildcards);
                },
                get activeKoPlan() {
                  if (! this.hasPreliminary || ! this.includeKnockout) return null;
                  const key = this.quota + '_' + ((this.needsWildcardChoice && this.wildcards) ? '1' : '0');
                  return this.plans[key] || null;
                },
                get prelimMatches() {
                  if (! this.hasPreliminary) return 0;
                  return this.doubleRr ? this.preliminarySingle * 2 : this.preliminarySingle;
                },
                get knockoutMatches() {
                  const size = this.hasPreliminary ? (this.includeKnockout && this.activeKoPlan?.valid ? this.activeKoPlan.target_size : 0) : this.eligibleCount;
                  const thirdPlace = @js($flowPlan['placement_stage'] !== null) && size >= 4;
                  return Math.max(0, size - 1) + Number(thirdPlace);
                },
                get totalMatches() {
                  return this.prelimMatches + this.knockoutMatches;
                },
                get canSubmit() {
                  if (! this.start) return false;
                  if (this.hasPreliminary && this.includeKnockout) {
                    return Boolean(this.activeKoPlan && this.activeKoPlan.valid);
                  }
                  return this.totalMatches > 0;
                }
              }"
              @submit="busy = true"
            >
              @csrf
              <input type="hidden" name="_form" value="auto_flow">

              <div class="rounded-[22px] border border-line-subtle bg-page p-4 text-sm">
                <p class="font-semibold text-midnight">Cukup satu kali buat untuk seluruh turnamen</p>
                <p class="mt-1 text-xs leading-relaxed text-muted">
                  Sistem membuat semua jadwal tahap awal beserta bagan babak gugur sampai Final sekaligus. Saat seluruh laga penyisihan dikunci hasilnya, tim lolos otomatis mengisi babak gugur dan pemenang maju otomatis hingga Juara.
                </p>
              </div>

              <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                  <label for="auto-starts-at" class="{{ $labelClass }}">Mulai laga pertama {!! $requiredMark !!}</label>
                  <input id="auto-starts-at" type="datetime-local" name="starts_at" required x-model="start" class="num {{ $fieldClass }}">
                  @if($isAutoFlow) @error('starts_at')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror @endif
                </div>
                <div>
                  <label for="auto-duration" class="{{ $labelClass }}">Durasi per laga (menit) {!! $requiredMark !!}</label>
                  <input id="auto-duration" type="number" name="match_duration_minutes" min="10" max="240" required x-model.number="duration" class="num {{ $fieldClass }}">
                  @if($isAutoFlow) @error('match_duration_minutes')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror @endif
                </div>
                <div>
                  <label for="auto-interval" class="{{ $labelClass }}">Jarak antar laga (menit) {!! $requiredMark !!}</label>
                  <input id="auto-interval" type="number" name="interval_minutes" min="15" max="10080" required x-model.number="interval" class="num {{ $fieldClass }}">
                  @if($isAutoFlow) @error('interval_minutes')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror @endif
                </div>
                <div>
                  <label for="auto-venue" class="{{ $labelClass }}">Venue utama</label>
                  <select id="auto-venue" name="competition_venue_id" class="{{ $fieldClass }}">
                    <option value="">Belum ditetapkan</option>
                    @foreach($competition->competitionVenues as $venue)
                      <option value="{{ $venue->id }}" @selected((string) ($isAutoFlow ? old('competition_venue_id') : $flowPlan['default_venue_id']) === (string) $venue->id)>{{ $venue->venue->name }}{{ $venue->is_primary ? ' (Utama)' : '' }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <input type="hidden" name="rule_set_id" value="{{ $isAutoFlow ? old('rule_set_id', $flowPlan['active_rule_set_id']) : $flowPlan['active_rule_set_id'] }}">

              @if($flowPlan['preliminary_stage'] !== null)
                <div class="grid gap-4 rounded-[22px] border border-line-subtle bg-page/60 p-4 sm:grid-cols-2">
                  <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
                    <input type="checkbox" name="include_knockout" value="1" x-model="includeKnockout" class="dsp-checkbox size-4">
                    Lanjutkan otomatis ke babak gugur hingga Final &amp; Juara
                  </label>
                  <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
                    <input type="checkbox" name="double_round_robin" value="1" x-model="doubleRr" class="dsp-checkbox size-4">
                    Dua putaran di tahap penyisihan (kandang &amp; tandang)
                  </label>

                  <div x-show="includeKnockout" class="space-y-3 border-t border-line-subtle pt-4 sm:col-span-2">
                    <div class="grid gap-4 sm:grid-cols-2">
                      <div>
                        <label for="auto-quota" class="{{ $labelClass }}">{{ $flowPlan['has_multi_groups'] ? 'Tim lolos per grup' : 'Jumlah tim teratas ke babak gugur' }}</label>
                        <select id="auto-quota" name="qualifiers_per_group" x-model.number="quota" class="{{ $fieldClass }}">
                          @foreach($flowPlan['quota_choices'] as $qOpt)
                            <option value="{{ $qOpt }}">{{ $flowPlan['has_multi_groups'] ? $qOpt.' teratas / grup' : $qOpt.' tim teratas' }}</option>
                          @endforeach
                        </select>
                        @if($isAutoFlow) @error('qualifiers_per_group')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror @endif
                      </div>

                      @if($flowPlan['has_multi_groups'])
                        <div>
                          <label for="auto-pairing" class="{{ $labelClass }}">Skema babak gugur</label>
                          <select id="auto-pairing" name="pairing_mode" x-model="pairingMode" class="{{ $fieldClass }}">
                            <option value="cross_group">Silang grup (Juara A vs Runner-up B)</option>
                            <option value="overall_seed">Peringkat performa keseluruhan</option>
                          </select>
                        </div>
                      @else
                        <input type="hidden" name="pairing_mode" value="overall_seed">
                      @endif
                    </div>

                    <div x-show="needsWildcardChoice" x-cloak class="rounded-xl border border-line bg-white p-3">
                      <label class="flex min-h-11 items-start gap-2.5 text-xs text-midnight">
                        <input type="checkbox" name="allow_wildcards" value="1" x-model="wildcards" class="dsp-checkbox mt-0.5 size-4">
                        <span>
                          <strong class="block font-semibold">Genapkan ke <span class="num" x-text="basePlan ? basePlan.target_size : ''"></span> tim dengan <span class="num" x-text="basePlan ? basePlan.wildcard_count : ''"></span> peringkat terbaik lintas grup</strong>
                          <span class="mt-0.5 block text-muted">Diurutkan otomatis berdasarkan poin dan tiebreaker aturan aktif.</span>
                        </span>
                      </label>
                    </div>
                  </div>
                </div>
              @endif

              {{-- Pratinjau alur yang akan terbentuk --}}
              <div class="flex flex-col gap-3 rounded-[22px] border border-line bg-white p-4 sm:flex-row sm:items-center sm:justify-between" aria-live="polite">
                <div class="min-w-0 space-y-1 text-sm">
                  <p class="font-semibold text-midnight">
                    Pratinjau: <span class="num" x-text="totalMatches"></span> pertandingan otomatis
                  </p>
                  <p class="num text-xs text-muted">
                    @if($flowPlan['preliminary_stage'] !== null)
                      <span>{{ $flowPlan['preliminary_stage']->name }} (<span x-text="prelimMatches"></span> laga)</span>
                      <span x-show="includeKnockout && activeKoPlan && activeKoPlan.valid">
                        → <span x-text="activeKoPlan ? activeKoPlan.rounds_summary : ''"></span> (<span x-text="knockoutMatches"></span> laga) → Juara
                      </span>
                    @else
                      <span>Sistem gugur langsung ({{ $flowPlan['eligible_team_count'] }} tim · <span x-text="knockoutMatches"></span> laga) → Final &amp; Juara</span>
                    @endif
                  </p>
                  <p x-show="includeKnockout && activeKoPlan && ! activeKoPlan.valid" x-text="activeKoPlan ? activeKoPlan.error : ''" class="text-xs font-semibold text-danger"></p>
                  <p x-show="Number(interval) < Number(duration)" class="text-xs font-semibold text-danger">Jarak antar laga lebih pendek dari durasi; sesuaikan agar tidak bentrok di venue yang sama.</p>
                </div>

                <x-ui.button type="submit" class="min-h-12 shrink-0 px-6 text-sm" x-bind:disabled="busy || ! canSubmit" x-bind:aria-busy="busy ? 'true' : 'false'">
                  <span x-text="busy ? 'Membuat alur…' : 'Buat seluruh jadwal & bracket'">Buat seluruh jadwal &amp; bracket</span>
                </x-ui.button>
              </div>
            </form>
          @endif
        </div>

        {{-- Mode 2: manual --}}
        <form method="POST" action="{{ route('internal.competitions.matches.store', $competition) }}" class="space-y-4"
              x-show="mode === 'manual'" @if($creatorMode !== 'manual') x-cloak @endif
              x-data="{ busy: false, stage: @js((string) old('_form') === 'manual' ? (string) old('stage_id') : ''), home: @js((string) old('_form') === 'manual' ? (string) old('home_team_competition_id') : '') }"
              @submit="busy = true">
          @csrf
          <input type="hidden" name="_form" value="manual">
          @php $isManual = old('_form') === 'manual'; @endphp

          <div class="grid gap-3 sm:grid-cols-[1fr_auto_1fr] sm:items-end">
            <label class="{{ $labelClass }}">Tim tuan rumah {!! $requiredMark !!}
              <select name="home_team_competition_id" required x-model="home" class="{{ $fieldClass }}">
                <option value="">Pilih tim</option>
                @foreach($competition->teamCompetitions as $team)
                  <option value="{{ $team->id }}" @selected($isManual && (string) old('home_team_competition_id') === (string) $team->id)>{{ $team->team->name }}</option>
                @endforeach
              </select>
            </label>
            <span class="hidden pb-3 text-sm font-semibold text-muted sm:block" aria-hidden="true">vs</span>
            <label class="{{ $labelClass }}">Tim tamu {!! $requiredMark !!}
              <select name="away_team_competition_id" required class="{{ $fieldClass }}">
                <option value="">Pilih tim</option>
                @foreach($competition->teamCompetitions as $team)
                  <option value="{{ $team->id }}" :disabled="home === @js((string) $team->id)" @selected($isManual && (string) old('away_team_competition_id') === (string) $team->id)>{{ $team->team->name }}</option>
                @endforeach
              </select>
            </label>
          </div>
          @if($isManual) @error('away_team_competition_id')<p class="text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif

          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="{{ $labelClass }}">Mulai {!! $requiredMark !!}
              <input type="datetime-local" name="starts_at" required class="num {{ $fieldClass }}" value="{{ $isManual ? old('starts_at') : '' }}">
            </label>
            <label class="{{ $labelClass }}">Selesai (perkiraan)
              <input type="datetime-local" name="ends_at" class="num {{ $fieldClass }}" value="{{ $isManual ? old('ends_at') : '' }}">
            </label>
            <label class="{{ $labelClass }}">Tahap {!! $requiredMark !!}
              <select name="stage_id" required x-model="stage" class="{{ $fieldClass }}">
                <option value="">Pilih tahap</option>
                @foreach($competition->stages as $stage)
                  <option value="{{ $stage->id }}" @selected($isManual && (string) old('stage_id') === (string) $stage->id)>{{ $stage->name }}</option>
                @endforeach
              </select>
            </label>
            <label class="{{ $labelClass }}">Grup
              <select name="group_id" class="{{ $fieldClass }}">
                <option value="">Tanpa grup</option>
                @foreach($competition->groups as $group)
                  <option value="{{ $group->id }}" :disabled="stage !== '' && stage !== @js((string) $group->stage_id)" @selected($isManual && (string) old('group_id') === (string) $group->id)>{{ $group->name }}{{ $group->stage ? ' · '.$group->stage->name : '' }}</option>
                @endforeach
              </select>
            </label>
          </div>
          @if($isManual) @error('starts_at')<p class="text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif

          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="{{ $labelClass }}">Venue
              <select name="competition_venue_id" class="{{ $fieldClass }}">
                <option value="">Belum ditetapkan</option>
                @foreach($competition->competitionVenues as $venue)
                  <option value="{{ $venue->id }}" @selected($isManual && (string) old('competition_venue_id') === (string) $venue->id)>{{ $venue->venue->name }}</option>
                @endforeach
              </select>
            </label>
            <label class="{{ $labelClass }}">Versi aturan {!! $requiredMark !!}
              <select name="rule_set_id" required class="{{ $fieldClass }}">
                <option value="">Pilih versi aturan</option>
                @foreach($competition->ruleSets as $ruleSet)
                  <option value="{{ $ruleSet->id }}" @selected($isManual ? (string) old('rule_set_id') === (string) $ruleSet->id : $ruleSet->status === 'active')>Versi {{ $ruleSet->version }}{{ $ruleSet->status === 'active' ? ' (aktif)' : '' }}</option>
                @endforeach
              </select>
            </label>
            <label class="{{ $labelClass }}">Ronde (opsional)
              <input name="round_name" maxlength="80" placeholder="mis. Matchday 1" class="{{ $fieldClass }}" value="{{ $isManual ? old('round_name') : '' }}">
            </label>
            <label class="{{ $labelClass }}">Nomor laga (opsional)
              <input name="match_number" maxlength="40" placeholder="mis. A-01" class="{{ $fieldClass }}" value="{{ $isManual ? old('match_number') : '' }}">
            </label>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-subtle pt-4">
            <p class="text-xs text-muted">Waktu dalam zona {{ $timezoneSuffix }}. Jika selesai dikosongkan, sistem menganggap durasi 2 jam saat memeriksa bentrok.</p>
            <x-ui.button type="submit" class="min-h-12 px-6 text-sm" :disabled="$competition->ruleSets->isEmpty()" x-bind:disabled="busy || {{ $competition->ruleSets->isEmpty() ? 'true' : 'false' }}">
              <span x-text="busy ? 'Menyimpan…' : 'Simpan pertandingan'">Simpan pertandingan</span>
            </x-ui.button>
          </div>
        </form>

        {{-- Mode 3: round robin --}}
        @php $isRoundRobin = old('_form') === 'round_robin'; @endphp
        <form method="POST" action="{{ route('internal.competitions.matches.round-robin.store', $competition) }}" class="space-y-4"
              x-show="mode === 'round_robin'" @if($creatorMode !== 'round_robin') x-cloak @endif
              x-data="{
                busy: false,
                stage: @js($isRoundRobin ? (string) old('stage_id') : ''),
                group: @js($isRoundRobin ? (string) old('group_id') : ''),
                start: @js($isRoundRobin ? (string) old('starts_at') : ''),
                duration: {{ (int) ($isRoundRobin ? old('match_duration_minutes', $flowPlan['default_duration_minutes']) : $flowPlan['default_duration_minutes']) }},
                interval: {{ (int) ($isRoundRobin ? old('interval_minutes', 120) : 120) }},
                double: {{ $isRoundRobin && old('double_round_robin') ? 'true' : 'false' }},
                groupCounts: @js((object) $groupTeamCounts),
                leagueCount: {{ (int) $leagueTeamCount }},
                get teams() { return this.group ? (this.groupCounts[this.group] ?? 0) : this.leagueCount },
                get total() { const n = this.teams; const single = n * (n - 1) / 2; return this.double ? single * 2 : single },
                get lastStart() {
                  if (! this.start || this.total < 1) return '';
                  const d = new Date(this.start);
                  d.setMinutes(d.getMinutes() + (this.total - 1) * Number(this.interval));
                  return d.toLocaleString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                }
              }"
              @submit="busy = true">
          @csrf
          <input type="hidden" name="_form" value="round_robin">

          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="{{ $labelClass }}">Tahap grup / liga {!! $requiredMark !!}
              <select name="stage_id" required x-model="stage" @change="group = ''" class="{{ $fieldClass }}">
                <option value="">Pilih tahap</option>
                @foreach($competition->stages->where('stage_type', '!=', 'knockout') as $stage)
                  <option value="{{ $stage->id }}" @selected($isRoundRobin && (string) old('stage_id') === (string) $stage->id)>{{ $stage->name }}</option>
                @endforeach
              </select>
            </label>
            <label class="{{ $labelClass }}">Peserta
              <select name="group_id" x-model="group" class="{{ $fieldClass }}">
                <option value="">Semua tim peserta (format liga)</option>
                @foreach($competition->groups as $group)
                  <option value="{{ $group->id }}" :disabled="stage !== '' && stage !== @js((string) $group->stage_id)" @selected($isRoundRobin && (string) old('group_id') === (string) $group->id)>{{ $group->name }}{{ $group->stage ? ' · '.$group->stage->name : '' }} ({{ $groupTeamCounts[$group->id] ?? 0 }} tim)</option>
                @endforeach
              </select>
            </label>
            <label class="{{ $labelClass }}">Mulai laga pertama {!! $requiredMark !!}
              <input type="datetime-local" name="starts_at" required x-model="start" class="num {{ $fieldClass }}">
            </label>
          </div>

          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="{{ $labelClass }}">Durasi per laga (menit) {!! $requiredMark !!}
              <input type="number" name="match_duration_minutes" min="10" max="240" required x-model.number="duration" class="num {{ $fieldClass }}">
            </label>
            <label class="{{ $labelClass }}">Jarak antar laga (menit) {!! $requiredMark !!}
              <input type="number" name="interval_minutes" min="15" max="10080" required x-model.number="interval" class="num {{ $fieldClass }}">
            </label>
            <label class="{{ $labelClass }}">Venue
              <select name="competition_venue_id" class="{{ $fieldClass }}">
                <option value="">Belum ditetapkan</option>
                @foreach($competition->competitionVenues as $venue)
                  <option value="{{ $venue->id }}" @selected($isRoundRobin && (string) old('competition_venue_id') === (string) $venue->id)>{{ $venue->venue->name }}</option>
                @endforeach
              </select>
            </label>
            <label class="{{ $labelClass }}">Versi aturan {!! $requiredMark !!}
              <select name="rule_set_id" required class="{{ $fieldClass }}">
                <option value="">Pilih versi aturan</option>
                @foreach($competition->ruleSets as $ruleSet)
                  <option value="{{ $ruleSet->id }}" @selected($isRoundRobin ? (string) old('rule_set_id') === (string) $ruleSet->id : $ruleSet->status === 'active')>Versi {{ $ruleSet->version }}{{ $ruleSet->status === 'active' ? ' (aktif)' : '' }}</option>
                @endforeach
              </select>
            </label>
          </div>

          <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
            <input type="checkbox" name="double_round_robin" value="1" x-model="double" class="dsp-checkbox size-4">
            Dua putaran (kandang &amp; tandang)
          </label>

          <div class="flex flex-col gap-3 rounded-xl bg-page p-4 text-sm text-midnight sm:flex-row sm:items-center sm:justify-between" aria-live="polite">
            <div>
              <p class="num font-semibold" x-show="teams >= 2"><span x-text="teams"></span> tim → <span x-text="total"></span> pertandingan<span x-show="lastStart">, laga terakhir sekitar <span x-text="lastStart"></span> {{ $timezoneSuffix }}</span>.</p>
              <p class="text-muted" x-show="teams < 2">Peserta terpilih kurang dari 2 tim; round robin belum bisa dibuat.</p>
              <p class="mt-1 text-xs text-danger" x-show="Number(interval) < Number(duration)">Jarak antar laga lebih pendek dari durasi; laga di venue yang sama akan bentrok.</p>
            </div>
            <x-ui.button variant="secondary" type="submit" class="min-h-11 shrink-0 px-5 text-sm" x-bind:disabled="busy || teams < 2">
              <span x-text="busy ? 'Membuat jadwal…' : 'Buat jadwal round robin'">Buat jadwal round robin</span>
            </x-ui.button>
          </div>
        </form>

        {{-- Mode 4: knockout (dari klasemen / pilih manual) --}}
        @php
          $isKnockoutManual = old('_form') === 'knockout';
          $isKnockoutStandings = old('_form') === 'knockout_standings';
          $eligibleTeamIds = $competition->teamCompetitions
            ->whereIn('status', ['approved', 'active'])
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->values();
          $sourceStages = $standingsQualification['stages'] ?? [];
          $hasSourceStages = $sourceStages !== [];
          $defaultTargetStageId = $isKnockoutStandings
            ? (string) old('stage_id', '')
            : (string) ($nextKnockoutStage?->id ?? '');
          $defaultSourceStageId = $isKnockoutStandings
            ? (string) old('source_stage_id', '')
            : (string) ($standingsQualification['default_source_stage_id'] ?? '');
          $initialSourceStage = collect($sourceStages)->firstWhere('id', (int) $defaultSourceStageId) ?? ($sourceStages[0] ?? null);
          $defaultQuota = $isKnockoutStandings
            ? (int) old('qualifiers_per_group', $initialSourceStage['default_quota'] ?? 2)
            : (int) ($initialSourceStage['default_quota'] ?? 2);
          $defaultWildcards = $isKnockoutStandings
            ? (bool) old('allow_wildcards')
            : (bool) ($initialSourceStage['default_wildcards'] ?? false);
          $defaultPairingMode = $isKnockoutStandings
            ? (string) old('pairing_mode', $initialSourceStage['default_pairing_mode'] ?? 'cross_group')
            : (string) ($initialSourceStage['default_pairing_mode'] ?? 'cross_group');
        @endphp
        <div class="space-y-4" x-show="mode === 'knockout'" @if($creatorMode !== 'knockout') x-cloak @endif x-data="{ sourceMode: @js($knockoutSourceMode) }">
          @if($knockoutStages->isEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-midnight/30 bg-page p-3.5 text-sm text-midnight">
              <p>Belum ada tahap knockout di struktur kompetisi.</p>
              <x-ui.button variant="secondary" href="{{ route('internal.competitions.structure', $competition) }}#stages-heading" wire:navigate>
                <x-ui.icon name="plus" /> Tambah tahap bertipe knockout
              </x-ui.button>
            </div>
          @endif

          <div class="flex flex-wrap gap-2">
            <label for="ko-source-standings"
                   class="inline-flex min-h-11 items-center gap-2 rounded-full border px-4 text-xs font-semibold transition-colors"
                   :class="sourceMode === 'standings' ? 'border-midnight bg-page text-midnight' : 'border-line bg-white text-midnight hover:bg-page'">
              <input id="ko-source-standings" type="radio" name="ko_source_mode" value="standings" x-model="sourceMode" class="dsp-checkbox size-4" @disabled(! $hasSourceStages) @checked($knockoutSourceMode === 'standings')>
              <span>Dari klasemen</span>
            </label>
            <label for="ko-source-manual"
                   class="inline-flex min-h-11 items-center gap-2 rounded-full border px-4 text-xs font-semibold transition-colors"
                   :class="sourceMode === 'manual' ? 'border-midnight bg-page text-midnight' : 'border-line bg-white text-midnight hover:bg-page'">
              <input id="ko-source-manual" type="radio" name="ko_source_mode" value="manual" x-model="sourceMode" class="dsp-checkbox size-4" @checked($knockoutSourceMode === 'manual')>
              <span>Pilih manual</span>
            </label>
          </div>

          @if($hasSourceStages)
            <form method="POST" action="{{ route('internal.competitions.matches.bracket.standings.store', $competition) }}"
                  aria-label="Bangun bracket otomatis dari klasemen"
                  class="space-y-4"
                  x-show="sourceMode === 'standings'" @if($knockoutSourceMode !== 'standings') x-cloak @endif
                  x-data="{
                    busy: false,
                    baseUrl: @js($baseUrl),
                    hasKnockoutStage: {{ $knockoutStages->isNotEmpty() ? 'true' : 'false' }},
                    hasActiveRule: {{ $hasActiveRuleSet ? 'true' : 'false' }},
                    stages: @js($sourceStages),
                    targetStageId: @js($defaultTargetStageId),
                    sourceStageId: @js($defaultSourceStageId),
                    quota: {{ $defaultQuota }},
                    wildcards: {{ $defaultWildcards ? 'true' : 'false' }},
                    pairingMode: @js($defaultPairingMode),
                    get currentStage() { return this.stages.find(s => String(s.id) === String(this.sourceStageId)) || null; },
                    get effectiveMode() { return (! this.currentStage || ! this.currentStage.has_multi_groups) ? 'overall_seed' : (this.pairingMode || 'cross_group'); },
                    get basePlan() { return this.currentStage ? (this.currentStage.plans[this.quota + '_0_' + this.effectiveMode] || null) : null; },
                    get requiresWildcardChoice() { return Boolean(this.basePlan && ! this.basePlan.valid && this.basePlan.needs_wildcards); },
                    get activePlan() {
                      if (! this.currentStage) return null;
                      const wildKey = (this.requiresWildcardChoice && this.wildcards) ? '1' : '0';
                      return this.currentStage.plans[this.quota + '_' + wildKey + '_' + this.effectiveMode] || null;
                    },
                    get canSubmitStandings() {
                      return Boolean(this.hasKnockoutStage && this.hasActiveRule && this.targetStageId && this.currentStage && this.currentStage.is_complete && this.activePlan && this.activePlan.valid);
                    },
                    get disableReason() {
                      if (! this.hasKnockoutStage) return 'Tambahkan tahap bertipe knockout terlebih dahulu di halaman Struktur.';
                      if (! this.hasActiveRule) return 'Aktifkan versi aturan kompetisi terlebih dahulu.';
                      if (! this.targetStageId) return 'Pilih tahap knockout tujuan terlebih dahulu.';
                      if (! this.currentStage) return 'Pilih tahap sumber klasemen.';
                      if (this.currentStage.total_matches === 0) return 'Tahap ' + this.currentStage.name + ' belum memiliki pertandingan terjadwal.';
                      if (this.currentStage.pending_matches > 0) return 'Masih ada ' + this.currentStage.pending_matches + ' laga pada ' + this.currentStage.name + ' yang belum dikunci hasilnya.';
                      if (this.currentStage.unplayed_groups.length > 0) return 'Grup ' + this.currentStage.unplayed_groups.join(', ') + ' belum memiliki hasil laga yang dikunci.';
                      if (this.activePlan && ! this.activePlan.valid) return this.activePlan.error || 'Konfigurasi kuota lolos belum memenuhi ukuran bracket.';
                      return '';
                    },
                    syncStageDefaults() {
                      const stage = this.currentStage;
                      if (! stage) return;
                      this.quota = stage.default_quota;
                      this.wildcards = Boolean(stage.default_wildcards);
                      this.pairingMode = stage.default_pairing_mode;
                    }
                  }"
                  @submit="busy = true">
              @csrf
              <input type="hidden" name="_form" value="knockout_standings">

              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label for="ko-standings-target" class="{{ $labelClass }}">Tahap knockout tujuan {!! $requiredMark !!}</label>
                  <select id="ko-standings-target" name="stage_id" required x-model="targetStageId" class="{{ $fieldClass }}">
                    <option value="">Pilih tahap knockout</option>
                    @foreach($knockoutStages as $stage)
                      @php $alreadyBuilt = in_array($stage->id, $stagesWithBracket, true); @endphp
                      <option value="{{ $stage->id }}" @disabled($alreadyBuilt) @selected($defaultTargetStageId === (string) $stage->id)>{{ $stage->name }}{{ $alreadyBuilt ? ' (bracket sudah dibuat)' : '' }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <label for="ko-standings-source" class="{{ $labelClass }}">Ambil klasemen dari tahap {!! $requiredMark !!}</label>
                  <select id="ko-standings-source" name="source_stage_id" required x-model="sourceStageId" @change="syncStageDefaults()" class="{{ $fieldClass }}">
                    @foreach($sourceStages as $sStage)
                      <option value="{{ $sStage['id'] }}" @selected($defaultSourceStageId === (string) $sStage['id'])>
                        {{ $sStage['name'] }} ({{ $sStage['confirmed_matches'] }}/{{ $sStage['total_matches'] }} laga dikunci)
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label for="ko-standings-quota-select" class="{{ $labelClass }}">Tim lolos per grup / klasemen {!! $requiredMark !!}</label>
                  <select id="ko-standings-quota-select" name="qualifiers_per_group" x-model.number="quota" class="{{ $fieldClass }}">
                    @foreach(\App\Support\BracketEngine::QUALIFIER_CHOICES as $qOption)
                      <option value="{{ $qOption }}" x-show="currentStage && currentStage.quota_choices.includes({{ $qOption }})">{{ $qOption }} teratas</option>
                    @endforeach
                  </select>
                </div>
                <div x-show="currentStage && currentStage.has_multi_groups">
                  <label for="ko-standings-pairing" class="{{ $labelClass }}">Skema pemasangan</label>
                  <select id="ko-standings-pairing" name="pairing_mode" x-model="pairingMode" :disabled="! currentStage || ! currentStage.has_multi_groups" class="{{ $fieldClass }}">
                    <option value="cross_group">Silang grup (1A vs 2B)</option>
                    <option value="overall_seed">Peringkat performa keseluruhan</option>
                  </select>
                </div>
              </div>
              <input type="hidden" name="pairing_mode" value="overall_seed" :disabled="Boolean(currentStage && currentStage.has_multi_groups)">

              <div x-show="requiresWildcardChoice" x-cloak class="rounded-xl border border-line bg-page p-3">
                <label for="ko-allow-wildcards" class="flex min-h-11 items-start gap-2.5 text-xs text-midnight">
                  <input id="ko-allow-wildcards" type="checkbox" name="allow_wildcards" value="1" x-model="wildcards" class="dsp-checkbox mt-0.5 size-4">
                  <span>Genapkan ke <span class="num font-semibold" x-text="basePlan ? basePlan.target_size : ''"></span> tim dengan <span class="num font-semibold" x-text="basePlan ? basePlan.wildcard_count : ''"></span> peringkat terbaik lintas grup.</span>
                </label>
              </div>

              <div class="flex flex-col gap-3 rounded-xl bg-page p-4 text-sm sm:flex-row sm:items-center sm:justify-between" aria-live="polite">
                <div class="space-y-1">
                  <p class="num text-xs font-semibold text-midnight" x-show="activePlan && activePlan.valid">
                    <span x-text="activePlan ? activePlan.target_size + ' tim lolos' : ''"></span> · <span x-text="activePlan ? activePlan.rounds_summary : ''"></span>
                  </p>
                  <p x-show="disableReason !== ''" x-text="disableReason" class="text-xs text-muted"></p>
                </div>
                <x-ui.button variant="secondary" type="submit" class="min-h-11 shrink-0 px-5 text-sm" x-bind:disabled="busy || ! canSubmitStandings">
                  <span x-text="busy ? 'Membangun bracket…' : 'Bangun bracket dari klasemen'">Bangun bracket dari klasemen</span>
                </x-ui.button>
              </div>
            </form>
          @endif

          <form method="POST" action="{{ route('internal.competitions.matches.bracket.store', $competition) }}"
                aria-label="Bangun bracket dengan memilih tim manual"
                class="space-y-4"
                x-show="sourceMode === 'manual'" @if($knockoutSourceMode !== 'manual') x-cloak @endif
                x-data="{
                  busy: false,
                  selected: @js($isKnockoutManual ? collect(old('team_ids', []))->map(fn ($id) => (string) $id)->values() : []),
                  eligible: @js($eligibleTeamIds),
                  get count() { return this.selected.length },
                  get valid() { return @js(\App\Support\BracketEngine::SUPPORTED_BRACKET_SIZES).includes(this.count) }
                }"
                @submit="busy = true">
            @csrf
            <input type="hidden" name="_form" value="knockout">

            <div>
              <label for="ko-manual-target" class="{{ $labelClass }}">Tahap knockout {!! $requiredMark !!}</label>
              <select id="ko-manual-target" name="stage_id" required class="{{ $fieldClass }}">
                <option value="">Pilih tahap knockout</option>
                @foreach($knockoutStages as $stage)
                  @php $alreadyBuilt = in_array($stage->id, $stagesWithBracket, true); @endphp
                  <option value="{{ $stage->id }}" @disabled($alreadyBuilt) @selected($isKnockoutManual && (string) old('stage_id') === (string) $stage->id)>{{ $stage->name }}{{ $alreadyBuilt ? ' (bracket sudah dibuat)' : '' }}</option>
                @endforeach
              </select>
            </div>

            <div class="space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="{{ $labelClass }}">Tim peserta ({{ \App\Support\BracketEngine::sizeLabel() }} tim) {!! $requiredMark !!}</span>
                <div class="flex gap-2">
                  <button type="button" class="inline-flex min-h-11 items-center rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page" @click="selected = [...eligible]">Pilih semua</button>
                  <button type="button" class="inline-flex min-h-11 items-center rounded-full border border-line px-3.5 text-xs font-semibold text-midnight hover:bg-page" @click="selected = []">Kosongkan</button>
                </div>
              </div>
              @if($competition->teamCompetitions->isNotEmpty())
                <div class="grid max-h-56 gap-2 overflow-y-auto rounded-xl border border-line-subtle p-3 sm:grid-cols-2 lg:grid-cols-3">
                  @foreach($competition->teamCompetitions as $team)
                    @php $isEligible = in_array($team->status, ['approved', 'active'], true); @endphp
                    <label for="ko-manual-team-{{ $team->id }}" @class(['flex min-h-11 items-center gap-2.5 rounded-xl border border-line-subtle bg-page/50 px-3 py-2 text-sm', 'cursor-pointer hover:border-midnight/40' => $isEligible, 'text-muted' => ! $isEligible])>
                      <input id="ko-manual-team-{{ $team->id }}" type="checkbox" name="team_ids[]" value="{{ $team->id }}" x-model="selected" class="dsp-checkbox size-4" @disabled(! $isEligible)>
                      <span class="min-w-0 flex-1 truncate">{{ $team->team->name }}</span>
                    </label>
                  @endforeach
                </div>
              @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-page p-4 text-sm">
              <p class="num font-semibold text-midnight">Terpilih <span x-text="count"></span> tim <span class="font-normal text-muted" x-show="! valid">(pilih {{ \App\Support\BracketEngine::sizeLabel() }})</span></p>
              <x-ui.button variant="secondary" type="submit" class="min-h-11 px-5 text-sm" :disabled="$knockoutStages->isEmpty()" x-bind:disabled="busy || ! valid || {{ $knockoutStages->isEmpty() ? 'true' : 'false' }}">
                <span x-text="busy ? 'Membangun bracket…' : 'Bangun bracket'">Bangun bracket</span>
              </x-ui.button>
            </div>
          </form>
        </div>
      </div>
    </section>
  @endif

  {{-- ===================== KONTEN UTAMA (FULL WIDTH) ===================== --}}
  @if($activeView === 'bracket')
    <section class="space-y-6" aria-labelledby="bracket-view-heading">
      <div>
        <h2 id="bracket-view-heading" class="text-lg font-semibold text-midnight">Bracket sistem gugur</h2>
        <p class="mt-0.5 text-sm text-muted">Pemenang maju otomatis ke ronde berikutnya hingga Final &amp; Juara. Ronde dan tim yang gugur otomatis ditandai.</p>
      </div>

      @if($brackets->isEmpty())
        <x-ui.empty-state title="Bracket belum dibuat" text="Gunakan tombol Buat alur otomatis untuk membangun penyisihan hingga Final sekaligus, atau bangun bracket secara manual.">
          @if($canUpdate)
            <x-ui.button type="button" @click="openCreator(hasMatches ? 'knockout' : 'auto_flow')">
              {{ ! $flowPlan['has_existing_matches'] ? 'Buat alur otomatis' : 'Bangun bracket' }}
            </x-ui.button>
          @endif
        </x-ui.empty-state>
      @else
        @foreach($brackets as $bracket)
          <article class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="bracket-{{ $bracket['stage']->id }}">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-line-subtle pb-4">
              <div>
                <p class="label">Bagan Sistem Gugur</p>
                <h3 id="bracket-{{ $bracket['stage']->id }}" class="display mt-1 text-3xl text-midnight">{{ $bracket['label'] }}</h3>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                @if($bracket['champion'])
                  <p class="on-dark inline-flex items-center gap-2 rounded-full bg-midnight px-4 py-2 text-sm font-semibold text-white">
                    <span class="text-on-dark-muted">Juara</span> <span class="text-lime">{{ $bracket['champion'] }}</span>
                  </p>
                @else
                  <p class="rounded-full bg-page px-4 py-2 text-xs font-semibold text-muted">Juara belum ditentukan</p>
                @endif
                @if(! empty($bracket['third_place_winner']))
                  <p class="inline-flex items-center gap-2 rounded-full border border-line bg-page px-4 py-2 text-xs font-semibold text-midnight">
                    <span class="text-muted">Juara 3</span> <span>{{ $bracket['third_place_winner'] }}</span>
                  </p>
                @endif
              </div>
            </div>
            <x-match.bracket navigate
              :rounds="$bracket['rounds']"
              :published="$competition->event->status === 'published'"
              :source-labels="$bracket['source_labels']"
              :slot-labels="$bracket['slot_labels']"
              :third-place-match="$bracket['third_place_match'] ?? null"
              :timezone="$eventTimezone"
              :timezone-suffix="$timezoneSuffix"
              :match-url="fn ($match) => route('internal.scores.show', $match)"
              match-url-label="Konsol Skor"
              match-url-icon="whistle"
              :secondary-url="$canUpdate ? fn ($match) => route('internal.competitions.matches.index', [$competition, 'tahap' => $match->stage_id]).'#pertandingan-'.$match->id : null"
              secondary-url-label="Atur jadwal"
              :label="'Bracket '.$bracket['label']" />
          </article>
        @endforeach
      @endif
    </section>
  @else
    <section id="daftar-pertandingan" class="space-y-4" aria-labelledby="match-list-heading">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 id="match-list-heading" class="text-lg font-semibold text-midnight">Daftar pertandingan</h2>
          <p class="num mt-0.5 text-sm text-muted">
            @if($matches->total() > 0)
              Menampilkan {{ $matches->firstItem() }}–{{ $matches->lastItem() }} dari {{ $matches->total() }} pertandingan{{ $hasActiveFilter ? ' (difilter)' : '' }}
            @else
              Belum ada pertandingan{{ $hasActiveFilter ? ' yang cocok dengan filter' : '' }}
            @endif
          </p>
        </div>
      </div>

      {{-- Filter ringkas satu baris --}}
      <form method="GET" action="{{ $baseUrl }}" class="flex flex-wrap items-end gap-3 rounded-card border border-line bg-white p-4" aria-label="Filter pertandingan">
        <label class="{{ $labelClass }} min-w-44 flex-1">Tahap
          <select name="tahap" class="{{ $fieldClass }}">
            <option value="">Semua tahap</option>
            @foreach($competition->stages as $stage)
              <option value="{{ $stage->id }}" @selected($filters['stage'] === $stage->id)>{{ $stage->name }}</option>
            @endforeach
          </select>
        </label>
        <label class="{{ $labelClass }} min-w-44 flex-1">Status
          <select name="status" class="{{ $fieldClass }}">
            <option value="">Semua status</option>
            @foreach($statusOptions as $statusValue => $statusLabel)
              <option value="{{ $statusValue }}" @selected($filters['status'] === $statusValue)>{{ $statusLabel }}</option>
            @endforeach
          </select>
        </label>
        <label class="flex min-h-12 items-center gap-2 text-sm font-medium text-midnight">
          <input type="checkbox" name="perlu_dilengkapi" value="1" class="dsp-checkbox size-4" @checked($filters['needs_attention'])>
          Perlu dilengkapi
        </label>
        <div class="flex gap-2">
          <x-ui.button variant="secondary" type="submit" class="min-h-12 px-5 text-sm">Terapkan</x-ui.button>
          @if($hasActiveFilter)
            <x-ui.icon-button icon="rotate-ccw" label="Reset filter pertandingan" href="{{ $baseUrl }}#daftar-pertandingan" wire:navigate class="self-center" />
          @endif
        </div>
      </form>

      @if($matches->isEmpty())
        @if($hasActiveFilter)
          <x-ui.empty-state title="Tidak ada pertandingan yang cocok" text="Ubah atau reset filter untuk melihat pertandingan lain.">
            <x-ui.button variant="secondary" :href="$baseUrl" wire:navigate>Reset filter</x-ui.button>
          </x-ui.empty-state>
        @else
          <x-ui.empty-state title="Belum ada jadwal pertandingan" text="Buat seluruh jadwal dari tahap awal sampai Final & Juara cukup satu kali klik.">
            @if($canUpdate)
              <x-ui.button type="button" @click="openCreator('auto_flow')">Buat alur otomatis</x-ui.button>
            @endif
          </x-ui.empty-state>
        @endif
      @else
        <div class="space-y-6">
          @foreach($matchDays as $day)
            <section class="space-y-3" aria-label="{{ $day['label'] }}">
              <h3 class="flex flex-wrap items-center gap-2 text-sm font-semibold text-midnight">
                {{ $day['label'] }}
                @if($day['is_today'])
                  <span class="rounded-full bg-lime px-2.5 py-0.5 text-xs font-bold text-midnight">Hari ini</span>
                @endif
                <span class="num text-xs font-medium text-muted">· {{ $day['matches']->count() }} laga</span>
              </h3>

              @foreach($day['matches'] as $match)
                @php
                  $hasScore = $match->is_result_confirmed || in_array($match->status, ['live', 'break', 'finished', 'suspended'], true);
                  $isDecided = $match->is_result_confirmed && $match->winner_team_competition_id !== null;
                  $homeWon = $isDecided && $match->winner_team_competition_id === $match->home_team_competition_id;
                  $awayWon = $isDecided && $match->winner_team_competition_id === $match->away_team_competition_id;
                  $issues = $match->status === 'cancelled' ? [] : array_values(array_filter([
                    $match->starts_at === null ? 'Waktu belum ditetapkan' : null,
                    $match->competition_venue_id === null ? 'Venue belum ditetapkan' : null,
                    (int) $match->active_operators_count === 0 ? 'Operator belum ditugaskan' : null,
                  ]));
                  $activeOperators = $match->assignments->where('status', 'active');
                  $isEditingThis = (string) old('_match_id') === (string) $match->id;
                  $slotPair = $slotLabels[$match->id] ?? null;
                  $sourcePrefix = $match->stage?->stage_type === 'placement' ? 'Kalah ' : 'Pemenang ';
                  $homeLabel = $match->homeTeam?->team?->name
                    ?: ($match->source_home_match_id
                        ? $sourcePrefix.($match->sourceHomeMatch?->match_number ?: 'laga sebelumnya')
                        : ($slotPair['home'] ?? 'Peserta belum ditentukan'));
                  $awayLabel = $match->awayTeam?->team?->name
                    ?: ($match->source_away_match_id
                        ? $sourcePrefix.($match->sourceAwayMatch?->match_number ?: 'laga sebelumnya')
                        : ($slotPair['away'] ?? 'Peserta belum ditentukan'));
                @endphp
                <article id="pertandingan-{{ $match->id }}" @class([
                  'rounded-card border',
                  'border-line-subtle bg-page/50' => $match->is_result_confirmed,
                  'border-line bg-white' => ! $match->is_result_confirmed && $issues === [],
                  'border-midnight/40 bg-white' => ! $match->is_result_confirmed && $issues !== [],
                ])>
                  <div class="grid gap-4 p-4 sm:grid-cols-[4.5rem_1fr] sm:p-5 lg:grid-cols-[4.5rem_1fr_auto] lg:items-center">
                    <div class="flex items-baseline gap-2 sm:block">
                      @if($match->starts_at)
                        <p @class(['display num text-3xl', 'text-muted' => $match->is_result_confirmed, 'text-midnight' => ! $match->is_result_confirmed])>{{ $match->starts_at->timezone($eventTimezone)->format('H.i') }}</p>
                        <p class="text-xs font-semibold text-muted">{{ $timezoneSuffix }}</p>
                      @else
                        <p class="display text-3xl text-muted" aria-label="Waktu belum ditetapkan">--.--</p>
                      @endif
                    </div>

                    <div class="min-w-0">
                      <div class="flex flex-wrap items-center gap-2">
                        <x-match.status-badge :status="$match->status" />
                        @if($match->is_result_confirmed)
                          <span class="inline-flex items-center rounded-full bg-success/10 px-2 py-0.5 text-[11px] font-semibold text-success">✓ Terkunci</span>
                        @endif
                        <span class="text-xs font-medium text-muted">
                          {{ $match->stage->name }}{{ $match->group ? ' · '.$match->group->name : '' }}{{ $match->round_name ? ' · '.$match->round_name : '' }}{{ $match->match_number ? ' · #'.$match->match_number : '' }}
                        </span>
                      </div>

                      <p class="mt-2 flex flex-wrap items-center gap-x-2 text-base font-semibold text-midnight">
                        <span @class([
                          'italic font-medium text-muted' => ! $match->homeTeam?->team,
                          'line-through font-normal text-muted' => $awayWon,
                        ])>{{ $homeLabel }}</span>
                        @if($hasScore)
                          <span class="inline-flex flex-col items-center">
                            <span class="num rounded-lg border border-line-subtle bg-white px-2.5 py-0.5 text-midnight">{{ $match->home_score ?? 0 }} – {{ $match->away_score ?? 0 }}</span>
                            @if($match->hasPenaltyShootout())
                              <span class="num mt-0.5 text-[11px] font-semibold text-muted">PK {{ $match->home_penalty_score }} – {{ $match->away_penalty_score }}</span>
                            @endif
                          </span>
                        @else
                          <span class="text-sm font-medium text-muted">vs</span>
                        @endif
                        <span @class([
                          'italic font-medium text-muted' => ! $match->awayTeam?->team,
                          'line-through font-normal text-muted' => $homeWon,
                        ])>{{ $awayLabel }}</span>
                      </p>

                      <p class="mt-1 text-xs text-muted">
                        {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}
                        · Operator: {{ $activeOperators->isNotEmpty() ? $activeOperators->pluck('user.name')->join(', ') : 'belum ada' }}
                      </p>

                      @if($issues !== [] && ! $match->is_result_confirmed)
                        <ul class="mt-2 flex flex-wrap gap-1.5" aria-label="Perlu dilengkapi">
                          @foreach($issues as $issue)
                            <li class="inline-flex items-center gap-1 rounded-full border border-midnight/25 bg-page px-2.5 py-0.5 text-xs font-semibold text-midnight"><span aria-hidden="true">!</span> {{ $issue }}</li>
                          @endforeach
                        </ul>
                      @endif
                    </div>

                    <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-1 lg:justify-end">
                      <a href="{{ route('internal.competitions.matches.lineup', $match) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-full border border-line bg-white px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">DSP</a>
                      @if($competition->sport->code !== 'volleyball')
                        <a href="{{ route('internal.scores.summary.show', $match) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-full border border-line bg-white px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">Match Summary</a>
                      @endif
                      <a href="{{ route('internal.scores.show', $match) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-full bg-lime px-4 text-xs font-semibold text-midnight hover:bg-lime-hover">Konsol Skor</a>
                    </div>
                  </div>

                  <details class="border-t border-line-subtle px-4 pb-4 sm:px-5"
                           x-data
                           x-init="if (window.location.hash === '#pertandingan-{{ $match->id }}') { $el.open = true }"
                           @if($isEditingThis || ($issues !== [] && $filters['needs_attention'])) open @endif>
                    <summary class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-semibold text-midnight">
                      {{ $issues !== [] && ! $match->is_result_confirmed ? 'Lengkapi jadwal & operator' : 'Atur jadwal & operator' }}
                    </summary>
                    <div class="mt-2 space-y-5">
                      @if(! $canUpdate)
                        <p class="text-sm text-muted">Anda hanya memiliki akses lihat untuk kompetisi ini.</p>
                      @elseif($match->is_result_confirmed)
                        <p class="rounded-xl bg-white p-3 text-sm text-muted">Hasil sudah dikonfirmasi, sehingga jadwal tidak dapat diubah lagi.</p>
                      @else
                        <form method="POST" action="{{ route('internal.competitions.matches.update', [$competition, $match]) }}" class="space-y-4">
                          @csrf @method('PUT')
                          <input type="hidden" name="_match_id" value="{{ $match->id }}">
                          <input type="hidden" name="stage_id" value="{{ $match->stage_id }}">
                          <input type="hidden" name="group_id" value="{{ $match->group_id }}">
                          <input type="hidden" name="rule_set_id" value="{{ $match->rule_set_id }}">
                          <input type="hidden" name="home_team_competition_id" value="{{ $match->home_team_competition_id }}">
                          <input type="hidden" name="away_team_competition_id" value="{{ $match->away_team_competition_id }}">

                          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <label class="{{ $labelClass }}">Mulai {!! $requiredMark !!}
                              <input type="datetime-local" name="starts_at" required class="num {{ $fieldClass }}"
                                     value="{{ $isEditingThis ? old('starts_at') : $match->starts_at?->timezone($eventTimezone)->format('Y-m-d\TH:i') }}">
                              @if($isEditingThis) @error('starts_at')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror @endif
                            </label>
                            <label class="{{ $labelClass }}">Selesai (perkiraan)
                              <input type="datetime-local" name="ends_at" class="num {{ $fieldClass }}"
                                     value="{{ $isEditingThis ? old('ends_at') : $match->ends_at?->timezone($eventTimezone)->format('Y-m-d\TH:i') }}">
                              @if($isEditingThis) @error('ends_at')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror @endif
                            </label>
                            <label class="{{ $labelClass }}">Venue
                              <select name="competition_venue_id" class="{{ $fieldClass }}">
                                <option value="">Belum ditetapkan</option>
                                @foreach($competition->competitionVenues as $venue)
                                  <option value="{{ $venue->id }}" @selected((string) ($isEditingThis ? old('competition_venue_id') : $match->competition_venue_id) === (string) $venue->id)>{{ $venue->venue->name }}</option>
                                @endforeach
                              </select>
                              @if($isEditingThis) @error('competition_venue_id')<span class="mt-1 block text-xs font-semibold text-danger">{{ $message }}</span>@enderror @endif
                            </label>
                            <label class="{{ $labelClass }}">Status jadwal
                              <select name="status" class="{{ $fieldClass }}">
                                @foreach(['scheduled' => 'Terjadwal', 'postponed' => 'Ditunda', 'cancelled' => 'Dibatalkan'] as $value => $label)
                                  <option value="{{ $value }}" @selected(($isEditingThis ? old('status') : $match->status) === $value)>{{ $label }}</option>
                                @endforeach
                              </select>
                            </label>
                            <label class="{{ $labelClass }}">Ronde
                              <input name="round_name" maxlength="80" placeholder="mis. Matchday 1" class="{{ $fieldClass }}" value="{{ $isEditingThis ? old('round_name') : $match->round_name }}">
                            </label>
                            <label class="{{ $labelClass }}">Nomor pertandingan
                              <input name="match_number" maxlength="40" placeholder="mis. A-01" class="{{ $fieldClass }}" value="{{ $isEditingThis ? old('match_number') : $match->match_number }}">
                            </label>
                          </div>

                          <x-ui.button variant="secondary" type="submit" class="min-h-11 px-5 text-xs">Simpan perubahan</x-ui.button>
                        </form>

                        <div class="space-y-3 border-t border-line-subtle pt-4">
                          <h4 class="label">Operator pertandingan</h4>
                          @if($match->assignments->isNotEmpty())
                            <ul class="divide-y divide-line-subtle rounded-xl border border-line-subtle bg-white text-sm">
                              @foreach($match->assignments as $assignment)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-3 py-1.5">
                                  <span class="font-medium text-midnight">{{ $assignment->user->name }}
                                    <span @class(['ml-1 rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-lime text-midnight' => $assignment->status === 'active', 'bg-line-subtle text-muted' => $assignment->status !== 'active'])>{{ $assignmentLabels[$assignment->status] ?? $assignment->status }}</span>
                                  </span>
                                  @if($assignment->status === 'active')
                                    <form method="POST" action="{{ route('internal.competitions.matches.operators.revoke', [$competition, $match, $assignment]) }}">
                                      @csrf
                                      <x-ui.icon-button icon="user-x" variant="danger" type="submit" :label="'Cabut operator '.$assignment->user->name" />
                                    </form>
                                  @endif
                                </li>
                              @endforeach
                            </ul>
                          @else
                            <p class="text-xs text-muted">Belum ada operator. Tugaskan minimal satu operator agar skor bisa diinput saat pertandingan.</p>
                          @endif
                          <form method="POST" action="{{ route('internal.competitions.matches.operators.store', [$competition, $match]) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <label class="{{ $labelClass }} min-w-48 flex-1">Tambah operator {!! $requiredMark !!}
                              <select name="user_id" required class="{{ $fieldClass }}">
                                <option value="">Pilih pengguna</option>
                                @foreach($operators as $operator)
                                  <option value="{{ $operator->id }}">{{ $operator->name }}</option>
                                @endforeach
                              </select>
                            </label>
                            <x-ui.button variant="secondary" type="submit" class="min-h-12 px-5 text-xs">Tugaskan</x-ui.button>
                          </form>
                        </div>
                      @endif
                    </div>
                  </details>
                </article>
              @endforeach
            </section>
          @endforeach
        </div>
        <div>{{ $matches->fragment('daftar-pertandingan')->links('admin.pagination') }}</div>
      @endif
    </section>
  @endif
</div>
@endsection
