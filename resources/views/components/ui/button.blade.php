@props(['variant' => 'primary', 'href' => null])
@php
  $cls = 'btn-tactile inline-flex min-h-12 items-center justify-center gap-2 rounded-full px-6 text-[15px] font-semibold disabled:cursor-not-allowed disabled:opacity-50';
  $cls .= match ($variant) {
    'secondary' => ' bg-white text-midnight border border-line hover:bg-line-subtle hover:border-midnight/30',
    'ghost'     => ' border border-white/25 text-white hover:border-lime hover:text-lime',
    default     => ' bg-lime text-midnight hover:bg-lime-hover',
  };
@endphp
@if ($href)
  <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</a>
@else
  <button {{ $attributes->merge(['class' => $cls, 'type' => 'button']) }}>{{ $slot }}</button>
@endif
