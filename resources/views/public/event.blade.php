@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
    <a href="{{ route('public.home') }}" class="text-midnight hover:underline font-semibold">Beranda</a> 
    <span class="text-line mx-2">/</span> 
    <span class="text-midnight font-semibold">{{ $title }}</span>
</nav>
<h1 id="content" tabindex="-1" class="mb-12 display text-5xl text-midnight">Event</h1>
@if($events->isEmpty())
<x-empty-state heading="Belum ada event publik" description="Event yang dipublikasikan akan muncul di halaman ini." />
@else
<div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
@foreach($events as $event)
<article class="group rounded-card border border-line bg-white p-6 hover:border-midnight transition-colors duration-200">
<x-badge>{{ $event->status === 'published' ? 'Publik' : 'Arsip' }}</x-badge>
<h2 class="mt-4 text-lg font-semibold text-midnight">{{ $event->name }}</h2>
<p class="mt-3 text-muted font-medium">{{ $event->location ?: 'Lokasi belum ditetapkan' }}</p>
<div class="num mt-4 flex items-center gap-2 text-sm font-semibold text-midnight">
    <span>{{ $event->starts_on?->format('d/m/Y') }}</span>
    <span class="text-line">—</span>
    <span>{{ $event->ends_on?->format('d/m/Y') }}</span>
</div>
<p class="mt-5 text-sm text-muted font-medium">{{ $event->competitions->count() }} kompetisi · {{ $event->competitions->sum(fn ($competition) => $competition->teamCompetitions->count()) }} tim peserta</p>
</article>
@endforeach
</div>
@endif
@endsection
