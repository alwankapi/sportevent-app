@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted"><a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a> <span>/ {{ $title }}</span></nav>
<h1 id="content" tabindex="-1" class="display mb-8 text-4xl sm:text-5xl text-midnight">Bracket</h1>
@if($brackets->isEmpty())
<x-empty-state heading="Belum ada bracket" description="Bracket single elimination akan tampil setelah dibentuk pada tahap knockout." />
@else
@foreach($brackets as $bracket)
<section data-reveal class="mt-8 rounded-card border border-line bg-white p-6" aria-label="Bracket {{ $bracket['competition']->name }}">
<h2 class="display text-2xl sm:text-3xl text-midnight">{{ $bracket['competition']->event->name }} · {{ $bracket['competition']->name }}</h2>
<div data-stagger class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
@foreach($bracket['matches']->groupBy('bracket_round') as $round => $matches)
<div><h3 class="label mb-3">{{ $matches->first()->round_name ?: 'Ronde '.$round }}</h3><div class="space-y-3">@foreach($matches as $match)<article class="card-interactive rounded-[22px] border border-line p-4 hover:border-midnight"><p class="text-xs text-muted">{{ $match->match_number ?: 'Pertandingan' }}</p><p class="mt-2 font-semibold text-midnight">{{ $match->homeTeam?->team?->name ?: 'Peserta belum ditentukan' }}</p><p class="mt-1 font-semibold text-midnight">{{ $match->awayTeam?->team?->name ?: 'Peserta belum ditentukan' }}</p>@if($match->is_result_confirmed)<p class="display num mt-3 text-2xl text-midnight">{{ $match->home_score }} — {{ $match->away_score }}</p>@else<p class="mt-3 text-sm font-medium text-muted">Belum final</p>@endif</article>@endforeach</div></div>
@endforeach
</div>
</section>
@endforeach
@endif
@endsection
