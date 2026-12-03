@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-text-secondary"><a href="{{ route('public.home') }}" class="text-primary hover:text-accent transition-colors duration-200">Beranda</a> <span class="text-border">/ {{ $title }}</span></nav>
<x-badge>Belum tersedia</x-badge>
<h1 id="content" tabindex="-1" class="mt-4 mb-10 font-heading text-5xl font-bold text-primary">{{ $title }}</h1>
<x-empty-state heading="Halaman sedang dipersiapkan" description="Kerangka tampilan Phase 2. Fitur ini belum diaktifkan dan belum menampilkan data aktual. Tidak ada skor, status live, atau statistik contoh yang dianggap sebagai hasil resmi." />
@endsection
