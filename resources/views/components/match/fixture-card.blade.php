@props(['match'])
<a href="{{ $match['url'] }}" {{ $attributes->class('group card-interactive flex min-w-0 flex-col overflow-hidden rounded-card border border-line bg-white text-midnight hover:border-midnight focus-visible:outline-offset-4') }}>
  <div class="on-dark flex flex-wrap items-center justify-between gap-2 bg-midnight px-4 py-3 sm:px-5">
    <div class="min-w-0 flex-auto basis-36 wrap-anywhere">
      @if (mb_strtolower(trim($match['event'])) !== mb_strtolower(trim($match['competition'])))
        <p class="text-xs font-medium text-on-dark-muted">{{ $match['event'] }}</p>
      @endif
      <p class="mt-0.5 text-sm font-semibold text-white">{{ $match['competition'] }}</p>
    </div>
    <x-match.status-badge :status="$match['status']" />
  </div>

  <div class="my-auto grid grid-cols-[1fr_auto_1fr] items-start gap-2 px-3 py-6 text-center">
    @foreach (['home', 'away'] as $side)
      @if ($side === 'away')
        <div class="num flex min-h-14 flex-col items-center justify-center">
          @if (isset($match['score']))
            <p class="display flex items-center gap-2 text-4xl">
              {{ $match['score'][0] }} <span class="text-muted">–</span> {{ $match['score'][1] }}
            </p>
            @if (! empty($match['penalty_score']))
              <p class="mt-2 rounded-full bg-page px-2 py-1 text-xs font-semibold">PK {{ $match['penalty_score'][0] }} – {{ $match['penalty_score'][1] }}</p>
            @endif
          @elseif ($match['status'] === 'scheduled' && $match['time'])
            <p class="display text-3xl">{{ $match['time'] }}</p>
            <p class="mt-1 max-w-20 wrap-anywhere text-xs font-semibold text-muted">{{ $match['timezone'] }}</p>
          @elseif (in_array($match['status'], ['live', 'break', 'finished'], true))
            <span class="max-w-20 text-xs font-medium text-muted">Skor belum tersedia</span>
          @else
            <span class="display text-2xl text-muted">VS</span>
          @endif
        </div>
      @endif
      <div class="min-w-0">
        <x-match.team-logo :team="$match[$side]" :size="56" />
        <p class="mt-3 wrap-anywhere text-sm font-semibold leading-snug">{{ $match[$side]['name'] }}</p>
      </div>
    @endforeach
  </div>

  <div class="mx-4 flex flex-wrap items-center justify-between gap-2 border-t border-line py-3 text-xs sm:mx-5">
    <span class="num flex flex-wrap items-center gap-1.5 text-muted">
      {{ $match['sport'] }}
      @isset($match['date'])
        <span aria-hidden="true">·</span> {{ $match['date'] }}
      @endisset
      @if ($match['status'] !== 'scheduled' && $match['time'])
        <span aria-hidden="true">·</span> {{ $match['time'] }} {{ $match['timezone'] }}
      @endif
    </span>
    <span class="inline-flex items-center gap-2 font-semibold">
      Lihat detail
      <span class="flex size-7 items-center justify-center rounded-full bg-lime text-midnight">
        <x-ui.icon name="arrow-left" class="rotate-180" />
      </span>
    </span>
  </div>
</a>
