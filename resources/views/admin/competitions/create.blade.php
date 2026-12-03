@extends('layouts.admin')

@section('content')
<nav aria-label="Breadcrumb" class="mb-6 text-sm">
    <a href="{{ route('internal.competitions.index') }}" class="text-accent-700 hover:underline">Kompetisi</a>
    <span class="text-text-secondary"> / Tambah</span>
</nav>

<header class="mb-8">
    <h1 id="content" tabindex="-1" class="text-3xl font-bold">{{ $title }}</h1>
</header>

@if($events->isEmpty())
    <x-empty-state heading="Tidak ada event" description="Buat event terlebih dahulu sebelum membuat kompetisi. Kompetisi harus terikat pada event tertentu." />
    <div class="mt-6">
        <a href="{{ route('internal.masters.index', 'events') }}" class="inline-flex min-h-12 items-center rounded-lg bg-accent-600 px-6 font-semibold text-white hover:bg-accent-700">Kelola Event</a>
    </div>
@elseif($sports->isEmpty())
    <x-empty-state heading="Tidak ada cabang olahraga" description="Buat cabang olahraga terlebih dahulu. Kompetisi memerlukan cabang olahraga yang aktif." />
    <div class="mt-6">
        <a href="{{ route('internal.masters.index', 'sports') }}" class="inline-flex min-h-12 items-center rounded-lg bg-accent-600 px-6 font-semibold text-white hover:bg-accent-700">Kelola Cabang Olahraga</a>
    </div>
@else
<form method="POST" action="{{ route('internal.competitions.store') }}" class="max-w-3xl space-y-6 rounded-lg border border-border bg-white p-6">
    @csrf

    <div>
        <label for="event_id" class="block font-medium">Event <span class="text-danger-600">*</span></label>
        <select id="event_id" name="event_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
            <option value="">Pilih event</option>
            @foreach($events as $event)
                <option value="{{ $event->id }}" @selected(old('event_id') == $event->id)>{{ $event->name }}</option>
            @endforeach
        </select>
        @error('event_id')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="sport_id" class="block font-medium">Cabang Olahraga <span class="text-danger-600">*</span></label>
        <select id="sport_id" name="sport_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
            <option value="">Pilih cabang olahraga</option>
            @foreach($sports as $sport)
                <option value="{{ $sport->id }}" @selected(old('sport_id') == $sport->id)>{{ $sport->name }}</option>
            @endforeach
        </select>
        @error('sport_id')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="name" class="block font-medium">Nama Kompetisi <span class="text-danger-600">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
        @error('name')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="slug" class="block font-medium">Slug (opsional)</label>
        <input type="text" id="slug" name="slug" value="{{ old('slug') }}" maxlength="255" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3" placeholder="Otomatis dari nama jika kosong">
        @error('slug')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="description" class="block font-medium">Deskripsi</label>
        <textarea id="description" name="description" rows="4" maxlength="1000" class="mt-2 w-full rounded-lg border border-border p-3">{{ old('description') }}</textarea>
        @error('description')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="format" class="block font-medium">Format <span class="text-danger-600">*</span></label>
        <select id="format" name="format" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
            <option value="group_stage" @selected(old('format', 'group_stage') == 'group_stage')>Group Stage</option>
            <option value="knockout" @selected(old('format') == 'knockout')>Knockout</option>
            <option value="league" @selected(old('format') == 'league')>League</option>
        </select>
        @error('format')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="status" class="block font-medium">Status <span class="text-danger-600">*</span></label>
        <select id="status" name="status" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
            <option value="draft" @selected(old('status', 'draft') == 'draft')>Draft</option>
            <option value="registration_open" @selected(old('status') == 'registration_open')>Pendaftaran Dibuka</option>
            <option value="ongoing" @selected(old('status') == 'ongoing')>Berlangsung</option>
            <option value="completed" @selected(old('status') == 'completed')>Selesai</option>
        </select>
        @error('status')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <label for="registration_opens_at" class="block font-medium">Pendaftaran Dibuka</label>
            <input type="datetime-local" id="registration_opens_at" name="registration_opens_at" value="{{ old('registration_opens_at') }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
            @error('registration_opens_at')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="registration_closes_at" class="block font-medium">Pendaftaran Ditutup</label>
            <input type="datetime-local" id="registration_closes_at" name="registration_closes_at" value="{{ old('registration_closes_at') }}" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3">
            @error('registration_closes_at')<p class="mt-1 text-sm text-danger-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="flex gap-4">
        <button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-6 font-semibold text-white hover:bg-accent-700">Simpan</button>
        <a href="{{ route('internal.competitions.index') }}" class="inline-flex min-h-12 items-center rounded-lg border-2 border-border px-6 font-semibold text-text-primary hover:bg-surface">Batal</a>
    </div>
</form>
@endif
@endsection
