@props(['match'])
<a href="{{ $match['url'] }}" {{ $attributes->class('on-dark group card-interactive block rounded-[22px] border border-transparent bg-graphite p-6 text-white hover:border-lime/60') }}>
  <div class="flex items-center justify-between">
    <div class="text-center"><x-match.team-logo :team="$match['home']" /><b class="mt-2 block text-sm">{{ $match['home']['name'] }}</b></div>
    <span class="flex size-10 items-center justify-center rounded-full bg-lime text-[13px] font-bold text-midnight transition-transform duration-200 group-hover:scale-110">VS</span>
    <div class="text-center"><x-match.team-logo :team="$match['away']" /><b class="mt-2 block text-sm">{{ $match['away']['name'] }}</b></div>
  </div>
  <div class="num mt-5 flex justify-between text-sm text-on-dark-muted"><span>{{ $match['date'] }}</span><span>{{ $match['time'] }}</span></div>
  <p class="mt-3 text-sm font-semibold text-lime">Lihat detail <span class="inline-block transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">→</span></p>
</a>
