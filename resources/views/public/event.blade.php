@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
    <a href="{{ route('public.home') }}" wire:navigate class="text-midnight hover:underline font-semibold">Beranda</a>
    <span class="text-line mx-2">/</span>
    <span class="text-midnight font-semibold">{{ $title }}</span>
</nav>
<h1 id="content" tabindex="-1" class="mb-12 display text-5xl text-midnight">Event</h1>
@if($events->isEmpty())
<x-empty-state heading="Belum ada event publik" description="Event yang dipublikasikan akan muncul di halaman ini." />
@else
<div data-stagger class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
@foreach($events as $event)
@php($hasPoster = $event->poster_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($event->poster_path))
<a href="{{ route('public.events.registration', $event) }}" wire:navigate class="card-interactive block overflow-hidden rounded-card border border-line bg-white transition-colors hover:border-midnight focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-midnight">
    @if($hasPoster)
        <div class="aspect-[4/3] w-full overflow-hidden bg-graphite">
            <img src="{{ route('public.events.poster', $event) }}" alt="Poster {{ $event->name }}" class="size-full object-cover">
        </div>
    @endif
    <div class="p-6">
        @if($event->isComingSoon())
            <span class="inline-flex items-center gap-1.5 rounded-full bg-lime px-3 py-1 text-xs font-semibold text-midnight">
                <x-ui.icon name="lock" />
                Segera hadir
            </span>
        @else
            <x-badge>{{ $event->status === 'published' ? 'Publik' : 'Arsip' }}</x-badge>
        @endif
        <h2 class="mt-4 text-lg font-semibold text-midnight">{{ $event->name }}</h2>
        <p class="mt-3 text-muted font-medium">{{ $event->location ?: 'Lokasi belum ditetapkan' }}</p>
        <div class="num mt-4 flex items-center gap-2 text-sm font-semibold text-midnight">
            <span>{{ $event->starts_on?->format('d/m/Y') }}</span>
            <span class="text-line">—</span>
            <span>{{ $event->ends_on?->format('d/m/Y') }}</span>
        </div>
        <p class="mt-5 text-sm text-muted font-medium">{{ $event->competitions->count() }} kompetisi · {{ $event->competitions->sum(fn ($competition) => $competition->teamCompetitions->count()) }} tim peserta</p>
        <p class="mt-5 text-sm font-semibold text-midnight underline underline-offset-4">Daftarkan Tim</p>
    </div>
</a>
@endforeach
</div>
@endif
@endsection
