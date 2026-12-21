@extends('layouts.admin')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
  <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar kompetisi" :href="route('internal.competitions.index')" wire:navigate />

  <div>
    <p class="label">Manajemen Turnamen</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-form.validation-summary :errors="$errors" />

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  @if($events->isEmpty())
    @if($canCreateEvent)
      <x-ui.empty-state title="Buat event terlebih dahulu" text="Setiap kompetisi harus berada dalam satu event.">
        <x-ui.button :href="route('internal.masters.create', 'events')" wire:navigate>Buat Event</x-ui.button>
      </x-ui.empty-state>
    @else
      <x-ui.empty-state title="Tidak ada event" text="Hubungi admin untuk mendapatkan akses ke event yang belum diarsipkan." />
    @endif
  @elseif($sports->isEmpty())
    <x-ui.empty-state title="Tidak ada cabang olahraga" text="Buat cabang olahraga aktif terlebih dahulu sebelum membuat kompetisi." />
    <div>
      <x-ui.button href="{{ route('internal.masters.index', 'sports') }}" wire:navigate>Kelola Cabang Olahraga</x-ui.button>
    </div>
  @else
    <form method="POST" action="{{ route('internal.competitions.store') }}" class="space-y-6 rounded-card border border-line bg-white p-6">
      @csrf

      @include('admin.competitions.fields')

      <div class="flex flex-wrap gap-3 pt-2">
        <x-ui.button type="submit">Simpan Kompetisi</x-ui.button>
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.index') }}" wire:navigate>Batal</x-ui.button>
      </div>
    </form>
  @endif
</div>
@endsection
