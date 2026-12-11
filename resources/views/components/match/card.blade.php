{{-- Kartu sorotan. $match = view model dari controller; komponen tidak query DB. --}}
@props(['match'])
<article {{ $attributes->class('on-dark card-interactive rounded-[28px] border border-graphite-soft/60 bg-midnight p-8 text-white') }}>

  <div class="flex items-center justify-center">
    <x-match.status-badge :status="$match['status']" />
  </div>

  <div class="flex items-center justify-between gap-4">
    <div class="flex-1 text-center">
      <x-match.team-logo :team="$match['home']" :size="72" />
      <b class="mt-3 block text-sm line-clamp-2">{{ $match['home']['name'] }}</b>
    </div>
    
    <div class="flex flex-col items-center">
      @if (isset($match['score']))
        <div class="num flex items-center gap-2 display num my-3 text-5xl sm:text-8xl">
          <span>{{ $match['score'][0] }}</span>
          <span class="text-on-dark-muted">–</span>
          <span>{{ $match['score'][1] }}</span>
        </div>
        @if (! empty($match['penalty_score']))
          <p class="num -mt-1 inline-flex items-center rounded-full bg-graphite px-3 py-1 text-xs font-bold text-lime">
            PK {{ $match['penalty_score'][0] }} – {{ $match['penalty_score'][1] }}
          </p>
        @endif
      @else
        <div class="flex size-12 items-center justify-center rounded-full bg-lime text-sm font-bold text-midnight">VS</div>
      @endif
    </div>
    
    <div class="flex-1 text-center">
      <x-match.team-logo :team="$match['away']" :size="72" />
      <b class="mt-3 block text-sm line-clamp-2">{{ $match['away']['name'] }}</b>
    </div>
  </div>

  <div class="pt-4 text-xs text-on-dark-muted text-center">
    <p>{{ $match['meta'] }}</p>
    @isset($match['updated_at'])<p class="num">{{ $match['updated_at'] }}</p>@endisset
  </div>
  
  <div class="mt-6 flex items-center justify-between border-t border-graphite-soft/60 pt-4"></div>
  
  <div class="mt-4 flex items-center justify-center">
    <x-ui.button size="sm" href="{{ $match['url'] }}">Lihat pertandingan</x-ui.button>
  </div>
</article>
