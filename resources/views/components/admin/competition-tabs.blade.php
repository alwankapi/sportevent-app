@props(['competition', 'active' => 'structure'])
@php
  $tabs = [
      ['key' => 'structure', 'label' => 'Struktur & Venue', 'route' => route('internal.competitions.structure', $competition)],
      ['key' => 'rules', 'label' => 'Regulasi Pertandingan', 'route' => route('internal.competitions.rules.index', $competition)],
      ['key' => 'roster', 'label' => 'Tim & Daftar Pemain', 'route' => route('internal.competitions.roster.index', $competition)],
      ['key' => 'matches', 'label' => 'Jadwal & Bracket', 'route' => route('internal.competitions.matches.index', $competition)],
  ];
@endphp
<nav aria-label="Navigasi kompetisi" class="flex flex-wrap gap-2 border-b border-line pb-4">
  @foreach($tabs as $tab)
    @php($isCurrent = $active === $tab['key'])
    <a href="{{ $tab['route'] }}" wire:navigate
       @if($isCurrent) aria-current="page" @endif
       @class([
           'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors',
           'bg-midnight text-lime' => $isCurrent,
           'border border-line bg-white text-midnight hover:bg-page' => ! $isCurrent,
       ])>
      {{ $tab['label'] }}
    </a>
  @endforeach
</nav>
