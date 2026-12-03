@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-text-secondary">
    <a href="{{ route('public.home') }}" class="text-primary hover:text-accent transition-colors duration-200 font-semibold">Beranda</a> 
    <span class="text-border mx-2">/</span> 
    <span class="text-text-primary font-semibold">{{ $title }}</span>
</nav>
<h1 id="content" tabindex="-1" class="mb-12 font-heading text-6xl font-bold text-primary uppercase tracking-tight">Event</h1>
@if($events->isEmpty())
<x-empty-state heading="Belum ada event publik" description="Event yang dipublikasikan akan muncul di halaman ini." />
@else
<div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
@foreach($events as $event)
<article class="group rounded-lg border-2 border-border bg-card p-6 shadow-md hover:shadow-xl hover:border-primary transition-all duration-200">
<x-badge>{{ $event->status === 'published' ? 'Publik' : 'Arsip' }}</x-badge>
<h2 class="mt-4 font-heading text-3xl font-bold text-primary group-hover:text-accent transition-colors duration-200">{{ $event->name }}</h2>
<p class="mt-3 text-text-secondary font-medium">{{ $event->location ?: 'Lokasi belum ditetapkan' }}</p>
<div class="mt-4 flex items-center gap-2 text-sm font-semibold text-text-primary">
    <span>{{ $event->starts_on?->format('d/m/Y') }}</span>
    <span class="text-border">—</span>
    <span>{{ $event->ends_on?->format('d/m/Y') }}</span>
</div>
<p class="mt-5 text-sm text-text-muted font-medium">{{ $event->competitions->count() }} kompetisi · {{ $event->competitions->sum(fn ($competition) => $competition->teamCompetitions->count()) }} tim peserta</p>
</article>
@endforeach
</div>
@endif
@endsection
