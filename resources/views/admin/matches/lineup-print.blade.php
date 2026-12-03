<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }}</title><style>body{font-family:Arial,sans-serif;color:#1B365D;margin:24px}table{border-collapse:collapse;width:100%;margin-top:12px}th,td{border:1px solid #A0C8D7;padding:8px;text-align:left}th{background:#A0E0EF;color:#1B365D}.meta{font-size:13px;color:#60645C}.actions{margin-bottom:20px}.actions button{background:#005A9C;color:#fff;border:0;border-radius:8px;padding:10px 16px}@media print{.actions{display:none}body{margin:0}} </style></head><body>
<div class="actions"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<h1>Daftar Susunan Pemain</h1>
<p class="meta">{{ $match->competition->event->name }} · {{ $match->competition->name }} · {{ $match->match_number ?: 'Nomor belum ditetapkan' }}</p>
<p class="meta">Jadwal: {{ $match->starts_at ? $match->starts_at->format('d/m/Y H:i') : 'Belum ditetapkan' }} · Venue: {{ $match->venue?->venue?->name ?: 'Belum ditetapkan' }}</p>
@foreach($lineups as $lineup)
<h2>{{ $lineup->teamCompetition->team->name }}</h2>
<p class="meta">Versi DSP {{ $lineup->version }} · diperbarui {{ $lineup->updated_at?->format('d/m/Y H:i') ?: 'belum tersedia' }}</p>
<table><thead><tr><th>No</th><th>Nama</th><th>Posisi</th><th>Peran</th><th>Status</th></tr></thead><tbody>
@forelse($lineup->players->sortBy([['is_starter','desc'],['sequence_number','asc']]) as $player)
<tr><td>{{ $player->jersey_number_snapshot }}</td><td>{{ $player->full_name_snapshot }}</td><td>{{ $player->position_snapshot }}</td><td>{{ $player->lineup_role }}</td><td>{{ $player->is_starter ? 'Inti' : 'Cadangan' }}</td></tr>
@empty<tr><td colspan="5">Belum ada pemain tersimpan.</td></tr>@endforelse
</tbody></table>
@endforeach
<p class="meta">Dicetak: {{ $printed_at->format('d/m/Y H:i:s') }}</p>
</body></html>
