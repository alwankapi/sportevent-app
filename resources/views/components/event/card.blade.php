@props(['event'])
@php
  $isClickable = ! empty($event['url']);
  $hasPoster = ! empty($event['poster']);
@endphp
<{{ $isClickable ? 'a' : 'article' }}
  @if ($isClickable) href="{{ $event['url'] }}" @elseif ($hasPoster) tabindex="0" @endif
  {{ $attributes->class(['on-dark w-[268px] shrink-0 snap-start overflow-hidden rounded-[22px] bg-graphite text-white focus-visible:-outline-offset-4', 'event-poster block self-start' => $hasPoster, 'flex aspect-[3/4] items-end' => ! $hasPoster]) }}
>
  @if ($hasPoster)
    <img src="{{ $event['poster'] }}" alt="Poster {{ $event['name'] }}" class="aspect-[3/4] w-full object-contain">
  @endif
  <div class="event-caption w-full bg-midnight p-5 wrap-anywhere">
    <div class="mb-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
      <span class="inline-flex items-center gap-2 text-lime"><x-ui.icon :name="$event['sport_icon']" /> {{ $event['sport'] }}</span>
      <x-event.registration-badge :status="$event['registration_status']" />
    </div>
    <p class="flex items-start gap-2 text-xl font-semibold"><x-ui.icon name="flag" class="mt-1.5" /> {{ $event['name'] }}</p>
    @if ($event['location'])
      <p class="mt-2 flex items-start gap-2 text-sm text-on-dark-muted"><x-ui.icon name="map-pin" class="mt-0.5" /> {{ $event['location'] }}</p>
    @endif
    <p class="num mt-2 flex items-start gap-2 text-sm text-on-dark-muted"><x-ui.icon name="calendar" class="mt-0.5" /> {{ $event['dates'] ?? 'Jadwal segera diperbarui' }}</p>
    @if ($isClickable)
      <p class="mt-4 flex items-center gap-2 text-sm font-semibold text-lime"><x-ui.icon name="user-plus" /> Daftarkan Tim</p>
    @endif
  </div>
</{{ $isClickable ? 'a' : 'article' }}>
