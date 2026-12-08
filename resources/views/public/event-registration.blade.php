@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
    <a href="{{ route('public.home') }}" wire:navigate class="font-semibold text-midnight hover:underline">Beranda</a>
    <span class="mx-2 text-line">/</span>
    <a href="{{ route('public.event') }}" wire:navigate class="font-semibold text-midnight hover:underline">Event</a>
    <span class="mx-2 text-line">/</span>
    <span class="font-semibold text-midnight">{{ $event->name }}</span>
</nav>

<p class="label">Pendaftaran Tim</p>
<h1 id="content" tabindex="-1" class="display mt-2 text-4xl text-midnight sm:text-5xl">{{ $event->name }}</h1>
<p class="mt-3 text-[15px] leading-relaxed text-muted">Pilih Kompetisi yang ingin diikuti pada Event ini.</p>

@if ($competitions->isEmpty())
    <x-ui.empty-state class="mt-8" title="Belum ada pendaftaran yang dibuka" text="Kompetisi untuk Event ini akan muncul di sini saat pendaftaran dibuka." />
@else
    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        @foreach ($competitions as $competition)
            <a
                href="{{ route('public.registrations.create', $competition) }}"
                wire:navigate
                class="card-interactive block rounded-card border border-line bg-white p-6 transition-colors hover:border-midnight focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-midnight"
            >
                <h2 class="text-lg font-semibold text-midnight">{{ $competition->name }}</h2>
                <p class="mt-2 text-sm text-muted">{{ $competition->sport->name }}</p>
                <p class="num mt-4 text-sm font-medium text-muted">
                    Pendaftaran ditutup {{ $competition->registration_closes_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB
                </p>
                <p class="mt-5 text-sm font-semibold text-midnight underline underline-offset-4">Lanjutkan pendaftaran</p>
            </a>
        @endforeach
    </div>
@endif
@endsection
