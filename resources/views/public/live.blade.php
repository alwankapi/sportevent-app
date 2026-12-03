@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted"><a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a> <span>/ {{ $title }}</span></nav>
<h1 id="content" tabindex="-1" class="display mb-8 text-4xl sm:text-5xl text-midnight">Pertandingan Live</h1>
<div data-live-poll="{{ route('public.live.poll') }}" aria-live="polite">
    <p data-live-status class="mb-6 text-sm text-muted">Memuat skor live…</p>
    <div data-live-matches class="grid gap-4 md:grid-cols-2">
        @foreach($matches as $match)
            <article class="rounded-card border border-line bg-white p-6">
                <x-match.status-badge status="live" />
                <p class="mt-4 text-lg font-semibold text-midnight">
                    {{ $match->homeTeam?->team?->name }}
                    <span class="display num mx-2 text-2xl text-midnight">{{ $match->home_score ?? 0 }} — {{ $match->away_score ?? 0 }}</span>
                    {{ $match->awayTeam?->team?->name }}
                </p>
                <p class="mt-2 text-sm text-muted">{{ $match->competition->event->name }} · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}</p>
            </article>
        @endforeach
    </div>
    @if($matches->isEmpty())
        <x-empty-state heading="Tidak ada pertandingan live" description="Tidak ada skor atau status live yang ditampilkan saat ini." />
    @endif
</div>
@endsection
