@props(['label', 'value', 'highlight' => false, 'href' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['card-interactive flex h-full min-w-0 flex-col justify-between gap-5 rounded-card border p-4 text-midnight sm:p-5', 'hover:border-midnight' => $href, 'border-lime bg-lime' => $highlight, 'border-line bg-white' => ! $highlight]) }}>
  <div class="flex flex-col-reverse items-start justify-between gap-3 sm:flex-row">
    <p class="label min-w-0 wrap-anywhere {{ $highlight ? '!text-midnight' : '' }}">{{ $label }}</p>
    @isset($icon)
      <span @class(['flex size-11 shrink-0 items-center justify-center rounded-full', 'bg-midnight text-lime' => $highlight, 'bg-page text-midnight' => ! $highlight]) aria-hidden="true">
        {{ $icon }}
      </span>
    @endisset
  </div>
  <p class="display num wrap-anywhere text-5xl sm:text-6xl" @if(is_numeric($value)) data-countup="{{ $value }}" @endif>{{ $value }}</p>
</{{ $tag }}>
