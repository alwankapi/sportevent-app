@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-text-secondary"><a href="{{ route('public.home') }}" class="text-primary hover:text-accent transition-colors duration-200">Beranda</a> <span class="text-border">/ {{ $title }}</span></nav>
<h1 id="content" tabindex="-1" class="mb-10 font-heading text-5xl font-bold text-primary">Pertandingan</h1>
@if($matches->isEmpty())
<x-empty-state heading="Belum ada jadwal" description="Jadwal pertandingan resmi akan tampil setelah kompetisi dipublikasi." />
@else
<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-md">
<table class="w-full min-w-[680px] text-left">
<thead class="border-b border-border bg-muted"><tr><th class="p-4 font-semibold text-primary">Waktu</th><th class="p-4 font-semibold text-primary">Pertandingan</th><th class="p-4 font-semibold text-primary">Cabang</th><th class="p-4 font-semibold text-primary">Hasil</th><th class="p-4 font-semibold text-primary">Status</th></tr></thead>
<tbody>@foreach($matches as $match)<tr class="border-b border-border last:border-0 hover:bg-muted/50 transition-colors duration-200"><td class="p-4 align-top text-sm">{{ $match->starts_at?->format('d/m/Y H:i') ?: 'Belum dijadwalkan' }}</td><td class="p-4 font-semibold"><a class="text-primary hover:text-accent transition-colors duration-200" href="{{ route('public.matches.show', $match) }}">{{ $match->homeTeam?->team?->name ?: 'TBD' }} <span class="text-text-secondary">vs</span> {{ $match->awayTeam?->team?->name ?: 'TBD' }}</a></td><td class="p-4">{{ $match->competition->sport->name }}</td><td class="p-4 tabular-nums font-bold text-primary">{{ $match->is_result_confirmed ? $match->home_score.' — '.$match->away_score : '—' }}</td><td class="p-4 text-sm">{{ $match->is_result_confirmed ? 'Final' : ucfirst($match->status) }}</td></tr>@endforeach</tbody>
</table>
</div>
@endif
@endsection
