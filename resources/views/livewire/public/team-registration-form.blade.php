@php
  [$min, $max] = $this->limits();
  $c = $competition;
@endphp
<div class="mx-auto max-w-3xl px-5 py-12">
  <nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium text-muted">
    <a class="text-midnight underline hover:text-lime-hover" href="{{ route('public.home') }}">Beranda</a>
    <span class="mx-2 text-line">/</span>
    <span class="text-midnight">Pendaftaran</span>
  </nav>

  <p class="label">Pendaftaran tim</p>
  <h1 class="display mt-2 text-5xl text-midnight sm:text-6xl">{{ $c->name }}</h1>
  @if ($c->event || $c->sport)
    <p class="mt-2 text-sm font-medium text-muted">
      {{ $c->event?->name }}@if ($c->event && $c->sport) · @endif{{ $c->sport?->name }}
    </p>
  @endif
  @if ($c->registration_closes_at)
    <p class="num mt-2 text-sm text-muted">Dibuka sampai {{ $c->registration_closes_at->timezone('Asia/Jakarta')->translatedFormat('l, j F Y · H.i') }} WIB</p>
  @endif

  @if ($submitted)
    {{-- SUKSES: bukan peserta resmi. Tanpa tautan edit, tanpa cek status via nomor telepon. --}}
    <section class="on-dark motion-card-enter mt-8 rounded-[28px] bg-midnight p-8 text-white" role="status">
      <span class="inline-flex rounded-full bg-lime px-3 py-1 text-xs font-bold text-midnight">Menunggu review</span>
      <h2 class="display mt-4 text-4xl">Pengajuan diterima</h2>
      <p class="mt-3 text-on-dark-muted">Tim Anda <strong class="text-white">belum menjadi peserta resmi</strong>. Admin penyelenggara akan memeriksa pengajuan ini lebih dulu.</p>
      <p class="mt-5 text-sm text-on-dark-muted">Kode referensi (simpan untuk menghubungi penyelenggara)</p>
      <p class="display num mt-1 text-3xl text-lime">{{ $reference }}</p>
      <p class="mt-5 text-sm text-on-dark-muted">Perlu mengoreksi data? Hubungi penyelenggara
        @if ($c->event?->contact_email)di <strong class="text-white">{{ $c->event->contact_email }}</strong>@else melalui kanal kontak event @endif
        dengan menyebut kode referensi. Koreksi dilakukan admin setelah verifikasi kontak.</p>
      <x-ui.button class="mt-6" href="{{ route('public.home') }}">Kembali ke beranda</x-ui.button>
    </section>

  @elseif (! $this->isOpen())
    <x-ui.empty-state class="mt-8" title="Pendaftaran sedang tidak dibuka"
      text="{{ $c->registration_opens_at?->isFuture() ? 'Dibuka mulai '.$c->registration_opens_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H.i').' WIB.' : 'Periode pendaftaran kompetisi ini sudah berakhir atau belum dibuka.' }}">
      <x-ui.button variant="secondary" href="{{ route('public.event') }}">Lihat event lain</x-ui.button>
    </x-ui.empty-state>

  @else
    <form wire:submit="submit" class="mt-8 space-y-8" novalidate>
      <x-form.validation-summary />

      {{-- Honeypot: disembunyikan dari pengguna dan screen reader --}}
      <div class="absolute -left-[9999px]" aria-hidden="true">
        <label>Jangan diisi <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
      </div>

      <fieldset class="space-y-4 rounded-card bg-white p-6">
        <legend class="display float-left mb-2 w-full text-2xl text-midnight">1 · Identitas tim</legend>

        <x-form.field id="field-team_logo" name="team_logo" label="Logo tim" class="clear-both" hint="Opsional. JPG, PNG, atau WebP maksimal 2 MB (4096 × 4096 px).">
          <div class="space-y-3">
            <input id="field-team_logo" name="team_logo" type="file" wire:model="team_logo"
                   accept="image/jpeg,image/png,image/webp"
                   aria-invalid="{{ $errors->has('team_logo') ? 'true' : 'false' }}"
                   aria-describedby="field-team_logo-hint{{ $errors->has('team_logo') ? ' field-team_logo-error' : '' }}"
                   class="block min-h-12 w-full rounded-xl border border-line bg-white px-4 py-2.5 text-sm text-midnight file:mr-4 file:rounded-full file:border-0 file:bg-line-subtle file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-midnight hover:file:bg-lime aria-[invalid=true]:border-danger aria-[invalid=true]:bg-danger/5">
            <div wire:loading wire:target="team_logo" class="text-xs font-medium text-muted" role="status">Mengunggah pratinjau logo…</div>
            @if ($team_logo)
              <div class="flex items-center gap-4 rounded-xl border border-line-subtle bg-page p-3">
                @if (method_exists($team_logo, 'isPreviewable') && $team_logo->isPreviewable())
                  <img src="{{ $team_logo->temporaryUrl() }}" alt="Pratinjau logo tim" width="56" height="56" class="size-14 rounded-lg object-contain bg-white p-1 border border-line-subtle">
                @endif
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-medium text-midnight">{{ $team_logo->getClientOriginalName() }}</p>
                  <button type="button" wire:click="removeLogo" class="mt-1 text-xs font-semibold text-danger underline">Hapus pilihan logo</button>
                </div>
              </div>
            @endif
          </div>
        </x-form.field>

        <x-form.field id="field-team_name" name="team_name" label="Nama tim" required>
          <x-form.input id="field-team_name" name="team_name" wire:model.blur="team_name" autocomplete="organization" required maxlength="160" />
        </x-form.field>

        <div class="grid gap-4 sm:grid-cols-2">
          <x-form.field id="field-organization_name" name="organization_name" label="Organisasi / klub" hint="Opsional. Sekolah, kampus, atau komunitas.">
            <x-form.input id="field-organization_name" name="organization_name" wire:model.blur="organization_name" has-hint maxlength="180" />
          </x-form.field>
          <x-form.field id="field-city" name="city" label="Kota / asal tim" hint="Opsional.">
            <x-form.input id="field-city" name="city" wire:model.blur="city" has-hint autocomplete="address-level2" maxlength="120" />
          </x-form.field>
        </div>
      </fieldset>

      <fieldset class="space-y-4 rounded-card bg-white p-6">
        <legend class="display float-left mb-2 w-full text-2xl text-midnight">2 · Penanggung jawab</legend>
        <p class="clear-both rounded-xl bg-line-subtle p-3 text-sm text-midnight">Kontak ini <strong>privat</strong>: hanya dilihat admin penyelenggara, tidak tampil di halaman publik maupun PDF DSP.</p>

        <x-form.field id="field-contact_name" name="contact_name" label="Nama penanggung jawab" required>
          <x-form.input id="field-contact_name" name="contact_name" wire:model.blur="contact_name" autocomplete="name" required maxlength="150" />
        </x-form.field>

        <div class="grid gap-4 sm:grid-cols-2">
          <x-form.field id="field-contact_phone" name="contact_phone" label="Nomor kontak (WhatsApp/seluler)" hint="Contoh: 081234567890" required>
            <x-form.input id="field-contact_phone" name="contact_phone" type="tel" inputmode="tel" has-hint wire:model.blur="contact_phone" autocomplete="tel" required />
          </x-form.field>
          <x-form.field id="field-contact_email" name="contact_email" label="Email kontak" hint="Opsional.">
            <x-form.input id="field-contact_email" name="contact_email" type="email" has-hint wire:model.blur="contact_email" autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" maxlength="191" />
          </x-form.field>
        </div>
      </fieldset>

      <fieldset class="space-y-4 rounded-card bg-white p-6">
        <legend class="display float-left mb-2 w-full text-2xl text-midnight">3 · Daftar pemain awal</legend>
        <p class="num clear-both text-sm text-muted" aria-live="polite">{{ count($players) }} pemain · minimal {{ $min }}, maksimal {{ $max }}. Nomor punggung tidak boleh sama.</p>
        @error('players')<p class="text-sm font-medium text-danger" id="field-players">{{ $message }}</p>@enderror

        @foreach ($players as $i => $player)
          <div wire:key="player-{{ $player['key'] ?? $i }}" class="motion-card-enter grid gap-3 rounded-xl border border-line-subtle p-4 transition-colors duration-150 hover:border-line sm:grid-cols-[1fr_96px_1fr_1fr_auto] sm:items-end">
            <x-form.field id="field-players-{{ $i }}-full_name" name="players.{{ $i }}.full_name" label="Nama pemain {{ $i + 1 }}" required>
              <x-form.input id="field-players-{{ $i }}-full_name" name="players.{{ $i }}.full_name" wire:model.blur="players.{{ $i }}.full_name" required maxlength="160" />
            </x-form.field>
            <x-form.field id="field-players-{{ $i }}-jersey_number" name="players.{{ $i }}.jersey_number" label="No." required>
              <x-form.input id="field-players-{{ $i }}-jersey_number" name="players.{{ $i }}.jersey_number" type="number" inputmode="numeric" min="0" max="99" wire:model.blur="players.{{ $i }}.jersey_number" class="num" required />
            </x-form.field>
            <x-form.field id="field-players-{{ $i }}-position" name="players.{{ $i }}.position" label="Posisi" required>
              <select id="field-players-{{ $i }}-position" name="players.{{ $i }}.position" wire:model.blur="players.{{ $i }}.position"
                      required
                      aria-invalid="{{ $errors->has("players.{$i}.position") ? 'true' : 'false' }}"
                      @error("players.{$i}.position") aria-describedby="field-players-{{ $i }}-position-error" @enderror
                      class="min-h-12 w-full rounded-xl border border-line bg-white px-3 text-base text-midnight aria-[invalid=true]:border-danger aria-[invalid=true]:bg-danger/5">
                <option value="">Pilih…</option>
                @foreach ($this->positions() as $pos)<option value="{{ $pos }}">{{ $pos }}</option>@endforeach
              </select>
            </x-form.field>
            <x-form.field id="field-players-{{ $i }}-is_starter" name="players.{{ $i }}.is_starter" label="Status pemain" required>
              <select id="field-players-{{ $i }}-is_starter" name="players.{{ $i }}.is_starter" wire:model.blur.boolean="players.{{ $i }}.is_starter"
                      required
                      aria-invalid="{{ $errors->has("players.{$i}.is_starter") ? 'true' : 'false' }}"
                      @error("players.{$i}.is_starter") aria-describedby="field-players-{{ $i }}-is_starter-error" @enderror
                      class="min-h-12 w-full rounded-xl border border-line bg-white px-3 text-base text-midnight aria-[invalid=true]:border-danger aria-[invalid=true]:bg-danger/5">
                <option value="1">Inti</option>
                <option value="0">Cadangan</option>
              </select>
            </x-form.field>
            <button type="button" wire:click="removePlayer({{ $i }})" @disabled(count($players) === 1)
                    aria-label="Hapus pemain {{ $i + 1 }}"
                    class="min-h-12 min-w-12 rounded-full border border-line text-lg text-midnight transition hover:border-midnight disabled:opacity-40">✕</button>
            <div class="grid gap-4 sm:col-span-5 sm:grid-cols-2">
              <x-form.field id="field-players-{{ $i }}-nik" name="players.{{ $i }}.nik" label="NIK pemain {{ $i + 1 }}" hint="Wajib 16 digit angka. Disimpan terenkripsi dan tidak ditampilkan publik." required class="sm:col-span-2">
                <x-form.input id="field-players-{{ $i }}-nik" name="players.{{ $i }}.nik" wire:model.blur="players.{{ $i }}.nik" inputmode="numeric" autocomplete="off" minlength="16" maxlength="16" pattern="[0-9]{16}" has-hint required />
              </x-form.field>
              @foreach (['photo' => 'Pas foto', 'ktp' => 'Foto KTP'] as $document => $label)
                <x-form.field id="field-players-{{ $i }}-{{ $document }}" name="players.{{ $i }}.{{ $document }}" label="{{ $label }} pemain {{ $i + 1 }}" hint="JPG, PNG, atau WebP, maksimal 2 MB dan 4096 × 4096 px. Hanya admin berwenang dapat mengakses." required>
                  <input id="field-players-{{ $i }}-{{ $document }}" name="players.{{ $i }}.{{ $document }}" type="file" wire:model="players.{{ $i }}.{{ $document }}" accept="image/jpeg,image/png,image/webp" required
                         aria-invalid="{{ $errors->has('players.'.$i.'.'.$document) ? 'true' : 'false' }}"
                         aria-describedby="field-players-{{ $i }}-{{ $document }}-hint{{ $errors->has('players.'.$i.'.'.$document) ? ' field-players-'.$i.'-'.$document.'-error' : '' }}"
                         class="block min-h-12 w-full rounded-xl border border-line bg-white px-3 py-2 text-sm text-midnight file:mr-3 file:rounded-full file:border-0 file:bg-line-subtle file:px-3 file:py-2 file:text-midnight aria-[invalid=true]:border-danger">
                  <p wire:loading wire:target="players.{{ $i }}.{{ $document }}" class="mt-2 text-sm text-muted" role="status">Mengunggah {{ strtolower($label) }}…</p>
                  @if (isset($player[$document]) && $player[$document] instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                    <p class="mt-2 break-words text-sm text-success" role="status">File dipilih: {{ $player[$document]->getClientOriginalName() }}</p>
                  @endif
                </x-form.field>
              @endforeach
            </div>
          </div>
        @endforeach

        <x-ui.button variant="secondary" wire:click="addPlayer" :disabled="count($players) >= $max">+ Tambah pemain</x-ui.button>
      </fieldset>

      <div class="space-y-4 rounded-card bg-white p-6">
        <label for="field-consent" class="flex items-start gap-3 text-sm text-midnight">
          <input id="field-consent" name="consent" type="checkbox" wire:model="consent" required
                 class="mt-0.5 size-5 shrink-0 accent-midnight"
                 aria-invalid="{{ ($errors->has('consent') || $errors->has('privacy_accepted')) ? 'true' : 'false' }}"
                 @if($errors->has('consent') || $errors->has('privacy_accepted')) aria-describedby="field-consent-error" @endif>
          <span>Saya menyetujui <a href="{{ route('public.privacy') }}" class="font-semibold underline hover:text-lime-hover">pemberitahuan privasi</a>
            dan menyatakan data yang saya kirim benar. Pengajuan ini akan ditinjau admin sebelum tim menjadi peserta resmi.</span>
        </label>
        @error('consent')<p id="field-consent-error" class="text-sm font-medium text-danger">{{ $message }}</p>@enderror
        @error('privacy_accepted')<p id="field-consent-error" class="text-sm font-medium text-danger">{{ $message }}</p>@enderror

        @if ($retryAfter)
          <p class="num rounded-xl bg-line-subtle p-3 text-sm text-midnight" role="status">Pengiriman dibatasi sementara. Coba lagi sekitar {{ ceil($retryAfter / 60) }} menit lagi. Data Anda tetap di formulir.</p>
        @endif

        <x-ui.button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit,team_logo,players">
          <span wire:loading.remove wire:target="submit">Kirim pengajuan</span>
          <span wire:loading wire:target="submit">Mengirim…</span>
        </x-ui.button>
      </div>
    </form>
  @endif
</div>
