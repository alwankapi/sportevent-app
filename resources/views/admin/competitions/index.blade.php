@extends('layouts.admin')

@section('content')
<header class="mb-8">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 id="content" tabindex="-1" class="text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-2 text-sm text-muted">Daftar kompetisi dalam sistem. Klik kompetisi untuk kelola struktur, pertandingan, dan skor.</p>
        </div>
        <a href="{{ route('internal.competitions.create') }}" class="inline-flex min-h-12 items-center rounded-full bg-lime px-6 font-semibold text-midnight hover:bg-lime-hover">Tambah Kompetisi</a>
    </div>
</header>

@if($competitions->isEmpty())
    <x-empty-state heading="Belum ada kompetisi" description="Kompetisi dibuat melalui Event. Buat event terlebih dahulu, lalu tambahkan kompetisi untuk cabang olahraga tertentu." />
@else
    <div class="overflow-x-auto rounded-lg border border-line bg-white">
        <table class="w-full">
            <thead class="border-b border-line bg-white text-left">
                <tr>
                    <th class="p-4 font-semibold">Kompetisi</th>
                    <th class="p-4 font-semibold">Event</th>
                    <th class="p-4 font-semibold">Cabang Olahraga</th>
                    <th class="p-4 font-semibold">Status</th>
                    <th class="p-4 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
            @foreach($competitions as $competition)
                <tr>
                    <td class="p-4">
                        <p class="font-medium">{{ $competition->name }}</p>
                        @if($competition->description)
                            <p class="mt-1 text-sm text-muted">{{ Str::limit($competition->description, 60) }}</p>
                        @endif
                    </td>
                    <td class="p-4">{{ $competition->event->name ?? '-' }}</td>
                    <td class="p-4">{{ $competition->sport->name ?? '-' }}</td>
                    <td class="p-4">
                        <x-badge :class="match($competition->status) {
                            'draft' => 'bg-page text-muted border border-line',
                            'registration_open' => 'bg-lime text-midnight border border-lime',
                            'ongoing' => 'bg-midnight text-lime border border-midnight',
                            'completed' => 'bg-success/10 text-success border border-success/20',
                            default => 'bg-page text-muted border border-line'
                        }">
                            {{ match($competition->status) {
                                'draft' => 'Draft',
                                'registration_open' => 'Pendaftaran Dibuka',
                                'ongoing' => 'Berlangsung',
                                'completed' => 'Selesai',
                                default => ucfirst($competition->status)
                            } }}
                        </x-badge>
                    </td>
                    <td class="p-4">
                        <a href="{{ route('internal.competitions.structure', $competition) }}" class="inline-flex min-h-12 items-center underline text-midnight hover:text-muted">
                            Kelola <span class="visually-hidden">{{ $competition->name }}</span>
                        </a>
                        <a href="{{ route('internal.competitions.edit', $competition) }}" class="ml-4 inline-flex min-h-12 items-center underline text-midnight hover:text-muted">
                            Edit <span class="visually-hidden">{{ $competition->name }}</span>
                        </a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $competitions->links() }}
    </div>
@endif
@endsection
