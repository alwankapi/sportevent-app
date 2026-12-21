@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label">Manajemen Akses Platform</p>
      <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
      <p class="mt-2 text-sm text-muted">Akun internal untuk pengelola platform, admin event, dan operator pertandingan.</p>
    </div>
    @if(auth()->user()->hasPermission('users.create'))
      <x-ui.button href="{{ route('internal.users.create') }}" wire:navigate class="min-h-11 px-5 text-sm">+ Tambah Akun</x-ui.button>
    @endif
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  @if($errors->any())
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  @if($users->isEmpty())
    <x-ui.empty-state title="Belum ada akun internal" text="Tambahkan akun pengelola untuk memberikan akses." />
  @else
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar akun internal" tabindex="0">
      <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Nama</th>
            <th scope="col" class="p-4">Email</th>
            <th scope="col" class="p-4">Role Platform</th>
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          @foreach($users as $managed)
            <tr>
              <th scope="row" class="p-4 font-semibold text-midnight">{{ $managed->name }}</th>
              <td class="p-4 text-muted">{{ $managed->email }}</td>
              <td class="p-4">
                @if($managed->roles->isNotEmpty())
                  {{ $managed->roles->pluck('name')->implode(', ') }}
                @else
                  <span class="text-muted">Scoped (Event/Match)</span>
                @endif
              </td>
              <td class="p-4">
                <span @class([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-success/10 text-success' => $managed->status === 'active',
                  'bg-line-subtle text-muted' => $managed->status !== 'active',
                ])>
                  {{ $managed->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="p-4">
                @if(auth()->user()->hasPermission('users.update') || (auth()->user()->hasPermission('users.deactivate') && $managed->id !== auth()->id()))
                  <x-ui.action-menu :id="'user-actions-'.$managed->id" :label="'Aksi '.$managed->name">
                    @if(auth()->user()->hasPermission('users.update'))
                      <a href="{{ route('internal.users.edit', $managed) }}" wire:navigate>
                        <x-ui.icon name="edit" class="text-muted" />
                        <span>Ubah</span>
                      </a>
                    @endif
                    @if(auth()->user()->hasPermission('users.deactivate') && $managed->id !== auth()->id())
                      <form method="POST" action="{{ route('internal.users.toggle-status', $managed) }}" @class(['border-t border-line-subtle pt-1' => auth()->user()->hasPermission('users.update')])>
                        @csrf
                        <button type="submit" @class([
                          'inline-flex min-h-11 items-center gap-3 rounded-full px-4 text-left text-sm font-medium transition-colors',
                          'text-danger hover:bg-danger/10' => $managed->status === 'active',
                          'text-midnight hover:bg-page' => $managed->status !== 'active',
                        ])>
                          <x-ui.icon :name="$managed->status === 'active' ? 'user-x' : 'user-check'" @class(['text-muted' => $managed->status !== 'active']) />
                          <span>{{ $managed->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                        </button>
                      </form>
                    @endif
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
    <div>{{ $users->links('admin.pagination') }}</div>
  @endif
</div>
@endsection
