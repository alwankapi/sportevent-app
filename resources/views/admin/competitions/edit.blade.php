@extends('layouts.admin')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
  <a href="{{ route('internal.competitions.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted">← Kembali ke daftar kompetisi</a>

  <div>
    <p class="label">{{ $competition->name }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-form.validation-summary :errors="$errors" />

  <form method="POST" action="{{ route('internal.competitions.update', $competition) }}" class="space-y-6 rounded-card border border-line bg-white p-6">
    @csrf
    @method('PUT')

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="event_id" class="block text-sm font-semibold text-midnight">Event <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <select id="event_id" name="event_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
          <option value="">Pilih event</option>
          @foreach($events as $event)
            <option value="{{ $event->id }}" @selected((string) old('event_id', $competition->event_id) === (string) $event->id)>{{ $event->name }}</option>
          @endforeach
        </select>
        @error('event_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      <div>
        <label for="sport_id" class="block text-sm font-semibold text-midnight">Cabang Olahraga <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <select id="sport_id" name="sport_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
          <option value="">Pilih cabang olahraga</option>
          @foreach($sports as $sport)
            <option value="{{ $sport->id }}" @selected((string) old('sport_id', $competition->sport_id) === (string) $sport->id)>{{ $sport->name }}</option>
          @endforeach
        </select>
        @error('sport_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>
    </div>

    <div>
      <label for="name" class="block text-sm font-semibold text-midnight">Nama Kompetisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
      <input type="text" id="name" name="name" value="{{ old('name', $competition->name) }}" required maxlength="255" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
      @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
      <label for="slug" class="block text-sm font-semibold text-midnight">Slug (opsional)</label>
      <input type="text" id="slug" name="slug" value="{{ old('slug', $competition->slug) }}" maxlength="255" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4" placeholder="Otomatis dari nama jika kosong">
      @error('slug')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
      <label for="description" class="block text-sm font-semibold text-midnight">Deskripsi</label>
      <textarea id="description" name="description" rows="4" maxlength="1000" class="mt-2 w-full rounded-xl border border-line bg-white p-3">{{ old('description', $competition->description) }}</textarea>
      @error('description')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="format" class="block text-sm font-semibold text-midnight">Format <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <select id="format" name="format" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
          <option value="group_stage" @selected(old('format', $competition->format) === 'group_stage')>Group Stage</option>
          <option value="knockout" @selected(old('format', $competition->format) === 'knockout')>Knockout</option>
          <option value="league" @selected(old('format', $competition->format) === 'league')>League</option>
        </select>
        @error('format')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      <div>
        <label for="status" class="block text-sm font-semibold text-midnight">Status <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <select id="status" name="status" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
          <option value="draft" @selected(old('status', $competition->status) === 'draft')>Draft</option>
          <option value="registration_open" @selected(old('status', $competition->status) === 'registration_open')>Pendaftaran Dibuka</option>
          <option value="ongoing" @selected(old('status', $competition->status) === 'ongoing')>Berlangsung</option>
          <option value="completed" @selected(old('status', $competition->status) === 'completed')>Selesai</option>
        </select>
        @error('status')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="registration_opens_at" class="block text-sm font-semibold text-midnight">Pendaftaran Dibuka</label>
        <input type="datetime-local" id="registration_opens_at" name="registration_opens_at" value="{{ old('registration_opens_at', $competition->registration_opens_at?->format('Y-m-d\TH:i')) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        @error('registration_opens_at')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      <div>
        <label for="registration_closes_at" class="block text-sm font-semibold text-midnight">Pendaftaran Ditutup</label>
        <input type="datetime-local" id="registration_closes_at" name="registration_closes_at" value="{{ old('registration_closes_at', $competition->registration_closes_at?->format('Y-m-d\TH:i')) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        @error('registration_closes_at')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>
    </div>

    <div class="flex flex-wrap gap-3 pt-2">
      <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
      <x-ui.button variant="secondary" href="{{ route('internal.competitions.index') }}">Batal</x-ui.button>
    </div>
  </form>
</div>
@endsection
