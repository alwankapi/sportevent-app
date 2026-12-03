@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm text-text-secondary"><a href="{{ route('public.pertandingan') }}" class="underline">Pertandingan</a> / Detail</nav>
<section class="border border-border bg-surface p-5 sm:p-8">
<p class="text-sm text-text-secondary">{{ $match->competition->event->name }} · {{ $match->competition->name }}</p>
<h1 id="content" tabindex="-1" class="mt-3 text-3xl font-bold">{{ $match->homeTeam?->team?->name ?: 'TBD' }} <span class="tabular-nums">{{ $match->is_result_confirmed ? $match->home_score.' — '.$match->away_score : 'vs' }}</span> {{ $match->awayTeam?->team?->name ?: 'TBD' }}</h1>
<div class="mt-5 flex flex-wrap gap-4 text-sm text-text-secondary"><span>{{ $match->starts_at?->format('d/m/Y H:i') ?: 'Waktu belum ditetapkan' }}</span><span>{{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}</span><span>{{ $match->is_result_confirmed ? 'Final' : ucfirst($match->status) }}</span></div>
</section>
@if($match->competition->sport->code === 'volleyball' && $match->sets->isNotEmpty())
<section class="mt-8" aria-labelledby="sets-heading"><h2 id="sets-heading" class="text-xl font-bold">Skor set</h2><div class="mt-4 grid gap-3 sm:grid-cols-5">@foreach($match->sets as $set)<div class="border border-border bg-surface p-4 text-center"><p class="text-sm text-text-secondary">Set {{ $set->set_number }}</p><p class="mt-2 tabular-nums text-2xl font-bold">{{ $set->home_points }} — {{ $set->away_points }}</p></div>@endforeach</div></section>
@endif
<section class="mt-8" aria-labelledby="timeline-heading"><h2 id="timeline-heading" class="text-xl font-bold">Timeline</h2>@if($timeline->isEmpty())<p class="mt-4 border-y border-border py-6 text-text-secondary">Belum ada event pertandingan.</p>@else<ol class="mt-4 divide-y divide-border border-y border-border">@foreach($timeline as $event)<li class="py-4"><strong>{{ $event->clock_minute !== null ? $event->clock_minute."'" : $event->occurred_at->format('H:i') }}</strong><span class="ml-3">{{ str_replace('_', ' ', ucfirst($event->event_type)) }}</span><span class="ml-2 text-sm text-text-secondary">{{ $event->competitionRoster?->player?->full_name ?: $event->teamCompetition?->team?->name }}</span></li>@endforeach</ol>@endif</section>
@endsection
