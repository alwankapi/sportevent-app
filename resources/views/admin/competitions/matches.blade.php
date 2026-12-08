@extends('layouts.admin')
@section('content')
@php
  $fieldClass = 'mt-1.5 min-h-12 w-full rounded-xl border border-line bg-white px-3 text-[15px] text-midnight';
  $labelClass = 'block text-sm font-semibold text-midnight';
  $requiredMark = '<span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>';
  $readyCount = collect($readiness)->where('ready', true)->count();
  $allReady = $readyCount === count($readiness);
  $hasActiveFilter = $filters['stage'] !== null || $filters['status'] !== null || $filters['needs_attention'];
  $hasActiveRuleSet = $competition->ruleSets->contains('status', 'active');
  $assignmentLabels = ['active' => 'Aktif', 'revoked' => 'Dicabut'];
  $statusOptions = ['scheduled' => 'Terjadwal', 'live' => 'LIVE', 'break' => 'Istirahat', 'finished' => 'Selesai', 'postponed' => 'Ditunda', 'cancelled' => 'Dibatalkan', 'suspended' => 'Dihentikan sementara'];
  $baseUrl = route('internal.competitions.matches.index', $competition);
@endphp
<div class="space-y-6">
  <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="{{ route('internal.competitions.structure', $competition) }}">← Kembali ke struktur kompetisi</a>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-admin.competition-tabs :competition="$competition" active="matches" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  {{-- Checklist kesiapan: item yang belum lengkap adalah tautan langsung ke bagian yang perlu dilengkapi. --}}
  <section class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="readiness-heading">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div class="min-w-0">
        <p class="label">Kesiapan Publikasi</p>
        <h2 id="readiness-heading" class="display mt-2 text-3xl text-midnight">Checklist kesiapan jadwal</h2>
        <p class="mt-1 text-sm text-muted">
          {{ $allReady ? 'Semua syarat terpenuhi. Jadwal siap dipublikasikan.' : 'Klik item yang belum lengkap untuk langsung menuju bagian yang perlu diisi.' }}
        </p>
      </div>
      <div class="flex shrink-0 flex-col items-start gap-2 sm:items-end">
        <span class="num inline-flex items-center rounded-full bg-page px-4 py-2 text-sm font-semibold text-midnight">{{ $readyCount }}/{{ count($readiness) }} terpenuhi</span>
        <div class="h-2 w-40 overflow-hidden rounded-full bg-line-subtle" role="progressbar" aria-label="Kemajuan kesiapan" aria-valuemin="0" aria-valuemax="{{ count($readiness) }}" aria-valuenow="{{ $readyCount }}">
          <div class="h-full rounded-full bg-midnight" style="width: {{ count($readiness) ? round($readyCount / count($readiness) * 100) : 0 }}%"></div>
        </div>
      </div>
    </div>
    <ul class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
      @foreach($readiness as $item)
        <li class="min-w-0">
          @if($item['ready'])
            <div class="flex h-full flex-col items-start gap-3 rounded-[22px] border border-line-subtle bg-page p-4 text-sm">
              <span class="inline-flex items-center gap-1 rounded-full bg-lime px-3 py-1 text-xs font-semibold text-midnight"><span aria-hidden="true">✓</span> Siap</span>
              <div class="space-y-1">
                <h3 class="font-semibold text-midnight">{{ $item['label'] }}</h3>
                <p class="num text-sm leading-relaxed text-muted">{{ $item['detail'] }}</p>
              </div>
            </div>
          @elseif($item['action_url'])
            <a href="{{ $item['action_url'] }}" class="group flex h-full flex-col items-start gap-3 rounded-[22px] border border-midnight/30 bg-white p-4 text-sm transition-colors hover:border-midnight hover:bg-page">
              <span class="inline-flex items-center gap-1 rounded-full bg-line-subtle px-3 py-1 text-xs font-semibold text-midnight"><span aria-hidden="true">!</span> Perlu dilengkapi</span>
              <span class="space-y-1">
                <span class="block font-semibold text-midnight">{{ $item['label'] }}</span>
                <span class="num block text-sm leading-relaxed text-muted">{{ $item['detail'] }}</span>
              </span>
              <span class="mt-auto inline-flex items-center gap-1 text-sm font-semibold text-midnight underline group-hover:no-underline">
                {{ $item['action_label'] }} <span aria-hidden="true">→</span>
              </span>
            </a>
          @else
            <div class="flex h-full flex-col items-start gap-3 rounded-[22px] border border-line-subtle bg-page p-4 text-sm">
              <span class="inline-flex items-center gap-1 rounded-full bg-line-subtle px-3 py-1 text-xs font-semibold text-midnight"><span aria-hidden="true">!</span> Perlu dilengkapi</span>
              <div class="space-y-1">
                <h3 class="font-semibold text-midnight">{{ $item['label'] }}</h3>
                <p class="num text-sm leading-relaxed text-muted">{{ $item['detail'] }}</p>
              </div>
            </div>
          @endif
        </li>
      @endforeach
    </ul>
  </section>

  {{-- Ringkasan cepat --}}
  <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach([
      ['Total pertandingan', $summary['total'], null],
      ['Akan datang', $summary['upcoming'], null],
      ['Selesai', $summary['finished'], null],
      ['Perlu dilengkapi', $summary['needs_attention'], $summary['needs_attention'] > 0 ? $baseUrl.'?perlu_dilengkapi=1#daftar-pertandingan' : null],
    ] as [$statLabel, $statValue, $statUrl])
      <div class="rounded-[22px] border border-line bg-white p-4">
        <dt class="text-xs font-semibold text-muted">{{ $statLabel }}</dt>
        <dd class="mt-1 flex items-end justify-between gap-2">
          <span class="display num text-4xl text-midnight">{{ $statValue }}</span>
          @if($statUrl)
            <a href="{{ $statUrl }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-midnight underline hover:text-muted">Lihat</a>
          @endif
        </dd>
      </div>
    @endforeach
  </dl>

  @if($canUpdate && $readyStandingsStage && $nextKnockoutStage)
    <section class="flex flex-col gap-4 rounded-card border border-midnight/30 bg-white p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="next-stage-ready-heading">
      <div class="min-w-0">
        <p class="label">Transisi Tahap</p>
        <h2 id="next-stage-ready-heading" class="mt-1 text-lg font-semibold text-midnight">
          {{ $readyStandingsStage['name'] }} selesai: siap membangun bracket {{ $nextKnockoutStage->name }}
        </h2>
        <p class="num mt-1 text-sm text-muted">
          Seluruh {{ $readyStandingsStage['confirmed_matches'] }} pertandingan pada {{ $readyStandingsStage['name'] }} sudah dikunci hasilnya. Ambil tim lolos otomatis dari klasemen ke tahap berikutnya.
        </p>
      </div>
      <x-ui.button variant="secondary" :href="$baseUrl.'?buat=knockout&sumber=klasemen#buat-jadwal'" class="shrink-0">
        Ambil tim lolos ke bracket
      </x-ui.button>
    </section>
  @endif

  {{-- Pilihan tampilan --}}
  <nav aria-label="Tampilan jadwal" class="inline-flex rounded-full border border-line bg-white p-1">
    @foreach(['jadwal' => ['Daftar jadwal', $summary['total']], 'bracket' => ['Bracket knockout', $brackets->count()]] as $viewKey => [$viewLabel, $viewCount])
      <a href="{{ $viewKey === 'jadwal' ? $baseUrl : $baseUrl.'?tampilan=bracket' }}"
         @if($activeView === $viewKey) aria-current="page" @endif
         @class([
           'inline-flex min-h-11 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors',
           'bg-midnight text-white' => $activeView === $viewKey,
           'text-midnight hover:bg-page' => $activeView !== $viewKey,
         ])>
        {{ $viewLabel }}
        <span @class(['num rounded-full px-2 py-0.5 text-xs', 'bg-lime text-midnight' => $activeView === $viewKey, 'bg-page text-midnight' => $activeView !== $viewKey])>{{ $viewCount }}</span>
      </a>
    @endforeach
  </nav>

  @if($activeView === 'bracket')
    {{-- ===================== TAMPILAN BRACKET ===================== --}}
    <section class="space-y-6" aria-labelledby="bracket-view-heading">
      <div>
        <h2 id="bracket-view-heading" class="text-lg font-semibold text-midnight">Bracket knockout</h2>
        <p class="mt-1 text-sm text-muted">Pemenang otomatis maju ke ronde berikutnya setelah hasil pertandingan dikonfirmasi. Geser ke samping untuk melihat seluruh ronde.</p>
      </div>

      @if($knockoutStages->isEmpty())
        <x-ui.empty-state title="Belum ada tahap knockout" text="Tambahkan tahap bertipe knockout di struktur kompetisi agar bracket bisa dibangun.">
          <x-ui.button variant="secondary" :href="route('internal.competitions.structure', $competition).'#stages-heading'">Tambah tahap knockout</x-ui.button>
        </x-ui.empty-state>
      @else
        @foreach($brackets as $bracket)
          <article class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="bracket-{{ $bracket['stage']->id }}">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
              <div>
                <p class="label">Tahap knockout</p>
                <h3 id="bracket-{{ $bracket['stage']->id }}" class="display mt-1 text-3xl text-midnight">{{ $bracket['stage']->name }}</h3>
              </div>
              @if($bracket['champion'])
                <p class="inline-flex items-center gap-2 rounded-full bg-midnight px-4 py-2 text-sm font-semibold text-white on-dark">
                  <span class="text-on-dark-muted">Juara</span> <span class="text-lime">{{ $bracket['champion'] }}</span>
                </p>
              @else
                <p class="rounded-full bg-page px-4 py-2 text-sm font-semibold text-muted">Juara belum ditentukan</p>
              @endif
            </div>
            <x-match.bracket
              :rounds="$bracket['rounds']"
              :published="$competition->event->status === 'published'"
              :source-labels="$bracket['source_labels']"
              :timezone="$eventTimezone"
              :timezone-suffix="$timezoneSuffix"
              :match-url="fn ($match) => route('internal.scores.show', $match)"
              match-url-label="Konsol Skor"
              :secondary-url="$canUpdate ? fn ($match) => route('internal.competitions.matches.index', [$competition, 'tahap' => $match->stage_id]).'#pertandingan-'.$match->id : null"
              secondary-url-label="Atur jadwal"
              :label="'Bracket '.$bracket['stage']->name" />
          </article>
        @endforeach

        @php
          $stagesWithoutBracket = $knockoutStages->whereNotIn('id', $stagesWithBracket);
          $hasQualifyingSource = ! empty($standingsQualification['stages']);
        @endphp
        @if($stagesWithoutBracket->isNotEmpty())
          <x-ui.empty-state
            :title="$brackets->isEmpty() ? 'Bracket belum dibangun' : 'Tahap knockout tanpa bracket'"
            :text="'Tahap: '.$stagesWithoutBracket->pluck('name')->join(', ').'. '.($hasQualifyingSource ? 'Ambil tim lolos otomatis dari klasemen grup/liga atau pilih peserta secara manual.' : 'Pilih tim peserta untuk membangun bracket secara otomatis.')">
            @if($canUpdate)
              <x-ui.button :href="$baseUrl.'?buat=knockout'.($hasQualifyingSource ? '&sumber=klasemen' : '').'#buat-jadwal'">
                {{ $hasQualifyingSource ? 'Ambil tim lolos ke bracket' : 'Bangun bracket' }}
              </x-ui.button>
            @endif
          </x-ui.empty-state>
        @endif
      @endif
    </section>
  @else
    {{-- ===================== TAMPILAN DAFTAR JADWAL ===================== --}}
    <div class="grid items-start gap-6 xl:grid-cols-[1fr_26rem]">
      <section id="daftar-pertandingan" class="min-w-0 space-y-4" aria-labelledby="match-list-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
          <div>
            <h2 id="match-list-heading" class="text-lg font-semibold text-midnight">Daftar pertandingan</h2>
            <p class="num mt-0.5 text-sm text-muted">
              @if($matches->total() > 0)
                Menampilkan {{ $matches->firstItem() }}–{{ $matches->lastItem() }} dari {{ $matches->total() }} pertandingan{{ $hasActiveFilter ? ' (difilter)' : '' }}
              @else
                Tidak ada pertandingan{{ $hasActiveFilter ? ' yang cocok dengan filter' : '' }}
              @endif
            </p>
          </div>
          @if($canUpdate)
            <a href="#buat-jadwal" class="inline-flex min-h-11 items-center rounded-full border border-line bg-white px-4 text-sm font-semibold text-midnight hover:bg-line-subtle xl:hidden">+ Buat jadwal</a>
          @endif
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ $baseUrl }}" class="flex flex-wrap items-end gap-3 rounded-card border border-line bg-white p-4" aria-label="Filter pertandingan">
          <label class="{{ $labelClass }} min-w-40 flex-1">Tahap
            <select name="tahap" class="{{ $fieldClass }}">
              <option value="">Semua tahap</option>
              @foreach($competition->stages as $stage)
                <option value="{{ $stage->id }}" @selected($filters['stage'] === $stage->id)>{{ $stage->name }}</option>
              @endforeach
            </select>
          </label>
          <label class="{{ $labelClass }} min-w-40 flex-1">Status
            <select name="status" class="{{ $fieldClass }}">
              <option value="">Semua status</option>
              @foreach($statusOptions as $statusValue => $statusLabel)
                <option value="{{ $statusValue }}" @selected($filters['status'] === $statusValue)>{{ $statusLabel }}</option>
              @endforeach
            </select>
          </label>
          <label class="flex min-h-12 items-center gap-2 text-sm font-medium text-midnight">
            <input type="checkbox" name="perlu_dilengkapi" value="1" class="size-4" @checked($filters['needs_attention'])>
            Hanya yang perlu dilengkapi
          </label>
          <div class="flex gap-2">
            <x-ui.button variant="secondary" type="submit" class="min-h-12 px-5">Terapkan</x-ui.button>
            @if($hasActiveFilter)
              <a href="{{ $baseUrl }}#daftar-pertandingan" class="inline-flex min-h-12 items-center px-2 text-sm font-semibold text-midnight underline hover:text-muted">Reset</a>
            @endif
          </div>
        </form>

        @if($matches->isEmpty())
          @if($hasActiveFilter)
            <x-ui.empty-state title="Tidak ada pertandingan yang cocok" text="Ubah atau reset filter untuk melihat pertandingan lain.">
              <x-ui.button variant="secondary" :href="$baseUrl">Reset filter</x-ui.button>
            </x-ui.empty-state>
          @else
            <x-ui.empty-state title="Belum ada jadwal pertandingan" text="Pilih cara membuat jadwal di panel “Buat jadwal”: satu pertandingan manual, round robin untuk liga/grup, atau bracket knockout.">
              @if($canUpdate)
                <x-ui.button :href="'#buat-jadwal'">Buat jadwal pertama</x-ui.button>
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
                    $issues = $match->status === 'cancelled' ? [] : array_values(array_filter([
                      $match->starts_at === null ? 'Waktu belum ditetapkan' : null,
                      $match->competition_venue_id === null ? 'Venue belum ditetapkan' : null,
                      (int) $match->active_operators_count === 0 ? 'Operator belum ditugaskan' : null,
                    ]));
                    $activeOperators = $match->assignments->where('status', 'active');
                    $isEditingThis = (string) old('_match_id') === (string) $match->id;
                    $homeLabel = $match->homeTeam?->team?->name
                      ?: ($match->source_home_match_id ? 'Pemenang '.($match->sourceHomeMatch?->match_number ?: 'laga sebelumnya') : 'Peserta belum ditentukan');
                    $awayLabel = $match->awayTeam?->team?->name
                      ?: ($match->source_away_match_id ? 'Pemenang '.($match->sourceAwayMatch?->match_number ?: 'laga sebelumnya') : 'Peserta belum ditentukan');
                  @endphp
                  <article id="pertandingan-{{ $match->id }}" @class([
                    'rounded-card border bg-white',
                    'border-line' => $issues === [],
                    'border-midnight/40' => $issues !== [],
                  ])>
                    <div class="grid gap-4 p-4 sm:grid-cols-[4.5rem_1fr] sm:p-5 lg:grid-cols-[4.5rem_1fr_auto] lg:items-center">
                      <div class="flex items-baseline gap-2 sm:block">
                        @if($match->starts_at)
                          <p class="display num text-3xl text-midnight">{{ $match->starts_at->timezone($eventTimezone)->format('H.i') }}</p>
                          <p class="text-xs font-semibold text-muted">{{ $timezoneSuffix }}</p>
                        @else
                          <p class="display text-3xl text-muted" aria-label="Waktu belum ditetapkan">--.--</p>
                        @endif
                      </div>

                      <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                          <x-match.status-badge :status="$match->status" />
                          <span class="text-xs font-medium text-muted">
                            {{ $match->stage->name }}{{ $match->group ? ' · '.$match->group->name : '' }}{{ $match->round_name ? ' · '.$match->round_name : '' }}{{ $match->match_number ? ' · #'.$match->match_number : '' }}
                          </span>
                        </div>
                        <p class="mt-2 flex flex-wrap items-center gap-x-2 text-base font-semibold text-midnight">
                          <span @class(['italic font-medium text-muted' => ! $match->homeTeam?->team])>{{ $homeLabel }}</span>
                          @if($hasScore)
                            <span class="num rounded-lg bg-page px-2 py-0.5">{{ $match->home_score ?? 0 }} – {{ $match->away_score ?? 0 }}</span>
                          @else
                            <span class="text-sm font-medium text-muted">vs</span>
                          @endif
                          <span @class(['italic font-medium text-muted' => ! $match->awayTeam?->team])>{{ $awayLabel }}</span>
                        </p>
                        <p class="mt-1 text-xs text-muted">
                          {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}
                          · Operator: {{ $activeOperators->isNotEmpty() ? $activeOperators->pluck('user.name')->join(', ') : 'belum ada' }}
                        </p>
                        @if($issues !== [])
                          <ul class="mt-2 flex flex-wrap gap-1.5" aria-label="Perlu dilengkapi">
                            @foreach($issues as $issue)
                              <li class="inline-flex items-center gap-1 rounded-full border border-midnight/30 bg-page px-2.5 py-0.5 text-xs font-semibold text-midnight"><span aria-hidden="true">!</span> {{ $issue }}</li>
                            @endforeach
                          </ul>
                        @endif
                      </div>

                      <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-1 lg:justify-end">
                        <a href="{{ route('internal.competitions.matches.lineup', $match) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">DSP</a>
                        <a href="{{ route('internal.scores.show', $match) }}" class="inline-flex min-h-11 items-center rounded-full bg-lime px-4 text-xs font-semibold text-midnight hover:bg-lime-hover">Konsol Skor</a>
                      </div>
                    </div>

                    <details class="border-t border-line-subtle px-4 pb-4 sm:px-5"
                             x-data
                             x-init="if (window.location.hash === '#pertandingan-{{ $match->id }}') { $el.open = true }"
                             @if($isEditingThis || ($issues !== [] && $filters['needs_attention'])) open @endif>
                      <summary class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm font-semibold text-midnight">
                        {{ $issues !== [] ? 'Lengkapi jadwal & operator' : 'Atur jadwal & operator' }}
                      </summary>
                      <div class="mt-2 space-y-5">
                        @if(! $canUpdate)
                          <p class="text-sm text-muted">Anda hanya memiliki akses lihat untuk kompetisi ini.</p>
                        @elseif($match->is_result_confirmed)
                          <p class="rounded-xl bg-page p-3 text-sm text-muted">Hasil sudah dikonfirmasi, sehingga jadwal tidak dapat diubah lagi.</p>
                        @else
                          <form method="POST" action="{{ route('internal.competitions.matches.update', [$competition, $match]) }}" class="space-y-4">
                            @csrf @method('PUT')
                            <input type="hidden" name="_match_id" value="{{ $match->id }}">
                            <input type="hidden" name="stage_id" value="{{ $match->stage_id }}">
                            <input type="hidden" name="group_id" value="{{ $match->group_id }}">
                            <input type="hidden" name="rule_set_id" value="{{ $match->rule_set_id }}">
                            <input type="hidden" name="home_team_competition_id" value="{{ $match->home_team_competition_id }}">
                            <input type="hidden" name="away_team_competition_id" value="{{ $match->away_team_competition_id }}">

                            <fieldset class="grid gap-4 sm:grid-cols-2">
                              <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted">Waktu &amp; tempat</legend>
                              <label class="{{ $labelClass }}">Mulai {!! $requiredMark !!}
                                <input type="datetime-local" name="starts_at" required class="num {{ $fieldClass }}"
                                       value="{{ $isEditingThis ? old('starts_at') : $match->starts_at?->timezone($eventTimezone)->format('Y-m-d\TH:i') }}">
                                @if($isEditingThis) @error('starts_at')<span class="mt-1 block text-sm font-medium text-danger">{{ $message }}</span>@enderror @endif
                              </label>
                              <label class="{{ $labelClass }}">Selesai (perkiraan)
                                <input type="datetime-local" name="ends_at" class="num {{ $fieldClass }}"
                                       value="{{ $isEditingThis ? old('ends_at') : $match->ends_at?->timezone($eventTimezone)->format('Y-m-d\TH:i') }}">
                                @if($isEditingThis) @error('ends_at')<span class="mt-1 block text-sm font-medium text-danger">{{ $message }}</span>@enderror @endif
                              </label>
                              <label class="{{ $labelClass }}">Venue
                                <select name="competition_venue_id" class="{{ $fieldClass }}">
                                  <option value="">Belum ditetapkan</option>
                                  @foreach($competition->competitionVenues as $venue)
                                    <option value="{{ $venue->id }}" @selected((string) ($isEditingThis ? old('competition_venue_id') : $match->competition_venue_id) === (string) $venue->id)>{{ $venue->venue->name }}</option>
                                  @endforeach
                                </select>
                                @if($isEditingThis) @error('competition_venue_id')<span class="mt-1 block text-sm font-medium text-danger">{{ $message }}</span>@enderror @endif
                              </label>
                              <label class="{{ $labelClass }}">Status jadwal
                                <select name="status" class="{{ $fieldClass }}">
                                  @foreach(['scheduled' => 'Terjadwal', 'postponed' => 'Ditunda', 'cancelled' => 'Dibatalkan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($isEditingThis ? old('status') : $match->status) === $value)>{{ $label }}</option>
                                  @endforeach
                                </select>
                              </label>
                            </fieldset>

                            <fieldset class="grid gap-4 sm:grid-cols-2">
                              <legend class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted">Identitas laga</legend>
                              <label class="{{ $labelClass }}">Ronde
                                <input name="round_name" maxlength="80" placeholder="mis. Matchday 1" class="{{ $fieldClass }}" value="{{ $isEditingThis ? old('round_name') : $match->round_name }}">
                              </label>
                              <label class="{{ $labelClass }}">Nomor pertandingan
                                <input name="match_number" maxlength="40" placeholder="mis. A-01" class="{{ $fieldClass }}" value="{{ $isEditingThis ? old('match_number') : $match->match_number }}">
                              </label>
                            </fieldset>

                            <x-ui.button variant="secondary" type="submit" class="min-h-11 px-5 text-sm">Simpan perubahan</x-ui.button>
                          </form>

                          <div class="space-y-3 border-t border-line-subtle pt-4">
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-muted">Operator pertandingan</h4>
                            @if($match->assignments->isNotEmpty())
                              <ul class="divide-y divide-line-subtle rounded-xl border border-line-subtle text-sm">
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
                              <p class="text-sm text-muted">Belum ada operator. Tugaskan minimal satu operator agar skor bisa diinput saat pertandingan.</p>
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
                              <x-ui.button variant="secondary" type="submit" class="min-h-12 px-5 text-sm">Tugaskan</x-ui.button>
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
          <div>{{ $matches->fragment('daftar-pertandingan')->links() }}</div>
        @endif
      </section>

      @if($canUpdate)
        {{-- ===================== PANEL BUAT JADWAL ===================== --}}
        <section id="buat-jadwal" class="rounded-card border border-line bg-white p-5 sm:p-6 xl:sticky xl:top-6 xl:max-h-[calc(100vh-3rem)] xl:overflow-y-auto"
                 aria-labelledby="creator-heading" x-data="{ mode: @js($creatorMode) }">
          <p class="label">Buat jadwal</p>
          <h2 id="creator-heading" class="mt-1 text-lg font-semibold text-midnight">Pilih cara membuat jadwal</h2>

          <fieldset class="mt-4">
            <legend class="visually-hidden">Cara membuat jadwal</legend>
            <div class="grid gap-2">
              @foreach([
                'manual' => ['Satu pertandingan', 'Tambah laga satu per satu, mis. laga persahabatan atau susulan.'],
                'round_robin' => ['Liga / grup (round robin)', 'Semua tim saling bertemu; waktu laga diatur otomatis.'],
                'knockout' => ['Sistem gugur (bracket)', 'Ambil tim lolos otomatis dari klasemen grup/liga atau pilih berdasarkan seed.'],
              ] as $modeKey => [$modeTitle, $modeText])
                <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-[22px] border p-3 transition-colors"
                       :class="mode === @js($modeKey) ? 'border-midnight bg-page' : 'border-line hover:bg-page'">
                  <input type="radio" name="creator_mode" value="{{ $modeKey }}" x-model="mode" class="mt-1 size-4" @checked($creatorMode === $modeKey)>
                  <span>
                    <span class="block text-sm font-semibold text-midnight">{{ $modeTitle }}</span>
                    <span class="block text-xs text-muted">{{ $modeText }}</span>
                  </span>
                </label>
              @endforeach
            </div>
          </fieldset>

          @if(! $hasActiveRuleSet)
            <p class="mt-4 rounded-xl border border-midnight/30 bg-page p-3 text-sm text-midnight">
              Belum ada versi aturan aktif.
              <a href="{{ route('internal.competitions.rules.index', $competition) }}#ruleset-form-heading" class="font-semibold underline">Buat atau aktifkan aturan</a>
              terlebih dahulu sebelum menjadwalkan pertandingan.
            </p>
          @endif

          {{-- Mode: manual --}}
          <form method="POST" action="{{ route('internal.competitions.matches.store', $competition) }}" class="mt-5 space-y-4 border-t border-line-subtle pt-5"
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

            <div class="grid gap-4 sm:grid-cols-2">
              <label class="{{ $labelClass }}">Mulai {!! $requiredMark !!}
                <input type="datetime-local" name="starts_at" required class="num {{ $fieldClass }}" value="{{ $isManual ? old('starts_at') : '' }}">
              </label>
              <label class="{{ $labelClass }}">Selesai (perkiraan)
                <input type="datetime-local" name="ends_at" class="num {{ $fieldClass }}" value="{{ $isManual ? old('ends_at') : '' }}">
              </label>
            </div>
            <p class="-mt-2 text-xs text-muted">Waktu dalam zona {{ $timezoneSuffix }}. Jika selesai dikosongkan, sistem menganggap durasi 2 jam saat memeriksa bentrok.</p>
            @if($isManual) @error('starts_at')<p class="text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif

            <div class="grid gap-4 sm:grid-cols-2">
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
                    <option value="{{ $group->id }}" :disabled="stage !== '' && stage !== @js((string) $group->stage_id)" @selected($isManual && (string) old('group_id') === (string) $group->id)>{{ $group->name }}{{ $group->stage ? ' — '.$group->stage->name : '' }}</option>
                  @endforeach
                </select>
              </label>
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
            </div>

            <details class="rounded-xl border border-line-subtle px-3" @if($isManual && (old('round_name') || old('match_number'))) open @endif>
              <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-midnight">Ronde &amp; nomor laga (opsional)</summary>
              <div class="grid gap-4 pb-3 sm:grid-cols-2">
                <label class="{{ $labelClass }}">Ronde<input name="round_name" maxlength="80" placeholder="mis. Matchday 1" class="{{ $fieldClass }}" value="{{ $isManual ? old('round_name') : '' }}"></label>
                <label class="{{ $labelClass }}">Nomor pertandingan<input name="match_number" maxlength="40" placeholder="mis. A-01" class="{{ $fieldClass }}" value="{{ $isManual ? old('match_number') : '' }}"></label>
              </div>
            </details>

            <x-ui.button type="submit" class="w-full" :disabled="$competition->ruleSets->isEmpty()" x-bind:disabled="busy || {{ $competition->ruleSets->isEmpty() ? 'true' : 'false' }}">
              <span x-text="busy ? 'Menyimpan…' : 'Simpan pertandingan'">Simpan pertandingan</span>
            </x-ui.button>
            @if($competition->ruleSets->isEmpty())
              <p class="text-xs text-muted">Tombol nonaktif karena kompetisi belum memiliki versi aturan.</p>
            @endif
          </form>

          {{-- Mode: round robin --}}
          @php $isRoundRobin = old('_form') === 'round_robin'; @endphp
          <form method="POST" action="{{ route('internal.competitions.matches.round-robin.store', $competition) }}" class="mt-5 space-y-4 border-t border-line-subtle pt-5"
                x-show="mode === 'round_robin'" @if($creatorMode !== 'round_robin') x-cloak @endif
                x-data="{
                  busy: false,
                  stage: @js($isRoundRobin ? (string) old('stage_id') : ''),
                  group: @js($isRoundRobin ? (string) old('group_id') : ''),
                  start: @js($isRoundRobin ? (string) old('starts_at') : ''),
                  duration: {{ (int) ($isRoundRobin ? old('match_duration_minutes', 90) : 90) }},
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
                  <option value="{{ $group->id }}" :disabled="stage !== '' && stage !== @js((string) $group->stage_id)" @selected($isRoundRobin && (string) old('group_id') === (string) $group->id)>{{ $group->name }}{{ $group->stage ? ' — '.$group->stage->name : '' }} ({{ $groupTeamCounts[$group->id] ?? 0 }} tim)</option>
                @endforeach
              </select>
            </label>
            <label class="{{ $labelClass }}">Mulai laga pertama {!! $requiredMark !!}
              <input type="datetime-local" name="starts_at" required x-model="start" class="num {{ $fieldClass }}">
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="{{ $labelClass }}">Durasi per laga (menit) {!! $requiredMark !!}
                <input type="number" name="match_duration_minutes" min="10" max="240" required x-model.number="duration" class="num {{ $fieldClass }}">
              </label>
              <label class="{{ $labelClass }}">Jarak antar laga (menit) {!! $requiredMark !!}
                <input type="number" name="interval_minutes" min="15" max="10080" required x-model.number="interval" class="num {{ $fieldClass }}">
              </label>
            </div>
            <p class="-mt-2 text-xs text-muted">Jarak dihitung dari waktu mulai satu laga ke laga berikutnya. Contoh: 1440 menit = satu laga per hari.</p>
            <div class="grid gap-4 sm:grid-cols-2">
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
              <input type="checkbox" name="double_round_robin" value="1" x-model="double" class="size-4">
              Dua putaran (kandang &amp; tandang)
            </label>

            <div class="rounded-xl bg-page p-3 text-sm text-midnight" aria-live="polite">
              <p class="font-semibold">Pratinjau</p>
              <p class="num mt-1" x-show="teams >= 2"><span x-text="teams"></span> tim → <span x-text="total"></span> pertandingan<span x-show="lastStart">, laga terakhir dimulai sekitar <span x-text="lastStart"></span> {{ $timezoneSuffix }}</span>.</p>
              <p class="mt-1 text-muted" x-show="teams < 2">Peserta terpilih kurang dari 2 tim; round robin belum bisa dibuat.</p>
              <p class="mt-1 text-muted" x-show="Number(interval) < Number(duration)">Perhatian: jarak antar laga lebih pendek dari durasi, laga di venue yang sama akan bentrok.</p>
            </div>

            <x-ui.button variant="secondary" type="submit" class="w-full" x-bind:disabled="busy || teams < 2">
              <span x-text="busy ? 'Membuat jadwal…' : 'Buat jadwal round robin'">Buat jadwal round robin</span>
            </x-ui.button>
          </form>

          {{-- Mode: knockout --}}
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
          <div class="mt-5 space-y-4 border-t border-line-subtle pt-5"
               x-show="mode === 'knockout'" @if($creatorMode !== 'knockout') x-cloak @endif
               x-data="{ sourceMode: @js($knockoutSourceMode) }">

            @if($knockoutStages->isEmpty())
              <p class="rounded-xl border border-midnight/30 bg-page p-3 text-sm text-midnight">
                Belum ada tahap knockout.
                <a href="{{ route('internal.competitions.structure', $competition) }}#stages-heading" class="font-semibold underline">Tambah tahap bertipe knockout</a>
                di struktur kompetisi.
              </p>
            @endif

            <fieldset>
              <legend class="{{ $labelClass }}">Sumber peserta bracket</legend>
              <div class="mt-1.5 grid grid-cols-2 gap-2">
                <label for="ko-source-standings"
                       class="flex min-h-11 items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                       :class="sourceMode === 'standings' ? 'border-midnight bg-page text-midnight' : 'border-line bg-white text-midnight hover:bg-page'">
                  <input id="ko-source-standings" type="radio" name="ko_source_mode" value="standings" x-model="sourceMode" class="size-4" @disabled(! $hasSourceStages) @checked($knockoutSourceMode === 'standings')>
                  <span>Dari klasemen</span>
                </label>
                <label for="ko-source-manual"
                       class="flex min-h-11 items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                       :class="sourceMode === 'manual' ? 'border-midnight bg-page text-midnight' : 'border-line bg-white text-midnight hover:bg-page'">
                  <input id="ko-source-manual" type="radio" name="ko_source_mode" value="manual" x-model="sourceMode" class="size-4" @checked($knockoutSourceMode === 'manual')>
                  <span>Pilih manual</span>
                </label>
              </div>
              @if(! $hasSourceStages)
                <p class="mt-1.5 text-xs text-muted">Belum ada tahap grup atau liga pada kompetisi ini, gunakan pemilihan tim manual.</p>
              @endif
            </fieldset>

            @if($hasSourceStages)
              {{-- Sub-mode: otomatis dari klasemen --}}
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
                      get currentStage() {
                        return this.stages.find(s => String(s.id) === String(this.sourceStageId)) || null;
                      },
                      get effectiveMode() {
                        if (! this.currentStage || ! this.currentStage.has_multi_groups) {
                          return 'overall_seed';
                        }
                        return this.pairingMode || 'cross_group';
                      },
                      get basePlan() {
                        if (! this.currentStage) return null;
                        return this.currentStage.plans[this.quota + '_0_' + this.effectiveMode] || null;
                      },
                      get requiresWildcardChoice() {
                        return Boolean(this.basePlan && ! this.basePlan.valid && this.basePlan.needs_wildcards);
                      },
                      get activePlan() {
                        if (! this.currentStage) return null;
                        const wildKey = (this.requiresWildcardChoice && this.wildcards) ? '1' : '0';
                        return this.currentStage.plans[this.quota + '_' + wildKey + '_' + this.effectiveMode] || null;
                      },
                      get canSubmitStandings() {
                        return Boolean(
                          this.hasKnockoutStage
                          && this.hasActiveRule
                          && this.targetStageId
                          && this.currentStage
                          && this.currentStage.is_complete
                          && this.activePlan
                          && this.activePlan.valid
                        );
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

                <div>
                  <label for="ko-standings-target" class="{{ $labelClass }}">Tahap knockout tujuan {!! $requiredMark !!}</label>
                  <select id="ko-standings-target" name="stage_id" required x-model="targetStageId" class="{{ $fieldClass }}"
                          @if($isKnockoutStandings && $errors->has('stage_id')) aria-invalid="true" aria-describedby="ko-standings-target-error" @endif>
                    <option value="">Pilih tahap knockout</option>
                    @foreach($knockoutStages as $stage)
                      @php $alreadyBuilt = in_array($stage->id, $stagesWithBracket, true); @endphp
                      <option value="{{ $stage->id }}" @disabled($alreadyBuilt) @selected($defaultTargetStageId === (string) $stage->id)>{{ $stage->name }}{{ $alreadyBuilt ? ' (bracket sudah dibuat)' : '' }}</option>
                    @endforeach
                  </select>
                  @if($isKnockoutStandings) @error('stage_id')<p id="ko-standings-target-error" class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif
                </div>

                <div>
                  <label for="ko-standings-source" class="{{ $labelClass }}">Ambil klasemen dari tahap {!! $requiredMark !!}</label>
                  <select id="ko-standings-source" name="source_stage_id" required x-model="sourceStageId" @change="syncStageDefaults()" class="{{ $fieldClass }}"
                          @if($isKnockoutStandings && $errors->has('source_stage_id')) aria-invalid="true" aria-describedby="ko-standings-source-error" @endif>
                    @foreach($sourceStages as $sStage)
                      <option value="{{ $sStage['id'] }}" @selected($defaultSourceStageId === (string) $sStage['id'])>
                        {{ $sStage['name'] }} ({{ $sStage['group_count'] > 0 ? $sStage['group_count'].' grup · ' : '' }}{{ $sStage['confirmed_matches'] }}/{{ $sStage['total_matches'] }} laga dikunci)
                      </option>
                    @endforeach
                  </select>
                  @if($isKnockoutStandings) @error('source_stage_id')<p id="ko-standings-source-error" class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif
                </div>

                <fieldset x-show="currentStage" @if($isKnockoutStandings && $errors->has('qualifiers_per_group')) aria-describedby="ko-standings-quota-error" @endif>
                  <legend class="{{ $labelClass }}">
                    <span x-text="currentStage && currentStage.has_multi_groups ? 'Tim lolos per grup' : 'Jumlah tim teratas lolos'">Tim lolos per grup</span> {!! $requiredMark !!}
                  </legend>
                  <div class="mt-1.5 grid grid-cols-2 gap-2">
                    @foreach([1, 2, 3, 4, 8, 16] as $qOption)
                      <label for="ko-quota-{{ $qOption }}"
                             x-show="currentStage && currentStage.quota_choices.includes({{ $qOption }})"
                             class="flex min-h-11 items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-semibold transition-colors"
                             :class="Number(quota) === {{ $qOption }} ? 'border-midnight bg-page text-midnight' : 'border-line bg-white text-midnight hover:bg-page'">
                        <input id="ko-quota-{{ $qOption }}" type="radio" name="qualifiers_per_group" value="{{ $qOption }}" x-model.number="quota" class="size-4"
                               :disabled="! currentStage || ! currentStage.quota_choices.includes({{ $qOption }})">
                        <span class="num" x-text="currentStage && currentStage.has_multi_groups ? '{{ $qOption }} teratas / grup' : '{{ $qOption }} teratas'">{{ $qOption }} teratas</span>
                      </label>
                    @endforeach
                  </div>
                  @if($isKnockoutStandings) @error('qualifiers_per_group')<p id="ko-standings-quota-error" class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif
                </fieldset>

                <div x-show="requiresWildcardChoice" x-cloak class="rounded-xl border border-line bg-page p-3">
                  <label for="ko-allow-wildcards" class="flex min-h-11 items-start gap-2.5 text-xs text-midnight">
                    <input id="ko-allow-wildcards" type="checkbox" name="allow_wildcards" value="1" x-model="wildcards" class="mt-0.5 size-4">
                    <span>
                      <span class="block font-semibold">
                        Genapkan ke <span class="num" x-text="basePlan ? basePlan.target_size : ''"></span> tim dengan <span class="num" x-text="basePlan ? basePlan.wildcard_count : ''"></span> peringkat terbaik berikutnya
                      </span>
                      <span class="mt-0.5 block text-muted">Diurutkan lintas grup memakai aturan poin dan selisih skor aktif, serta dipisah dari rekan satu grup di babak pertama.</span>
                    </span>
                  </label>
                </div>

                <fieldset x-show="currentStage && currentStage.has_multi_groups">
                  <legend class="{{ $labelClass }}">Skema pemasangan babak pertama</legend>
                  <div class="mt-1.5 grid gap-2">
                    <label for="ko-pairing-cross"
                           class="flex min-h-11 items-start gap-2.5 rounded-xl border p-3 text-xs transition-colors"
                           :class="pairingMode === 'cross_group' ? 'border-midnight bg-page' : 'border-line bg-white hover:bg-page'">
                      <input id="ko-pairing-cross" type="radio" name="pairing_mode" value="cross_group" x-model="pairingMode" class="mt-0.5 size-4"
                             :disabled="! currentStage || ! currentStage.has_multi_groups">
                      <span>
                        <span class="block font-semibold text-midnight">Silang grup (1A vs 2B)</span>
                        <span class="block text-muted">Juara grup bertemu peringkat bawah grup lain; tim satu grup berada di bagan berlawanan.</span>
                      </span>
                    </label>
                    <label for="ko-pairing-overall"
                           class="flex min-h-11 items-start gap-2.5 rounded-xl border p-3 text-xs transition-colors"
                           :class="pairingMode === 'overall_seed' ? 'border-midnight bg-page' : 'border-line bg-white hover:bg-page'">
                      <input id="ko-pairing-overall" type="radio" name="pairing_mode" value="overall_seed" x-model="pairingMode" class="mt-0.5 size-4"
                             :disabled="! currentStage || ! currentStage.has_multi_groups">
                      <span>
                        <span class="block font-semibold text-midnight">Peringkat performa keseluruhan</span>
                        <span class="block text-muted">Seluruh tim lolos diurutkan berdasarkan peringkat grup, poin, dan tiebreaker kompetisi.</span>
                      </span>
                    </label>
                  </div>
                </fieldset>
                <input type="hidden" name="pairing_mode" value="overall_seed" :disabled="Boolean(currentStage && currentStage.has_multi_groups)">

                {{-- Pratinjau kelolosan --}}
                <div class="space-y-3 rounded-xl border border-line-subtle bg-page p-3.5 text-sm text-midnight" aria-live="polite">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">Pratinjau kelolosan</p>
                    <template x-if="currentStage && currentStage.is_complete">
                      <span class="num inline-flex items-center gap-1 rounded-full bg-lime px-2.5 py-0.5 text-xs font-semibold text-midnight">
                        <span aria-hidden="true">✓</span> <span x-text="currentStage.confirmed_matches + '/' + currentStage.total_matches + ' laga dikunci'"></span>
                      </span>
                    </template>
                    <template x-if="currentStage && ! currentStage.is_complete">
                      <span class="num inline-flex items-center gap-1 rounded-full border border-midnight/30 bg-white px-2.5 py-0.5 text-xs font-semibold text-midnight">
                        <span aria-hidden="true">!</span> <span x-text="currentStage.confirmed_matches + '/' + currentStage.total_matches + ' laga dikunci'"></span>
                      </span>
                    </template>
                  </div>

                  <template x-if="currentStage && ! currentStage.is_complete">
                    <div class="rounded-xl border border-midnight/30 bg-white p-3 text-xs text-midnight">
                      <p x-show="currentStage.total_matches === 0">
                        Belum ada pertandingan pada tahap ini. Jadwalkan dan selesaikan pertandingan terlebih dahulu.
                      </p>
                      <p x-show="currentStage.total_matches > 0 && currentStage.pending_matches > 0" class="num">
                        Masih ada <strong x-text="currentStage.pending_matches"></strong> pertandingan yang belum dikunci hasilnya. Pratinjau di bawah menggunakan klasemen sementara saat ini.
                      </p>
                      <p x-show="currentStage.total_matches > 0 && currentStage.pending_matches === 0 && currentStage.unplayed_groups.length > 0">
                        Grup <strong x-text="currentStage.unplayed_groups.join(', ')"></strong> belum memiliki hasil pertandingan yang dikunci.
                      </p>
                      <a x-show="currentStage.total_matches > 0" :href="baseUrl + '?tahap=' + currentStage.id + '#daftar-pertandingan'"
                         class="mt-1.5 inline-flex min-h-11 items-center font-semibold text-midnight underline hover:text-muted">
                        Lihat pertandingan tahap ini
                      </a>
                    </div>
                  </template>

                  <template x-if="activePlan && activePlan.valid">
                    <div class="space-y-2.5">
                      <p class="num text-xs font-medium text-muted">
                        <strong class="text-midnight" x-text="activePlan.target_size + ' tim lolos'"></strong>
                        <span x-show="activePlan.wildcard_rank_label" x-text="' (termasuk ' + activePlan.wildcard_rank_label + ')'"></span>
                        · <span x-text="activePlan.rounds_summary"></span>
                      </p>
                      <ol class="space-y-2">
                        <template x-for="pair in activePlan.pairings" :key="pair.match_number">
                          <li class="rounded-xl border border-line bg-white p-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2 text-muted">
                              <span class="font-semibold text-midnight" x-text="pair.round_name"></span>
                              <span class="num font-medium" x-text="'#' + pair.match_number"></span>
                            </div>
                            <div class="mt-1.5 space-y-1">
                              <div class="flex items-baseline justify-between gap-2">
                                <span class="truncate font-semibold text-midnight" x-text="pair.home_name"></span>
                                <span class="num shrink-0 text-muted" x-text="pair.home_meta"></span>
                              </div>
                              <div class="flex items-baseline justify-between gap-2">
                                <span class="truncate font-semibold text-midnight" x-text="pair.away_name"></span>
                                <span class="num shrink-0 text-muted" x-text="pair.away_meta"></span>
                              </div>
                            </div>
                          </li>
                        </template>
                      </ol>
                    </div>
                  </template>

                  <template x-if="activePlan && ! activePlan.valid">
                    <p class="text-xs text-muted" x-text="activePlan.error"></p>
                  </template>
                </div>

                <details class="rounded-xl border border-line-subtle px-3" @if($isKnockoutStandings && (old('starts_at') || old('competition_venue_id'))) open @endif>
                  <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-midnight">Waktu &amp; venue awal otomatis (opsional)</summary>
                  <div class="space-y-3 pb-3">
                    <p class="text-xs text-muted">Kosongkan waktu mulai jika ingin menyusun bagan bracket saja dan mengatur jam tiap pertandingan nanti.</p>
                    <div>
                      <label for="ko-standings-starts-at" class="{{ $labelClass }}">Mulai laga pertama</label>
                      <input id="ko-standings-starts-at" type="datetime-local" name="starts_at" class="num {{ $fieldClass }}" value="{{ $isKnockoutStandings ? old('starts_at') : '' }}">
                      @if($isKnockoutStandings) @error('starts_at')<p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                      <div>
                        <label for="ko-standings-duration" class="{{ $labelClass }}">Durasi laga (menit)</label>
                        <input id="ko-standings-duration" type="number" name="match_duration_minutes" min="10" max="240" class="num {{ $fieldClass }}" value="{{ $isKnockoutStandings ? old('match_duration_minutes', 90) : 90 }}">
                        @if($isKnockoutStandings) @error('match_duration_minutes')<p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif
                      </div>
                      <div>
                        <label for="ko-standings-interval" class="{{ $labelClass }}">Jarak antar laga (menit)</label>
                        <input id="ko-standings-interval" type="number" name="interval_minutes" min="15" max="10080" class="num {{ $fieldClass }}" value="{{ $isKnockoutStandings ? old('interval_minutes', 120) : 120 }}">
                        @if($isKnockoutStandings) @error('interval_minutes')<p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif
                      </div>
                    </div>
                    <div>
                      <label for="ko-standings-venue" class="{{ $labelClass }}">Venue</label>
                      <select id="ko-standings-venue" name="competition_venue_id" class="{{ $fieldClass }}">
                        <option value="">Belum ditetapkan</option>
                        @foreach($competition->competitionVenues as $venue)
                          <option value="{{ $venue->id }}" @selected($isKnockoutStandings && (string) old('competition_venue_id') === (string) $venue->id)>{{ $venue->venue->name }}</option>
                        @endforeach
                      </select>
                      @if($isKnockoutStandings) @error('competition_venue_id')<p class="mt-1 text-sm font-medium text-danger">{{ $message }}</p>@enderror @endif
                    </div>
                  </div>
                </details>

                <p x-show="disableReason !== ''" x-text="disableReason" class="text-xs font-medium text-muted"></p>

                <x-ui.button variant="secondary" type="submit" class="w-full" x-bind:disabled="busy || ! canSubmitStandings" x-bind:aria-busy="busy ? 'true' : 'false'">
                  <span x-text="busy ? 'Membangun bracket…' : 'Bangun bracket dari klasemen'">Bangun bracket dari klasemen</span>
                </x-ui.button>
              </form>
            @endif

            {{-- Sub-mode: pilih tim manual berdasarkan seed --}}
            <form method="POST" action="{{ route('internal.competitions.matches.bracket.store', $competition) }}"
                  aria-label="Bangun bracket dengan memilih tim manual"
                  class="space-y-4"
                  x-show="sourceMode === 'manual'" @if($knockoutSourceMode !== 'manual') x-cloak @endif
                  x-data="{
                    busy: false,
                    selected: @js($isKnockoutManual ? collect(old('team_ids', []))->map(fn ($id) => (string) $id)->values() : []),
                    eligible: @js($eligibleTeamIds),
                    get count() { return this.selected.length },
                    get valid() { return this.count >= 2 && (this.count & (this.count - 1)) === 0 },
                    get lower() { let p = 1; while (p * 2 <= this.count) p *= 2; return p },
                    get upper() { let p = 2; while (p < this.count) p *= 2; return p },
                    roundName(remaining) { return remaining === 1 ? 'Final' : remaining === 2 ? 'Semi Final' : remaining === 3 ? 'Quarter Final' : 'Babak ' + remaining },
                    get rounds() { const total = Math.log2(this.count); return Array.from({ length: total }, (_, i) => this.roundName(total - i)).join(' → ') }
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

              <fieldset>
                <legend class="{{ $labelClass }}">Tim peserta {!! $requiredMark !!}</legend>
                <p class="mt-1 text-xs text-muted">Urutan bracket mengikuti nomor seed: seed 1 dan seed 2 baru bisa bertemu di final. Tim berstatus disetujui atau aktif dapat dipilih.</p>
                <div class="mt-2 flex flex-wrap gap-2">
                  <button type="button" class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle" @click="selected = [...eligible]">Pilih semua tim peserta</button>
                  <button type="button" class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle" @click="selected = []">Kosongkan</button>
                </div>
                @if($competition->teamCompetitions->isEmpty())
                  <p class="mt-3 text-sm text-muted">Belum ada tim peserta. <a href="{{ route('internal.competitions.roster.index', $competition) }}#enroll-team-heading" class="font-semibold text-midnight underline">Daftarkan tim</a>.</p>
                @else
                  <div class="mt-2 max-h-72 divide-y divide-line-subtle overflow-y-auto rounded-xl border border-line-subtle">
                    @foreach($competition->teamCompetitions as $team)
                      @php $isEligible = in_array($team->status, ['approved', 'active'], true); @endphp
                      <label for="ko-manual-team-{{ $team->id }}" @class(['flex min-h-11 items-center gap-3 px-3 py-2 text-sm', 'cursor-pointer hover:bg-page' => $isEligible, 'text-muted' => ! $isEligible])>
                        <input id="ko-manual-team-{{ $team->id }}" type="checkbox" name="team_ids[]" value="{{ $team->id }}" x-model="selected" class="size-4" @disabled(! $isEligible)>
                        <span class="min-w-0 flex-1 truncate">{{ $team->team->name }}</span>
                        @if($team->seed_number)
                          <span class="num shrink-0 rounded-full bg-page px-2 py-0.5 text-xs font-semibold text-midnight">Seed {{ $team->seed_number }}</span>
                        @endif
                        @unless($isEligible)
                          <span class="shrink-0 text-xs">Tidak memenuhi syarat</span>
                        @endunless
                      </label>
                    @endforeach
                  </div>
                @endif
              </fieldset>

              <div class="rounded-xl bg-page p-3 text-sm text-midnight" aria-live="polite">
                <p class="num font-semibold">Terpilih <span x-text="count"></span> tim</p>
                <p class="mt-1 text-muted" x-show="count < 2">Pilih 2, 4, 8, atau 16 tim.</p>
                <p class="mt-1" x-show="valid"><span x-text="rounds"></span></p>
                <p class="mt-1 text-muted" x-show="count >= 2 && ! valid">Jumlah tim harus 2, 4, 8, atau 16. Kurangi menjadi <span class="num" x-text="lower"></span> atau tambah menjadi <span class="num" x-text="upper"></span> tim.</p>
              </div>

              <x-ui.button variant="secondary" type="submit" class="w-full" :disabled="$knockoutStages->isEmpty()" x-bind:disabled="busy || ! valid || {{ $knockoutStages->isEmpty() ? 'true' : 'false' }}" x-bind:aria-busy="busy ? 'true' : 'false'">
                <span x-text="busy ? 'Membangun bracket…' : 'Bangun bracket'">Bangun bracket</span>
              </x-ui.button>
            </form>
          </div>
        </section>
      @endif
    </div>
  @endif
</div>
@endsection
