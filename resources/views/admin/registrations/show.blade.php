@extends('layouts.admin')
@section('content')
<a class="inline-flex min-h-12 items-center underline" href="{{ route('internal.registration-submissions.index') }}">Kembali ke pengajuan pendaftaran</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold">{{ $title }}</h1>
<p class="mt-3 text-text-secondary">{{ $submission->competition->event->name }} · {{ $submission->competition->name }}</p>
@if(session('status'))<p role="status" class="mt-6 border border-border bg-surface p-4">{{ session('status') }}</p>@endif
@if($errors->any())<div data-form-errors tabindex="-1" role="alert" class="mt-6 border border-accent-600 p-4"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<section class="mt-8 border border-border bg-surface p-5" aria-labelledby="team-heading">
    <h2 id="team-heading" class="text-xl font-bold">{{ $submission->team_name }}</h2>
    @if($submission->logo_path)
        <img src="{{ route('internal.registration-submissions.logo', $submission) }}" alt="Logo {{ $submission->team_name }}" width="128" height="128" class="mt-4 size-32 object-contain">
    @endif
    <dl class="mt-5 space-y-3 break-words">
        @if($submission->reference_code)
        <div><dt class="font-semibold">Kode referensi</dt><dd class="num font-mono">{{ $submission->reference_code }}</dd></div>
        @endif
        <div><dt class="font-semibold">Status</dt><dd>{{ ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status }}</dd></div>
        <div><dt class="font-semibold">Organisasi</dt><dd>{{ $submission->organization_name ?: '—' }}</dd></div>
        <div><dt class="font-semibold">Kota</dt><dd>{{ $submission->city ?: '—' }}</dd></div>
        <div><dt class="font-semibold">Nama kontak</dt><dd>{{ $submission->contact_name }}</dd></div>
        <div><dt class="font-semibold">Telepon kontak</dt><dd>{{ $submission->contact_phone }}</dd></div>
        <div><dt class="font-semibold">Email kontak</dt><dd>{{ $submission->contact_email ?: '—' }}</dd></div>
        <div><dt class="font-semibold">Diajukan</dt><dd>{{ $submission->submitted_at?->format('d/m/Y H:i') }}</dd></div>
        <div><dt class="font-semibold">Persetujuan privasi</dt><dd>{{ $submission->privacy_notice_version }} · {{ $submission->privacy_accepted_at?->format('d/m/Y H:i') }}</dd></div>
        @if($submission->reviewed_at)
        <div><dt class="font-semibold">Ditinjau</dt><dd>{{ $submission->reviewed_at->format('d/m/Y H:i') }}</dd></div>
        @endif
        @if($submission->review_reason)
        <div><dt class="font-semibold">Alasan keputusan</dt><dd class="whitespace-pre-line">{{ $submission->review_reason }}</dd></div>
        @endif
        @if($submission->approvedTeamCompetition)
        <div><dt class="font-semibold">Tim peserta resmi</dt><dd>{{ $submission->approvedTeamCompetition->team->name }}</dd></div>
        @endif
    </dl>
</section>

<section class="mt-8" aria-labelledby="players-heading">
<h2 id="players-heading" class="text-xl font-bold">Daftar pemain</h2>
@if($submission->players->isEmpty())
    <p class="mt-5 border-y border-border py-6">Belum ada pemain dalam pengajuan ini.</p>
@else
<div class="mt-5 overflow-x-auto border border-border bg-surface" role="region" aria-label="Daftar pemain pengajuan" tabindex="0">
<table class="w-full text-left">
    <caption class="p-4 text-left text-sm text-text-secondary">{{ $submission->players->count() }} pemain diajukan. Geser tabel bila diperlukan.</caption>
    <thead class="border-y border-border"><tr><th scope="col" class="p-4">Nama</th><th scope="col" class="p-4">Nomor punggung</th><th scope="col" class="p-4">Posisi</th></tr></thead>
    <tbody>
    @foreach($submission->players as $player)
        <tr class="border-b border-border align-top"><th scope="row" class="p-4 font-medium break-words">{{ $player->full_name }}</th><td class="p-4">{{ $player->jersey_number }}</td><td class="p-4">{{ $player->position }}</td></tr>
    @endforeach
    </tbody>
</table>
</div>
@endif
</section>

@if($submission->status === 'pending' && $canReview)
<section class="mt-8" aria-labelledby="review-heading">
    <h2 id="review-heading" class="text-xl font-bold">Keputusan pengajuan</h2>
    <p class="mt-3 text-text-secondary">Persetujuan membuat tim peserta dan roster resmi. Penolakan tidak membuat peserta resmi.</p>
    <div class="mt-5 grid gap-8 xl:grid-cols-2">
    @foreach(['approve' => 'Setujui pengajuan', 'reject' => 'Tolak pengajuan'] as $action => $label)
        <form method="POST" action="{{ route('internal.registration-submissions.'.$action, $submission) }}" class="space-y-5 border border-border bg-surface p-5">
            @csrf
            <label for="review-reason-{{ $action }}" class="block font-semibold">Alasan {{ $action === 'approve' ? 'persetujuan' : 'penolakan' }} (wajib)</label>
            <p id="reason-help-{{ $action }}" class="text-sm text-text-secondary">Isi alasan keputusan, 3–2000 karakter.</p>
            <textarea id="review-reason-{{ $action }}" name="review_reason" required minlength="3" maxlength="2000" rows="4" aria-describedby="reason-help-{{ $action }}{{ $errors->has('review_reason') ? ' review-reason-error' : '' }}" @if($errors->has('review_reason')) aria-invalid="true" @endif class="w-full rounded-lg border border-border p-3">{{ old('review_reason') }}</textarea>
            <button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700">{{ $label }}</button>
        </form>
    @endforeach
    </div>
    @error('review_reason')<p id="review-reason-error" class="mt-3 text-accent-700">{{ $message }}</p>@enderror
</section>
@endif
@endsection
