@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm text-text-secondary"><a href="{{ route('public.event') }}" class="underline">Event</a> / {{ $title }}</nav>
<h1 id="content" tabindex="-1" class="text-3xl font-bold">{{ $title }}</h1>
@if($team->team->logo_path && in_array($team->status, ['approved', 'active'], true))
<img src="{{ route('public.teams.logo', $team) }}" alt="Logo {{ $title }}" width="128" height="128" class="mt-4 size-32 object-contain">
@endif
<p class="mt-3 text-text-secondary">{{ $team->competition->event->name }} · {{ $team->competition->name }}</p>
<section class="mt-8" aria-labelledby="roster-heading"><h2 id="roster-heading" class="text-xl font-bold">Roster publik</h2>@if($rosters->isEmpty())<p class="mt-4 border-y border-border py-6 text-text-secondary">Belum ada pemain yang dipublikasikan.</p>@else<div class="mt-4 grid gap-3 sm:grid-cols-2">@foreach($rosters as $roster)<article class="border border-border bg-surface p-4"><a href="{{ route('public.players.show', $roster->player) }}" class="font-semibold underline">{{ $roster->player->full_name }}</a><p class="mt-2 text-sm text-text-secondary">{{ $roster->jersey_number ?: '-' }} · {{ $roster->position ?: 'Posisi belum ditetapkan' }}{{ $roster->is_captain ? ' · Kapten' : '' }}</p></article>@endforeach</div>@endif</section>
<section class="mt-8" aria-labelledby="team-matches-heading"><h2 id="team-matches-heading" class="text-xl font-bold">Pertandingan</h2>@if($matches->isEmpty())<p class="mt-4 border-y border-border py-6 text-text-secondary">Belum ada jadwal.</p>@else<div class="mt-4 divide-y divide-border border-y border-border">@foreach($matches as $match)<a href="{{ route('public.matches.show', $match) }}" class="flex min-h-12 items-center justify-between gap-4 py-4"><span>{{ $match->homeTeam?->team?->name }} vs {{ $match->awayTeam?->team?->name }}</span><strong class="tabular-nums">{{ $match->is_result_confirmed ? $match->home_score.' — '.$match->away_score : '—' }}</strong></a>@endforeach</div>@endif</section>
@endsection
