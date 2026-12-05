@extends('layouts.public')
@section('content')
    <nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
        <a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a> <span>/
            {{ $title }}</span>
    </nav>
    <h1 id="content" tabindex="-1" class="display mb-8 text-4xl sm:text-5xl text-midnight">Statistik</h1>
    <div data-stagger class="grid gap-4 sm:grid-cols-2">
        <x-ui.stat-card label="Pertandingan final" :value="$totalMatches" class="border border-line" />
        <x-ui.stat-card label="Total poin/gol" :value="$totalGoals" class="border border-line" />
    </div>
    @if ($topScorers->isNotEmpty())
        <section data-reveal class="mt-12">
            <h2 class="display text-3xl text-midnight">Top pencetak gol</h2>
            <ol class="mt-4 divide-y divide-line border-y border-line">
                @foreach ($topScorers as $index => $row)
                    <li
                        class="-mx-2 flex min-h-12 items-center justify-between gap-4 rounded-lg px-2 py-3 transition-colors duration-150 hover:bg-white">
                        <span><strong class="num">{{ $index + 1 }}.</strong> <a
                                class="font-semibold text-midnight underline"
                                href="{{ route('public.players.show', $row['player']) }}">{{ $row['player']->full_name }}</a><span
                                class="text-sm text-muted"> · {{ $row['team']?->name }}</span></span><strong
                            class="num text-midnight">{{ $row['goals'] }} gol</strong></li>
                @endforeach
            </ol>
        </section>
    @endif
    @if ($topCards->isNotEmpty())
        <section data-reveal class="mt-12">
            <h2 class="display text-3xl text-midnight">Pemain dengan kartu</h2>
            <ol class="mt-4 divide-y divide-line border-y border-line">
                @foreach ($topCards as $index => $row)
                    <li
                        class="-mx-2 flex min-h-12 items-center justify-between gap-4 rounded-lg px-2 py-3 transition-colors duration-150 hover:bg-white">
                        <span><strong class="num">{{ $index + 1 }}.</strong> <a
                                class="font-semibold text-midnight underline"
                                href="{{ route('public.players.show', $row['player']) }}">{{ $row['player']->full_name }}</a><span
                                class="text-sm text-muted"> · {{ $row['team']?->name }}</span></span><strong
                            class="num text-midnight">{{ $row['yellow_cards'] }} K · {{ $row['red_cards'] }} KM</strong>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
    @if ($matches->isNotEmpty())
        <h2 data-reveal class="display mt-12 mb-4 text-3xl text-midnight">Hasil terbaru</h2>
        <div data-stagger class="space-y-2">
            @foreach ($matches as $match)
                <article
                    class="-mx-2 flex flex-wrap items-center justify-between gap-3 rounded-lg border-b border-line px-2 py-4 transition-colors duration-150 hover:bg-white">
                    <p class="font-semibold text-midnight"><a class="underline"
                            href="{{ route('public.matches.show', $match) }}">{{ $match->homeTeam?->team?->name }} vs
                            {{ $match->awayTeam?->team?->name }}</a></p>
                    <p class="display num text-2xl text-midnight">{{ $match->home_score }} — {{ $match->away_score }}</p>
                </article>
            @endforeach
        </div>
    @endif
@endsection
