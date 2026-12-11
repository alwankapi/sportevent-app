@extends('layouts.public')
@section('content')
    <nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
        <a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a> <span class="text-muted">/
            {{ $title }}</span>
    </nav>
    <h1 class="mb-10 display text-5xl text-midnight">Pertandingan</h1>
    @if ($matchesByDate->isEmpty())
        <x-empty-state heading="Belum ada jadwal"
            description="Jadwal pertandingan resmi akan tampil setelah kompetisi dipublikasi." />
    @else
        <div class="space-y-8">
            @foreach ($matchesByDate as $date => $matches)
                <section data-reveal>
                    <h2 class="mb-4 text-xl font-semibold text-midnight">
                        {{ $date !== 'unknown' ? \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y') : 'Belum dijadwalkan' }}
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($matches as $match)
                            <a href="{{ $match['url'] }}" class="group block rounded-card border border-line bg-white p-5 transition-all duration-150 hover:border-midnight hover:shadow-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <div class="flex-1 text-center">
                                        <x-match.team-logo :team="$match['home']" :size="56" />
                                        <p class="mt-2 text-sm font-semibold text-midnight line-clamp-2">{{ $match['home']['name'] }}</p>
                                    </div>
                                    
                                    <div class="flex flex-col items-center">
                                        @if ($match['score'])
                                            <div class="num flex items-center gap-2 text-2xl font-bold text-midnight">
                                                <span>{{ $match['score'][0] }}</span>
                                                <span class="text-muted">–</span>
                                                <span>{{ $match['score'][1] }}</span>
                                            </div>
                                            @if (! empty($match['penalty_score']))
                                                <p class="num mt-1 text-xs font-semibold text-muted">PK {{ $match['penalty_score'][0] }} – {{ $match['penalty_score'][1] }}</p>
                                            @endif
                                        @else
                                            <div class="flex size-9 items-center justify-center rounded-full bg-lime text-xs font-bold text-midnight">VS</div>
                                        @endif
                                    </div>
                                    
                                    <div class="flex-1 text-center">
                                        <x-match.team-logo :team="$match['away']" :size="56" />
                                        <p class="mt-2 text-sm font-semibold text-midnight line-clamp-2">{{ $match['away']['name'] }}</p>
                                    </div>
                                </div>
                                
                                <div class="mt-4 flex items-center justify-between border-t border-line pt-3 text-xs text-muted">
                                    <span>{{ $match['sport'] }}</span>
                                    <span class="num">{{ $match['time'] }}</span>
                                </div>
                                
                                <div class="mt-2 text-center">
                                    <x-match.status-badge :status="$match['status']" />
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
