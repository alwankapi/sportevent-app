@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label">{{ $resource === 'events' ? 'Manajemen Event' : 'Data Master Global' }}</p>
      <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $resource === 'events' && request()->boolean('archived') ? 'Arsip Event' : $title }}</h1>
      <p class="mt-2 text-sm text-muted">
        {{ $resource === 'events' ? 'Hanya event dalam cakupan akses Anda ditampilkan.' : 'Data master global. Bukan pendaftaran atau daftar pemain kompetisi.' }}
      </p>
    </div>
    <div class="flex items-center gap-2">
      @if($resource === 'events')
        @if(request()->boolean('archived'))
          <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar event" :href="route('internal.masters.index', 'events')" wire:navigate />
        @else
          <x-ui.icon-button icon="archive" label="Lihat arsip event" :href="route('internal.masters.index', ['events', 'archived' => 1])" wire:navigate />
        @endif
      @endif
      @if(\App\Support\CoreAccess::allows(auth()->user(), $resource, 'create'))
        <x-ui.button href="{{ route('internal.masters.create', $resource) }}" wire:navigate class="min-h-11 px-5 text-sm">
          + Tambah {{ $title }}
        </x-ui.button>
      @endif
    </div>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  @if($errors->any())
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm font-semibold text-danger">
      {{ $errors->first() }}
    </div>
  @endif

  @if($records->isEmpty())
    <x-ui.empty-state title="Belum ada data yang dapat Anda akses" text="Tambahkan data baru sesuai izin Anda untuk mulai mengelola {{ strtolower($title) }}." />
  @else
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar {{ $title }}" tabindex="0">
      <table class="w-full text-left text-sm">
        <caption class="border-b border-line-subtle px-5 py-3 text-left text-xs text-muted">
          {{ $records->total() }} data dalam cakupan akses Anda.
        </caption>
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Nama</th>
            @if($resource === 'teams')
              <th scope="col" class="p-4">Kontak manajer</th>
              <th scope="col" class="p-4">Organisasi</th>
              <th scope="col" class="p-4">Kota</th>
            @elseif($resource === 'players')
              <th scope="col" class="p-4">Kewarganegaraan</th>
              <th scope="col" class="p-4">Tanggal lahir <span class="normal-case tracking-normal">(privat)</span></th>
            @endif
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          @foreach($records as $item)
            @php
              $statusText = $resource === 'sports'
                  ? ($item->is_active ? 'Aktif' : 'Nonaktif')
                  : (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'draft' => 'Draft', 'published' => 'Dipublikasikan', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'archived' => 'Diarsipkan'][$item->status] ?? $item->status);
              $isPositive = $resource === 'sports'
                  ? (bool) $item->is_active
                  : in_array($item->status, ['active', 'published', 'ongoing'], true);
            @endphp
            <tr class="align-top">
              <th scope="row" class="p-4 font-semibold text-midnight break-words">{{ $item->name ?? $item->full_name }}</th>
              @if($resource === 'teams')
                <td @class(['num whitespace-nowrap p-4 text-muted', 'text-center' => ! $item->contact_phone])>{{ $item->contact_phone ?: '-' }}</td>
                <td @class(['p-4 text-muted', 'text-center' => ! $item->organization_name])>{{ $item->organization_name ?: '-' }}</td>
                <td @class(['p-4 text-muted', 'text-center' => ! $item->city])>{{ $item->city ?: '-' }}</td>
              @elseif($resource === 'players')
                <td @class(['p-4 text-muted', 'text-center' => ! $item->nationality])>{{ $item->nationality ?: '-' }}</td>
                <td @class(['num whitespace-nowrap p-4 text-muted', 'text-center' => ! $item->date_of_birth])>{{ $item->date_of_birth?->format('d/m/Y') ?? '-' }}</td>
              @endif
              <td class="p-4">
                <span @class([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-success/10 text-success' => $isPositive,
                  'bg-line-subtle text-muted' => ! $isPositive,
                ])>
                  {{ $statusText }}
                </span>
              </td>
              <td class="p-4">
                @if(auth()->user()->can('update', $item) || (auth()->user()->can('archive', $item) && ($resource === 'sports' ? $item->is_active : $resource === 'events' || $item->status !== 'archived')))
                  <x-ui.action-menu :id="'master-actions-'.$resource.'-'.$item->id" :label="'Aksi '.($item->name ?? $item->full_name)">
                    @can('update', $item)
                      <a href="{{ route('internal.masters.edit', [$resource, $item->id]) }}" wire:navigate>
                        <x-ui.icon name="edit" class="text-muted" />
                        <span>Ubah <span class="visually-hidden">{{ $item->name ?? $item->full_name }}</span></span>
                      </a>
                      @if($resource === 'events')
                        <a href="{{ route('internal.events.settings.index', $item->id) }}" wire:navigate>
                          <x-ui.icon name="settings" class="text-muted" />
                          <span>Pengaturan <span class="visually-hidden">{{ $item->name }}</span></span>
                        </a>
                      @endif
                    @endcan
                    @can('archive', $item)
                      @if($resource === 'sports' ? $item->is_active : $item->status !== 'archived')
                        <details @class(['border-t border-line-subtle pt-1' => auth()->user()->can('update', $item)])>
                          <summary class="cursor-pointer text-sm font-medium text-danger transition-colors hover:bg-danger/10">
                            <x-ui.icon name="archive" />
                            <span>{{ $resource === 'sports' ? 'Nonaktifkan' : 'Arsipkan' }}</span>
                          </summary>
                          <form method="POST" action="{{ route('internal.masters.archive', [$resource, $item->id]) }}" class="mt-2 space-y-3 rounded-xl border border-danger/30 bg-danger/5 p-3.5">
                            @csrf
                            <p class="text-xs text-midnight">{{ $resource === 'sports' ? 'Nonaktifkan' : 'Arsipkan' }} {{ $item->name ?? $item->full_name }}? Data tidak dihapus; riwayat tetap tersimpan.</p>
                            <label class="flex min-h-11 items-center gap-3 text-xs font-medium text-midnight">
                              <input type="checkbox" name="confirm_archive" value="1" required class="size-4">
                              Saya mengonfirmasi pengarsipan.
                            </label>
                            <button class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-danger px-4 text-xs font-semibold text-danger hover:bg-danger/10" type="submit">
                              Konfirmasi arsip
                            </button>
                          </form>
                        </details>
                      @elseif($resource === 'events')
                        @include('admin.core.archived-actions')
                      @endif
                    @endcan
                  </x-ui.action-menu>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div>{{ $records->links('admin.pagination') }}</div>
  @endif
</div>
@endsection
