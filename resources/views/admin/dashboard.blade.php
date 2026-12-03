@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label">{{ $activeEvent ? 'Ringkasan event · '.$activeEvent->name : 'Ringkasan operasional · Semua event' }}</p>
      <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
    </div>
    <div class="flex flex-wrap gap-2">
      @if(auth()->user()->hasPermission('events.create'))
        <x-ui.button href="{{ route('internal.masters.create', 'events') }}" class="min-h-11 px-5 text-sm">+ Buat Event</x-ui.button>
      @endif
      @if(auth()->user()->hasPermission('competitions.create'))
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.create') }}" class="min-h-11 px-5 text-sm">+ Buat Kompetisi</x-ui.button>
      @endif
    </div>
  </div>

  <section data-stagger aria-label="Metrik operasional" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat-card label="Pendaftaran menunggu" :value="$pendingRegistrationsCount" :highlight="$pendingRegistrationsCount > 0" />
    <x-ui.stat-card label="Pertandingan live" :value="$liveMatchesCount" />
    <x-ui.stat-card label="Event dipublikasikan" :value="$publishedEventsCount" />
    <x-ui.stat-card label="Total kompetisi" :value="$competitionsCount" />
  </section>

  <div data-stagger class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="pending-heading">
      <div class="flex items-center justify-between gap-3">
        <div>
          <p class="label">Tinjauan peserta</p>
          <h2 id="pending-heading" class="mt-1 text-lg font-semibold text-midnight">Pendaftaran menunggu review</h2>
        </div>
        <a href="{{ route('internal.registration-submissions.index') }}" class="text-sm font-semibold text-midnight underline hover:text-muted">Semua pengajuan</a>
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
              <a href="{{ route('internal.registration-submissions.show', $submission) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">
                Tinjau
              </a>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="matches-heading">
      <div class="flex items-center justify-between gap-3">
        <div>
          <p class="label">Operasi pertandingan</p>
          <h2 id="matches-heading" class="mt-1 text-lg font-semibold text-midnight">Pertandingan aktif &amp; terdekat</h2>
        </div>
        @if(\App\Support\AdminEventContext::hasOperatorAccess(auth()->user()))
          <a href="{{ route('internal.operator.home') }}" class="text-sm font-semibold text-midnight underline hover:text-muted">Buka konsol operator</a>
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
              <div class="flex items-center justify-between gap-2">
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
                  <a href="{{ route('internal.competitions.matches.lineup', $match) }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-3 text-xs font-semibold text-midnight hover:bg-line-subtle">DSP</a>
                  <a href="{{ route('internal.scores.show', $match) }}" class="inline-flex min-h-11 items-center rounded-full bg-lime px-3 text-xs font-semibold text-midnight hover:bg-lime-hover">Skor</a>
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
