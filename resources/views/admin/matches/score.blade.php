@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center gap-4 text-sm font-semibold">
    @php($hasOperatorAccess = \App\Support\AdminEventContext::hasOperatorAccess(auth()->user()))
    @if($hasOperatorAccess)
      <x-ui.icon-button icon="arrow-left" label="Kembali ke Konsol Operator" :href="route('internal.operator.home')" wire:navigate />
    @endif
    @if(auth()->user()->hasPermission('competitions.view') || \App\Support\CoreAccess::allows(auth()->user(), 'events', 'view', $match->competition->event_id))
      <x-ui.icon-button :icon="$hasOperatorAccess ? 'calendar' : 'arrow-left'" label="Kembali ke jadwal" :href="route('internal.competitions.matches.index', $match->competition)" wire:navigate />
    @endif
    @if($match->competition->sport->code !== 'volleyball')
      <x-ui.button href="{{ route('internal.scores.operator', $match) }}" wire:navigate class="min-h-11 px-4 text-sm">
        Input Match Summary (Live &amp; Offline)
      </x-ui.button>
      <x-ui.button variant="secondary" href="{{ route('internal.scores.summary.show', $match) }}" wire:navigate class="min-h-11 px-4 text-sm">
        Metadata &amp; Finalisasi Summary
      </x-ui.button>
    @endif
    @if($canExportSummary ?? false)
      <x-ui.button variant="secondary" href="{{ route('internal.scores.summary.export', $match) }}" class="ml-auto min-h-11 px-4 text-sm">
        <x-ui.icon name="file-text" />
        <span>Unduh PDF Match Summary</span>
      </x-ui.button>
    @endif
  </div>

  <div>
    <p class="label">{{ $match->competition->event->name }} · {{ $match->competition->name }}</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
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
