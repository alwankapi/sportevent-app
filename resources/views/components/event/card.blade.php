@props(['event'])
<a href="{{ $event['url'] }}" {{ $attributes->class('relative block h-[360px] w-[268px] shrink-0 snap-start overflow-hidden rounded-[22px] bg-graphite') }}>
  @if (! empty($event['poster']))<img src="{{ $event['poster'] }}" alt="Poster {{ $event['name'] }}" class="absolute inset-0 size-full object-cover">@endif
  <span class="absolute right-3.5 top-3.5 rounded-full bg-lime px-3 py-1 text-xs font-semibold text-midnight">{{ $event['sport'] }}</span>
  <div class="absolute inset-x-0 bottom-0 bg-midnight/90 p-5 text-white">
    <p class="text-xl font-semibold">{{ $event['name'] }}</p>
    <p class="mt-1 text-[13px] text-on-dark-muted">{{ $event['meta'] }}</p>
  </div>
</a>
