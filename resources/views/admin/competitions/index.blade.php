@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label">Manajemen Turnamen</p>
      <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
      <p class="mt-2 text-sm text-muted">Kelola struktur grup/tahap, jadwal pertandingan, bracket, dan status setiap kompetisi.</p>
    </div>
    <x-ui.button href="{{ route('internal.competitions.create') }}" class="min-h-11 px-5 text-sm">+ Tambah Kompetisi</x-ui.button>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  @if($competitions->isEmpty())
    <x-ui.empty-state title="Belum ada kompetisi" text="Kompetisi dibuat di dalam Event. Pastikan event sudah dibuat, lalu tambahkan kompetisi." />
  @else
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar kompetisi" tabindex="0">
      <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Kompetisi</th>
            <th scope="col" class="p-4">Event</th>
            <th scope="col" class="p-4">Cabang Olahraga</th>
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          @foreach($competitions as $competition)
            @php
              $statusLabel = match($competition->status) {
                  'draft' => 'Draft',
                  'registration_open' => 'Pendaftaran Dibuka',
                  'ongoing' => 'Berlangsung',
                  'completed' => 'Selesai',
                  default => ucfirst($competition->status),
              };
            @endphp
            <tr class="align-top">
              <th scope="row" class="p-4 font-semibold text-midnight">
                <p>{{ $competition->name }}</p>
                @if($competition->description)
                  <p class="mt-1 text-xs font-normal text-muted">{{ Str::limit($competition->description, 60) }}</p>
                @endif
              </th>
              <td class="p-4 text-muted">{{ $competition->event->name ?? '—' }}</td>
              <td class="p-4 text-muted">{{ $competition->sport->name ?? '—' }}</td>
              <td class="p-4">
                <span @class([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-lime text-midnight' => $competition->status === 'registration_open',
                  'bg-midnight text-lime' => $competition->status === 'ongoing',
                  'bg-success/10 text-success' => $competition->status === 'completed',
                  'bg-line-subtle text-muted' => ! in_array($competition->status, ['registration_open', 'ongoing', 'completed'], true),
                ])>
                  {{ $statusLabel }}
                </span>
              </td>
              <td class="p-4">
                <x-ui.action-menu :id="'competition-actions-'.$competition->id" :label="'Aksi '.$competition->name">
                  <a href="{{ route('internal.competitions.structure', $competition) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">
                    Struktur <span class="visually-hidden">{{ $competition->name }}</span>
                  </a>
                  <a href="{{ route('internal.competitions.matches.index', $competition) }}" class="inline-flex min-h-11 items-center rounded-full bg-lime px-4 text-xs font-semibold text-midnight hover:bg-lime-hover">
                    Jadwal <span class="visually-hidden">{{ $competition->name }}</span>
                  </a>
                  <a href="{{ route('internal.competitions.edit', $competition) }}" class="inline-flex min-h-11 items-center font-semibold text-midnight underline hover:text-muted">
                    Edit <span class="visually-hidden">{{ $competition->name }}</span>
                  </a>
                </x-ui.action-menu>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div>{{ $competitions->links() }}</div>
  @endif
</div>
@endsection
