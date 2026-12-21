@extends('layouts.admin')
@section('content')
@php
    $fields = match($resource) {
        'sports' => ['name' => ['Nama', 'text', 100, true], 'code' => ['Kode', 'text', 40, true], 'description' => ['Deskripsi', 'textarea', 10000, false]],
        'events' => ['name' => ['Nama', 'text', 180, true], 'slug' => ['Slug (opsional)', 'text', 191, false], 'description' => ['Deskripsi', 'textarea', 10000, false], 'organizer_name' => ['Penyelenggara', 'text', 180, false], 'location' => ['Lokasi', 'text', 255, false], 'timezone' => ['Zona waktu IANA (contoh: Asia/Jakarta)', 'text', 64, true], 'starts_on' => ['Tanggal mulai', 'date', null, true], 'ends_on' => ['Tanggal selesai', 'date', null, true], 'contact_name' => ['Nama kontak privat', 'text', 150, false], 'contact_email' => ['Email kontak privat', 'email', 191, false], 'contact_phone' => ['Telepon kontak privat', 'tel', 30, false], 'website_url' => ['Situs web (https:// atau http://)', 'url', 500, false]],
        'teams' => ['name' => ['Nama', 'text', 180, true], 'slug' => ['Slug (opsional)', 'text', 191, false], 'short_name' => ['Nama singkat', 'text', 40, false], 'organization_name' => ['Organisasi', 'text', 180, false], 'city' => ['Kota', 'text', 120, false], 'founded_year' => ['Tahun berdiri', 'number', null, false], 'manager_name' => ['Nama manajer privat', 'text', 150, false], 'contact_email' => ['Email kontak privat', 'email', 191, false], 'contact_phone' => ['Telepon kontak privat', 'tel', 30, false]],
        'players' => ['full_name' => ['Nama lengkap', 'text', 160, true], 'date_of_birth' => ['Tanggal lahir privat', 'date', null, false], 'nationality' => ['Kewarganegaraan', 'text', 100, false], 'external_reference' => ['Referensi eksternal privat', 'text', 100, false]],
    };
    $eventStatuses = ['draft' => 'Draft', 'published' => 'Dipublikasikan', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'archived' => 'Diarsipkan'];
    $eventTransitions = [
        'draft' => ['draft', 'published', 'archived'],
        'published' => ['published', 'draft', 'ongoing', 'archived'],
        'ongoing' => ['ongoing', 'completed', 'archived'],
        'completed' => ['completed', 'archived'],
        'archived' => ['archived'],
    ];
    if ($resource === 'sports') {
        $selects = ['scoring_model' => ['Model skor', ['goal_based' => 'Berbasis gol', 'set_based' => 'Berbasis set']], 'is_active' => ['Status', [1 => 'Aktif', 0 => 'Nonaktif']]];
    } elseif ($resource === 'events') {
        $allowedKeys = $model->exists ? ($eventTransitions[$model->status] ?? ['draft']) : ['draft', 'published'];
        $options = array_intersect_key($eventStatuses, array_flip($allowedKeys));
        if (! $model->exists || ($model->status !== 'archived' && ! auth()->user()->can('archive', $model))) {
            unset($options['archived']);
        }
        $selects = ['status' => ['Status', $options]];
    } else {
        $options = ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'archived' => 'Diarsipkan'];
        if (! $model->exists || ($model->status !== 'archived' && ! auth()->user()->can('archive', $model))) {
            unset($options['archived']);
        }
        $selects = ['status' => ['Status', $options]];
    }
    $identifierFields = ['code', 'slug', 'timezone', 'website_url', 'contact_email'];
    $hints = [
        'code' => 'Diawali huruf kecil, diikuti huruf kecil, angka, atau garis bawah. Contoh: sepak_bola.',
        'slug' => 'Kosongkan untuk dibuat otomatis dari nama. Huruf kecil, angka, dan tanda hubung. Contoh: piala-kota-2027.',
    ];
@endphp
<div class="mx-auto max-w-3xl space-y-6">
  <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar {{ \App\Http\Controllers\CoreMasterPageController::LABELS[$resource] }}" :href="route('internal.masters.index', $resource)" wire:navigate />

  <div>
    <p class="label">{{ \App\Http\Controllers\CoreMasterPageController::LABELS[$resource] }}</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
    <p class="mt-2 text-sm text-muted">Kolom bertanda <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span> harus diisi. Data privat hanya untuk pengelola berizin.</p>
  </div>

  @if($errors->any())
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-5">
      <h2 class="text-sm font-bold text-danger">Periksa isian berikut</h2>
      <ul class="mt-2 space-y-1 text-sm text-danger">
        @foreach($errors->messages() as $field => $messages)
          <li>
            <a class="inline-flex min-h-11 items-center gap-2 rounded-xl px-2 font-medium hover:bg-danger/10" href="#{{ $field }}">
              <x-ui.icon name="edit" /> {{ $messages[0] }}
            </a>
          </li>
        @endforeach
      </ul>
    </div>
  @endif

  <form
    method="POST"
    action="{{ $model->exists ? route('internal.masters.update', [$resource, $model->id]) : route('internal.masters.store', $resource) }}"
    @if($resource === 'events') enctype="multipart/form-data" @endif
    class="space-y-6 rounded-card border border-line bg-white p-6"
  >
    @csrf
    @if($model->exists) @method('PUT') @endif

    @foreach($fields as $field => [$label, $type, $max, $required])
      @php
          $value = $model->$field;
          if ($value instanceof \DateTimeInterface) { $value = $value->format('Y-m-d'); }
          $value = old($field, $value);
          $describedBy = [];
          if (isset($hints[$field])) { $describedBy[] = $field.'-hint'; }
          if ($errors->has($field)) { $describedBy[] = $field.'-error'; }
      @endphp
      <div>
        <label for="{{ $field }}" class="block text-sm font-semibold text-midnight">{{ $label }}@if($required) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>@endif</label>
        @if($type === 'textarea')
          <textarea id="{{ $field }}" name="{{ $field }}" rows="5" maxlength="{{ $max }}" class="mt-2 w-full rounded-xl border border-line bg-white p-3" @if($errors->has($field)) aria-invalid="true" aria-describedby="{{ $field }}-error" @endif>{{ $value }}</textarea>
        @else
          <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}" @required($required) @if($max) maxlength="{{ $max }}" @endif @if($field === 'founded_year') min="1901" max="{{ date('Y') }}" @endif @if($field === 'date_of_birth') max="{{ date('Y-m-d') }}" @endif @if($field === 'slug') pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="Otomatis dari nama jika kosong" @elseif($field === 'code') pattern="[a-z][a-z0-9_]*" @endif @if(in_array($field, $identifierFields, true)) autocorrect="off" autocapitalize="none" spellcheck="false" @endif @if($describedBy) aria-describedby="{{ implode(' ', $describedBy) }}" @endif @if($errors->has($field)) aria-invalid="true" @endif class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        @endif
        @if(isset($hints[$field]))<p id="{{ $field }}-hint" class="mt-1.5 text-xs text-muted">{{ $hints[$field] }}</p>@endif
        @error($field)<p id="{{ $field }}-error" class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>
    @endforeach

    @foreach($selects as $field => [$label, $options])
      <div>
        <label for="{{ $field }}" class="block text-sm font-semibold text-midnight">{{ $label }} <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <select id="{{ $field }}" name="{{ $field }}" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3" @if($field === 'status') aria-describedby="status-hint{{ $errors->has($field) ? ' status-error' : '' }}" @elseif($errors->has($field)) aria-describedby="{{ $field }}-error" @endif @if($errors->has($field)) aria-invalid="true" @endif>
          @foreach($options as $value => $text)
            <option value="{{ $value }}" @selected((string) old($field, $field === 'is_active' && $model->exists ? (int) $model->is_active : ($model->$field ?? array_key_first($options))) === (string) $value)>{{ $text }}</option>
          @endforeach
        </select>
        @if($field === 'status')
          <p id="status-hint" class="mt-1.5 text-xs text-muted">{{ $resource === 'events' ? 'Status mengikuti alur event. Waktu publikasi dikelola server. Untuk memulihkan event, pilih Lihat arsip event di daftar Event.' : ($model->exists ? 'Tim dan pemain yang diarsipkan tidak dapat dibuka kembali.' : 'Data baru dapat diaktifkan atau dinonaktifkan; pengarsipan dilakukan setelah data dibuat.') }}</p>
        @endif
        @error($field)<p id="{{ $field }}-error" class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>
    @endforeach

    @if($resource === 'events')
      <div class="space-y-3 rounded-xl border border-line bg-page p-5">
        <label for="poster" class="block text-sm font-semibold text-midnight">Poster / gambar event (opsional)</label>
        <p id="poster-hint" class="text-xs text-muted">Format JPG, PNG, atau WebP (maks. 4 MB, maks. 4096 × 4096 px). Ditampilkan pada kartu Event Unggulan di beranda dan daftar event publik.</p>
        @if($model->exists && $model->poster_path)
          <div class="flex flex-wrap items-center gap-4 pt-1">
            <img src="{{ route('internal.masters.events.poster', $model->id) }}" alt="Poster {{ $model->name }}" class="h-32 w-24 rounded-xl border border-line object-cover">
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-danger">
              <input type="checkbox" name="remove_poster" value="1" @checked(old('remove_poster')) class="size-4">
              Hapus poster saat ini
            </label>
          </div>
        @endif
        <input
          id="poster"
          name="poster"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          aria-describedby="poster-hint{{ $errors->has('poster') ? ' poster-error' : '' }}"
          @if($errors->has('poster')) aria-invalid="true" @endif
          class="block min-h-12 w-full rounded-xl border border-line bg-white p-3 text-sm"
        >
        @error('poster')<p id="poster-error" class="text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>
    @endif

    <div class="flex flex-wrap gap-3 pt-2">
      <x-ui.button type="submit">Simpan {{ \App\Http\Controllers\CoreMasterPageController::LABELS[$resource] }}</x-ui.button>
      @if($resource === 'events' && ! $model->exists && auth()->user()->hasPermission('competitions.create'))
        <x-ui.button type="submit" variant="secondary" name="add_competition" value="1">Simpan &amp; Tambah Kompetisi</x-ui.button>
      @endif
      <x-ui.button variant="secondary" href="{{ route('internal.masters.index', $resource) }}" wire:navigate>Batal</x-ui.button>
    </div>
  </form>
</div>
@endsection
