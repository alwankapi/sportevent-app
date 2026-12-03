@props(['team', 'size' => 64])
<div class="mx-auto flex items-center justify-center overflow-hidden rounded-full bg-graphite-soft font-display text-white"
     style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .35) }}px">
  @if (! empty($team['logo']))<img src="{{ $team['logo'] }}" alt="" class="size-full object-cover">
  @else{{ $team['initials'] ?? mb_substr($team['name'], 0, 1) }}@endif
</div>
