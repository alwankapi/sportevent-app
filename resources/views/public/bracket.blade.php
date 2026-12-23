@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium text-muted">
  <a href="{{ route('public.home') }}" wire:navigate class="text-midnight hover:underline">Beranda</a>
  <span class="mx-2 text-line">/</span>
  <span class="text-midnight">{{ $title }}</span>
</nav>

<div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div>
    <p class="label">Bagan Sistem Gugur</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">Bracket</h1>
    <p class="mt-2 max-w-2xl text-[15px] text-muted">Ikuti jalur eliminasi dari babak gugur hingga Final dan Perebutan Juara 3 secara berurutan.</p>
  </div>
  @if($brackets->isNotEmpty())
    <x-ui.button onclick="window.print()" class="shrink-0 self-start sm:self-end">
      <x-ui.icon name="printer" /> Cetak Bracket
    </x-ui.button>
  @endif
  @if($brackets->count() > 1)
    <nav aria-label="Daftar babak gugur" class="flex flex-wrap gap-2">
      @foreach($brackets as $bracket)
        <a href="#bracket-{{ $bracket['competition']->id }}-{{ $bracket['stage']?->id ?? 'all' }}"
           class="inline-flex min-h-11 items-center rounded-full border border-line bg-white px-4 text-xs font-semibold text-midnight transition-colors hover:border-midnight hover:bg-page">
          {{ $bracket['stage']?->name ?? 'Bagan '.$loop->iteration }}
        </a>
      @endforeach
    </nav>
  @endif
</div>

@include('public.competition-filter')
@if(! $filter->competition)
  <x-ui.empty-state :title="$filter->eventGroups->isEmpty() ? 'Belum ada kompetisi publik' : ($filter->event ? 'Pilih kompetisi untuk melihat bracket' : 'Pilih event untuk melihat bracket')" />
@elseif($brackets->isEmpty() && $leagueOnly)
  <x-ui.empty-state title="Bracket tidak tersedia" text="Kompetisi ini menggunakan sistem liga tanpa fase gugur.">
    <x-ui.button :href="route('public.klasemen', $filter->parameters())" wire:navigate>Lihat klasemen</x-ui.button>
  </x-ui.empty-state>
@elseif($brackets->isEmpty())
  <x-ui.empty-state title="Belum ada bracket" text="Bagan akan tampil setelah panitia menyusun babak gugur untuk kompetisi ini." />
@else
  @include('public.bracket-print')
  <div class="space-y-8">
    @foreach($brackets as $bracket)
      @php
        $totalBracketMatches = $bracket['rounds']->sum(fn ($r) => $r['matches']->count()) + ($bracket['third_place_match'] ? 1 : 0);
        $confirmedBracketMatches = $bracket['rounds']->sum(fn ($r) => $r['matches']->where('is_result_confirmed', true)->count())
            + ($bracket['third_place_match']?->is_result_confirmed ? 1 : 0);
        $hasLiveMatch = $bracket['rounds']->contains(fn ($r) => $r['matches']->contains('status', 'live'))
            || $bracket['third_place_match']?->status === 'live';
      @endphp

      <section id="bracket-{{ $bracket['competition']->id }}-{{ $bracket['stage']?->id ?? 'all' }}"
               data-reveal
               class="overflow-hidden rounded-card border border-line bg-white"
               aria-labelledby="bracket-title-{{ $bracket['competition']->id }}-{{ $bracket['stage']?->id ?? 'all' }}">
        {{-- Header gelap khas Sports Operations --}}
        <div class="on-dark flex flex-col gap-4 bg-midnight px-5 py-5 text-white sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-6">
          <div class="min-w-0">
            <p class="label text-on-dark-muted">
              {{ $bracket['competition']->sport->name }} · {{ $bracket['competition']->event->name }}
              @if($bracket['stage'])
                · {{ $bracket['stage']->name }}
              @endif
            </p>
            <h2 id="bracket-title-{{ $bracket['competition']->id }}-{{ $bracket['stage']?->id ?? 'all' }}" class="display mt-1.5 text-3xl text-white sm:text-4xl">
              {{ $bracket['competition']->name }}
            </h2>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            @if($hasLiveMatch)
              <x-match.status-badge status="live" />
            @endif

            @if($bracket['champion'])
              <div class="flex items-center gap-2.5 rounded-full border border-graphite-soft bg-graphite px-4 py-2">
                <span class="rounded-full bg-lime px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-[.04em] text-midnight">Juara</span>
                <span class="display text-lg tracking-wide text-white">{{ $bracket['champion'] }}</span>
              </div>
            @else
              <div class="flex items-center gap-2 rounded-full border border-graphite-soft bg-graphite px-4 py-2 text-xs font-semibold">
                <span class="num text-lime">{{ $confirmedBracketMatches }}/{{ $totalBracketMatches }}</span>
                <span class="text-on-dark-muted">laga selesai</span>
              </div>
            @endif

            @if(! empty($bracket['third_place_winner']))
              <div class="flex items-center gap-2 rounded-full border border-graphite-soft bg-graphite px-3.5 py-2 text-xs font-semibold">
                <span class="text-on-dark-muted">Juara 3</span>
                <span class="text-white">{{ $bracket['third_place_winner'] }}</span>
              </div>
            @endif
          </div>
        </div>

        <div class="p-4 sm:p-6">
          <x-match.bracket
            data-fit-round
            :rounds="$bracket['rounds']"
            :published="true"
            :source-labels="$bracket['source_labels']"
            :slot-labels="$bracket['slot_labels'] ?? []"
            :third-place-match="$bracket['third_place_match'] ?? null"
            :timezone="$bracket['timezone']"
            :timezone-suffix="$bracket['timezone_suffix']"
            :match-url="fn ($match) => route('public.matches.show', $match)"
            match-url-label="Detail laga"
            heading-tag="h3"
            :label="'Bracket '.$bracket['competition']->name" />
        </div>
      </section>
    @endforeach
  </div>
@endif
@endsection
