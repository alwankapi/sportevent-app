@props(['id', 'current' => null, 'live' => false, 'invalid' => false, 'hint' => null])
<div x-data="logoEditor" data-logo-editor @clear-logo="clear()" class="space-y-3" data-current="{{ $current }}">
  <input id="{{ $id }}" type="file" x-ref="picker" accept="image/jpeg,image/png,image/webp"
         @change="choose($event.target)" :disabled="uploading" aria-invalid="{{ $invalid ? 'true' : 'false' }}"
         aria-describedby="{{ $hint ?? $id.'-hint' }}{{ $invalid ? ' '.$id.'-error' : '' }}"
         class="block min-h-12 w-full min-w-0 rounded-xl border border-line bg-white p-2 text-xs file:mr-3 file:rounded-full file:border-0 file:bg-midnight file:px-4 file:py-2 file:font-semibold file:text-white">
  <input type="file" name="team_logo" hidden x-ref="output" @if($live) wire:model="team_logo" @endif
         x-on:livewire-upload-start="uploading = true" x-on:livewire-upload-finish="uploading = false"
         x-on:livewire-upload-error="uploadFailed()" x-on:livewire-upload-cancel="uploadFailed()">
  <div class="flex flex-wrap items-center gap-3">
    @unless($live)
      <img x-cloak x-show="preview" :src="preview || null" alt="Pratinjau logo baru" class="size-16 object-contain">
      <x-ui.button variant="secondary" x-cloak x-show="preview" @click="clear()">Batalkan perubahan logo</x-ui.button>
    @endunless
    <x-ui.button variant="secondary" x-cloak x-show="preview || $root.dataset.current" x-bind:disabled="uploading" @click="edit()">Edit logo</x-ui.button>
  </div>
  <p x-cloak x-show="error && !editing" x-text="error" role="alert" class="text-sm text-danger"></p>
  <dialog wire:ignore x-ref="dialog" aria-labelledby="{{ $id }}-title" @close="dispose()" @keydown.escape.stop="" @keydown.enter.stop=""
          class="m-auto max-h-[94dvh] w-[calc(100%-1.5rem)] max-w-xl overflow-y-auto rounded-card bg-white p-4 text-midnight backdrop:bg-midnight/70 sm:p-6">
    <h2 id="{{ $id }}-title" class="text-lg font-semibold">Sesuaikan logo tim</h2>
    <p class="mt-1 text-sm text-muted">Geser gambar atau gunakan tombol panah. Area di luar bingkai akan dipotong.</p>
    <div class="my-4 flex flex-wrap items-center justify-center gap-4">
      <div tabindex="0" role="group" aria-label="Posisi logo, gunakan tombol panah" @keydown="move($event)"
           class="aspect-square w-full max-w-[min(20rem,45dvh)] overflow-hidden bg-page outline-offset-2">
        <img x-ref="image" alt="Logo yang disesuaikan" class="block max-w-full">
      </div>
      <div class="text-center text-xs text-muted">
        <div class="relative mx-auto mb-2 size-32 border border-line bg-white">
          <svg aria-hidden="true" class="absolute inset-0 size-full text-line" xmlns="http://www.w3.org/2000/svg">
            <defs><pattern id="{{ $id }}-grid" width="16" height="16" patternUnits="userSpaceOnUse">
              <path fill="currentColor" d="M0 0h8v8H0zM8 8h8v8H8z" />
            </pattern></defs>
            <rect width="100%" height="100%" fill="url(#{{ $id }}-grid)" />
          </svg>
          <canvas x-ref="sample" width="512" height="512" class="relative size-full" aria-label="Pratinjau logo tim"></canvas>
        </div>
        <span x-text="before ? 'Sebelum' : 'Hasil'"></span> · 512 × 512 px
      </div>
    </div>
    <fieldset :disabled="!ready || saving" class="space-y-3">
      <label class="flex min-h-11 items-center gap-3 text-sm font-semibold">Zoom
        <input type="range" min="10" max="500" :value="zoom" @input="scale($event.target.value)" class="min-w-0 flex-1 accent-midnight">
        <span class="num w-12 text-right" x-text="zoom + '%'"></span>
      </label>
      <div class="flex flex-wrap gap-2">
        <x-ui.button variant="secondary" @click="rotate(-90)">Putar kiri</x-ui.button>
        <x-ui.button variant="secondary" @click="rotate(90)">Putar kanan</x-ui.button>
        <x-ui.button variant="secondary" @click="fit()">Muat seluruh logo</x-ui.button>
        <x-ui.button variant="secondary" @click="reset()">Reset</x-ui.button>
      </div>
      <div class="space-y-2 border-t border-line pt-3">
        <p class="text-xs text-muted">Untuk latar polos yang menyentuh tepi. Pola kotak menandai area transparan.</p>
        <div class="flex flex-wrap items-center gap-3">
          <x-ui.button variant="secondary" @click="remove(true)">Hapus latar otomatis</x-ui.button>
          <label class="flex items-center gap-2 text-sm font-semibold">
            Pilih warna latar
            <input type="color" x-ref="pickerColor" x-effect="if (color) $el.value = color" @input="color = $el.value; remove()" class="size-11 cursor-pointer">
          </label>
          <x-ui.button variant="secondary" @click="color = $refs.pickerColor.value; remove()">Gunakan warna</x-ui.button>
        </div>
        <div x-show="removing">
          <label class="flex min-h-11 items-center gap-3 text-sm font-semibold">Toleransi
            <input type="range" min="0" max="100" :value="tolerance" @input="tolerance = Number($event.target.value); remove()" class="min-w-0 flex-1 accent-midnight">
            <span class="num w-12 text-right" x-text="tolerance + '%'"></span>
          </label>
          <div class="flex flex-wrap gap-2">
            <x-ui.button variant="secondary" @click="before = !before; renderPreview()">
              <span x-text="before ? 'Lihat hasil' : 'Lihat sebelum'"></span>
            </x-ui.button>
            <x-ui.button variant="secondary" @click="restore()">Pulihkan latar</x-ui.button>
          </div>
        </div>
        <p role="status" class="text-sm text-muted" x-show="notice" x-text="notice"></p>
      </div>
    </fieldset>
    <p role="status" class="mt-2 text-sm text-muted" x-show="!ready && !error">Memuat gambar…</p>
    <p role="alert" class="mt-2 text-sm text-danger" x-show="error" x-text="error"></p>
    <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
      <x-ui.button variant="secondary" class="mr-auto" @click="$refs.picker.click()" x-bind:disabled="saving">Ganti gambar</x-ui.button>
      <x-ui.button variant="secondary" @click="$refs.dialog.close()">Batal</x-ui.button>
      <x-ui.button @click="apply()" x-bind:disabled="!ready || saving">Terapkan</x-ui.button>
    </div>
  </dialog>
</div>
