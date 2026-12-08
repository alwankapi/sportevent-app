{{--
  Bracket knockout visual: satu kolom per ronde, laga sejajar ke tengah ronde berikutnya.
  Props:
    rounds            Collection<array{name: string, matches: Collection<MatchGame>}>
    sourceLabels      array<int, string>  id laga => nomor laga (untuk "Pemenang R2-M1")
    timezone          string              zona waktu event
    timezoneSuffix    string              mis. "WIB"
    matchUrl          ?Closure            fn (MatchGame) => string|null, tautan aksi utama per laga (opsional)
    matchUrlLabel     string              label tautan aksi utama
    secondaryUrl      ?Closure            fn (MatchGame) => string|null, tautan aksi tambahan per laga (opsional)
    secondaryUrlLabel string              label tautan aksi tambahan
    headingTag        string              level heading untuk nama ronde (h3 atau h4)
--}}
@props([
  'rounds',
  'sourceLabels' => [],
  'timezone' => 'Asia/Jakarta',
  'timezoneSuffix' => 'WIB',
  'matchUrl' => null,
  'matchUrlLabel' => 'Buka pertandingan',
  'secondaryUrl' => null,
  'secondaryUrlLabel' => 'Atur jadwal',
  'headingTag' => 'h4',
  'label' => 'Bracket',
  'published' => false,
])
@php
  $totalRounds = $rounds->count();
@endphp
<div {{ $attributes->class('bracket') }} data-bracket>
  <nav hidden data-bracket-navigation class="mb-5 flex flex-wrap items-center gap-2" aria-label="Ronde {{ $label }}">
    @foreach($rounds as $roundIndex => $round)
      <button type="button" data-bracket-go="{{ $roundIndex }}" class="bracket-round-button inline-flex min-h-11 items-center gap-2 rounded-full border border-line bg-white px-4 text-sm font-semibold text-midnight hover:border-midnight" @if($loop->first) aria-current="step" @endif>
        <span class="num text-xs">{{ $loop->iteration }}</span> {{ $round['name'] }}
      </button>
    @endforeach
  </nav>
  <div class="bracket-scroll overflow-x-auto pb-3" data-bracket-scroll role="region" aria-label="{{ $label }}" tabindex="0">
  <div class="bracket-canvas relative w-max">
  <svg class="bracket-connectors absolute inset-0 size-full text-muted" data-bracket-connectors aria-hidden="true" fill="none"></svg>
  <ol class="relative flex min-w-max items-stretch gap-12">
    @foreach($rounds as $roundIndex => $round)
      @php
        $isFinalRound = $roundIndex === $totalRounds - 1;
      @endphp
      <li class="bracket-round flex w-72 shrink-0 flex-col" data-bracket-round aria-label="{{ $round['name'] }}">
        <div class="mb-3 flex items-baseline justify-between gap-2 border-b border-line-subtle pb-2">
          <{{ $headingTag }} class="text-sm font-semibold text-midnight">{{ $round['name'] }}</{{ $headingTag }}>
          <span class="num text-xs text-muted">{{ $round['matches']->count() }} laga</span>
        </div>
        <ol class="bracket-matches relative flex flex-1 flex-col justify-around gap-4" data-bracket-matches>
          @foreach($round['matches'] as $match)
            @php
              $isDecided = $match->is_result_confirmed && $match->winner_team_competition_id !== null;
              $hasScore = $match->is_result_confirmed || in_array($match->status, ['live', 'break', 'finished', 'suspended'], true);
              $sides = [
                [
                  'team' => $match->homeTeam,
                  'name' => $match->homeTeam?->team?->name,
                  'placeholder' => $match->source_home_match_id ? 'Pemenang '.($sourceLabels[$match->source_home_match_id] ?? 'laga sebelumnya') : 'Peserta belum ditentukan',
                  'score' => $match->home_score,
                  'won' => $isDecided && $match->winner_team_competition_id === $match->home_team_competition_id,
                ],
                [
                  'team' => $match->awayTeam,
                  'name' => $match->awayTeam?->team?->name,
                  'placeholder' => $match->source_away_match_id ? 'Pemenang '.($sourceLabels[$match->source_away_match_id] ?? 'laga sebelumnya') : 'Peserta belum ditentukan',
                  'score' => $match->away_score,
                  'won' => $isDecided && $match->winner_team_competition_id === $match->away_team_competition_id,
                ],
              ];
              $actionUrl = $matchUrl ? $matchUrl($match) : null;
              $extraUrl = $secondaryUrl ? $secondaryUrl($match) : null;
              $venueName = $match->venue?->venue?->name;
            @endphp
            <li class="bracket-match w-full" data-bracket-match="{{ $match->id }}" data-source-home="{{ $match->source_home_match_id }}" data-source-away="{{ $match->source_away_match_id }}">
              <article class="rounded-[22px] border border-line bg-white p-3" aria-label="{{ $round['name'] }} {{ $match->match_number }}">
                <div class="flex items-center justify-between gap-2 px-1">
                  <span class="num text-xs font-semibold text-muted">{{ $match->match_number ?: 'Pertandingan' }}</span>
                  <x-match.status-badge :status="$match->status" class="px-2 py-0.5" />
                </div>
                <ul class="mt-2 space-y-1">
                  @foreach($sides as $side)
                    <li @class([
                      'flex min-h-12 items-center gap-2 rounded-xl px-2 text-sm',
                      'bg-midnight text-white on-dark' => $side['won'],
                      'bg-page text-midnight' => ! $side['won'],
                    ])>
                      @php
                        $team = $side['team']?->team;
                        $logoPath = $team?->logo_path;
                        $logo = null;
                        if ($logoPath && ! str_contains($logoPath, '..') && ! str_starts_with($logoPath, '/')) {
                          if ($published && in_array($side['team']->status, ['approved', 'active'], true) && \Illuminate\Support\Facades\Storage::disk('local')->exists($logoPath)) {
                            $logo = route('public.teams.logo', $side['team']);
                          } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath)) {
                            $logo = \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath);
                          }
                        }
                      @endphp
                      <x-match.team-logo :team="['name' => $side['name'] ?? $side['placeholder'], 'initials' => $team ? mb_strtoupper(mb_substr($team->short_name ?: $team->name, 0, 2)) : '?', 'logo' => $logo]" :size="28" :centered="false" />
                      @if($side['name'])
                        <span @class(['min-w-0 flex-1 truncate', 'font-semibold' => $side['won'] || ! $isDecided, 'text-muted' => $isDecided && ! $side['won']])>{{ $side['name'] }}</span>
                      @else
                        <span class="min-w-0 flex-1 truncate italic text-muted">{{ $side['placeholder'] }}</span>
                      @endif
                      <span class="flex shrink-0 items-center gap-2">
                        @if($side['won'])
                          <span class="rounded-full bg-lime px-2 py-0.5 text-[11px] font-bold text-midnight">{{ $isFinalRound ? 'Juara' : 'Lolos' }}</span>
                        @endif
                        @if($hasScore)
                          <span class="display num text-xl">{{ $side['score'] ?? '—' }}</span>
                        @endif
                      </span>
                    </li>
                  @endforeach
                </ul>
                <div class="mt-2 space-y-1 px-1">
                  <p class="num text-xs text-muted">
                    {{ $match->starts_at ? $match->starts_at->timezone($timezone)->locale('id')->translatedFormat('j M · H.i').' '.$timezoneSuffix : 'Waktu belum ditetapkan' }}@if($venueName) · {{ $venueName }}@endif
                  </p>
                  @if($actionUrl || $extraUrl)
                    <div class="flex flex-wrap items-center gap-3">
                      @if($extraUrl)
                        <a href="{{ $extraUrl }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-midnight underline hover:text-muted">{{ $secondaryUrlLabel }}<span class="visually-hidden"> {{ $match->match_number }}</span></a>
                      @endif
                      @if($actionUrl)
                        <a href="{{ $actionUrl }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-midnight underline hover:text-muted">{{ $matchUrlLabel }}<span class="visually-hidden"> {{ $match->match_number }}</span></a>
                      @endif
                    </div>
                  @endif
                </div>
              </article>
            </li>
          @endforeach
        </ol>
      </li>
    @endforeach
  </ol>
  </div>
  </div>
</div>
