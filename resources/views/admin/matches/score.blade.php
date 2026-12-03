@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center gap-4 text-sm font-semibold">
    @if(\App\Support\AdminEventContext::hasOperatorAccess(auth()->user()))
      <a class="inline-flex min-h-11 items-center text-midnight underline hover:text-muted" href="{{ route('internal.operator.home') }}">← Konsol Operator</a>
    @endif
    @if(auth()->user()->hasPermission('competitions.view') || \App\Support\CoreAccess::allows(auth()->user(), 'events', 'view', $match->competition->event_id))
      <a class="inline-flex min-h-11 items-center text-midnight underline hover:text-muted" href="{{ route('internal.competitions.matches.index', $match->competition) }}">Kembali ke jadwal</a>
    @endif
  </div>

  <div>
    <p class="label">{{ $match->competition->event->name }} · {{ $match->competition->name }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif
  @if($errors->any())
    <div role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <livewire:admin.match-score-console :match="$match" />
</div>
@endsection
