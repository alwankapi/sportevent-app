@props(['variant' => 'primary', 'href' => null])
@php
  $cls = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full px-6 text-[15px] font-semibold transition disabled:cursor-not-allowed disabled:opacity-50';
  $cls .= match ($variant) {
    'secondary' => ' bg-white text-midnight border border-line hover:bg-line-subtle',
    'ghost'     => ' border border-white/25 text-white hover:border-lime',
    default     => ' bg-lime text-midnight hover:bg-lime-hover',
  };
@endphp
@if ($href)
  <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>{{ $slot }}</a>
@else
  <button {{ $attributes->merge(['class' => $cls, 'type' => 'button']) }}>{{ $slot }}</button>
@endif
