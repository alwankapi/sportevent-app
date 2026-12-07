@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="{{ route('internal.registration-submissions.index') }}">← Kembali ke pengajuan pendaftaran</a>

  <div>
    <p class="label">{{ $submission->competition->event->name }} · {{ $submission->competition->name }}</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif
  @if($errors->any())
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
  @endif

  <section class="rounded-card border border-line bg-white p-6" aria-labelledby="team-heading">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div>
        <p class="label">Identitas Pengajuan</p>
        <h2 id="team-heading" class="mt-1 text-xl font-semibold text-midnight">{{ $submission->team_name }}</h2>
      </div>
      @php($statusLabel = ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status)
      <span @class([
        'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
        'bg-lime text-midnight' => $submission->status === 'pending',
        'bg-success/10 text-success' => $submission->status === 'approved',
        'bg-danger/10 text-danger' => $submission->status === 'rejected',
      ])>
        {{ $statusLabel }}
      </span>
    </div>

    @if($submission->logo_path)
      <img src="{{ route('internal.registration-submissions.logo', $submission) }}" alt="Logo {{ $submission->team_name }}" width="128" height="128" class="mt-4 size-28 rounded-xl border border-line object-contain p-2">
    @endif

    <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2 break-words">
      @if($submission->reference_code)
        <div><dt class="label">Kode referensi</dt><dd class="num mt-1 font-mono font-semibold text-midnight">{{ $submission->reference_code }}</dd></div>
      @endif
      <div><dt class="label">Organisasi</dt><dd class="mt-1 text-midnight">{{ $submission->organization_name ?: '—' }}</dd></div>
      <div><dt class="label">Kota</dt><dd class="mt-1 text-midnight">{{ $submission->city ?: '—' }}</dd></div>
      <div><dt class="label">Nama kontak privat</dt><dd class="mt-1 font-medium text-midnight">{{ $submission->contact_name }}</dd></div>
      <div><dt class="label">Telepon kontak privat</dt><dd class="num mt-1 font-medium text-midnight">{{ $submission->contact_phone }}</dd></div>
      <div><dt class="label">Email kontak privat</dt><dd class="mt-1 text-midnight">{{ $submission->contact_email ?: '—' }}</dd></div>
      <div><dt class="label">Diajukan</dt><dd class="num mt-1 text-midnight">{{ $submission->submitted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</dd></div>
      <div><dt class="label">Persetujuan privasi</dt><dd class="num mt-1 text-midnight">{{ $submission->privacy_notice_version }} · {{ $submission->privacy_accepted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</dd></div>
      @if($submission->reviewed_at)
        <div><dt class="label">Ditinjau</dt><dd class="num mt-1 text-midnight">{{ $submission->reviewed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</dd></div>
      @endif
      @if($submission->approvedTeamCompetition)
        <div><dt class="label">Tim peserta resmi</dt><dd class="mt-1 font-semibold text-midnight">{{ $submission->approvedTeamCompetition->team->name }}</dd></div>
      @endif
      @if($submission->review_reason)
        <div class="sm:col-span-2"><dt class="label">Alasan keputusan</dt><dd class="mt-1 whitespace-pre-line text-midnight">{{ $submission->review_reason }}</dd></div>
      @endif
    </dl>
  </section>

  <section class="rounded-card border border-line bg-white p-6" aria-labelledby="players-heading"
           x-data="{ documentUrl: null, documentTitle: '', loading: false, failed: false }"
           @preview-document="documentTitle = $event.detail.title; loading = true; failed = false; documentUrl = $event.detail.url; $refs.documentDialog.showModal()">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <p class="label">Roster pengajuan</p>
        <h2 id="players-heading" class="display mt-1 text-3xl text-midnight">Daftar pemain</h2>
      </div>
      <span class="num rounded-full bg-page px-4 py-2 text-sm font-semibold text-midnight">{{ $submission->players->count() }} pemain</span>
    </div>
    <p class="mt-3 text-sm text-muted">Foto dan identitas bersifat privat. Buka dokumen untuk memeriksa detail sebelum menyetujui pengajuan.</p>
    @if($submission->players->isEmpty())
      <div class="mt-4">
        <x-ui.empty-state title="Belum ada pemain" text="Belum ada pemain dalam pengajuan ini." />
      </div>
    @else
      <ul class="mt-6 grid gap-4 xl:grid-cols-2" aria-label="Daftar pemain pengajuan">
        @foreach($submission->players as $player)
          <li class="flex flex-col overflow-hidden rounded-card border border-line sm:flex-row">
            <div class="relative flex shrink-0 items-center justify-center bg-page p-4 sm:w-40">
              @if($player->photo_path)
                <img src="{{ route('internal.registration-submissions.players.document', [$submission, $player, 'photo']) }}"
                     alt="Pas foto {{ $player->full_name }}" width="240" height="320" loading="lazy" decoding="async"
                     class="aspect-3/4 w-32 rounded-xl border border-line object-cover sm:w-full">
              @else
                <div class="flex aspect-3/4 w-32 items-center justify-center rounded-xl border border-dashed border-line px-3 text-center text-sm text-muted sm:w-full">
                  Pas foto belum tersedia
                </div>
              @endif
              <span class="on-dark num absolute bottom-3 right-3 rounded-full bg-midnight px-3 py-1 text-sm font-semibold text-white" aria-label="Nomor punggung {{ $player->jersey_number }}">#{{ $player->jersey_number }}</span>
            </div>
            <div class="flex min-w-0 flex-1 flex-col gap-4 p-5">
              <div>
                <p class="label">{{ $player->position }}</p>
                <h3 class="mt-1 break-words text-lg font-semibold text-midnight">{{ $player->full_name }}</h3>
              </div>
              <dl class="rounded-xl bg-page px-4 py-3 text-sm">
                <dt class="text-xs font-semibold text-muted">NIK privat</dt>
                <dd class="num mt-1 break-all font-medium text-midnight">{{ $player->nik ?: 'Belum tersedia' }}</dd>
              </dl>
              <div class="mt-auto flex flex-wrap gap-2">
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
        <div>
          <p class="label">Dokumen privat</p>
          <h3 id="player-document-title" class="mt-1 break-words text-lg font-semibold" x-text="documentTitle"></h3>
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
    <section class="space-y-4" aria-labelledby="review-heading">
      <div>
        <h2 id="review-heading" class="text-lg font-semibold text-midnight">Keputusan pengajuan</h2>
        <p class="mt-1 text-sm text-muted">Persetujuan membuat tim peserta dan daftar pemain resmi. Penolakan tidak membuat peserta resmi.</p>
      </div>
      <div class="grid gap-6 xl:grid-cols-2">
        @foreach(['approve' => 'Setujui pengajuan', 'reject' => 'Tolak pengajuan'] as $action => $label)
          <form method="POST" action="{{ route('internal.registration-submissions.'.$action, $submission) }}" class="space-y-4 rounded-card border border-line bg-white p-6">
            @csrf
            <label for="review-reason-{{ $action }}" class="block text-sm font-semibold text-midnight">
              Alasan {{ $action === 'approve' ? 'persetujuan (opsional)' : 'penolakan' }}@if($action !== 'approve') <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>@endif
            </label>
            <p id="reason-help-{{ $action }}" class="text-xs text-muted">
              {{ $action === 'approve' ? 'Opsional. Jika diisi, minimal 3–2000 karakter.' : 'Isi alasan keputusan, 3–2000 karakter.' }}
            </p>
            <textarea
              id="review-reason-{{ $action }}"
              name="review_reason"
              @if($action === 'reject') required @endif
              minlength="3"
              maxlength="2000"
              rows="4"
              aria-describedby="reason-help-{{ $action }}{{ $errors->has('review_reason') ? ' review-reason-error' : '' }}"
              @if($errors->has('review_reason')) aria-invalid="true" @endif
              class="w-full rounded-xl border border-line bg-white p-3"
            >{{ old('review_reason') }}</textarea>
            <button
              type="submit"
              @class([
                'min-h-12 rounded-full px-6 text-sm font-semibold transition',
                'bg-lime text-midnight hover:bg-lime-hover' => $action === 'approve',
                'border border-danger text-danger hover:bg-danger/10' => $action === 'reject',
              ])
            >
              {{ $label }}
            </button>
          </form>
        @endforeach
      </div>
      @error('review_reason')<p id="review-reason-error" class="text-sm font-semibold text-danger">{{ $message }}</p>@enderror
    </section>
  @endif
</div>
@endsection
