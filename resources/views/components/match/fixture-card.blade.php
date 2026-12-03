@props(['match'])
<a href="{{ $match['url'] }}" {{ $attributes->class('on-dark block rounded-[22px] bg-graphite p-6 text-white') }}>
  <div class="flex items-center justify-between">
    <div class="text-center"><x-match.team-logo :team="$match['home']" /><b class="mt-2 block text-sm">{{ $match['home']['name'] }}</b></div>
    <span class="flex size-10 items-center justify-center rounded-full bg-lime text-[13px] font-bold text-midnight">VS</span>
    <div class="text-center"><x-match.team-logo :team="$match['away']" /><b class="mt-2 block text-sm">{{ $match['away']['name'] }}</b></div>
  </div>
  <div class="num mt-5 flex justify-between text-sm text-on-dark-muted"><span>{{ $match['date'] }}</span><span>{{ $match['time'] }}</span></div>
  <p class="mt-3 text-sm font-semibold text-lime">Lihat detail →</p>
</a>
