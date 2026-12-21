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

  $sportConfig = $activeRuleSet?->sport_config ?? [];
  $currentTiebreakers = $activeRuleSet?->tiebreaker_order ?? [];
  $currentPreset = match (true) {
      $isVolleyball && $currentTiebreakers === ['points', 'set_ratio', 'point_ratio', 'won'] => 'points_set_point_won',
      $isVolleyball && $currentTiebreakers === ['won', 'points', 'set_ratio', 'point_ratio'] => 'won_points_set_point',
      $isVolleyball => 'points_won_set_point',
      $currentTiebreakers === ['points', 'goals_for', 'goal_difference'] => 'points_gf_gd',
      $currentTiebreakers === ['points', 'won', 'goal_difference', 'goals_for'] => 'points_won_gd_gf',
      default => 'points_gd_gf',
  };

  $tiebreakerOptions = $isVolleyball
      ? [
          'points_won_set_point' => [
              'title' => 'Poin → Menang → Rasio Set → Rasio Poin',
              'desc' => 'Prioritas utama pada total poin klasemen lalu jumlah kemenangan.',
          ],
          'points_set_point_won' => [
              'title' => 'Poin → Rasio Set → Rasio Poin → Menang',
              'desc' => 'Mengutamakan efisiensi set dan poin saat nilai klasemen sama.',
          ],
          'won_points_set_point' => [
              'title' => 'Menang → Poin → Rasio Set → Rasio Poin (FIVB)',
              'desc' => 'Standar FIVB: jumlah kemenangan dihitung lebih dulu dari total poin.',
          ],
      ]
      : [
          'points_gd_gf' => [
              'title' => 'Poin → Selisih Gol → Gol Masuk',
              'desc' => 'Standar umum liga: selisih gol menjadi penentu pertama setelah poin.',
          ],
          'points_gf_gd' => [
              'title' => 'Poin → Gol Masuk → Selisih Gol',
              'desc' => 'Mengutamakan produktivitas gol tim saat poin klasemen sama.',
          ],
          'points_won_gd_gf' => [
              'title' => 'Poin → Menang → Selisih Gol → Gol Masuk',
              'desc' => 'Memprioritaskan jumlah kemenangan sebelum selisih gol.',
          ],
      ];

  $activeTiebreakerLabel = $tiebreakerOptions[$currentPreset]['title'] ?? 'Belum diatur';
  $nextVersion = ((int) ($ruleSets->max('version') ?? 0)) + 1;

  $defaultPeriodMinutes = $competition->sport->code === 'futsal' ? 20 : 45;
  $activeBestOf = (int) ($sportConfig['best_of'] ?? 5);
  $activePointsPerSet = (int) ($sportConfig['points_per_set'] ?? 25);
  $activeDecidingPoints = (int) ($sportConfig['deciding_set_points'] ?? 15);
  $activeMinDiff = (int) ($sportConfig['minimum_point_difference'] ?? 2);
  $activeWinStraight = (int) ($sportConfig['points_for_win_straight'] ?? $activeRuleSet?->points_for_win ?? 3);
  $activeLossStraight = (int) ($sportConfig['points_for_loss_straight'] ?? $activeRuleSet?->points_for_loss ?? 0);
  $activeWinDecider = (int) ($sportConfig['points_for_win_decider'] ?? 2);
  $activeLossDecider = (int) ($sportConfig['points_for_loss_decider'] ?? 1);
  $activePeriods = (int) ($sportConfig['periods'] ?? 2);
  $activePeriodMinutes = (int) ($sportConfig['period_minutes'] ?? $defaultPeriodMinutes);
  $activeAllowReentry = array_key_exists('allow_reentry', $sportConfig)
      ? (bool) $sportConfig['allow_reentry']
      : ($competition->sport->code === 'futsal');
  $activeExtraTime = (bool) ($sportConfig['extra_time_enabled'] ?? false);
  $extraTimeMinutes = $sportConfig['extra_time_minutes'] ?? ($competition->sport->code === 'futsal' ? 5 : 15);
  $standingsLabel = $competition->format === 'league' && $competition->groups->isEmpty() ? 'Liga' : 'Fase grup';

  $hasOldSubmission = old('_token') !== null;
  $checkedAllowReentry = $hasOldSubmission ? (bool) old('allow_reentry') : $activeAllowReentry;
  $checkedExtraTime = $hasOldSubmission ? (bool) old('extra_time_enabled') : $activeExtraTime;

  $selectedBestOf = (int) old('best_of', $activeBestOf);
  $selectedPreset = (string) old('tiebreaker_preset', $currentPreset);

  $fieldClass = 'num mt-1.5 min-h-12 w-full rounded-xl border border-line bg-white px-3.5 text-sm text-midnight placeholder:text-muted';
  $labelClass = 'block text-sm font-semibold text-midnight';
@endphp

<div class="space-y-6">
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

  <x-admin.competition-tabs :competition="$competition" active="rules" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  {{-- Ringkasan aturan aktif saat ini --}}
  <section class="overflow-hidden rounded-card border border-line bg-white" aria-label="Ringkasan aturan aktif">
    @if($activeRuleSet)
      <dl @class(['grid grid-cols-2 gap-px bg-line-subtle', 'lg:grid-cols-4' => $hasStandings, 'lg:grid-cols-3' => ! $hasStandings])>
        <div class="flex flex-col bg-white p-5">
          <dt class="label">Versi aktif</dt>
          <dd class="mt-2.5 flex flex-wrap items-center gap-2.5">
            <span class="display num text-3xl leading-none text-midnight sm:text-4xl">v{{ $activeRuleSet->version }}</span>
            <span class="inline-flex items-center rounded-full bg-lime px-2.5 py-0.5 text-xs font-semibold text-midnight">Aktif</span>
          </dd>
          <dd class="num mt-2 text-xs text-muted">{{ $ruleSets->count() }} versi tersimpan</dd>
        </div>

        @if($isVolleyball)
          <div class="flex flex-col bg-white p-5">
            <dt class="label">Format set</dt>
            <dd class="mt-2.5">
              <span class="display num inline-flex items-baseline gap-1 text-3xl leading-none text-midnight sm:text-4xl">
                <span>BO</span><span>{{ $activeBestOf }}</span>
              </span>
              <span class="num mt-2 block text-xs text-muted">Target {{ $activePointsPerSet }} / {{ $activeDecidingPoints }} · selisih {{ $activeMinDiff }}</span>
            </dd>
          </div>
        @else
          <div class="flex flex-col bg-white p-5">
            <dt class="label">Durasi main</dt>
            <dd class="mt-2.5">
              <span class="display num inline-flex items-baseline gap-1.5 text-3xl leading-none text-midnight sm:text-4xl">
                <span>{{ $activePeriods }}</span>
                <span class="font-sans text-xl font-medium text-muted">×</span>
                <span>{{ $activePeriodMinutes }}</span>
              </span>
              <span class="num mt-2 block text-xs text-muted">{{ $activePeriods }} babak · {{ $activePeriodMinutes }} menit</span>
            </dd>
          </div>
        @endif

        @if($hasStandings)
          @if($isVolleyball)
            <div class="flex flex-col bg-white p-5">
              <dt class="label">Poin klasemen</dt>
              <dd class="mt-2.5">
                <span class="display num inline-flex items-baseline gap-1 text-3xl leading-none text-midnight sm:text-4xl">
                  <span>{{ $activeWinStraight }}</span>
                  <span class="font-sans text-xl font-medium text-muted">/</span>
                  <span>{{ $activeWinDecider }}</span>
                  <span class="font-sans text-xl font-medium text-muted">/</span>
                  <span>{{ $activeLossDecider }}</span>
                  <span class="font-sans text-xl font-medium text-muted">/</span>
                  <span>{{ $activeLossStraight }}</span>
                </span>
                <span class="mt-2 block text-xs text-muted">Menang cepat / penentuan / kalah</span>
              </dd>
            </div>
          @else
            <div class="flex flex-col bg-white p-5">
              <dt class="label">Poin M / S / K</dt>
              <dd class="mt-2.5">
                <span class="display num inline-flex items-baseline gap-1.5 text-3xl leading-none text-midnight sm:text-4xl">
                  <span>{{ $activeRuleSet->points_for_win }}</span>
                  <span class="font-sans text-xl font-medium text-muted">/</span>
                  <span>{{ $activeRuleSet->points_for_draw }}</span>
                  <span class="font-sans text-xl font-medium text-muted">/</span>
                  <span>{{ $activeRuleSet->points_for_loss }}</span>
                </span>
                <span class="mt-2 block text-xs text-muted">Menang / Seri / Kalah</span>
              </dd>
            </div>
          @endif
          <div class="flex flex-col bg-white p-5">
            <dt class="label">Penentu peringkat</dt>
            <dd class="mt-2.5">
              <span class="block text-sm font-semibold leading-relaxed text-midnight">{{ $activeTiebreakerLabel }}</span>
            </dd>
          </div>
        @endif
        @if($hasKnockout)
          <div @class(['flex flex-col bg-white p-5', 'col-span-full' => $hasStandings, 'col-span-2 lg:col-span-1' => ! $hasStandings])>
            <dt class="label">Babak gugur</dt>
            <dd class="mt-2 text-sm font-semibold text-midnight">
              @if($isVolleyball)
                Tim pertama yang menang {{ $activeBestOf === 5 ? 3 : 2 }} set menjadi pemenang.
              @elseif($activeExtraTime)
                Jika seri, perpanjangan waktu <span class="num">2 × {{ $extraTimeMinutes }} menit</span>. Jika masih seri, adu penalti.
              @else
                Jika seri, langsung adu penalti.
              @endif
            </dd>
          </div>
        @endif
      </dl>
    @else
      <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
        <div>
          <p class="label">Status regulasi</p>
          <p class="mt-1 text-sm font-semibold text-midnight">Belum ada versi aturan aktif</p>
        </div>
        <span class="inline-flex items-center rounded-full bg-line-subtle px-3 py-1 text-xs font-semibold text-muted">Perlu dilengkapi</span>
      </div>
    @endif
  </section>

  {{-- Ruang kerja utama: Form pengaturan di kiri, Riwayat versi sticky di kanan --}}
  <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_23rem] xl:items-start">
    <section class="overflow-hidden rounded-card border border-line bg-white" aria-labelledby="ruleset-form-heading">
      <div class="border-b border-line-subtle p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <p class="label">Regulasi {{ $competition->sport->name }}</p>
            <h2 id="ruleset-form-heading" class="mt-1 text-lg font-semibold text-midnight">
              {{ $activeRuleSet ? 'Perbarui regulasi' : 'Buat versi aturan pertama' }}
            </h2>
          </div>
          <span class="num inline-flex items-center rounded-full border border-line bg-page px-3 py-1 text-xs font-semibold text-midnight">
            Target: v{{ $nextVersion }}
          </span>
        </div>
        <p class="mt-1.5 text-sm text-muted">
          Setiap perubahan disimpan sebagai versi baru agar pertandingan yang sudah dijadwalkan tetap mengacu pada aturan saat itu.
        </p>
      </div>

      @if($canManage)
        <form method="POST" action="{{ route('internal.competitions.rules.store', $competition) }}" aria-labelledby="ruleset-form-heading">
          @csrf

          <div class="space-y-5 p-5 sm:p-6">
            @if($isVolleyball)
              {{-- Grup 1 Voli: Format & Target Set --}}
              <fieldset class="rounded-[22px] border border-line-subtle bg-page/60 p-4 sm:p-5">
                <legend class="label float-left mb-3 w-full">Format pertandingan</legend>

                <div class="clear-both space-y-4">
                  <div class="grid gap-2.5 sm:grid-cols-2" role="radiogroup" aria-label="Format pertandingan">
                    @foreach([5 => ['Best of 5', 'Menang 3 set untuk memenangkan laga'], 3 => ['Best of 3', 'Menang 2 set untuk memenangkan laga']] as $boValue => [$boTitle, $boDesc])
                      <label class="flex min-h-14 items-start gap-3 rounded-xl border border-line bg-white p-3.5 transition-colors hover:border-midnight/40 has-[:checked]:border-midnight has-[:checked]:bg-white">
                        <input
                          type="radio"
                          name="best_of"
                          value="{{ $boValue }}"
                          @checked($selectedBestOf === $boValue)
                          required
                          class="dsp-checkbox mt-0.5 size-4 shrink-0"
                        >
                        <span class="min-w-0">
                          <span class="block text-sm font-semibold text-midnight">{{ $boTitle }}</span>
                          <span class="mt-0.5 block text-xs text-muted">{{ $boDesc }}</span>
                        </span>
                      </label>
                    @endforeach
                  </div>
                  @error('best_of')<p class="text-xs font-semibold text-danger">{{ $message }}</p>@enderror

                  <div class="grid gap-4 pt-1 sm:grid-cols-3">
                    <div>
                      <label for="points_per_set" class="{{ $labelClass }}">Target set reguler <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_per_set"
                        name="points_per_set"
                        type="number"
                        min="1"
                        max="99"
                        required
                        value="{{ old('points_per_set', $activePointsPerSet) }}"
                        aria-invalid="{{ $errors->has('points_per_set') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_per_set')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                      <label for="deciding_set_points" class="{{ $labelClass }}">Target set penentuan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="deciding_set_points"
                        name="deciding_set_points"
                        type="number"
                        min="1"
                        max="99"
                        required
                        value="{{ old('deciding_set_points', $activeDecidingPoints) }}"
                        aria-invalid="{{ $errors->has('deciding_set_points') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('deciding_set_points')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                      <label for="minimum_point_difference" class="{{ $labelClass }}">Selisih minimal <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="minimum_point_difference"
                        name="minimum_point_difference"
                        type="number"
                        min="1"
                        max="10"
                        required
                        value="{{ old('minimum_point_difference', $activeMinDiff) }}"
                        aria-invalid="{{ $errors->has('minimum_point_difference') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('minimum_point_difference')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                  </div>
                </div>
              </fieldset>
            @else
              <fieldset class="rounded-[22px] border border-line-subtle bg-page/60 p-4 sm:p-5">
                <legend class="label float-left mb-3 w-full">Format waktu pertandingan</legend>

                <div class="clear-both grid gap-4 sm:grid-cols-2">
                  <div>
                    <label for="periods" class="{{ $labelClass }}">Jumlah babak normal <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <input
                      id="periods"
                      name="periods"
                      type="number"
                      min="1"
                      max="6"
                      required
                      value="{{ old('periods', $activePeriods) }}"
                      aria-invalid="{{ $errors->has('periods') ? 'true' : 'false' }}"
                      class="{{ $fieldClass }}"
                    >
                    @error('periods')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                  </div>
                  <div>
                    <label for="period_minutes" class="{{ $labelClass }}">Durasi per babak (menit) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <input
                      id="period_minutes"
                      name="period_minutes"
                      type="number"
                      min="5"
                      max="90"
                      required
                      value="{{ old('period_minutes', $activePeriodMinutes) }}"
                      aria-invalid="{{ $errors->has('period_minutes') ? 'true' : 'false' }}"
                      class="{{ $fieldClass }}"
                    >
                    @error('period_minutes')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                  </div>
                </div>

                <div class="clear-both mt-4 space-y-2.5 border-t border-line-subtle pt-4">
                  <input type="hidden" name="allow_reentry" value="0">
                  <label class="flex min-h-11 items-start gap-3 rounded-xl border border-line bg-white p-3.5 text-sm text-midnight">
                    <input type="checkbox" name="allow_reentry" value="1" @checked($checkedAllowReentry) class="dsp-checkbox mt-0.5 size-4 shrink-0">
                    <span>
                      <span class="block font-semibold">Izinkan pemain keluar masuk kembali (pergantian bebas)</span>
                      <span class="mt-0.5 block text-xs text-muted">Aktif secara bawaan untuk futsal; nonaktif untuk sepak bola reguler.</span>
                    </span>
                  </label>
                </div>
              </fieldset>
            @endif

            @if($hasStandings)
              <h3 class="text-lg font-semibold text-midnight">{{ $standingsLabel }} · Klasemen</h3>
              @if($isVolleyball)
                <fieldset class="rounded-[22px] border border-line-subtle bg-page/60 p-4 sm:p-5">
                  <legend class="label float-left mb-3 w-full">Skema poin klasemen</legend>

                  <div class="clear-both grid gap-4 sm:grid-cols-2">
                    <div>
                      <label for="points_for_win_straight" class="{{ $labelClass }}">Menang 3-0 / 3-1 (atau 2-0) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_for_win_straight"
                        name="points_for_win_straight"
                        type="number"
                        min="0"
                        max="20"
                        required
                        value="{{ old('points_for_win_straight', $activeWinStraight) }}"
                        aria-invalid="{{ $errors->has('points_for_win_straight') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_for_win_straight')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                      <label for="points_for_loss_straight" class="{{ $labelClass }}">Kalah 0-3 / 1-3 (atau 0-2) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_for_loss_straight"
                        name="points_for_loss_straight"
                        type="number"
                        min="0"
                        max="20"
                        required
                        value="{{ old('points_for_loss_straight', $activeLossStraight) }}"
                        aria-invalid="{{ $errors->has('points_for_loss_straight') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_for_loss_straight')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                      <label for="points_for_win_decider" class="{{ $labelClass }}">Menang set penentuan (3-2 / 2-1) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_for_win_decider"
                        name="points_for_win_decider"
                        type="number"
                        min="0"
                        max="20"
                        required
                        value="{{ old('points_for_win_decider', $activeWinDecider) }}"
                        aria-invalid="{{ $errors->has('points_for_win_decider') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_for_win_decider')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                      <label for="points_for_loss_decider" class="{{ $labelClass }}">Kalah set penentuan (2-3 / 1-2) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_for_loss_decider"
                        name="points_for_loss_decider"
                        type="number"
                        min="0"
                        max="20"
                        required
                        value="{{ old('points_for_loss_decider', $activeLossDecider) }}"
                        aria-invalid="{{ $errors->has('points_for_loss_decider') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_for_loss_decider')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                  </div>
                </fieldset>
              @else
                <fieldset class="rounded-[22px] border border-line-subtle bg-page/60 p-4 sm:p-5">
                  <legend class="label float-left mb-3 w-full">Skema poin klasemen</legend>

                  <div class="clear-both grid gap-4 sm:grid-cols-3">
                    <div>
                      <label for="points_for_win" class="{{ $labelClass }}">Poin menang <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_for_win"
                        name="points_for_win"
                        type="number"
                        min="0"
                        max="20"
                        required
                        value="{{ old('points_for_win', $activeRuleSet?->points_for_win ?? 3) }}"
                        aria-invalid="{{ $errors->has('points_for_win') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_for_win')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                      <label for="points_for_draw" class="{{ $labelClass }}">Poin seri <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_for_draw"
                        name="points_for_draw"
                        type="number"
                        min="0"
                        max="20"
                        required
                        value="{{ old('points_for_draw', $activeRuleSet?->points_for_draw ?? 1) }}"
                        aria-invalid="{{ $errors->has('points_for_draw') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_for_draw')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                      <label for="points_for_loss" class="{{ $labelClass }}">Poin kalah <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                      <input
                        id="points_for_loss"
                        name="points_for_loss"
                        type="number"
                        min="0"
                        max="20"
                        required
                        value="{{ old('points_for_loss', $activeRuleSet?->points_for_loss ?? 0) }}"
                        aria-invalid="{{ $errors->has('points_for_loss') ? 'true' : 'false' }}"
                        class="{{ $fieldClass }}"
                      >
                      @error('points_for_loss')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
                    </div>
                  </div>
                </fieldset>
              @endif

              <fieldset class="rounded-[22px] border border-line-subtle bg-page/60 p-4 sm:p-5">
                <legend class="label float-left mb-3 w-full">Urutan penentu peringkat</legend>

                <div class="clear-both space-y-2.5" role="radiogroup" aria-label="Urutan penentu peringkat">
                  @foreach($tiebreakerOptions as $presetKey => $presetMeta)
                    <label class="flex min-h-14 items-start gap-3 rounded-xl border border-line bg-white p-3.5 transition-colors hover:border-midnight/40 has-[:checked]:border-midnight has-[:checked]:bg-white">
                      <input
                        type="radio"
                        name="tiebreaker_preset"
                        value="{{ $presetKey }}"
                        @checked($selectedPreset === $presetKey)
                        required
                        class="dsp-checkbox mt-0.5 size-4 shrink-0"
                      >
                      <span class="min-w-0">
                        <span class="block text-sm font-semibold text-midnight">{{ $presetMeta['title'] }}</span>
                        <span class="mt-0.5 block text-xs text-muted">{{ $presetMeta['desc'] }}</span>
                      </span>
                    </label>
                  @endforeach
                </div>
                @error('tiebreaker_preset')<p class="mt-2 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </fieldset>
            @endif

            @if($hasKnockout)
              <h3 class="text-lg font-semibold text-midnight">Babak gugur · Penentuan pemenang</h3>
              @if($isVolleyball)
                <p class="text-sm text-muted">Tim yang lebih dulu menang 2 set (Best of 3) atau 3 set (Best of 5) memenangkan pertandingan. Jika kedudukan set seimbang menjelang set terakhir, gunakan target set penentuan.</p>
              @else
                <fieldset class="rounded-[22px] border border-line-subtle bg-page/60 p-4 sm:p-5" x-data="{ extraTime: '{{ $checkedExtraTime ? 1 : 0 }}' }">
                  <legend class="label float-left mb-3 w-full">Jika skor seri setelah waktu normal</legend>
                  <div class="clear-both space-y-3">
                    @foreach([0 => 'Langsung adu penalti', 1 => 'Perpanjangan waktu, lalu adu penalti jika masih seri'] as $value => $label)
                      <label class="flex min-h-12 items-center gap-3 rounded-xl border border-line bg-white p-3.5 text-sm font-semibold text-midnight has-[:checked]:border-midnight">
                        <input type="radio" name="extra_time_enabled" value="{{ $value }}" x-model="extraTime" @checked($checkedExtraTime === (bool) $value) required class="dsp-checkbox size-4 shrink-0">
                        {{ $label }}
                      </label>
                    @endforeach
                    @error('extra_time_enabled')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                    <div x-show="extraTime === '1'" x-cloak>
                      <x-form.field id="extra_time_minutes" name="extra_time_minutes" label="Durasi per babak tambahan (menit)" hint="Dua babak tambahan, masing-masing 1–30 menit. Maksimal 4 babak normal." required>
                        <x-form.input id="extra_time_minutes" name="extra_time_minutes" type="number" min="1" max="30" class="num" :has-hint="true" :value="old('extra_time_minutes', $extraTimeMinutes)" ::disabled="extraTime !== '1'" required />
                      </x-form.field>
                    </div>
                  </div>
                </fieldset>
              @endif
            @endif
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-subtle bg-page/50 px-5 py-4 sm:px-6">
            <p class="num text-xs text-muted">
              Akan disimpan sebagai <strong class="font-semibold text-midnight">Versi {{ $nextVersion }}</strong> dan langsung diaktifkan.
            </p>
            <x-ui.button type="submit" class="min-h-12 px-6 text-sm">
              Simpan &amp; Aktifkan v{{ $nextVersion }}
            </x-ui.button>
          </div>
        </form>
      @else
        <div class="p-5 sm:p-6">
          <p class="text-sm text-muted">Anda memiliki akses baca untuk meninjau aturan kompetisi ini.</p>
        </div>
      @endif
    </section>

    {{-- Kolom kanan: Riwayat Versi Aturan --}}
    <section class="rounded-card border border-line bg-white p-5 sm:p-6 xl:sticky xl:top-6" aria-labelledby="ruleset-history-heading">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 id="ruleset-history-heading" class="text-lg font-semibold text-midnight">Riwayat versi</h2>
          <p class="mt-0.5 text-xs text-muted">Aktifkan kembali versi lama kapan saja bila diperlukan.</p>
        </div>
        <span class="num inline-flex shrink-0 items-center rounded-full bg-page px-2.5 py-1 text-xs font-semibold text-midnight">
          {{ $ruleSets->count() }} versi
        </span>
      </div>

      @if($ruleSets->isEmpty())
        <div class="mt-4 rounded-[22px] border border-dashed border-line bg-page/60 p-5 text-center">
          <p class="text-sm font-semibold text-midnight">Belum ada versi aturan</p>
          <p class="mt-1 text-xs text-muted">Simpan pengaturan di samping untuk membuat versi aturan pertama.</p>
        </div>
      @else
        <ol class="mt-4 space-y-3">
          @foreach($ruleSets as $ruleSet)
            @php
              $isActiveVersion = $ruleSet->status === 'active';
              $versionStatusLabel = $isActiveVersion
                  ? 'Aktif'
                  : ($ruleSet->status === 'superseded' ? 'Digantikan' : ucfirst($ruleSet->status));
              $cfg = $ruleSet->sport_config ?? [];
            @endphp
            <li @class([
                'rounded-[22px] border p-4 text-sm',
                'border-midnight/30 bg-page' => $isActiveVersion,
                'border-line-subtle bg-white' => ! $isActiveVersion,
            ])>
              <div class="flex flex-wrap items-center justify-between gap-2">
                <strong class="num text-midnight">Versi {{ $ruleSet->version }}</strong>
                <span @class([
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
                    'bg-lime text-midnight' => $isActiveVersion,
                    'bg-line-subtle text-muted' => ! $isActiveVersion,
                ])>
                  {{ $versionStatusLabel }}
                </span>
              </div>

              <p class="num mt-2 text-xs leading-relaxed text-muted">
                @if($isVolleyball)
                  Best of {{ $cfg['best_of'] ?? 5 }}
                  · Set {{ $cfg['points_per_set'] ?? 25 }}/{{ $cfg['deciding_set_points'] ?? 15 }}
                  @if($hasStandings)
                    · Poin {{ $cfg['points_for_win_straight'] ?? $ruleSet->points_for_win }}/{{ $cfg['points_for_win_decider'] ?? 2 }}/{{ $cfg['points_for_loss_decider'] ?? 1 }}/{{ $cfg['points_for_loss_straight'] ?? $ruleSet->points_for_loss }}
                  @endif
                @else
                  @if($hasStandings) Poin {{ $ruleSet->points_for_win }}/{{ $ruleSet->points_for_draw }}/{{ $ruleSet->points_for_loss }} · @endif
                  {{ $cfg['periods'] ?? 2 }}×{{ $cfg['period_minutes'] ?? $defaultPeriodMinutes }} menit
                  · {{ ($cfg['allow_reentry'] ?? ($competition->sport->code === 'futsal')) ? 'Pergantian bebas' : 'Tanpa masuk ulang' }}
                  @if($hasKnockout)
                    @if(! empty($cfg['extra_time_enabled']))
                      · Perpanjangan waktu 2×{{ $cfg['extra_time_minutes'] ?? ($competition->sport->code === 'futsal' ? 5 : 15) }} menit, lalu penalti jika masih seri
                    @else
                      · Langsung adu penalti jika seri
                    @endif
                  @endif
                @endif
              </p>

              <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-line-subtle pt-2.5">
                <span class="num text-xs text-muted">
                  {{ $ruleSet->matches_count }} pertandingan
                  @if($ruleSet->created_at)
                    · {{ $ruleSet->created_at->timezone($competition->event->timezone ?: 'Asia/Jakarta')->translatedFormat('d M Y') }}
                  @endif
                </span>

                @if($canManage && ! $isActiveVersion)
                  <form method="POST" action="{{ route('internal.competitions.rules.activate', [$competition, $ruleSet]) }}">
                    @csrf
                    <x-ui.button variant="secondary" type="submit" class="min-h-11 px-3.5 text-xs">Aktifkan v{{ $ruleSet->version }}</x-ui.button>
                  </form>
                @endif
              </div>
            </li>
          @endforeach
        </ol>
      @endif
    </section>
  </div>
</div>
@endsection
