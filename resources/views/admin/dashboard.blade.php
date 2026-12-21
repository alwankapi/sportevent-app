@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
    <div class="min-w-0 wrap-anywhere">
      <p class="label">{{ $activeEvent ? 'Ringkasan event · '.$activeEvent->name : 'Ringkasan operasional · Semua event' }}</p>
      <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
    </div>
    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
      @if(auth()->user()->hasPermission('events.create'))
        <x-ui.button href="{{ route('internal.masters.create', 'events') }}" wire:navigate class="min-h-11 px-5 text-sm">+ Buat Event</x-ui.button>
      @endif
      @if(\App\Support\CompetitionAccess::allowsAny(auth()->user(), 'create'))
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.create') }}" wire:navigate class="min-h-11 px-5 text-sm">+ Buat Kompetisi</x-ui.button>
      @endif
    </div>
  </div>

  <section data-stagger aria-label="Metrik operasional" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <x-ui.stat-card :href="route('internal.registration-submissions.index')" wire:navigate label="Pendaftaran menunggu" :value="$pendingRegistrationsCount" :highlight="$pendingRegistrationsCount > 0">
      <x-slot:icon>
        <svg class="size-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
          <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2 M9 2h6v4H9z M8 12h8 M8 16h5" />
        </svg>
      </x-slot:icon>
    </x-ui.stat-card>
    <x-ui.stat-card :href="route('internal.operator.home')" wire:navigate label="Pertandingan live" :value="$liveMatchesCount">
      <x-slot:icon>
        <svg class="size-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
          <circle cx="12" cy="12" r="2" />
          <path d="M16.24 7.76a6 6 0 0 1 0 8.48 M7.76 16.24a6 6 0 0 1 0-8.48 M19.07 4.93a10 10 0 0 1 0 14.14 M4.93 19.07a10 10 0 0 1 0-14.14" />
        </svg>
      </x-slot:icon>
    </x-ui.stat-card>
    <x-ui.stat-card :href="route('internal.masters.index', 'events')" wire:navigate label="Event dipublikasikan" :value="$publishedEventsCount">
      <x-slot:icon>
        <svg class="size-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
          <path d="M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z m4 12 2 2 4-4" />
        </svg>
      </x-slot:icon>
    </x-ui.stat-card>
    <x-ui.stat-card :href="route('internal.competitions.index')" wire:navigate label="Total kompetisi" :value="$competitionsCount">
      <x-slot:icon>
        <svg class="size-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
          <path d="M8 2h8v7a4 4 0 0 1-8 0V2Z M8 4H5a1 1 0 0 0-1 1v1a4 4 0 0 0 4 4 M16 4h3a1 1 0 0 1 1 1v1a4 4 0 0 1-4 4 M12 13v4 M8 21h8 M8 21v-2a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
        </svg>
      </x-slot:icon>
    </x-ui.stat-card>
  </section>

  <div data-stagger class="grid gap-4 sm:gap-6 xl:grid-cols-2 [&>section]:min-w-0 [&>section]:wrap-anywhere">
    <section class="rounded-card border border-line bg-white p-4 sm:p-6" aria-labelledby="pending-heading">
      <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="label">Tinjauan peserta</p>
          <h2 id="pending-heading" class="mt-1 text-lg font-semibold text-midnight">Pendaftaran menunggu review</h2>
        </div>
        <x-ui.button variant="secondary" :href="route('internal.registration-submissions.index')" wire:navigate>
          <x-ui.icon name="clipboard-check" /> Semua pengajuan
        </x-ui.button>
      </div>

      @if($pendingSubmissions->isEmpty())
        <div class="mt-5">
          <x-ui.empty-state title="Tidak ada antrean pending" text="Seluruh pengajuan pendaftaran tim saat ini telah ditinjau." />
        </div>
      @else
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($pendingSubmissions as $submission)
            <li class="flex flex-wrap items-center justify-between gap-3 py-3.5">
              <div class="min-w-0">
                <p class="font-semibold text-midnight">{{ $submission->team_name }}</p>
                <p class="mt-0.5 text-xs text-muted">
                  {{ $submission->competition->event->name }} · {{ $submission->competition->name }} · {{ $submission->players->count() }} pemain
                </p>
              </div>
              <a href="{{ route('internal.registration-submissions.show', $submission) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">
                Tinjau
              </a>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section class="rounded-card border border-line bg-white p-4 sm:p-6" aria-labelledby="matches-heading">
      <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="label">Operasi pertandingan</p>
          <h2 id="matches-heading" class="mt-1 text-lg font-semibold text-midnight">Pertandingan aktif &amp; terdekat</h2>
        </div>
        @if(\App\Support\AdminEventContext::hasOperatorAccess(auth()->user()))
          <x-ui.button variant="secondary" :href="route('internal.operator.home')" wire:navigate>
            <x-ui.icon name="whistle" /> Buka konsol operator
          </x-ui.button>
        @endif
      </div>

      @if($activeMatches->isEmpty())
        <div class="mt-5">
          <x-ui.empty-state title="Belum ada pertandingan aktif" text="Jadwal pertandingan baru atau pertandingan berlangsung akan tampil di sini." />
        </div>
      @else
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($activeMatches as $match)
            <li class="space-y-2 py-3.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <x-match.status-badge :status="$match->status" />
                <span class="num text-xs text-muted">{{ $match->starts_at?->timezone('Asia/Jakarta')->format('d/m H:i').' WIB' ?? 'Waktu menyusul' }}</span>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="font-semibold text-midnight">
                    {{ $match->homeTeam?->team?->name ?? 'TBA' }}
                    <span class="num mx-1">{{ $match->home_score ?? 0 }}–{{ $match->away_score ?? 0 }}</span>
                    {{ $match->awayTeam?->team?->name ?? 'TBA' }}
                  </p>
                  <p class="text-xs text-muted">{{ $match->competition->event->name }} · {{ $match->competition->name }}</p>
                </div>
                <div class="flex gap-2">
                  <a href="{{ route('internal.competitions.matches.lineup', $match) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-full border border-line px-3 text-xs font-semibold text-midnight hover:bg-line-subtle">DSP</a>
                  <a href="{{ route('internal.scores.show', $match) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-full bg-lime px-3 text-xs font-semibold text-midnight hover:bg-lime-hover">Skor</a>
                </div>
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
</div>
@endsection
