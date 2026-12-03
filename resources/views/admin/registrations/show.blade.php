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

  <section class="rounded-card border border-line bg-white p-6" aria-labelledby="players-heading">
    <h2 id="players-heading" class="text-lg font-semibold text-midnight">Daftar pemain</h2>
    @if($submission->players->isEmpty())
      <div class="mt-4">
        <x-ui.empty-state title="Belum ada pemain" text="Belum ada pemain dalam pengajuan ini." />
      </div>
    @else
      <div class="mt-4 overflow-x-auto rounded-xl border border-line" role="region" aria-label="Daftar pemain pengajuan" tabindex="0">
        <table class="w-full text-left text-sm">
          <caption class="border-b border-line-subtle px-4 py-2 text-left text-xs text-muted">{{ $submission->players->count() }} pemain diajukan.</caption>
          <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
            <tr>
              <th scope="col" class="p-4">Nama</th>
              <th scope="col" class="p-4">Nomor punggung</th>
              <th scope="col" class="p-4">Posisi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-line-subtle">
            @foreach($submission->players as $player)
              <tr class="align-top">
                <th scope="row" class="p-4 font-semibold text-midnight break-words">{{ $player->full_name }}</th>
                <td class="num p-4 text-midnight">{{ $player->jersey_number }}</td>
                <td class="p-4 text-muted">{{ $player->position }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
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
              Alasan {{ $action === 'approve' ? 'persetujuan (opsional)' : 'penolakan (wajib)' }}
            </label>
            <p id="reason-help-{{ $action }}" class="text-xs text-muted">
              {{ $action === 'approve' ? 'Opsional. Jika diisi, minimal 3–2000 karakter.' : 'Wajib diisi. Isi alasan keputusan, 3–2000 karakter.' }}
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
