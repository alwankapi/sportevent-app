@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
  <a href="{{ route('public.home') }}" wire:navigate class="text-midnight hover:underline">Beranda</a>
  <span class="mx-2 text-line">/</span>
  <span class="text-midnight">{{ $title }}</span>
</nav>
<h1 class="display mb-8 text-4xl sm:text-5xl text-midnight">Klasemen</h1>
@include('public.competition-filter')
@if(! $filter->competition)
  <x-ui.empty-state :title="$filter->eventGroups->isEmpty() ? 'Belum ada kompetisi publik' : ($filter->event ? 'Pilih kompetisi untuk melihat klasemen' : 'Pilih event untuk melihat klasemen')" />
@elseif($standings->isEmpty())
  <x-ui.empty-state title="Klasemen tidak tersedia" text="Kompetisi ini menggunakan sistem gugur tanpa fase grup atau liga.">
    <x-ui.button :href="route('public.bracket', $filter->parameters())" wire:navigate>Lihat bracket</x-ui.button>
  </x-ui.empty-state>
@else
  <section class="rounded-card border border-line bg-white p-6" aria-label="Klasemen {{ $filter->competition->name }}">
    <p class="label">{{ $filter->competition->sport->name }} · {{ $filter->event->name }}</p>
    <h2 class="display mt-1 text-2xl sm:text-3xl text-midnight">{{ $filter->competition->name }}</h2>
    <div class="mt-5 space-y-6">
      @foreach($standings as $standing)
        <div>
          @if($standing['group'])
            <h3 class="mb-3 text-lg font-semibold text-midnight">{{ $standing['group']->name }}</h3>
          @endif
          <x-standings.table :rows="$standing['rows']" :columns="$columns" :legend="$loop->last ? $legend : null" />
        </div>
      @endforeach
    </div>
  </section>
@endif
@endsection
