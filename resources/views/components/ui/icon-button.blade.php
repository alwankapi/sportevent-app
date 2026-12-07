@props(['icon' => 'edit', 'label', 'variant' => 'default', 'type' => 'button', 'href' => null])
@php
  $classes = match ($variant) {
      'danger' => 'inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-line bg-white text-danger transition-colors hover:border-danger/40 hover:bg-danger/10',
      default => 'inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-line bg-white text-midnight transition-colors hover:bg-page',
  };
@endphp
@if($href)
  <a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
    <x-ui.icon :name="$icon" />
  </a>
@else
  <button type="{{ $type }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->merge(['class' => $classes]) }}>
    <x-ui.icon :name="$icon" />
  </button>
@endif
