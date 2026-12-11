@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label">Manajemen Turnamen</p>
      <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
      <p class="mt-2 text-sm text-muted">Kelola struktur grup/tahap, jadwal pertandingan, bracket, dan status setiap kompetisi.</p>
    </div>
    @if(\App\Support\CompetitionAccess::allowsAny(auth()->user(), 'create'))
      <x-ui.button href="{{ route('internal.competitions.create') }}" class="min-h-11 px-5 text-sm">+ Tambah Kompetisi</x-ui.button>
    @endif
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
            <tr class="align-top transition-colors hover:bg-page">
              <th scope="row" class="p-4 font-semibold text-midnight">
                <a href="{{ route('internal.competitions.structure', $competition) }}"
                   class="-mx-2.5 -my-2 flex w-fit max-w-full min-h-11 items-center rounded-xl px-2.5 py-2 text-midnight no-underline transition-colors hover:bg-line-subtle focus-visible:bg-line-subtle active:bg-line">
                  {{ $competition->name }}
                </a>
                @if($competition->description)
                  <p class="mt-2 text-xs font-normal text-muted">{{ Str::limit($competition->description, 60) }}</p>
                @endif
              </th>
              <td class="p-4 text-muted">{{ $competition->event->name ?? '—' }}</td>
              <td class="p-4 text-muted">{{ $competition->sport->name ?? '—' }}</td>
              <td class="p-4">
                <span @class([
                  'inline-flex min-h-7 items-center whitespace-nowrap rounded-full border px-3 py-1 text-xs font-semibold leading-4',
                  'border-lime bg-lime text-midnight' => $competition->status === 'registration_open',
                  'border-midnight bg-midnight text-lime' => $competition->status === 'ongoing',
                  'border-line bg-page text-midnight' => $competition->status === 'completed',
                  'border-line bg-white text-muted' => ! in_array($competition->status, ['registration_open', 'ongoing', 'completed'], true),
                ])>
                  {{ $statusLabel }}
                </span>
              </td>
              <td class="p-4">
                <x-ui.action-menu :id="'competition-actions-'.$competition->id" :label="'Aksi '.$competition->name">
                  <a href="{{ route('internal.competitions.structure', $competition) }}">
                    <x-ui.icon name="layers" class="text-muted" />
                    <span>Struktur <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  <a href="{{ route('internal.competitions.rules.index', $competition) }}">
                    <x-ui.icon name="sliders" class="text-muted" />
                    <span>Aturan <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  <a href="{{ route('internal.competitions.roster.index', $competition) }}">
                    <x-ui.icon name="users" class="text-muted" />
                    <span>Tim &amp; Daftar Pemain <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  <a href="{{ route('internal.competitions.matches.index', $competition) }}">
                    <x-ui.icon name="calendar" class="text-muted" />
                    <span>Jadwal <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  @if(\App\Support\CompetitionAccess::allowsEvent(auth()->user(), $competition->event_id, 'update'))
                    <a href="{{ route('internal.competitions.edit', $competition) }}">
                      <x-ui.icon name="edit" class="text-muted" />
                      <span>Edit <span class="visually-hidden">{{ $competition->name }}</span></span>
                    </a>
                  @endif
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
