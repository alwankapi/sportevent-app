@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
    <a href="{{ route('public.home') }}" wire:navigate class="text-midnight hover:underline font-semibold">Beranda</a>
    <span class="text-line mx-2">/</span>
    <span class="text-midnight font-semibold">{{ $title }}</span>
</nav>
<h1 class="mb-12 display text-5xl text-midnight">Event</h1>
@if($events->isEmpty())
<x-empty-state heading="Belum ada event publik" description="Event yang dipublikasikan akan muncul di halaman ini." />
@else
<div data-stagger class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
@foreach($events as $event)
@php($hasPoster = $event->poster_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($event->poster_path))
@php($status = $event->registrationStatus())
@php($isClickable = $status === \App\Support\RegistrationStatus::Open)
<article class="overflow-hidden rounded-card border border-line bg-white">
<{{ $isClickable ? 'a' : 'div' }}
   @if($isClickable) href="{{ route('public.events.registration', $event) }}" wire:navigate @elseif($hasPoster) tabindex="0" @endif
   @class(['block focus-visible:-outline-offset-4', 'event-poster overflow-hidden bg-graphite' => $hasPoster])>
    @if($hasPoster)
        <img src="{{ route('public.events.poster', $event) }}" alt="Poster {{ $event->name }}" loading="lazy" class="aspect-[3/4] w-full object-contain">
    @endif
    <div class="event-caption bg-white p-5 wrap-anywhere">
        <x-event.registration-badge :status="$status" />
        <h2 class="mt-4 flex items-start gap-2 text-lg font-semibold text-midnight"><x-ui.icon name="flag" class="mt-1.5" /> {{ $event->name }}</h2>
        <p class="mt-3 flex items-start gap-2 text-sm font-medium text-muted"><x-ui.icon name="map-pin" class="mt-0.5" /> {{ $event->location ?: 'Lokasi belum ditetapkan' }}</p>
        <p class="num mt-2 flex items-start gap-2 text-sm font-medium text-muted">
            <x-ui.icon name="calendar" class="mt-0.5" />
            {{ collect([$event->starts_on?->format('d/m/Y'), $event->ends_on?->format('d/m/Y')])->filter()->implode(' – ') ?: 'Jadwal segera diperbarui' }}
        </p>
        <p class="num mt-2 flex flex-wrap gap-x-4 gap-y-2 text-sm font-medium text-muted">
            <span class="inline-flex items-center gap-2"><x-ui.icon name="layers" /> {{ $event->competitions->count() }} kompetisi</span>
            <span class="inline-flex items-center gap-2"><x-ui.icon name="users" /> {{ $event->competitions->sum(fn ($competition) => $competition->teamCompetitions->count()) }} tim peserta</span>
        </p>
        @if($isClickable)
            <p class="mt-5 flex items-center gap-2 text-sm font-semibold text-midnight underline underline-offset-4"><x-ui.icon name="user-plus" /> Daftarkan Tim</p>
        @endif
    </div>
</{{ $isClickable ? 'a' : 'div' }}>
</article>
@endforeach
</div>
@endif
@endsection
