{{-- Kartu sorotan. $match = view model dari controller; komponen tidak query DB. --}}
@props(['match'])
<article {{ $attributes->class('on-dark rounded-[28px] bg-midnight p-8 text-white') }}>
  <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-6 text-center">
    <div><x-match.team-logo :team="$match['home']" :size="88" /><b class="mt-3 block">{{ $match['home']['name'] }}</b></div>
    <div>
      <x-match.status-badge :status="$match['status']" />
      @if (isset($match['score']))
        <p class="display num my-3 text-7xl sm:text-8xl">{{ $match['score'][0] }} – {{ $match['score'][1] }}</p>
      @else
        <p class="display my-4 text-5xl text-lime">VS</p>
      @endif
      <p class="text-sm text-on-dark-muted">{{ $match['meta'] }}</p>
      @isset($match['updated_at'])<p class="mt-1 text-xs text-on-dark-muted">Diperbarui {{ $match['updated_at'] }}</p>@endisset
      <x-ui.button class="mt-4" href="{{ $match['url'] }}">Lihat pertandingan</x-ui.button>
    </div>
    <div><x-match.team-logo :team="$match['away']" :size="88" /><b class="mt-3 block">{{ $match['away']['name'] }}</b></div>
  </div>
</article>
