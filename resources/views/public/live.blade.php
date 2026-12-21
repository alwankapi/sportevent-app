@extends('layouts.public')
@section('content')
<div class="mx-auto max-w-3xl">
  <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <h1 class="display text-4xl text-midnight sm:text-5xl">Pertandingan Live</h1>
    @if($filter->eventGroups->isNotEmpty())
      <details class="w-full">
        <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-midnight">
          {{ $filter->event?->name ?? 'Semua event' }} · {{ $filter->competition?->name ?? 'Semua kompetisi' }}
        </summary>
        @include('public.competition-filter')
      </details>
    @endif
  </div>
  <livewire:public.live-matches :event-id="$filter->event?->id" :competition-id="$filter->competition?->id" />
</div>
@endsection
