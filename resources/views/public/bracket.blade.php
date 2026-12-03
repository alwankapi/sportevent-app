@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm text-text-secondary"><a href="{{ route('public.home') }}" class="underline">Beranda</a> / {{ $title }}</nav>
<h1 id="content" tabindex="-1" class="mb-8 text-3xl font-bold">Bracket</h1>
@if($brackets->isEmpty())
<x-empty-state heading="Belum ada bracket" description="Bracket single elimination akan tampil setelah dibentuk pada tahap knockout." />
@else
@foreach($brackets as $bracket)
<section class="mt-8 border border-border bg-surface p-5" aria-label="Bracket {{ $bracket['competition']->name }}">
<h2 class="text-xl font-bold">{{ $bracket['competition']->event->name }} · {{ $bracket['competition']->name }}</h2>
<div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
@foreach($bracket['matches']->groupBy('bracket_round') as $round => $matches)
<div><h3 class="mb-3 font-semibold">{{ $matches->first()->round_name ?: 'Ronde '.$round }}</h3><div class="space-y-3">@foreach($matches as $match)<article class="border border-border p-4"><p class="text-xs text-text-secondary">{{ $match->match_number ?: 'Pertandingan' }}</p><p class="mt-2 font-semibold">{{ $match->homeTeam?->team?->name ?: 'Peserta belum ditentukan' }}</p><p class="mt-1 font-semibold">{{ $match->awayTeam?->team?->name ?: 'Peserta belum ditentukan' }}</p><p class="mt-3 tabular-nums font-bold">{{ $match->is_result_confirmed ? $match->home_score.' — '.$match->away_score : 'Belum final' }}</p></article>@endforeach</div></div>
@endforeach
</div>
</section>
@endforeach
@endif
@endsection
