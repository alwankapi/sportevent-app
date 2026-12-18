@props(['event'])
@php($isClickable = ! empty($event['url']))
<{{ $isClickable ? 'a' : 'article' }}
  @if ($isClickable) href="{{ $event['url'] }}" @endif
  {{ $attributes->class(['relative block h-[360px] w-[268px] shrink-0 snap-start overflow-hidden rounded-[22px] bg-graphite', 'group card-interactive' => $isClickable]) }}
>
  @if (! empty($event['poster']))<img src="{{ $event['poster'] }}" alt="Poster {{ $event['name'] }}" class="absolute inset-0 size-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.05]">@endif
  <span class="absolute right-3.5 top-3.5 rounded-full bg-lime px-3 py-1 text-xs font-semibold text-midnight transition-transform duration-200 group-hover:-translate-y-0.5">{{ $event['sport'] }}</span>
  <div class="absolute inset-x-0 bottom-0 bg-midnight/90 p-5 text-white transition-colors duration-200 group-hover:bg-midnight">
    @if ($event['is_coming_soon'] ?? false)
      <span class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-lime px-3 py-1 text-xs font-semibold text-midnight">
        <x-ui.icon name="lock" />
        Segera hadir
      </span>
    @elseif ($event['registration_closed'] ?? false)
      <span class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-line px-3 py-1 text-xs font-semibold text-muted">
        <x-ui.icon name="x-circle" />
        Pendaftaran ditutup
      </span>
    @endif
    <p class="text-xl font-semibold">{{ $event['name'] }}</p>
    <p class="mt-1 text-[13px] text-on-dark-muted">{{ $event['meta'] }}</p>
  </div>
</{{ $isClickable ? 'a' : 'article' }}>
