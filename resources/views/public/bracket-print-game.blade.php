@php
  $hasScore = $match->is_result_confirmed || in_array($match->status, ['live', 'break', 'finished', 'suspended'], true);
  $start = $match->starts_at?->timezone($bracket['timezone'])->locale('id');
@endphp
<div class="print-game">
  <small>
    <b>{{ $match->match_number ?: '#'.$match->id }}</b>
    @if($start)
      <time datetime="{{ $start->toAtomString() }}">{{ $start->translatedFormat('j M Y') }}<br>{{ $start->format('H.i') }}</time>
    @else
      Waktu menyusul
    @endif
  </small>
  @foreach(['home', 'away'] as $side)
    @php
      $source = $match->{'source_'.$side.'_match_id'};
      $name = $match->{$side.'Team'}?->team?->name ?? ($source
          ? ($placement ? 'Kalah ' : 'Pemenang ').($bracket['source_labels'][$source] ?? '#'.$source)
          : ($bracket['slot_labels'][$match->id][$side] ?? 'Peserta belum ditentukan'));
      $won = $match->is_result_confirmed && $match->winner_team_competition_id !== null
          && $match->winner_team_competition_id === $match->{$side.'_team_competition_id'};
    @endphp
    <p @class(['font-bold' => $won])>
      {{ $name }}
      @if($hasScore)
        <span>{{ $match->{$side.'_score'} }} @if($match->hasPenaltyShootout())(PK {{ $match->{$side.'_penalty_score'} }})@endif</span>
      @endif
    </p>
  @endforeach
</div>
