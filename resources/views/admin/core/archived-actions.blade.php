@php
  $restoreStatus = match ($item->status_before_archive) {
      'completed' => 'Selesai',
      'ongoing' => 'Berlangsung',
      'published' => 'Dipublikasikan',
      default => 'Draft',
  };
@endphp
<details class="border-t border-line-subtle pt-1">
  <summary class="cursor-pointer font-medium hover:bg-page">
    <x-ui.icon name="rotate-ccw" /> Pulihkan
  </summary>
  <form action="{{ route('internal.archives.restore', [$resource, $item]) }}" method="POST" class="space-y-3 p-3">
    @csrf
    <p class="break-words">Pulihkan <strong>{{ $item->name }}</strong> ke status {{ $restoreStatus }}?</p>
    @if($item->status_before_archive === 'published')
      <p>Event akan tampil lagi di halaman publik.</p>
    @endif
    <x-ui.button type="submit" variant="secondary">Pulihkan</x-ui.button>
  </form>
</details>
@if($canDelete)
  <details>
    <summary class="cursor-pointer font-medium text-danger hover:bg-danger/10">
      <x-ui.icon name="trash" /> Hapus permanen
    </summary>
    <form action="{{ route('internal.archives.destroy', [$resource, $item]) }}" method="POST" class="space-y-3 p-3">
      @csrf
      @method('DELETE')
      <p class="font-semibold text-danger">Penghapusan tidak bisa dibatalkan.</p>
      @if($resource === 'events')
        <p>Event beserta pengaturannya hanya bisa dihapus jika tidak ada kompetisi, venue, atau penugasan.</p>
      @else
        <p>Kompetisi beserta struktur dan aturannya hanya bisa dihapus jika tidak ada tim, pendaftaran, atau pertandingan.</p>
      @endif
      <label class="block break-words">Ketik nama: <strong>{{ $item->name }}</strong>
        <input name="confirm_name" type="text" required autocomplete="off" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3 text-base">
      </label>
      <button type="submit" class="min-h-11 rounded-full bg-danger px-3 font-semibold text-white">Hapus permanen</button>
    </form>
  </details>
@endif
