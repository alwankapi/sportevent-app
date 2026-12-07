@extends('layouts.admin')
@section('content')
@php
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
@endphp
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="{{ route('internal.competitions.index') }}">← Kembali ke kompetisi</a>
    @if(\App\Support\CompetitionAccess::allowsEvent(auth()->user(), $competition->event_id, 'update'))
      <x-ui.button variant="secondary" href="{{ route('internal.competitions.edit', $competition) }}" class="min-h-11 px-4 text-sm">Edit Kompetisi</x-ui.button>
    @endif
  </div>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-admin.competition-tabs :competition="$competition" active="rules" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  <div class="grid gap-6 xl:grid-cols-[1fr_24rem]">
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="ruleset-form-heading">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="label">Regulasi Cabang Olahraga</p>
          <h2 id="ruleset-form-heading" class="mt-1 text-lg font-semibold text-midnight">Buat &amp; aktifkan versi aturan baru</h2>
        </div>
        @if($activeRuleSet)
          <span class="num rounded-full bg-lime px-3 py-1 text-xs font-semibold text-midnight">Versi aktif: v{{ $activeRuleSet->version }}</span>
        @endif
      </div>
      <p class="mt-2 text-sm text-muted">Setiap perubahan regulasi membuat versi baru agar histori hasil pertandingan yang sudah dijadwalkan dengan versi lama tetap terjaga.</p>

      @if($canManage)
        <form method="POST" action="{{ route('internal.competitions.rules.store', $competition) }}" class="mt-6 space-y-5">
          @csrf

          @if($isVolleyball)
            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label for="best_of" class="block text-sm font-semibold text-midnight">Format pertandingan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <select id="best_of" name="best_of" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
                  <option value="5" @selected((int) old('best_of', $sportConfig['best_of'] ?? 5) === 5)>Best of 5 (menang 3 set)</option>
                  <option value="3" @selected((int) old('best_of', $sportConfig['best_of'] ?? 5) === 3)>Best of 3 (menang 2 set)</option>
                </select>
                @error('best_of')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="minimum_point_difference" class="block text-sm font-semibold text-midnight">Selisih poin minimal <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="minimum_point_difference" name="minimum_point_difference" type="number" min="1" max="10" required value="{{ old('minimum_point_difference', $sportConfig['minimum_point_difference'] ?? 2) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('minimum_point_difference')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="points_per_set" class="block text-sm font-semibold text-midnight">Target poin set reguler <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_per_set" name="points_per_set" type="number" min="1" max="99" required value="{{ old('points_per_set', $sportConfig['points_per_set'] ?? 25) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_per_set')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="deciding_set_points" class="block text-sm font-semibold text-midnight">Target poin set penentuan <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="deciding_set_points" name="deciding_set_points" type="number" min="1" max="99" required value="{{ old('deciding_set_points', $sportConfig['deciding_set_points'] ?? 15) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('deciding_set_points')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
            </div>

            <div class="grid gap-4 border-t border-line-subtle pt-5 sm:grid-cols-2">
              <div>
                <label for="points_for_win_straight" class="block text-sm font-semibold text-midnight">Poin menang 3-0 / 3-1 (atau 2-0) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_for_win_straight" name="points_for_win_straight" type="number" min="0" max="20" required value="{{ old('points_for_win_straight', $sportConfig['points_for_win_straight'] ?? $activeRuleSet?->points_for_win ?? 3) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_for_win_straight')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="points_for_loss_straight" class="block text-sm font-semibold text-midnight">Poin kalah 0-3 / 1-3 (atau 0-2) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_for_loss_straight" name="points_for_loss_straight" type="number" min="0" max="20" required value="{{ old('points_for_loss_straight', $sportConfig['points_for_loss_straight'] ?? $activeRuleSet?->points_for_loss ?? 0) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_for_loss_straight')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="points_for_win_decider" class="block text-sm font-semibold text-midnight">Poin menang set penentuan (3-2 / 2-1) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_for_win_decider" name="points_for_win_decider" type="number" min="0" max="20" required value="{{ old('points_for_win_decider', $sportConfig['points_for_win_decider'] ?? 2) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_for_win_decider')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="points_for_loss_decider" class="block text-sm font-semibold text-midnight">Poin kalah set penentuan (2-3 / 1-2) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_for_loss_decider" name="points_for_loss_decider" type="number" min="0" max="20" required value="{{ old('points_for_loss_decider', $sportConfig['points_for_loss_decider'] ?? 1) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_for_loss_decider')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
            </div>

            <div>
              <label for="tiebreaker_preset" class="block text-sm font-semibold text-midnight">Urutan tiebreaker klasemen <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <select id="tiebreaker_preset" name="tiebreaker_preset" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
                <option value="points_won_set_point" @selected(old('tiebreaker_preset', $currentPreset) === 'points_won_set_point')>Poin → Menang → Rasio Set → Rasio Poin</option>
                <option value="points_set_point_won" @selected(old('tiebreaker_preset', $currentPreset) === 'points_set_point_won')>Poin → Rasio Set → Rasio Poin → Menang</option>
                <option value="won_points_set_point" @selected(old('tiebreaker_preset', $currentPreset) === 'won_points_set_point')>Menang → Poin → Rasio Set → Rasio Poin (FIVB)</option>
              </select>
              @error('tiebreaker_preset')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            </div>
          @else
            <div class="grid gap-4 sm:grid-cols-3">
              <div>
                <label for="points_for_win" class="block text-sm font-semibold text-midnight">Poin menang <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_for_win" name="points_for_win" type="number" min="0" max="20" required value="{{ old('points_for_win', $activeRuleSet?->points_for_win ?? 3) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_for_win')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="points_for_draw" class="block text-sm font-semibold text-midnight">Poin seri <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_for_draw" name="points_for_draw" type="number" min="0" max="20" required value="{{ old('points_for_draw', $activeRuleSet?->points_for_draw ?? 1) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_for_draw')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="points_for_loss" class="block text-sm font-semibold text-midnight">Poin kalah <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="points_for_loss" name="points_for_loss" type="number" min="0" max="20" required value="{{ old('points_for_loss', $activeRuleSet?->points_for_loss ?? 0) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('points_for_loss')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
            </div>

            <div class="grid gap-4 border-t border-line-subtle pt-5 sm:grid-cols-2">
              <div>
                <label for="periods" class="block text-sm font-semibold text-midnight">Jumlah babak <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="periods" name="periods" type="number" min="1" max="6" required value="{{ old('periods', $sportConfig['periods'] ?? 2) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('periods')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
              <div>
                <label for="period_minutes" class="block text-sm font-semibold text-midnight">Durasi per babak (menit) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="period_minutes" name="period_minutes" type="number" min="5" max="90" required value="{{ old('period_minutes', $sportConfig['period_minutes'] ?? ($competition->sport->code === 'futsal' ? 20 : 45)) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
                @error('period_minutes')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
              </div>
            </div>

            <div>
              <label for="tiebreaker_preset" class="block text-sm font-semibold text-midnight">Urutan tiebreaker klasemen <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
              <select id="tiebreaker_preset" name="tiebreaker_preset" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
                <option value="points_gd_gf" @selected(old('tiebreaker_preset', $currentPreset) === 'points_gd_gf')>Poin → Selisih Gol → Gol Masuk</option>
                <option value="points_gf_gd" @selected(old('tiebreaker_preset', $currentPreset) === 'points_gf_gd')>Poin → Gol Masuk → Selisih Gol</option>
                <option value="points_won_gd_gf" @selected(old('tiebreaker_preset', $currentPreset) === 'points_won_gd_gf')>Poin → Menang → Selisih Gol → Gol Masuk</option>
              </select>
              @error('tiebreaker_preset')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
            </div>
          @endif

          <div class="pt-2">
            <x-ui.button type="submit">Simpan &amp; Aktifkan Versi Baru</x-ui.button>
          </div>
        </form>
      @else
        <p class="mt-4 text-sm text-muted">Anda memiliki akses baca untuk meninjau aturan kompetisi ini.</p>
      @endif
    </section>

    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="ruleset-history-heading">
      <h2 id="ruleset-history-heading" class="text-lg font-semibold text-midnight">Riwayat versi aturan</h2>
      @if($ruleSets->isEmpty())
        <div class="mt-4">
          <x-ui.empty-state title="Belum ada versi aturan" text="Buat versi aturan pertama sebelum menjadwalkan pertandingan." />
        </div>
      @else
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($ruleSets as $ruleSet)
            <li class="space-y-2 py-4 text-sm">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <strong class="num text-midnight">Versi {{ $ruleSet->version }}</strong>
                <span @class([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-lime text-midnight' => $ruleSet->status === 'active',
                  'bg-line-subtle text-muted' => $ruleSet->status !== 'active',
                ])>
                  {{ $ruleSet->status === 'active' ? 'Aktif' : ($ruleSet->status === 'superseded' ? 'Digantikan' : ucfirst($ruleSet->status)) }}
                </span>
              </div>
              <p class="num text-xs text-muted">
                @if($isVolleyball)
                  Best of {{ $ruleSet->sport_config['best_of'] ?? 5 }} · Set {{ $ruleSet->sport_config['points_per_set'] ?? 25 }}/{{ $ruleSet->sport_config['deciding_set_points'] ?? 15 }} · {{ $ruleSet->matches_count }} pertandingan
                @else
                  M/S/K: {{ $ruleSet->points_for_win }}/{{ $ruleSet->points_for_draw }}/{{ $ruleSet->points_for_loss }} · {{ $ruleSet->sport_config['periods'] ?? 2 }}×{{ $ruleSet->sport_config['period_minutes'] ?? 45 }} mnt · {{ $ruleSet->matches_count }} pertandingan
                @endif
              </p>
              @if($canManage && $ruleSet->status !== 'active')
                <form method="POST" action="{{ route('internal.competitions.rules.activate', [$competition, $ruleSet]) }}">
                  @csrf
                  <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Aktifkan v{{ $ruleSet->version }}</x-ui.button>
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
