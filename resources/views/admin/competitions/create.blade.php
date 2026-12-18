@extends('layouts.admin')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
  <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar kompetisi" :href="route('internal.competitions.index')" />

  <div>
    <p class="label">Manajemen Turnamen</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-form.validation-summary :errors="$errors" />

  @if($events->isEmpty() && ! $canCreateStandalone)
    <x-ui.empty-state title="Tidak ada event" text="Hubungi admin untuk mendapatkan akses ke event yang belum diarsipkan." />
  @elseif($sports->isEmpty())
    <x-ui.empty-state title="Tidak ada cabang olahraga" text="Buat cabang olahraga aktif terlebih dahulu sebelum membuat kompetisi." />
    <div>
      <x-ui.button href="{{ route('internal.masters.index', 'sports') }}">Kelola Cabang Olahraga</x-ui.button>
    </div>
  @else
    @php($selectedEvent = old('event_id', $events->isEmpty() ? 'standalone' : $activeEventId))
    <form method="POST" action="{{ route('internal.competitions.store') }}" class="space-y-6 rounded-card border border-line bg-white p-6"
          x-data="{ standalone: @js($selectedEvent === 'standalone') }">
      @csrf

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="event_id" class="block text-sm font-semibold text-midnight">Event <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
          <select id="event_id" name="event_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"
                  x-on:change="standalone = $event.target.value === 'standalone'">
            @if($events->isNotEmpty())
              <option value="">{{ $canCreateStandalone ? 'Pilih event atau kompetisi mandiri' : 'Pilih event' }}</option>
            @endif
            @if($canCreateStandalone)
              <option value="standalone" @selected($selectedEvent === 'standalone')>Kompetisi mandiri</option>
            @endif
            @foreach($events as $event)
              <option value="{{ $event->id }}" @selected((string) $selectedEvent === (string) $event->id)>{{ $event->name }}</option>
            @endforeach
          </select>
          @error('event_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
        </div>

        <div>
          <label for="sport_id" class="block text-sm font-semibold text-midnight">Cabang Olahraga <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
          <select id="sport_id" name="sport_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Pilih cabang olahraga</option>
            @foreach($sports as $sport)
              <option value="{{ $sport->id }}" @selected((string) old('sport_id') === (string) $sport->id)>{{ $sport->name }}</option>
            @endforeach
          </select>
          @error('sport_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
        </div>
      </div>

      <div>
        <label for="name" class="block text-sm font-semibold text-midnight">Nama Kompetisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="180" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      @if($canCreateStandalone)
        <fieldset x-show="standalone" x-bind:disabled="!standalone" class="space-y-4">
          <legend class="text-sm text-muted">Untuk kompetisi mandiri, sistem otomatis membuat event berstatus Draft dengan nama yang sama.</legend>
          <div class="grid gap-4 sm:grid-cols-2">
            <x-form.field id="field-starts_on" name="starts_on" label="Tanggal mulai kompetisi" required>
              <x-form.input id="field-starts_on" name="starts_on" type="date" :value="old('starts_on')" x-bind:required="standalone" />
            </x-form.field>
            <x-form.field id="field-ends_on" name="ends_on" label="Tanggal selesai (opsional)">
              <x-form.input id="field-ends_on" name="ends_on" type="date" :value="old('ends_on')" has-hint />
              <p id="field-ends_on-hint" class="text-sm text-muted">Kosongkan untuk kompetisi satu hari.</p>
            </x-form.field>
          </div>
        </fieldset>
      @endif

      <div>
        <label for="slug" class="block text-sm font-semibold text-midnight">Slug (opsional)</label>
        <input type="text" id="slug" name="slug" value="{{ old('slug') }}" maxlength="191" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4" placeholder="Otomatis dari nama jika kosong">
        @error('slug')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      <div>
        <label for="description" class="block text-sm font-semibold text-midnight">Deskripsi</label>
        <textarea id="description" name="description" rows="4" maxlength="1000" class="mt-2 w-full rounded-xl border border-line bg-white p-3">{{ old('description') }}</textarea>
        @error('description')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="format" class="block text-sm font-semibold text-midnight">Format <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
          <select id="format" name="format" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="group_stage" @selected(old('format', 'group_stage') === 'group_stage')>Group Stage</option>
            <option value="knockout" @selected(old('format') === 'knockout')>Knockout</option>
            <option value="league" @selected(old('format') === 'league')>League</option>
          </select>
          @error('format')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
        </div>

        <div>
          <label for="status" class="block text-sm font-semibold text-midnight">Status <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
          <select id="status" name="status" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
            <option value="registration_open" @selected(old('status') === 'registration_open')>Pendaftaran Dibuka</option>
            <option value="ongoing" @selected(old('status') === 'ongoing')>Berlangsung</option>
            <option value="completed" @selected(old('status') === 'completed')>Selesai</option>
          </select>
          @error('status')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
        </div>
      </div>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="registration_opens_at" class="block text-sm font-semibold text-midnight">Pendaftaran Dibuka</label>
          <input type="datetime-local" id="registration_opens_at" name="registration_opens_at" value="{{ old('registration_opens_at') }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          @error('registration_opens_at')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
        </div>

        <div>
          <label for="registration_closes_at" class="block text-sm font-semibold text-midnight">Pendaftaran Ditutup</label>
          <input type="datetime-local" id="registration_closes_at" name="registration_closes_at" value="{{ old('registration_closes_at') }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          @error('registration_closes_at')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
        </div>
      </div>

      <div class="flex flex-wrap gap-3 pt-2">
        <x-ui.button type="submit">Simpan Kompetisi</x-ui.button>
        <x-ui.button variant="secondary" href="{{ route('internal.competitions.index') }}">Batal</x-ui.button>
      </div>
    </form>
  @endif
</div>
@endsection
