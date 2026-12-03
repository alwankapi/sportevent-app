@props(['label', 'value', 'highlight' => false])
<div {{ $attributes->class(['card-interactive rounded-card p-5', 'bg-lime' => $highlight, 'bg-white' => ! $highlight]) }}>
  <p class="label {{ $highlight ? '!text-midnight' : '' }}">{{ $label }}</p>
  <p class="display num mt-2 text-6xl" @if(is_numeric($value)) data-countup="{{ $value }}" @endif>{{ $value }}</p>
</div>
