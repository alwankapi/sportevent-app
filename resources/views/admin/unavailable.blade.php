@extends('layouts.admin')
@section('content')
<x-badge>Akses ditutup · HTTP 403</x-badge>
<h1 id="content" tabindex="-1" class="my-6 text-3xl font-bold">{{ $title }}</h1>
<x-empty-state heading="Bukan dashboard operasional" description="Modul ini belum tersedia. Login tidak memberikan akses ke event atau pertandingan. Penugasan dan kebijakan resource akan ditambahkan setelah domain terkait tersedia." />
@endsection
