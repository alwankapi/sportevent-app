@extends('layouts.admin')
@section('content')
<h1 id="content" tabindex="-1" class="text-3xl font-bold">{{ $title }}</h1>
<p class="mt-3 text-text-secondary">Pengajuan dalam cakupan akses Anda. Buka detail untuk meninjau data tim dan pemain.</p>
@if($submissions->isEmpty())
    <p class="mt-8 border-y border-border py-8">Belum ada pengajuan pendaftaran yang dapat Anda akses pada halaman ini.</p>
@else
<div class="mt-8 overflow-x-auto border border-border bg-surface" role="region" aria-label="Daftar pengajuan pendaftaran" tabindex="0">
<table class="w-full text-left">
    <caption class="p-4 text-left text-sm text-text-secondary">{{ $submissions->total() }} pengajuan dalam cakupan akses Anda. Geser tabel bila diperlukan.</caption>
    <thead class="border-y border-border"><tr><th scope="col" class="p-4">Tim</th><th scope="col" class="p-4">Event / kompetisi</th><th scope="col" class="p-4">Status</th><th scope="col" class="p-4">Diajukan</th><th scope="col" class="p-4">Tindakan</th></tr></thead>
    <tbody>
    @foreach($submissions as $submission)
        <tr class="border-b border-border align-top">
            <th scope="row" class="p-4 font-medium break-words">{{ $submission->team_name }}</th>
            <td class="p-4">{{ $submission->competition->event->name }} · {{ $submission->competition->name }}</td>
            <td class="p-4">{{ ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status }}</td>
            <td class="p-4">{{ $submission->submitted_at?->format('d/m/Y H:i') }}</td>
            <td class="p-4"><a class="relative inline-flex min-h-12 items-center underline" href="{{ route('internal.registration-submissions.show', $submission) }}">Detail <span class="visually-hidden">{{ $submission->team_name }}</span></a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@endif
<div class="mt-6">{{ $submissions->links() }}</div>
@endsection
