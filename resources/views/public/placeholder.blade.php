@extends('layouts.public')
@section('content')
    <nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted"><a href="{{ route('public.home') }}"
            class="text-midnight hover:underline">Beranda</a> <span class="text-muted">/ {{ $title }}</span></nav>
    <x-badge>Belum tersedia</x-badge>
    <h1 id="content" tabindex="-1" class="mt-4 mb-10 display text-5xl text-midnight">{{ $title }}</h1>
    <x-empty-state heading="Halaman sedang dipersiapkan"
        description="Kerangka tampilan Phase 2. Fitur ini belum diaktifkan dan belum menampilkan data aktual. Tidak ada skor, status live, atau statistik contoh yang dianggap sebagai hasil resmi." />
@endsection
