@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label">Manajemen Turnamen</p>
      <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ request()->boolean('archived') ? 'Arsip Kompetisi' : $title }}</h1>
      <p class="mt-2 text-sm text-muted">{{ request()->boolean('archived') ? 'Kompetisi yang diarsipkan tidak tampil di halaman publik.' : 'Kelola struktur grup/tahap, jadwal pertandingan, bracket, dan status setiap kompetisi.' }}</p>
      <x-ui.button variant="secondary" class="mt-3" :href="route('internal.competitions.index', request()->boolean('archived') ? [] : ['archived' => 1])" wire:navigate>
        <x-ui.icon :name="request()->boolean('archived') ? 'arrow-left' : 'archive'" />
        {{ request()->boolean('archived') ? 'Kembali ke daftar kompetisi' : 'Lihat arsip kompetisi' }}
      </x-ui.button>
    </div>
    @if(\App\Support\CompetitionAccess::allowsAny(auth()->user(), 'create'))
      <x-ui.button href="{{ route('internal.competitions.create') }}" wire:navigate class="min-h-11 px-5 text-sm">+ Tambah Kompetisi</x-ui.button>
    @endif
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  @if($errors->any())
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm font-semibold text-danger">
      {{ $errors->first() }}
    </div>
  @endif

  @if($competitions->isEmpty())
    <x-ui.empty-state title="Belum ada kompetisi" text="Kompetisi yang bisa Anda akses akan muncul di sini." />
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
              $regStatus = $competition->registrationStatus();
              $statusLabel = match($competition->status) {
                  'draft' => 'Draft',
                  'registration_open' => $regStatus->value,
                  'ongoing' => 'Berlangsung',
                  'completed' => 'Selesai',
                  'archived' => 'Diarsipkan',
                  default => ucfirst($competition->status),
              };
            @endphp
            <tr class="align-top transition-colors hover:bg-page">
              <th scope="row" class="p-4 font-semibold text-midnight">
                <a href="{{ route('internal.competitions.structure', $competition) }}" wire:navigate
                   class="-mx-2.5 -my-2 flex w-fit max-w-full min-h-11 items-center rounded-xl px-2.5 py-2 text-midnight no-underline transition-colors hover:bg-line-subtle focus-visible:bg-line-subtle active:bg-line">
                  {{ $competition->name }}
                </a>
                @if($competition->description)
                  <p class="mt-2 text-xs font-normal text-muted">{{ Str::limit($competition->description, 60) }}</p>
                @endif
              </th>
              <td class="p-4 text-muted">
                {{ $competition->event->name ?? '—' }}
                @if($competition->event?->status === 'draft')
                  <p class="mt-1 text-xs font-semibold">Menunggu publikasi event</p>
                @endif
              </td>
              <td class="p-4 text-muted">{{ $competition->sport->name ?? '—' }}</td>
              <td class="p-4">
                <span @class([
                  'inline-flex min-h-7 items-center whitespace-nowrap rounded-full border px-3 py-1 text-xs font-semibold leading-4',
                  'border-lime bg-lime text-midnight' => $competition->status === 'registration_open' && $regStatus === \App\Support\RegistrationStatus::Open,
                  'border-line-subtle bg-white text-muted' => $competition->status === 'registration_open' && $regStatus === \App\Support\RegistrationStatus::Upcoming,
                  'border-line bg-page text-muted' => $competition->status === 'registration_open' && $regStatus === \App\Support\RegistrationStatus::Closed,
                  'border-midnight bg-midnight text-lime' => $competition->status === 'ongoing',
                  'border-line-subtle bg-page text-midnight' => $competition->status === 'completed',
                  'border-line bg-white text-muted' => ! in_array($competition->status, ['registration_open', 'ongoing', 'completed'], true),
                ])>
                  {{ $statusLabel }}
                </span>
              </td>
              <td class="p-4">
                <x-ui.action-menu :id="'competition-actions-'.$competition->id" :label="'Aksi '.$competition->name">
                  <a href="{{ route('internal.competitions.structure', $competition) }}" wire:navigate>
                    <x-ui.icon name="layers" class="text-muted" />
                    <span>Struktur <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  <a href="{{ route('internal.competitions.rules.index', $competition) }}" wire:navigate>
                    <x-ui.icon name="sliders" class="text-muted" />
                    <span>Regulasi Pertandingan <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  <a href="{{ route('internal.competitions.roster.index', $competition) }}" wire:navigate>
                    <x-ui.icon name="users" class="text-muted" />
                    <span>Tim &amp; Daftar Pemain <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  <a href="{{ route('internal.competitions.matches.index', $competition) }}" wire:navigate>
                    <x-ui.icon name="calendar" class="text-muted" />
                    <span>Jadwal <span class="visually-hidden">{{ $competition->name }}</span></span>
                  </a>
                  @if($competition->status !== 'archived' && \App\Support\CompetitionAccess::allowsEvent(auth()->user(), $competition->event_id, 'update'))
                    <a href="{{ route('internal.competitions.edit', $competition) }}" wire:navigate>
                      <x-ui.icon name="edit" class="text-muted" />
                      <span>Edit <span class="visually-hidden">{{ $competition->name }}</span></span>
                    </a>
                  @endif
                  @if($archiveEventIds->contains($competition->event_id))
                    @if($competition->status === 'archived')
                      @include('admin.core.archived-actions', ['resource' => 'competitions', 'item' => $competition])
                    @elseif(in_array($competition->status, ['draft', 'completed'], true))
                      <details class="border-t border-line-subtle pt-1">
                        <summary class="cursor-pointer font-medium hover:bg-page">
                          <x-ui.icon name="archive" /> Arsipkan
                        </summary>
                        <form method="POST" action="{{ route('internal.competitions.archive', $competition) }}" class="space-y-3 p-3">
                          @csrf
                          <p class="break-words">Arsipkan <strong>{{ $competition->name }}</strong>? Kompetisi tidak tampil lagi di halaman publik. Riwayat tetap tersimpan.</p>
                          <label class="flex min-h-11 items-center gap-3">
                            <input type="checkbox" name="confirm_archive" value="1" required class="size-4 shrink-0">
                            Saya mengonfirmasi pengarsipan.
                          </label>
                          <x-ui.button type="submit" variant="secondary">Konfirmasi arsip</x-ui.button>
                        </form>
                      </details>
                    @endif
                  @endif
                </x-ui.action-menu>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div>{{ $competitions->links('admin.pagination') }}</div>
  @endif
</div>
@endsection
