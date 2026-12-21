<div class="grid gap-4 sm:grid-cols-2">
  <x-form.field id="field-event_id" name="event_id" label="Event" required>
    <select id="field-event_id" name="event_id" required class="peer min-h-12 w-full rounded-xl border border-line bg-white px-3"
            aria-describedby="event-hint{{ $errors->has('event_id') ? ' field-event_id-error' : '' }}">
      <option value="">Pilih event</option>
      @foreach($events as $event)
        <option value="{{ $event->id }}" @selected(in_array(old('event_id', $competition->event_id), [$event->id, (string) $event->id], true)) @if($event->status === 'draft') data-draft @endif>{{ $event->name }}{{ $event->status === 'draft' ? ' (Draft)' : '' }}</option>
      @endforeach
    </select>
    <p id="event-hint" role="status" class="hidden text-sm text-muted peer-has-[option[data-draft]:checked]:block">
      <strong>Event masih draft.</strong> Kompetisi belum tampil di halaman publik dan belum bisa menerima pendaftaran.
    </p>
  </x-form.field>

  <div>
    <label for="field-sport_id" class="block text-sm font-semibold text-midnight">Cabang Olahraga <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
    <select id="field-sport_id" name="sport_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
      <option value="">Pilih cabang olahraga</option>
      @foreach($sports as $sport)
        <option value="{{ $sport->id }}" @selected((string) old('sport_id', $competition->sport_id) === (string) $sport->id)>{{ $sport->name }}</option>
      @endforeach
    </select>
    @error('sport_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
  </div>
</div>

<div>
  <label for="field-name" class="block text-sm font-semibold text-midnight">Nama Kompetisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
  <input type="text" id="field-name" name="name" value="{{ old('name', $competition->name) }}" required maxlength="{{ $competition->exists ? 255 : 180 }}" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
  @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
</div>

<div>
  <label for="field-slug" class="block text-sm font-semibold text-midnight">Slug (opsional)</label>
  <input type="text" id="field-slug" name="slug" value="{{ old('slug', $competition->slug) }}" maxlength="{{ $competition->exists ? 255 : 191 }}" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4" placeholder="Otomatis dari nama jika kosong">
  @error('slug')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
</div>

<div>
  <label for="field-description" class="block text-sm font-semibold text-midnight">Deskripsi</label>
  <textarea id="field-description" name="description" rows="4" maxlength="1000" class="mt-2 w-full rounded-xl border border-line bg-white p-3">{{ old('description', $competition->description) }}</textarea>
  @error('description')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
</div>

<div class="grid gap-4 sm:grid-cols-2" x-data="{ registrationOpen: @js(old('status', $competition->status) === 'registration_open') }">
  <div>
    <label for="field-format" class="block text-sm font-semibold text-midnight">Format <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
    <select id="field-format" name="format" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
      <option value="group_stage" @selected(old('format', $competition->format) === 'group_stage')>Group Stage</option>
      <option value="knockout" @selected(old('format', $competition->format) === 'knockout')>Knockout</option>
      <option value="league" @selected(old('format', $competition->format) === 'league')>League</option>
    </select>
    @error('format')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
  </div>

  <div>
    <label for="field-status" class="block text-sm font-semibold text-midnight">Status <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
    <select id="field-status" name="status" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3"
            x-on:change="registrationOpen = $el.value === 'registration_open'">
      <option value="draft" @selected(old('status', $competition->status) === 'draft')>Draft</option>
      <option value="registration_open" @selected(old('status', $competition->status) === 'registration_open')>Pendaftaran Dibuka</option>
      <option value="ongoing" @selected(old('status', $competition->status) === 'ongoing')>Berlangsung</option>
      <option value="completed" @selected(old('status', $competition->status) === 'completed')>Selesai</option>
    </select>
    @error('status')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
  </div>

  <p class="text-sm text-muted sm:col-span-2" x-show="registrationOpen" role="status">
    Waktu buka dan tutup wajib diisi untuk status Pendaftaran Dibuka.
  </p>
  <x-form.field id="field-registration_opens_at" name="registration_opens_at" label="Pendaftaran Dibuka">
    <x-form.input type="datetime-local" id="field-registration_opens_at" name="registration_opens_at" class="num"
                  :value="old('registration_opens_at', $competition->registration_opens_at?->format('Y-m-d\TH:i'))" x-bind:required="registrationOpen" />
  </x-form.field>
  <x-form.field id="field-registration_closes_at" name="registration_closes_at" label="Pendaftaran Ditutup">
    <x-form.input type="datetime-local" id="field-registration_closes_at" name="registration_closes_at" class="num"
                  :value="old('registration_closes_at', $competition->registration_closes_at?->format('Y-m-d\TH:i'))" x-bind:required="registrationOpen" />
  </x-form.field>
</div>
