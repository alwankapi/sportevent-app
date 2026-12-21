@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  @php($event = $submission->competition->event)
  @php($timezone = $event->timezone ?: 'Asia/Jakarta')
  <x-ui.button variant="secondary" :href="route('internal.registration-submissions.index', request()->only(['q', 'competition_id', 'status', 'page']))" wire:navigate>
    <x-ui.icon name="arrow-left" /> Pendaftaran Tim
  </x-ui.button>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif
  <x-form.validation-summary />

  <section class="space-y-5 rounded-card border border-line bg-white p-4 wrap-anywhere sm:p-6" aria-labelledby="team-heading">
    <div class="flex flex-wrap items-center gap-4 border-b border-line-subtle pb-5">
      <x-match.team-logo :size="72" :centered="false" aria-hidden="true"
        :team="['name' => $submission->team_name, 'logo' => $submission->logo_path ? route('internal.registration-submissions.logo', $submission) : null]" />
      <div class="min-w-0 grow basis-36">
        <h1 id="team-heading" class="display text-4xl sm:text-5xl">{{ $submission->team_name }}</h1>
        <p class="mt-2 text-sm text-muted">{{ $submission->competition->name }} · {{ $event->name }}</p>
      </div>
      <span @class([
        'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
        'bg-lime text-midnight' => $submission->status === 'pending',
        'bg-success/10 text-success' => $submission->status === 'approved',
        'bg-danger/10 text-danger' => $submission->status === 'rejected',
      ])>
        {{ $statuses[$submission->status] ?? $submission->status }}
      </span>
    </div>

    <div class="grid gap-5 text-sm sm:grid-cols-2">
      @foreach([
        'Informasi tim' => [
          'Organisasi' => $submission->organization_name,
          'Kota' => $submission->city,
          'Kode referensi' => $submission->reference_code,
        ],
        'Kontak privat' => [
          'Nama' => $submission->contact_name,
          'Telepon' => $submission->contact_phone,
          'Email' => $submission->contact_email,
        ],
      ] as $heading => $fields)
        <div>
          <h2 class="label mb-2">{{ $heading }}</h2>
          <dl class="num grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
            @foreach($fields as $label => $value)
              <dt class="text-muted">{{ $label }}</dt>
              <dd class="font-medium">{{ $value ?: '—' }}</dd>
            @endforeach
          </dl>
        </div>
      @endforeach
    </div>
    <dl class="num grid gap-4 border-t border-line-subtle pt-4 text-sm sm:grid-cols-2">
      <div><dt class="label">Diajukan</dt><dd class="mt-1">{{ $submission->submitted_at?->timezone($timezone)->format('d/m/Y H:i T') }}</dd></div>
      <div><dt class="label">Persetujuan privasi</dt><dd class="mt-1">{{ $submission->privacy_notice_version }} · {{ $submission->privacy_accepted_at?->timezone($timezone)->format('d/m/Y H:i T') }}</dd></div>
      @if($submission->reviewed_at)
        <div><dt class="label">Ditinjau</dt><dd class="mt-1">{{ $submission->reviewed_at->timezone($timezone)->format('d/m/Y H:i T') }}</dd></div>
      @endif
      @if($submission->approvedTeamCompetition)
        <div><dt class="label">Tim peserta resmi</dt><dd class="mt-1 font-semibold text-midnight">{{ $submission->approvedTeamCompetition->team->name }}</dd></div>
      @endif
      @if($submission->review_reason)
        <div class="sm:col-span-2"><dt class="label">Alasan keputusan</dt><dd class="mt-1 whitespace-pre-line text-midnight">{{ $submission->review_reason }}</dd></div>
      @endif
    </dl>
  </section>

  <section class="rounded-card border border-line bg-white p-4 sm:p-6" aria-labelledby="players-heading"
           x-data="{ documentUrl: null, documentTitle: '', loading: false, failed: false }"
           @preview-document="documentTitle = $event.detail.title; loading = true; failed = false; documentUrl = $event.detail.url; $refs.documentDialog.showModal()">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="players-heading" class="display text-3xl">Daftar pemain</h2>
      <span class="num rounded-full bg-page px-4 py-2 text-sm font-semibold text-midnight">{{ $submission->players->count() }} pemain</span>
    </div>
    <p class="mt-3 text-sm text-muted">Foto dan identitas bersifat privat. Buka dokumen untuk memeriksa detail sebelum menyetujui pengajuan.</p>
    @if($submission->players->isEmpty())
      <div class="mt-4">
        <x-ui.empty-state title="Belum ada pemain" text="Belum ada pemain dalam pengajuan ini." />
      </div>
    @else
      <ul class="mt-5 grid gap-3 xl:grid-cols-2" aria-label="Daftar pemain pengajuan">
        @foreach($submission->players as $player)
          <li class="grid grid-cols-[auto_1fr] items-center gap-3 rounded-card border border-line p-3 sm:p-4">
            <div class="w-16 sm:row-span-2 sm:w-24">
              @if($player->photo_path)
                <img src="{{ route('internal.registration-submissions.players.document', [$submission, $player, 'photo']) }}"
                     alt="Pas foto {{ $player->full_name }}" width="240" height="320" loading="lazy" decoding="async"
                     class="aspect-3/4 w-full rounded-xl border border-line object-cover">
              @else
                <div class="flex aspect-3/4 items-center justify-center rounded-xl border border-dashed border-line bg-page text-center text-xs text-muted">
                  Pas foto belum tersedia
                </div>
              @endif
            </div>
            <div class="min-w-0 wrap-anywhere">
              <h3 class="text-base font-semibold">{{ $player->full_name }}</h3>
              <p class="mt-1 text-sm text-muted"><span class="num font-semibold text-midnight"><span class="sr-only">Nomor punggung </span>#{{ $player->jersey_number }}</span> · {{ $player->position }}</p>
              <p class="num mt-1 text-sm"><span class="text-muted">NIK</span> {{ $player->nik ?: 'Belum tersedia' }}</p>
            </div>
            <div class="col-span-2 flex flex-wrap gap-2 sm:col-span-1">
                @if($player->photo_path)
                  <x-ui.button variant="secondary" aria-haspopup="dialog" aria-controls="player-document-dialog"
                               data-document-url="{{ route('internal.registration-submissions.players.document', [$submission, $player, 'photo']) }}"
                               data-document-title="Pas foto {{ $player->full_name }}"
                               @click="$dispatch('preview-document', { url: $el.dataset.documentUrl, title: $el.dataset.documentTitle })"
                               :aria-label="'Buka pas foto '.$player->full_name">Buka pas foto</x-ui.button>
                @endif
                @if($player->ktp_path)
                  <x-ui.button variant="secondary" aria-haspopup="dialog" aria-controls="player-document-dialog"
                               data-document-url="{{ route('internal.registration-submissions.players.document', [$submission, $player, 'ktp']) }}"
                               data-document-title="Foto KTP {{ $player->full_name }}"
                               @click="$dispatch('preview-document', { url: $el.dataset.documentUrl, title: $el.dataset.documentTitle })"
                               :aria-label="'Periksa KTP '.$player->full_name">Periksa KTP</x-ui.button>
                @else
                  <p class="flex min-h-12 items-center text-sm text-muted">Foto KTP belum tersedia</p>
                @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif

    <dialog id="player-document-dialog" x-ref="documentDialog" aria-labelledby="player-document-title"
            class="m-auto max-h-[90dvh] w-full max-w-4xl overflow-y-auto rounded-card border border-line bg-white p-0 text-midnight backdrop:bg-midnight/70"
            @click="if ($event.target === $el) { const rect = $el.getBoundingClientRect(); if ($event.clientX < rect.left || $event.clientX > rect.right || $event.clientY < rect.top || $event.clientY > rect.bottom) $el.close(); }"
            x-on:close="documentUrl = null; loading = false; failed = false">
      <div class="flex items-start justify-between gap-4 border-b border-line p-5">
        <div class="min-w-0">
          <p class="label">Dokumen privat</p>
          <h3 id="player-document-title" class="mt-1 text-lg font-semibold wrap-anywhere" x-text="documentTitle"></h3>
        </div>
        <x-ui.button variant="secondary" autofocus @click="$refs.documentDialog.close()">Tutup</x-ui.button>
      </div>
      <div class="bg-page p-4 sm:p-6" :aria-busy="loading">
        <p x-cloak x-show="loading" role="status" class="py-8 text-center text-sm text-muted">Memuat dokumen…</p>
        <div x-cloak x-show="failed" role="alert" class="space-y-4 py-8 text-center">
          <p class="text-sm text-danger">Dokumen gagal dimuat. Periksa koneksi atau izin akses Anda.</p>
          <x-ui.button variant="secondary" @click="const url = documentUrl; documentUrl = null; failed = false; loading = true; $nextTick(() => documentUrl = url)">Coba lagi</x-ui.button>
        </div>
        <template x-if="documentUrl">
          <img :src="documentUrl" :alt="documentTitle" x-show="!loading && !failed"
               x-on:load="loading = false" x-on:error="loading = false; failed = true"
               class="mx-auto max-h-[70dvh] max-w-full rounded-xl object-contain">
        </template>
      </div>
    </dialog>
  </section>

  @if($submission->status === 'pending' && $canReview)
    <form method="POST" aria-labelledby="review-heading" class="space-y-4 rounded-card border border-line bg-white p-4 sm:p-6"
          x-data="{ saving: false }" @submit="saving = true" @pageshow.window="saving = false">
      @csrf
      <div>
        <h2 id="review-heading" class="display text-3xl">Keputusan pengajuan</h2>
        <p class="mt-2 text-sm text-muted">Jika disetujui, tim dan pemain akan terdaftar sebagai peserta resmi.</p>
      </div>
      <x-form.field id="field-review_reason" name="review_reason" label="Alasan keputusan"
                    hint="Wajib untuk penolakan, opsional untuk persetujuan. Jika diisi, gunakan 3–2000 karakter.">
        <textarea id="field-review_reason" name="review_reason" rows="3" minlength="3" maxlength="2000" x-ref="reason"
                  aria-describedby="field-review_reason-hint{{ $errors->has('review_reason') ? ' field-review_reason-error' : '' }}"
                  @if($errors->has('review_reason')) aria-invalid="true" @endif
                  class="block w-full rounded-xl border border-line p-3 aria-[invalid=true]:border-danger">{{ old('review_reason') }}</textarea>
      </x-form.field>
      <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
        <button type="submit" formaction="{{ route('internal.registration-submissions.reject', $submission) }}"
                @click="$refs.reason.required = true" :disabled="saving"
                class="min-h-11 rounded-full border border-danger px-5 text-sm font-semibold text-danger hover:bg-danger/10">Tolak pengajuan</button>
        <x-ui.button type="submit" :formaction="route('internal.registration-submissions.approve', $submission)"
                     @click="$refs.reason.required = false" x-bind:disabled="saving">Setujui pengajuan</x-ui.button>
      </div>
      <p x-cloak x-show="saving" role="status" class="text-sm text-muted">Menyimpan keputusan…</p>
    </form>
  @endif
</div>
@endsection
