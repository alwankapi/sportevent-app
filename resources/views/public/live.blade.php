@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
  <a href="{{ route('public.home') }}" wire:navigate class="text-midnight hover:underline">Beranda</a>
  <span class="mx-2 text-line">/</span>
  <span class="text-midnight">{{ $title }}</span>
</nav>
<h1 class="display mb-8 text-4xl sm:text-5xl text-midnight">Pertandingan Live</h1>
@include('public.competition-filter')
<livewire:public.live-matches :event-id="$filter->event?->id" :competition-id="$filter->competition?->id" />
@endsection
