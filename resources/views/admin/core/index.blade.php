@extends('layouts.admin')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <h1 id="content" tabindex="-1" class="text-3xl font-bold">{{ $title }}</h1>
    @if(\App\Support\CoreAccess::allows(auth()->user(), $resource, 'create'))
        <a class="inline-flex min-h-12 items-center rounded-lg bg-accent-600 px-5 font-semibold text-white hover:bg-accent-700" href="{{ route('internal.masters.create', $resource) }}">Tambah {{ $title }}</a>
    @endif
</div>
<p class="mt-3 text-text-secondary">{{ $resource === 'events' ? 'Hanya event dalam cakupan akses Anda ditampilkan.' : 'Data master global. Bukan pendaftaran atau roster kompetisi.' }}</p>
@if(session('status'))<p role="status" class="mt-6 border border-border bg-surface p-4">{{ session('status') }}</p>@endif
@if($errors->any())<div data-form-errors tabindex="-1" role="alert" class="mt-6 border border-accent-600 p-4">{{ $errors->first() }}</div>@endif
@if($records->isEmpty())
    <p class="mt-8 border-y border-border py-8">Belum ada data yang dapat Anda akses.</p>
@else
<div class="mt-8 overflow-x-auto border border-border bg-surface" role="region" aria-label="Daftar {{ $title }}" tabindex="0">
<table class="w-full text-left">
    <caption class="p-4 text-left text-sm text-text-secondary">{{ $records->total() }} data dalam cakupan akses Anda. Geser tabel bila diperlukan.</caption>
    <thead class="border-y border-border"><tr><th scope="col" class="p-4">Nama</th><th scope="col" class="p-4">Status</th><th scope="col" class="p-4">Tindakan</th></tr></thead>
    <tbody>
    @foreach($records as $item)
        <tr class="border-b border-border align-top">
            <th scope="row" class="p-4 font-medium break-words">{{ $item->name ?? $item->full_name }}</th>
            <td class="p-4">{{ $resource === 'sports' ? ($item->is_active ? 'Aktif' : 'Nonaktif') : (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'draft' => 'Draft', 'published' => 'Dipublikasikan', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'archived' => 'Diarsipkan'][$item->status]) }}</td>
            <td class="p-4">
                @can('update', $item)<a class="inline-flex min-h-12 items-center underline" href="{{ route('internal.masters.edit', [$resource, $item->id]) }}">Ubah <span class="visually-hidden">{{ $item->name ?? $item->full_name }}</span></a>@endcan
                @can('archive', $item)
                    @if($resource === 'sports' ? $item->is_active : $item->status !== 'archived')
                    <details class="mt-2">
                        <summary class="min-h-12 cursor-pointer py-3 underline">{{ $resource === 'sports' ? 'Nonaktifkan' : 'Arsipkan' }}</summary>
                        <form method="POST" action="{{ route('internal.masters.archive', [$resource, $item->id]) }}" class="space-y-3 border-l-2 border-accent-600 pl-4">
                            @csrf
                            <p>Arsipkan {{ $item->name ?? $item->full_name }}? Data tidak dihapus; riwayat tetap tersimpan.</p>
                            <label class="flex min-h-12 items-center gap-3"><input type="checkbox" name="confirm_archive" value="1" required> Saya mengonfirmasi pengarsipan.</label>
                            <button class="min-h-12 rounded-lg border border-accent-600 px-4 text-accent-700" type="submit">Konfirmasi arsip</button>
                        </form>
                    </details>
                    @endif
                @endcan
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
<div class="mt-6">{{ $records->links() }}</div>
@endif
@endsection
