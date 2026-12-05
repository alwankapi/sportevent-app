@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div>
    <p class="label">Verifikasi Peserta</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
    <p class="mt-2 text-sm text-muted">Pengajuan dalam cakupan akses Anda. Buka detail untuk meninjau data tim dan pemain.</p>
  </div>

  @if($submissions->isEmpty())
    <x-ui.empty-state title="Belum ada pengajuan pendaftaran" text="Pengajuan tim baru dari halaman pendaftaran publik akan muncul di sini." />
  @else
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar pengajuan pendaftaran" tabindex="0">
      <table class="w-full text-left text-sm">
        <caption class="border-b border-line-subtle px-5 py-3 text-left text-xs text-muted">
          {{ $submissions->total() }} pengajuan dalam cakupan akses Anda.
        </caption>
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Tim</th>
            <th scope="col" class="p-4">Event / kompetisi</th>
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Diajukan</th>
            <th scope="col" class="p-4">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          @foreach($submissions as $submission)
            @php
              $statusLabel = ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status;
            @endphp
            <tr class="align-top">
              <th scope="row" class="p-4 font-semibold text-midnight break-words">{{ $submission->team_name }}</th>
              <td class="p-4 text-muted">{{ $submission->competition->event->name }} · {{ $submission->competition->name }}</td>
              <td class="p-4">
                <span @class([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-lime text-midnight' => $submission->status === 'pending',
                  'bg-success/10 text-success' => $submission->status === 'approved',
                  'bg-danger/10 text-danger' => $submission->status === 'rejected',
                ])>
                  {{ $statusLabel }}
                </span>
              </td>
              <td class="num p-4 text-muted">{{ $submission->submitted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
              <td class="p-4">
                <x-ui.action-menu :id="'registration-actions-'.$submission->id" :label="'Aksi '.$submission->team_name">
                <a class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle" href="{{ route('internal.registration-submissions.show', $submission) }}">
                  Detail <span class="visually-hidden">{{ $submission->team_name }}</span>
                </a>
                </x-ui.action-menu>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div>{{ $submissions->links() }}</div>
  @endif
</div>
@endsection
