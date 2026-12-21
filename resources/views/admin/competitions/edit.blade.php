@extends('layouts.admin')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
  <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar kompetisi" :href="route('internal.competitions.index')" wire:navigate />

  <div>
    <p class="label">{{ $competition->name }}</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-form.validation-summary :errors="$errors" />

  <form method="POST" action="{{ route('internal.competitions.update', $competition) }}" class="space-y-6 rounded-card border border-line bg-white p-6">
    @csrf
    @method('PUT')

    @include('admin.competitions.fields')

    <div class="flex flex-wrap gap-3 pt-2">
      <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
      <x-ui.button variant="secondary" href="{{ route('internal.competitions.index') }}" wire:navigate>Batal</x-ui.button>
    </div>
  </form>
</div>
@endsection
