{{-- Hasil hitungan backend. Menerima $columns dan $legend per cabang olahraga (sepak bola/futsal vs volleyball). --}}
@props(['rows', 'columns' => null, 'legend' => null])
@php
  $columns ??= [['played','P'],['won','W'],['drawn','D'],['lost','L'],['goal_difference','GD'],['points','Pts']];
@endphp
<div data-reveal class="overflow-x-auto rounded-card border border-line-subtle bg-white px-5 py-2" role="region" aria-label="Tabel klasemen" tabindex="0">
  <table @class(['num w-full border-collapse text-sm', 'min-w-[640px]' => count($columns) > 6, 'min-w-[420px]' => count($columns) <= 6])>
    <thead><tr class="text-xs text-muted">
      <th scope="col" class="w-10 py-3 text-left font-semibold">#</th><th scope="col" class="py-3 text-left font-semibold">Tim</th>
      @foreach ($columns as [$key, $label])<th scope="col" class="px-2 py-3 text-right font-semibold">{{ $label }}</th>@endforeach
    </tr></thead>
    <tbody>
    @forelse ($rows as $row)
      <tr class="border-t border-line-subtle transition-colors duration-150 hover:bg-page">
        <td class="py-3.5"><span @class(['inline-flex size-7 items-center justify-center rounded-full', 'bg-lime font-bold text-midnight' => $row['position'] === 1])>{{ $row['position'] }}</span></td>
        <th scope="row" class="py-3.5 text-left font-semibold text-midnight">
          <span class="flex items-center gap-2">
            <x-match.team-logo :team="['name' => $row['team'], 'logo' => $row['logo'] ?? null]" :size="32" :centered="false" />
            {{ $row['team'] }}
          </span>
        </th>
        @foreach ($columns as [$key])<td @class(['px-2 py-3.5 text-right', 'font-bold text-midnight' => $key === 'points'])>{{ $row[$key] ?? '–' }}</td>@endforeach
      </tr>
    @empty
      <tr><td colspan="{{ count($columns) + 2 }}" class="py-8 text-center text-muted">Klasemen belum tersedia.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@if ($legend)<p class="mt-2 text-xs text-muted">{{ $legend }}</p>@endif
