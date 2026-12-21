{{--
  Bracket knockout visual: satu kolom per ronde, laga sejajar ke tengah ronde berikutnya.
  Props:
    rounds            Collection<array{name: string, matches: Collection<MatchGame>}>
    sourceLabels      array<int, string>  id laga => nomor laga (untuk "Pemenang R2-M1")
    slotLabels        array<int, array{home: string, away: string}> label slot pra-kualifikasi
    thirdPlaceMatch   ?MatchGame          laga perebutan juara 3 (ditampilkan di bawah Final pada kolom akhir)
    timezone          string              zona waktu event
    timezoneSuffix    string              mis. "WIB"
    matchUrl          ?Closure            fn (MatchGame) => string|null, tautan aksi utama per laga (opsional)
    matchUrlLabel     string              label tautan aksi utama
    matchUrlIcon      ?string             ikon aksi utama sebagai pengganti garis bawah
    secondaryUrl      ?Closure            fn (MatchGame) => string|null, tautan aksi tambahan per laga (opsional)
    secondaryUrlLabel string              label tautan aksi tambahan
    headingTag        string              level heading untuk nama ronde (h3 atau h4)
--}}
@props([
  'rounds',
  'sourceLabels' => [],
  'slotLabels' => [],
  'thirdPlaceMatch' => null,
  'timezone' => 'Asia/Jakarta',
  'timezoneSuffix' => 'WIB',
  'navigate' => false,
  'matchUrl' => null,
  'matchUrlLabel' => 'Buka pertandingan',
  'matchUrlIcon' => null,
  'secondaryUrl' => null,
  'secondaryUrlLabel' => 'Atur jadwal',
  'headingTag' => 'h4',
  'label' => 'Bracket',
  'published' => false,
])
@php
  $totalRounds = $rounds->count();
  $matchLinkClass = 'inline-flex min-h-11 items-center gap-1 rounded-full px-2 text-xs font-semibold text-midnight transition-colors ' .
      ($matchUrlIcon ? 'border border-line bg-white hover:bg-line-subtle' : 'underline decoration-line underline-offset-4 hover:decoration-midnight');
@endphp
<div {{ $attributes->class('bracket') }} data-bracket>
  <nav hidden data-bracket-navigation class="mb-4 inline-flex flex-wrap items-center gap-1.5 rounded-full border border-line bg-page p-1" aria-label="Ronde {{ $label }}">
    @foreach($rounds as $roundIndex => $round)
      @php
        $roundCompleted = (bool) ($round['is_completed'] ?? ($round['matches']->isNotEmpty() && $round['matches']->every(fn ($m) => $m->is_result_confirmed)));
      @endphp
      <button type="button" data-bracket-go="{{ $roundIndex }}" class="bracket-round-button inline-flex min-h-11 items-center gap-2 rounded-full border border-transparent px-4 text-xs font-semibold text-midnight transition-colors hover:bg-white" @if($loop->first) aria-current="step" @endif>
        <span class="num text-[11px]">{{ $roundCompleted ? '✓' : $loop->iteration }}</span>
        <span @class(['line-through opacity-75' => $roundCompleted])>{{ $round['name'] }}</span>
      </button>
    @endforeach
  </nav>

  <div class="rounded-[22px] border border-line-subtle bg-page p-4 sm:p-6">
    <div class="bracket-scroll overflow-x-auto pb-2" data-bracket-scroll role="region" aria-label="{{ $label }}" tabindex="0">
      <div class="bracket-canvas relative w-max">
        <svg class="bracket-connectors absolute inset-0 size-full text-line" data-bracket-connectors aria-hidden="true" fill="none"></svg>
        <ol class="relative flex min-w-max items-stretch gap-12 sm:gap-14">
          @foreach($rounds as $roundIndex => $round)
            @php
              $isFinalRound = $roundIndex === $totalRounds - 1;
              $roundCompleted = (bool) ($round['is_completed'] ?? ($round['matches']->isNotEmpty() && $round['matches']->every(fn ($m) => $m->is_result_confirmed)));
              $columnMatchCount = $round['matches']->count() + ($isFinalRound && $thirdPlaceMatch ? 1 : 0);
            @endphp
            <li class="bracket-round flex w-[18.5rem] shrink-0 flex-col sm:w-[19.5rem]" data-bracket-round aria-label="{{ $round['name'] }}">
              <div class="mb-4 flex items-center justify-between gap-2 rounded-full border border-line bg-white px-4 py-2">
                <div class="flex min-w-0 items-center gap-2">
                  <span aria-hidden="true" @class([
                    'num flex size-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold',
                    'bg-success/10 text-success' => $roundCompleted,
                    'bg-midnight text-lime' => ! $roundCompleted && $isFinalRound,
                    'bg-page text-midnight' => ! $roundCompleted && ! $isFinalRound,
                  ])>{{ $roundCompleted ? '✓' : $loop->iteration }}</span>
                  <{{ $headingTag }} @class(['truncate text-xs font-semibold uppercase tracking-[.06em]', 'line-through text-muted' => $roundCompleted, 'text-midnight' => ! $roundCompleted])>{{ $round['name'] }}</{{ $headingTag }}>
                </div>
                @if($roundCompleted)
                  <span class="inline-flex shrink-0 items-center rounded-full bg-success/10 px-2 py-0.5 text-[11px] font-semibold text-success">Selesai</span>
                @else
                  <span class="num shrink-0 text-[11px] font-semibold text-muted">{{ $columnMatchCount }} laga</span>
                @endif
              </div>

              <ol class="bracket-matches relative flex flex-1 flex-col justify-around gap-4" data-bracket-matches>
                @foreach($round['matches'] as $match)
                  @php
                    $isDecided = $match->is_result_confirmed && $match->winner_team_competition_id !== null;
                    $hasScore = $match->is_result_confirmed || in_array($match->status, ['live', 'break', 'finished', 'suspended'], true);
                    $matchSlot = $slotLabels[$match->id] ?? $slotLabels[(string) $match->id] ?? null;
                    $sides = [
                      [
                        'team' => $match->homeTeam,
                        'name' => $match->homeTeam?->team?->name,
                        'placeholder' => $match->source_home_match_id
                            ? 'Pemenang '.($sourceLabels[$match->source_home_match_id] ?? 'laga sebelumnya')
                            : ($matchSlot['home'] ?? 'Peserta belum ditentukan'),
                        'score' => $match->home_score,
                        'penalty' => $match->home_penalty_score,
                        'won' => $isDecided && $match->winner_team_competition_id === $match->home_team_competition_id,
                      ],
                      [
                        'team' => $match->awayTeam,
                        'name' => $match->awayTeam?->team?->name,
                        'placeholder' => $match->source_away_match_id
                            ? 'Pemenang '.($sourceLabels[$match->source_away_match_id] ?? 'laga sebelumnya')
                            : ($matchSlot['away'] ?? 'Peserta belum ditentukan'),
                        'score' => $match->away_score,
                        'penalty' => $match->away_penalty_score,
                        'won' => $isDecided && $match->winner_team_competition_id === $match->away_team_competition_id,
                      ],
                    ];
                    $actionUrl = $matchUrl ? $matchUrl($match) : null;
                    $extraUrl = $secondaryUrl ? $secondaryUrl($match) : null;
                    $venueName = $match->venue?->venue?->name;
                  @endphp
                  <li class="bracket-match w-full"
                      data-bracket-match="{{ $match->id }}"
                      data-source-home="{{ $match->source_home_match_id }}"
                      data-source-away="{{ $match->source_away_match_id }}"
                      data-decided="{{ $isDecided ? 'true' : 'false' }}">
                    <article @class([
                      'overflow-hidden rounded-[22px] border bg-white',
                      'border-midnight' => $isFinalRound && ! $isDecided,
                      'border-line' => ! $isFinalRound || $isDecided,
                    ]) aria-label="{{ $round['name'] }} {{ $match->match_number }}">
                      <div class="flex items-center justify-between gap-2 border-b border-line-subtle bg-page/50 px-3.5 py-2">
                        <span class="num text-[11px] font-semibold uppercase tracking-[.06em] text-muted">
                          {{ $isFinalRound ? 'Final' : ($match->match_number ?: 'Pertandingan') }}
                          @if($isFinalRound && $match->match_number)
                            · {{ $match->match_number }}
                          @endif
                        </span>
                        <x-match.status-badge :status="$match->status" class="px-2.5 py-0.5 text-[11px]" />
                      </div>

                      <ul class="divide-y divide-line-subtle">
                        @foreach($sides as $side)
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
                          <li @class([
                            'flex min-h-13 items-center gap-2.5 px-3.5 py-2 text-sm',
                            'on-dark bg-midnight text-white' => $side['won'],
                            'bg-white text-midnight' => ! $side['won'],
                          ])>
                            <x-match.team-logo :team="['name' => $side['name'] ?? $side['placeholder'], 'initials' => $team ? mb_strtoupper(mb_substr($team->short_name ?: $team->name, 0, 2)) : '?', 'logo' => $logo]" :size="36" :centered="false" />
                            @if($side['name'])
                              <span @class([
                                'min-w-0 flex-1 truncate',
                                'font-semibold' => $side['won'] || ! $isDecided,
                                'line-through text-muted' => $isDecided && ! $side['won'],
                              ])>{{ $side['name'] }}</span>
                            @else
                              <span class="min-w-0 flex-1 truncate text-xs italic text-muted">{{ $side['placeholder'] }}</span>
                            @endif
                            <span class="flex shrink-0 items-center gap-2">
                              @if($side['won'])
                                <span class="rounded-full bg-lime px-2 py-0.5 text-[10px] font-bold uppercase tracking-[.04em] text-midnight">{{ $isFinalRound ? 'Juara' : 'Lolos' }}</span>
                              @endif
                              @if($hasScore)
                                <span class="flex min-w-8 flex-col items-end">
                                  <span @class([
                                    'display num text-right text-2xl leading-none',
                                    'text-lime' => $side['won'],
                                    'text-muted' => $isDecided && ! $side['won'],
                                    'text-midnight' => ! $isDecided,
                                  ])>{{ $side['score'] ?? '-' }}</span>
                                  @if($match->hasPenaltyShootout())
                                    <span @class([
                                      'num mt-1 text-[10px] font-bold leading-none',
                                      'text-on-dark-muted' => $side['won'],
                                      'text-muted' => ! $side['won'],
                                    ])>PK {{ $side['penalty'] }}</span>
                                  @endif
                                </span>
                              @endif
                            </span>
                          </li>
                        @endforeach
                      </ul>

                      @if($match->hasPenaltyShootout())
                        <p class="num border-t border-line-subtle bg-page/60 px-3.5 py-1.5 text-[11px] font-semibold text-midnight">
                          Adu penalti (PK) {{ $match->home_penalty_score }} – {{ $match->away_penalty_score }}
                        </p>
                      @endif

                      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line-subtle bg-page/40 px-3.5 py-2">
                        <p class="num min-w-0 truncate text-[11px] font-medium text-muted">
                          {{ $match->starts_at ? $match->starts_at->timezone($timezone)->locale('id')->translatedFormat('j M · H.i').' '.$timezoneSuffix : 'Waktu menyusul' }}@if($venueName) · {{ $venueName }}@endif
                        </p>
                        @if($actionUrl || $extraUrl)
                          <div class="flex shrink-0 items-center gap-2">
                            @if($extraUrl)
                              <a href="{{ $extraUrl }}" @if($navigate) wire:navigate @endif class="inline-flex min-h-11 items-center rounded-full px-2 text-xs font-semibold text-muted transition-colors hover:text-midnight">{{ $secondaryUrlLabel }}<span class="visually-hidden"> {{ $match->match_number }}</span></a>
                            @endif
                            @if($actionUrl)
                              <a href="{{ $actionUrl }}" @if($navigate) wire:navigate @endif class="{{ $matchLinkClass }}">
                                @if($matchUrlIcon)<x-ui.icon :name="$matchUrlIcon" />@endif
                                {{ $matchUrlLabel }}<span class="visually-hidden"> {{ $match->match_number }}</span>
                              </a>
                            @endif
                          </div>
                        @endif
                      </div>
                    </article>
                  </li>
                @endforeach

                @if($isFinalRound && $thirdPlaceMatch)
                  @php
                    $tp = $thirdPlaceMatch;
                    $tpDecided = $tp->is_result_confirmed && $tp->winner_team_competition_id !== null;
                    $tpHasScore = $tp->is_result_confirmed || in_array($tp->status, ['live', 'break', 'finished', 'suspended'], true);
                    $tpTitle = $tp->round_name ?: ($tp->stage?->name ?: 'Perebutan Juara 3');
                    $tpSides = [
                      [
                        'team' => $tp->homeTeam,
                        'name' => $tp->homeTeam?->team?->name,
                        'placeholder' => $tp->source_home_match_id
                            ? 'Kalah '.($sourceLabels[$tp->source_home_match_id] ?? $tp->sourceHomeMatch?->match_number ?? 'Semi Final 1')
                            : 'Peserta belum ditentukan',
                        'score' => $tp->home_score,
                        'penalty' => $tp->home_penalty_score,
                        'won' => $tpDecided && $tp->winner_team_competition_id === $tp->home_team_competition_id,
                      ],
                      [
                        'team' => $tp->awayTeam,
                        'name' => $tp->awayTeam?->team?->name,
                        'placeholder' => $tp->source_away_match_id
                            ? 'Kalah '.($sourceLabels[$tp->source_away_match_id] ?? $tp->sourceAwayMatch?->match_number ?? 'Semi Final 2')
                            : 'Peserta belum ditentukan',
                        'score' => $tp->away_score,
                        'penalty' => $tp->away_penalty_score,
                        'won' => $tpDecided && $tp->winner_team_competition_id === $tp->away_team_competition_id,
                      ],
                    ];
                    $tpActionUrl = $matchUrl ? $matchUrl($tp) : null;
                    $tpExtraUrl = $secondaryUrl ? $secondaryUrl($tp) : null;
                    $tpVenueName = $tp->venue?->venue?->name;
                  @endphp
                  <li class="bracket-match w-full pt-5" data-bracket-match="third-place-{{ $tp->id }}">
                    <div class="mb-2.5 flex items-center justify-between gap-2 px-1">
                      <span @class(['truncate text-[11px] font-semibold uppercase tracking-[.08em]', 'line-through text-muted' => $tp->is_result_confirmed, 'text-muted' => ! $tp->is_result_confirmed])>{{ $tpTitle }}</span>
                      @if($tp->is_result_confirmed)
                        <span class="inline-flex shrink-0 items-center rounded-full bg-success/10 px-2 py-0.5 text-[11px] font-semibold text-success">✓ Selesai</span>
                      @endif
                    </div>

                    <article class="overflow-hidden rounded-[22px] border border-line bg-white" aria-label="{{ $tpTitle }} {{ $tp->match_number }}">
                      <div class="flex items-center justify-between gap-2 border-b border-line-subtle bg-page/50 px-3.5 py-2">
                        <span class="num text-[11px] font-semibold uppercase tracking-[.06em] text-muted">{{ $tp->match_number ?: '3RD' }}</span>
                        <x-match.status-badge :status="$tp->status" class="px-2.5 py-0.5 text-[11px]" />
                      </div>

                      <ul class="divide-y divide-line-subtle">
                        @foreach($tpSides as $side)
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
                          <li @class([
                            'flex min-h-13 items-center gap-2.5 px-3.5 py-2 text-sm',
                            'on-dark bg-midnight text-white' => $side['won'],
                            'bg-white text-midnight' => ! $side['won'],
                          ])>
                            <x-match.team-logo :team="['name' => $side['name'] ?? $side['placeholder'], 'initials' => $team ? mb_strtoupper(mb_substr($team->short_name ?: $team->name, 0, 2)) : '?', 'logo' => $logo]" :size="36" :centered="false" />
                            @if($side['name'])
                              <span @class([
                                'min-w-0 flex-1 truncate',
                                'font-semibold' => $side['won'] || ! $tpDecided,
                                'line-through text-muted' => $tpDecided && ! $side['won'],
                              ])>{{ $side['name'] }}</span>
                            @else
                              <span class="min-w-0 flex-1 truncate text-xs italic text-muted">{{ $side['placeholder'] }}</span>
                            @endif
                            <span class="flex shrink-0 items-center gap-2">
                              @if($side['won'])
                                <span class="rounded-full bg-lime px-2 py-0.5 text-[10px] font-bold uppercase tracking-[.04em] text-midnight">Juara 3</span>
                              @endif
                              @if($tpHasScore)
                                <span class="flex min-w-8 flex-col items-end">
                                  <span @class([
                                    'display num text-right text-2xl leading-none',
                                    'text-lime' => $side['won'],
                                    'text-muted' => $tpDecided && ! $side['won'],
                                    'text-midnight' => ! $tpDecided,
                                  ])>{{ $side['score'] ?? '-' }}</span>
                                  @if($tp->hasPenaltyShootout())
                                    <span @class([
                                      'num mt-1 text-[10px] font-bold leading-none',
                                      'text-on-dark-muted' => $side['won'],
                                      'text-muted' => ! $side['won'],
                                    ])>PK {{ $side['penalty'] }}</span>
                                  @endif
                                </span>
                              @endif
                            </span>
                          </li>
                        @endforeach
                      </ul>

                      @if($tp->hasPenaltyShootout())
                        <p class="num border-t border-line-subtle bg-page/60 px-3.5 py-1.5 text-[11px] font-semibold text-midnight">
                          Adu penalti (PK) {{ $tp->home_penalty_score }} – {{ $tp->away_penalty_score }}
                        </p>
                      @endif

                      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line-subtle bg-page/40 px-3.5 py-2">
                        <p class="num min-w-0 truncate text-[11px] font-medium text-muted">
                          {{ $tp->starts_at ? $tp->starts_at->timezone($timezone)->locale('id')->translatedFormat('j M · H.i').' '.$timezoneSuffix : 'Waktu menyusul' }}@if($tpVenueName) · {{ $tpVenueName }}@endif
                        </p>
                        @if($tpActionUrl || $tpExtraUrl)
                          <div class="flex shrink-0 items-center gap-2">
                            @if($tpExtraUrl)
                              <a href="{{ $tpExtraUrl }}" @if($navigate) wire:navigate @endif class="inline-flex min-h-11 items-center rounded-full px-2 text-xs font-semibold text-muted transition-colors hover:text-midnight">{{ $secondaryUrlLabel }}<span class="visually-hidden"> {{ $tp->match_number }}</span></a>
                            @endif
                            @if($tpActionUrl)
                              <a href="{{ $tpActionUrl }}" @if($navigate) wire:navigate @endif class="{{ $matchLinkClass }}">
                                @if($matchUrlIcon)<x-ui.icon :name="$matchUrlIcon" />@endif
                                {{ $matchUrlLabel }}<span class="visually-hidden"> {{ $tp->match_number }}</span>
                              </a>
                            @endif
                          </div>
                        @endif
                      </div>
                    </article>
                  </li>
                @endif
              </ol>
            </li>
          @endforeach
        </ol>
      </div>
    </div>
  </div>
</div>
