@props(['label', 'value', 'highlight' => false])
<div {{ $attributes->class(['rounded-card p-5', 'bg-lime' => $highlight, 'bg-white' => ! $highlight]) }}>
  <p class="label {{ $highlight ? '!text-midnight' : '' }}">{{ $label }}</p>
  <p class="display num mt-2 text-6xl">{{ $value }}</p>
</div>
