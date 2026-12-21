@extends('layouts.public')
@section('content')
    <nav aria-label="Breadcrumb" class="mb-8 text-sm text-muted">
        <a href="{{ route('public.pertandingan', $selection) }}" class="underline">Pertandingan</a> / Detail
    </nav>
    <section data-reveal class="rounded-card border border-line bg-white p-5 sm:p-8">
        <p class="text-sm text-muted">{{ $match->competition->event->name }} · {{ $match->competition->name }}</p>
        <h1 class="mt-3 grid grid-cols-[1fr_auto_1fr] items-center gap-3 text-center text-lg font-bold sm:text-3xl">
            <span class="min-w-0 wrap-anywhere"><x-match.team-logo :participant="$match->homeTeam" :size="72" class="mb-2" />{{ $match->homeTeam?->team?->name ?: 'TBD' }}</span>
            <span class="num">{{ $match->is_result_confirmed ? $match->home_score . ' – ' . $match->away_score : 'vs' }}</span>
            <span class="min-w-0 wrap-anywhere"><x-match.team-logo :participant="$match->awayTeam" :size="72" class="mb-2" />{{ $match->awayTeam?->team?->name ?: 'TBD' }}</span>
        </h1>
        @if ($match->hasPenaltyShootout())
            <p class="num mt-1.5 text-sm font-semibold text-muted">
                Adu penalti (PK): <strong class="text-midnight">{{ $match->home_penalty_score }} – {{ $match->away_penalty_score }}</strong>
            </p>
        @endif
        <div class="mt-5 flex flex-wrap gap-4 text-sm text-muted">
            <span>{{ $match->starts_at?->format('d/m/Y H:i') ?: 'Waktu belum ditetapkan' }}</span><span>{{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}</span><span>{{ $match->is_result_confirmed ? 'Final' : ucfirst($match->status) }}</span>
        </div>
    </section>
    @if ($match->competition->sport->code === 'volleyball' && $match->sets->isNotEmpty())
        <section class="mt-8" aria-labelledby="sets-heading">
            <h2 id="sets-heading" class="text-xl font-bold">Skor set</h2>
            <div data-stagger class="mt-4 grid gap-3 sm:grid-cols-5">
                @foreach ($match->sets as $set)
                    <div class="card-interactive rounded-xl border border-line bg-white p-4 text-center">
                        <p class="text-sm text-muted">Set {{ $set->set_number }}</p>
                        <p class="mt-2 tabular-nums text-2xl font-bold">{{ $set->home_points }} — {{ $set->away_points }}
                        </p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    <section data-reveal class="mt-8" aria-labelledby="timeline-heading">
        <h2 id="timeline-heading" class="text-xl font-bold">Timeline</h2>
        @if ($timeline->isEmpty())
        <p class="mt-4 border-y border-line py-6 text-muted">Belum ada event pertandingan.</p>@else<ol
                class="mt-4 divide-y divide-line border-y border-line">
                @foreach ($timeline as $event)
                    <li class="-mx-2 rounded-lg px-2 py-4 transition-colors duration-150 hover:bg-white">
                        <strong>{{ $event->clock_minute !== null ? $event->clock_minute . "'" : $event->occurred_at->format('H:i') }}</strong><span
                            class="ml-3">{{ str_replace('_', ' ', ucfirst($event->event_type)) }}</span><span
                            class="ml-2 text-sm text-muted">{{ $event->competitionRoster?->player?->full_name ?: $event->teamCompetition?->team?->name }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
@endsection
