{{-- Hasil hitungan backend. Ganti $columns untuk volleyball (set/poin rasio). --}}
@props(['rows', 'columns' => null, 'legend' => null])
@php
  $columns ??= [['played','P'],['won','W'],['drawn','D'],['lost','L'],['gd','GD'],['points','Pts']];
@endphp
<div data-reveal class="overflow-x-auto rounded-card bg-white px-5 py-2">
  <table class="num w-full min-w-[420px] border-collapse text-sm">
    <thead><tr class="text-xs text-muted">
      <th class="w-10 py-3 text-left font-semibold">#</th><th class="py-3 text-left font-semibold">Tim</th>
      @foreach ($columns as [$key, $label])<th class="px-2 py-3 text-right font-semibold">{{ $label }}</th>@endforeach
    </tr></thead>
    <tbody>
    @forelse ($rows as $row)
      <tr class="border-t border-line-subtle transition-colors duration-150 hover:bg-page">
        <td class="py-3.5"><span @class(['inline-flex size-7 items-center justify-center rounded-full', 'bg-lime font-bold text-midnight' => $row['position'] === 1])>{{ $row['position'] }}</span></td>
        <td class="py-3.5 font-semibold">{{ $row['team'] }}</td>
        @foreach ($columns as [$key])<td @class(['px-2 py-3.5 text-right', 'font-bold' => $key === 'points'])>{{ $row[$key] ?? '–' }}</td>@endforeach
      </tr>
    @empty
      <tr><td colspan="{{ count($columns) + 2 }}" class="py-8 text-center text-muted">Klasemen belum tersedia.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@if ($legend)<p class="mt-2 text-xs text-muted">{{ $legend }}</p>@endif
