@extends('layouts.public')
@section('content')
    <nav aria-label="Breadcrumb" class="mb-8 text-sm text-muted">
        <a href="{{ route('public.event') }}" class="underline">Event</a> / {{ $title }}
    </nav>
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    @if ($team->team->logo_path && in_array($team->status, ['approved', 'active'], true))
        <img src="{{ route('public.teams.logo', $team) }}" alt="Logo {{ $title }}" width="128" height="128"
            class="mt-4 size-32 object-contain">
    @endif
    <p class="mt-3 text-muted">{{ $team->competition->event->name }} · {{ $team->competition->name }}</p>
    <section class="mt-8" aria-labelledby="roster-heading">
        <h2 id="roster-heading" class="text-xl font-bold">Daftar pemain publik</h2>
        @if ($rosters->isEmpty())
        <p class="mt-4 border-y border-line py-6 text-muted">Belum ada pemain yang dipublikasikan.</p>@else<div
                data-stagger class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($rosters as $roster)
                    <article class="card-interactive rounded-xl border border-line bg-white p-4 hover:border-midnight">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('public.players.show', $roster->player) }}"
                                class="font-semibold underline">{{ $roster->player->full_name }}</a>
                            @if ($roster->is_captain)
                                <span title="Kapten tim"
                                    class="inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-lime text-[11px] font-bold leading-none text-midnight">
                                    <span aria-hidden="true">C</span>
                                    <span class="visually-hidden">Kapten tim</span>
                                </span>
                            @endif
                        </div>
                        <p class="mt-2 text-sm text-muted">{{ $roster->jersey_number ?: '-' }} ·
                            {{ $roster->position ?: 'Posisi belum ditetapkan' }}
                        </p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
    <section data-reveal class="mt-8" aria-labelledby="team-matches-heading">
        <h2 id="team-matches-heading" class="text-xl font-bold">Pertandingan</h2>
        @if ($matches->isEmpty())
        <p class="mt-4 border-y border-line py-6 text-muted">Belum ada jadwal.</p>@else<div
                class="mt-4 divide-y divide-line border-y border-line">
                @foreach ($matches as $match)
                    <a href="{{ route('public.matches.show', $match) }}"
                        class="-mx-2 flex min-h-12 items-center justify-between gap-4 rounded-lg px-2 py-4 transition-colors duration-150 hover:bg-white"><span>{{ $match->homeTeam?->team?->name }}
                            vs {{ $match->awayTeam?->team?->name }}</span><strong
                            class="num">{{ $match->is_result_confirmed ? $match->home_score . ' — ' . $match->away_score : '—' }}</strong></a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
