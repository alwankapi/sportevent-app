@props(['team', 'size' => 64, 'centered' => true])
<div {{ $attributes->class(['flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-graphite-soft font-display text-white', 'mx-auto' => $centered]) }}
     style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .35) }}px">
  @if (! empty($team['logo']))<img src="{{ $team['logo'] }}" alt="" width="{{ $size }}" height="{{ $size }}" class="size-full object-cover">
  @else{{ $team['initials'] ?? mb_substr($team['name'], 0, 1) }}@endif
</div>
