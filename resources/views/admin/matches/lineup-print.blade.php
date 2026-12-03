<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
@vite(['resources/css/app.css'])
<style>@media print { .actions { display: none; } body { margin: 0; } thead { display: table-header-group; } tr { break-inside: avoid; } }</style>
</head>
<body class="bg-white p-6 font-sans text-midnight">
<div class="actions mb-5">
    <button type="button" onclick="window.print()" class="min-h-11 rounded-full bg-lime px-5 py-2.5 text-sm font-semibold text-midnight hover:bg-lime-hover">Cetak / Simpan PDF</button>
</div>
<h1 class="display text-4xl text-midnight">Daftar Susunan Pemain</h1>
<p class="mt-2 text-sm text-muted">{{ $match->competition->event->name }} · {{ $match->competition->name }} · {{ $match->match_number ?: 'Nomor belum ditetapkan' }}</p>
<p class="num mt-1 text-sm text-muted">Jadwal: {{ $match->starts_at ? $match->starts_at->format('d/m/Y H:i') : 'Belum ditetapkan' }} · Venue: {{ $match->venue?->venue?->name ?: 'Belum ditetapkan' }}</p>
@foreach($lineups as $lineup)
<h2 class="mt-6 text-lg font-semibold text-midnight">{{ $lineup->teamCompetition->team->name }}</h2>
<p class="num mt-1 text-sm text-muted">Versi DSP {{ $lineup->version }} · diperbarui {{ $lineup->updated_at?->format('d/m/Y H:i') ?: 'belum tersedia' }}</p>
<table class="mt-3 w-full border-collapse text-left text-sm">
<thead><tr class="bg-midnight text-white"><th class="border border-line p-2">No</th><th class="border border-line p-2">Nama</th><th class="border border-line p-2">Posisi</th><th class="border border-line p-2">Peran</th><th class="border border-line p-2">Status</th></tr></thead>
<tbody>
@forelse($lineup->players->sortBy([['is_starter','desc'],['sequence_number','asc']]) as $player)
<tr><td class="num border border-line p-2">{{ $player->jersey_number_snapshot }}</td><td class="border border-line p-2">{{ $player->full_name_snapshot }}</td><td class="border border-line p-2">{{ $player->position_snapshot }}</td><td class="border border-line p-2">{{ $player->lineup_role }}</td><td class="border border-line p-2">{{ $player->is_starter ? 'Inti' : 'Cadangan' }}</td></tr>
@empty<tr><td colspan="5" class="border border-line p-2 text-muted">Belum ada pemain tersimpan.</td></tr>@endforelse
</tbody></table>
@endforeach
<p class="num mt-6 text-sm text-muted">Dicetak: {{ $printed_at->format('d/m/Y H:i:s') }}</p>
</body>
</html>
