@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="{{ route('internal.competitions.structure', $competition) }}">← Kembali ke struktur kompetisi</a>

  <div>
    <p class="label">{{ $competition->sport->name }} · {{ $competition->event->name }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif
  @if($errors->any())
    <div role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="grid gap-6 xl:grid-cols-[1fr_26rem]">
    <section class="space-y-4" aria-labelledby="match-list-heading">
      <h2 id="match-list-heading" class="text-lg font-semibold text-midnight">Daftar pertandingan</h2>
      @if($matches->isEmpty())
        <x-ui.empty-state title="Belum ada jadwal pertandingan" text="Tambahkan pertandingan manual atau bangun bracket knockout di panel sebelah." />
      @else
        <div class="space-y-4">
          @foreach($matches as $match)
            <article class="rounded-card border border-line bg-white p-5">
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                  <x-match.status-badge :status="$match->status" />
                  <span class="text-xs font-medium text-muted">
                    {{ $match->round_name ?: 'Pertandingan' }}{{ $match->match_number ? ' · #'.$match->match_number : '' }}
                  </span>
                </div>
                <span class="num text-xs text-muted">{{ $match->starts_at ? $match->starts_at->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB' : 'Waktu belum ditetapkan' }}</span>
              </div>

              <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                  <p class="text-base font-semibold text-midnight">
                    {{ $match->homeTeam?->team?->name ?: 'Peserta belum ditetapkan' }}
                    <span class="num mx-1">{{ $match->home_score ?? 0 }}–{{ $match->away_score ?? 0 }}</span>
                    {{ $match->awayTeam?->team?->name ?: 'Peserta belum ditetapkan' }}
                  </p>
                  <p class="mt-1 text-xs text-muted">
                    {{ $match->stage->name }}{{ $match->group ? ' · '.$match->group->name : '' }} · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}
                  </p>
                </div>
                <div class="flex flex-wrap gap-2">
                  <a href="{{ route('internal.competitions.matches.lineup', $match) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">DSP</a>
                  <a href="{{ route('internal.scores.show', $match) }}" class="inline-flex min-h-11 items-center rounded-full bg-lime px-4 text-xs font-semibold text-midnight hover:bg-lime-hover">Konsol Skor</a>
                </div>
              </div>

              <details class="mt-4 border-t border-line-subtle pt-3">
                <summary class="inline-flex min-h-11 cursor-pointer items-center text-xs font-semibold text-midnight underline">
                  Atur jadwal &amp; operator pertandingan
                </summary>
                <div class="mt-3 space-y-5">
                  @if(! $match->is_result_confirmed)
                    <form method="POST" action="{{ route('internal.competitions.matches.update', [$competition, $match]) }}" class="grid gap-4 sm:grid-cols-2">
                      @csrf @method('PUT')
                      <input type="hidden" name="stage_id" value="{{ $match->stage_id }}">
                      <input type="hidden" name="group_id" value="{{ $match->group_id }}">
                      <input type="hidden" name="rule_set_id" value="{{ $match->rule_set_id }}">
                      <input type="hidden" name="home_team_competition_id" value="{{ $match->home_team_competition_id }}">
                      <input type="hidden" name="away_team_competition_id" value="{{ $match->away_team_competition_id }}">
                      <input type="hidden" name="competition_venue_id" value="{{ $match->competition_venue_id }}">
                      <input type="hidden" name="round_name" value="{{ $match->round_name }}">
                      <input type="hidden" name="match_number" value="{{ $match->match_number }}">
                      <label class="block text-xs font-semibold text-midnight">Mulai<input type="datetime-local" name="starts_at" value="{{ old('starts_at', $match->starts_at?->format('Y-m-d\TH:i')) }}" required class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3"></label>
                      <label class="block text-xs font-semibold text-midnight">Selesai<input type="datetime-local" name="ends_at" value="{{ old('ends_at', $match->ends_at?->format('Y-m-d\TH:i')) }}" class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3"></label>
                      <div class="sm:col-span-2">
                        <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Perbarui jadwal</x-ui.button>
                      </div>
                    </form>
                    <form method="POST" action="{{ route('internal.competitions.matches.operators.store', [$competition, $match]) }}" class="flex flex-wrap items-end gap-3 border-t border-line-subtle pt-4">
                      @csrf
                      <label class="block flex-1 text-xs font-semibold text-midnight">Operator aktif
                        <select name="user_id" required class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3">
                          @foreach(\App\Models\User::where('status', 'active')->orderBy('name')->get() as $operator)
                            <option value="{{ $operator->id }}">{{ $operator->name }}</option>
                          @endforeach
                        </select>
                      </label>
                      <x-ui.button variant="secondary" type="submit" class="min-h-11 px-4 text-xs">Tugaskan operator</x-ui.button>
                    </form>
                  @endif
                  @if($match->assignments->isNotEmpty())
                    <ul class="divide-y divide-line-subtle border-t border-line-subtle pt-2 text-xs">
                      @foreach($match->assignments as $assignment)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-2">
                          <span class="font-medium text-midnight">{{ $assignment->user->name }} · {{ $assignment->status }}</span>
                          @if($assignment->status === 'active')
                            <form method="POST" action="{{ route('internal.competitions.matches.operators.revoke', [$competition, $match, $assignment]) }}">
                              @csrf
                              <button type="submit" class="min-h-11 font-semibold text-danger underline">Cabut</button>
                            </form>
                          @endif
                        </li>
                      @endforeach
                    </ul>
                  @endif
                </div>
              </details>
            </article>
          @endforeach
        </div>
        <div>{{ $matches->links() }}</div>
      @endif
    </section>

    <div class="space-y-6">
      <section class="rounded-card border border-line bg-white p-6" aria-labelledby="match-create-heading">
        <h2 id="match-create-heading" class="text-lg font-semibold text-midnight">Tambahkan pertandingan</h2>
        <form method="POST" action="{{ route('internal.competitions.matches.store', $competition) }}" class="mt-4 space-y-4">
          @csrf
          <label class="block text-sm font-semibold text-midnight">Tahap<select name="stage_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"><option value="">Pilih tahap</option>@foreach($competition->stages as $stage)<option value="{{ $stage->id }}">{{ $stage->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-semibold text-midnight">Grup<select name="group_id" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"><option value="">Tidak ada / knockout</option>@foreach($competition->groups as $group)<option value="{{ $group->id }}">{{ $group->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-semibold text-midnight">Rule set<select name="rule_set_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"><option value="">Pilih rule set</option>@foreach($competition->ruleSets as $ruleSet)<option value="{{ $ruleSet->id }}">Versi {{ $ruleSet->version }} · {{ $ruleSet->status }}</option>@endforeach</select></label>
          <label class="block text-sm font-semibold text-midnight">Tim home<select name="home_team_competition_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"><option value="">Pilih tim</option>@foreach($competition->teamCompetitions as $team)<option value="{{ $team->id }}">{{ $team->team->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-semibold text-midnight">Tim away<select name="away_team_competition_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"><option value="">Pilih tim</option>@foreach($competition->teamCompetitions as $team)<option value="{{ $team->id }}">{{ $team->team->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-semibold text-midnight">Venue<select name="competition_venue_id" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"><option value="">Belum ditetapkan</option>@foreach($competition->competitionVenues as $venue)<option value="{{ $venue->id }}">{{ $venue->venue->name }}</option>@endforeach</select></label>
          <label class="block text-sm font-semibold text-midnight">Ronde<input name="round_name" maxlength="80" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4"></label>
          <label class="block text-sm font-semibold text-midnight">Nomor pertandingan<input name="match_number" maxlength="40" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4"></label>
          <label class="block text-sm font-semibold text-midnight">Mulai (wajib)<input type="datetime-local" name="starts_at" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4"></label>
          <label class="block text-sm font-semibold text-midnight">Selesai perkiraan<input type="datetime-local" name="ends_at" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4"></label>
          <x-ui.button type="submit" class="w-full">Simpan jadwal</x-ui.button>
        </form>
      </section>

      <section class="rounded-card border border-line bg-white p-6" aria-labelledby="bracket-heading">
        <h2 id="bracket-heading" class="text-lg font-semibold text-midnight">Bangun bracket knockout</h2>
        <form method="POST" action="{{ route('internal.competitions.matches.bracket.store', $competition) }}" class="mt-4 space-y-4">
          @csrf
          <label class="block text-sm font-semibold text-midnight">Tahap knockout
            <select name="stage_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
              <option value="">Pilih tahap knockout</option>
              @foreach($competition->stages->where('stage_type', 'knockout') as $stage)
                <option value="{{ $stage->id }}">{{ $stage->name }}</option>
              @endforeach
            </select>
          </label>
          <fieldset class="space-y-1">
            <legend class="text-sm font-semibold text-midnight">Tim peserta (2/4/8/16 tim)</legend>
            @foreach($competition->teamCompetitions as $team)
              <label class="flex min-h-11 items-center gap-3 border-b border-line-subtle py-2 text-sm">
                <input type="checkbox" name="team_ids[]" value="{{ $team->id }}" class="size-4">
                <span>{{ $team->team->name }}{{ $team->seed_number ? ' · Seed '.$team->seed_number : '' }}</span>
              </label>
            @endforeach
          </fieldset>
          <x-ui.button variant="secondary" type="submit" class="w-full">Bangun bracket</x-ui.button>
        </form>
      </section>
    </div>
  </div>
</div>
@endsection
