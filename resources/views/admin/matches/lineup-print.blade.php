<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ $title }} · {{ config('app.name') }}</title>
  @vite(['resources/css/app.css'])
  <style>
    @media print {
      .actions { display: none !important; }
      body { background: white !important; margin: 0; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .print-sheet { border: 0 !important; border-radius: 0 !important; padding: 0 !important; max-width: none !important; }
      thead { display: table-header-group; }
      tr, .avoid-break { break-inside: avoid; }
    }
  </style>
</head>
<body class="min-h-screen bg-page p-4 font-sans text-midnight sm:p-8">
@php
  $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';
  $tzSuffix = $tz === 'Asia/Jakarta' ? ' WIB' : ' '.$tz;
  $scheduleText = $match->starts_at
      ? $match->starts_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix
      : 'Belum ditetapkan';
  $venueText = $match->venue?->venue?->name ?: 'Belum ditetapkan';
  $stageParts = array_values(array_filter([
      $match->stage?->name,
      $match->group?->name,
      $match->round_name,
  ]));
  $stageText = $stageParts !== [] ? implode(' · ', $stageParts) : 'Tahap belum ditetapkan';
  $teamLineups = $lineups->where('team_competition_id', $selectedTeam->id);
  $logoPath = $selectedTeam->team->logo_path;
  $logoUrl = null;
  if ($logoPath && ! str_contains($logoPath, '..') && ! str_starts_with($logoPath, '/') && Storage::disk('public')->exists($logoPath)) {
      $logoUrl = Storage::disk('public')->url($logoPath);
  }
@endphp

<div class="actions mx-auto mb-5 flex max-w-4xl flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-white px-5 py-3.5">
  <p class="text-sm text-muted">Pratinjau lembar cetak resmi DSP (ukuran kertas A4 disarankan).</p>
  <button type="button" onclick="window.print()" class="btn-tactile inline-flex min-h-11 items-center gap-2 rounded-full bg-lime px-5 py-2.5 text-sm font-semibold text-midnight hover:bg-lime-hover">
    <x-ui.icon name="printer" />
    <span>Cetak / Simpan PDF</span>
  </button>
</div>

<main class="print-sheet mx-auto max-w-4xl rounded-card border border-line bg-white p-6 sm:p-10">
  {{-- Kop Dokumen --}}
  <header class="on-dark rounded-2xl bg-midnight p-5 text-white sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <p class="label">Dokumen Resmi Pertandingan</p>
        <h1 class="display mt-1 text-3xl text-white sm:text-4xl">Daftar Susunan Pemain</h1>
        <p class="mt-2 text-sm text-lime">
          {{ $match->competition->event->name }} · {{ $match->competition->name }} ({{ $match->competition->sport->name }})
        </p>
      </div>
      <div class="rounded-xl bg-graphite px-3.5 py-2 text-left sm:text-right">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-on-dark-muted">Nomor Pertandingan</p>
        <p class="num mt-0.5 text-sm font-bold text-white">{{ $match->match_number ?: 'Belum ditetapkan' }}</p>
      </div>
    </div>

    <dl class="mt-4 grid gap-3 border-t border-white/15 pt-4 text-xs sm:grid-cols-3">
      <div>
        <dt class="text-on-dark-muted">Tahap / Babak</dt>
        <dd class="mt-0.5 font-semibold text-white">{{ $stageText }}</dd>
      </div>
      <div>
        <dt class="text-on-dark-muted">Jadwal Kick-off</dt>
        <dd class="num mt-0.5 font-semibold text-white">{{ $scheduleText }}</dd>
      </div>
      <div>
        <dt class="text-on-dark-muted">Venue</dt>
        <dd class="mt-0.5 font-semibold text-white">{{ $venueText }}</dd>
      </div>
    </dl>
  </header>

  {{-- Identitas Tim --}}
  <section class="mt-6 rounded-2xl border border-line bg-page p-4 sm:p-5" aria-labelledby="print-team-heading">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-4">
        @if($logoUrl)
          <img src="{{ $logoUrl }}" alt="Logo {{ $selectedTeam->team->name }}" width="64" height="64" class="size-16 shrink-0 rounded-xl border border-line bg-white object-contain p-1">
        @else
          <div class="flex size-14 shrink-0 items-center justify-center rounded-full bg-midnight font-display text-xl text-white" aria-hidden="true">
            {{ mb_strtoupper(mb_substr($selectedTeam->team->short_name ?: $selectedTeam->team->name, 0, 2)) }}
          </div>
        @endif
        <div>
          <p class="label">Identitas Tim Peserta</p>
          <h2 id="print-team-heading" class="mt-0.5 text-xl font-semibold text-midnight">{{ $selectedTeam->team->name }}</h2>
          <p class="mt-1 text-sm text-muted">Manajer: <span class="font-medium text-midnight">{{ $selectedTeam->team->manager_name ?: 'Belum ditetapkan' }}</span></p>
        </div>
      </div>

      @foreach($teamLineups as $lineupMeta)
        @php
          $starterTotal = $lineupMeta->players->where('is_starter', true)->count();
          $benchTotal = $lineupMeta->players->where('is_starter', false)->count();
        @endphp
        <div class="text-left sm:text-right">
          <span class="num inline-flex items-center rounded-full bg-lime px-3 py-1 text-xs font-bold text-midnight">
            Versi DSP {{ $lineupMeta->version }}
          </span>
          <p class="num mt-1 text-xs text-muted">
            Diperbarui: {{ $lineupMeta->updated_at ? $lineupMeta->updated_at->copy()->timezone($tz)->format('d/m/Y H:i').$tzSuffix : 'belum tersedia' }}
          </p>
          <p class="num mt-0.5 text-xs font-semibold text-midnight">
            {{ $lineupMeta->players->count() }} pemain ({{ $starterTotal }} inti · {{ $benchTotal }} cadangan)
          </p>
        </div>
      @endforeach
    </div>
  </section>

  {{-- Tabel Resmi Susunan Pemain --}}
  <section class="mt-6" aria-label="Tabel daftar susunan pemain">
    @forelse($teamLineups as $lineup)
      @php
        $sortedPlayers = $lineup->players->sort(function ($a, $b) {
            $starterCmp = ((int) $b->is_starter) <=> ((int) $a->is_starter);
            if ($starterCmp !== 0) {
                return $starterCmp;
            }
            $seqCmp = ($a->sequence_number ?? PHP_INT_MAX) <=> ($b->sequence_number ?? PHP_INT_MAX);
            if ($seqCmp !== 0) {
                return $seqCmp;
            }
            return strnatcasecmp((string) $a->jersey_number_snapshot, (string) $b->jersey_number_snapshot);
        })->values();
      @endphp

      <div class="overflow-x-auto rounded-2xl border border-line">
        <table class="w-full border-collapse text-left text-sm">
          <thead>
            <tr class="bg-midnight text-white">
              <th scope="col" class="w-14 px-3 py-3 text-xs font-semibold uppercase tracking-wider">No.</th>
              <th scope="col" class="px-3 py-3 text-xs font-semibold uppercase tracking-wider">Nama</th>
              <th scope="col" class="px-3 py-3 text-xs font-semibold uppercase tracking-wider">Posisi</th>
              <th scope="col" class="w-32 px-3 py-3 text-xs font-semibold uppercase tracking-wider">No. Punggung</th>
              <th scope="col" class="w-28 px-3 py-3 text-xs font-semibold uppercase tracking-wider">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-line">
            @forelse($sortedPlayers as $player)
              <tr class="{{ $loop->even ? 'bg-page/60' : 'bg-white' }}">
                <td class="num px-3 py-2.5 font-medium text-muted">{{ $loop->iteration }}</td>
                <td class="px-3 py-2.5 font-semibold text-midnight">{{ $player->full_name_snapshot }}</td>
                <td class="px-3 py-2.5 text-midnight">{{ $player->position_snapshot ?: 'Belum ditetapkan' }}</td>
                <td class="num px-3 py-2.5 font-bold text-midnight">{{ $player->jersey_number_snapshot ?? '-' }}</td>
                <td class="px-3 py-2.5">
                  <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $player->is_starter ? 'bg-lime text-midnight' : 'bg-line-subtle text-midnight' }}">{{ $player->is_starter ? 'Inti' : 'Cadangan' }}</span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-4 py-6 text-center text-sm text-muted">Belum ada pemain tersimpan.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @empty
      <div class="rounded-2xl border border-line bg-page p-8 text-center">
        <p class="text-sm font-semibold text-midnight">Belum ada DSP tersimpan untuk tim ini.</p>
        <p class="mt-1 text-xs text-muted">Simpan snapshot DSP terlebih dahulu dari halaman pengelolaan pertandingan.</p>
      </div>
    @endforelse
  </section>

  {{-- Kolom Pengesahan & Metadata Cetak --}}
  <footer class="avoid-break mt-8 border-t border-line pt-6">
    <div class="grid gap-6 sm:grid-cols-2">
      <div class="rounded-xl border border-line-subtle bg-page/50 p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-muted">Pengesahan Tim</p>
        <p class="mt-1 text-xs text-muted">Manajer / Pelatih Kepala {{ $selectedTeam->team->name }}</p>
        <div class="mt-12 border-t border-line pt-2 text-xs font-medium text-midnight">
          {{ $selectedTeam->team->manager_name ?: 'Nama & Tanda Tangan' }}
        </div>
      </div>
      <div class="rounded-xl border border-line-subtle bg-page/50 p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-muted">Verifikasi Panitia</p>
        <p class="mt-1 text-xs text-muted">Pengawas / Operator Pertandingan</p>
        <div class="mt-12 border-t border-line pt-2 text-xs font-medium text-midnight">
          Nama &amp; Tanda Tangan Petugas
        </div>
      </div>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
      <p class="num">Dicetak: {{ $printed_at->copy()->timezone($tz)->format('d/m/Y H:i:s').$tzSuffix }}</p>
      <p>Data bersumber dari snapshot DSP resmi pertandingan.</p>
    </div>
  </footer>
</main>
</body>
</html>
