@props(['team' => null, 'participant' => null, 'size' => 64, 'centered' => true, 'alt' => ''])
@php
  $logo = $team['logo'] ?? null;
  if ($participant?->team?->logo_path && in_array($participant->status, ['approved', 'active'], true)) {
      $logo = route('public.teams.logo', $participant);
  }
  $name = $team['name'] ?? ($participant?->team?->short_name ?: $participant?->team?->name);
@endphp
<span {{ $attributes->class(['flex shrink-0 items-center justify-center', 'mx-auto' => $centered, 'rounded-full bg-graphite-soft font-display text-white' => ! $logo]) }}
      style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .35) }}px">
  @if($logo)
    <img src="{{ $logo }}" alt="{{ $alt }}" width="{{ $size }}" height="{{ $size }}" class="size-full object-contain">
  @else
    <span aria-hidden="true">{{ $team['initials'] ?? mb_strtoupper(mb_substr($name ?: '?', 0, 2)) }}</span>
  @endif
</span>
