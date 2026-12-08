@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium text-muted">
  <a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a>
  <span class="mx-1.5 text-line">/</span>
  <span>{{ $title }}</span>
</nav>

<div class="mb-8">
  <p class="label">Bagan Sistem Gugur</p>
  <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">Bracket</h1>
  <p class="mt-2 max-w-2xl text-[15px] text-muted">Pantau perjalanan setiap tim dari babak penyisihan gugur hingga final. Pilih ronde atau geser bagan untuk mengikuti jalur menuju juara.</p>
</div>

@if($brackets->isEmpty())
  <x-ui.empty-state title="Belum ada bracket" text="Bracket sistem gugur akan tampil otomatis setelah dibentuk pada tahap knockout." />
@else
  @if($brackets->count() > 1)
    <nav aria-label="Daftar kompetisi dengan bracket" class="mb-6 flex flex-wrap gap-2">
      @foreach($brackets as $index => $bracket)
        <a href="#bracket-{{ $bracket['competition']->id }}-{{ $bracket['stage']->id }}"
           class="inline-flex min-h-11 items-center rounded-full border border-line bg-white px-4 text-sm font-semibold text-midnight hover:border-midnight hover:bg-page">
          {{ $bracket['competition']->name }}@if($bracket['stage']) · {{ $bracket['stage']->name }}@endif
        </a>
      @endforeach
    </nav>
  @endif

  <div class="space-y-8">
    @foreach($brackets as $bracket)
      <section id="bracket-{{ $bracket['competition']->id }}-{{ $bracket['stage']?->id ?? 'all' }}"
               data-reveal
               class="rounded-card border border-line bg-white p-5 sm:p-6"
               aria-labelledby="bracket-title-{{ $bracket['competition']->id }}-{{ $bracket['stage']?->id ?? 'all' }}">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-4 border-b border-line-subtle pb-4">
          <div class="min-w-0">
            <p class="label">{{ $bracket['competition']->sport->name }} · {{ $bracket['competition']->event->name }}</p>
            <h2 id="bracket-title-{{ $bracket['competition']->id }}-{{ $bracket['stage']?->id ?? 'all' }}" class="display mt-1 text-2xl sm:text-3xl text-midnight">
              {{ $bracket['competition']->name }}@if($bracket['stage']) — {{ $bracket['stage']->name }}@endif
            </h2>
          </div>
          @if($bracket['champion'])
            <p class="inline-flex items-center gap-2 rounded-full bg-midnight px-4 py-2 text-sm font-semibold text-white on-dark">
              <span class="text-on-dark-muted">Juara</span>
              <span class="text-lime">{{ $bracket['champion'] }}</span>
            </p>
          @else
            <p class="rounded-full bg-page px-4 py-2 text-sm font-semibold text-muted">Juara belum ditentukan</p>
          @endif
        </div>

        <x-match.bracket
          :rounds="$bracket['rounds']"
          :published="true"
          :source-labels="$bracket['source_labels']"
          :timezone="$bracket['timezone']"
          :timezone-suffix="$bracket['timezone_suffix']"
          :match-url="fn ($match) => route('public.matches.show', $match)"
          match-url-label="Detail laga"
          heading-tag="h3"
          :label="'Bracket '.$bracket['competition']->name" />
      </section>
    @endforeach
  </div>
@endif
@endsection
