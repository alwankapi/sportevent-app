@extends('layouts.public')
@section('content')
    <nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
        <a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a> <span class="text-muted">/
            {{ $title }}</span>
    </nav>
    <h1 id="content" tabindex="-1" class="mb-10 display text-5xl text-midnight">Pertandingan</h1>
    @if ($matches->isEmpty())
        <x-empty-state heading="Belum ada jadwal"
            description="Jadwal pertandingan resmi akan tampil setelah kompetisi dipublikasi." />
    @else
        <div data-reveal class="overflow-x-auto rounded-card border border-line bg-white">
            <table class="w-full min-w-[680px] text-left">
                <thead class="border-b border-line bg-page">
                    <tr>
                        <th class="p-4 font-semibold text-midnight">Waktu</th>
                        <th class="p-4 font-semibold text-midnight">Pertandingan</th>
                        <th class="p-4 font-semibold text-midnight">Cabang</th>
                        <th class="p-4 font-semibold text-midnight">Hasil</th>
                        <th class="p-4 font-semibold text-midnight">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matches as $match)
                        <tr class="border-b border-line last:border-0 hover:bg-page transition-colors duration-150">
                            <td class="num p-4 align-top text-sm">
                                {{ $match->starts_at?->format('d/m/Y H:i') ?: 'Belum dijadwalkan' }}</td>
                            <td class="p-4 font-semibold"><a class="text-midnight hover:underline"
                                    href="{{ route('public.matches.show', $match) }}">{{ $match->homeTeam?->team?->name ?: 'TBD' }}
                                    <span class="text-muted">vs</span> {{ $match->awayTeam?->team?->name ?: 'TBD' }}</a>
                            </td>
                            <td class="p-4">{{ $match->competition->sport->name }}</td>
                            <td class="num p-4 font-bold text-midnight">
                                {{ $match->is_result_confirmed ? $match->home_score . ' — ' . $match->away_score : '—' }}</td>
                            <td class="p-4 text-sm">{{ $match->is_result_confirmed ? 'Final' : ucfirst($match->status) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
