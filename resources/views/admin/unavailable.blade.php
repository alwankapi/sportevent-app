@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <x-badge>Akses ditutup · HTTP 403</x-badge>
  <h1 id="content" tabindex="-1" class="display text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  <x-ui.empty-state title="Bukan dashboard operasional" text="Modul ini belum tersedia untuk akun Anda atau belum diaktifkan." />
</div>
@endsection
