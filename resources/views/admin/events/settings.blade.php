@extends('layouts.admin')
@section('content')
<div class="mx-auto max-w-2xl space-y-6">
  <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar event" :href="route('internal.masters.index', 'events')" wire:navigate />

  <div>
    <p class="label">Konfigurasi Event</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $event->name }}</h1>
    <p class="mt-2 text-sm text-muted">Pengaturan khusus untuk event ini. Perubahan dicatat pada log audit.</p>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  <form enctype="multipart/form-data" method="POST" action="{{ route('internal.events.settings.update', $event) }}" class="space-y-5 rounded-card border border-line bg-white p-6">
    @csrf

    <div>
      <label for="public_tagline" class="block text-sm font-semibold text-midnight">Tagline publik event (opsional)</label>
      <input id="public_tagline" name="public_tagline" type="text" maxlength="200" value="{{ old('public_tagline', $settings['public_tagline'] ?? '') }}" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
      @error('public_tagline')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
      <label for="registration_notice" class="block text-sm font-semibold text-midnight">Catatan pendaftaran peserta (opsional)</label>
      <textarea id="registration_notice" name="registration_notice" rows="3" maxlength="1000" class="mt-2 w-full rounded-xl border border-line bg-white p-3">{{ old('registration_notice', $settings['registration_notice'] ?? '') }}</textarea>
      @error('registration_notice')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="default_match_duration_minutes" class="block text-sm font-semibold text-midnight">Durasi pertandingan default (menit) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <input id="default_match_duration_minutes" name="default_match_duration_minutes" type="number" min="10" max="240" required value="{{ old('default_match_duration_minutes', $settings['default_match_duration_minutes'] ?? 60) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        @error('default_match_duration_minutes')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      <div>
        <label for="max_roster_size" class="block text-sm font-semibold text-midnight">Batas maksimal daftar pemain <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
        <input id="max_roster_size" name="max_roster_size" type="number" min="1" max="60" required value="{{ old('max_roster_size', $settings['max_roster_size'] ?? 18) }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        @error('max_roster_size')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>
    </div>

    <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-midnight">
      <input type="checkbox" name="allow_live_polling" value="1" @checked(old('allow_live_polling', $settings['allow_live_polling'] ?? true)) class="size-5">
      Aktifkan pembaruan skor live publik untuk event ini
    </label>

    <fieldset id="logo-match-summary" class="min-w-0 space-y-4 border-t border-line pt-4">
      <legend class="text-sm font-semibold text-midnight">Logo PDF Match Summary</legend>
      <p class="text-sm text-muted">Kedua logo berlaku untuk semua pertandingan di {{ $event->name }}, termasuk PDF final yang diunduh ulang.</p>
      <p id="logo-help" class="text-sm text-muted">Unggah PNG atau JPG, maksimal 2 MB dan 2048 × 2048 piksel per logo. Kosongkan sisi yang tidak ingin diubah.</p>
      @foreach(['league' => 'kiri (liga)', 'sponsor' => 'kanan (sponsor)'] as $kind => $label)
        @php($key = 'match_summary_'.$kind.'_logo')
        <div>
          <label for="field-{{ $key }}" class="block text-sm font-semibold text-midnight">Logo {{ $label }}</label>
          <img src="{{ $logoPreviews[$kind] }}" alt="Logo {{ $label }} yang digunakan di PDF" class="mt-2 h-16 w-32 object-contain object-left">
          @if(empty($settings[$key]))
            <p class="mt-1 text-xs text-muted">Menggunakan logo bawaan.</p>
          @endif
          <input id="field-{{ $key }}" name="{{ $key }}" type="file" accept="image/png,image/jpeg" aria-describedby="logo-help {{ $key }}-error" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white p-3 text-sm">
          <p id="{{ $key }}-error" class="mt-1 text-xs font-semibold text-danger">@error($key){{ $message }}@enderror</p>
          @if(!empty($settings[$key]))
            <label class="flex min-h-11 items-center gap-3 text-sm text-midnight"><input type="checkbox" name="remove_{{ $kind }}_logo" value="1" class="size-5">Kembali ke logo {{ $label }} bawaan (unggahan baru didahulukan)</label>
          @endif
        </div>
      @endforeach
    </fieldset>

    <div class="pt-2">
      <x-ui.button type="submit">Simpan pengaturan</x-ui.button>
    </div>
  </form>
</div>
@endsection
