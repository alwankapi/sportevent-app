@extends('layouts.public')
@section('content')
    <nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
        <a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a> <span class="text-muted">/
            {{ $title }}</span>
    </nav>
    <h1 class="mb-8 display text-4xl sm:text-5xl text-midnight">Pertandingan</h1>
    @include('public.competition-filter')
    @if ($matchesByDate->isEmpty())
        <x-ui.empty-state title="Belum ada jadwal"
            :text="$filter->event ? 'Belum ada jadwal pertandingan untuk pilihan ini.' : 'Jadwal pertandingan resmi belum tersedia.'" />
    @else
        <div class="space-y-8">
            @foreach ($matchesByDate as $date => $matches)
                <section data-reveal>
                    <h2 class="display mb-4 text-2xl text-midnight sm:text-3xl">
                        {{ $date !== 'unknown' ? \Carbon\Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y') : 'Belum dijadwalkan' }}
                    </h2>
                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($matches as $match)
                            <x-match.fixture-card :match="$match" />
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
